// Shared presentation for explicitly opted-in public pages. No form data or
// application state belongs in this module; CSS and JS are served as assets.
export const siteChromeHead = '<link rel="stylesheet" href="/site-effects.css?v=20261210a"><script src="/site-effects.js?v=20261210a" defer></script>';

const marqueeGroup = (message) => `<span class="community-marquee__group">${Array.from({length: 3}, () => `<span>${message}</span><span class="community-marquee__star">✳</span>`).join('')}</span>`;
const marqueeRow = (message, reverse = false) => `<div class="community-marquee__row${reverse ? ' community-marquee__row--reverse' : ''}"><div class="community-marquee__track">${marqueeGroup(message)}${marqueeGroup(message)}</div></div>`;

export const siteChromeMarkup = `<div class="site-chrome" data-site-chrome-ui>
<section class="community-marquee" aria-label="26학번 커뮤니티 소개">
<div class="community-marquee__tools"><span class="community-marquee__eyebrow" aria-hidden="true">OUR COMMUNITY · CLASS OF 26</span><button type="button" class="community-marquee__toggle" data-marquee-toggle aria-pressed="false" aria-label="흐르는 자막 일시정지" hidden><span data-marquee-toggle-label>자막 멈추기</span><span aria-hidden="true">Ⅱ</span></button></div>
<p class="site-chrome__sr-only">국제사이버대학교 사회복지학과 26학번. 함께 배우고, 서로를 잇는 공간.</p>
<div class="community-marquee__rows" aria-hidden="true">${marqueeRow('국제사이버대학교 사회복지학과 26학번')}${marqueeRow('함께 배우고, 서로를 잇는 공간', true)}</div>
</section>
<a class="site-chrome__kakao" data-kakao-fab href="https://open.kakao.com/o/sXpm6Hti" target="_blank" rel="noopener noreferrer" aria-label="카카오톡 1:1 문의 (새 탭)"><svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" focusable="false"><path d="M16 5C9.37 5 4 9.12 4 14.2c0 3.24 2.18 6.1 5.49 7.74l-1.21 4.45a.55.55 0 0 0 .81.62l5.24-3.63c.55.06 1.11.1 1.67.1 6.63 0 12-4.12 12-9.28S22.63 5 16 5Z" fill="currentColor"/><circle cx="11" cy="14.2" r="1.25" fill="#fee500"/><circle cx="16" cy="14.2" r="1.25" fill="#fee500"/><circle cx="21" cy="14.2" r="1.25" fill="#fee500"/></svg></a>
</div>`;

