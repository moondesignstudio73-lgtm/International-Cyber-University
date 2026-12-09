<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
require ICU26_APP_DIR.'/school-notices.php';
securityHeaders();
header('Vary: Accept');

try {
    enforcePublicLayout();
    $requested=rtrim(path(),'/');
    if($requested!=='/school-notices'&&$requested!=='/school-notices/index.php')bad(404,'페이지를 찾을 수 없습니다.');
    if(!in_array(method(),['GET','HEAD'],true)){header('Allow: GET, HEAD');bad(405,'읽기만 가능한 페이지입니다.');}
    $format=$_GET['format']??null;
    if($format!==null&&!in_array($format,['json','html'],true))bad(400,'요청 형식을 확인해 주세요.');
    $asJson=$format==='json'||($format===null&&stripos($_SERVER['HTTP_ACCEPT']??'','application/json')!==false);
    if(!schoolNoticeFeedEnabled())bad(404,'학교 공식 공지 링크는 아직 운영되지 않습니다.');
    $notices=fetchSchoolNotices(method()!=='HEAD');
    if($notices===null)bad(503,'학교 공지를 잠시 불러오지 못했습니다. 학교 홈페이지에서 확인해 주세요.');
    if($asJson)sendJson(['notices'=>$notices]);
    header('Content-Type: text/html; charset=utf-8');
    if(method()!=='HEAD')echo schoolNoticeHtml($notices,$notices?null:'아직 등록된 학교 공지 링크가 없습니다.');
}catch(ClientProblem $e) {
    if(!empty($asJson))sendJson(['error'=>$e->getMessage()],$e->httpCode);
    http_response_code($e->httpCode);
    header('Content-Type: text/html; charset=utf-8');
    if(method()!=='HEAD')echo schoolNoticeHtml([],$e->getMessage());
}catch(Throwable $e){
    if(!empty($asJson))sendJson(['error'=>'학교 공지를 불러오지 못했습니다.'],503);
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    if(method()!=='HEAD')echo schoolNoticeHtml([],'학교 공지를 불러오지 못했습니다.');
}
