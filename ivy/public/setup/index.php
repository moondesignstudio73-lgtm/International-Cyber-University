<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
require ICU26_APP_DIR.'/installer.php';
securityHeaders();header('Content-Type: text/html; charset=utf-8');

try{
    if(!in_array(method(),['GET','POST','HEAD'],true)||!in_array(path(),['/setup','/setup/','/setup/index.php'],true))bad(404,'�������� ã�� �� �����ϴ�.');
    installerTransport(method()==='POST');$context=installerContext();installerSession($context);
    if(method()==='POST'){
        if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)bad(413,'�Է� ������ �ʹ� Ů�ϴ�.');
        if(!preg_match('~\Aapplication/x-www-form-urlencoded(?:\s*;|\z)~i',$_SERVER['CONTENT_TYPE']??''))bad(415,'��û ������ �ùٸ��� �ʽ��ϴ�.');
        installerComplete($_POST,$context);
        echo '<!doctype html><html lang="ko"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>���� ���� �Ϸ�</title><h1>���� ������ �Ϸ��߽��ϴ�.</h1><p>��ġ ȭ���� �ٽ� ����� �� �����ϴ�.</p><p><a href="/admin">��� �α���</a></p></html>';
        exit;
    }
    if(method()==='HEAD')exit;
    $token=e(sessionToken());
    // Override the site's no-referrer policy for this same-origin form so the
    // browser sends its real Origin. The POST validator still rejects null.
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="referrer" content="same-origin"><meta name="viewport" content="width=device-width,initial-scale=1"><title>���� ��� ���� | 26�й� Ŀ�´�Ƽ</title><link rel="stylesheet" href="/style.css"></head><body><main class="wrap"><section class="section panel"><h1>���� ��� ����</h1><p>26�й� Ŀ�´�Ƽ�� DB ����� ��� ��й�ȣ�� �����մϴ�. ���� �Խñ۰� ��û���� �������� �ʽ��ϴ�.</p><form method="post" action="/setup/" autocomplete="off"><input type="hidden" name="csrf" value="'.$token.'"><p><label>���� ��ġ ��ȣ <input type="password" name="token" maxlength="128" autocomplete="off" required></label></p><p><label>university26 DB ��й�ȣ <input type="password" name="db_password" maxlength="512" autocomplete="off" required></label></p><p><label>��� ��й�ȣ <input type="password" name="admin_password" minlength="14" maxlength="72" autocomplete="new-password" required></label></p><p><label>��� ��й�ȣ Ȯ�� <input type="password" name="admin_confirmation" minlength="14" maxlength="72" autocomplete="new-password" required></label></p><p>��� ��й�ȣ�� 14~72����Ʈ�� �Է��� �ּ���. �⺻ ��й�ȣ�� �����ϴ�.</p><button class="button primary" type="submit">���� ���� �Ϸ��ϱ�</button></form></section></main></body></html>';
}catch(ClientProblem $error){http_response_code($error->httpCode);if(method()!=='HEAD')echo e($error->getMessage());}
catch(Throwable $error){http_response_code(503);if(method()!=='HEAD')echo '������ ���� ��ġ �غ� Ȯ�ε��� �ʾҽ��ϴ�. ��ڿ��� Ȯ���� �ּ���.';}
