<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/installer.php';

// Synthetic fixtures only: this suite never connects to a database or web host.
// The child mode races exclusive file creation, using a gate owned by this test.
if (in_array($argv[1]??'',['--race-write','--race-commit'],true)) {
    $target=$argv[2];$gate=$argv[3];$value=$argv[4];$deadline=microtime(true)+10;
    while(!is_file($gate)&&microtime(true)<$deadline){usleep(10000);clearstatcache(true,$gate);}
    if(!is_file($gate))exit(3);
    try{
        if($argv[1]==='--race-write'){installerWritePrivate($target,$value);}else{
            $_SERVER['DOCUMENT_ROOT']=$value;$lock=installerLock($target);
            try{$context=installerContext();$config=installerBuildConfig($context['grant'],'Synthetic-db-fixture','Synthetic-owner-password-123!');installerCommit($context,$config);}
            finally{flock($lock,LOCK_UN);fclose($lock);}
        }
        exit(0);
    }catch(Throwable $error){exit(2);}
}

$passed=0;$skipped=0;
function verify(bool $value,string $message): void {if(!$value)throw new RuntimeException($message);}
function test(string $label,callable $run): void {
    global $passed;
    try{$run();}catch(Throwable $error){fwrite(STDERR,"FAIL: ".$label." (".get_class($error).": ".$error->getMessage().")\n");throw $error;}
    $passed++;echo "PASS: ".$label."\n";
}
function rejected(callable $run,?int $status=null): void {
    try{$run();}catch(Throwable $error){
        if($status!==null)verify($error instanceof ClientProblem&&$error->httpCode===$status,'Unexpected rejection type/status: '.get_class($error).'/'.($error instanceof ClientProblem?(string)$error->httpCode:'none'));
        return;
    }
    throw new RuntimeException('Unsafe input was accepted');
}
function skipped(string $message): void {global $skipped;$skipped++;echo "SKIP: ".$message."\n";}

final class InstallerStatementMock extends PDOStatement {
    private array $rows;private mixed $column;private $onExecute;
    public function __construct(array $rows=[],mixed $column=false,?callable $onExecute=null){$this->rows=$rows;$this->column=$column;$this->onExecute=$onExecute;}
    public function execute(?array $params=null): bool {if($this->onExecute)($this->onExecute)($params);return true;}
    public function fetchColumn(int $column=0): mixed {return $this->column;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {return $this->rows;}
}
final class InstallerDatabaseMock extends PDO {
    public array $queries=[];public array $parameters=[];private array $options;
    private const FIELDS=[
        'community_posts'=>['id','type','status','title','body','nickname','contact','media_key','pinned','created_at'],
        'community_limits'=>['bucket','visitor','count'],
        'community_applications'=>['id','status','payload','created_at','expires_at'],
        'community_members'=>['id','email_digest','private_profile','password_hash','oauth_identity','status','session_epoch','consent_at','created_at','updated_at'],
    ];
    public function __construct(array $options=[]){$this->options=$options;}
    public function getAttribute(int $attribute): mixed {
        verify($attribute===PDO::ATTR_DRIVER_NAME,'Unexpected connection metadata read');
        return $this->options['driver']??'mysql';
    }
    private function record(string $query): void {
        verify((bool)preg_match('/\ASELECT\s/i',$query),'Installer attempted a mutating database statement');$this->queries[]=$query;
    }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->record($query);
        verify($query==='SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?','Unexpected metadata query');
        $rows=[];
        foreach(self::FIELDS as $table=>$fields){if(($this->options['missing']??'')!==$table)$rows[]=['TABLE_NAME'=>$table,'ENGINE'=>($this->options['wrong_engine']??'')===$table?'MyISAM':'InnoDB'];}
        if($this->options['extra_table']??false)$rows[]=['TABLE_NAME'=>'unrelated_site_records','ENGINE'=>'InnoDB'];
        return new InstallerStatementMock($rows,false,function(?array $params):void {
            verify($params===['university26'],'Metadata query escaped the dedicated database');$this->parameters[]=$params;
        });
    }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false {
        $this->record($query);
        if($query==='SELECT DATABASE()')return new InstallerStatementMock([],$this->options['database']??'university26');
        if(preg_match('/\ASELECT 1 FROM `(community_applications|community_members)` LIMIT 1\z/D',$query,$match))
            return new InstallerStatementMock([],($this->options['populated']??'')===$match[1]?1:false);
        if(preg_match('/\ASELECT (.+) FROM `(community_[a-z]+)` WHERE 1=0\z/D',$query,$match)){
            verify(isset(self::FIELDS[$match[2]]),'Unexpected table queried');
            verify($match[1]==='`'.implode('`,`',self::FIELDS[$match[2]]).'`','Schema probe is not a zero-row read of expected columns');
            if(($this->options['bad_columns']??'')===$match[2])throw new PDOException('Synthetic missing-column fixture');
            return new InstallerStatementMock();
        }
        throw new RuntimeException('Unexpected SQL or personal data read');
    }
    public function exec(string $statement): int|false {throw new RuntimeException('No database writes are permitted in installer validation');}
}

