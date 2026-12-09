<?php
declare(strict_types=1);

/** Server-rendered and escaped templates for the Ivyro member routes. */
function renderMembersPage(array $props): void {
    $pages = [
        'signup' => ['ȸ������', '�Բ� ���� 26.', 'Ŀ�´�Ƽ���� ����� ���� ������ ����� �ּ���. ������ �� ����� �����ϸ� ȸ������ �̿��� �� �ֽ��ϴ�.'],
        'login' => ['�α���', '�ٽ� �ݰ�����.', '�� �����ʰ� �г����� Ȯ���� �� �־��. �������Խ��ǡ������� �α��� ���̵� �� �� �ֽ��ϴ�.'],
        'profile' => ['�� ������', '�� ������ �г���.', 'Ŀ�´�Ƽ���� ���� ��Ÿ���� ǥ�� �̸��� �ٲ� �� �־��.'],
        'manage' => ['ȸ�� ����', 'Ŀ�´�Ƽ ȸ��.', '��� �����Դϴ�. ���� ��Ȳ�� ȸ���� �̿� ���¸� Ȯ���� �� �־��.'],
        'logout' => ['�α׾ƿ�', '������ �� ������.', '�α׾ƿ� �ڿ��� �������װ� �Խ����� �� �� �־��.'],
    ];
    $view = is_string($props['view'] ?? null) && isset($pages[$props['view']]) ? $props['view'] : 'login';
    [$title,$heading,$lead] = $pages[$view];
    $v = is_array($props['values'] ?? null) ? $props['values'] : [];
    $m = is_array($props['member'] ?? null) ? $props['member'] : [];
    $providers = is_array($props['providers'] ?? null) ? $props['providers'] : [];
    $statuses = ['pending'=>'���� ���','active'=>'��� ����','suspended'=>'�̿� ����','all'=>'��ü'];
    $providerLabels = ['kakao'=>'īī��','naver'=>'���̹�','email'=>'�̸���','local'=>'�̸���','normal'=>'�̸���'];
    $filter = in_array($props['filter'] ?? null, array_keys($statuses), true) ? $props['filter'] : 'pending';
    $page = max(1, min(100,(int)($props['page'] ?? 1)));
    $escape = static function(mixed $item): string {return e(is_scalar($item)?(string)$item:'');};
    $csrf = is_string($props['csrfToken'] ?? null) ? $props['csrfToken'] : '';
    $token = static function() use ($csrf,$escape): void {
        if($csrf!=='') echo '<input type="hidden" name="csrf" value="'.$escape($csrf).'">';
    };
    $formats = static function(mixed $date): string {
        if(!is_string($date)||$date==='')return '?';
        try{return (new DateTimeImmutable($date,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Seoul'))->format('Y.m.d');}
        catch(Throwable){return '?';}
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
<title><?= $escape($title) ?> | ��ȸ�����а� 26�й�</title><link href="/style.css" rel="stylesheet"><link href="/members.css" rel="stylesheet"></head>
<body><a class="skip" href="#main">���� �ٷΰ���</a><header class="head"><div class="wrap head-inner"><a href="/" class="brand" aria-label="��ȸ�����а� 26�й� Ȩ"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><span><strong>��ȸ�����а� 26�й�</strong><small>�������̹����б� �� �п� Ŀ�´�Ƽ</small></span></a>
<nav aria-label="�� �޴�"><a href="/#notice">����</a><a href="/#discussion">�Խ���</a><a href="/#photo">Ȱ������</a><?php if($view==='manage'): ?><a href="/admin">��� Ȩ</a><?php elseif($view==='profile'||$view==='logout'): ?><a href="/member/profile">�� ������</a><?php else: ?><a href="/member/login">�α���</a><?php endif; ?></nav></div></header>
<main id="main" class="wrap member-main"><div class="member-layout<?= $view==='manage'?' is-admin':'' ?>">
<section class="member-intro" aria-labelledby="member-heading"><a class="member-back" href="<?= $view==='manage'?'/admin':'/' ?>"><?= $view==='manage'?'��� Ȩ����':'Ŀ�´�Ƽ Ȩ����' ?></a>
<div class="eyebrow"><span class="status-dot"></span>��ȸ�����а� 26�й�</div><h1 id="member-heading"><?= $escape($heading) ?></h1><p><?= $escape($lead) ?></p></section>
<section class="member-card" aria-labelledby="member-title"><div class="member-meta"><span aria-hidden="true">CLASS / 26</span><span><?= $view==='manage'?'��� ����':'ȸ�� ����' ?></span></div><h2 id="member-title"><?= $escape($title) ?></h2>
<?php if(!empty($props['error'])): ?><p class="member-msg error" role="alert"><?= $escape($props['error']) ?></p>
<?php elseif(!empty($props['success'])): ?><p class="member-msg" role="status"><?= $escape($props['success']) ?></p><?php endif; ?>
<?php if($view==='signup'): ?>
<form action="/member/signup" method="post" class="member-form"><?php $token(); ?>
<label>�̸�<input name="name" autocomplete="name" maxlength="40" value="<?= $escape($v['name']??'') ?>" required></label>
<label>�̸���<input name="email" type="email" autocomplete="email" maxlength="160" value="<?= $escape($v['email']??'') ?>" required></label>
<label>�г��� (����)<input name="nickname" autocomplete="nickname" maxlength="40" value="<?= $escape($v['nickname']??'') ?>" aria-describedby="nickname-note"></label>
<p id="nickname-note" class="member-help">��� �θ� �Է��� �̸��� ����մϴ�. ���� �Ŀ��� �ٲ� �� �־��.</p>
<label>��й�ȣ<input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required aria-describedby="password-note"></label>
<p id="password-note" class="member-help">�ٸ� ����Ʈ�� ��ġ�� �ʴ� 12~72����Ʈ�� ��й�ȣ�� ����ϼ���.</p>
<label>��й�ȣ Ȯ��<input name="passwordConfirm" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
<div class="trap" aria-hidden="true"><label>��� �� �׸�<input name="website" tabindex="-1" autocomplete="off"></label></div>
<details class="member-privacy"><summary>�������� ���� �� �̿� �ȳ�</summary><p>����� �̸����̸��ϡ��г��Ӱ� �α��� ������ ���� ��� �̿뿡 ����ϸ�, ������ �����ϴ� ���� �����մϴ�. �̸��̳� �������� �Խ��ǿ� �ڵ����� �������� �ʽ��ϴ�. ���� �� �� ǥ�� �̸����� �Է��� ���븸 �����˴ϴ�.</p></details>
<label class="check member-check"><input type="checkbox" name="consent" value="true" required> ȸ�� ���� ������ ���� �������� ���� �� �̿뿡 �����մϴ�.</label>
<button class="button primary member-submit" type="submit">ȸ������</button>
</form>
<?php elseif($view==='login'): ?>
<form action="/member/login" method="post" class="member-form"><?php $token(); ?>
<label>�̸���<input name="email" type="email" autocomplete="username" maxlength="160" value="<?= $escape($v['email']??'') ?>" required></label>
<label>��й�ȣ<input name="password" type="password" maxlength="72" autocomplete="current-password" required></label>
<button class="button primary member-submit" type="submit">�α���</button></form>
<?php elseif($view==='profile'): ?>
<?php if(empty($m['id'])): ?><p>�α��� �� �̿��� �� �ֽ��ϴ�.</p><a href="/member/login" class="button primary">�α���</a>
<?php else: ?>
<dl class="member-info"><dt>�̸�</dt><dd><?= $escape($m['name']??'') ?></dd><?php if(!empty($m['email'])): ?><dt>�̸���</dt><dd><?= $escape($m['email']) ?></dd><?php endif; ?><dt>ȸ�� ����</dt><dd><?= $escape($statuses[$m['status']??'']??'Ȯ�� �ʿ�') ?></dd></dl>
<?php if(($m['status']??'')==='pending'): ?><p class="member-msg" role="status">����� ���� ������ Ȯ���ϰ� �ֽ��ϴ�. ���� ������ �Ϻ� ����� ���ѵ� �� �־��.</p><?php endif; ?>
<?php if(in_array($m['status']??null,['active','pending'],true)): ?>
<form action="/member/profile" method="post" class="member-form"><?php $token(); ?>
<label>�г���<input name="nickname" autocomplete="nickname" maxlength="40" value="<?= $escape($v['nickname']??$m['nickname']??'') ?>" aria-describedby="profile-note"></label>
<p id="profile-note" class="member-help">��� �����ϸ� �̸��� ����մϴ�. ���� �� �� �Է��� ǥ�� �̸��� �Խ��ǿ� �����˴ϴ�.</p>
<button type="submit" class="button primary member-submit">�г��� ����</button></form>
<?php else: ?><p class="member-msg" role="status">�̿��� �簳�Ϸ��� ������� ������ �ּ���.</p><?php endif; ?>
<form action="/member/logout" method="post" class="member-form logout-form"><?php $token(); ?><button type="submit" class="button secondary">�α׾ƿ�</button></form>
<?php endif; ?>
<?php elseif($view==='logout'): ?>
<form action="/member/logout" method="post" class="member-form logout-form"><?php $token(); ?><button type="submit" class="button primary">�α׾ƿ�</button> <a href="/member/profile" class="button secondary">���ư���</a></form>
<?php else: ?>
<nav class="roster-tabs" aria-label="ȸ�� ���º� ����"><?php foreach($statuses as $key=>$label): ?><a class="button secondary" href="/admin/members?status=<?= $escape($key) ?>"<?= $filter===$key?' aria-current="page"':'' ?>><?= $escape($label) ?></a><?php endforeach; ?></nav>
<?php if(empty($props['members'])||!is_array($props['members'])): ?><p class="member-empty">�ش��ϴ� ȸ���� �����ϴ�.</p>
<?php else: ?><div class="member-table" role="region" tabindex="0" aria-label="ȸ�� ���"><table><thead><tr><th scope="col">ȸ��</th><th scope="col">���� ���</th><th scope="col">������</th><th scope="col">����</th><th scope="col">ȸ�� ����</th></tr></thead><tbody>
<?php foreach($props['members'] as $item): if(!is_array($item)||empty($item['id']))continue; $st=$item['status']??'';$actions=match($st){'pending'=>['activate'=>'���� ����','suspend'=>'�̿� ����'],'active'=>['suspend'=>'�̿� ����'],'suspended'=>['activate'=>'�̿� �簳'],default=>[]}; ?>
<tr><th scope="row"><?= $escape($item['nickname']??$item['name']??'�̸� �̵��') ?><?php if(!empty($item['email'])): ?><small><?= $escape($item['email']) ?></small><?php endif; ?></th>
<td><?= $escape($providerLabels[$item['provider']??'']??'?') ?></td><td><?= $escape($formats($item['createdAt']??null)) ?></td><td><span class="member-state"><?= $escape($statuses[$st]??'�� �� ����') ?></span></td>
<td><div class="row-actions"><?php foreach($actions as $action=>$label): ?><form action="/admin/members" method="post"><?php $token(); ?><input name="status" type="hidden" value="<?= $escape($filter) ?>"><input name="page" type="hidden" value="<?= $page ?>"><input name="memberId" type="hidden" value="<?= $escape($item['id']) ?>"><input name="action" type="hidden" value="<?= $escape($action) ?>"><button type="submit" class="button secondary roster-action" aria-label="<?= $escape(($item['nickname']??$item['name']??'ȸ��').' '.$label) ?>"><?= $escape($label) ?></button></form><?php endforeach; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if($page>1||!empty($props['more'])): ?><nav class="roster-tabs" aria-label="ȸ�� ��� ������"><?php if($page>1): ?><a class="button secondary" href="/admin/members?status=<?= $escape($filter) ?>&amp;page=<?= $page-1 ?>">����</a><?php endif; ?><span class="member-state" aria-current="page"><?= $page ?> ������</span><?php if(!empty($props['more'])&&$page<100): ?><a class="button secondary" href="/admin/members?status=<?= $escape($filter) ?>&amp;page=<?= $page+1 ?>">����</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
<?php if(($view==='signup'||$view==='login')&&!empty($available)): ?><div class="social-box" aria-label="���� ���� �� �α���">
<?php if(isset($available['kakao'])): ?><a href="/member/oauth/kakao" class="social kakao"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 3c-5.5 0-10 3.4-10 7.65 0 2.72 1.84 5.19 4.75 6.53L5.8 21a.35.35 0 0 0 .54.36l4.29-2.81c.45.05.91.08 1.37.08 5.5 0 10-3.55 10-7.97S17.5 3 12 3Z"/></svg>īī�� �α���</a><?php endif; ?>
<?php if(isset($available['naver'])): ?><a href="/member/oauth/naver" class="social naver"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M4 4h5.9l4.2 7.4V4H20v16h-5.9L9.9 12.6V20H4z"/></svg>���̹� �α���</a><?php endif; ?>
</div><?php endif; ?>
<?php if($view==='login'): ?><p class="member-switch">ó�� ���̳���? <a href="/member/signup">ȸ������</a></p><?php elseif($view==='signup'): ?><p class="member-switch">�̹� ������ �ֳ���? <a href="/member/login">�α���</a></p><?php endif; ?>
</section></div></main>
<footer><div class="wrap foot-inner"><div class="brand-mini"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><div><strong>��ȸ�����а� 26�й�</strong><p>�п� ���� � �� �б� �� ���л�ȸ ���� ä���� �ƴմϴ�.</p></div></div><div class="footer-links"><a class="school-home" href="https://www.gjcu.ac.kr/index" target="_blank" rel="noopener noreferrer" aria-label="�������̹����б� �б� Ȩ������ (�� ��)"><span class="school-logo"><img src="/gjcu-logo.png" alt="" width="135" height="27" loading="lazy" decoding="async"></span><span>�б� Ȩ������</span></a><a href="/" class="operator-link">Ŀ�´�Ƽ Ȩ����</a></div></div></footer>
</body></html>
<?php
}
