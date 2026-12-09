<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
require ICU26_APP_DIR.'/installer.php';
securityHeaders();header('Content-Type: text/html; charset=utf-8');

try{
    if(!in_array(method(),['GET','POST','HEAD'],true)||!in_array(path(),['/setup','/setup/','/setup/index.php'],true))bad(404,'페이지를 찾을 수 없습니다.');
    installerTransport(method()==='POST');$context=installerContext();installerSession($context);
    if(method()==='POST'){
        if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)bad(413,'입력 내용이 너무 큽니다.');
        if(!preg_match('~\Aapplication/x-www-form-urlencoded(?:\s*;|\z)~i',$_SERVER['CONTENT_TYPE']??''))bad(415,'요청 형식이 올바르지 않습니다.');
        installerComplete($_POST,$context);
        echo '<!doctype html><html lang="ko"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>최초 설정 완료</title><h1>최초 설정을 완료했습니다.</h1><p>설치 화면은 다시 사용할 수 없습니다.</p><p><a href="/admin">운영진 로그인</a></p></html>';
        exit;
    }
    if(method()==='HEAD')exit;
    $token=e(sessionToken());
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>최초 운영자 설정 | 26학번 커뮤니티</title><link rel="stylesheet" href="/style.css"></head><body><main class="wrap"><section class="section panel"><h1>최초 운영자 설정</h1><p>26학번 커뮤니티의 DB 연결과 운영자 비밀번호를 설정합니다. 기존 게시글과 신청서는 변경하지 않습니다.</p><form method="post" action="/setup/" autocomplete="off"><input type="hidden" name="csrf" value="'.$token.'"><p><label>별도 설치 암호 <input type="password" name="token" maxlength="128" autocomplete="off" required></label></p><p><label>university26 DB 비밀번호 <input type="password" name="db_password" maxlength="512" autocomplete="off" required></label></p><p><label>운영자 비밀번호 <input type="password" name="admin_password" minlength="14" maxlength="72" autocomplete="new-password" required></label></p><p><label>운영자 비밀번호 확인 <input type="password" name="admin_confirmation" minlength="14" maxlength="72" autocomplete="new-password" required></label></p><p>운영자 비밀번호는 14~72바이트로 입력해 주세요. 기본 비밀번호는 없습니다.</p><button class="button primary" type="submit">최초 설정 완료하기</button></form></section></main></body></html>';
}catch(ClientProblem $error){http_response_code($error->httpCode);if(method()!=='HEAD')echo e($error->getMessage());}
catch(Throwable $error){http_response_code(503);if(method()!=='HEAD')echo '안전한 최초 설치 준비가 확인되지 않았습니다. 운영자에게 확인해 주세요.';}
