<?php
declare(strict_types=1);

// Requires bootstrap.php. Configure a distinct 32-byte hex member_key outside the public webroot.
const MEMBER_SESSION = 'ICU26_MEMBER';
const MEMBER_ENVELOPE = 'm1.';
const MEMBER_CIPHER = 'aes-256-gcm';
const MEMBER_FILE_FIELDS = 'id,private_profile,status,session_epoch,created_at';
function memberMasterKey(): string {
    $c=config();$k=$c['member_key']??null;
    if(!is_string($k)||!preg_match('/\A[a-f0-9]{64}\z/iD',$k)||hash_equals(strtolower($c['rate_key']),strtolower($k))||
       (is_string($c['application_key']??null)&&hash_equals(strtolower($c['application_key']),strtolower($k)))||
       !function_exists('openssl_encrypt')||!function_exists('openssl_decrypt'))throw new RuntimeException('Member encryption is not configured');
    return hex2bin($k);
}
function memberSecret(string $purpose,string $master): string {
    if(strlen($master)!==32)throw new RuntimeException('Invalid member key');
    return hash_hmac('sha256','icu26/members/v1/'.$purpose,$master,true);
}
function memberProfileFields(mixed $name,mixed $email,mixed $nickname,bool $emailRequired=true): array {
    $name=field($name,40);$email=field($email,160,$emailRequired);$nickname=field($nickname,40,false);
    if(preg_match('/[\r\n\t]/',$name.$nickname)||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))bad(400,'성함, 닉네임 또는 이메일을 확인해 주세요.');
    return ['name'=>$name,'email'=>strtolower($email),'nickname'=>$nickname===''?$name:$nickname];
}
function memberEmailDigest(string $email,string $master): string {
    return hash_hmac('sha256',strtolower($email),memberSecret('email-digest',$master));
}
function memberOAuthDigest(string $provider,string $subject,string $master): string {
    if(!in_array($provider,['kakao','naver','google'],true)||$subject===''||strlen($subject)>256||preg_match('/[\x00-\x1f\x7f]/',$subject))
        bad(400,'로그인 정보를 확인할 수 없습니다.');
    return hash_hmac('sha256',$provider."\0".$subject,memberSecret('oauth-identifier',$master));
}
function memberAad(string $id): string {
    if(!isUuid($id))throw new RuntimeException('Invalid member ID');
    return 'icu26:member:1:'.$id;
}
function memberSeal(string $id,array $v,string $master): string {
    $key=memberSecret('profile-encryption',$master);$iv=random_bytes(12);$tag='';
    $cipher=openssl_encrypt(json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),MEMBER_CIPHER,$key,OPENSSL_RAW_DATA,$iv,$tag,memberAad($id),16);
    if($cipher===false||strlen($tag)!==16)throw new RuntimeException('Cannot encrypt member profile');
    return MEMBER_ENVELOPE.base64_encode($iv.$tag.$cipher);
}
function memberUnseal(string $id,string $v,string $master): array {
    $d=str_starts_with($v,MEMBER_ENVELOPE)?base64_decode(substr($v,strlen(MEMBER_ENVELOPE)),true):false;
    if($d===false||strlen($d)<29)throw new RuntimeException('Invalid member envelope');
    $clear=openssl_decrypt(substr($d,28),MEMBER_CIPHER,memberSecret('profile-encryption',$master),OPENSSL_RAW_DATA,substr($d,0,12),substr($d,12,16),memberAad($id));
    if($clear===false)throw new RuntimeException('Cannot decrypt member profile');
    $out=json_decode($clear,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($out))throw new RuntimeException('Invalid member profile');
    foreach(['name','email','nickname'] as $f)if(!is_string($out[$f]??null))throw new RuntimeException('Invalid member profile');
    return array_intersect_key($out,array_flip(['name','email','nickname']));
}
function memberFormatted(array $row,string $master): array {
    return ['id'=>$row['id'],'status'=>$row['status'],'createdAt'=>$row['created_at']]+memberUnseal($row['id'],$row['private_profile'],$master);
}
function memberNewPassword(mixed $password): string {
    if(!is_string($password)||strlen($password)<12||strlen($password)>72||str_contains($password,"\0"))bad(400,'비밀번호는 영문·숫자 등으로 12~72바이트를 사용해 주세요.');
    return password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);
}
function memberInsert(PDO $db,array $f,?string $pass,?string $oauth,string $master): ?string {
    $now=utcTime();$id=uuid();
    try{
        sql($db,"INSERT INTO community_members(id,email_digest,private_profile,password_hash,oauth_identity,status,consent_at,created_at,updated_at) VALUES(?,?,?,?,?,'pending',?,?,?)",
            [$id,$f['email']===''?null:memberEmailDigest($f['email'],$master),memberSeal($id,$f,$master),$pass,$oauth,$now,$now,$now]);
    }catch(PDOException $ex){
        if(($ex->errorInfo[0]??null)==='23000'&&(int)($ex->errorInfo[1]??0)===1062)return null;
        throw $ex;
    }
    return $id;
}
function memberRegister(PDO $db,array $input): void {
    if(!in_array($input['consent']??null,[true,'true'],true))bad(400,'회원가입 개인정보 안내에 동의해 주세요.');
    $master=memberMasterKey();$f=memberProfileFields($input['name']??null,$input['email']??null,$input['nickname']??null);
    rateLimit($db,'member-registration',8,100);
    memberInsert($db,$f,memberNewPassword($input['password']??null),null,$master);
}
function memberTryPassword(PDO $db,mixed $email,mixed $password): ?string {
    rateLimit($db,'member-login',18,160);
    $master=memberMasterKey();
    $validEmail=is_string($email)&&strlen($email)<=160&&filter_var(trim($email),FILTER_VALIDATE_EMAIL);
    $validPass=is_string($password)&&strlen($password)>0&&strlen($password)<=72&&!str_contains($password,"\0");
    $pass=$validPass?$password:'unused-invalid-input';
    $key=memberEmailDigest($validEmail?trim($email):'not-an-email',$master);
    if($validEmail)rateLimit($db,'member-credential:'.$key,10,28);
    $r=sql($db,'SELECT id,password_hash,status FROM community_members WHERE email_digest=?',[$key])->fetch();
    if(!$r||!is_string($r['password_hash'])){password_hash($pass,PASSWORD_BCRYPT,['cost'=>12]);return null;}
    $match=password_verify($pass,$r['password_hash']);
    return $validEmail&&$validPass&&$match&&$r['status']!=='suspended'?$r['id']:null;
}
/**
 * OAuth entry points accept only trusted provider user-info verified server-side.
 * Deliberately never match an existing local or other-provider membership by email.
 * Use this function only after explicit site privacy consent (not provider approval alone).
 */
