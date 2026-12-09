<?php
declare(strict_types=1);
// Deliberate opt-in only. With --bundle-output, prepare hash-only state locally
// for the already-approved SFTP connection. Otherwise run on the verified host.
// Target paths are always independently verified by the server before use.
// No DB secret is accepted, generated or printed here; a supplied random setup
// token is read from redirected stdin, never an argument or echoing terminal.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/ivy/app/installer.php';

function installTargetPath(string $path,bool $config=false): string {
    if(!preg_match('~\A/(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]+\z~D',$path)||
       in_array('.',explode('/',$path),true)||in_array('..',explode('/',$path),true)||
       ($config&&basename($path)!=='config.private.php'))throw new RuntimeException('Use canonical absolute POSIX target paths; config filename must be config.private.php.');
    return $path;
}
function installBundleDestination(string $requested): string {
    $parent=realpath(dirname($requested));
    if($parent===false||!is_dir($parent)||!is_writable($parent)||!installerSamePath(dirname($requested),$parent)||
       !preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]*\z/D',basename($requested)))throw new RuntimeException('Bundle needs a new directory under an existing canonical local parent.');
    $target=$parent.DIRECTORY_SEPARATOR.basename($requested);
    $repository=realpath(dirname(__DIR__));
    if($repository===false||installerInside($target,$repository)||insidePublic($target)||file_exists($target)||is_link($target))
        throw new RuntimeException('Bundle output must be new and outside the repository and public files.');
    return $target;
}

