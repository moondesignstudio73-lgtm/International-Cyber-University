<?php
declare(strict_types=1);

/*
 * PHP 8.0+, PDO MySQL, GD (JPEG, PNG; WebP if accepted), Fileinfo, Sessions,
 * openssl/HTTPS, and InnoDB with utf8mb4; no Composer dependency.
 * Prefer serving only ivy/public, with app, schema and config outside the root.
 * The separately verified fixed app/private shared-hosting layout is supported
 * only through guarded-layout.php; arbitrary public-root storage stays denied.
 * ICU26_CONFIG_PATH may override the sibling config.private.php path.
 * A private PHP file outside www/public must return an array with:
 *   'dsn' => 'mysql:host=<host>;dbname=<name>;charset=utf8mb4',
 *   'db_user' => ...,
 *   'db_password' => ...,
 *   'origin' => 'https://site.example', // no trailing slash, exact canonical origin
 *   'media_dir' => '/absolute/private/path/icu26-media',
 *   'rate_key' => <64 hex characters from random_bytes(32)>,
 *   'application_key' => <separate 64 hex characters from random_bytes(32)>,
 *   'admin_password_hash' => <output of password_hash for one owner's strong password>.
 * Never commit secrets or use an unverified public-root path or default password.
 */
ini_set('display_errors','0');
ini_set('log_errors','0');
date_default_timezone_set('UTC');
require_once __DIR__.'/guarded-layout.php';

