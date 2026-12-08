<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/bootstrap.php';
require dirname(__DIR__).'/ivy/app/members.php';
function verifyMemberTest(bool $result,string $what): void {
    if(!$result){fwrite(STDERR,$what."\n");exit(1);}
}
function blockedMemberTest(callable $operation,int $status): void {
    try{$operation();}catch(ClientProblem $e){verifyMemberTest($e->httpCode===$status,'Unexpected response status');return;}
    verifyMemberTest(false,'Expected blocked operation');
}
function invalidEnvelopeMemberTest(callable $operation): void {
    try{$operation();}catch(RuntimeException $e){verifyMemberTest(!$e instanceof ClientProblem,'Expected authentication check');return;}
    verifyMemberTest(false,'Expected rejected authentication');
}
$m=memberProfileFields('테스트 이름','Member@Example.test',' ');
verifyMemberTest($m['nickname']==='테스트 이름','Blank nickname must default to supplied name');
verifyMemberTest($m['email']==='member@example.test','Member email must normalize for a keyed lookup');
verifyMemberTest(memberProfileFields('가상 회원','','별명',false)['email']==='','OAuth records must not require provider email');
blockedMemberTest(fn()=>memberProfileFields('가상 회원','','별명'),400);
blockedMemberTest(fn()=>memberNewPassword('too-short'),400);
blockedMemberTest(fn()=>memberNewPassword(str_repeat('x',73)),400);
$secret='my Test Pass number 8130';$pass=memberNewPassword($secret);
verifyMemberTest(!str_contains($pass,$secret)&&password_verify($secret,$pass),'Password not verifiable with native password_hash');
$master=random_bytes(32);$id=uuid();$cipher=memberSeal($id,$m,$master);
verifyMemberTest(memberUnseal($id,$cipher,$master)===$m,'Encrypted profile round trip failed');
verifyMemberTest(!str_contains($cipher,$m['email'])&&!str_contains($cipher,$m['nickname']),'Profile data exposed as clear text');
verifyMemberTest(memberSeal($id,$m,$master)!==$cipher,'Fresh cryptographic nonce must be used');
invalidEnvelopeMemberTest(fn()=>memberUnseal(uuid(),$cipher,$master));
invalidEnvelopeMemberTest(fn()=>memberUnseal($id,$cipher,random_bytes(32)));
verifyMemberTest(memberOAuthDigest('kakao','s1',$master)!==memberOAuthDigest('naver','s1',$master),'Different providers must not share identifiers');
verifyMemberTest(memberEmailDigest('Member@Example.test',$master)===memberEmailDigest('member@example.test',$master),'Case-varying email not deduplicated');
$_SERVER['HTTPS']='on';
$dir=sys_get_temp_dir().'/icu26-member-tests-'.bin2hex(random_bytes(5));mkdir($dir,0700);
ini_set('session.save_path',$dir);
register_shutdown_function(static function()use($dir){if(session_status()===PHP_SESSION_ACTIVE)session_write_close();foreach(glob($dir.'/sess_*')?:[] as $f)unlink($f);rmdir($dir);});
verifyMemberTest(!memberSessionOpen(),'Anonymous read should not create a member session');
verifyMemberTest(sessionOpen(true),'Owner session init denied');
$owner=session_id();$_SESSION=['owner'=>true,'started'=>time(),'seen'=>time()];
verifyMemberTest(!memberSessionOpen(),'An active owner session cannot be used for member authentication');
session_write_close();session_id('');
$_COOKIE[MEMBER_SESSION]=$owner;
session_id($owner); // Simulate the PHP request parser resolving an existing cookie.
verifyMemberTest(!memberSessionOpen(),'Member guard must reject an owner session record');
session_id('');unset($_COOKIE[MEMBER_SESSION]);
verifyMemberTest(memberSessionOpen(true)&&session_name()===MEMBER_SESSION,'Fresh member session could not start');
verifyMemberTest(session_id()!==$owner&&!activeAdmin(),'No ordinary member session may grant owner rights');
$attrs=session_get_cookie_params();
verifyMemberTest($attrs['secure']&&$attrs['httponly']&&$attrs['path']==='/member'&&$attrs['samesite']==='Lax','Invalid membership cookie options');
$token=memberSessionToken();memberCsrf($token);blockedMemberTest(fn()=>memberCsrf('invalid'),403);
echo "Member naming, password hashing, encryption, session separation and CSRF verified.\n";
