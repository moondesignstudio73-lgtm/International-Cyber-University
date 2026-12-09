// Shared presentation for explicitly opted-in public pages. No form data or
// application state belongs in this module; CSS and JS are served as assets.
export const siteChromeHead = '<link rel="stylesheet" href="/site-effects.css?v=20261210b"><script src="/site-effects.js?v=20261210b" defer></script>';

const marqueeGroup = (message) => `<span class="community-marquee__group">${Array.from({length: 2}, () => `<span>${message}</span><span class="community-marquee__star">✳</span>`).join('')}</span>`;
const marqueeRow = (message, reverse = false) => `<div class="community-marquee__row${reverse ? ' community-marquee__row--reverse' : ''}"><div class="community-marquee__track">${marqueeGroup(message)}${marqueeGroup(message)}</div></div>`;

export const siteChromeMarkup = `<div class="site-chrome" data-site-chrome-ui>
<section class="community-marquee" aria-label="26학번 커뮤니티 소개">
<div class="community-marquee__caption"><span class="community-marquee__eyebrow" aria-hidden="true">OUR COMMUNITY · CLASS OF 26</span></div>
<p class="site-chrome__sr-only">국제사이버대학교 사회복지학과 26학번. 함께 배우고, 서로를 잇는 공간.</p>
<div class="community-marquee__rows" aria-hidden="true">${marqueeRow('국제사이버대학교 사회복지학과 26학번')}${marqueeRow('함께 배우고, 서로를 잇는 공간', true)}</div>
</section>
<a class="site-chrome__kakao" data-kakao-fab href="https://open.kakao.com/o/sXpm6Hti" target="_blank" rel="noopener noreferrer" aria-label="카카오톡 1:1 문의 (새 탭)"><svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" focusable="false"><path d="M16 5C9.37 5 4 9.12 4 14.2c0 3.24 2.18 6.1 5.49 7.74l-1.21 4.45a.55.55 0 0 0 .81.62l5.24-3.63c.55.06 1.11.1 1.67.1 6.63 0 12-4.12 12-9.28S22.63 5 16 5Z" fill="currentColor"/><circle cx="11" cy="14.2" r="1.25" fill="#fee500"/><circle cx="16" cy="14.2" r="1.25" fill="#fee500"/><circle cx="21" cy="14.2" r="1.25" fill="#fee500"/></svg></a>
</div>`;

