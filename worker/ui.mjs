export function renderPage({admin=false, csrfToken=''}={}) {
  const token = typeof csrfToken === 'string' ? csrfToken.replace(/[&<>"']/g, '') : '';
  return `<!doctype html>
<html lang="ko"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<meta name="description" content="국제사이버대학교 사회복지학과 26학번 학우가 소식과 정보를 나누는 자율 커뮤니티.">
<meta name="theme-color" content="#141414">
<title>${admin?'운영 도구 | ':''}국제사이버대학교 사회복지학과 26학번</title>
<link rel="stylesheet" href="/style.css"><script src="/app.js" defer></script>
</head><body data-admin="${admin?'yes':'no'}" data-csrf="${token}">
<a class="skip" href="#main">본문 바로가기</a>
<header class="head"><div class="wrap head-inner">
<a href="/" class="brand" aria-label="사회복지학과 26학번 홈"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><span><strong>사회복지학과 26학번</strong><small>국제사이버대학교 · 학우 커뮤니티</small></span></a>
<nav aria-label="주 메뉴"><a href="/#recruit">운영진 모집</a><a href="/#notice" data-board-link="notice">공지</a><a href="/#discussion" data-board-link="discussion">게시판</a><a href="/#photo" data-board-link="photo">활동사진</a></nav></div></header>
<main id="main" class="wrap">
${admin ? `<section class="admin panel" aria-labelledby="admin-title"><div class="eyebrow"><span class="status-dot"></span>운영 도구</div><h1 id="admin-title">커뮤니티 운영</h1><p>신청서는 내부 검토용입니다. 게시물과 사진만 승인 뒤 공개 목록에 표시됩니다.</p><p><a href="/">공개 홈 열기</a> · <a href="/signout-with-chatgpt?return_to=%2F" target="_top">운영자 로그아웃</a></p>
<div class="admin-grid"><section><h2>검토 대기</h2><p id="queue-status" role="status" aria-live="polite"></p><div id="queue"></div></section><section><h2>공지 작성</h2><form id="notice-form"><label>제목<input name="title" required maxlength="100"></label><label>내용<textarea name="body" required maxlength="3000" rows="5"></textarea></label><label class="check"><input type="checkbox" name="pinned" value="true"> 상단 고정</label><button type="submit" class="button primary">공지 게시</button><p class="message" role="status" aria-live="polite"></p></form></section></div></section>` : `
<section class="hero" aria-labelledby="hero-title">
<div class="hero-copy"><div class="eyebrow"><span class="status-dot"></span>국제사이버대학교 사회복지학과</div>
<div class="hero-chip">26학번 학우 커뮤니티</div>
<h1 id="hero-title">함께 배우고<span>.</span><br>함께 잇는 26.</h1>
<p>수업 팁부터 학과 생활까지, 혼자 찾기 어려웠던 정보를 나누고 우리가 함께한 순간을 기록해요.</p>
<div class="hero-actions"><a class="button primary" href="#recruit">모집 안내 보기</a><a class="button secondary" href="#discussion" data-board-link="discussion">게시판 둘러보기</a></div>
</div>
<figure class="poster"><a href="/poster.webp" target="_blank" rel="noopener" aria-label="2027 사회복지학과 26학번 커뮤니티 운영진 모집 포스터 새 탭에서 크게 보기"><img src="/poster.webp" alt="2027 사회복지학과 26학번 커뮤니티 운영진 모집. 혼자 하던 공부, 함께 웃으며 채워가요." width="900" height="1200" fetchpriority="high"><span>포스터 크게 보기</span></a></figure>
</section>
<div class="connector" aria-hidden="true"><span>ICU SOCIAL WELFARE</span><i></i><span>CLASS OF 26</span></div>
<div class="quick"><a href="#notice" data-board-link="notice"><span class="num">01</span><span><b>공지사항</b><small>중요한 일정과 학과 소식</small></span></a><a href="#discussion" data-board-link="discussion"><span class="num">02</span><span><b>정보 공유</b><small>공부 팁과 자유로운 이야기</small></span></a><a href="#photo" data-board-link="photo"><span class="num">03</span><span><b>활동사진</b><small>함께한 날의 한 장면</small></span></a></div>
<section class="recruit section" id="recruit" aria-labelledby="recruit-title"><div><div class="eyebrow"><span class="status-dot"></span>2027 · 26학번 커뮤니티 운영진 모집</div><h2 id="recruit-title">혼자 하던 공부,<br>함께 웃으며 채워가요.</h2><p>학우들과 소통하고 커뮤니티 활동을 함께 만들어 갈 26학번 학우를 기다립니다. 경험보다는 함께 나누고 싶은 마음이면 충분해요.</p></div>
<div class="recruit-card"><span class="num">CLASS / 26</span><dl><dt>모집 대상</dt><dd>국제사이버대학교 사회복지학과 26학번 학우</dd><dt>지원 방법</dt><dd>아래 버튼에서 관심 의사를 남겨 주세요.</dd></dl><button type="button" class="button primary" data-compose="recruitment">운영진 지원 의사 남기기</button><small>신청 내용은 운영진만 확인합니다.</small></div></section>
<section class="board section" id="community" aria-labelledby="board-title"><div class="board-head"><div><div class="eyebrow"><span class="status-dot"></span>학우 커뮤니티</div><h2 id="board-title">우리의 게시판</h2></div><button type="button" id="compose" class="button primary" data-compose="discussion">새 글 제안</button></div>
<nav class="board-tabs" aria-label="게시판 분류"><a href="#notice" data-board-link="notice" aria-current="page">공지사항</a><a href="#discussion" data-board-link="discussion">정보 공유 · 자유</a><a href="#photo" data-board-link="photo">활동사진</a></nav>
<p id="board-status" class="board-status" role="status" aria-live="polite">공지사항을 불러오는 중입니다.</p><div id="feed" aria-live="polite" aria-busy="true"></div>
<noscript><p>게시판을 보려면 브라우저에서 자바스크립트를 켜 주세요.</p></noscript>
</section>`}
</main>
<footer><div class="wrap foot-inner"><div class="brand-mini"><span class="brand-mark" aria-hidden="true">26<span>.</span></span><div><strong>사회복지학과 26학번</strong><p>학우 자율 운영 · 학교 및 총학생회 공식 채널이 아닙니다.</p></div></div><a href="/admin">운영자 메뉴</a></div></footer>
${admin?'':`<dialog id="compose-dialog" aria-labelledby="compose-title"><form id="compose-form"><div class="dialog-head"><h2 id="compose-title">게시판에 글 제안</h2><button type="button" class="close" aria-label="닫기" data-close>닫기</button></div>
<p id="compose-help">게시물은 검토를 거쳐 공개됩니다.</p><input type="hidden" name="type" value="discussion">
<div class="trap" aria-hidden="true"><label>비워 둘 항목<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<label id="author-label"><span id="author-text">작성자 표시 이름</span><input name="nickname" required autocomplete="off" maxlength="40" placeholder="별명"></label>
<label id="title-label">제목<input name="title" required maxlength="100"></label>
<label id="contact-label" hidden>회신받을 이메일 (선택)<input name="contact" type="email" autocomplete="email" maxlength="160"></label>
<label><span id="body-label">내용</span><textarea name="body" maxlength="2000" required rows="5"></textarea></label>
<div id="photo-fields" hidden><label>활동 사진 (JPG, PNG, WebP · 최대 3 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><label class="check"><input type="checkbox" name="consent" value="true"> 사진 속 인물의 공개 동의를 받았고, 사진을 공유할 권한이 있습니다.</label></div>
<label id="post-consent" class="check"><input type="checkbox" name="postConsent" value="true"> 운영진 검토 후 제목, 별명, 내용이 누구에게나 공개되는 데 동의합니다.</label><label id="recruit-consent" class="check" hidden><input type="checkbox" name="privacy" value="true"> 입력한 내용이 운영진 모집 검토 및 회신 용도로 운영진에게 전달되는 데 동의합니다.</label>
<div class="form-end"><button type="submit" class="button primary">검토 요청 보내기</button><p class="message" role="status" aria-live="polite"></p></div></form>
</dialog>`}
</body></html>`;
}

export const styles = `
:root{color-scheme:dark;--paper:#f6f4f0;--ink:#141414;--panel:#1d1d1d;--soft:#c6c3be;--line:#363431;--orange:#ff692b;--head:"Pretendard","Noto Sans KR","Apple SD Gothic Neo",system-ui,sans-serif}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:32px}body{margin:0;background:var(--ink);color:var(--paper);font:16px/1.6 var(--head);overflow-wrap:break-word}a{color:inherit;text-underline-offset:4px}img{max-width:100%}button,input,textarea{font:inherit}button{cursor:pointer}button:disabled{cursor:wait;opacity:.65}[hidden]{display:none!important}a:focus-visible,button:focus-visible,input:focus-visible,textarea:focus-visible,summary:focus-visible{outline:3px solid var(--orange);outline-offset:5px}.wrap{width:min(1260px,calc(100% - 112px));margin-inline:auto}.skip{position:fixed;top:12px;left:12px;z-index:99;transform:translateY(-170%);padding:10px 18px;background:#fff;color:#111}.skip:focus{transform:none}.head{border-bottom:1px solid var(--line)}.head-inner{min-height:90px;display:flex;justify-content:space-between;align-items:center;gap:32px}.brand,.brand-mini{display:flex;align-items:center;gap:14px;text-decoration:none}.brand strong{display:block;font-size:16px;letter-spacing:-.04em}.brand small{display:block;color:var(--soft);font-size:12px;line-height:1.5}.brand-mark{height:46px;min-width:46px;display:inline-flex;align-items:center;justify-content:center;font-weight:900;letter-spacing:-.09em;border:1px solid #66625e;background:#1a1918;line-height:1;font-size:23px}.brand-mark span,h1 span{color:var(--orange)}.head nav{display:flex;align-items:center;gap:30px}.head nav a{display:inline-flex;align-items:center;min-height:44px;text-decoration:none;font-weight:650;white-space:nowrap}.head nav a:hover,.head nav a:focus-visible{color:#ff945f}
.hero{min-height:535px;display:grid;grid-template-columns:minmax(0,1.62fr) minmax(240px,.85fr);align-items:center;gap:clamp(35px,8vw,129px);padding:58px 0 54px}.hero-copy{position:relative}.eyebrow{display:flex;align-items:center;gap:9px;font-size:13px;font-weight:750;letter-spacing:.015em;color:#e6e0d8}.status-dot{width:8px;height:8px;background:var(--orange);display:inline-block;border-radius:50%;flex:none}.hero-chip{font-size:14px;font-weight:700;color:var(--orange);margin-top:27px}.hero h1{font-size:clamp(43px,6.1vw,96px);line-height:1.08;letter-spacing:-.092em;margin:9px 0 23px;word-break:keep-all;font-weight:900}.hero p{font-size:clamp(15px,1.65vw,20px);color:#d1ceca;max-width:33em;margin:0;word-break:keep-all}.hero-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:33px}.button{min-height:48px;display:inline-flex;justify-content:center;align-items:center;text-decoration:none;padding:11px 20px;font-weight:800;border:1px solid transparent;border-radius:5px;font-size:15px;line-height:1.45;transition:background .2s,color .2s,border-color .2s;text-align:center}.primary{color:#121212;background:var(--orange);border-color:var(--orange)}.primary:hover{background:#ff9b69;border-color:#ff9b69}.secondary{color:var(--paper);background:#191919;border-color:#62605e}.secondary:hover{border-color:var(--orange);color:#ff995f}.poster{margin:0;width:100%;max-width:394px;justify-self:end;position:relative;border:1px solid #524945;background:#24201d;min-width:0;box-shadow:0 8px 28px #0004}.poster::before{content:"";position:absolute;pointer-events:none;inset:-8px 8px 8px -8px;border-left:1px solid var(--orange);border-top:1px solid var(--orange)}.poster a{display:block;text-decoration:none}.poster img{display:block;width:100%;height:auto;aspect-ratio:3/4;object-fit:contain;background:#191817}.poster a span{display:block;text-align:center;font-size:12px;padding:8px 7px;color:#e2ddd5;letter-spacing:.02em}.poster a:hover span{color:var(--orange)}
.connector{display:flex;align-items:center;gap:17px;font-size:11px;font-weight:850;letter-spacing:.14em;color:#a9a29a;padding-bottom:15px}.connector i{height:1px;background:#5b4b42;flex:1}.quick{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1px;background:var(--line);border:1px solid var(--line)}.quick a{min-height:90px;display:flex;align-items:center;gap:17px;background:#181818;padding:14px 24px;text-decoration:none;transition:background .2s}.quick a:hover{background:#27211e}.num{color:var(--orange);font-weight:850;font-size:13px;letter-spacing:.08em}.quick b,.quick small{display:block}.quick small{color:var(--soft);font-size:13px;line-height:1.4}.quick b{font-size:17px;letter-spacing:-.05em}
.section{padding-top:61px;margin-top:49px;border-top:1px solid var(--line);scroll-margin-top:15px}.section h2,.admin h1{font-weight:900;letter-spacing:-.075em;line-height:1.18;font-size:clamp(34px,4.8vw,58px);margin:12px 0 18px;word-break:keep-all}.recruit{display:grid;grid-template-columns:1.1fr .9fr;align-items:center;gap:clamp(20px,7vw,120px)}.recruit p{color:var(--soft);max-width:33em}.recruit-card{border:1px solid #58504a;border-top:3px solid var(--orange);background:#1d1b1a;padding:25px 29px}.recruit-card dl{margin:14px 0 22px}.recruit-card dt{color:var(--soft);font-size:13px;margin-top:10px}.recruit-card dd{margin:0;color:var(--paper);font-weight:700}.recruit-card small{display:block;color:var(--soft);margin:9px 0 0}.board{margin-bottom:80px}.board-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:12px}.board-head h2{margin-bottom:0}.board-tabs{display:flex;gap:15px;border-bottom:1px solid #4b4743;margin-top:24px;overflow-x:auto}.board-tabs a{display:flex;align-items:center;min-height:48px;padding:8px 7px;font-weight:750;text-decoration:none;color:#cfcbc5;white-space:nowrap;border-bottom:3px solid transparent}.board-tabs [aria-current="page"]{color:#ffa473;border-color:var(--orange)}.board-status{color:#c4bfba;font-size:14px;margin:12px 0}.empty,.panel{border:1px solid var(--line);background:#1b1b1b;padding:26px}.empty{text-align:center;color:#d5d0ca;padding:46px 18px}.feed-row{border-bottom:1px solid var(--line);padding:0 0 8px}.feed-row summary{list-style:none;cursor:pointer;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:center;min-height:64px;padding:7px 12px}.feed-row summary::-webkit-details-marker{display:none}.feed-row summary::after{content:"+";color:var(--orange);font-size:22px;grid-column:2;grid-row:1/3;line-height:1}.feed-row[open] summary::after{content:"−"}.feed-row summary strong{font-size:17px;letter-spacing:-.035em}.feed-row summary small{grid-column:1;color:#c6c0bb;font-size:12px}.feed-row .copy{padding:0 12px 15px}.copy{white-space:pre-wrap;color:#e2ddd7;overflow-wrap:anywhere}.photo-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.photo-card{margin:0;background:#1c1c1c;border:1px solid var(--line);min-width:0}.photo-card img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;background:#2b2724}.photo-card figcaption{padding:15px}.photo-card p{margin-bottom:0}.photo-card h3{margin:0 0 4px}.photo-card small,.queue-item small{color:var(--soft)}
.footer,.foot-inner{margin:0}.foot-inner{display:flex;justify-content:space-between;align-items:center;gap:15px;min-height:113px;padding-block:21px}.foot-inner p{margin:2px 0;color:var(--soft);font-size:12px}.foot-inner>a{font-size:13px;white-space:nowrap}footer{border-top:1px solid var(--line);background:#181818}
dialog{color:var(--paper);background:#202020;border:1px solid #68554c;border-top:3px solid var(--orange);border-radius:7px;width:min(540px,calc(100% - 24px));max-height:90dvh;padding:23px;box-shadow:0 16px 50px #0007}dialog::backdrop{background:#000b}.dialog-head{display:flex;align-items:center;justify-content:space-between;gap:14px}dialog h2,.admin h2{margin:0;font-size:24px;letter-spacing:-.055em}.dialog-head+p{color:var(--soft);font-size:14px}.close{min-height:44px;background:#272525;color:var(--paper);border:1px solid #746d67;border-radius:4px;padding:4px 11px}label{display:grid;gap:5px;margin:11px 0;color:#eee8e4;font-weight:650;font-size:14px}input:not([type="checkbox"]),textarea{width:100%;min-height:44px;border:1px solid #706a64;border-radius:4px;background:#151515;padding:8px 10px;color:#fff}textarea{resize:vertical}input[type="file"]{max-width:100%}input[type="checkbox"]{width:20px;height:20px;accent-color:var(--orange);margin:0}.check{display:flex;gap:11px;align-items:flex-start;min-height:44px;line-height:1.55}.trap{position:absolute;left:-200vw;height:1px;overflow:hidden}.message{font-size:14px;color:#d6efdc;margin-block:7px;min-height:20px;overflow-wrap:anywhere}.message[data-error="yes"]{color:#ffb29f}.form-end{margin-top:17px}.admin{margin:44px 0;min-height:55vh}.admin-grid{margin-top:35px;display:grid;grid-template-columns:1.15fr .85fr;gap:25px}.queue-item{border:1px solid #59534e;margin-top:12px;padding:14px 16px}.queue-item h3,.queue-item p{margin:4px 0 10px}.queue-item .button{padding-inline:13px;margin:5px 7px 0 0}.queue-item img{display:block;max-height:220px;object-fit:contain}.muted{color:var(--soft)}
@media(max-width:1080px){.wrap{width:calc(100% - 64px)}.hero{gap:48px}.head nav{gap:18px}}
@media(max-width:740px){.wrap{width:calc(100% - 40px)}.head-inner{min-height:0;display:block;padding-top:14px}.head nav{margin-top:7px;justify-content:space-between;gap:10px}.head nav a{font-size:13px}.brand-mark{height:39px;min-width:39px;font-size:20px}.brand{gap:11px}.brand strong{font-size:14px}.brand small{font-size:11px}.hero{padding:38px 0 36px;grid-template-columns:minmax(0,1fr) minmax(175px,.7fr);min-height:0;gap:25px}.hero h1{font-size:clamp(37px,7.7vw,63px)}.hero-chip{margin-top:17px}.eyebrow{font-size:12px}.hero-actions{margin-top:22px}.button{padding:10px 14px}.quick a{gap:10px;padding-inline:12px}.quick b{font-size:15px}.quick small{font-size:12px}.section{padding-top:42px;margin-top:39px}.recruit{gap:22px}.recruit-card{padding:17px}.photo-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-grid{grid-template-columns:1fr}}
@media(max-width:540px){.wrap{width:calc(100% - 36px)}.hero{grid-template-columns:1fr;gap:31px}.hero h1{font-size:clamp(39px,11.8vw,62px)}.hero p{font-size:15px}.poster{justify-self:center;width:min(100% - 12px,300px)}.quick{grid-template-columns:1fr}.quick a{min-height:59px;padding-inline:17px}.quick a span:nth-child(2){display:flex;align-items:baseline;flex-wrap:wrap;column-gap:9px}.recruit{grid-template-columns:1fr}.recruit-card{padding:18px}.connector{font-size:9px;gap:10px}.board{margin-bottom:53px}.board-head>.button{font-size:13px;padding-inline:12px}.foot-inner{align-items:flex-start;flex-wrap:wrap;gap:10px}.board-tabs{gap:9px}.board-tabs a{font-size:13px;padding-inline:5px}.photo-card figcaption{padding:10px}.photo-card h3{font-size:16px}.photo-card .copy{font-size:14px}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important}}
`;

export const clientScript = String.raw`
(() => {
'use strict';
const $=(s,c=document)=>c.querySelector(s);
const $$=(s,c=document)=>[...c.querySelectorAll(s)];
const create=(tag,text,cls)=>{const n=document.createElement(tag); if(text!=null)n.textContent=String(text);if(cls)n.className=cls;return n;};
const datefmt=new Intl.DateTimeFormat('ko-KR',{year:'numeric',month:'short',day:'numeric',timeZone:'Asia/Seoul'});
const publicLabels={notice:'공지사항',discussion:'정보 공유 · 자유',photo:'활동사진'};
const allLabels={...publicLabels,interest:'운영진 지원 의사'};
const timeoutMs=12000;
const fmt=(x)=>{if(typeof x!=='string'&&typeof x!=='number')return ''; const d=new Date(x);return Number.isFinite(+d)?datefmt.format(d):'';};
function alertIn(el,text,error=false){if(!el)return;el.dataset.error=error?'yes':'no';el.textContent=text;}
function media(value){if(typeof value!=='string'||!/^\/media\/[A-Za-z0-9_./%-]+$/.test(value)||value.includes('..'))return '';return value;}
async function req(url,options={}){
  const controller=new AbortController();const tm=setTimeout(()=>controller.abort(),timeoutMs);
  try{
    const res=await fetch(url,{credentials:'same-origin',cache:'no-store',...options,signal:controller.signal});
    const out=await res.json().catch(()=>null);
    if(!res.ok||!out)throw new Error(typeof out?.error==='string'?out.error:'요청을 처리하지 못했습니다. 잠시 뒤 다시 시도해 주세요.');
    return out;
  }catch(e){if(e?.name==='AbortError')throw new Error('응답이 늦어지고 있습니다. 새로 확인한 뒤 다시 시도해 주세요.');throw e;}
  finally{clearTimeout(tm);}
}
function json(value){return {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(value)};}
function copy(x){return create('p',x,'copy');}
function photoEntry(x){
  const imgsrc=media(x.mediaUrl), item=create('figure',null,'photo-card'); if(imgsrc){
    const a=create('a'); a.href=imgsrc;a.target='_blank';a.rel='noopener'; a.setAttribute('aria-label',(x.title||'활동사진')+' 크게 보기');
    const im=create('img');im.loading='lazy';im.alt=x.title||'활동사진';im.src=imgsrc;a.append(im);item.append(a);
  }
  const c=create('figcaption');c.append(create('h3',x.title||'활동사진'),create('small',[x.nickname,fmt(x.createdAt)].filter(Boolean).join(' · ')),copy(x.body||''));item.append(c);return item;
}
function textEntry(x){
  const item=create('details',null,'feed-row'), s=create('summary');
  s.append(create('strong',(x.pinned?'[고정] ':'')+(x.title||'제목 없음')),create('small',[x.nickname,fmt(x.createdAt)].filter(Boolean).join(' · ')));
  item.append(s,copy(x.body||''));return item;
}
if(document.body.dataset.admin==='yes'){
  const q=$('#queue'), z=$('#queue-status'), nc=$('#notice-form');
  async function queue(){
    alertIn(z,'검토함을 불러오는 중입니다.');q.setAttribute('aria-busy','true');q.replaceChildren();
    try{
      const {items}=await req('/api/admin/queue');
      if(!Array.isArray(items))throw new Error('검토함을 읽을 수 없습니다.');
      alertIn(z,items.length?'':'검토할 게시물이 없습니다.');
      for(const x of items){
        const item=create('article',null,'queue-item'), title=create('h3',x.title||allLabels[x.type]||'제안');
        const state={pending:'검토 대기',approved:'공개',reviewed:'확인 완료',hidden:'숨김',rejected:'반려'};
        item.append(create('small',[allLabels[x.type]||'제안',state[x.status]||x.status,x.nickname,fmt(x.createdAt)].filter(Boolean).join(' · ')),title,copy(x.body||''));
        if(x.type==='interest'&&x.contact)item.append(create('p','회신 이메일: '+x.contact,'muted'));
        const src=media(x.mediaUrl);if(src){const img=create('img');img.src=src;img.alt=x.title||'검토용 사진';item.append(img);}
        const acts=x.status==='pending'?[['approve',x.type==='interest'?'확인 완료':'공개 승인'],['reject','반려']]:(x.status==='approved'&&x.type!=='interest'?[['hide','공개 숨기기']]:[]);
        const result=create('p','','message');result.setAttribute('role','status');
        for(const [action,title] of acts){
          const b=create('button',title,'button '+(action==='approve'?'primary':'secondary'));b.type='button';
          b.addEventListener('click',async()=>{
            if(action!=='approve'&&!confirm(title+' 하시겠어요?'))return;
            const buttons=$$('button',item);buttons.forEach(x=>x.disabled=true);
            try{await req('/api/admin/moderate',json({id:x.id,action}));await queue();}
            catch(e){alertIn(result,e.message||'처리 중 문제가 발생했습니다.',true);buttons.forEach(x=>x.disabled=false);}
          });
          item.append(b);
        }
        item.append(result);q.append(item);
      }
    }catch(e){alertIn(z,e.message||'검토함을 읽을 수 없습니다.',true);const b=create('button','다시 불러오기','button secondary');b.type='button';b.addEventListener('click',queue);q.append(b);}
    finally{q.setAttribute('aria-busy','false');}
  }
  nc?.addEventListener('submit',async(e)=>{e.preventDefault();const b=$('button[type="submit"]',nc), z=$('.message',nc), d=new FormData(nc);b.disabled=true;alertIn(z,'게시하는 중입니다.');
    try{await req('/api/admin/notices',json({title:d.get('title'),body:d.get('body'),pinned:d.get('pinned')==='true'})); nc.reset(); alertIn(z,'공지를 게시했습니다.');await queue();}
    catch(e){alertIn(z,e.message||'공지 게시에 실패했습니다.',true);}
    finally{b.disabled=false;}
  });
  queue();return;
}

const board=$('#community'), feed=$('#feed'), status=$('#board-status'), write=$('#compose');
let current=null, sequence=0;
async function show(type){
  if(!Object.hasOwn(publicLabels,type))return;
  current=type; const ticket=++sequence;
  $$('.board-tabs [data-board-link]').forEach(x=>x.dataset.boardLink===type?x.setAttribute('aria-current','page'):x.removeAttribute('aria-current'));
  write.hidden=type==='notice';write.dataset.compose=type;write.textContent=type==='photo'?'활동사진 제안':'새 글 제안';
  feed.setAttribute('aria-busy','true');feed.replaceChildren();alertIn(status,publicLabels[type]+'을 불러오는 중입니다.');
  try{
    const {posts}=await req('/api/posts?type='+type);if(ticket!==sequence)return;
    if(!Array.isArray(posts))throw new Error('게시글을 읽을 수 없습니다.');
    const valid=posts.filter(x=>x&&x.type===type);
    alertIn(status,valid.length?valid.length+'개의 게시물':'');
    if(!valid.length){const empty={notice:'아직 등록된 공지사항이 없습니다.',discussion:'아직 공개된 글이 없습니다. 나누고 싶은 이야기가 있다면 새 글을 제안해 주세요.',photo:'아직 공개된 활동사진이 없습니다. 공유할 사진을 운영진에게 제안해 주세요.'};feed.append(create('div',empty[type],'empty'));return;}
    if(type==='photo'){const grid=create('div',null,'photo-grid');grid.append(...valid.map(photoEntry));feed.append(grid);}
    else feed.append(...valid.map(textEntry));
  }catch(e){if(ticket!==sequence)return;alertIn(status,e.message||'게시글을 불러오지 못했습니다.',true);const b=create('button','다시 불러오기','button secondary');b.type='button';b.addEventListener('click',()=>show(type));feed.append(b);}
  finally{if(ticket===sequence)feed.setAttribute('aria-busy','false');}
}
function route(scroll){
  const name=location.hash.slice(1);
  if(Object.hasOwn(publicLabels,name)){
    if(current!==name)show(name);
    if(scroll)board.scrollIntoView({block:'start'});
  } else if(current===null)show('notice');
}
$$('[data-board-link]').forEach(a=>a.addEventListener('click',(e)=>{
  if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
  const type=a.dataset.boardLink;if(!Object.hasOwn(publicLabels,type))return;
  e.preventDefault();if(location.hash!=='#'+type)history.pushState(null,'','#'+type);route(true);
}));
addEventListener('hashchange',()=>route(true));
route(Boolean(location.hash));

const modal=$('#compose-dialog'), form=$('#compose-form'), output=$('.message',form);
const imgInput=$('[name="photo"]',form), photoFields=$('#photo-fields'), postConsent=$('#post-consent'), recruitConsent=$('#recruit-consent'),
  contact=$('#contact-label'), title=$('#title-label'), nickname=$('[name="nickname"]',form), typeField=$('[name="type"]',form);
let opener=null;
function openForm(kind,button){
  const isInterest=kind==='recruitment'||kind==='interest', isPhoto=kind==='photo';if(!isInterest&&!isPhoto&&kind!=='discussion')return;
  form.reset();alertIn(output,'');$('[type="submit"]',form).disabled=false;opener=button;
  typeField.value=isInterest?'interest':kind;
  $('#compose-title').textContent=isInterest?'운영진 지원 의사 남기기':isPhoto?'활동사진 제안':'게시판에 글 제안';
  $('#compose-help').textContent=isInterest?'지원 내용은 공개하지 않습니다. 학교 공식 임원 신청이 아닌 26학번 커뮤니티 운영진 관심 접수입니다.':'등록 내용은 운영진 승인 후 공개됩니다. 학번, 전화번호, 주소 등 개인정보는 적지 말아 주세요.';
  $('#author-text').textContent=isInterest?'이름 또는 별명':'작성자 표시 이름 (별명)';
  $('#body-label').textContent=isInterest?'참여하고 싶은 이유 또는 하고 싶은 활동':'내용';
  title.hidden=isInterest;$('input',title).required=!isInterest;contact.hidden=!isInterest;
  photoFields.hidden=!isPhoto;imgInput.required=isPhoto;
  $('[name="consent"]',form).required=isPhoto;
  postConsent.hidden=isInterest;$('input',postConsent).required=!isInterest;
  recruitConsent.hidden=!isInterest;$('input',recruitConsent).required=isInterest;
  if(!modal.open)modal.showModal();
  nickname.focus();
}
document.addEventListener('click',(e)=>{
 const b=e.target.closest?.('[data-compose]');if(b)openForm(b.dataset.compose,b);
});
$('[data-close]',modal).addEventListener('click',()=>modal.close());
modal.addEventListener('close',()=>{opener?.focus();opener=null;});
async function cleanPhoto(file){
  if(!(file instanceof File)||!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size===0||file.size>3*1024*1024)throw new Error('3 MB 이하의 JPG, PNG, WebP 사진을 선택해 주세요.');
  const url=URL.createObjectURL(file);let img=new Image();
  try{
    await new Promise((resolve,reject)=>{img.onload=resolve;img.onerror=()=>reject(new Error('이 사진을 읽을 수 없습니다.'));img.src=url;});
    if(!img.naturalWidth||!img.naturalHeight||img.naturalWidth*img.naturalHeight>36000000)throw new Error('사진 해상도가 너무 큽니다. 작은 사진으로 다시 올려 주세요.');
    const canvas=document.createElement('canvas'), scale=Math.min(1,1600/Math.max(img.naturalWidth,img.naturalHeight));
    canvas.width=Math.max(1,Math.round(img.naturalWidth*scale));canvas.height=Math.max(1,Math.round(img.naturalHeight*scale));
    const ctx=canvas.getContext('2d');if(!ctx)throw new Error('이 브라우저에서 사진을 준비하지 못했습니다.');
    ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.drawImage(img,0,0,canvas.width,canvas.height);
    const jpg=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.88));
    if(!jpg||!jpg.size||jpg.size>3*1024*1024)throw new Error('이 사진을 준비하지 못했습니다. 작은 사진으로 다시 시도해 주세요.');
    return new File([jpg],'activity.jpg',{type:'image/jpeg'});
  }finally{URL.revokeObjectURL(url);img=null;}
}
form.addEventListener('submit',async(e)=>{
 e.preventDefault();const btn=$('[type="submit"]',form),d=new FormData(form),type=String(d.get('type'));btn.disabled=true;alertIn(output,'보내는 중입니다.');
 try{
   let option;
   if(type==='photo'){
     if(d.get('consent')!=='true'||d.get('postConsent')!=='true')throw new Error('사진과 게시물 공개 동의를 확인해 주세요.');
     const photo=await cleanPhoto(d.get('photo'));const payload=new FormData();
     for(const key of ['type','title','body','nickname','consent','website'])payload.set(key,d.get(key)||'');
     payload.set('photo',photo);option={method:'POST',body:payload};
   }else{
     const consent=d.get(type==='interest'?'privacy':'postConsent')==='true';if(!consent)throw new Error('동의 항목을 확인해 주세요.');
     option=json({type,title:type==='interest'?'운영진 지원 의사':d.get('title'),body:d.get('body'),nickname:d.get('nickname'),contact:type==='interest'?d.get('contact'):'',consent,website:d.get('website')||''});
   }
   await req('/api/submissions',option);form.reset();alertIn(output,type==='interest'?'접수됐습니다. 운영진만 신청 내용을 확인할 수 있습니다.':'등록 제안을 접수했습니다. 승인되면 공개 목록에서 볼 수 있습니다.');
 }catch(e){alertIn(output,e.message||'제안 등록에 실패했습니다. 잠시 뒤 다시 시도해 주세요.',true);}
 finally{btn.disabled=false;}
});
})();
`;
