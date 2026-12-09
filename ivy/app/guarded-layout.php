<?php
declare(strict_types=1);

// A narrowly scoped, explicitly verified shared-hosting layout. This is not an
// exemption for arbitrary paths inside DOCUMENT_ROOT. The default outside-root
// layout remains preferred and requires none of these proof files.
const ICU26_GUARDED_ORIGIN='https://university26.ivyro.net';
const ICU26_GUARD_BYTES="Options -Indexes\nRequire all denied\n";

function icu26PathSame(string $a,string $b): bool {
    $a=rtrim(str_replace('\\','/',$a),'/');$b=rtrim(str_replace('\\','/',$b),'/');
    return DIRECTORY_SEPARATOR==='\\'?strtolower($a)===strtolower($b):$a===$b;
}
function icu26PathWithin(string $path,string $root): bool {
    $path=rtrim(str_replace('\\','/',$path),'/');$root=rtrim(str_replace('\\','/',$root),'/');
    if(DIRECTORY_SEPARATOR==='\\'){$path=strtolower($path);$root=strtolower($root);}
    return $path===$root||str_starts_with($path,$root.'/');
}
function icu26GuardedPermissions(string $path,bool $ownerOnly=false): void {
    clearstatcache(true,$path);
    $mode=fileperms($path);
    if($mode===false||($mode&($ownerOnly?0077:0022))!==0)throw new RuntimeException('Unsafe guarded permissions');
}
function icu26CanonicalDirectory(string $path,bool $ownerOnly=false,?string $anchor=null): string {
    $real=realpath($path);
    if($real===false||!is_dir($real)||is_link($path)||!icu26PathSame($path,$real))throw new RuntimeException('Invalid guarded directory');
    if($anchor!==null){
        // The explicit guarded scope is the actual, canonical website root.
        // Hosting-managed ancestors outside this account's website are not
        // application storage and may be intentionally hidden by open_basedir.
        $rawRoot=(string)($_SERVER['DOCUMENT_ROOT']??'');$root=realpath($rawRoot);
        if($root===false||!is_dir($root)||is_link($rawRoot)||!icu26PathSame($rawRoot,$root)||
           !icu26PathSame($anchor,$root)||!icu26PathWithin($real,$root))throw new RuntimeException('Invalid guarded permission scope');
        $anchor=$root;
    }
    for($p=$real;;$p=dirname($p)){
        icu26GuardedPermissions($p,$ownerOnly&&$p===$real);
        if($anchor!==null&&icu26PathSame($p,$anchor))break;
        if($p===dirname($p)){
            if($anchor!==null)throw new RuntimeException('Guarded permission scope was not reached');
            break;
        }
    }
    if(!is_readable($real))throw new RuntimeException('Guarded directory unavailable');
    return $real;
}
function icu26GuardedCandidate(): array {
    clearstatcache(true);
    $raw=(string)($_SERVER['DOCUMENT_ROOT']??'');
    $anchor=realpath($raw);if($anchor===false)throw new RuntimeException('Document root unavailable');
    $root=icu26CanonicalDirectory($raw,false,$anchor);
    $app=icu26CanonicalDirectory($root.DIRECTORY_SEPARATOR.'app',false,$root);
    $private=icu26CanonicalDirectory($root.DIRECTORY_SEPARATOR.'private',true,$root);
    if(!is_writable($private))throw new RuntimeException('Private storage unavailable');
    $hash=hash('sha256',ICU26_GUARD_BYTES);
    foreach([$app,$private] as $directory){
        $guard=$directory.'/.htaccess';
        if(is_link($guard)||!is_file($guard)||!is_readable($guard)||filesize($guard)!==strlen(ICU26_GUARD_BYTES))throw new RuntimeException('Guard unavailable');
        icu26GuardedPermissions($guard);
        if(file_get_contents($guard)!==ICU26_GUARD_BYTES)throw new RuntimeException('Guard changed');
    }
    return ['document_root'=>$root,'app'=>$app,'private'=>$private,'guard_sha256'=>$hash];
}
function icu26GuardedFingerprint(array $layout): string {
    return hash('sha256',"icu26-guarded-layout-v1\n".$layout['document_root']."\n".$layout['app']."\n".$layout['private']."\n".$layout['guard_sha256']."\n");
}
function icu26ValidateGuardProof(array $proof,array $layout,bool $fresh=false,?int $now=null): void {
    $now??=time();
    if(($proof['version']??null)!==1||($proof['origin']??null)!==ICU26_GUARDED_ORIGIN||
       !is_string($proof['guard_sha256']??null)||!hash_equals(hash('sha256',ICU26_GUARD_BYTES),$proof['guard_sha256'])||
       !is_string($proof['layout_sha256']??null)||!hash_equals(icu26GuardedFingerprint($layout),$proof['layout_sha256'])||
       !is_int($proof['verified_at']??null)||$proof['verified_at']<1||$proof['verified_at']>$now+300||
       ($fresh&&$now-$proof['verified_at']>3600)||!is_array($proof['checks']??null))throw new RuntimeException('Guard verification unavailable');
    foreach(['http_control'=>200,'https_control'=>200,'http_app'=>403,'https_app'=>403,'http_private'=>403,'https_private'=>403,
        'http_app_php'=>403,'https_app_php'=>403,'http_private_php'=>403,'https_private_php'=>403] as $key=>$status)
        if(($proof['checks'][$key]??null)!==$status)throw new RuntimeException('External boundary verification incomplete');
}
function icu26GuardedLayout(bool $fresh=false): array {
    if(isset($_SERVER['HTTP_HOST'])&&strtolower((string)$_SERVER['HTTP_HOST'])!=='university26.ivyro.net')throw new RuntimeException('Unexpected guarded host');
    $layout=icu26GuardedCandidate();$path=$layout['private'].'/access-boundary.json';
    if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)>8192)throw new RuntimeException('Guard proof unavailable');
    icu26GuardedPermissions($path,true);
    $raw=file_get_contents($path);if($raw===false)throw new RuntimeException('Guard proof unavailable');
    $proof=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($proof))throw new RuntimeException('Invalid guard proof');
    icu26ValidateGuardProof($proof,$layout,$fresh);
    return $layout;
}
function icu26GuardedApp(string $path): bool {
    try{return icu26PathSame($path,icu26GuardedLayout()['app']);}catch(Throwable $error){return false;}
}
function icu26GuardedPrivate(string $path,string $purpose,bool $fresh=false): bool {
    try{
        $layout=icu26GuardedLayout($fresh);$base=$layout['private'];
        $suffixes=['config'=>['/config.private.php'],'media'=>['/media'],'cache'=>['/cache'],'install-state'=>['/install.private'],
            'installer'=>['','/media','/install.private','/install.private/sessions']];
        if(!isset($suffixes[$purpose]))return false;
        foreach($suffixes[$purpose] as $suffix){
            $expected=$base.$suffix;
            if(!icu26PathSame($path,$expected)||is_link($path))continue;
            if($purpose==='config'){
                if(!icu26PathSame(dirname($path),$base))return false;
                if(!file_exists($path))return true;
                if(!is_file($path)||!icu26PathSame((string)realpath($path),$expected))return false;
                icu26GuardedPermissions($path,true);return true;
            }
            $real=icu26CanonicalDirectory($expected,true,$layout['document_root']);
            return is_writable($real);
        }
    }catch(Throwable $error){return false;}
    return false;
}
