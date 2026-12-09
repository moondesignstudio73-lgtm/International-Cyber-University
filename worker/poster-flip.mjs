// Home-only automatic poster presentation. A single persistent link preserves focus.
export const posterFlipHead = '<link rel="stylesheet" href="/poster-flip.css?v=20261210c"><script src="/poster-flip.js?v=20261210c" defer></script>';
export const posterFlipMarkup = `<figure class="poster poster-flip" data-poster-flip aria-label="2027 임원 모집 포스터">
<a class="poster-flip__link" data-poster-link href="/officers/" aria-label="26학번 임원 소개 보기">
<div class="poster-flip__stage"><div class="poster-flip__rotor" data-poster-rotor>
<span class="poster-flip__face poster-flip__face--front" data-poster-face aria-hidden="false"><img src="/poster.webp" alt="2027 사회복지학과 26학번 커뮤니티 임원 모집. 혼자 하던 공부, 함께 웃으며 채워가요." width="900" height="1200" fetchpriority="high" decoding="async"></span>
<span class="poster-flip__face poster-flip__face--back" data-poster-face aria-hidden="true" hidden><img src="/poster-alternate.svg" alt="2027 사회복지학과 26학번 커뮤니티 임원 모집 안내 포스터." width="900" height="1200" decoding="async" fetchpriority="low"></span>
</div></div></a>
</figure>`;
export const posterFlipStyles = `
.poster-flip .poster-flip__link{display:block;position:relative;overflow:hidden;isolation:isolate;padding:1px;background:#524945;text-decoration:none}
.poster-flip .poster-flip__link::before{content:"";position:absolute;inset:-50%;background:conic-gradient(transparent 0deg 265deg,rgba(255,155,88,.12) 300deg,rgba(255,186,120,.65) 330deg,transparent 360deg);transform:rotate(0deg);animation:poster-edge-orbit 10s linear infinite;animation-play-state:paused;pointer-events:none}
.poster-flip.is-visible .poster-flip__link::before{animation-play-state:running}
.poster-flip .poster-flip__link:focus-visible{outline:3px solid #ff692b;outline-offset:4px}
.poster-flip .poster-flip__stage{position:relative;z-index:1;width:100%;aspect-ratio:3/4;perspective:1100px;background:#191817}
.poster-flip .poster-flip__rotor{position:relative;width:100%;height:100%;transform-style:preserve-3d;transform:rotateY(0deg);transition:transform .7s cubic-bezier(.4,0,.2,1)}
.poster-flip.is-back .poster-flip__rotor{transform:rotateY(180deg)}
.poster-flip:not(.is-ready) .poster-flip__rotor{transition:none;transform:none}
.poster-flip .poster-flip__face{padding:0;margin:0;position:absolute;inset:0;display:block;width:100%;height:100%;backface-visibility:hidden;-webkit-backface-visibility:hidden;transform:rotateY(0deg)}
.poster-flip .poster-flip__face--back{transform:rotateY(180deg)}
.poster-flip .poster-flip__face[hidden]{display:none}
.poster-flip .poster-flip__face img{display:block;width:100%;height:100%;aspect-ratio:3/4;object-fit:contain;background:#191817}
.poster-flip.is-flipping .poster-flip__rotor{will-change:transform}
@keyframes poster-edge-orbit{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){
.poster-flip .poster-flip__link::before{animation:none}
.poster-flip .poster-flip__stage{perspective:none}
.poster-flip .poster-flip__rotor,.poster-flip.is-back .poster-flip__rotor{transition:none;transform:none;transform-style:flat}
.poster-flip .poster-flip__face,.poster-flip .poster-flip__face--back{transform:none}
.poster-flip:not(.is-back) .poster-flip__face--back,.poster-flip.is-back .poster-flip__face--front{display:none}
}
`;
export const posterFlipScript = `(() => {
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
})();`;
