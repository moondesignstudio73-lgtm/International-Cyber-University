// Home-only, progressively enhanced poster presentation. Original artwork and
// links remain usable without script or when the alternate asset cannot load.
export const posterFlipHead = '<link rel="stylesheet" href="/poster-flip.css?v=20261210a"><script src="/poster-flip.js?v=20261210a" defer></script>';

export const posterFlipMarkup = `<figure class="poster poster-flip" data-poster-flip aria-label="2027 임원 모집 포스터">
<div class="poster-flip__stage"><div class="poster-flip__rotor" data-poster-rotor>
<a class="poster-flip__face poster-flip__face--front" data-poster-face href="/poster.webp" target="_blank" rel="noopener noreferrer" aria-label="2027 사회복지학과 26학번 커뮤니티 임원 모집 포스터 새 탭에서 크게 보기" aria-hidden="false"><img src="/poster.webp" alt="2027 사회복지학과 26학번 커뮤니티 임원 모집. 혼자 하던 공부, 함께 웃으며 채워가요." width="900" height="1200" fetchpriority="high" decoding="async"></a>
<a class="poster-flip__face poster-flip__face--back" data-poster-face href="/poster-alternate.svg" target="_blank" rel="noopener noreferrer" aria-label="2027 임원 모집 안내 포스터 새 탭에서 크게 보기" aria-hidden="true" tabindex="-1" inert hidden><img src="/poster-alternate.svg" alt="2027 사회복지학과 26학번 커뮤니티 임원 모집 안내 포스터." width="900" height="1200" decoding="async" fetchpriority="low"></a>
</div></div>
<figcaption class="poster-flip__caption"><span>포스터 크게 보기</span><span data-poster-count aria-live="off" hidden>1 / 2</span></figcaption>
<div class="poster-flip__controls" data-poster-controls hidden><button type="button" data-poster-prev aria-label="이전 포스터">이전</button><button type="button" data-poster-toggle aria-pressed="false">자동 전환 멈춤</button><button type="button" data-poster-next aria-label="다음 포스터">다음</button></div>
<p class="poster-flip__sr-only" data-poster-status role="status" aria-live="polite"></p>
</figure>`;

export const posterFlipStyles = `
.poster-flip .poster-flip__stage{position:relative;width:100%;aspect-ratio:3/4;perspective:1100px;background:#191817}
.poster-flip .poster-flip__rotor{position:relative;width:100%;height:100%;transform-style:preserve-3d;transform:rotateY(0deg);transition:transform .7s cubic-bezier(.4,0,.2,1)}
.poster-flip.is-back .poster-flip__rotor{transform:rotateY(180deg)}
.poster-flip:not(.is-ready) .poster-flip__rotor{transition:none;transform:none}
.poster-flip .poster-flip__face{position:absolute;inset:0;display:block;width:100%;height:100%;backface-visibility:hidden;-webkit-backface-visibility:hidden;transform:rotateY(0deg);text-decoration:none}
.poster-flip .poster-flip__face--back{transform:rotateY(180deg)}
.poster-flip .poster-flip__face[hidden],.poster-flip .poster-flip__controls[hidden],.poster-flip [data-poster-count][hidden]{display:none}
.poster-flip .poster-flip__face[aria-hidden="true"]{pointer-events:none}
.poster-flip .poster-flip__face img{display:block;width:100%;height:100%;aspect-ratio:3/4;object-fit:contain;background:#191817}
.poster-flip .poster-flip__face:focus-visible{outline:3px solid #ff692b;outline-offset:4px}
.poster-flip .poster-flip__caption{display:flex;justify-content:space-between;gap:10px;min-height:34px;padding:8px 10px;box-sizing:border-box;color:#e2ddd5;font-size:12px;line-height:1.5}
.poster-flip .poster-flip__controls{display:grid;grid-template-columns:44px minmax(0,1fr) 44px;gap:6px;padding:0 8px 8px}
.poster-flip .poster-flip__controls button{min-width:44px;min-height:44px;padding:8px 6px;border:1px solid #5c5650;border-radius:3px;background:#24201d;color:#f6f4f0;font:inherit;font-size:12px;line-height:1.4;cursor:pointer}
.poster-flip .poster-flip__controls button:focus-visible{outline:2px solid #ff692b;outline-offset:3px}
.poster-flip .poster-flip__controls button:disabled{cursor:default;color:#a9a29a}
.poster-flip .poster-flip__sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.poster-flip.is-flipping .poster-flip__rotor{will-change:transform}
@media(hover:hover) and (pointer:fine){.poster-flip .poster-flip__controls button:not(:disabled):hover{border-color:#ff692b}}
@media(prefers-reduced-motion:reduce){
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
})();`;
