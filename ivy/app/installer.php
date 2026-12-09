<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

// Optional, separately provisioned first-install workflow. Never relax bootstrap's
// public-root checks and never create or migrate application tables here.
const ICU26_INSTALL_ORIGIN='https://university26.ivyro.net';
const ICU26_INSTALL_DATABASE='university26';
const ICU26_INSTALL_LIFETIME=3600;

function installerSamePath(string $left,string $right): bool {
    $left=rtrim(str_replace('\\','/',$left),'/');$right=rtrim(str_replace('\\','/',$right),'/');
    return DIRECTORY_SEPARATOR==='\\'?strtolower($left)===strtolower($right):$left===$right;
}
function installerInside(string $path,string $root): bool {
    $path=rtrim(str_replace('\\','/',$path),'/');$root=rtrim(str_replace('\\','/',$root),'/');
    if(DIRECTORY_SEPARATOR==='\\'){$path=strtolower($path);$root=strtolower($root);}
    return $path===$root||str_starts_with($path,$root.'/');
}
function installerDirectory(string $path,string $docroot,bool $secret=false): string {
    $real=realpath($path);
    if($real===false||!is_dir($real)||is_link($path)||!installerSamePath($path,$real))throw new RuntimeException('Invalid private directory');
    $guarded=insidePublic($real)||installerInside($real,$docroot);
    if($guarded){
        if(!icu26GuardedPrivate($real,'installer',true))throw new RuntimeException('Invalid private directory');
        $anchor=icu26GuardedLayout(true)['document_root'];
        if(!installerSamePath($docroot,$anchor))throw new RuntimeException('Unexpected guarded document root');
        // The verified site root is included in the permission check. There is
        // no exemption for an unreadable or unsafe directory inside that tree.
        icu26CanonicalDirectory($real,$secret,$anchor);
    }else{
        // Preserve the separate outside-webroot preparation behavior unchanged.
        for($parent=$real;;$parent=dirname($parent)){
            $mode=fileperms($parent);
            if($mode===false||($mode&0022)!==0)throw new RuntimeException('Unsafe directory permissions');
            if($parent===dirname($parent))break;
        }
    }
    $mode=fileperms($real);
    if($secret&&($mode===false||($mode&0077)!==0))throw new RuntimeException('Private directory requires owner-only permissions');
    if(!is_readable($real)||!is_writable($real))throw new RuntimeException('Private directory unavailable');
    return $real;
}
function installerFilePath(string $path,string $docroot): string {
    if(basename($path)!=='config.private.php')throw new RuntimeException('Unexpected configuration filename');
    $parent=installerDirectory(dirname($path),$docroot);
    $target=$parent.DIRECTORY_SEPARATOR.basename($path);
    if(!installerSamePath($target,$path)||is_link($target)||((insidePublic($target)||installerInside($target,$docroot))&&!icu26GuardedPrivate($target,'config',true)))throw new RuntimeException('Invalid configuration path');
    return $target;
}
function installerDefaultConfig(): string {
    return runtimeConfigPath();
}
function installerStateDirectory(): string {
    $override=getenv('ICU26_INSTALL_DIR');if($override)return $override;
    $app=realpath(__DIR__);
    if($app!==false&&insidePublic($app))return icu26GuardedLayout(true)['private'].'/install.private';
    return dirname(__DIR__).'/install.private';
}
function installerReadJson(string $path): array {
    $mode=fileperms($path);
    if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)>8192||$mode===false||($mode&0077)!==0)
        throw new RuntimeException('Private installation file unavailable');
    $bytes=file_get_contents($path);
    if($bytes===false)throw new RuntimeException('Private installation file unavailable');
    $value=json_decode($bytes,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($value))throw new RuntimeException('Invalid installation file');
    return $value;
}
function installerValidateGrant(array $grant,string $stateDir,string $docroot,int $now): array {
    if(($grant['version']??null)!==1||($grant['origin']??null)!==ICU26_INSTALL_ORIGIN||
       ($grant['database']??null)!==ICU26_INSTALL_DATABASE||($grant['document_root']??null)!==$docroot||
       !is_int($grant['issued_at']??null)||!is_int($grant['expires_at']??null)||
       $grant['issued_at']>$now||$grant['expires_at']<=$now||$grant['expires_at']<=$grant['issued_at']||
       $grant['expires_at']-$grant['issued_at']>ICU26_INSTALL_LIFETIME||
       !is_string($grant['token_hash']??null)||!preg_match('/\A[a-f0-9]{64}\z/D',$grant['token_hash']))
        bad(404,'��ġ �غ� �Ǿ� ���� �ʰų� ��ġ ���� �ð��� �������ϴ�.');
    foreach(['config_path','media_dir','db_host','db_user'] as $key)if(!is_string($grant[$key]??null))throw new RuntimeException('Invalid installation grant');
    if(!preg_match('/\A(?:localhost|[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?)\z/iD',$grant['db_host'])||
       !preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/D',$grant['db_user'])||
       !is_int($grant['db_port']??null)||$grant['db_port']<1||$grant['db_port']>65535)
        throw new RuntimeException('Invalid database grant');
    $config=installerFilePath($grant['config_path'],$docroot);
    if(!installerSamePath($config,installerDefaultConfig()))throw new RuntimeException('Configuration target does not match runtime');
    $media=installerDirectory($grant['media_dir'],$docroot,true);
    if((insidePublic($stateDir)&&!icu26GuardedPrivate($stateDir,'install-state',true))||
       (insidePublic($media)&&!icu26GuardedPrivate($media,'media',true)))throw new RuntimeException('Unexpected guarded installation directory');
    if(installerInside($stateDir,$media)||installerInside($media,$stateDir))throw new RuntimeException('Installation and media directories overlap');
    if(file_exists($config)||is_link($config)||file_exists($stateDir.'/install.used')||file_exists($stateDir.'/installed.json'))
        bad(409,'���� ��ġ�� �̹� ����Ǿ����ϴ�. ��ڿ��� Ȯ���� �ּ���.');
    return $grant;
}
function installerContext(): array {
    clearstatcache(true);
    enforcePublicLayout();
    $docroot=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
    if($docroot===false||!is_dir($docroot))throw new RuntimeException('Document root unavailable');
    $state=installerDirectory(installerStateDirectory(),$docroot,true);
    return ['directory'=>$state,'grant'=>installerValidateGrant(installerReadJson($state.'/grant.json'),$state,$docroot,time())];
}
function installerTransport(bool $mutation=false): void {
    if(!in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)&&(int)($_SERVER['SERVER_PORT']??0)!==443)
        bad(426,'HTTPS �ּҿ��� ��ġ�� �ּ���.');
    if(strtolower((string)($_SERVER['HTTP_HOST']??''))!=='university26.ivyro.net')bad(403,'������ ���� ��ġ �ּ��Դϴ�.');
    $sameSite=in_array($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin',['same-origin','none'],true);
    // A link may enter the read-only setup page from another site. Only a
    // top-level navigation gets this exception; mutation checks stay strict.
    if(!$sameSite&&($mutation||($_SERVER['HTTP_SEC_FETCH_MODE']??'')!=='navigate'||($_SERVER['HTTP_SEC_FETCH_DEST']??'')!=='document'))
        bad(403,'�� ����Ʈ���� �ٽ� �õ��� �ּ���.');
    if($mutation&&($_SERVER['HTTP_ORIGIN']??'')!==ICU26_INSTALL_ORIGIN)bad(403,'�� ����Ʈ���� �ٽ� �õ��� �ּ���.');
}
function installerSession(array $context): void {
    $sessions=installerDirectory($context['directory'].'/sessions',$context['grant']['document_root'],true);
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');
    session_name('ICU26_INSTALL');session_save_path($sessions);
    session_set_cookie_params(['lifetime'=>0,'path'=>'/setup/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    session_cache_limiter('nocache');
    if(!session_start())throw new RuntimeException('Installation session unavailable');
    if(!isset($_SESSION['created'])||time()-(int)$_SESSION['created']>1800){
        if(!session_regenerate_id(true))throw new RuntimeException('Installation session regeneration failed');
        $_SESSION=['created'=>time(),'csrf'=>bin2hex(random_bytes(32))];
    }
    installerNormalizeSessionCookie();
}
function installerNormalizeSessionCookie(): void {
    // Some SAPIs can send duplicate session cookies even when headers_list()
    // exposes only one. Rebuild whenever an installer cookie exists, sending
    // PHP's final live cookie with its native attributes and preserving every
    // unrelated Set-Cookie header (including similar cookie names).
    $cookies=[];$installerIndexes=[];$lastValue=null;
    foreach(headers_list() as $header){
        if(stripos($header,'Set-Cookie:')!==0)continue;
        $cookies[]=$header;
        if(preg_match('/\AICU26_INSTALL=([^;]*)(?:;|\z)/D',ltrim(substr($header,11)),$match)){
            $installerIndexes[]=count($cookies)-1;$lastValue=$match[1];
        }
    }
    if($installerIndexes===[])return;
    if(session_status()!==PHP_SESSION_ACTIVE||!hash_equals(session_id(),(string)$lastValue))
        throw new RuntimeException('Installation session cookie does not match the active session');
    if(headers_sent())throw new RuntimeException('Installation session cookie headers already sent');
    $lastIndex=$installerIndexes[count($installerIndexes)-1];
    header_remove('Set-Cookie');
    foreach($cookies as $index=>$header){
        if($index===$lastIndex||!in_array($index,$installerIndexes,true))header($header,false);
    }
}
function installerWritePrivate(string $path,string $bytes): void {
    // Exclusive create and restrictive umask protect even a partially written
    // file. Failed writes remain unavailable and are never silently retried.
    $mask=umask(0077);
    try{$file=fopen($path,'x+b');}finally{umask($mask);}
    if($file===false)throw new RuntimeException('Private file already exists or is unavailable');
    try{
        if(!chmod($path,0600))throw new RuntimeException('Cannot restrict private file');
        for($written=0,$length=strlen($bytes);$written<$length;){
            $count=fwrite($file,substr($bytes,$written));
            if($count===false||$count===0)throw new RuntimeException('Private file write failed');
            $written+=$count;
        }
        if(!fflush($file)||(function_exists('fsync')&&!fsync($file)))throw new RuntimeException('Private file flush failed');
    }finally{fclose($file);}
}
function installerLock(string $directory) {
    $path=$directory.'/install.lock';
    $mode=fileperms($path);
    if(is_link($path)||!is_file($path)||$mode===false||($mode&0077)!==0)throw new RuntimeException('Installation lock unavailable');
    $lock=fopen($path,'r+b');
    if(!$lock||!flock($lock,LOCK_EX)){if(is_resource($lock))fclose($lock);throw new RuntimeException('Installation lock unavailable');}
    return $lock;
}
function installerAttempt(string $directory): void {
    // Total attempts per short-lived grant; persist while holding install.lock.
    $path=$directory.'/attempts';
    $mode=fileperms($path);
    if(is_link($path)||!is_file($path)||$mode===false||($mode&0077)!==0)throw new RuntimeException('Installation counter unavailable');
    $file=fopen($path,'r+b');if(!$file)throw new RuntimeException('Installation counter unavailable');
    try{
        $raw=stream_get_contents($file,16);if(!is_string($raw)||!preg_match('/\A[0-9]{1,3}\n?\z/D',$raw))throw new RuntimeException('Invalid installation counter');
        $count=(int)$raw;if($count>=10)bad(429,'��ġ �õ� Ƚ���� �ʰ��߽��ϴ�. ��ڿ��� Ȯ���� �ּ���.');
        $bytes=(string)($count+1)."\n";rewind($file);
        if(!ftruncate($file,0)||fwrite($file,$bytes)!==strlen($bytes)||!fflush($file)||(function_exists('fsync')&&!fsync($file)))throw new RuntimeException('Installation counter write failed');
    }finally{fclose($file);}
}
function installerVerifyDatabase(PDO $db): void {
    if($db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$db->query('SELECT DATABASE()')->fetchColumn()!==ICU26_INSTALL_DATABASE)
        throw new RuntimeException('Unexpected database');
    $columns=[
        'community_posts'=>['id','type','status','title','body','nickname','contact','media_key','pinned','created_at'],
        'community_limits'=>['bucket','visitor','count'],
        'community_applications'=>['id','status','payload','created_at','expires_at'],
        'community_members'=>['id','email_digest','private_profile','password_hash','oauth_identity','status','session_epoch','consent_at','created_at','updated_at'],
    ];
    $tables=$db->prepare('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
    $tables->execute([ICU26_INSTALL_DATABASE]);$found=[];
    $rows=$tables->fetchAll(PDO::FETCH_ASSOC);
    if(count($rows)!==4)throw new RuntimeException('Unexpected schema inventory');
    foreach($rows as $row){if(isset($columns[$row['TABLE_NAME']]))$found[$row['TABLE_NAME']]=$row['ENGINE'];}
    foreach($columns as $table=>$fields){
        if(($found[$table]??null)!=='InnoDB')throw new RuntimeException('Required schema unavailable');
        // Explicit zero-row reads validate the installed columns without reading
        // personal content or writing migrations, seeds, users or counters.
        $db->query('SELECT `'.implode('`,`',$fields).'` FROM `'.$table.'` WHERE 1=0');
    }
    // New independent keys must never replace keys for existing private records.
    foreach(['community_applications','community_members'] as $table)
        if($db->query('SELECT 1 FROM `'.$table.'` LIMIT 1')->fetchColumn()!==false)throw new RuntimeException('Existing private data requires configuration recovery');
}
function installerBuildConfig(array $grant,string $dbPassword,string $adminPassword): array {
    $keys=[];while(count($keys)<3){$key=bin2hex(random_bytes(32));if(!in_array($key,$keys,true))$keys[]=$key;}
    $hash=password_hash($adminPassword,PASSWORD_DEFAULT);
    if(!is_string($hash))throw new RuntimeException('Password hashing unavailable');
    return [
        'dsn'=>'mysql:host='.$grant['db_host'].';port='.$grant['db_port'].';dbname='.ICU26_INSTALL_DATABASE.';charset=utf8mb4',
        'db_user'=>$grant['db_user'],'db_password'=>$dbPassword,'origin'=>ICU26_INSTALL_ORIGIN,
        'media_dir'=>$grant['media_dir'],'rate_key'=>$keys[0],'application_key'=>$keys[1],'member_key'=>$keys[2],
        'admin_password_hash'=>$hash,'oauth'=>['kakao'=>['enabled'=>false],'naver'=>['enabled'=>false]],
    ];
}
function installerValidateCredentials(array $form,array $grant): array {
    $token=$form['token']??null;
    if(!is_string($token)||strlen($token)>128||!hash_equals($grant['token_hash'],hash('sha256',$token)))bad(403,'��ġ ��ȣ�� Ȯ���� �ּ���.');
    $dbPassword=$form['db_password']??null;$password=$form['admin_password']??null;$confirmation=$form['admin_confirmation']??null;
    if(!is_string($dbPassword)||$dbPassword===''||strlen($dbPassword)>512||str_contains($dbPassword,"\0"))bad(400,'DB ��й�ȣ�� Ȯ���� �ּ���.');
    if(!is_string($password)||strlen($password)<14||strlen($password)>72||str_contains($password,"\0")||$password!==$confirmation)
        bad(400,'��� ��й�ȣ�� 14~72����Ʈ�� �Է��ϰ� Ȯ�ζ��� ���� �ּ���.');
    return ['db_password'=>$dbPassword,'admin_password'=>$password];
}
function installerCommit(array $context,array $config): void {
    // Caller holds install.lock and has verified the exact database. Recheck the
    // grant after that network operation, including expiry and consumed state.
    $fresh=installerContext();
    if($fresh!==$context)throw new RuntimeException('Installation grant changed');
    installerWritePrivate($fresh['directory'].'/install.used',json_encode(['version'=>1,'used_at'=>time()],JSON_THROW_ON_ERROR)."\n");
    installerWritePrivate($fresh['grant']['config_path'],"<?php\ndeclare(strict_types=1);\nreturn ".var_export($config,true).";\n");
    installerWritePrivate($fresh['directory'].'/installed.json',json_encode(['version'=>1,'installed_at'=>time(),'database'=>ICU26_INSTALL_DATABASE],JSON_THROW_ON_ERROR)."\n");
}
function installerComplete(array $form,array $context): void {
    installerTransport(true);csrf($form['csrf']??null);
    foreach(['pdo_mysql','openssl','fileinfo','gd','session'] as $extension)
        if(!extension_loaded($extension))throw new RuntimeException('Required runtime extension unavailable');
    $lock=installerLock($context['directory']);
    try{
        // Re-read inside the lock: a concurrent request cannot reuse a grant.
        $fresh=installerContext();
        if($fresh['directory']!==$context['directory']||$fresh['grant']!==$context['grant'])throw new RuntimeException('Installation grant changed');
        $grant=$fresh['grant'];installerAttempt($fresh['directory']);
        $credentials=installerValidateCredentials($form,$grant);
        $config=installerBuildConfig($grant,$credentials['db_password'],$credentials['admin_password']);
        $db=new PDO($config['dsn'],$config['db_user'],$config['db_password'],[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        ]);
        installerVerifyDatabase($db);
        // Consume before secret persistence. A crash or partial write requires
        // deliberate private recovery; it never reopens an installation window.
        installerCommit($fresh,$config);
        $_SESSION=[];session_destroy();setcookie('ICU26_INSTALL','',['expires'=>time()-3600,'path'=>'/setup/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
