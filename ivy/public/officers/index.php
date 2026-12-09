<?php
declare(strict_types=1);
require dirname(__DIR__).'/runtime-loader.php';
require_once ICU26_APP_DIR.'/site-chrome.php';

securityHeaders();
header('Content-Type: text/html; charset=utf-8');
if(!in_array(method(),['GET','HEAD'],true)){
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo '허용되지 않는 요청입니다.';
    return;
}
if(method()==='HEAD')return;

$roles = [
    'representative' => '대표',
    'deputy' => '부대표',
    'secretary' => '총무',
    'auditor' => '감사',
    'planning' => '기획부장',
    'welfare' => '복지부장',
    'officer' => '임원',
];
$names = [];
try {
    enforcePublicLayout();
    $allowed = config()['officers'] ?? [];
    if(is_array($allowed)){
        foreach($roles as $key=>$label){
            if(!is_array($allowed[$key]??null))continue;
            $clean=[];
            foreach($allowed[$key] as $candidate){
                if(!is_string($candidate) || strlen($candidate)>180)continue;
                $candidate=trim($candidate);
                if(!preg_match('~\A[\p{L}][\p{L}\p{M} .’\x27-]{0,49}\z~uD',$candidate))continue;
                if(!in_array($candidate,$clean,true))$clean[]=$candidate;
                if(count($clean)>=50)break;
            }
            if($clean)$names[$key]=$clean;
        }
    }
} catch(Throwable) {
    // A missing private roster is a supported state. Never echo config data or failures.
    $names = [];
}
$renderRole=static function(string $key)use($roles,$names):void {
    $nameList=$names[$key]??[];
    ?>
    <article class="officer-role<?= $key==='representative'?' officer-role-lead':'' ?>" aria-labelledby="role-<?= e($key) ?>">
      <h3 id="role-<?= e($key) ?>"><?= e($roles[$key]) ?></h3>
      <?php if($nameList): ?><ul class="officer-names"><?php foreach($nameList as $name): ?><li><?= e($name) ?></li><?php endforeach; ?></ul>
      <?php else: ?><p class="officer-empty">등록된 이름이 없습니다.</p><?php endif; ?>
    </article>
    <?php
};
?><!doctype html>
<html lang="ko"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive"><meta name="theme-color" content="#141414">
<title>임원 소개 | 국제 사이버 대학교 사회복지학과 26학번 커뮤니티 공간</title>
<link rel="stylesheet" href="/style.css"><link rel="stylesheet" href="/officers/officers.css"><?= siteChromeHead() ?></head>
<body data-site-chrome="yes"><a class="skip" href="#main">본문 바로가기</a>
<header class="head"><div class="wrap head-inner">
<a href="/" class="brand" aria-label="국제 사이버 대학교 사회복지학과 26학번 커뮤니티 공간 홈"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><span><strong>사회복지학과 26학번</strong><small>국제 사이버 대학교 · 커뮤니티 공간</small></span></a>
<nav aria-label="주 메뉴"><a href="/#notice">공지</a><a href="/#discussion">게시판</a><a href="/#photo">활동사진</a><a href="/officers" aria-current="page" class="member-nav-link">임원 소개</a></nav>
</div></header>
<main id="main" class="wrap officers-main">
<section class="officers-hero" aria-labelledby="officers-title">
<div><div class="eyebrow"><span class="status-dot"></span>국제 사이버 대학교 사회복지학과 26학번 커뮤니티 공간</div>
<h1 id="officers-title">임원 소개<span>.</span></h1>
<p>학우들과 함께 커뮤니티를 만들어 가는 26학번 운영진을 소개합니다.</p></div>
<div class="officers-emblem" aria-hidden="true"><span>26</span><small>CLASS OF 26 · COMMUNITY TEAM</small></div>
</section>
<section class="officer-chart" aria-labelledby="officer-chart-title">
<div class="chart-heading"><div class="eyebrow"><span class="status-dot"></span>운영진 구성</div><h2 id="officer-chart-title">임원 구성도</h2><p>커뮤니티 운영 역할별로 정리했습니다.</p></div>
<?php if(!$names): ?><p class="officer-page-note" role="status">아직 공개할 임원 명단이 등록되지 않았습니다.</p><?php endif; ?>
<div class="officer-lead-block"><?php $renderRole('representative'); ?></div>
<div class="officer-panels">
<section class="officer-panel" aria-label="운영 역할"><div class="officer-panel-heading"><span aria-hidden="true">01</span><h3>운영</h3></div><div class="officer-panel-grid"><?php $renderRole('deputy'); $renderRole('secretary'); ?></div></section>
<section class="officer-panel" aria-label="감사 역할"><div class="officer-panel-heading"><span aria-hidden="true">02</span><h3>감사</h3></div><div class="officer-panel-grid officer-panel-single"><?php $renderRole('auditor'); ?></div></section>
</div>
<section class="officer-panel" aria-label="활동 역할"><div class="officer-panel-heading"><span aria-hidden="true">03</span><h3>활동</h3></div><div class="officer-panel-grid officer-panel-work"><?php $renderRole('planning'); $renderRole('welfare'); $renderRole('officer'); ?></div></section>
</section>
<div class="officer-cta"><p>26학번 활동에 함께하고 싶다면</p><a class="button primary" href="/apply">임원 신청하기</a></div>
</main>
<?= siteChromeMarkup() ?>
<footer><div class="wrap foot-inner"><div class="brand-mini"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><div><strong>국제 사이버 대학교 사회복지학과 26학번 커뮤니티 공간</strong><p>학우 자율 운영 · 학교 및 총학생회 공식 채널이 아닙니다.</p></div></div><div class="footer-links"><a class="school-home" href="https://www.gjcu.ac.kr/index" target="_blank" rel="noopener noreferrer" aria-label="국제사이버대학교 학교 홈페이지 (새 탭)"><span class="school-logo"><img src="/gjcu-logo.png" alt="" width="135" height="27" loading="lazy" decoding="async"></span><span>학교 홈페이지</span></a><a class="operator-link" href="/">홈으로</a></div></div></footer>
</body></html>