final class ClientProblem extends RuntimeException {
    public function __construct(public int $httpCode, string $msg) {parent::__construct($msg);}
}
function bad(int $status=400, string $msg='입력 내용을 확인해 주세요.'): void {
    throw new ClientProblem($status,$msg);
}
function securityHeaders(string $policy="default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' blob: data:; connect-src 'self'; font-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'"): void {
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Content-Security-Policy: '.$policy);
}
function sendJson(array $value,int $code=200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    if (method()!=='HEAD') echo json_encode($value,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    exit;
}
function config(): array {
    static $value;
    if (isset($value)) return $value;
    $s=runtimeConfigPath();
    if(!is_file($s)||!is_readable($s))throw new RuntimeException('Not configured');
    $real=realpath($s);
    if($real===false||(insidePublic($real)&&(!icu26PathSame($s,$real)||is_link($s)||!icu26GuardedPrivate($real,'config'))))throw new RuntimeException('Invalid config');
    $c=require $real;
    if(!is_array($c)||!is_string($c['origin']??null)||!preg_match('~\Ahttps://[a-z0-9.-]+(?::[1-9][0-9]{0,4})?\z~D',$c['origin']))throw new RuntimeException('Invalid config');
    if(insidePublic($real)&&$c['origin']!==ICU26_GUARDED_ORIGIN)throw new RuntimeException('Invalid guarded origin');
    if(!is_string($c['rate_key']??null)||!preg_match('/\A[a-f0-9]{64}\z/D',$c['rate_key']))throw new RuntimeException('Invalid rate key');
    return $value=$c;
}
function runtimeConfigPath(): string {
    $override=getenv('ICU26_CONFIG_PATH');if($override)return $override;
    $app=realpath(__DIR__);
    if($app!==false&&insidePublic($app))return icu26GuardedLayout()['private'].'/config.private.php';
    return dirname(__DIR__).'/config.private.php';
}
function insidePublic(string $path): bool {
    $path=rtrim($path,DIRECTORY_SEPARATOR);
    $docroot=(string)($_SERVER['DOCUMENT_ROOT']??'');
    foreach ([realpath(dirname(__DIR__).'/public'),$docroot!==''?realpath($docroot):false] as $base) {
        if($base!==false && ($path===$base||str_starts_with($path,rtrim($base,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)))return true;
    }
    return false;
}
function enforcePublicLayout(): void {
    $dir=realpath(__DIR__); if($dir===false||(insidePublic($dir)&&!icu26GuardedApp($dir)))throw new RuntimeException('Unsafe document root');
}
function db(): PDO {
    static $connection;
    if ($connection instanceof PDO) return $connection;
    $c=config();
    if(!is_string($c['dsn']??null)||!str_starts_with($c['dsn'],'mysql:'))throw new RuntimeException('Invalid database');
    return $connection=new PDO($c['dsn'],$c['db_user']??null,$c['db_password']??null,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}
function sql(PDO $db,string $statement,array $args=[]): PDOStatement {$s=$db->prepare($statement);$s->execute($args);return $s;}
function method(): string {return strtoupper($_SERVER['REQUEST_METHOD']??'GET');}
function path(): string {return explode('?',$_SERVER['REQUEST_URI']??'/',2)[0];}
function sameOrigin(): void {
    if(($_SERVER['HTTP_ORIGIN']??'')!==config()['origin'])bad(403,'이 사이트에서 다시 시도해 주세요.');
    $fetchSite=$_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin';
    if(!in_array($fetchSite,['same-origin','none'],true))bad(403,'이 사이트에서 다시 시도해 주세요.');
}
function sessionOpen(bool $create=false): bool {
    if(session_status()===PHP_SESSION_ACTIVE)return true;
    if(!$create && !isset($_COOKIE['ICU26_ADMIN']))return false;
    if(!is_string($_COOKIE['ICU26_ADMIN']??'') || !preg_match('/\A[A-Za-z0-9,-]{0,128}\z/D',$_COOKIE['ICU26_ADMIN']??''))return false;
    // HTTPS is mandatory (Secure cookie). Only override this for a trusted terminating
    // proxy at the web server level, never by blindly accepting forwarding headers.
    if(!in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true) && (int)($_SERVER['SERVER_PORT']??0)!==443)
        throw new RuntimeException('Run over HTTPS');
    ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); ini_set('session.use_trans_sid','0');
    session_name('ICU26_ADMIN');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    session_cache_limiter('nocache');
    if(!session_start())throw new RuntimeException('Session unavailable');
    return true;
}
function activeAdmin(): bool {
    if(!sessionOpen())return false;
    $now=time();
    if(($_SESSION['owner']??false)!==true||$now-(int)($_SESSION['started']??0)>28800||$now-(int)($_SESSION['seen']??0)>1800){
        unset($_SESSION['owner'],$_SESSION['started'],$_SESSION['seen']);return false;
    }
    $_SESSION['seen']=$now;return true;
}
function sessionToken(): string {
    return $_SESSION['csrf']??=bin2hex(random_bytes(32));
}
function csrf(mixed $provided): void {
    if(!is_string($provided)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$provided))bad(403,'페이지를 새로고침한 뒤 다시 시도해 주세요.');
}
function rateLimit(PDO $db,string $scope,int $perVisitor,int $global): void {
    $bucket=intdiv(time(),3600);
    $key=hex2bin(config()['rate_key']);
    $remote=filter_var($_SERVER['REMOTE_ADDR']??'',FILTER_VALIDATE_IP)?:'unknown';
    $entries=[hash_hmac('sha256',$scope.':global:'.$bucket,$key)=>$global,hash_hmac('sha256',$scope.':visitor:'.$bucket.':'.$remote,$key)=>$perVisitor];
    try{
        $db->beginTransaction();
        foreach($entries as $visitor=>$cap){
            sql($db,'INSERT IGNORE INTO community_limits(bucket,visitor,count) VALUES(?,?,0)',[$bucket,$visitor]);
            $row=sql($db,'SELECT count FROM community_limits WHERE bucket=? AND visitor=? FOR UPDATE',[$bucket,$visitor])->fetch();
            if(!$row||(int)$row['count']>=$cap){$db->rollBack();header('Retry-After: '.((($bucket+1)*3600)-time()));bad(429,'잠시 후 다시 시도해 주세요.');}
            sql($db,'UPDATE community_limits SET count=count+1 WHERE bucket=? AND visitor=?',[$bucket,$visitor]);
        }
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    sql($db,'DELETE FROM community_limits WHERE bucket < ? LIMIT 200',[$bucket-3]);
}
function field(mixed $v,int $max,bool $required=true): string {
    if ($v===null) $v='';
    if(!is_string($v))bad();
    $v=trim(str_replace(["\r\n","\r"],"\n",$v)," \t\n");
    if(($required&&$v==='')||strlen($v)>$max*4||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v))bad();
    $characters=preg_match_all('/./us',$v);
    if($characters===false||$characters>$max)bad();
    return $v;
}
function jsonInput(int $max=32768): array {
    if(!preg_match('/\Aapplication\/json(?:\s*;|\z)/i',$_SERVER['CONTENT_TYPE']??''))bad(415,'요청 형식이 올바르지 않습니다.');
    $len=(int)($_SERVER['CONTENT_LENGTH']??0);if($len>$max)bad(413,'등록 가능한 크기를 초과했습니다.');
    $body=file_get_contents('php://input',false,null,0,$max+1);
    if($body===false||strlen($body)>$max)bad(413,'등록 가능한 크기를 초과했습니다.');
    try{$v=json_decode($body,true,12,JSON_THROW_ON_ERROR);}catch(JsonException){bad(400,'입력 내용을 읽지 못했습니다.');}
    if(!is_array($v)||!str_starts_with(ltrim($body),'{'))bad();
    return $v;
}
function uuid(): string {
    $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
}
function isUuid(mixed $v): bool {return is_string($v)&&preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$v)===1;}
function utcTime(?int $seconds=null): string {return gmdate('Y-m-d\TH:i:s',$seconds??time()).'.000Z';}
function e(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
