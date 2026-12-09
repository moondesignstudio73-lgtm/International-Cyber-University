<?php
declare(strict_types=1);
ini_set('display_errors','0');ini_set('log_errors','0');
if(realpath((string)($_SERVER['SCRIPT_FILENAME']??''))===__FILE__){http_response_code(404);exit;}
try{
    $legacy=dirname(__DIR__).'/app';$real=realpath($legacy);
    $docroot=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
    if($docroot===false||!is_dir($docroot))throw new RuntimeException('Document root unavailable');
    $same=static function(string $a,string $b):bool{$a=str_replace('\\','/',$a);$b=str_replace('\\','/',$b);return DIRECTORY_SEPARATOR==='\\'?strtolower($a)===strtolower($b):$a===$b;};
    $inRoot=static function(string $p,string $r):bool{$p=str_replace('\\','/',$p);$r=rtrim(str_replace('\\','/',$r),'/');if(DIRECTORY_SEPARATOR==='\\'){$p=strtolower($p);$r=strtolower($r);}return $p===$r||str_starts_with($p,$r.'/');};
    if($real!==false&&is_dir($real)&&!is_link($legacy)&&$same($legacy,$real)&&!$inRoot($real,$docroot)){
        define('ICU26_APP_DIR',$real);
    }else{
        if($docroot===false||!$same((string)realpath(__DIR__),$docroot))throw new RuntimeException('Unsupported public layout');
        $candidate=$docroot.'/app';
        if(is_link($candidate)||!is_dir($candidate)||!$same($candidate,(string)realpath($candidate)))throw new RuntimeException('Unsafe app path');
        require_once $candidate.'/guarded-layout.php';
        $layout=icu26GuardedLayout();
        define('ICU26_APP_DIR',$layout['app']);
    }
    require_once ICU26_APP_DIR.'/bootstrap.php';
}catch(Throwable $error){
    http_response_code(503);header('Cache-Control: no-store');header('Content-Type: text/plain; charset=utf-8');
    echo '안전한 서버 설정이 아직 확인되지 않았습니다.';exit;
}
