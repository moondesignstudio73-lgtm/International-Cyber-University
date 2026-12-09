<?php
declare(strict_types=1);

const PUBLIC_TYPES=['notice','discussion','photo'];
const MAX_UPLOAD=3145728;
const LIST_FIELDS='id,type,title,body,nickname,pinned,created_at,media_key';
function publicRow(array $r): array {
    $out=['id'=>$r['id'],'type'=>$r['type'],'title'=>$r['title'],'body'=>$r['body'],'nickname'=>$r['nickname'],'createdAt'=>$r['created_at'],'pinned'=>(bool)$r['pinned']];
    if($r['type']==='photo'&&$r['media_key']!==''&&(!isset($r['status'])||in_array($r['status'],['approved','pending'],true)))$out['mediaUrl']='/media/'.$r['id'];
    if($r['type']==='notice'&&$r['id']==='e07ba2d8-6a74-41db-bf0a-202612190026'){
        $out['eventPoster']='/files/2026-yearend-poster.webp';
        $out['eventInquiry']='https://open.kakao.com/o/sXpm6Hti';
    }
    return $out;
}
function addPost(PDO $db,string $id,string $type,string $status,string $title,string $body,string $nickname,string $contact,bool $pinned,string $key=''): void {
    if($type==='interest'&&$status==='approved'||$type!=='interest'&&$contact!==''||$type!=='photo'&&$key!=='')throw new RuntimeException('Non-public data misrouted');
    sql($db,'INSERT INTO community_posts(id,type,status,title,body,nickname,contact,media_key,pinned,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$id,$type,$status,$title,$body,$nickname,$contact,$key,(int)$pinned,utcTime()]);
}
function mediaDir(): string {
    if(empty(config()['media_dir'])||!is_string(config()['media_dir']))throw new RuntimeException('Invalid media directory');
    $dir=realpath(config()['media_dir']);
    if($dir===false||!is_dir($dir)||(insidePublic($dir)&&(!icu26PathSame(config()['media_dir'],$dir)||is_link(config()['media_dir'])||!icu26GuardedPrivate($dir,'media'))))throw new RuntimeException('Invalid media directory');
    return $dir;
}
function filepath(string $key): string {
    if(!preg_match('/\A([a-f0-9-]{36})\.jpg\z/D',$key,$m)||!isUuid($m[1]))throw new RuntimeException('Invalid media key');
    return mediaDir().DIRECTORY_SEPARATOR.$key;
}
function deleteMedia(string $key): void {
    if($key==='')return;
    // Unlink a path only after validating each component and the outside-webroot directory.
    $name=filepath($key);
    if(is_file($name)||is_link($name))@unlink($name);
}
function newPhoto(string $id): string {
    $f=$_FILES['photo']??null;
    if(!is_array($f)||is_array($f['error']??null)||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)
        bad(in_array($f['error']??null,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?413:400,'사진은 3MB 이하로 선택해 주세요.');
    if(count($_FILES)!==1||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))bad();
    $p=$f['tmp_name'];$size=filesize($p);if(!$size||$size>MAX_UPLOAD)bad(413,'사진은 3MB 이하로 선택해 주세요.');
    if(!class_exists('finfo')||!function_exists('imagecreatetruecolor')||!function_exists('imagejpeg'))bad(503,'현재 이 서버에서 사진 변환을 사용할 수 없습니다.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($p);
    $decode=['image/jpeg'=>'imagecreatefromjpeg','image/png'=>'imagecreatefrompng','image/webp'=>'imagecreatefromwebp'][$mime]??null;
    $desc=@getimagesize($p);
    if(!$decode||$mime!==strtolower((string)($f['type']??''))||!$desc||($desc['mime']??null)!==$mime)
        bad(400,'JPG, PNG, WebP 형식의 일반 사진을 선택해 주세요.');
    if(!function_exists($decode))bad(415,'이 서버에서 읽을 수 없는 사진 형식입니다. JPG로 저장한 뒤 다시 시도해 주세요.');
    [$w,$h]=$desc;
    if($w<1||$h<1||max($w,$h)>6000||$w*$h>12000000)bad(400,'사진 크기를 줄인 뒤 다시 넣어 주세요.');
    $from=@$decode($p);if(!$from)bad(400,'사진을 읽지 못했습니다.');
    $key=$id.'.jpg';$name=filepath($key);$tmp=tempnam(mediaDir(),'upload-');
    if($tmp===false)throw new RuntimeException('Cannot write');
    try {
        $scale=min(1,1600/max($w,$h));$dw=max(1,(int)round($w*$scale));$dh=max(1,(int)round($h*$scale));
        $to=imagecreatetruecolor($dw,$dh);if(!$to)throw new RuntimeException('Cannot encode image');
        imagefill($to,0,0,imagecolorallocate($to,255,255,255));
        if(!imagecopyresampled($to,$from,0,0,0,0,$dw,$dh,$w,$h)||!imagejpeg($to,$tmp,88))throw new RuntimeException('Cannot encode image');
        if(!chmod($tmp,0600)||!rename($tmp,$name))throw new RuntimeException('Cannot store image');
    } finally {if(is_file($tmp))@unlink($tmp);}
    return $key;
}
function collectExpired(PDO $db): void {
    $cutoff=utcTime(time()-90*86400);
    $condition="created_at < ? AND (type='interest' OR status IN ('pending','rejected','hidden'))";
    $rows=sql($db,'SELECT id,media_key FROM community_posts WHERE '.$condition.' ORDER BY created_at LIMIT 24',[$cutoff])->fetchAll();
    foreach($rows as $x) {
        $d=sql($db,'DELETE FROM community_posts WHERE id=? AND '.$condition,[$x['id'],$cutoff]);
        if($d->rowCount()===1)deleteMedia($x['media_key']);
    }
}
function moderatePost(PDO $db,string $id,string $action): string {
    try {
        $db->beginTransaction();
        $r=sql($db,'SELECT type,status,media_key FROM community_posts WHERE id=? FOR UPDATE',[$id])->fetch();
        if(!$r)bad(404,'게시물을 찾을 수 없습니다.');
        $status=$action==='approve'?($r['type']==='interest'?'reviewed':'approved'):($action==='hide'?'hidden':'rejected');
        if($status===$r['status']){$db->commit();return $status;}
        if($r['status']==='rejected')bad(409,'반려된 항목입니다.');
        if($status==='rejected'){
            sql($db,"UPDATE community_posts SET status=?,title='',body='',nickname='',contact='',media_key='' WHERE id=?",[$status,$id]);
        } else {sql($db,'UPDATE community_posts SET status=? WHERE id=?',[$status,$id]);}
        $db->commit();
        if($status==='rejected')deleteMedia($r['media_key']);
        return $status;
    } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