$fixtureParent=DIRECTORY_SEPARATOR==='\\'?dirname(dirname(__DIR__)):(getenv('HOME')?:__DIR__);
// /tmp is deliberately not used: its world-writable parent would violate the
// production private-directory contract. A CI runner's private home is suitable.
$fixture=$fixtureParent.DIRECTORY_SEPARATOR.'.icu26-installer-fixture-'.bin2hex(random_bytes(8));
if(!mkdir($fixture,0700))throw new RuntimeException('Cannot create synthetic fixture; permit local test writes before running this suite');
$fixture=(string)realpath($fixture);verify($fixture!=='','Synthetic fixture path unavailable');
foreach(['public_html','private','state','media'] as $name)verify(mkdir($fixture.DIRECTORY_SEPARATOR.$name,0700),'Cannot prepare synthetic test directories');
$docroot=(string)realpath($fixture.DIRECTORY_SEPARATOR.'public_html');
$private=(string)realpath($fixture.DIRECTORY_SEPARATOR.'private');
$state=(string)realpath($fixture.DIRECTORY_SEPARATOR.'state');
$media=(string)realpath($fixture.DIRECTORY_SEPARATOR.'media');
$config=$private.DIRECTORY_SEPARATOR.'config.private.php';
$oldServer=$_SERVER;$oldConfig=getenv('ICU26_CONFIG_PATH');$oldState=getenv('ICU26_INSTALL_DIR');
putenv('ICU26_CONFIG_PATH='.$config);putenv('ICU26_INSTALL_DIR='.$state);
$now=time();$secret=bin2hex(random_bytes(32));
$grant=['version'=>1,'origin'=>'https://university26.ivyro.net','database'=>'university26','issued_at'=>$now-1,'expires_at'=>$now+300,
    'token_hash'=>hash('sha256',$secret),'document_root'=>$docroot,'config_path'=>$config,'media_dir'=>$media,'db_host'=>'localhost','db_user'=>'university26','db_port'=>3306];
$_SERVER=['DOCUMENT_ROOT'=>$docroot,'HTTPS'=>'on','SERVER_PORT'=>'443','HTTP_HOST'=>'university26.ivyro.net','HTTP_ORIGIN'=>'https://university26.ivyro.net','HTTP_SEC_FETCH_SITE'=>'same-origin'];
$secureServer=$_SERVER;

