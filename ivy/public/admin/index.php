<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
securityHeaders();
header('Content-Type: text/html; charset=utf-8');

function loginUI(string $message='',int $status=200): void {
    http_response_code($status);
    if(method()==='HEAD')return;
    $token=e(sessionToken());$msg=e($message);
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="referrer" content="same-origin"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>운영진 로그인 | 26학번 커뮤니티</title><link rel="stylesheet" href="/style.css"></head><body><main class="wrap"><section class="section panel"><h1>커뮤니티 운영 도구</h1><p>운영진만 공지, 게시글과 신청서를 관리할 수 있습니다.</p><form method="post" action="/admin/"><label>운영자 비밀번호 <input name="password" type="password" autocomplete="current-password" maxlength="256" required></label><input name="csrf" type="hidden" value="'.$token.'"><input name="action" type="hidden" value="login"><button type="submit" class="button primary">로그인</button><p role="status">'.$msg.'</p></form><p><a href="/">커뮤니티 홈</a></p></section></main></body></html>';
}
function ownerPanel(): void {
    $page=file_get_contents(ICU26_APP_DIR.'/admin-template.html');
    if($page===false||substr_count($page,'__ICU_ADMIN_CSRF__')!==1)throw new RuntimeException('Panel not built');
    $page=str_replace('href="/signout-with-chatgpt?return_to=%2F"','href="#admin-logout"',$page);
    $logout='<form id="admin-logout" method="post" action="/admin/" aria-label="운영진 로그아웃"><input type="hidden" name="csrf" value="__ICU_ADMIN_CSRF__"><input type="hidden" name="action" value="logout"><button class="button secondary" type="submit">로그아웃</button></form>';
    if(method()!=='HEAD')echo str_replace('__ICU_ADMIN_CSRF__',e(sessionToken()),str_replace('</main>', $logout.'</main>',$page));
}
function redirectAdmin(): void {header('Location: /admin/',true,303);exit;}

try{
    enforcePublicLayout();$route=rtrim(path(),'/');
    if($route!=='/admin'||!in_array(method(),['GET','POST','HEAD'],true))bad(404,'페이지를 찾을 수 없습니다.');
    if(!sessionOpen(true))bad(400,'브라우저 쿠키를 확인해 주세요.');
    if(method()==='POST'){
        sameOrigin();
        if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)bad(413,'입력 내용을 확인해 주세요.');
        csrf($_POST['csrf']??null);
        if(($_POST['action']??null)==='logout'&&activeAdmin()){
            $_SESSION=[];session_destroy();
            setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
            redirectAdmin();
        }
        if(($_POST['action']??null)!=='login')bad(400,'입력 내용을 확인해 주세요.');
        if(activeAdmin())redirectAdmin();
        rateLimit(db(),'auth',8,45);
        $hash=config()['admin_password_hash']??'';$password=$_POST['password']??'';
        if(!is_string($hash)||empty(password_get_info($hash)['algo']))bad(503,'운영진 계정이 아직 설정되지 않았습니다.');
        if(!is_string($password)||strlen($password)>256||!password_verify($password,$hash)){
            loginUI('로그인 정보를 확인해 주세요.',401);exit;
        }
        session_regenerate_id(true);
        $_SESSION=['owner'=>true,'started'=>time(),'seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
        redirectAdmin();
    }
    if(activeAdmin())ownerPanel();
    else loginUI();
}catch(ClientProblem $ex){http_response_code($ex->httpCode);if(method()!=='HEAD')echo e($ex->getMessage());}
catch(Throwable $ex){http_response_code(503);if(method()!=='HEAD')echo '운영 도구가 아직 준비되지 않았습니다.';}