export const effectsStyles = `
body[data-site-chrome="yes"] .site-chrome{width:100%;margin-top:clamp(40px,6vw,88px);color:#f6f4f0;font-family:inherit}
body[data-site-chrome="yes"] .site-chrome__sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
body[data-site-chrome="yes"] .community-marquee{width:100%;overflow:hidden;background:#141414;border-top:1px solid #363431;border-bottom:1px solid #363431;padding:16px 0 20px}
body[data-site-chrome="yes"] .community-marquee__tools{display:flex;align-items:center;justify-content:space-between;gap:16px;max-width:1280px;margin:0 auto 14px;padding:0 clamp(20px,5vw,64px)}
body[data-site-chrome="yes"] .community-marquee__eyebrow{color:#f6f4f0;font-size:10px;font-weight:650;letter-spacing:.16em;line-height:1.4}
body[data-site-chrome="yes"] .community-marquee__toggle{display:inline-flex;align-items:center;gap:12px;min-height:44px;padding:8px 12px;border:1px solid #363431;border-radius:3px;background:transparent;color:#f6f4f0;font:inherit;font-size:11px;line-height:1.4;cursor:pointer}
body[data-site-chrome="yes"] .community-marquee__toggle[hidden]{display:none}
body[data-site-chrome="yes"] .community-marquee__toggle:focus-visible{outline:2px solid #ff692b;outline-offset:4px}
body[data-site-chrome="yes"] .community-marquee__toggle:disabled{cursor:default;opacity:.7}
body[data-site-chrome="yes"] .community-marquee__row{overflow:hidden;width:100%;padding:9px 0}
body[data-site-chrome="yes"] .community-marquee__row--reverse{color:#ff692b;border-top:1px solid #363431}
body[data-site-chrome="yes"] .community-marquee__track{display:flex;width:max-content;max-width:none;will-change:auto}
body[data-site-chrome="yes"] .community-marquee__group{display:flex;flex:none;align-items:center;gap:clamp(24px,4vw,64px);padding-right:clamp(24px,4vw,64px);font-size:clamp(36px,5.8vw,84px);font-weight:750;line-height:1.25;letter-spacing:-.045em;white-space:nowrap}
body[data-site-chrome="yes"] .community-marquee__star{color:#ff692b;font-size:.68em;line-height:1;letter-spacing:0}
body[data-site-chrome="yes"] .community-marquee__row--reverse .community-marquee__star{color:#f6f4f0}
body[data-site-chrome="yes"].site-enhanced .community-marquee__track{animation:community-marquee-travel 44s linear infinite;will-change:transform}
body[data-site-chrome="yes"].site-enhanced .community-marquee__row--reverse .community-marquee__track{animation-duration:39s;animation-direction:reverse}
body[data-site-chrome="yes"].site-enhanced .community-marquee.is-paused .community-marquee__track{animation-play-state:paused}
body[data-site-chrome="yes"] .site-chrome__kakao{position:fixed;right:max(24px,env(safe-area-inset-right,0px));bottom:calc(24px + env(safe-area-inset-bottom,0px));z-index:35;display:flex;align-items:center;justify-content:center;width:56px;height:56px;box-sizing:border-box;border:1px solid rgba(20,20,20,.12);border-radius:50%;background:#fee500;color:#141414;box-shadow:0 5px 18px rgba(20,20,20,.17);text-decoration:none;transition:transform .18s ease,box-shadow .18s ease,opacity .15s ease,visibility .15s ease}
body[data-site-chrome="yes"] .site-chrome__kakao svg{display:block;width:32px;height:32px;flex:none}
body[data-site-chrome="yes"] .site-chrome__kakao:focus-visible{outline:3px solid #ff692b;outline-offset:5px}
body[data-site-chrome="yes"] .site-chrome__kakao.is-occluded{opacity:0;visibility:hidden;pointer-events:none}
body[data-site-chrome="yes"] footer .foot-inner{margin-inline:auto;padding-bottom:calc(100px + env(safe-area-inset-bottom,0px))}
body[data-site-chrome="yes"] .site-pointer-ring,body[data-site-chrome="yes"] .site-pointer-dot{position:fixed;left:0;top:0;z-index:10000;display:block;box-sizing:border-box;border-radius:50%;pointer-events:none;opacity:0;visibility:hidden;transform:translate3d(-100px,-100px,0);will-change:transform;contain:layout style paint}
body[data-site-chrome="yes"] .site-pointer-ring{width:21px;height:21px;border:1px solid #ff692b;background:transparent}
body[data-site-chrome="yes"] .site-pointer-dot{width:5px;height:5px;background:#ff692b}
body[data-site-chrome="yes"] .site-pointer-ring.is-visible,body[data-site-chrome="yes"] .site-pointer-dot.is-visible{opacity:1;visibility:visible}
body[data-site-chrome="yes"].site-enhanced .hero{animation:community-hero-arrive .65s cubic-bezier(.2,.65,.3,1) both}
html.site-chrome-smooth{scroll-behavior:smooth}
@keyframes community-marquee-travel{to{transform:translateX(-50%)}}
@keyframes community-hero-arrive{from{opacity:.84;transform:translateY(9px)}to{opacity:1;transform:translateY(0)}}
@media(hover:hover) and (pointer:fine){
body[data-site-chrome="yes"] .community-marquee:hover .community-marquee__track{animation-play-state:paused}
body[data-site-chrome="yes"] .community-marquee__toggle:not(:disabled):hover{border-color:#ff692b;background:#24211e}
body[data-site-chrome="yes"] .site-chrome__kakao:hover{transform:translateY(-2px);box-shadow:0 7px 22px rgba(20,20,20,.22)}
}
@media(max-width:1100px){
body[data-site-chrome="yes"] .head-inner{flex-wrap:wrap;gap:8px;padding-block:14px}
body[data-site-chrome="yes"] .head nav{flex-wrap:wrap;gap:4px 22px}
}
body[data-site-chrome="yes"] footer .footer-links{min-width:0;max-width:100%;flex-shrink:1}
body[data-site-chrome="yes"] footer .brand-mini{min-width:0;max-width:100%}
body[data-site-chrome="yes"] .site-chrome:last-child{padding-bottom:calc(96px + env(safe-area-inset-bottom,0px))}
@media(max-width:760px){
body[data-site-chrome="yes"] .community-marquee{padding-top:12px;padding-bottom:14px}
body[data-site-chrome="yes"] .community-marquee__tools{padding:0 20px;margin-bottom:10px}
body[data-site-chrome="yes"] .community-marquee__eyebrow{max-width:180px;font-size:9px;letter-spacing:.12em}
body[data-site-chrome="yes"] .community-marquee__group{font-size:32px;gap:28px;padding-right:28px}
body[data-site-chrome="yes"] .community-marquee__row{padding:10px 0}
body[data-site-chrome="yes"] .site-chrome__kakao{right:max(18px,env(safe-area-inset-right,0px));bottom:calc(20px + env(safe-area-inset-bottom,0px));width:52px;height:52px}
body[data-site-chrome="yes"] footer .foot-inner{padding-bottom:calc(100px + env(safe-area-inset-bottom,0px))}
}
@media(prefers-reduced-motion:reduce){
html.site-chrome-smooth{scroll-behavior:auto}
body[data-site-chrome="yes"].site-enhanced .community-marquee__track,body[data-site-chrome="yes"].site-enhanced .hero{animation:none;transform:none;will-change:auto}
body[data-site-chrome="yes"] .community-marquee__track{width:100%}
body[data-site-chrome="yes"] .community-marquee__group{width:100%;padding:0 20px;white-space:normal;text-align:center;justify-content:center;font-size:clamp(24px,4vw,46px)}
body[data-site-chrome="yes"] .community-marquee__group+.community-marquee__group,body[data-site-chrome="yes"] .community-marquee__group>span:not(:first-child){display:none}
body[data-site-chrome="yes"] .site-chrome__kakao{transition:none}
body[data-site-chrome="yes"] .site-pointer-ring,body[data-site-chrome="yes"] .site-pointer-dot{display:none}
}
`;