try {
    test('HTTPS and exact canonical origin accepted',fn()=>installerTransport(true));
    foreach(['GET','HEAD'] as $entryMethod){
        test($entryMethod.' top-level cross-site setup entry accepted',function()use($secureServer,$entryMethod){
            $_SERVER=array_replace($secureServer,['REQUEST_METHOD'=>$entryMethod,'HTTP_SEC_FETCH_SITE'=>'cross-site','HTTP_SEC_FETCH_MODE'=>'navigate','HTTP_SEC_FETCH_DEST'=>'document']);
            unset($_SERVER['HTTP_ORIGIN']);installerTransport(false);
        });
        test($entryMethod.' entry without Fetch Metadata or Origin accepted',function()use($secureServer,$entryMethod){
            $_SERVER=array_replace($secureServer,['REQUEST_METHOD'=>$entryMethod]);
            unset($_SERVER['HTTP_ORIGIN'],$_SERVER['HTTP_SEC_FETCH_SITE']);installerTransport(false);
        });
    }
    foreach([
        'insecure setup entry'=>['HTTPS'=>'off','SERVER_PORT'=>'80'],
        'foreign-host setup entry'=>['HTTP_HOST'=>'another-account.ivyro.net'],
        'cross-site fetch'=>['HTTP_SEC_FETCH_MODE'=>'cors','HTTP_SEC_FETCH_DEST'=>'empty'],
        'cross-site frame'=>['HTTP_SEC_FETCH_DEST'=>'iframe'],
    ] as $label=>$override){
        test($label.' rejected',function()use($secureServer,$override,$label){
            $_SERVER=array_replace($secureServer,['REQUEST_METHOD'=>'GET','HTTP_SEC_FETCH_SITE'=>'cross-site','HTTP_SEC_FETCH_MODE'=>'navigate','HTTP_SEC_FETCH_DEST'=>'document'],$override);
            rejected(fn()=>installerTransport(false),$label==='insecure setup entry'?426:403);
        });
    }
    test('Setup form sets its referrer policy inside head before resources and form',function(){
        $source=(string)file_get_contents(dirname(__DIR__).'/ivy/public/setup/index.php');
        $meta='<meta name="referrer" content="same-origin">';
        verify(substr_count($source,$meta)===1,'Setup must have one explicit same-origin referrer policy');
        $position=strpos($source,$meta);
        verify(strpos($source,'<head>')<$position&&$position<strpos($source,'<link rel="stylesheet"')&&$position<strpos($source,'<form '),'Referrer policy must precede requests inside head');
    });
    foreach([
        'HTTP'=>['HTTPS'=>'off','SERVER_PORT'=>'80'],
        'spoofed forwarding header'=>['HTTPS'=>'off','SERVER_PORT'=>'80','HTTP_X_FORWARDED_PROTO'=>'https'],
        'different host'=>['HTTP_HOST'=>'another-account.ivyro.net'],
        'different origin'=>['HTTP_ORIGIN'=>'https://example.invalid'],
        'missing origin'=>['HTTP_ORIGIN'=>''],
        'null origin'=>['HTTP_ORIGIN'=>'null'],
        'same-site request'=>['HTTP_SEC_FETCH_SITE'=>'same-site'],
        'cross-site request'=>['HTTP_SEC_FETCH_SITE'=>'cross-site'],
        'cross-site navigation POST'=>['HTTP_SEC_FETCH_SITE'=>'cross-site','HTTP_SEC_FETCH_MODE'=>'navigate','HTTP_SEC_FETCH_DEST'=>'document'],
    ] as $label=>$override){
        test($label.' rejected',function()use($secureServer,$override,$label){$_SERVER=array_replace($secureServer,$override);rejected(fn()=>installerTransport(true),in_array($label,['HTTP','spoofed forwarding header'],true)?426:403);});
    }
    $_SERVER=$secureServer;
    test('CSRF cannot be missing or mismatched',function(){$_SESSION=['csrf'=>str_repeat('a',64)];rejected(fn()=>csrf(null),403);rejected(fn()=>csrf(str_repeat('b',64)),403);csrf(str_repeat('a',64));});
    $form=['token'=>$secret,'db_password'=>'Synthetic-db-fixture','admin_password'=>'Synthetic-owner-password-123!','admin_confirmation'=>'Synthetic-owner-password-123!'];
    test('Valid synthetic credential input accepted without storage',function()use($form,$grant){verify(installerValidateCredentials($form,$grant)===['db_password'=>$form['db_password'],'admin_password'=>$form['admin_password']],'Unexpected credential validation output');});
    foreach(['absent'=>null,'wrong'=>'not-the-issued-token','oversized'=>str_repeat('x',129)] as $label=>$value)
        test('Setup token '.$label.' rejected',fn()=>rejected(fn()=>installerValidateCredentials(array_replace($form,['token'=>$value]),$grant),403));
    foreach(['empty'=>'','null'=>null,'oversized'=>str_repeat('x',513),'NUL'=>"invalid\0input"] as $label=>$value)
        test('Database password '.$label.' rejected',fn()=>rejected(fn()=>installerValidateCredentials(array_replace($form,['db_password'=>$value]),$grant),400));
    foreach(['short'=>'short','oversized'=>str_repeat('x',73),'NUL'=>"invalid-password\0input"] as $label=>$value)
        test('Owner password '.$label.' rejected',fn()=>rejected(fn()=>installerValidateCredentials(array_replace($form,['admin_password'=>$value,'admin_confirmation'=>$value]),$grant),400));
    test('Owner password confirmation mismatch rejected',fn()=>rejected(fn()=>installerValidateCredentials(array_replace($form,['admin_confirmation'=>'different']),$grant),400));
    test('Missing grant fails closed',fn()=>rejected(fn()=>installerReadJson($state.DIRECTORY_SEPARATOR.'grant.json')));
    foreach([
        'expired'=>['expires_at'=>$now], 'future issued'=>['issued_at'=>$now+1],
        'excess lifetime'=>['expires_at'=>$now+3600], 'wrong database'=>['database'=>'another_database'],
        'wrong origin'=>['origin'=>'https://another-account.ivyro.net'], 'wrong public root'=>['document_root'=>$private],
        'invalid hash'=>['token_hash'=>'not-a-hash'], 'string timestamp'=>['issued_at'=>(string)$now],
        'wrong version'=>['version'=>2],
    ] as $label=>$override){test('Grant '.$label.' rejected',fn()=>rejected(fn()=>installerValidateGrant(array_replace($grant,$override),$state,$docroot,$now),404));}
    foreach(['db_host'=>'localhost;dbname=another_database','db_user'=>'user;unsafe','db_port'=>0] as $field=>$value)
        test('Grant '.$field.' injection or invalid value rejected',fn()=>rejected(fn()=>installerValidateGrant(array_replace($grant,[$field=>$value]),$state,$docroot,$now)));
    test('Public directory cannot become private storage',fn()=>rejected(fn()=>installerDirectory($docroot,$docroot,true)));
    test('Public configuration target rejected',fn()=>rejected(fn()=>installerFilePath($docroot.DIRECTORY_SEPARATOR.'config.private.php',$docroot)));
    test('Sibling prefixes do not imply containment',function()use($docroot){verify(installerInside($docroot.DIRECTORY_SEPARATOR.'nested',$docroot),'Nested path missed');verify(!installerInside($docroot.'-outside',$docroot),'Sibling prefix accepted as child');});
    $guardBytes="Options -Indexes\nRequire all denied\n";$guardHash=hash('sha256',$guardBytes);
    $proofLayout=['document_root'=>'/accounts/university26/public_html','app'=>'/accounts/university26/public_html/app','private'=>'/accounts/university26/public_html/private','guard_sha256'=>$guardHash];
    $checks=['http_control'=>200,'https_control'=>200,'http_app'=>403,'https_app'=>403,'http_private'=>403,'https_private'=>403,
        'http_app_php'=>403,'https_app_php'=>403,'http_private_php'=>403,'https_private_php'=>403];
    $proof=['version'=>1,'origin'=>'https://university26.ivyro.net','guard_sha256'=>$guardHash,'layout_sha256'=>hash('sha256',"icu26-guarded-layout-v1\n/accounts/university26/public_html\n/accounts/university26/public_html/app\n/accounts/university26/public_html/private\n".$guardHash."\n"),'verified_at'=>$now,'checks'=>$checks];
    test('Guard proof binds exact origin, paths, rule bytes and all external checks',function()use($proof,$proofLayout,$now){verify(icu26GuardedFingerprint($proofLayout)===$proof['layout_sha256'],'Guard fingerprint contract changed');icu26ValidateGuardProof($proof,$proofLayout,true,$now);});
    foreach(['version'=>2,'origin'=>'https://another-account.ivyro.net','guard_sha256'=>str_repeat('0',64),'layout_sha256'=>str_repeat('f',64),'verified_at'=>$now+301,'checks'=>null] as $field=>$value)
        test('Tampered proof '.$field.' rejected',fn()=>rejected(fn()=>icu26ValidateGuardProof(array_replace($proof,[$field=>$value]),$proofLayout,true,$now)));
    foreach(array_keys($checks) as $key){
        test('Missing external proof '.$key.' rejected',function()use($proof,$proofLayout,$now,$key){$changed=$proof;unset($changed['checks'][$key]);rejected(fn()=>icu26ValidateGuardProof($changed,$proofLayout,true,$now));});
        test('Wrong external status '.$key.' rejected',function()use($proof,$proofLayout,$now,$key){$changed=$proof;$changed['checks'][$key]=str_contains($key,'control')?403:200;rejected(fn()=>icu26ValidateGuardProof($changed,$proofLayout,true,$now));});
    }
    test('A missing protected file (404) is not evidence of denial',function()use($proof,$proofLayout,$now){$changed=$proof;$changed['checks']['https_private']=404;rejected(fn()=>icu26ValidateGuardProof($changed,$proofLayout,true,$now));});
    test('Stale proof cannot activate installation but unchanged runtime remains available',function()use($proof,$proofLayout,$now){$old=array_replace($proof,['verified_at'=>$now-3601]);rejected(fn()=>icu26ValidateGuardProof($old,$proofLayout,true,$now));icu26ValidateGuardProof($old,$proofLayout,false,$now);});
    test('Proof for a different filesystem layout cannot be reused',fn()=>rejected(fn()=>icu26ValidateGuardProof($proof,array_replace($proofLayout,['private'=>'/accounts/other/private']),true,$now)));
    test('Different database and non-MySQL driver rejected',function(){rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['database'=>'other_account'])));rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['driver'=>'sqlite'])));});
    test('Unexpected table prevents use of a shared schema',fn()=>rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['extra_table'=>true]))));
    foreach(['community_posts','community_limits','community_applications','community_members'] as $table){
        test('Missing table '.$table.' rejected',fn()=>rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['missing'=>$table]))));
        test('Wrong engine '.$table.' rejected',fn()=>rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['wrong_engine'=>$table]))));
        test('Missing columns '.$table.' rejected',fn()=>rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['bad_columns'=>$table]))));
    }
    foreach(['community_applications','community_members'] as $table)
        test('Existing private records in '.$table.' prevent key replacement',fn()=>rejected(fn()=>installerVerifyDatabase(new InstallerDatabaseMock(['populated'=>$table]))));
    test('Dedicated schema validated only with read-only zero-row probes',function(){
        $db=new InstallerDatabaseMock();installerVerifyDatabase($db);verify(count($db->queries)===8,'Incomplete or excessive schema checks');verify($db->parameters===[['university26']],'Metadata database scope changed');
    });
    test('Configuration hashes owner password and generates distinct independent keys',function()use($grant){
        $password='Synthetic-owner-password-123!';$built=installerBuildConfig($grant,'Synthetic-db-fixture',$password);
        verify($built['dsn']==='mysql:host=localhost;port=3306;dbname=university26;charset=utf8mb4','Database target changed');
        verify($built['origin']==='https://university26.ivyro.net','Canonical origin changed');
        verify(password_verify($password,$built['admin_password_hash']),'Owner password not hashed');
        verify(!in_array($password,$built,true),'Owner password stored in plaintext');
        $keys=[$built['rate_key'],$built['application_key'],$built['member_key']];
        verify(count(array_unique($keys))===3,'Independent encryption keys reused');
        foreach($keys as $key)verify((bool)preg_match('/\A[a-f0-9]{64}\z/D',$key),'Invalid key format');
        verify($built['oauth']===['kakao'=>['enabled'=>false],'naver'=>['enabled'=>false]],'OAuth enabled before dedicated validation');
    });
    test('Exclusive create never overwrites an existing configuration',function()use($fixture){
        $target=$fixture.DIRECTORY_SEPARATOR.'exclusive.php';installerWritePrivate($target,'original');
        rejected(fn()=>installerWritePrivate($target,'replacement'));verify(file_get_contents($target)==='original','Existing file overwritten');
    });
    test('Concurrent exclusive writers permit one successful claim',function()use($fixture){
        $target=$fixture.DIRECTORY_SEPARATOR.'race.php';$gate=$fixture.DIRECTORY_SEPARATOR.'race-go';$children=[];
        foreach(['first','second'] as $name){
            $process=proc_open([PHP_BINARY,'-n',__FILE__,'--race-write',$target,$gate,$name],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            verify(is_resource($process),'Could not start synthetic writer');fclose($pipes[0]);$children[]=[$process,$pipes];
        }
        file_put_contents($gate,'go');$statuses=[];
        foreach($children as [$process,$pipes]){stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$statuses[]=proc_close($process);}
        sort($statuses);verify($statuses===[0,2],'Exclusive claim did not yield exactly one winner');verify(in_array(file_get_contents($target),['first','second'],true),'Concurrent content was corrupted');
    });
    $prepare=function(array $overrides=[],?string $token=null)use($fixture,$secret):array {
        $options=array_replace(['document-root'=>'/accounts/university26/public_html','private-dir'=>'/accounts/university26/install.private',
            'media-dir'=>'/accounts/university26/media.private','config-path'=>'/accounts/university26/config.private.php',
            'db-host'=>'localhost','db-user'=>'university26','bundle-output'=>$fixture.DIRECTORY_SEPARATOR.'bundle'], $overrides);
        $command=[PHP_BINARY,'-n',dirname(__DIR__).'/scripts/prepare-icu26-install.php','--prepare'];
        foreach($options as $key=>$value)$command[]='--'.$key.'='.$value;
        $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);verify(is_resource($process),'Cannot start local preparation test');
        fwrite($pipes[0],($token??$secret)."\n");fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        return ['code'=>proc_close($process),'out'=>$out,'error'=>$error];
    };
    test('Offline preparation creates hash-only state without target filesystem assumptions',function()use($prepare,$fixture,$secret){
        $result=$prepare();verify($result['code']===0,'Synthetic offline preparation failed');verify(!str_contains($result['out'].$result['error'],$secret),'Raw setup token printed');
        $bundle=$fixture.DIRECTORY_SEPARATOR.'bundle';$names=array_values(array_diff(scandir($bundle)?:[],['.','..']));sort($names);
        verify($names===['attempts','grant.json','install.lock','sessions'],'Unexpected bundle files');
        $descriptor=json_decode(file_get_contents($bundle.DIRECTORY_SEPARATOR.'grant.json'),true,8,JSON_THROW_ON_ERROR);
        verify($descriptor['token_hash']===hash('sha256',$secret),'Wrong hash-only grant');verify(!in_array($secret,$descriptor,true),'Raw token persisted');
        verify(!array_key_exists('db_password',$descriptor)&&!array_key_exists('admin_password',$descriptor),'Credential included in bundle');
        verify($descriptor['database']==='university26'&&$descriptor['origin']==='https://university26.ivyro.net','Bundle targets wrong site');
        verify(str_contains($result['out'],'NOT verified'),'Offline bundle implies live verification');
    });
    test('Offline preparation refuses to replace an existing grant bundle',function()use($prepare,$fixture){$path=$fixture.DIRECTORY_SEPARATOR.'bundle'.DIRECTORY_SEPARATOR.'grant.json';$before=hash_file('sha256',$path);verify($prepare()['code']!==0,'Existing bundle was replaced');verify(hash_file('sha256',$path)===$before,'Existing bundle changed');});
    foreach([
        'inside public root'=>['private-dir'=>'/accounts/university26/public_html/private'],
        'traversal'=>['media-dir'=>'/accounts/university26/../other'],
        'shared media and state'=>['media-dir'=>'/accounts/university26/install.private'],
        'wrong config name'=>['config-path'=>'/accounts/university26/public.env'],
        'excess lifetime'=>['expires-in'=>'4000'],
    ] as $label=>$overrides){test('Offline bundle rejects '.$label,function()use($prepare,$overrides,$fixture,$label){$output=$fixture.DIRECTORY_SEPARATOR.'rejected-'.str_replace(' ','-',$label);$result=$prepare(array_replace($overrides,['bundle-output'=>$output]));verify($result['code']!==0,'Unsafe offline metadata accepted');verify(!file_exists($output),'Rejected preparation wrote a bundle');});}
    $offlineProof=$fixture.DIRECTORY_SEPARATOR.'synthetic-boundary.json';installerWritePrivate($offlineProof,json_encode($proof,JSON_THROW_ON_ERROR));
    $guardedOptions=['guard-proof'=>$offlineProof,'private-dir'=>$proofLayout['private'].'/install.private','media-dir'=>$proofLayout['private'].'/media','config-path'=>$proofLayout['private'].'/config.private.php'];
    test('Guarded offline bundle requires complete fresh proof for its exact layout',function()use($prepare,$guardedOptions,$fixture){$result=$prepare(array_replace($guardedOptions,['bundle-output'=>$fixture.DIRECTORY_SEPARATOR.'guarded-bundle']));verify($result['code']===0,'Valid synthetic guarded bundle rejected');});
    test('Guarded offline proof cannot authorize a different storage path',function()use($prepare,$guardedOptions,$fixture){$result=$prepare(array_replace($guardedOptions,['media-dir'=>'/accounts/university26/public_html/private/arbitrary','bundle-output'=>$fixture.DIRECTORY_SEPARATOR.'wrong-guarded-bundle']));verify($result['code']!==0,'Proof authorized a different storage path');});
    test('Stale offline proof cannot prepare a guarded installation',function()use($prepare,$guardedOptions,$fixture,$offlineProof,$proof){file_put_contents($offlineProof,json_encode(array_replace($proof,['verified_at'=>time()-3601]),JSON_THROW_ON_ERROR));$result=$prepare(array_replace($guardedOptions,['bundle-output'=>$fixture.DIRECTORY_SEPARATOR.'stale-guarded-bundle']));verify($result['code']!==0,'Stale proof prepared guarded installation');file_put_contents($offlineProof,json_encode($proof,JSON_THROW_ON_ERROR));});
    test('Real HTTP session cookies remain unique and preserve CSRF through regeneration',function(){
        $process=proc_open([PHP_BINARY,'-n',__DIR__.'/ivy-installer-session-http.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        verify(is_resource($process),'Cannot start local HTTP session regression');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        verify(proc_close($process)===0&&str_starts_with($out,'Installer HTTP session checks passed:'),'Local HTTP session regression failed');
        echo $out;
    });
    foreach([
        'Rendered native forms preserve canonical admin actions and strict origin/CSRF'=>[PHP_BINARY,'-n',__DIR__.'/ivy-form-transport.php'],
        'Actual release rendering preserves admin-only same-origin policy'=>['node','--test',__DIR__.'/ivy-form-transport.test.mjs'],
    ] as $label=>$command){test($label,function()use($command){
        $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__));
        verify(is_resource($process),'Cannot start form transport regression');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$status=proc_close($process);
        if($status!==0)fwrite(STDERR,$out.$error);verify($status===0,'Form transport regression failed');
    });}
    if(DIRECTORY_SEPARATOR==='\\'){
        skipped('POSIX 0700/0600, symlink and full install-state checks require Linux; Windows mode bits do not prove private ACLs');
    }else{
        test('Canonical owner-only external directories accepted',function()use($private,$media,$docroot){installerDirectory($private,$docroot);installerDirectory($media,$docroot,true);});
        test('Valid unconsumed private grant accepted',fn()=>installerValidateGrant($grant,$state,$docroot,$now));
        test('World-readable grant rejected',function()use($state,$grant){$file=$state.'/readable.json';file_put_contents($file,json_encode($grant));chmod($file,0644);rejected(fn()=>installerReadJson($file));unlink($file);});
        test('Symlink directory cannot cross the private boundary',function()use($fixture,$media,$docroot){$link=$fixture.'/linked-media';verify(symlink($media,$link),'Cannot create local test symlink');rejected(fn()=>installerDirectory($link,$docroot,true));unlink($link);});
        test('Symlink grant rejected',function()use($state,$grant){$original=$state.'/original.json';file_put_contents($original,json_encode($grant));chmod($original,0600);$link=$state.'/linked.json';verify(symlink($original,$link),'Cannot create local grant symlink');rejected(fn()=>installerReadJson($link));unlink($link);unlink($original);});
        foreach(['install.used','installed.json'] as $marker){test('Existing '.$marker.' permanently closes setup',function()use($state,$marker,$grant,$docroot,$now){$file=$state.'/'.$marker;installerWritePrivate($file,'fixture');rejected(fn()=>installerValidateGrant($grant,$state,$docroot,$now),409);unlink($file);});}
        test('Existing configuration blocks reinstallation',function()use($config,$grant,$state,$docroot,$now){installerWritePrivate($config,'fixture');rejected(fn()=>installerValidateGrant($grant,$state,$docroot,$now),409);unlink($config);});
        test('Installation and media storage cannot overlap',fn()=>rejected(fn()=>installerValidateGrant(array_replace($grant,['media_dir'=>$state]),$state,$docroot,$now)));
        test('Private attempt counter caps repeated claims',function()use($state){installerWritePrivate($state.'/attempts',"0\n");for($i=0;$i<10;$i++)installerAttempt($state);rejected(fn()=>installerAttempt($state),429);verify(trim(file_get_contents($state.'/attempts'))==='10','Rejected attempt altered the counter');unlink($state.'/attempts');});
        installerWritePrivate($state.'/grant.json',json_encode($grant,JSON_THROW_ON_ERROR));installerWritePrivate($state.'/install.lock','');
        $context=installerContext();$built=installerBuildConfig($grant,'Synthetic-db-fixture','Synthetic-owner-password-123!');
        test('Changed grant is re-read before commit',function()use($context,$state,$grant,$built,$config){
            file_put_contents($state.'/grant.json',json_encode(array_replace($grant,['db_host'=>'127.0.0.1']),JSON_THROW_ON_ERROR));
            $lock=installerLock($state);try{rejected(fn()=>installerCommit($context,$built));}finally{flock($lock,LOCK_UN);fclose($lock);}
            verify(!file_exists($config)&&!file_exists($state.'/install.used'),'Changed grant produced installation state');
            file_put_contents($state.'/grant.json',json_encode($grant,JSON_THROW_ON_ERROR));
        });
        test('Expiry during a database check prevents commit',function()use($context,$state,$grant,$built,$config){
            file_put_contents($state.'/grant.json',json_encode(array_replace($grant,['expires_at'=>time()-1]),JSON_THROW_ON_ERROR));
            $lock=installerLock($state);try{rejected(fn()=>installerCommit($context,$built),404);}finally{flock($lock,LOCK_UN);fclose($lock);}
            verify(!file_exists($config)&&!file_exists($state.'/install.used'),'Expired grant produced installation state');
            file_put_contents($state.'/grant.json',json_encode($grant,JSON_THROW_ON_ERROR));
        });
        test('Concurrent locked commits preserve one configuration and permanent consumed state',function()use($fixture,$state,$docroot,$config){
            $gate=$fixture.'/commit-go';$children=[];
            foreach([1,2] as $attempt){$process=proc_open([PHP_BINARY,'-n',__FILE__,'--race-commit',$state,$gate,$docroot],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);verify(is_resource($process),'Cannot start synthetic commit');fclose($pipes[0]);$children[]=[$process,$pipes];}
            file_put_contents($gate,'go');$statuses=[];
            foreach($children as [$process,$pipes]){stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$statuses[]=proc_close($process);}
            sort($statuses);verify($statuses===[0,2],'Concurrent install did not produce exactly one winner');
            verify(is_file($config)&&is_file($state.'/install.used')&&is_file($state.'/installed.json'),'Install completion state incomplete');
            verify((fileperms($config)&0777)===0600,'Configuration is not owner-only');
            $saved=require $config;verify($saved['origin']==='https://university26.ivyro.net','Wrong committed configuration');
            $before=hash_file('sha256',$config);rejected(fn()=>installerContext(),409);verify(hash_file('sha256',$config)===$before,'Replay modified configuration');
            unlink($config);unlink($state.'/installed.json');rejected(fn()=>installerContext(),409);
        });
        $guardApp=$docroot.'/app';$guardPrivate=$docroot.'/private';
        mkdir($guardApp,0755);mkdir($guardPrivate,0700);mkdir($guardPrivate.'/media',0700);mkdir($guardPrivate.'/cache',0700);mkdir($guardPrivate.'/install.private',0700);mkdir($guardPrivate.'/install.private/sessions',0700);
        foreach([$guardApp,$guardPrivate] as $directory){file_put_contents($directory.'/.htaccess',$guardBytes);chmod($directory.'/.htaccess',0644);}
        $actualLayout=['document_root'=>$docroot,'app'=>$guardApp,'private'=>$guardPrivate,'guard_sha256'=>$guardHash];
        $actualProof=array_replace($proof,['layout_sha256'=>icu26GuardedFingerprint($actualLayout),'verified_at'=>time()]);
        $marker=$guardPrivate.'/access-boundary.json';
        test('Guarded layout without deployment proof is denied',fn()=>rejected(fn()=>icu26GuardedLayout(true)));
        installerWritePrivate($marker,json_encode($actualProof,JSON_THROW_ON_ERROR));
        test('Verified guarded layout allows only exact purposes',function()use($guardPrivate,$guardApp){
            icu26GuardedLayout(true);verify(icu26GuardedApp($guardApp),'Exact guarded app rejected');
            foreach(['config'=>'/config.private.php','media'=>'/media','cache'=>'/cache','installer'=>'/install.private'] as $purpose=>$suffix)
                verify(icu26GuardedPrivate($guardPrivate.$suffix,$purpose,true),'Verified purpose rejected');
            verify(!icu26GuardedPrivate($guardPrivate.'/different.php','config',true),'Arbitrary secret file allowed');
            verify(!icu26GuardedPrivate($guardPrivate.'/media','unknown',true),'Unknown purpose allowed');
            verify(!icu26GuardedApp(dirname($guardApp)),'Public root treated as protected app');
        });
        foreach([$guardApp,$guardPrivate] as $directory){
            test('Changed guard rule denies '.$directory,function()use($directory,$guardBytes){file_put_contents($directory.'/.htaccess',"Require all granted\n");clearstatcache();rejected(fn()=>icu26GuardedLayout(true));file_put_contents($directory.'/.htaccess',$guardBytes);clearstatcache();});
        }
        test('World-readable verification marker rejected',function()use($marker){chmod($marker,0644);clearstatcache();rejected(fn()=>icu26GuardedLayout(true));chmod($marker,0600);clearstatcache();});
        test('Group-writable app and nonprivate storage permissions rejected',function()use($guardApp,$guardPrivate){chmod($guardApp,0775);clearstatcache();rejected(fn()=>icu26GuardedLayout(true));chmod($guardApp,0755);chmod($guardPrivate,0755);clearstatcache();rejected(fn()=>icu26GuardedLayout(true));chmod($guardPrivate,0700);clearstatcache();});
        test('Symlink verification marker rejected',function()use($marker){rename($marker,$marker.'.saved');symlink($marker.'.saved',$marker);clearstatcache();rejected(fn()=>icu26GuardedLayout(true));unlink($marker);rename($marker.'.saved',$marker);clearstatcache();});
        test('Symlink guard and private storage rejected',function()use($guardPrivate){
            $guard=$guardPrivate.'/.htaccess';rename($guard,$guard.'.saved');symlink($guard.'.saved',$guard);clearstatcache();rejected(fn()=>icu26GuardedLayout(true));unlink($guard);rename($guard.'.saved',$guard);
            rename($guardPrivate,$guardPrivate.'-saved');symlink($guardPrivate.'-saved',$guardPrivate);clearstatcache();rejected(fn()=>icu26GuardedLayout(true));unlink($guardPrivate);rename($guardPrivate.'-saved',$guardPrivate);clearstatcache();
        });
        test('Old marker permits established guarded runtime but blocks installation',function()use($marker,$actualProof){file_put_contents($marker,json_encode(array_replace($actualProof,['verified_at'=>time()-3601]),JSON_THROW_ON_ERROR));clearstatcache();rejected(fn()=>icu26GuardedLayout(true));icu26GuardedLayout(false);file_put_contents($marker,json_encode($actualProof,JSON_THROW_ON_ERROR));clearstatcache();});
        foreach(['bootstrap.php','guarded-layout.php','installer.php'] as $name)copy(dirname(__DIR__).'/ivy/app/'.$name,$guardApp.'/'.$name);
        copy(dirname(__DIR__).'/ivy/public/runtime-loader.php',$docroot.'/runtime-loader.php');
        $runtimeConfig=array_replace($built,['media_dir'=>$guardPrivate.'/media']);
        installerWritePrivate($guardPrivate.'/config.private.php',"<?php\nreturn ".var_export($runtimeConfig,true).";\n");
        $worker=$docroot.'/guarded-runtime-worker.php';
        file_put_contents($worker,<<<'PHP'
<?php
declare(strict_types=1);
$root=$argv[1];$_SERVER['DOCUMENT_ROOT']=$root;$_SERVER['HTTP_HOST']='university26.ivyro.net';
$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['HTTP_ORIGIN']='https://university26.ivyro.net';
putenv('ICU26_CONFIG_PATH');putenv('ICU26_INSTALL_DIR');
$mode=$argv[2]??'';
if($mode==='different-config')putenv('ICU26_CONFIG_PATH='.$root.'/private/other.php');
try{
    require $root.'/runtime-loader.php';enforcePublicLayout();
    if($mode==='unknown-stat'){icu26GuardedPermissions($root.'/private/does-not-exist');echo "ready\n";exit;}
    if(in_array($mode,['installer-ready','installer-commit'],true)){
        require $root.'/app/installer.php';installerTransport(true);$context=installerContext();
        installerDirectory($context['directory'].'/sessions',$root,true);
        if($mode==='installer-commit'){
            $lock=installerLock($context['directory']);
            try{installerCommit($context,installerBuildConfig($context['grant'],'Synthetic-db-fixture','Synthetic-owner-password-123!'));}
            finally{flock($lock,LOCK_UN);fclose($lock);}
        }
        echo "ready\n";exit;
    }
    $value=config();if($value['origin']!=='https://university26.ivyro.net')exit(4);echo "ready\n";
}catch(Throwable $error){exit(2);}
PHP
        );
        $runtimeRead=function(string $mode='',bool $limited=false)use($worker,$docroot):bool {
            $command=[PHP_BINARY,'-n'];if($limited){$command[]='-d';$command[]='open_basedir='.$docroot;}$command[]=$worker;$command[]=$docroot;$command[]=$mode;
            $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);verify(is_resource($process),'Cannot start guarded runtime fixture');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return proc_close($process)===0&&$out==="ready\n";
        };
        test('Real runtime loader and config reader accept the verified protected layout',fn()=>verify($runtimeRead(),'Guarded runtime did not activate'));
        test('Actual open_basedir at DOCUMENT_ROOT permits verified guarded runtime',fn()=>verify($runtimeRead('',true),'Guarded runtime crossed its PHP filesystem boundary'));
        test('Guarded checks stop at DOCUMENT_ROOT while outside-root checks keep their full ancestor scope',function()use($fixture,$runtimeRead,$media,$docroot){
            chmod($fixture,0777);clearstatcache();
            try{
                verify($runtimeRead(),'Guarded runtime inspected a parent outside the approved document-root scope');
                verify($runtimeRead('',true),'Guarded runtime failed with an inaccessible host-owned parent');
                rejected(fn()=>installerDirectory($media,$docroot,true));
                rejected(fn()=>icu26CanonicalDirectory($media,true));
            }finally{chmod($fixture,0700);clearstatcache();}
        });
        test('Writable DOCUMENT_ROOT remains rejected under actual open_basedir',function()use($docroot,$runtimeRead){chmod($docroot,0775);clearstatcache();try{verify(!$runtimeRead('',true),'Writable document-root anchor was accepted');}finally{chmod($docroot,0700);clearstatcache();}});
        test('Missing stat within the approved root remains a rejection',fn()=>verify(!$runtimeRead('unknown-stat',true),'Unknown permissions were treated as safe'));
        test('An arbitrary subdirectory cannot replace the DOCUMENT_ROOT anchor',fn()=>rejected(fn()=>icu26CanonicalDirectory($guardPrivate.'/media',true,$guardPrivate)));
        test('A path outside DOCUMENT_ROOT cannot borrow its scoped anchor',fn()=>rejected(fn()=>icu26CanonicalDirectory($media,true,$docroot)));
        test('Real config reader rejects arbitrary public configuration',function()use($runtimeRead,$guardPrivate){copy($guardPrivate.'/config.private.php',$guardPrivate.'/other.php');chmod($guardPrivate.'/other.php',0600);verify(!$runtimeRead('different-config'),'Arbitrary guarded config accepted');unlink($guardPrivate.'/other.php');});
        test('Guarded config cannot bind a different site origin',function()use($runtimeRead,$guardPrivate,$runtimeConfig){$path=$guardPrivate.'/config.private.php';file_put_contents($path,"<?php\nreturn ".var_export(array_replace($runtimeConfig,['origin'=>'https://another-account.ivyro.net']),true).";\n");verify(!$runtimeRead(),'Wrong guarded origin accepted');file_put_contents($path,"<?php\nreturn ".var_export($runtimeConfig,true).";\n");});
        unlink($guardPrivate.'/config.private.php');
        $guardState=$guardPrivate.'/install.private';
        $guardGrant=array_replace($grant,['document_root'=>$docroot,'config_path'=>$guardPrivate.'/config.private.php','media_dir'=>$guardPrivate.'/media','issued_at'=>time()-1,'expires_at'=>time()+300]);
        installerWritePrivate($guardState.'/grant.json',json_encode($guardGrant,JSON_THROW_ON_ERROR));installerWritePrivate($guardState.'/install.lock','');installerWritePrivate($guardState.'/attempts',"0\n");
        test('Actual open_basedir permits validated guarded installer context',fn()=>verify($runtimeRead('installer-ready',true),'Guarded installer cannot validate inside its approved root'));
        test('Unsafe app, intermediate storage and session leaf remain rejected under open_basedir',function()use($guardApp,$guardPrivate,$guardState,$runtimeRead){
            foreach([$guardApp,$guardPrivate,$guardState,$guardState.'/sessions'] as $directory){$original=fileperms($directory)&0777;chmod($directory,0775);clearstatcache();try{verify(!$runtimeRead('installer-ready',true),'Unsafe in-root ancestor or leaf was accepted');}finally{chmod($directory,$original);clearstatcache();}}
        });
        test('In-root media symlink remains rejected under actual open_basedir',function()use($guardPrivate,$runtimeRead){$path=$guardPrivate.'/media';rename($path,$path.'-real');symlink($path.'-real',$path);clearstatcache();try{verify(!$runtimeRead('installer-ready',true),'Media symlink bypassed guarded containment');}finally{unlink($path);rename($path.'-real',$path);clearstatcache();}});
        test('Actual open_basedir permits one guarded configuration commit and rejects replay',function()use($runtimeRead,$guardPrivate,$guardState){
            verify($runtimeRead('installer-commit',true),'Guarded synthetic commit failed');
            verify(is_file($guardPrivate.'/config.private.php')&&is_file($guardState.'/install.used')&&is_file($guardState.'/installed.json'),'Guarded commit incomplete');
            verify((fileperms($guardPrivate.'/config.private.php')&0777)===0600,'Guarded configuration permissions widened');
            verify(!$runtimeRead('installer-ready',true),'Consumed guarded installation reopened');
            verify($runtimeRead('',true),'Guarded committed configuration is unreadable under PHP scope');
        });
        test('Missing proof never falls back to arbitrary public storage',function()use($marker,$guardPrivate,$docroot){unlink($marker);clearstatcache();verify(!icu26GuardedPrivate($guardPrivate.'/media','media'),'Missing proof permitted runtime storage');rejected(fn()=>installerDirectory($guardPrivate.'/media',$docroot,true));});
        test('Real runtime loader stops after its external proof is removed',fn()=>verify(!$runtimeRead(),'Runtime kept accepting a removed proof'));
    }
    echo "Installer validation passed: ".$passed." checks; ".$skipped." platform limitation(s). No live DB or hosting request was made.\n";
}finally{
    $_SERVER=$oldServer;putenv($oldConfig===false?'ICU26_CONFIG_PATH':'ICU26_CONFIG_PATH='.$oldConfig);putenv($oldState===false?'ICU26_INSTALL_DIR':'ICU26_INSTALL_DIR='.$oldState);
    // Delete only this exact synthetic fixture, never a configured server path.
    $remove=function(string $path)use(&$remove,$fixture):void {
        verify($path===$fixture||str_starts_with($path,$fixture.DIRECTORY_SEPARATOR),'Cleanup escaped the fixture');
        if(is_link($path)||is_file($path)){if(!is_link($path))@chmod($path,0600);unlink($path);return;}
        foreach(scandir($path)?:[] as $name)if($name!=='.'&&$name!=='..')$remove($path.DIRECTORY_SEPARATOR.$name);
        rmdir($path);
    };$remove($fixture);
}
