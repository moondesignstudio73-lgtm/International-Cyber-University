<?php
declare(strict_types=1);

const ICU_OAUTH_TTL = 300;

function oauthProviders(): array {
    return [
        'kakao' => [
            'authorize' => 'https://kauth.kakao.com/oauth/authorize',
            'token' => 'https://kauth.kakao.com/oauth/token',
            'profile' => 'https://kapi.kakao.com/v2/user/me',
            'pkce' => true,
        ],
        'naver' => [
            'authorize' => 'https://nid.naver.com/oauth2.0/authorize',
            'token' => 'https://nid.naver.com/oauth2.0/token',
            'profile' => 'https://openapi.naver.com/v1/nid/me',
            // Naver's standard OAuth flow does not document PKCE. It is not
            // interchangeable with their separate OIDC flow.
            'pkce' => false,
        ],
    ];
}

function oauthCredential(array $site, string $provider): ?array {
    $known = oauthProviders()[$provider] ?? null;
    $keys = $site['oauth'][$provider] ?? null;
    $origin = $site['origin'] ?? null;
    if (!$known || !is_array($keys) || ($keys['enabled'] ?? false) !== true
        || !is_string($origin) || !preg_match('~\Ahttps://[a-z0-9.-]+(?::[1-9][0-9]{0,4})?\z~D', $origin)) {
        return null;
    }
    foreach (['client_id', 'client_secret'] as $key) {
        if (!is_string($keys[$key] ?? null) || !preg_match('/\A[A-Za-z0-9._~-]{8,256}\z/D', $keys[$key])) {
            return null;
        }
    }
    return $known + [
        'client_id' => $keys['client_id'],
        'client_secret' => $keys['client_secret'],
        'redirect_uri' => $origin.'/member/oauth/'.$provider.'/callback',
    ];
}

function oauthProviderEnabled(string $provider): bool {
    if (!function_exists('curl_init') || !function_exists('memberMasterKey') || !function_exists('openssl_encrypt')) return false;
    try {
        memberMasterKey();
        return oauthCredential(config(), $provider) !== null;
    }
    catch (Throwable $e) { return false; }
}

function oauthBase64Url(string $bytes): string {
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function oauthCreateFlow(string $provider, bool $pkce, ?int $now = null): array {
    return [
        'provider' => $provider,
        'state' => oauthBase64Url(random_bytes(32)),
        'verifier' => $pkce ? oauthBase64Url(random_bytes(48)) : '',
        'expires' => ($now ?? time()) + ICU_OAUTH_TTL,
    ];
}

/** Consume a matching provider-specific, session-bound challenge once. */
function oauthConsumeFlow(array &$session, string $provider, mixed $state, ?int $now = null): ?array {
    $flow = $session['flow'] ?? null;
    if (!is_array($flow) || ($flow['provider'] ?? '') !== $provider) return null;
    if (!is_string($state) || !is_string($flow['state'] ?? null)
        || strlen($state) !== 43 || !hash_equals($flow['state'], $state)) return null;
    unset($session['flow']);
    if (!is_int($flow['expires'] ?? null) || ($now ?? time()) >= $flow['expires']) return null;
    return $flow;
}

function oauthAuthorizeUrl(array $c, array $flow): string {
    $q = ['client_id' => $c['client_id'], 'redirect_uri' => $c['redirect_uri'],
          'response_type' => 'code', 'state' => $flow['state']];
    if ($c['pkce']) {
        $q['code_challenge'] = oauthBase64Url(hash('sha256', $flow['verifier'], true));
        $q['code_challenge_method'] = 'S256';
    }
    return $c['authorize'].'?'.http_build_query($q, '', '&', PHP_QUERY_RFC3986);
}

/** Bounded TLS-only requests to the fixed provider API endpoints. */
function oauthHttpsJson(string $url, ?array $form = null, ?string $bearer = null): array {
    $allow = [];
    foreach (oauthProviders() as $provider) {
        $allow[] = $provider['token'];
        $allow[] = $provider['profile'];
    }
    if (!in_array($url, $allow, true) || !function_exists('curl_init')) throw new RuntimeException('Provider unavailable');
    $curl = curl_init($url);
    if ($curl === false) throw new RuntimeException('Provider unavailable');
    $body = '';
    $headers = ['Accept: application/json'];
    $options = [
        CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_PROXY => '',
        CURLOPT_MAXREDIRS => 0,
        CURLOPT_WRITEFUNCTION => static function($handle, string $chunk) use (&$body): int {
            if (strlen($chunk) + strlen($body) > 65536) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ];
    if ($form !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($form, '', '&', PHP_QUERY_RFC3986);
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if ($bearer !== null) $headers[] = 'Authorization: Bearer '.$bearer;
    $options[CURLOPT_HTTPHEADER] = $headers;
    try {
        if (!curl_setopt_array($curl, $options) || curl_exec($curl) !== true
            || curl_getinfo($curl, CURLINFO_HTTP_CODE) !== 200) {
            throw new RuntimeException('Provider unavailable');
        }
        $data = json_decode($body, true, 16, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($data)) throw new RuntimeException('Provider unavailable');
        return $data;
    } finally {
        curl_close($curl);
    }
}

/** An injectable transport allows tests without provider calls or secrets. */
function oauthExchangeSubject(string $provider, array $c, array $flow, mixed $code, ?callable $http = null): string {
    if (!is_string($code) || !preg_match('/\A[!-~]{1,2048}\z/D', $code)) throw new RuntimeException('Invalid authorization');
    $send = $http ?? 'oauthHttpsJson';
    $form = ['grant_type' => 'authorization_code', 'client_id' => $c['client_id'],
             'client_secret' => $c['client_secret'], 'code' => $code];
    if ($provider === 'kakao') {
        $form['redirect_uri'] = $c['redirect_uri'];
        $form['code_verifier'] = $flow['verifier'];
    } elseif ($provider === 'naver') {
        $form['state'] = $flow['state'];
    } else {
        throw new RuntimeException('Invalid provider');
    }
    $token = $send($c['token'], $form, null);
    $access = $token['access_token'] ?? null;
    if (isset($token['error']) || !is_string($access)
        || !preg_match('~\A[A-Za-z0-9._\~+/=-]{8,4096}\z~D', $access)
        || strcasecmp((string)($token['token_type'] ?? ''), 'Bearer') !== 0) {
        throw new RuntimeException('Invalid token');
    }
    $profile = $send($c['profile'], null, $access);
    if ($provider === 'kakao') {
        $raw = $profile['id'] ?? null;
        $id = is_int($raw) ? (string)$raw : $raw;
        if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,39}\z/D', $id)) throw new RuntimeException('Invalid profile');
    } else {
        $id = $profile['response']['id'] ?? null;
        if (($profile['resultcode'] ?? null) !== '00' || !is_string($id)
            || !preg_match('/\A[A-Za-z0-9._~-]{1,512}\z/D', $id)) throw new RuntimeException('Invalid profile');
    }
    // Separate app namespaces even if the operator later changes client ID.
    // The provider's immutable id, not email, is the identification input.
    return hash('sha256', $provider."\0".$c['client_id']."\0".$id);
}

