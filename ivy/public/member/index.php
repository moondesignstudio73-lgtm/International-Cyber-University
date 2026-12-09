<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
require ICU26_APP_DIR.'/members.php';
if(is_file(ICU26_APP_DIR.'/member-view.php'))require ICU26_APP_DIR.'/member-view.php';
securityHeaders();
header('Content-Type: text/html; charset=utf-8');

function memberRedirect(string $to): void {
    header('Location: '.$to,true,303);
    exit;
}
function memberPage(array $args): void {
    if(method()==='HEAD')return;
    if(!function_exists('renderMembersPage'))throw new RuntimeException('Member view is not built');
    renderMembersPage($args+[
        'view'=>'login','providers'=>[],'member'=>null,'members'=>[],
        'filter'=>'pending','page'=>1,'more'=>false,'csrfToken'=>'','error'=>'','success'=>''
    ]);
}
function membershipFilter(mixed $value): string {
    return is_string($value)&&in_array($value,['pending','active','suspended','all'],true)?$value:'pending';
}
function membershipPageNumber(mixed $value): int {
    return is_string($value)&&preg_match('/\A[1-9]\d{0,2}\z/D',$value)?min((int)$value,100):1;
}
function memberFlash(string $field): string {
    $s=$_SESSION[$field]??'';unset($_SESSION[$field]);return is_string($s)?$s:'';
}
function configuredMemberProviders(): array {
    // The OAuth provider module exposes configured buttons; leave disabled until integrated.
    $ext=ICU26_APP_DIR.'/social-oauth.php';
    if(!is_file($ext))return [];
    require_once $ext;
    $buttons=[];
    foreach(['kakao'=>'카카오','naver'=>'네이버'] as $id=>$name){
        if(oauthProviderEnabled($id))$buttons[]=['id'=>$id,'name'=>$name,'label'=>$name.'로 계속하기','href'=>'/member/oauth/'.$id];
    }
    return $buttons;
}

try{
    enforcePublicLayout();
    $route=rtrim(path(),'/');
    $routes=['/member/signup'=>'signup','/member/login'=>'login','/member/profile'=>'profile','/member/logout'=>'logout','/admin/members'=>'manage'];
    $view=$routes[$route]??null;
    if($view===null||!in_array(method(),['GET','POST','HEAD'],true))bad(404,'페이지를 찾을 수 없습니다.');
    if(method()==='POST'){
        sameOrigin();
        if((int)($_SERVER['CONTENT_LENGTH']??0)>8192||
           !preg_match('/\Aapplication\/x-www-form-urlencoded(?:\s*;|\z)/i',$_SERVER['CONTENT_TYPE']??''))bad(400,'입력 내용을 확인해 주세요.');
    }
    if($view==='manage'){
        if(!activeAdmin()||session_name()!=='ICU26_ADMIN'){
            if(method()==='POST')bad(403,'운영진만 이용할 수 있습니다.');
            memberRedirect('/admin');
        }
        $filter=membershipFilter($_GET['status']??null);$page=membershipPageNumber($_GET['page']??null);
        $dbh=db();
        if(method()==='POST'){
            csrf($_POST['csrf']??null);
            if(!is_string($_POST['memberId']??null)||!is_string($_POST['action']??null))bad();
            memberSetState($dbh,$_POST['memberId'],$_POST['action']);
            $filter=membershipFilter($_POST['status']??$filter);$page=membershipPageNumber($_POST['page']??(string)$page);
            $_SESSION['members_manage_flash']='회원 상태를 변경했습니다.';
            memberRedirect('/admin/members?status='.rawurlencode($filter).'&page='.$page);
        }
        $list=membersForOwner($dbh,$filter,$page);
        memberPage(['view'=>'manage','members'=>$list['items'],'more'=>$list['more'],'filter'=>$filter,'page'=>$page,
            'csrfToken'=>sessionToken(),'success'=>memberFlash('members_manage_flash')]);
        exit;
    }
    if(!memberSessionOpen(true))bad(403,'회원 페이지를 새로고침해 주세요.');
    $opts=['view'=>$view,'csrfToken'=>memberSessionToken(),'providers'=>in_array($view,['login','signup'],true)?configuredMemberProviders():[]];
    if(method()==='POST'){
        memberCsrf($_POST['csrf']??null);
        if($view==='signup'){
            try{
                if(empty($_POST['website'])){
                    if(!is_string($_POST['password']??null)||!is_string($_POST['passwordConfirm']??null)||
                       !hash_equals($_POST['password'],$_POST['passwordConfirm']))bad(400,'비밀번호 확인 값이 일치하지 않습니다.');
                    memberRegister(db(),$_POST);
                }
                $_SESSION['member_flash']='신청을 접수했습니다. 가입 여부는 로그인 후 확인하실 수 있습니다.';
                memberRedirect('/member/signup');
            }catch(ClientProblem $ex){http_response_code($ex->httpCode);memberPage($opts+['error'=>$ex->getMessage()]);exit;}
        }
        if($view==='login'){
            try{
                $id=memberTryPassword(db(),$_POST['email']??null,$_POST['password']??null);
                if(!$id)bad(401,'이메일 또는 비밀번호를 확인해 주세요.');
                memberLoginSession($id);memberRedirect('/member/profile');
            }catch(ClientProblem $ex){http_response_code($ex->httpCode);memberPage($opts+['error'=>$ex->getMessage()]);exit;}
        }
        if($view==='logout'){memberLogout();memberRedirect('/');}
        if($view==='profile'){
            try{
                memberUpdateNickname(db(),$_POST['nickname']??null);
                $_SESSION['member_flash']='표시 이름을 저장했습니다.';
                memberRedirect('/member/profile');
            }catch(ClientProblem $ex){
                $me=memberCurrent(db());
                if(!$me)memberRedirect('/member/login');
                http_response_code($ex->httpCode);memberPage($opts+['error'=>$ex->getMessage(),'member'=>$me]);exit;
            }
        }
        bad(405,'허용되지 않는 요청입니다.');
    }
    if($view==='profile'||$view==='logout'){
        $member=isset($_SESSION['member_id'])?memberCurrent(db()):null;
        if(!$member)memberRedirect('/member/login');
        $opts['member']=$member;
    }
    $opts['success']=memberFlash('member_flash');
    memberPage($opts);
}catch(ClientProblem $ex){http_response_code($ex->httpCode);if(method()!=='HEAD')echo e($ex->getMessage());}
catch(Throwable $ex){http_response_code(503);if(method()!=='HEAD')echo '회원 기능을 사용할 수 없습니다. 잠시 뒤 다시 시도해 주세요.';}
