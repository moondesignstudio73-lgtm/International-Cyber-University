<?php
declare(strict_types=1);
// Loopback HTTP only, synthetic session state only. No production hostname, DB,
// credentials or TLS exception is used. The client manually forwards the Secure
// cookie only to this disposable local fixture so real PHP headers are testable.
function sessionAssert(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
$fixtureParent=DIRECTORY_SEPARATOR==='\\'?dirname(dirname(__DIR__)):(getenv('HOME')?:__DIR__);
$fixture=$fixtureParent.DIRECTORY_SEPARATOR.'.icu26-session-fixture-'.bin2hex(random_bytes(8));
sessionAssert(mkdir($fixture,0700),'Cannot create local session fixture');$fixture=(string)realpath($fixture);
sessionAssert($fixture!=='','Missing session fixture path');
$server=null;$pipes=[];
try{
    foreach(['public','state','state/sessions'] as $directory)sessionAssert(mkdir($fixture.'/'.$directory,0700),'Cannot create synthetic session directory');
    $installer=var_export(dirname(__DIR__).'/ivy/app/installer.php',true);
    $router=<<<'PHP'
<?php
declare(strict_types=1);
require __INSTALLER__;
try{
    $mode=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
    $directory=dirname(__DIR__).'/state';
    if(DIRECTORY_SEPARATOR==='\\'){
        // Windows mode bits cannot prove the production POSIX directory policy.
        // Exercise the same native PHP session lifecycle, then the real helper.
        ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');
        session_name('ICU26_INSTALL');session_save_path($directory.'/sessions');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/setup/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
        session_cache_limiter('nocache');
        if(!session_start())throw new RuntimeException('Fixture session unavailable');
        if(!isset($_SESSION['created'])||time()-(int)$_SESSION['created']>1800){
            if(!session_regenerate_id(true))throw new RuntimeException('Fixture regeneration failed');
            $_SESSION=['created'=>time(),'csrf'=>bin2hex(random_bytes(32))];
        }
        installerNormalizeSessionCookie();
    }else{
        installerSession(['directory'=>$directory,'grant'=>['document_root'=>(string)realpath(__DIR__)]]);
    }
    $native=null;
    foreach(headers_list() as $header)if(preg_match('/\ASet-Cookie:\s*ICU26_INSTALL=/iD',$header))$native=$header;
    $expected=['Set-Cookie: unrelated_one=alpha; Path=/; HttpOnly','Set-Cookie: unrelated_two=beta; Path=/; SameSite=Lax',
        'Set-Cookie: ICU26_INSTALL_EXTRA=prefix; Path=/','Set-Cookie: icu26_install=case; Path=/'];
    if($mode==='/setup/duplicate'){
        if(!is_string($native))throw new RuntimeException('Expected native regenerated cookie');
        // The built-in SAPI may already deduplicate. Reproduce Apache's two
        // exact-name headers using PHP's real final cookie and its attributes.
        header_remove('Set-Cookie');
        $obsolete=preg_replace('/(ICU26_INSTALL=)[^;]*/','$1obsolete-fixture-session',$native,1);
        header((string)$obsolete,false);
        foreach($expected as $cookie)header($cookie,false);
        header($native,false);
    }else{
        foreach($expected as $cookie)header($cookie,false);
    }
    header('X-Session-Fixture: preserved');
    $count=function():int {$total=0;foreach(headers_list() as $header)if(preg_match('/\ASet-Cookie:\s*ICU26_INSTALL=/D',$header))$total++;return $total;};
    $before=$count();installerNormalizeSessionCookie();$after=$count();
    if($mode==='/setup/age')$_SESSION['created']=time()-1801;
    $result=['id'=>session_id(),'csrf'=>$_SESSION['csrf'],'before'=>$before,'after'=>$after,'native'=>$native];
    session_write_close();header('Content-Type: application/json');echo json_encode($result,JSON_THROW_ON_ERROR);
}catch(Throwable $error){http_response_code(500);echo 'Synthetic session fixture failed';}
PHP;
    file_put_contents($fixture.'/public/index.php',str_replace('__INSTALLER__',$installer,$router));
    $socket=stream_socket_server('tcp://127.0.0.1:0',$number,$message);
    sessionAssert(is_resource($socket),'Cannot select loopback test port');$address=stream_socket_get_name($socket,false);fclose($socket);
    sessionAssert(is_string($address)&&preg_match('/\A127\.0\.0\.1:[0-9]+\z/D',$address)===1,'Unexpected loopback address');
    $server=proc_open([PHP_BINARY,'-n','-S',$address,'-t',$fixture.'/public',$fixture.'/public/index.php'],
        [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$fixture,null,['bypass_shell'=>true]);
    sessionAssert(is_resource($server),'Cannot start local PHP test server');fclose($pipes[0]);
    $ready=false;$deadline=microtime(true)+5;
    while(microtime(true)<$deadline){$connection=@stream_socket_client('tcp://'.$address,$number,$message,0.1);if(is_resource($connection)){fclose($connection);$ready=true;break;}usleep(20000);}
    sessionAssert($ready,'Local PHP test server did not start');
    $request=function(string $path,?string $cookie=null)use($address):array {
        $headers=['Connection: close'];if($cookie!==null)$headers[]='Cookie: '.$cookie;
        $context=stream_context_create(['http'=>['method'=>'GET','header'=>implode("\r\n",$headers),'ignore_errors'=>true,'timeout'=>5,'follow_location'=>0]]);
        $body=file_get_contents('http://'.$address.$path,false,$context);$response=$http_response_header??[];
        sessionAssert(is_string($body)&&isset($response[0])&&preg_match('~\AHTTP/\S+ 200(?:\s|$)~',$response[0])===1,'Local session request failed');
        $data=json_decode($body,true,8,JSON_THROW_ON_ERROR);sessionAssert(is_array($data),'Invalid local session response');
        $cookies=array_values(array_filter($response,fn(string $line):bool=>stripos($line,'Set-Cookie:')===0));
        return ['data'=>$data,'headers'=>$response,'cookies'=>$cookies];
    };
    $checkCookies=function(array $response,bool $hasNative):?string {
        $exact=[];$other=[];
        foreach($response['cookies'] as $line){if(preg_match('/\ASet-Cookie:\s*(ICU26_INSTALL=[^;]*)(?:;|\z)/D',$line,$match))$exact[]=[$line,$match[1]];else $other[]=$line;}
        sessionAssert(count($exact)===($hasNative?1:0),'Installer cookie was duplicated or unexpectedly emitted');
        $expected=['Set-Cookie: unrelated_one=alpha; Path=/; HttpOnly','Set-Cookie: unrelated_two=beta; Path=/; SameSite=Lax',
            'Set-Cookie: ICU26_INSTALL_EXTRA=prefix; Path=/','Set-Cookie: icu26_install=case; Path=/'];
        sessionAssert($other===$expected,'Unrelated or similar-name cookies were changed');
        sessionAssert(in_array('X-Session-Fixture: preserved',$response['headers'],true),'Non-cookie header was lost');
        if(!$hasNative)return null;
        sessionAssert($exact[0][0]===$response['data']['native'],'Native live cookie attributes were changed');
        sessionAssert($exact[0][1]==='ICU26_INSTALL='.$response['data']['id'],'Final cookie does not identify the active session');
        sessionAssert(stripos($exact[0][0],'secure')!==false&&stripos($exact[0][0],'httponly')!==false&&stripos($exact[0][0],'samesite=Strict')!==false,'Native secure cookie attributes were lost');
        return $exact[0][1];
    };
    $first=$request('/setup/duplicate');$cookie=$checkCookies($first,true);
    sessionAssert($first['data']['before']===2&&$first['data']['after']===1,'Two-cookie reproduction did not normalize to one');
    $second=$request('/setup/check',$cookie);$checkCookies($second,false);
    sessionAssert($second['data']['id']===$first['data']['id']&&$second['data']['csrf']===$first['data']['csrf'],'Final cookie did not preserve the session and CSRF on the next request');
    sessionAssert($second['data']['before']===0&&$second['data']['after']===0,'Zero-cookie response was altered');
    $request('/setup/age',$cookie);
    $renewed=$request('/setup/duplicate',$cookie);$renewedCookie=$checkCookies($renewed,true);
    sessionAssert($renewed['data']['before']===2&&$renewed['data']['after']===1,'Regenerated duplicate headers were not normalized');
    sessionAssert($renewed['data']['id']!==$first['data']['id']&&$renewed['data']['csrf']!==$first['data']['csrf'],'Stale session failed to rotate ID and CSRF');
    $final=$request('/setup/check',$renewedCookie);$checkCookies($final,false);
    sessionAssert($final['data']['id']===$renewed['data']['id']&&$final['data']['csrf']===$renewed['data']['csrf'],'Regenerated final cookie did not persist');
    // CGI may hide wire duplicates behind one headers_list() entry. The
    // one-entry rebuild must preserve the live cookie and unrelated headers;
    // its actual CGI duplicate-removal effect also needs a hosting check.
    $single=$request('/setup/check');$checkCookies($single,true);
    sessionAssert($single['data']['before']===1&&$single['data']['after']===1,'Single native cookie response changed');
    echo "Installer HTTP session checks passed: duplicate2-to1, next-request CSRF, stale regeneration, unrelated/similar-name cookies, native attributes, zero/single-cookie stability. ";
    echo DIRECTORY_SEPARATOR==='\\'?"Windows used the equivalent native session lifecycle; full POSIX installerSession is exercised on Linux.\n":"Linux exercised the full installerSession.\n";
}finally{
    if(is_resource($server)){proc_terminate($server);foreach([1,2] as $index)if(isset($pipes[$index])&&is_resource($pipes[$index]))fclose($pipes[$index]);proc_close($server);}
    $remove=function(string $path)use(&$remove,$fixture):void {
        sessionAssert($path===$fixture||str_starts_with($path,$fixture.DIRECTORY_SEPARATOR),'Cleanup escaped the local session fixture');
        if(is_link($path)||is_file($path)){if(!is_link($path))@chmod($path,0600);unlink($path);return;}
        foreach(scandir($path)?:[] as $name)if($name!=='.'&&$name!=='..')$remove($path.DIRECTORY_SEPARATOR.$name);rmdir($path);
    };$remove($fixture);
}
