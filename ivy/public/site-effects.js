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
})();