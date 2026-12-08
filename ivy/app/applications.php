<?php
declare(strict_types=1);

const APPLICATION_ID_PREFIX='application-';
const APPLICATION_TTL=90*86400;
const APPLICATION_CIPHER='aes-256-gcm';
function applicationFields(array $v): array {
    $name=field($v['name']??null,40);
    if(preg_match('/[\n\t]/',$name))bad(400,'이름을 확인해 주세요.');
    $sn=field($v['studentNumber']??null,12);
    if(!preg_match('/\A[0-9]{7,12}\z/D',$sn))bad(400,'학번은 숫자 7~12자리로 입력해 주세요.');
    $phone=field($v['phone']??null,26);
    if(!preg_match('/\A(?:\+82|0082)?[0-9 ()-]{8,24}\z/D',$phone))bad(400,'유효한 전화번호를 입력해 주세요.');
    $digits=preg_replace('/[^0-9]/','',$phone);
    if(str_starts_with($phone,'+82'))$digits='0'.ltrim(substr($digits,2),'0');
    if(str_starts_with($phone,'0082'))$digits='0'.ltrim(substr($digits,4),'0');
    if(!preg_match('/\A0[1-9][0-9]{7,9}\z/D',$digits))bad(400,'유효한 국내 전화번호를 입력해 주세요.');
    $email=field($v['email']??null,160);
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))bad(400,'유효한 이메일 주소를 입력해 주세요.');
    return ['name'=>$name,'studentNumber'=>$sn,'phone'=>$digits,'email'=>$email];
}
function applicationKey(): string {
    $c=config();$value=$c['application_key']??null;
    if(!is_string($value)||!preg_match('/\A[a-f0-9]{64}\z/iD',$value)||hash_equals(strtolower($c['rate_key']),strtolower($value))||!function_exists('openssl_encrypt')||!function_exists('openssl_decrypt'))
        throw new RuntimeException('Private intake key unavailable');
    return hex2bin($value);
}
function applicationAad(string $id): string {
    if(!isUuid($id))throw new RuntimeException('Invalid intake identifier');
    return 'icu26:application:v1:'.$id;
}
function sealApplication(string $id,array $v,string $key): string {
    if(strlen($key)!==32)throw new RuntimeException('Invalid intake key');
    $iv=random_bytes(12);$tag='';
    $clear=json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $cipher=openssl_encrypt($clear,APPLICATION_CIPHER,$key,OPENSSL_RAW_DATA,$iv,$tag,applicationAad($id),16);
    if($cipher===false||strlen($tag)!==16)throw new RuntimeException('Private intake encryption unavailable');
    return 'v1.'.base64_encode($iv.$tag.$cipher);
}
function openApplication(string $id,string $payload,string $key): array {
    $v=str_starts_with($payload,'v1.')?base64_decode(substr($payload,3),true):false;
    if($v===false||strlen($v)<29||strlen($key)!==32)throw new RuntimeException('Invalid private intake envelope');
    $data=openssl_decrypt(substr($v,28),APPLICATION_CIPHER,$key,OPENSSL_RAW_DATA,substr($v,0,12),substr($v,12,16),applicationAad($id));
    if($data===false)throw new RuntimeException('Private intake decryption failed');
    $fields=json_decode($data,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($fields))throw new RuntimeException('Invalid private intake data');
    foreach(['name','studentNumber','phone','email'] as $field)if(!is_string($fields[$field]??null))throw new RuntimeException('Invalid private intake data');
    return array_intersect_key($fields,array_flip(['name','studentNumber','phone','email']));
}
function trimApplications(PDO $db): void {
    sql($db,'DELETE FROM community_applications WHERE expires_at <= ? ORDER BY expires_at LIMIT 100',[utcTime()]);
}
function acceptApplication(PDO $db,array $values): void {
    $key=applicationKey();
    $id=uuid();
    $payload=sealApplication($id,$values,$key);
    $now=time();
    // Single INSERT uses the PDO MySQL default autocommit transaction.
    sql($db,"INSERT INTO community_applications(id,status,payload,created_at,expires_at) VALUES(?,'pending',?,?,?)",
        [$id,$payload,utcTime($now),utcTime($now+APPLICATION_TTL)]);
}
function applicationQueue(PDO $db): array {
    trimApplications($db);
    $rows=sql($db,"SELECT id,status,payload,created_at FROM community_applications WHERE expires_at > ? ORDER BY (status='pending') DESC,created_at DESC,id DESC LIMIT 80",[utcTime()])->fetchAll();
    if(!$rows)return [];
    $key=applicationKey();$out=[];
    foreach($rows as $r){
        $out[]=['id'=>APPLICATION_ID_PREFIX.$r['id'],'type'=>'application','createdAt'=>$r['created_at'],'status'=>$r['status']]+openApplication($r['id'],$r['payload'],$key);
    }
    return $out;
}
function moderateApplication(PDO $db,string $id,string $action): string {
    if($action==='reject'){
        sql($db,'DELETE FROM community_applications WHERE id=?',[$id]);
        return 'rejected';
    }
    if($action!=='approve')bad();
    $now=utcTime();
    sql($db,"UPDATE community_applications SET status='reviewed' WHERE id=? AND status='pending' AND expires_at > ?",[$id,$now]);
    if(!sql($db,"SELECT id FROM community_applications WHERE id=? AND status='reviewed' AND expires_at > ?",[$id,$now])->fetch())
        bad(404,'신청서를 찾을 수 없습니다.');
    return 'reviewed';
}