function memberOAuthLookup(PDO $db,string $provider,string $subject): ?array {
    $master=memberMasterKey();
    $r=sql($db,'SELECT '.MEMBER_FILE_FIELDS.' FROM community_members WHERE oauth_identity=?',[memberOAuthDigest($provider,$subject,$master)])->fetch();
    return $r?memberFormatted($r,$master):null;
}
function memberOAuthOnboard(PDO $db,string $provider,string $subject,string $name,string $email,string $nickname='',bool $consent=false): array {
    if(!$consent)bad(400,'회원가입 개인정보 안내에 동의해 주세요.');
    $master=memberMasterKey();$oauth=memberOAuthDigest($provider,$subject,$master);
    $r=memberOAuthLookup($db,$provider,$subject);
    if($r){if($r['status']==='suspended')bad(403,'가입을 처리할 수 없습니다.');return $r;}
    $f=memberProfileFields($name,$email,$nickname,false);
    rateLimit($db,'member-registration',8,100);
    $id=memberInsert($db,$f,null,$oauth,$master);
    if(!$id)bad(409,'가입을 처리할 수 없습니다. 기존 로그인 방법을 이용하거나 운영진에게 문의해 주세요.');
    return ['id'=>$id,'status'=>'pending','createdAt'=>utcTime()]+$f;
}
function memberSessionOpen(bool $create=false): bool {
    if(session_status()===PHP_SESSION_ACTIVE)return session_name()===MEMBER_SESSION && ($_SESSION['member_scope']??null)==='member';
    $incoming=$_COOKIE[MEMBER_SESSION]??'';
    if(!$create&&$incoming==='')return false;
    if(!is_string($incoming)||!preg_match('/\A[A-Za-z0-9,-]{0,128}\z/D',$incoming))return false;
    if(!in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)&&(int)($_SERVER['SERVER_PORT']??0)!==443)throw new RuntimeException('Run over HTTPS');
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');
    session_name(MEMBER_SESSION);
    session_set_cookie_params(['lifetime'=>0,'path'=>'/member','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    session_cache_limiter('nocache');
    if(!session_start())throw new RuntimeException('Cannot open member session');
    // PHP's file handler shares its session store across cookie names. Never use owner
    // records as member sessions, even when a manually supplied member cookie points to one.
    if($_SESSION&&!isset($_SESSION['member_scope'])){
        if(!session_abort())throw new RuntimeException('Cannot isolate member session');
        return false;
    }
    if(isset($_SESSION['member_scope'])&&$_SESSION['member_scope']!=='member'){session_abort();return false;}
    $_SESSION['member_scope']='member';
    return true;
}
function memberSessionToken(): string {
    if(!memberSessionOpen(true))bad(403,'회원 페이지를 새로고침해 주세요.');
    return $_SESSION['member_csrf']??=bin2hex(random_bytes(32));
}
function memberCsrf(mixed $provided): void {
    if(!memberSessionOpen()||!is_string($provided)||!isset($_SESSION['member_csrf'])||!hash_equals($_SESSION['member_csrf'],$provided))
        bad(403,'페이지를 새로고침한 뒤 다시 시도해 주세요.');
}
function memberLoginSession(string $memberId): void {
    if(!isUuid($memberId)||!memberSessionOpen(true))bad(403,'로그인 정보를 확인해 주세요.');
    $row=sql(db(),'SELECT status,session_epoch FROM community_members WHERE id=?',[$memberId])->fetch();
    if(!$row||$row['status']==='suspended')bad(403,'로그인 정보를 확인해 주세요.');
    if(!session_regenerate_id(true))throw new RuntimeException('Cannot rotate member session');
    $_SESSION=['member_scope'=>'member','member_id'=>$memberId,'member_epoch'=>(int)$row['session_epoch'],
        'member_started'=>time(),'member_seen'=>time(),'member_csrf'=>bin2hex(random_bytes(32))];
}
function memberCurrent(PDO $db): ?array {
    if(!memberSessionOpen())return null;
    $id=$_SESSION['member_id']??null;
    if(!isUuid($id))return null;
    $now=time();$r=null;
    if($now-(int)($_SESSION['member_started']??0)<43200&&$now-(int)($_SESSION['member_seen']??0)<7200)
        $r=sql($db,'SELECT '.MEMBER_FILE_FIELDS.' FROM community_members WHERE id=?',[$id])->fetch();
    if(!$r||$r['status']==='suspended'||(int)$r['session_epoch']!==($_SESSION['member_epoch']??null)){
        unset($_SESSION['member_id'],$_SESSION['member_epoch'],$_SESSION['member_started'],$_SESSION['member_seen']);
        return null;
    }
    $_SESSION['member_seen']=$now;
    return memberFormatted($r,memberMasterKey());
}
function memberUpdateNickname(PDO $db,mixed $value): void {
    $me=memberCurrent($db);
    if(!$me)bad(403,'회원 로그인을 다시 해 주세요.');
    $values=memberProfileFields($me['name'],$me['email'],$value,false);
    if($values['nickname']===$me['nickname'])return;
    $key=memberMasterKey();
    $q=sql($db,"UPDATE community_members SET private_profile=?,updated_at=? WHERE id=? AND status IN ('pending','active') AND session_epoch=?",
        [memberSeal($me['id'],$values,$key),utcTime(),$me['id'],$_SESSION['member_epoch']]);
    if($q->rowCount()!==1)bad(409,'회원 상태가 변경되었습니다. 로그인한 뒤 다시 확인해 주세요.');
}
function memberLogout(): void {
    if(!memberSessionOpen())return;
    $_SESSION=[];session_destroy();
    setcookie(MEMBER_SESSION,'',['expires'=>time()-3600,'path'=>'/member','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
}
function membersForOwner(PDO $db,string $status,int $page): array {
    if(session_status()!==PHP_SESSION_ACTIVE||session_name()!=='ICU26_ADMIN'||!activeAdmin())bad(403,'운영진만 이용할 수 있습니다.');
    if(!in_array($status,['pending','active','suspended','all'],true)||$page<1||$page>100)bad();
    $offset=40*($page-1);
    $rows=sql($db,'SELECT '.MEMBER_FILE_FIELDS.' FROM community_members '.($status==='all'?'':'WHERE status=? ').'ORDER BY created_at DESC,id DESC LIMIT 41 OFFSET '.$offset,$status==='all'?[]:[$status])->fetchAll();
    if(!$rows)return ['items'=>[],'more'=>false];
    $master=memberMasterKey();
    return ['items'=>array_map(static fn($r)=>memberFormatted($r,$master),array_slice($rows,0,40)),'more'=>count($rows)>40];
}
function memberSetState(PDO $db,string $id,string $action): void {
    if(session_status()!==PHP_SESSION_ACTIVE||session_name()!=='ICU26_ADMIN'||!activeAdmin())bad(403,'운영진만 이용할 수 있습니다.');
    if(!isUuid($id)||!in_array($action,['activate','suspend'],true))bad();
    $status=$action==='activate'?'active':'suspended';
    sql($db,'UPDATE community_members SET status=?,session_epoch=session_epoch+1,updated_at=? WHERE id=? AND status<>?',[$status,utcTime(),$id,$status]);
}
