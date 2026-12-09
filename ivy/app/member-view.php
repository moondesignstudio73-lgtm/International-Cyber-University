<?php
declare(strict_types=1);
require_once __DIR__.'/site-chrome.php';

/** Server-rendered and escaped templates for the Ivyro member routes. */
function renderMembersPage(array $props): void {
    $pages = [
        'signup' => ['회원가입', '함께 배우는 26.', '커뮤니티에서 사용할 계정 정보를 등록해 주세요. 가입한 뒤 운영진이 승인하면 회원으로 이용할 수 있습니다.'],
        'login' => ['로그인', '다시 반가워요.', '내 프로필과 닉네임을 확인할 수 있어요. 공지·게시판·사진은 로그인 없이도 볼 수 있습니다.'],
        'profile' => ['내 프로필', '내 정보와 닉네임.', '커뮤니티에서 나를 나타내는 표시 이름을 바꿀 수 있어요.'],
        'manage' => ['회원 관리', '커뮤니티 회원.', '운영진 전용입니다. 가입 현황과 회원의 이용 상태를 확인할 수 있어요.'],
        'logout' => ['로그아웃', '다음에 또 만나요.', '로그아웃 뒤에도 공지사항과 게시판을 볼 수 있어요.'],
    ];
    $view = is_string($props['view'] ?? null) && isset($pages[$props['view']]) ? $props['view'] : 'login';
    [$title,$heading,$lead] = $pages[$view];
    $v = is_array($props['values'] ?? null) ? $props['values'] : [];
    $m = is_array($props['member'] ?? null) ? $props['member'] : [];
    $providers = is_array($props['providers'] ?? null) ? $props['providers'] : [];
    $statuses = ['pending'=>'승인 대기','active'=>'사용 가능','suspended'=>'이용 정지','all'=>'전체'];
    $providerLabels = ['kakao'=>'카카오','naver'=>'네이버','email'=>'이메일','local'=>'이메일','normal'=>'이메일'];
    $filter = in_array($props['filter'] ?? null, array_keys($statuses), true) ? $props['filter'] : 'pending';
    $page = max(1, min(100,(int)($props['page'] ?? 1)));
    $escape = static function(mixed $item): string {return e(is_scalar($item)?(string)$item:'');};
    $csrf = is_string($props['csrfToken'] ?? null) ? $props['csrfToken'] : '';
    $token = static function() use ($csrf,$escape): void {
        if($csrf!=='') echo '<input type="hidden" name="csrf" value="'.$escape($csrf).'">';
    };
    $formats = static function(mixed $date): string {
        if(!is_string($date)||$date==='')return '—';
        try{return (new DateTimeImmutable($date,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Seoul'))->format('Y.m.d');}
        catch(Throwable){return '—';}
    };
    $available = [];
    foreach (['kakao','naver'] as $key) {
        $path = '/member/oauth/'.$key;
        $spec=$providers[$key]??null;
        if($spec===null)foreach($providers as $entry) if(is_array($entry) && in_array($key,[$entry['key']??null,$entry['provider']??null,$entry['id']??null],true)){$spec=$entry;break;}
        if($spec===true||$spec===$path||(is_array($spec)&&(($spec['enabled']??null)===true||($spec['ready']??null)===true||in_array($path,[$spec['href']??null,$spec['url']??null,$spec['path']??null],true)))){
            $available[$key]=$path;
        }
    }
    ?><!doctype html>
<html lang="ko"><head><meta charset="UTF-8"><meta name="referrer" content="same-origin"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><meta name="theme-color" content="#141414">
<title><?= $escape($title) ?> | 사회복지학과 26학번</title><link href="/style.css?v=20261210b" rel="stylesheet"><link href="/members.css" rel="stylesheet"><?= $view!=='manage'?siteChromeHead():'' ?></head>
<body<?= $view!=='manage'?' data-site-chrome="yes"':'' ?>><a class="skip" href="#main">본문 바로가기</a><header class="head"><div class="wrap head-inner"><a href="/" class="brand" aria-label="사회복지학과 26학번 홈"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><span><strong>사회복지학과 26학번</strong><small>국제사이버대학교 · 학우 커뮤니티</small></span></a>
<nav aria-label="주 메뉴"><a href="/#notice">공지</a><a href="/#discussion">게시판</a><a href="/#photo">활동사진</a><?php if($view==='manage'): ?><a href="/admin">운영자 홈</a><?php elseif($view==='profile'||$view==='logout'): ?><a href="/member/profile">내 프로필</a><?php else: ?><a href="/member/login">로그인</a><?php endif; ?></nav></div></header>
<main id="main" class="wrap member-main"><div class="member-layout<?= $view==='manage'?' is-admin':'' ?>">
<section class="member-intro" aria-labelledby="member-heading"><a class="member-back" href="<?= $view==='manage'?'/admin':'/' ?>"><?= $view==='manage'?'운영자 홈으로':'커뮤니티 홈으로' ?></a>
<div class="eyebrow"><span class="status-dot"></span>사회복지학과 26학번</div><h1 id="member-heading"><?= $escape($heading) ?></h1><p><?= $escape($lead) ?></p></section>
<section class="member-card" aria-labelledby="member-title"><div class="member-meta"><span aria-hidden="true">CLASS / 26</span><span><?= $view==='manage'?'운영진 전용':'회원 공간' ?></span></div><h2 id="member-title"><?= $escape($title) ?></h2>
<?php if(!empty($props['error'])): ?><p class="member-msg error" role="alert"><?= $escape($props['error']) ?></p>
<?php elseif(!empty($props['success'])): ?><p class="member-msg" role="status"><?= $escape($props['success']) ?></p><?php endif; ?>
<?php if($view==='signup'): ?>
<form action="/member/signup" method="post" class="member-form"><?php $token(); ?>
<label>이름<input name="name" autocomplete="name" maxlength="40" value="<?= $escape($v['name']??'') ?>" required></label>
<label>이메일<input name="email" type="email" autocomplete="email" maxlength="160" value="<?= $escape($v['email']??'') ?>" required></label>
<label>닉네임 (선택)<input name="nickname" autocomplete="nickname" maxlength="40" value="<?= $escape($v['nickname']??'') ?>" aria-describedby="nickname-note"></label>
<p id="nickname-note" class="member-help">비워 두면 입력한 이름을 사용합니다. 가입 후에도 바꿀 수 있어요.</p>
<label>비밀번호<input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required aria-describedby="password-note"></label>
<p id="password-note" class="member-help">다른 사이트와 겹치지 않는 12~72바이트의 비밀번호를 사용하세요.</p>
<label>비밀번호 확인<input name="passwordConfirm" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
<div class="trap" aria-hidden="true"><label>비워 둘 항목<input name="website" tabindex="-1" autocomplete="off"></label></div>
<details class="member-privacy"><summary>개인정보 수집 및 이용 안내</summary><p>등록한 이름·이메일·닉네임과 로그인 정보는 계정 운영과 이용에 사용하며, 계정을 유지하는 동안 보관합니다. 이름이나 프로필은 게시판에 자동으로 공개되지 않습니다. 글을 쓸 때 표시 이름으로 입력한 내용만 공개됩니다.</p></details>
<label class="check member-check"><input type="checkbox" name="consent" value="true" required> 회원 계정 관리를 위한 개인정보 수집 및 이용에 동의합니다.</label>
<button class="button primary member-submit" type="submit">회원가입</button>
</form>
<?php elseif($view==='login'): ?>
<form action="/member/login" method="post" class="member-form"><?php $token(); ?>
<label>이메일<input name="email" type="email" autocomplete="username" maxlength="160" value="<?= $escape($v['email']??'') ?>" required></label>
<label>비밀번호<input name="password" type="password" maxlength="72" autocomplete="current-password" required></label>
<button class="button primary member-submit" type="submit">로그인</button></form>
<?php elseif($view==='profile'): ?>
<?php if(empty($m['id'])): ?><p>로그인 뒤 이용할 수 있습니다.</p><a href="/member/login" class="button primary">로그인</a>
<?php else: ?>
<dl class="member-info"><dt>이름</dt><dd><?= $escape($m['name']??'') ?></dd><?php if(!empty($m['email'])): ?><dt>이메일</dt><dd><?= $escape($m['email']) ?></dd><?php endif; ?><dt>회원 상태</dt><dd><?= $escape($statuses[$m['status']??'']??'확인 필요') ?></dd></dl>
<?php if(($m['status']??'')==='pending'): ?><p class="member-msg" role="status">운영진이 가입 내역을 확인하고 있습니다. 승인 전에는 일부 기능이 제한될 수 있어요.</p><?php endif; ?>
<?php if(in_array($m['status']??null,['active','pending'],true)): ?>
<form action="/member/profile" method="post" class="member-form"><?php $token(); ?>
<label>닉네임<input name="nickname" autocomplete="nickname" maxlength="40" value="<?= $escape($v['nickname']??$m['nickname']??'') ?>" aria-describedby="profile-note"></label>
<p id="profile-note" class="member-help">비워 저장하면 이름을 사용합니다. 글을 쓸 때 입력한 표시 이름만 게시판에 공개됩니다.</p>
<button type="submit" class="button primary member-submit">닉네임 저장</button></form>
<?php else: ?><p class="member-msg" role="status">이용을 재개하려면 운영진에게 문의해 주세요.</p><?php endif; ?>
<form action="/member/logout" method="post" class="member-form logout-form"><?php $token(); ?><button type="submit" class="button secondary">로그아웃</button></form>
<?php endif; ?>
<?php elseif($view==='logout'): ?>
<form action="/member/logout" method="post" class="member-form logout-form"><?php $token(); ?><button type="submit" class="button primary">로그아웃</button> <a href="/member/profile" class="button secondary">돌아가기</a></form>
<?php else: ?>
<nav class="roster-tabs" aria-label="회원 상태별 보기"><?php foreach($statuses as $key=>$label): ?><a class="button secondary" href="/admin/members?status=<?= $escape($key) ?>"<?= $filter===$key?' aria-current="page"':'' ?>><?= $escape($label) ?></a><?php endforeach; ?></nav>
<?php if(empty($props['members'])||!is_array($props['members'])): ?><p class="member-empty">해당하는 회원이 없습니다.</p>
<?php else: ?><div class="member-table" role="region" tabindex="0" aria-label="회원 목록"><table><thead><tr><th scope="col">회원</th><th scope="col">가입 방법</th><th scope="col">가입일</th><th scope="col">상태</th><th scope="col">회원 관리</th></tr></thead><tbody>
<?php foreach($props['members'] as $item): if(!is_array($item)||empty($item['id']))continue; $st=$item['status']??'';$actions=match($st){'pending'=>['activate'=>'가입 승인','suspend'=>'이용 정지'],'active'=>['suspend'=>'이용 정지'],'suspended'=>['activate'=>'이용 재개'],default=>[]}; ?>
<tr><th scope="row"><?= $escape($item['nickname']??$item['name']??'이름 미등록') ?><?php if(!empty($item['email'])): ?><small><?= $escape($item['email']) ?></small><?php endif; ?></th>
<td><?= $escape($providerLabels[$item['provider']??'']??'—') ?></td><td><?= $escape($formats($item['createdAt']??null)) ?></td><td><span class="member-state"><?= $escape($statuses[$st]??'알 수 없음') ?></span></td>
<td><div class="row-actions"><?php foreach($actions as $action=>$label): ?><form action="/admin/members" method="post"><?php $token(); ?><input name="status" type="hidden" value="<?= $escape($filter) ?>"><input name="page" type="hidden" value="<?= $page ?>"><input name="memberId" type="hidden" value="<?= $escape($item['id']) ?>"><input name="action" type="hidden" value="<?= $escape($action) ?>"><button type="submit" class="button secondary roster-action" aria-label="<?= $escape(($item['nickname']??$item['name']??'회원').' '.$label) ?>"><?= $escape($label) ?></button></form><?php endforeach; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if($page>1||!empty($props['more'])): ?><nav class="roster-tabs" aria-label="회원 목록 페이지"><?php if($page>1): ?><a class="button secondary" href="/admin/members?status=<?= $escape($filter) ?>&amp;page=<?= $page-1 ?>">이전</a><?php endif; ?><span class="member-state" aria-current="page"><?= $page ?> 페이지</span><?php if(!empty($props['more'])&&$page<100): ?><a class="button secondary" href="/admin/members?status=<?= $escape($filter) ?>&amp;page=<?= $page+1 ?>">다음</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
<?php if(($view==='signup'||$view==='login')&&!empty($available)): ?><div class="social-box" aria-label="간편 가입 및 로그인">
<?php if(isset($available['kakao'])): ?><a href="/member/oauth/kakao" class="social kakao"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 3c-5.5 0-10 3.4-10 7.65 0 2.72 1.84 5.19 4.75 6.53L5.8 21a.35.35 0 0 0 .54.36l4.29-2.81c.45.05.91.08 1.37.08 5.5 0 10-3.55 10-7.97S17.5 3 12 3Z"/></svg>카카오 로그인</a><?php endif; ?>
<?php if(isset($available['naver'])): ?><a href="/member/oauth/naver" class="social naver"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M4 4h5.9l4.2 7.4V4H20v16h-5.9L9.9 12.6V20H4z"/></svg>네이버 로그인</a><?php endif; ?>
</div><?php endif; ?>
<?php if($view==='login'): ?><p class="member-switch">처음 오셨나요? <a href="/member/signup">회원가입</a></p><?php elseif($view==='signup'): ?><p class="member-switch">이미 계정이 있나요? <a href="/member/login">로그인</a></p><?php endif; ?>
</section></div></main>
<?php if($view!=='manage')echo siteChromeMarkup(); ?>
<footer><div class="wrap foot-inner"><div class="brand-mini"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><div><strong>사회복지학과 26학번</strong><p>학우 자율 운영 · 학교 및 총학생회 공식 채널이 아닙니다.</p></div></div><div class="footer-links"><a class="school-home" href="https://www.gjcu.ac.kr/index" target="_blank" rel="noopener noreferrer" aria-label="국제사이버대학교 학교 홈페이지 (새 탭)"><span class="school-logo"><img src="/gjcu-logo.png?v=20261210b" alt="" width="1262" height="308" loading="lazy" decoding="async"></span><span>학교 홈페이지</span></a><a href="/" class="operator-link">커뮤니티 홈으로</a></div></div></footer>
</body></html>
<?php
}
