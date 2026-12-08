<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/social-oauth.php';
function verify(bool $ok,string $name): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$name);
    echo "PASS: $name\n";
}
function rejects(callable $action): bool {
    try {$action();return false;}catch(RuntimeException $error){return true;}
}
$site=['origin'=>'https://cohort.example.test','oauth'=>[
    'kakao'=>['enabled'=>true,'client_id'=>'fake_kakao_client','client_secret'=>'fake_kakao_secret'],
    'naver'=>['enabled'=>true,'client_id'=>'fake_naver_client','client_secret'=>'fake_naver_secret'],
]];
$k=oauthCredential($site,'kakao');$n=oauthCredential($site,'naver');
verify($k!==null&&$n!==null,'both provider settings are independently enabled');
verify(oauthCredential($site,'google')===null,'unknown provider cannot be requested');
$broken=$site;unset($broken['oauth']['naver']['client_secret']);
verify(oauthCredential($broken,'naver')===null&&oauthCredential($broken,'kakao')!==null,'missing key disables only its provider');
$wrong=$site;$wrong['origin']='https://cohort.example.test/trailing';
verify(oauthCredential($wrong,'kakao')===null,'non-canonical origin not accepted');
verify($k['redirect_uri']==='https://cohort.example.test/member/oauth/kakao/callback'
    &&$n['redirect_uri']==='https://cohort.example.test/member/oauth/naver/callback','exact server-derived callback URLs');
$flow=oauthCreateFlow('kakao',true,100);
verify(strlen($flow['state'])===43&&strlen($flow['verifier'])===64,'cryptographic state and PKCE generation');
$url=oauthAuthorizeUrl($k,$flow);parse_str(parse_url($url,PHP_URL_QUERY),$query);
verify(($query['code_challenge_method']??null)==='S256'
    &&$query['code_challenge']===oauthBase64Url(hash('sha256',$flow['verifier'],true))
    &&!isset($query['code_verifier'])&&!isset($query['client_secret']),'Kakao S256, no verifier or secret in authorize URL');
$nf=oauthCreateFlow('naver',false,100);
verify(!str_contains(oauthAuthorizeUrl($n,$nf),'code_challenge'),'Naver standard OAuth omits unsupported PKCE parameters');
$s=['flow'=>$flow];
verify(oauthConsumeFlow($s,'naver',$flow['state'],101)===null,'cross-provider callback blocked');
verify(oauthConsumeFlow($s,'kakao',str_repeat('b',43),101)===null,'different state blocked');
verify(oauthConsumeFlow($s,'kakao',$flow['state'],101)===$flow
    &&oauthConsumeFlow($s,'kakao',$flow['state'],102)===null,'state used once');
$s=['flow'=>$flow];
verify(oauthConsumeFlow($s,'kakao',$flow['state'],400)===null&&!isset($s['flow']),'expired flow rejected and discarded');
$observed=[];
$transport=static function(string $url,?array $form,?string $bearer)use(&$observed):array{
    $observed[]=[$url,$form,$bearer];
    if($form!==null)return ['access_token'=>'fake_access_token','token_type'=>'bearer'];
    if($url==='https://kapi.kakao.com/v2/user/me')return ['id'=>987654321,'kakao_account'=>['email'=>'ignored@example.test']];
    return ['resultcode'=>'00','response'=>['id'=>'Naver_Id-9']];
};
$ks=oauthExchangeSubject('kakao',$k,$flow,'synthetic_code',$transport);
$ns=oauthExchangeSubject('naver',$n,$nf,'synthetic_code',$transport);
verify(preg_match('/^[a-f0-9]{64}$/D',$ks)===1&&$ns!==$ks,'verified provider profiles produce distinct opaque subjects');
verify($observed[0][1]['redirect_uri']===$k['redirect_uri']&&$observed[0][1]['code_verifier']===$flow['verifier']
    &&$observed[2][1]['state']===$nf['state']&&$observed[3][2]==='fake_access_token','exchanges use fixed HTTPS endpoints and provider-specific parameters');
verify(rejects(fn()=>oauthExchangeSubject('kakao',$k,$flow,'synthetic_code',fn()=>['access_token'=>"fake\r\nbar",'token_type'=>'Bearer'])),'invalid Bearer rejected before profile call');
$badProfile=static fn($u,$f,$b)=>$f!==null?['access_token'=>'fake_access_token','token_type'=>'Bearer']:['resultcode'=>'99','response'=>['id'=>'bad']];
verify(rejects(fn()=>oauthExchangeSubject('naver',$n,$nf,'synthetic_code',$badProfile)),'invalid provider profile denied');
$rotated=$k;$rotated['client_id']='a_different_application';
verify(oauthExchangeSubject('kakao',$rotated,$flow,'synthetic_code',$transport)!==$ks,'client/app changes do not link identities');
