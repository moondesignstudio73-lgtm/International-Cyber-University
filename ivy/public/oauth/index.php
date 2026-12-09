<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/runtime-loader.php';
require_once ICU26_APP_DIR.'/members.php';
require_once ICU26_APP_DIR.'/social-oauth.php';

securityHeaders();
header('Content-Type: text/html; charset=utf-8');

function oauthRedirect(string $path): void {
    header('Location: '.$path,true,303);
    exit;
}
function oauthView(string $top, string $details, string $extra='', int $status=200): void {
    http_response_code($status);
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="referrer" content="same-origin"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.e($top).' | 26�й� Ŀ�´�Ƽ</title><link rel="stylesheet" href="/style.css"></head><body><main class="wrap"><section class="section panel"><h1>'.e($top).'</h1><p>'.e($details).'</p>'.$extra.'<p><a href="/member/login">�α��� ȭ������</a> �� <a href="/">Ŀ�´�Ƽ Ȩ</a></p></section></main></body></html>';
    exit;
}
function oauthProblem(string $message='�����α����� �Ϸ����� ���߽��ϴ�. �α��� ȭ�鿡�� �ٽ� �õ��� �ּ���.'): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        // Never expose provider query error values in the URL, page, or app log.
        $_SESSION['oauth_message'] = $message;
        oauthRedirect('/member/oauth/result');
    }
    oauthView('�����α��� �ȳ�',$message,'',400);
}
function oauthFinishMember(array $member): void {
    if (!in_array($member['status'] ?? null,['pending','active'],true)
        || !is_string($member['id'] ?? null)) {
        oauthProblem('�� �������� �α����� �� �����ϴ�. ������� ������ �ּ���.');
    }
    unset($_SESSION['flow'],$_SESSION['oauth_pending']);
    memberLoginSession($member['id']);
    oauthRedirect('/member/profile');
}
function oauthAppFingerprint(array $credential): string {
    return hash('sha256',$credential['client_id']);
}
function oauthRenderForm(): void {
    $token = e(memberSessionToken());
    $form = '<form method="post" action="/member/oauth/complete" class="panel" autocomplete="on">'
        .'<input type="hidden" name="csrf" value="'.$token.'">'
        .'<label for="oauth-name">����</label><input id="oauth-name" name="name" maxlength="50" required autocomplete="name">'
        .'<label for="oauth-nickname">�г��� (����)</label><input id="oauth-nickname" name="nickname" maxlength="40" autocomplete="nickname">'
        .'<p>�г����� �Է����� ������ ������ �⺻������ �����մϴ�.</p>'
        .'<label class="check"><input type="checkbox" name="consent" value="yes" required> 26�й� Ŀ�´�Ƽ ȸ�� ������ �ʿ��� ����, �г��� �� ���� �ĺ����� ó���� �����մϴ�.</label>'
        .'<button type="submit" class="button">���� ��û</button></form>';
    oauthView('�������� ������','ȸ�� ���� ������ �Է��� �ּ���. ������������ ��� ������ �ο����� �ʽ��ϴ�.',$form);
}

try {
    enforcePublicLayout();
    $route = path();
    $verb = method();
    if ($route === '/member/oauth/result' && $verb === 'GET') {
        $message = '�α��� ȭ�鿡�� �ٽ� �õ��� �ּ���.';
        if (memberSessionOpen(false)) {
            if (is_string($_SESSION['oauth_message'] ?? null)) $message = $_SESSION['oauth_message'];
            unset($_SESSION['oauth_message']);
        }
        oauthView('�����α��� �ȳ�',$message);
    }
    if ($route === '/member/oauth/complete' && in_array($verb, ['GET','POST'], true)) {
        if (!memberSessionOpen(false)) oauthProblem();
        $pending = $_SESSION['oauth_pending'] ?? null;
        $c = is_array($pending) ? oauthCredential(config(), $pending['provider'] ?? '') : null;
        if (!$c || ($pending['expires'] ?? 0) <= time()
            || !hash_equals(oauthAppFingerprint($c), $pending['app'] ?? '')) {
            unset($_SESSION['oauth_pending']);
            oauthProblem('���� �ð��� �������ϴ�. �ٽ� �����α����� �ּ���.');
        }
        if ($verb === 'GET') oauthRenderForm();
        sameOrigin();
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) bad(413);
        memberCsrf($_POST['csrf'] ?? null);
        if (($_POST['consent'] ?? null) !== 'yes') bad(400,'���� ���ǰ� �ʿ��մϴ�.');
        if (memberCurrent(db()) !== null) oauthRedirect('/member/profile');
        $name = field($_POST['name'] ?? null,50);
        $nickname = field($_POST['nickname'] ?? null,40,false);
        $member = memberOAuthOnboard(db(),$pending['provider'],$pending['subject'],$name,'',$nickname,true);
        oauthFinishMember($member);
    }
    if ($verb !== 'GET' || !preg_match('~\A/member/oauth/(kakao|naver)(/callback)?\z~D',$route,$matches)) {
        oauthView('ã�� �� ���� ������','�ùٸ� �α��� ��ο��� �ٽ� �õ��� �ּ���.','',404);
    }
    $provider = $matches[1];
    $callback = isset($matches[2]);
    $c = oauthCredential(config(),$provider);
    if (!$c || !oauthProviderEnabled($provider)) oauthView('�����α��� �غ� ��','�� �α��� ������ ���� ������� �ʾҽ��ϴ�.','',503);
    if (!memberSessionOpen(!$callback)) oauthProblem();
    if (memberCurrent(db()) !== null) oauthRedirect('/member/profile');
    if (!$callback) {
        rateLimit(db(),'oauth-start',18,250);
        unset($_SESSION['oauth_pending']);
        $flow = oauthCreateFlow($provider,$c['pkce']);
        $flow['app'] = oauthAppFingerprint($c);
        $_SESSION['flow'] = $flow;
        oauthRedirect(oauthAuthorizeUrl($c,$flow));
    }
    $flow = oauthConsumeFlow($_SESSION,$provider,$_GET['state'] ?? null);
    if (!$flow || !hash_equals(oauthAppFingerprint($c), $flow['app'] ?? '')) oauthProblem();
    if (array_key_exists('error',$_GET)) oauthProblem('�����α����� ��ҵƽ��ϴ�. �α��� ȭ�鿡�� �ٽ� ������ �� �ֽ��ϴ�.');
    $subject = oauthExchangeSubject($provider,$c,$flow,$_GET['code'] ?? null);
    $member = memberOAuthLookup(db(),$provider,$subject);
    if ($member !== null) oauthFinishMember($member);
    $_SESSION['oauth_pending'] = ['provider'=>$provider,'subject'=>$subject,'expires'=>time()+ICU_OAUTH_TTL,'app'=>oauthAppFingerprint($c)];
    oauthRedirect('/member/oauth/complete');
} catch (ClientProblem $error) {
    oauthView('�Է��� Ȯ���� �ּ���',$error->getMessage(),'<p><a href="/member/oauth/complete">���� ������� ���ư���</a></p>',$error->httpCode);
} catch (Throwable $ex) {
    oauthProblem();
}
