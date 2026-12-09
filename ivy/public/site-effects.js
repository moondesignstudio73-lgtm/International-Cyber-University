(() => {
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
})();