(() => {
  'use strict';
  const start = () => {
    const root = document.querySelector('[data-poster-flip]');
    if (!root || root.dataset.posterEnhanced === 'yes') return;
    const rotor = root.querySelector('[data-poster-rotor]');
    const link = root.querySelector('[data-poster-link]');
    const faces = Array.from(root.querySelectorAll('[data-poster-face]'));
    const images = faces.map(face => face.querySelector('img'));
    if (!rotor || !link || faces.length !== 2 || images.some(image => !image)) return;
    root.dataset.posterEnhanced = 'yes';
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    const canObserve = typeof IntersectionObserver === 'function';
    let index = 0, ready = false, failed = false, busy = false, hovering = false, visible = false;
    let focusWithin = root.contains(document.activeElement);
    let autoTimer = 0, settleTimer = 0;
    const clearAuto = () => { if (autoTimer) { clearTimeout(autoTimer); autoTimer = 0; } };
    const accessibleFace = active => {
      faces.forEach((face, position) => face.setAttribute('aria-hidden', String(position !== active)));
    };
    const canPlay = () => ready && !failed && !motion.matches && canObserve && visible && !document.hidden && !hovering && !focusWithin;
    const schedule = () => {
      clearAuto();
      root.classList.toggle('is-visible', ready && visible && !document.hidden && !motion.matches);
      if (canPlay()) autoTimer = setTimeout(() => { autoTimer = 0; if (canPlay()) change(); }, 5000);
    };
    const finish = () => {
      if (settleTimer) { clearTimeout(settleTimer); settleTimer = 0; }
      if (!busy) return;
      busy = false; root.classList.remove('is-flipping'); root.removeAttribute('aria-busy');
      accessibleFace(index);
    };
    const change = () => {
      if (!canPlay() || busy) return;
      index = 1 - index;
      root.classList.toggle('is-back', index === 1);
      busy = true; root.classList.add('is-flipping'); root.setAttribute('aria-busy', 'true');
      accessibleFace(-1);
      settleTimer = setTimeout(finish, 750);
      // Start-to-start cadence stays five seconds, independent of transition duration.
      schedule();
    };
    const fallback = () => {
      failed = true; ready = false; clearAuto();
      if (settleTimer) { clearTimeout(settleTimer); settleTimer = 0; }
      busy = false; index = 0;
      root.classList.remove('is-ready', 'is-back', 'is-flipping', 'is-visible'); root.removeAttribute('aria-busy');
      faces[0].hidden = false; faces[1].hidden = true; accessibleFace(0);
    };
    const loaded = () => {
      if (failed || ready || !images.every(image => image.complete && image.naturalWidth > 0)) return;
      ready = true; faces[1].hidden = false; root.classList.add('is-ready');
      accessibleFace(0); schedule();
    };
    rotor.addEventListener('transitionend', event => { if (event.target === rotor && event.propertyName === 'transform') finish(); });
    root.addEventListener('focusin', () => { focusWithin = true; clearAuto(); });
    root.addEventListener('focusout', event => { focusWithin = root.contains(event.relatedTarget); schedule(); });
    root.addEventListener('pointerenter', event => { if (fine.matches && event.pointerType !== 'touch') { hovering = true; clearAuto(); } }, {passive: true});
    root.addEventListener('pointerleave', () => { hovering = false; schedule(); }, {passive: true});
    document.addEventListener('visibilitychange', () => { if (document.hidden && busy) finish(); schedule(); });
    if (canObserve) {
      const rect = root.getBoundingClientRect(); visible = rect.bottom > 0 && rect.top < window.innerHeight;
      const observer = new IntersectionObserver(entries => {
        for (const entry of entries) if (entry.target === root) {
          visible = entry.isIntersecting;
          if (!visible && busy) finish();
          schedule();
        }
      }, {threshold: 0});
      observer.observe(root);
    }
    const changedMotion = () => { if (motion.matches && busy) finish(); schedule(); };
    if (motion.addEventListener) motion.addEventListener('change', changedMotion); else if (motion.addListener) motion.addListener(changedMotion);
    for (const image of images) {
      image.addEventListener('load', loaded, {once: true}); image.addEventListener('error', fallback, {once: true});
      if (image.complete && image.naturalWidth === 0) { fallback(); break; }
    }
    loaded();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true}); else start();
})();