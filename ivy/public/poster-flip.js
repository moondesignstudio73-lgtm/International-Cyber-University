(() => {
  'use strict';
  const start = () => {
    const root = document.querySelector('[data-poster-flip]');
    if (!root || root.dataset.posterEnhanced === 'yes') return;
    const rotor = root.querySelector('[data-poster-rotor]');
    const faces = Array.from(root.querySelectorAll('[data-poster-face]'));
    const images = faces.map(face => face.querySelector('img'));
    const controls = root.querySelector('[data-poster-controls]');
    const previous = root.querySelector('[data-poster-prev]');
    const next = root.querySelector('[data-poster-next]');
    const toggle = root.querySelector('[data-poster-toggle]');
    const count = root.querySelector('[data-poster-count]');
    const status = root.querySelector('[data-poster-status]');
    if (!rotor || faces.length !== 2 || images.some(image => !image) || !controls || !previous || !next || !toggle || !count || !status) return;
    root.dataset.posterEnhanced = 'yes';
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    const canObserve = typeof IntersectionObserver === 'function';
    let index = 0, ready = false, failed = false, busy = false, paused = false, hovering = false, visible = false;
    let focusWithin = root.contains(document.activeElement);
    let autoTimer = 0, settleTimer = 0, announce = false;
    const clearAuto = () => { if (autoTimer) { clearTimeout(autoTimer); autoTimer = 0; } };
    const accessibleFace = active => {
      faces.forEach((face, position) => {
        const hidden = position !== active;
        face.inert = hidden;
        face.setAttribute('aria-hidden', String(hidden));
        face.tabIndex = hidden ? -1 : 0;
      });
    };
    const syncControls = () => {
      count.textContent = String(index + 1) + ' / 2';
      const unavailable = motion.matches || !canObserve;
      toggle.disabled = unavailable;
      toggle.setAttribute('aria-pressed', String(paused || unavailable));
      toggle.textContent = unavailable ? '자동 전환 끔' : (paused ? '자동 전환 재생' : '자동 전환 멈춤');
    };
    const canPlay = () => ready && !failed && !busy && !paused && !motion.matches && canObserve && visible && !document.hidden && !hovering && !focusWithin;
    const schedule = () => {
      clearAuto();
      if (canPlay()) autoTimer = setTimeout(() => { autoTimer = 0; if (canPlay()) change(1 - index, false); }, 12000);
    };
    const finish = () => {
      if (settleTimer) { clearTimeout(settleTimer); settleTimer = 0; }
      if (!busy) return;
      busy = false; root.classList.remove('is-flipping'); root.removeAttribute('aria-busy');
      accessibleFace(index); syncControls();
      if (announce) status.textContent = String(index + 1) + '번째 포스터를 표시합니다.';
      announce = false; schedule();
    };
    const change = (target, manual) => {
      if (!ready || failed || busy || target === index) return;
      clearAuto(); index = target; announce = manual;
      root.classList.toggle('is-back', index === 1);
      if (motion.matches) {
        accessibleFace(index); syncControls();
        if (manual) status.textContent = String(index + 1) + '번째 포스터를 표시합니다.';
        announce = false; schedule(); return;
      }
      busy = true; root.classList.add('is-flipping'); root.setAttribute('aria-busy', 'true');
      accessibleFace(-1);
      // A bounded completion fallback covers interrupted/missing transitionend.
      settleTimer = setTimeout(finish, 750);
    };
    const fallback = () => {
      failed = true; ready = false; clearAuto();
      if (settleTimer) { clearTimeout(settleTimer); settleTimer = 0; }
      busy = false; index = 0; announce = false;
      root.classList.remove('is-ready', 'is-back', 'is-flipping'); root.removeAttribute('aria-busy');
      faces[0].hidden = false; faces[1].hidden = true; accessibleFace(0);
      controls.hidden = true; count.hidden = true; status.textContent = '';
    };
    const loaded = () => {
      if (failed || ready || !images.every(image => image.complete && image.naturalWidth > 0)) return;
      ready = true; faces[1].hidden = false; root.classList.add('is-ready');
      accessibleFace(0); controls.hidden = false; count.hidden = false; syncControls(); schedule();
    };
    previous.addEventListener('click', () => change(1 - index, true));
    next.addEventListener('click', () => change(1 - index, true));
    toggle.addEventListener('click', () => {
      if (motion.matches || !canObserve || !ready) return;
      paused = !paused; syncControls(); schedule();
    });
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
    const changedMotion = () => { if (motion.matches && busy) finish(); syncControls(); schedule(); };
    if (motion.addEventListener) motion.addEventListener('change', changedMotion); else if (motion.addListener) motion.addListener(changedMotion);
    for (const image of images) {
      image.addEventListener('load', loaded, {once: true}); image.addEventListener('error', fallback, {once: true});
      if (image.complete && image.naturalWidth === 0) { fallback(); break; }
    }
    loaded();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true}); else start();
})();