export const effectsScript = `(() => {
  'use strict';
  const start = () => {
    const body = document.body;
    if (!body || body.dataset.siteChrome !== 'yes') return;
    const chrome = body.querySelector('.site-chrome[data-site-chrome-ui]');
    if (!chrome || chrome.dataset.enhanced === 'yes') return;
    chrome.dataset.enhanced = 'yes';
    body.classList.add('site-enhanced');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    const small = window.matchMedia('(max-width: 760px), (pointer: coarse)');
    const marquee = chrome.querySelector('.community-marquee');
    const toggle = chrome.querySelector('[data-marquee-toggle]');
    const label = chrome.querySelector('[data-marquee-toggle-label]');
    const fab = chrome.querySelector('[data-kakao-fab]');
    let paused = false;
    const syncMotion = () => {
      const stopped = paused || motion.matches;
      if (marquee) marquee.classList.toggle('is-paused', stopped);
      if (toggle) {
        toggle.hidden = false;
        toggle.disabled = motion.matches;
        toggle.setAttribute('aria-pressed', String(stopped));
        toggle.setAttribute('aria-label', motion.matches ? '기기 설정에 따라 자막이 정지되어 있습니다' : (paused ? '흐르는 자막 다시 재생' : '흐르는 자막 일시정지'));
      }
      if (label) label.textContent = motion.matches ? '동작 줄임 설정' : (paused ? '자막 재생하기' : '자막 멈추기');
      document.documentElement.classList.toggle('site-chrome-smooth', !motion.matches);
    };
    if (toggle) toggle.addEventListener('click', () => { if (!motion.matches) { paused = !paused; syncMotion(); } });

    // Coordinates come from the viewport. Native cursors and all pointer event
    // targets stay unchanged; the two visual elements can never intercept input.
    let ring = null, dot = null, pointerFrame = 0, x = 0, y = 0;
    let pointerVisible = false;
    const hidePointer = () => {
      pointerVisible = false;
      if (pointerFrame) { cancelAnimationFrame(pointerFrame); pointerFrame = 0; }
      if (ring) ring.classList.remove('is-visible');
      if (dot) dot.classList.remove('is-visible');
    };
    const ensurePointer = () => {
      if (ring || !fine.matches || motion.matches) return;
      ring = document.createElement('span'); dot = document.createElement('span');
      ring.className = 'site-pointer-ring'; dot.className = 'site-pointer-dot';
      ring.setAttribute('aria-hidden', 'true'); dot.setAttribute('aria-hidden', 'true');
      body.append(ring, dot);
    };
    const drawPointer = () => {
      pointerFrame = 0;
      if (!pointerVisible || !ring || !dot) return;
      const transform = 'translate3d(' + x + 'px,' + y + 'px,0) translate(-50%,-50%)';
      ring.style.transform = transform; dot.style.transform = transform;
      ring.classList.add('is-visible'); dot.classList.add('is-visible');
    };
    window.addEventListener('pointermove', event => {
      if (!fine.matches || motion.matches || (event.pointerType !== 'mouse' && event.pointerType !== 'pen')) { hidePointer(); return; }
      ensurePointer(); x = event.clientX; y = event.clientY; pointerVisible = true;
      if (!pointerFrame) pointerFrame = requestAnimationFrame(drawPointer);
    }, {passive: true});
    window.addEventListener('pointerdown', event => { if (event.pointerType === 'touch') hidePointer(); }, {passive: true});
    window.addEventListener('pointerout', event => { if (!event.relatedTarget) hidePointer(); }, {passive: true});
    window.addEventListener('blur', hidePointer);
    document.addEventListener('keydown', hidePointer);
    document.addEventListener('visibilitychange', () => { if (document.hidden) hidePointer(); });

    // Only geometry and visibility are inspected. Values, form events, network
    // requests and application storage are deliberately outside this module.
    let occlusionFrame = 0;
    const syncOcclusion = () => {
      occlusionFrame = 0;
      if (!fab) return;
      let covered = false;
      const ownsFocus = fab === document.activeElement || fab.contains(document.activeElement);
      if (!ownsFocus) {
        const button = fab.getBoundingClientRect();
        const candidates = body.querySelectorAll('main input:not([type="hidden"]), main textarea, main select, main button, main a[href], main [contenteditable="true"], main [tabindex]:not([tabindex="-1"])');
        for (const element of candidates) {
          const rect = element.getBoundingClientRect();
          if (rect.width <= 0 || rect.height <= 0 || rect.bottom <= 0 || rect.top >= window.innerHeight) continue;
          const style = window.getComputedStyle(element);
          if (style.visibility === 'hidden' || style.display === 'none' || style.opacity === '0') continue;
          if (rect.left < button.right + 8 && rect.right > button.left - 8 && rect.top < button.bottom + 8 && rect.bottom > button.top - 8) { covered = true; break; }
        }
      }
      fab.classList.toggle('is-occluded', covered);
      if (covered) fab.setAttribute('aria-hidden', 'true'); else fab.removeAttribute('aria-hidden');
      fab.tabIndex = covered ? -1 : 0;
    };
    const scheduleOcclusion = () => { if (!occlusionFrame) occlusionFrame = requestAnimationFrame(syncOcclusion); };
    window.addEventListener('scroll', scheduleOcclusion, {passive: true, capture: true});
    window.addEventListener('resize', scheduleOcclusion, {passive: true});
    document.addEventListener('focusin', scheduleOcclusion);
    document.addEventListener('focusout', scheduleOcclusion);
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', scheduleOcclusion, {passive: true});
      window.visualViewport.addEventListener('scroll', scheduleOcclusion, {passive: true});
    }
    const watch = (query, listener) => { if (query.addEventListener) query.addEventListener('change', listener); else if (query.addListener) query.addListener(listener); };
    watch(motion, () => { syncMotion(); hidePointer(); });
    watch(fine, hidePointer);
    watch(small, scheduleOcclusion);
    window.addEventListener('pageshow', scheduleOcclusion);
    syncMotion(); scheduleOcclusion();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true}); else start();
})();`;

// PHP and static pages share the exact same presentation markup.
export const siteChromePhp = "<?php\ndeclare(strict_types=1);\n\n// Generated by scripts/build-ivy.mjs from worker/site-chrome.mjs.\nfunction siteChromeHead(): string {\n    return <<<'ICU26_SITE_HEAD'\n" + siteChromeHead + "\nICU26_SITE_HEAD;\n}\nfunction siteChromeMarkup(): string {\n    return <<<'ICU26_SITE_MARKUP'\n" + siteChromeMarkup + "\nICU26_SITE_MARKUP;\n}\n";
