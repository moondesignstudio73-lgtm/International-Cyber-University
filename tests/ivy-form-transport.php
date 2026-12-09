<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/bootstrap.php';
require_once dirname(__DIR__).'/ivy/app/site-chrome.php';

// Render the real view functions without executing their controllers, DB calls,
// authentication writes or external OAuth requests.
function transportAssert(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
function transportFunction(string $filename,string $name): string {
    $tokens=token_get_all((string)file_get_contents($filename));
    foreach($tokens as $index=>$token){
        if(!is_array($token)||$token[0]!==T_FUNCTION)continue;
        $next=$index+1;while(isset($tokens[$next])&&is_array($tokens[$next])&&$tokens[$next][0]===T_WHITESPACE)$next++;
        if(!isset($tokens[$next])||!is_array($tokens[$next])||$tokens[$next][1]!==$name)continue;
        $source='';$depth=0;$opened=false;
        for($cursor=$index;$cursor<count($tokens);$cursor++){
            $part=$tokens[$cursor];$source.=is_array($part)?$part[1]:$part;
            if($part==='{'){$opened=true;$depth++;}elseif($part==='}'&&--$depth===0&&$opened)return $source;
        }
    }
    throw new RuntimeException('View function missing: '.$name);
}
function transportHead(string $html,string $label): void {
    transportAssert(preg_match('~<head\b[^>]*>(.*?)</head>~is',$html,$matches)===1,$label.' has no rendered head');$head=$matches[1];
    preg_match_all('~<meta\b[^>]*\bname=["\']referrer["\'][^>]*>~i',$head,$metas);
    transportAssert(count($metas[0])===1&&preg_match('~\bcontent=["\']same-origin["\']~i',$metas[0][0])===1,$label.' must have exactly one same-origin referrer meta');
    $metaPosition=strpos($head,$metas[0][0]);
    if(preg_match('~<(?:link|script)\b~i',$head,$resource,PREG_OFFSET_CAPTURE))transportAssert($metaPosition<$resource[0][1],$label.' referrer policy appears after resources');
}
function transportCapture(callable $render): string {ob_start();try{$render();return (string)ob_get_contents();}finally{ob_end_clean();}}
function transportReject(callable $run): void {try{$run();}catch(ClientProblem $error){transportAssert($error->httpCode===403,'Wrong security rejection status');return;}throw new RuntimeException('Insecure origin or CSRF accepted');}
$root=dirname(__DIR__);$admin=$root.'/ivy/public/admin/index.php';$oauth=$root.'/ivy/public/oauth/index.php';
if(($argv[1]??'')==='--oauth-view'){
    // Only the view's CSRF-token producer is a fixture; the real view and form
    // bodies are rendered unchanged. Member authentication is not simulated.
    function memberSessionToken(): string {return 'synthetic-view-csrf';}
    eval(transportFunction($oauth,'oauthView'));eval(transportFunction($oauth,'oauthRenderForm'));oauthRenderForm();
    exit;
}
$parent=DIRECTORY_SEPARATOR==='\\'?dirname($root):(getenv('HOME')?:__DIR__);
$fixture=$parent.DIRECTORY_SEPARATOR.'.icu26-form-fixture-'.bin2hex(random_bytes(8));
transportAssert(mkdir($fixture,0700),'Cannot create transport fixture');$fixture=(string)realpath($fixture);
$oldServer=$_SERVER;$oldConfig=getenv('ICU26_CONFIG_PATH');$failed=false;
try{
    $_SERVER['DOCUMENT_ROOT']=$root.'/ivy/public';$_SERVER['REQUEST_METHOD']='GET';$_SESSION=['csrf'=>'synthetic-view-csrf'];
    define('ICU26_APP_DIR',$root.'/ivy/app');
    eval(transportFunction($admin,'loginUI'));eval(transportFunction($admin,'ownerPanel'));
    $login=transportCapture(fn()=>loginUI());$panel=transportCapture(fn()=>ownerPanel());
    foreach(['admin login'=>$login,'admin panel/logout'=>$panel] as $label=>$html){
        transportHead($html,$label);preg_match_all('~<form\b[^>]*\baction=["\'](/admin/?)["\'][^>]*>~i',$html,$forms);
        transportAssert($forms[1]===['/admin/'],$label.' must POST directly to the canonical admin directory');
        transportAssert(str_contains($html,'name="csrf"')&&str_contains($html,'synthetic-view-csrf'),$label.' lost its rendered CSRF token');
    }
    transportAssert(!str_contains($panel,'/signout-with-chatgpt'),'PHP panel retained the obsolete cloud logout route');
    transportAssert(substr_count($panel,'href="#admin-logout"')===1,'Existing logout link must target the native logout form');
    transportAssert(preg_match('~<form\b(?=[^>]*\bid=["\']admin-logout["\'])(?=[^>]*\bmethod=["\']post["\'])(?=[^>]*\baction=["\']/admin/["\'])[^>]*>(.*?)</form>~is',$panel,$logout)===1,'Logout target must be the canonical native POST form');
    transportAssert(str_contains($logout[1],'name="csrf" value="synthetic-view-csrf"')&&str_contains($logout[1],'name="action" value="logout"'),'Native logout form lost its CSRF or logout action');
    $redirect=transportFunction($admin,'redirectAdmin');
    transportAssert(preg_match('~header\(\s*["\']Location: /admin/["\']\s*,\s*true\s*,\s*303\s*\)~',$redirect)===1,'Admin redirect must preserve the canonical slash and POST/redirect/GET status');
    require $root.'/ivy/app/member-view.php';
    foreach(['signup','login','profile','logout','manage'] as $view){
        $html=transportCapture(fn()=>renderMembersPage(['view'=>$view,'csrfToken'=>'synthetic-view-csrf','member'=>['id'=>'00000000-0000-4000-8000-000000000001','name'=>'Fixture','nickname'=>'Fixture','email'=>'fixture@example.test','status'=>'active','provider'=>'local']]));transportHead($html,'member '.$view);
        if(preg_match('~<form\b[^>]*method=["\']post["\']~i',$html))transportAssert(str_contains($html,'name="csrf"')&&str_contains($html,'synthetic-view-csrf'),'Member '.$view.' native form lost CSRF');
    }
    $process=proc_open([PHP_BINARY,__FILE__,'--oauth-view'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    transportAssert(is_resource($process),'Cannot render OAuth view fixture');fclose($pipes[0]);$html=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);transportAssert(proc_close($process)===0,'OAuth view rendering failed');
    transportHead($html,'OAuth native completion');transportAssert(str_contains($html,'action="/member/oauth/complete"')&&str_contains($html,'synthetic-view-csrf'),'OAuth completion transport contract changed');
    $config=$fixture.DIRECTORY_SEPARATOR.'config.private.php';
    file_put_contents($config,'<?php return '.var_export(['origin'=>'https://university26.ivyro.net','rate_key'=>str_repeat('a',64)],true).';');chmod($config,0600);putenv('ICU26_CONFIG_PATH='.$config);
    $_SERVER['HTTP_ORIGIN']='https://university26.ivyro.net';$_SERVER['HTTP_SEC_FETCH_SITE']='same-origin';sameOrigin();csrf('synthetic-view-csrf');
    foreach(['null','','https://foreign.example','https://university26.ivyro.net/'] as $origin){$_SERVER['HTTP_ORIGIN']=$origin;transportReject(fn()=>sameOrigin());}
    $_SERVER['HTTP_ORIGIN']='https://university26.ivyro.net';$_SERVER['HTTP_SEC_FETCH_SITE']='cross-site';transportReject(fn()=>sameOrigin());
    $_SERVER['HTTP_SEC_FETCH_SITE']='same-origin';transportReject(fn()=>csrf(null));transportReject(fn()=>csrf('wrong-fixture-token'));
    echo "Native form transport passed: rendered admin canonical actions and native logout link, same-origin heads for admin/member/OAuth, exact Origin and CSRF rejection preserved. No DB or external OAuth was used.\n";
}catch(Throwable $error){fwrite(STDERR,'Native form transport failed: '.$error->getMessage()."\n");$failed=true;}
finally{
    $_SERVER=$oldServer;putenv($oldConfig===false?'ICU26_CONFIG_PATH':'ICU26_CONFIG_PATH='.$oldConfig);
    foreach(scandir($fixture)?:[] as $name)if($name!=='.'&&$name!=='..')unlink($fixture.DIRECTORY_SEPARATOR.$name);rmdir($fixture);
}
if($failed)exit(1);
