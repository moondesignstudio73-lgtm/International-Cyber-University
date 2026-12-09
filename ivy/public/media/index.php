<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
require ICU26_APP_DIR.'/repository.php';
securityHeaders("default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');
try {
    enforcePublicLayout();
    $id=substr(path(),7);
    if(!str_starts_with(path(),'/media/')||!isUuid($id)||!in_array(method(),['GET','HEAD'],true))bad(404,'사진을 찾을 수 없습니다.');
    $r=sql(db(),"SELECT status,media_key FROM community_posts WHERE id=? AND type='photo'",[$id])->fetch();
    if(!$r||$r['media_key']===''||($r['status']!=='approved'&&!($r['status']==='pending'&&activeAdmin())))
        bad(404,'사진을 찾을 수 없습니다.');
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    $file=filepath($r['media_key']);
    if(!is_file($file)||is_link($file)||!is_readable($file))bad(404,'사진을 찾을 수 없습니다.');
    $fp=fopen($file,'rb');if($fp===false)bad(404,'사진을 찾을 수 없습니다.');
    header('Content-Type: image/jpeg');
    header('Content-Disposition: inline; filename="photo.jpg"');
    header('Content-Length: '.fstat($fp)['size']);
    if(method()!=='HEAD')fpassthru($fp);fclose($fp);
} catch(ClientProblem $ex){sendJson(['error'=>$ex->getMessage()],$ex->httpCode);}
catch(Throwable $ex){sendJson(['error'=>'사진을 불러오지 못했습니다.'],503);}