export const effectsStyles = `
body[data-site-chrome="yes"] .site-chrome{width:100%;margin-top:clamp(40px,6vw,88px);color:#9b9a98;font-family:inherit}
body[data-site-chrome="yes"] .site-chrome__sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
body[data-site-chrome="yes"] .community-marquee{width:100%;overflow:hidden;background:#141414;border-top:1px solid #363431;border-bottom:1px solid #363431;padding:16px 0 20px}
body[data-site-chrome="yes"] .community-marquee__caption{max-width:1280px;margin:0 auto 14px;padding:0 clamp(20px,5vw,64px)}
body[data-site-chrome="yes"] .community-marquee__eyebrow{color:#9b9a98;font-size:10px;font-weight:650;letter-spacing:.16em;line-height:1.4}
body[data-site-chrome="yes"] .community-marquee__row{overflow:hidden;width:100%;padding:9px 0}
body[data-site-chrome="yes"] .community-marquee__row--reverse{color:#9b9a98;border-top:1px solid #363431}
body[data-site-chrome="yes"] .community-marquee__track{display:flex;width:max-content;max-width:none;will-change:auto}
body[data-site-chrome="yes"] .community-marquee__group{display:flex;flex:none;align-items:center;gap:clamp(24px,4vw,64px);padding-right:clamp(24px,4vw,64px);font-size:clamp(36px,5.8vw,84px);font-weight:750;line-height:1.25;letter-spacing:-.045em;white-space:nowrap}
body[data-site-chrome="yes"] .community-marquee__star{color:#9b9a98;font-size:.68em;line-height:1;letter-spacing:0}
body[data-site-chrome="yes"] .community-marquee__track{animation:community-marquee-travel 44s linear infinite;will-change:transform}
body[data-site-chrome="yes"] .community-marquee__row--reverse .community-marquee__track{animation-duration:39s;animation-direction:reverse}
body[data-site-chrome="yes"] .community-marquee.is-offscreen .community-marquee__track{animation-play-state:paused;will-change:auto}
body[data-site-chrome="yes"] .site-chrome__kakao{position:fixed;right:max(24px,env(safe-area-inset-right,0px));bottom:calc(24px + env(safe-area-inset-bottom,0px));z-index:35;display:flex;align-items:center;justify-content:center;width:56px;height:56px;box-sizing:border-box;border:1px solid rgba(20,20,20,.12);border-radius:50%;background:#fee500;color:#141414;box-shadow:0 5px 18px rgba(20,20,20,.17);text-decoration:none;transition:transform .18s ease,box-shadow .18s ease,opacity .15s ease,visibility .15s ease}
body[data-site-chrome="yes"] .site-chrome__kakao svg{display:block;width:32px;height:32px;flex:none}
body[data-site-chrome="yes"] .site-chrome__kakao:focus-visible{outline:3px solid #ff692b;outline-offset:5px}
body[data-site-chrome="yes"] .site-chrome__kakao.is-occluded{opacity:0;visibility:hidden;pointer-events:none}
body[data-site-chrome="yes"] footer .foot-inner{margin-inline:auto;padding-bottom:calc(100px + env(safe-area-inset-bottom,0px))}
body[data-site-chrome="yes"] .site-enter-pending{opacity:0;transform:translateY(8px)}
body[data-site-chrome="yes"] .site-enter-done{opacity:1;transform:translateY(0);transition:opacity .28s ease,transform .28s ease}
body[data-site-chrome="yes"] .site-enter-pending:focus-within{opacity:1;transform:none;transition:none}
html.site-chrome-smooth{scroll-behavior:smooth}
@keyframes community-marquee-travel{to{transform:translateX(-50%)}}
@media(hover:hover) and (pointer:fine){
body[data-site-chrome="yes"] .site-chrome__kakao:hover{transform:translateY(-2px);box-shadow:0 7px 22px rgba(20,20,20,.22)}
}
@media(hover:hover) and (pointer:fine) and (prefers-reduced-motion:no-preference){
body[data-site-chrome="yes"].site-native-cursor{cursor:url('/site-cursor.svg?v=20261210b') 12 12,auto}
body[data-site-chrome="yes"].site-native-cursor a[href],body[data-site-chrome="yes"].site-native-cursor button,body[data-site-chrome="yes"].site-native-cursor summary{cursor:url('/site-cursor.svg?v=20261210b') 12 12,pointer}
body[data-site-chrome="yes"].site-native-cursor dialog,body[data-site-chrome="yes"].site-native-cursor dialog::backdrop,body[data-site-chrome="yes"].site-native-cursor input,body[data-site-chrome="yes"].site-native-cursor select{cursor:auto}
body[data-site-chrome="yes"].site-native-cursor dialog a[href],body[data-site-chrome="yes"].site-native-cursor dialog button,body[data-site-chrome="yes"].site-native-cursor dialog summary,body[data-site-chrome="yes"].site-native-cursor input[type="button"],body[data-site-chrome="yes"].site-native-cursor input[type="submit"],body[data-site-chrome="yes"].site-native-cursor input[type="reset"]{cursor:pointer}
body[data-site-chrome="yes"].site-native-cursor textarea,body[data-site-chrome="yes"].site-native-cursor input:not([type]),body[data-site-chrome="yes"].site-native-cursor input[type="text"],body[data-site-chrome="yes"].site-native-cursor input[type="email"],body[data-site-chrome="yes"].site-native-cursor input[type="search"],body[data-site-chrome="yes"].site-native-cursor input[type="tel"],body[data-site-chrome="yes"].site-native-cursor input[type="url"],body[data-site-chrome="yes"].site-native-cursor input[type="password"],body[data-site-chrome="yes"].site-native-cursor [contenteditable=""],body[data-site-chrome="yes"].site-native-cursor [contenteditable="true"],body[data-site-chrome="yes"].site-native-cursor [contenteditable="plaintext-only"]{cursor:text}
body[data-site-chrome="yes"].site-native-cursor :is(input,textarea,select,button,a,summary,[contenteditable],[role]):disabled,body[data-site-chrome="yes"].site-native-cursor :is(input,textarea,select,button,a,summary,[contenteditable],[role])[aria-disabled="true"]{cursor:auto}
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
body[data-site-chrome="yes"] .community-marquee__caption{padding:0 20px;margin-bottom:10px}
body[data-site-chrome="yes"] .community-marquee__eyebrow{max-width:180px;font-size:9px;letter-spacing:.12em}
body[data-site-chrome="yes"] .community-marquee__group{font-size:32px;gap:28px;padding-right:28px}
body[data-site-chrome="yes"] .community-marquee__row{padding:10px 0}
body[data-site-chrome="yes"] .site-chrome__kakao{right:max(18px,env(safe-area-inset-right,0px));bottom:calc(20px + env(safe-area-inset-bottom,0px));width:52px;height:52px}
body[data-site-chrome="yes"] footer .foot-inner{padding-bottom:calc(100px + env(safe-area-inset-bottom,0px))}
}
@media(prefers-reduced-motion:reduce){
html.site-chrome-smooth{scroll-behavior:auto}
body[data-site-chrome="yes"] .community-marquee__track{animation:none;transform:none;will-change:auto}
body[data-site-chrome="yes"] .site-enter-pending,body[data-site-chrome="yes"] .site-enter-done{opacity:1;transform:none;transition:none}
body[data-site-chrome="yes"] .community-marquee__track{width:100%}
body[data-site-chrome="yes"] .community-marquee__group{width:100%;padding:0 20px;white-space:normal;text-align:center;justify-content:center;font-size:clamp(24px,4vw,46px)}
body[data-site-chrome="yes"] .community-marquee__group+.community-marquee__group,body[data-site-chrome="yes"] .community-marquee__group>span:not(:first-child){display:none}
body[data-site-chrome="yes"] .site-chrome__kakao{transition:none}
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
    const fab = chrome.querySelector('[data-kakao-fab]');
    const marquee = chrome.querySelector('.community-marquee');
    const pending = new Set();
    let observer = null;
    let marqueeVisible = true;
    const useNativeCursor = () => body.classList.remove('site-native-cursor');
    const showSection = (section, immediate = false) => {
      if (!pending.has(section)) return;
      pending.delete(section);
      section.classList.remove('site-enter-pending');
      if (!immediate) section.classList.add('site-enter-done');
      if (observer) observer.unobserve(section);
    };
    const syncMarquee = () => {
      if (marquee) marquee.classList.toggle('is-offscreen', !marqueeVisible || document.hidden);
    };
    const syncMotion = () => {
      document.documentElement.classList.toggle('site-chrome-smooth', !motion.matches);
      if (motion.matches) {
        useNativeCursor();
        for (const section of pending) showSection(section, true);
      }
    };

    // The operating system draws the cursor. No DOM pointer, coordinates,
    // pointermove handler, animation frame or scroll tracking is involved.
    const selectCursor = event => {
      body.classList.toggle('site-native-cursor', event.pointerType === 'mouse' && fine.matches && !motion.matches);
    };
    window.addEventListener('pointerover', selectCursor, {passive: true});
    window.addEventListener('pointerdown', selectCursor, {passive: true});
    window.addEventListener('pointerout', event => { if (!event.relatedTarget) useNativeCursor(); }, {passive: true});
    window.addEventListener('blur', useNativeCursor);
    document.addEventListener('keydown', useNativeCursor);
    document.addEventListener('visibilitychange', () => { if (document.hidden) useNativeCursor(); syncMarquee(); });

    // One observer handles offscreen animation and each section's first entry.
    // Initial viewport content, focused content and unsupported browsers stay
    // visible. Nested cards are not staggered or repeatedly re-animated.
    if (typeof IntersectionObserver === 'function') {
      observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
          if (entry.target === marquee) { marqueeVisible = entry.isIntersecting; syncMarquee(); }
          else if (entry.isIntersecting) showSection(entry.target);
        }
      }, {threshold: 0});
      if (marquee) {
        const rect = marquee.getBoundingClientRect();
        marqueeVisible = rect.bottom > 0 && rect.top < window.innerHeight;
        syncMarquee(); observer.observe(marquee);
      }
      if (!motion.matches) {
        for (const section of body.querySelectorAll('main section')) {
          if (section.parentElement && section.parentElement.closest('section')) continue;
          const rect = section.getBoundingClientRect();
          if (rect.width <= 0 || rect.height <= 0 || (rect.bottom > 0 && rect.top < window.innerHeight) || section.contains(document.activeElement)) continue;
          pending.add(section); section.classList.add('site-enter-pending'); observer.observe(section);
        }
      }
    }
    document.addEventListener('focusin', event => {
      for (const section of pending) if (section.contains(event.target)) showSection(section, true);
    });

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
    watch(motion, syncMotion);
    watch(fine, useNativeCursor);
    watch(small, scheduleOcclusion);
    window.addEventListener('pageshow', scheduleOcclusion);
    syncMotion(); scheduleOcclusion();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true}); else start();
})();`;

// PHP and static pages share the exact same presentation markup.
export const siteChromePhp = "<?php\ndeclare(strict_types=1);\n\n// Generated by scripts/build-ivy.mjs from worker/site-chrome.mjs.\nfunction siteChromeHead(): string {\n    return <<<'ICU26_SITE_HEAD'\n" + siteChromeHead + "\nICU26_SITE_HEAD;\n}\nfunction siteChromeMarkup(): string {\n    return <<<'ICU26_SITE_MARKUP'\n" + siteChromeMarkup + "\nICU26_SITE_MARKUP;\n}\n";