try{
    $options=getopt('',['prepare','document-root:','private-dir:','media-dir:','config-path:','db-host:','db-user:','db-port:','expires-in:','bundle-output:','guard-proof:']);
    if(!is_array($options)||!array_key_exists('prepare',$options))throw new RuntimeException('Explicit --prepare is required. See ivy/DEPLOY.md.');
    foreach(['document-root','private-dir','media-dir','db-host','db-user'] as $key)
        if(!is_string($options[$key]??null)||$options[$key]==='')throw new RuntimeException('Missing required path or database option.');
    if(function_exists('stream_isatty')&&stream_isatty(STDIN))throw new RuntimeException('Supply a separately created random setup token through private redirected stdin; do not type it in an echoing terminal.');
    $bundle=array_key_exists('bundle-output',$options);
    if($bundle){
        if(!is_string($options['bundle-output'])||!is_string($options['config-path']??null))throw new RuntimeException('Bundle mode requires --bundle-output and target --config-path.');
        $docroot=installTargetPath($options['document-root']);$state=installTargetPath($options['private-dir']);
        $media=installTargetPath($options['media-dir']);$config=installTargetPath($options['config-path'],true);
        if(isset($options['guard-proof'])){
            $proofPath=$options['guard-proof'];
            if(!is_string($proofPath)||is_link($proofPath)||!is_file($proofPath)||filesize($proofPath)>8192)throw new RuntimeException('External guard verification file unavailable.');
            $proof=json_decode((string)file_get_contents($proofPath),true,8,JSON_THROW_ON_ERROR);
            if(!is_array($proof))throw new RuntimeException('Invalid external guard verification.');
            $layout=['document_root'=>$docroot,'app'=>$docroot.'/app','private'=>$docroot.'/private','guard_sha256'=>hash('sha256',ICU26_GUARD_BYTES)];
            icu26ValidateGuardProof($proof,$layout,true);
            if($state!==$layout['private'].'/install.private'||$media!==$layout['private'].'/media'||$config!==$layout['private'].'/config.private.php')
                throw new RuntimeException('Guarded bundle supports only the externally verified fixed layout.');
        }else{
            foreach([$state,$media,$config] as $path)if(installerInside($path,$docroot))throw new RuntimeException('Target private paths must be outside the public document root without fresh external guard proof.');
        }
        if(installerInside($state,$media)||installerInside($media,$state))throw new RuntimeException('Target state and media directories must be separate.');
        $destination=installBundleDestination($options['bundle-output']);
    }else{
        $docroot=realpath($options['document-root']);
        if($docroot===false||!is_dir($docroot)||!installerSamePath($options['document-root'],$docroot))throw new RuntimeException('The verified document root must be a canonical existing directory.');
        $_SERVER['DOCUMENT_ROOT']=$docroot;enforcePublicLayout();
        $state=installerDirectory($options['private-dir'],$docroot,true);
        $media=installerDirectory($options['media-dir'],$docroot,true);
        $config=installerFilePath(installerDefaultConfig(),$docroot);$destination=$state;
        if(isset($options['config-path'])&&(!is_string($options['config-path'])||!installerSamePath($options['config-path'],$config)))throw new RuntimeException('Target config must match ICU26_CONFIG_PATH or the runtime default.');
        foreach(['grant.json','install.lock','attempts','install.used','installed.json','sessions'] as $name)
            if(file_exists($state.'/'.$name)||is_link($state.'/'.$name))throw new RuntimeException('Installation state already exists; do not overwrite or reactivate it.');
        if(file_exists($config)||is_link($config))throw new RuntimeException('Configuration already exists; use private recovery instead of reinstallation.');
    }
    $ttl=isset($options['expires-in'])?filter_var($options['expires-in'],FILTER_VALIDATE_INT):1800;
    $port=isset($options['db-port'])?filter_var($options['db-port'],FILTER_VALIDATE_INT):3306;
    if(!is_int($ttl)||$ttl<300||$ttl>ICU26_INSTALL_LIFETIME||!is_int($port))throw new RuntimeException('Invalid expiry or database port.');
    if($port<1||$port>65535||!preg_match('/\A(?:localhost|[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?)\z/iD',$options['db-host'])||
       !preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/D',$options['db-user']))throw new RuntimeException('Invalid confirmed database host or user.');
    $raw=stream_get_contents(STDIN,131);
    if(!is_string($raw)||strlen($raw)>130)throw new RuntimeException('Invalid setup token input.');
    $token=preg_replace('/\r?\n\z/','',$raw);
    if(!is_string($token)||!preg_match('/\A[A-Za-z0-9_-]{43,128}\z/D',$token))throw new RuntimeException('Supply an independent random base64url setup token with at least 256 bits of entropy (43-128 characters).');
    $now=time();$grant=['version'=>1,'origin'=>ICU26_INSTALL_ORIGIN,'database'=>ICU26_INSTALL_DATABASE,
        'issued_at'=>$now,'expires_at'=>$now+$ttl,'token_hash'=>hash('sha256',$token),'document_root'=>$docroot,
        'config_path'=>$config,'media_dir'=>$media,'db_host'=>$options['db-host'],'db_user'=>$options['db-user'],'db_port'=>$port];
    unset($token,$raw);
    if(!$bundle)installerValidateGrant($grant,$state,$docroot,$now);
    // All prerequisites are checked before the first write. The final grant file
    // is the activation point; incomplete preparation never enables the page.
    $mask=umask(0077);
    try{
        if($bundle&&!mkdir($destination,0700))throw new RuntimeException('Cannot create new bundle directory.');
        if(!mkdir($destination.'/sessions',0700))throw new RuntimeException('Cannot create installation sessions directory.');
    }finally{umask($mask);}
    installerWritePrivate($destination.'/install.lock','');
    installerWritePrivate($destination.'/attempts',"0\n");
    installerWritePrivate($destination.'/grant.json',json_encode($grant,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
    fwrite(STDOUT,($bundle?'Offline preparation bundle created; target paths and permissions are NOT verified.':'Private grant prepared.')." No token or database credential was printed.\nExpires at ".gmdate('Y-m-d\TH:i:s\Z',$grant['expires_at']).".\n");
    if($bundle)fwrite(STDOUT,"Use only the approved SFTP connection after confirming the target private paths. Set state/media/sessions directories to 0700 and state files to 0600. The server fails closed until all prerequisites pass.\n");
    fwrite(STDOUT,"Runtime ICU26_INSTALL_DIR and ICU26_CONFIG_PATH must match the confirmed target paths; default paths need no runtime override.\n");
}catch(Throwable $error){fwrite(STDERR,'Preparation stopped: '.$error->getMessage()."\n");exit(1);}
