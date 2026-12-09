<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/runtime-loader.php';
require_once ICU26_APP_DIR.'/members.php';
require_once ICU26_APP_DIR.'/social-oauth.php';
require_once ICU26_APP_DIR.'/site-chrome.php';

securityHeaders();
header('Content-Type: text/html; charset=utf-8');

function oauthRedirect(string $path): void {
    header('Location: '.$path,true,303);
    exit;
}
function oauthView(string $top, string $details, string $extra='', int $status=200, bool $withSiteChrome=false): void {
    http_response_code($status);
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="referrer" content="same-origin"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.e($top).' | 26학번 커뮤니티</title><link rel="stylesheet" href="/style.css?v=20261210b">'.($withSiteChrome?siteChromeHead():'').'</head><body'.($withSiteChrome?' data-site-chrome="yes"':'').'><main class="wrap"><section class="section panel"><h1>'.e($top).'</h1><p>'.e($details).'</p>'.$extra.'<p><a href="/member/login">로그인 화면으로</a> · <a href="/">커뮤니티 홈</a></p></section></main>'.($withSiteChrome?siteChromeMarkup():'').'</body></html>';
    exit;
}
function oauthProblem(string $message='간편로그인을 완료하지 못했습니다. 로그인 화면에서 다시 시도해 주세요.'): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        // Never expose provider query error values in the URL, page, or app log.
        $_SESSION['oauth_message'] = $message;
        oauthRedirect('/member/oauth/result');
    }
    oauthView('간편로그인 안내',$message,'',400);
}
function oauthFinishMember(array $member): void {
    if (!in_array($member['status'] ?? null,['pending','active'],true)
        || !is_string($member['id'] ?? null)) {
        oauthProblem('이 계정으로 로그인할 수 없습니다. 운영진에게 문의해 주세요.');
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
        .'<label for="oauth-name">성함</label><input id="oauth-name" name="name" maxlength="50" required autocomplete="name">'
        .'<label for="oauth-nickname">닉네임 (선택)</label><input id="oauth-nickname" name="nickname" maxlength="40" autocomplete="nickname">'
        .'<p>닉네임을 입력하지 않으면 성함을 기본값으로 설정합니다.</p>'
        .'<label class="check"><input type="checkbox" name="consent" value="yes" required> 26학번 커뮤니티 회원 관리에 필요한 성함, 닉네임 및 인증 식별값의 처리에 동의합니다.</label>'
        .'<button type="submit" class="button">가입 신청</button></form>';
    oauthView('간편가입 마무리','회원 가입 정보를 입력해 주세요. 간편가입으로 운영자 권한이 부여되지 않습니다.',$form,200,true);
}

try {
    enforcePublicLayout();
    $route = path();
    $verb = method();
    if ($route === '/member/oauth/result' && $verb === 'GET') {
        $message = '로그인 화면에서 다시 시도해 주세요.';
        if (memberSessionOpen(false)) {
            if (is_string($_SESSION['oauth_message'] ?? null)) $message = $_SESSION['oauth_message'];
            unset($_SESSION['oauth_message']);
        }
        oauthView('간편로그인 안내',$message);
    }
    if ($route === '/member/oauth/complete' && in_array($verb, ['GET','POST'], true)) {
        if (!memberSessionOpen(false)) oauthProblem();
        $pending = $_SESSION['oauth_pending'] ?? null;
        $c = is_array($pending) ? oauthCredential(config(), $pending['provider'] ?? '') : null;
        if (!$c || ($pending['expires'] ?? 0) <= time()
            || !hash_equals(oauthAppFingerprint($c), $pending['app'] ?? '')) {
            unset($_SESSION['oauth_pending']);
            oauthProblem('가입 시간이 끝났습니다. 다시 간편로그인해 주세요.');
        }
        if ($verb === 'GET') oauthRenderForm();
        sameOrigin();
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) bad(413);
        memberCsrf($_POST['csrf'] ?? null);
        if (($_POST['consent'] ?? null) !== 'yes') bad(400,'가입 동의가 필요합니다.');
        if (memberCurrent(db()) !== null) oauthRedirect('/member/profile');
        $name = field($_POST['name'] ?? null,50);
        $nickname = field($_POST['nickname'] ?? null,40,false);
        $member = memberOAuthOnboard(db(),$pending['provider'],$pending['subject'],$name,'',$nickname,true);
        oauthFinishMember($member);
    }
    if ($verb !== 'GET' || !preg_match('~\A/member/oauth/(kakao|naver)(/callback)?\z~D',$route,$matches)) {
        oauthView('찾을 수 없는 페이지','올바른 로그인 경로에서 다시 시도해 주세요.','',404);
    }
    $provider = $matches[1];
    $callback = isset($matches[2]);
    $c = oauthCredential(config(),$provider);
    if (!$c || !oauthProviderEnabled($provider)) oauthView('간편로그인 준비 중','이 로그인 수단은 아직 연결되지 않았습니다.','',503);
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
    if (array_key_exists('error',$_GET)) oauthProblem('간편로그인이 취소됐습니다. 로그인 화면에서 다시 시작할 수 있습니다.');
    $subject = oauthExchangeSubject($provider,$c,$flow,$_GET['code'] ?? null);
    $member = memberOAuthLookup(db(),$provider,$subject);
    if ($member !== null) oauthFinishMember($member);
    $_SESSION['oauth_pending'] = ['provider'=>$provider,'subject'=>$subject,'expires'=>time()+ICU_OAUTH_TTL,'app'=>oauthAppFingerprint($c)];
    oauthRedirect('/member/oauth/complete');
} catch (ClientProblem $error) {
    oauthView('입력을 확인해 주세요',$error->getMessage(),'<p><a href="/member/oauth/complete">가입 양식으로 돌아가기</a></p>',$error->httpCode);
} catch (Throwable $ex) {
    oauthProblem();
}
