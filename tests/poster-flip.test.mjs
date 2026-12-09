import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import { posterFlipScript, posterFlipStyles, posterFlipMarkup } from '../worker/poster-flip.mjs';

const forbidden = () => { throw new Error('Poster presentation must not access network, storage, input values or continuous animation'); };
function events(target = {}) {
  const listeners = new Map();
  return Object.assign(target, {
    addEventListener(type, callback, options) { const list = listeners.get(type) || []; list.push({ callback, options }); listeners.set(type, list); },
    removeEventListener(type, callback) { listeners.set(type, (listeners.get(type) || []).filter(item => item.callback !== callback)); },
    fire(type, event = {}) { for (const item of [...listeners.get(type) || []]) { item.callback({ target: this, currentTarget: this, preventDefault() {}, ...event }); if (item.options?.once) this.removeEventListener(type, item.callback); } },
    listenerTypes() { return [...listeners.keys()]; },
  });
}
function element(tag, attributes = {}) {
  const attrs = new Map(Object.entries(attributes)), classes = new Set();
  const node = events({ tagName: tag.toUpperCase(), dataset: {}, children: [], parentElement: null, hidden: 'hidden' in attributes, inert: 'inert' in attributes, disabled: false, tabIndex: Number(attributes.tabindex ?? (tag === 'a' && 'href' in attributes ? 0 : -1)), style: {}, textContent: '',
    classList: { add(...names) { names.forEach(name => classes.add(name)); }, remove(...names) { names.forEach(name => classes.delete(name)); }, contains(name) { return classes.has(name); }, toggle(name, force) { const on = force ?? !classes.has(name); if (on) classes.add(name); else classes.delete(name); return on; } },
    setAttribute(name, value) { attrs.set(name, String(value)); if (name === 'tabindex') this.tabIndex = Number(value); if (name === 'hidden') this.hidden = true; if (name === 'inert') this.inert = true; },
    getAttribute(name) { return attrs.get(name) ?? null; },
    hasAttribute(name) { return attrs.has(name); },
    removeAttribute(name) { attrs.delete(name); if (name === 'hidden') this.hidden = false; if (name === 'inert') this.inert = false; },
    append(...nodes) { for (const child of nodes) { child.parentElement = this; this.children.push(child); } },
    contains(other) { return this === other || this.children.some(child => child.contains(other)); },
    matches(selector) { return selector.split(',').some(part => { const s = part.trim(); const data = /^\[([\w-]+)(?:=["']?([^"'\]]+)["']?)?\]$/.exec(s); return data ? attrs.has(data[1]) && (data[2] === undefined || attrs.get(data[1]) === data[2]) : s.startsWith('.') ? classes.has(s.slice(1)) : s.toUpperCase() === this.tagName; }); },
    querySelectorAll(selector) { return this.children.flatMap(child => [...(child.matches(selector) ? [child] : []), ...child.querySelectorAll(selector)]); },
    querySelector(selector) { return this.querySelectorAll(selector)[0] || null; },
    closest(selector) { for (let current = this; current; current = current.parentElement) if (current.matches(selector)) return current; return null; },
    getBoundingClientRect() { return { top: 100, bottom: 600, left: 100, right: 400, width: 300, height: 500 }; },
  });
  Object.defineProperty(node, 'value', { get: forbidden, set: forbidden });
  return node;
}

function browser({ reduced = false, loaded = true, failed = false, io = true, present = true, hidden = false, fine = true, initialFocus = null } = {}) {
  const body = element('body'), root = element('figure', { 'data-poster-flip': '' }), rotor = element('div', { 'data-poster-rotor': '' });
  const link = element('a', { 'data-poster-link': '', href: '/officers/' }), apply = element('a', { href: '/apply' });
  const front = element('span', { 'data-poster-face': '', 'aria-hidden': 'false' }), back = element('span', { 'data-poster-face': '', hidden: '', 'aria-hidden': 'true' });
  const original = element('img'), alternate = element('img');
  Object.assign(original, { complete: true, naturalWidth: 900 }); Object.assign(alternate, { complete: loaded, naturalWidth: failed ? 0 : loaded ? 900 : 0 });
  front.append(original); back.append(alternate); rotor.append(front, back);
  link.append(rotor); root.append(link); if (present) body.append(root); body.append(apply);
  const timers = new Map(), observers = []; let timerId = 0, now = 0, scheduled = 0, focusMoves = 0;
  const document = events({ body, documentElement: element('html'), readyState: 'complete', hidden, activeElement: initialFocus === 'poster' ? link : initialFocus === 'apply' ? apply : null,
    querySelector: selector => body.querySelector(selector), querySelectorAll: selector => body.querySelectorAll(selector), createElement: forbidden,
  });
  for (const node of [root, link, apply]) node.focus = () => { focusMoves++; document.activeElement = node; };
  const motion = events({ matches: reduced }); motion.addListener = callback => motion.addEventListener('change', callback);
  const window = events({ innerHeight: 800, innerWidth: 1200, matchMedia(query) { if (query === '(prefers-reduced-motion: reduce)') return motion; assert.equal(query, '(hover: hover) and (pointer: fine)'); return { matches: fine }; }, getComputedStyle: () => ({ visibility: 'visible', display: 'block' }) });
  const clock = {
    setTimeout(callback, delay = 0) { assert.ok(Number.isFinite(delay) && delay >= 0); const id = ++timerId; scheduled++; timers.set(id, { callback, due: now + delay, delay }); return id; },
    clearTimeout(id) { timers.delete(id); },
    advance(ms) { const end = now + ms; for (let steps = 0; ; steps++) { const due = [...timers].filter(([, entry]) => entry.due <= end).sort((a, b) => a[1].due - b[1].due)[0]; if (!due) break; assert.ok(steps < 100, 'Unexpected busy timer loop'); now = due[1].due; timers.delete(due[0]); due[1].callback(); } now = end; },
  };
  Object.assign(window, clock);
  const sandbox = { window, document, ...clock, requestAnimationFrame: forbidden, cancelAnimationFrame: forbidden, setInterval: forbidden, fetch: forbidden, XMLHttpRequest: forbidden, navigator: { sendBeacon: forbidden } };
  Object.defineProperty(document, 'cookie', { get: forbidden, set: forbidden });
  for (const target of [window, sandbox]) for (const key of ['localStorage', 'sessionStorage']) Object.defineProperty(target, key, { get: forbidden, set: forbidden });
  if (io) {
    class Observer {
      constructor(callback) { this.callback = callback; this.targets = new Set(); observers.push(this); }
      observe(target) { this.targets.add(target); }
      unobserve(target) { this.targets.delete(target); }
      disconnect() { this.targets.clear(); }
      emit(isIntersecting) { this.callback([{ target: root, isIntersecting, intersectionRatio: isIntersecting ? 1 : 0 }]); }
    }
    window.IntersectionObserver = sandbox.IntersectionObserver = Observer;
  }
  vm.runInNewContext(posterFlipScript, sandbox, { timeout: 1000 });
  const focus = node => { const previous = document.activeElement; document.activeElement = node; if (root.contains(previous)) root.fire('focusout', { target: previous, relatedTarget: node }); if (root.contains(node)) root.fire('focusin', { target: node, relatedTarget: previous }); };
  return { root, rotor, link, apply, front, back, original, alternate, window, document, motion, timers, observers, clock, focus, focusMoves: () => focusMoves, scheduled: () => scheduled };
}
function accessibleFace(page, expected) {
  assert.equal(page.link.tabIndex, 0, 'The persistent poster link must always stay in tab order');
  assert.equal(page.link.inert, false, 'A transition must never make the persistent link inert');
  assert.equal(page.link.hidden, false);
  assert.equal(page.link.getAttribute('href'), '/officers/');
  assert.equal(page.link.getAttribute('aria-hidden'), null);
  for (const [index, face] of [page.front, page.back].entries()) {
    assert.equal(face.tagName, 'SPAN', 'Poster faces are not independent interactive links');
    assert.equal(face.tabIndex, -1, 'Noninteractive faces must never become tab stops');
    assert.equal(face.getAttribute('aria-hidden'), index === expected ? 'false' : 'true');
  }
}
function transitionDone(page) { page.rotor.fire('transitionend', { target: page.rotor, propertyName: 'transform' }); }

test('markup has one persistent officers link and no controls, caption, count or reserved control styles', () => {
  const links = posterFlipMarkup.match(/<a\b[^>]*>/g);
  assert.equal(links?.length, 1);
  assert.match(links[0], /data-poster-link/);
  assert.match(links[0], /href="\/officers\/"/);
  assert.match(links[0], /aria-label="[^"]+"/);
  assert.doesNotMatch(links[0], /\s(?:hidden|inert|tabindex)(?:\s|=|>)/);
  const faces = posterFlipMarkup.match(/<span\b[^>]*data-poster-face[^>]*>/g);
  assert.equal(faces?.length, 2);
  assert.doesNotMatch(faces[0], /\s(?:hidden|inert)(?:\s|=|>)/);
  assert.match(faces[1], /\shidden(?:\s|=|>)/);
  assert.match(posterFlipMarkup, /src="\/poster\.webp"/);
  assert.doesNotMatch(posterFlipMarkup, /<button\b|<figcaption\b|data-poster-(?:controls|prev|next|toggle|count|status)/);
  assert.doesNotMatch(posterFlipStyles, /poster-flip__(?:controls|caption|sr-only)|data-poster-count/);
  assert.doesNotMatch(posterFlipScript, /data-poster-(?:controls|prev|next|toggle|count|status)/);
  assert.match(posterFlipStyles, /rotateY\(/);
  assert.match(posterFlipStyles, /700ms|\.7s/);
  assert.match(posterFlipStyles, /prefers-reduced-motion:\s*reduce/);
  const page = browser({ present: false });
  assert.equal(page.timers.size + page.observers.length, 0);
});

test('enhancement waits for the alternate image and changes no content before it loads', () => {
  const page = browser({ loaded: false });
  accessibleFace(page, 0);
  assert.equal(page.back.hidden, true);
  assert.equal(page.timers.size, 0);
  page.alternate.complete = true; page.alternate.naturalWidth = 900; page.alternate.fire('load');
  page.observers.forEach(observer => observer.emit(true));
  assert.equal(page.back.hidden, false);
  accessibleFace(page, 0);
  assert.equal(page.timers.size, 1);
  assert.equal([...page.timers.values()][0].delay, 5000);
  assert.equal(page.root.querySelectorAll('button').length, 0);
});

test('flip starts stay exactly five seconds apart independently of transition completion', () => {
  const page = browser(); page.observers.forEach(observer => observer.emit(true));
  accessibleFace(page, 0);
  page.clock.advance(4999); accessibleFace(page, 0);
  page.clock.advance(1); accessibleFace(page, -1);
  assert.equal(page.timers.size, 2, 'One auto timeout and one bounded transition fallback');
  page.clock.advance(700);
  transitionDone(page); accessibleFace(page, 1);
  assert.equal(page.timers.size, 1, 'Transition completion leaves only the next automatic timeout');
  page.clock.advance(4299); accessibleFace(page, 1);
  page.clock.advance(1); accessibleFace(page, -1);
  page.clock.advance(750); accessibleFace(page, 0);
  assert.equal(page.timers.size, 1, 'Missing transitionend uses one bounded fallback');
  page.clock.advance(4249); accessibleFace(page, 0);
  page.clock.advance(1); accessibleFace(page, -1);
  assert.equal(page.focusMoves(), 0);
});

test('initial poster focus and focus on either displayed face keep the persistent link stable', () => {
  for (const initial of [true, false]) for (const index of [0, 1]) {
    if (initial && index === 1) continue;
    const page = browser({ initialFocus: initial ? 'poster' : null }); page.observers.forEach(observer => observer.emit(true));
    if (index === 1) { page.clock.advance(5000); transitionDone(page); }
    page.focus(page.link); page.clock.advance(60000);
    accessibleFace(page, index);
    assert.equal(page.document.activeElement, page.link);
    assert.equal(page.focusMoves(), 0);
    assert.equal(page.timers.size, 0);
  }
});

test('focus during a flip remains on the persistent link and leaving for apply resumes without moving focus', () => {
  const page = browser(); page.observers.forEach(observer => observer.emit(true));
  page.clock.advance(5000); accessibleFace(page, -1);
  page.focus(page.link); page.clock.advance(750); accessibleFace(page, 1);
  assert.equal(page.document.activeElement, page.link);
  assert.equal(page.timers.size, 0);
  page.focus(page.apply); assert.equal(page.timers.size, 1);
  page.clock.advance(5000); accessibleFace(page, -1);
  page.clock.advance(750); accessibleFace(page, 0);
  assert.equal(page.document.activeElement, page.apply);
  assert.equal(page.apply.getAttribute('href'), '/apply');
  assert.equal(page.focusMoves(), 0);
  const external = browser({ initialFocus: 'apply' }); external.observers.forEach(observer => observer.emit(true));
  external.clock.advance(5000); accessibleFace(external, -1);
  assert.equal(external.document.activeElement, external.apply);
  assert.equal(external.focusMoves(), 0);
});

test('focus, hover, page visibility and viewport each cancel auto work and resume at most one timeout', () => {
  const cases = [
    [page => page.focus(page.link), page => page.focus(null)],
    [page => page.root.fire('pointerenter', { pointerType: 'mouse' }), page => page.root.fire('pointerleave', { pointerType: 'mouse' })],
    [page => { page.document.hidden = true; page.document.fire('visibilitychange'); }, page => { page.document.hidden = false; page.document.fire('visibilitychange'); }],
    [page => page.observers[0].emit(false), page => page.observers[0].emit(true)],
  ];
  for (const [pause, resume] of cases) {
    const page = browser(); page.observers.forEach(observer => observer.emit(true));
    pause(page); page.clock.advance(60000); accessibleFace(page, 0);
    assert.equal(page.timers.size, 0);
    for (let index = 0; index < 5; index++) resume(page);
    page.clock.advance(0);
    assert.equal(page.timers.size, 1);
    assert.equal(page.focusMoves(), 0);
  }
});

test('reduced motion keeps the original still and settles a live transition without more movement', () => {
  const page = browser({ reduced: true }); page.observers.forEach(observer => observer.emit(true));
  assert.equal(page.timers.size, 0);
  page.clock.advance(60000);
  accessibleFace(page, 0); assert.equal(page.timers.size, 0);
  assert.equal(page.root.classList.contains('is-visible'), false);
  const live = browser(); live.observers.forEach(observer => observer.emit(true));
  live.clock.advance(5000); accessibleFace(live, -1);
  live.motion.matches = true; live.motion.fire('change'); accessibleFace(live, 1);
  assert.equal(live.timers.size, 0);
  live.motion.matches = false;
  for (let index = 0; index < 5; index++) live.motion.fire('change');
  assert.equal(live.timers.size, 1);
});

test('a hidden page or offscreen poster settles an in-flight flip without leaving an animation timer', () => {
  for (const pause of [page => { page.document.hidden = true; page.document.fire('visibilitychange'); }, page => page.observers[0].emit(false)]) {
    const page = browser(); page.observers.forEach(observer => observer.emit(true));
    page.clock.advance(5000); accessibleFace(page, -1);
    pause(page); accessibleFace(page, 1);
    assert.equal(page.timers.size, 0);
    assert.equal(page.root.classList.contains('is-flipping'), false);
    page.clock.advance(60000); accessibleFace(page, 1);
  }
});

test('the CSS border is decorative and pauses offscreen, hidden or reduced without an animation loop', () => {
  const page = browser(); page.observers.forEach(observer => observer.emit(true));
  assert.equal(page.root.classList.contains('is-visible'), true);
  page.observers[0].emit(false); assert.equal(page.root.classList.contains('is-visible'), false);
  page.observers[0].emit(true); assert.equal(page.root.classList.contains('is-visible'), true);
  page.document.hidden = true; page.document.fire('visibilitychange'); assert.equal(page.root.classList.contains('is-visible'), false);
  page.document.hidden = false; page.document.fire('visibilitychange'); assert.equal(page.root.classList.contains('is-visible'), true);
  page.motion.matches = true; page.motion.fire('change'); assert.equal(page.root.classList.contains('is-visible'), false);
  assert.match(posterFlipStyles, /\.poster-flip__link::before\{[^}]*conic-gradient\([^}]*animation:[^;}]*10s[^}]*animation-play-state:paused[^}]*pointer-events:none/);
  assert.match(posterFlipStyles, /\.poster-flip\.is-visible[^}]*animation-play-state:running/);
  assert.match(posterFlipStyles, /@media\(prefers-reduced-motion:\s*reduce\)\{\s*[^}]*::before\{animation:none/);
});

test('alternate image failure returns to the original and removes all movement', () => {
  for (const options of [{ failed: true }, { loaded: false }, {}]) {
    const page = browser(options); page.observers.forEach(observer => observer.emit(true));
    if (options.loaded !== false && !options.failed) { page.clock.advance(5000); transitionDone(page); accessibleFace(page, 1); }
    page.alternate.naturalWidth = 0; page.alternate.fire('error');
    accessibleFace(page, 0);
    assert.equal(page.front.hidden, false);
    assert.equal(page.back.hidden, true);
    assert.equal(page.root.classList.contains('is-visible'), false);
    assert.equal(page.timers.size, 0);
    page.clock.advance(60000);
    assert.equal(page.link.getAttribute('href'), '/officers/');
  }
});

test('missing observer or an initially hidden page keeps the original usable without background loops', () => {
  for (const reduced of [true, false]) {
    const page = browser({ io: false, reduced });
    page.clock.advance(60000); accessibleFace(page, 0);
    assert.equal(page.observers.length, 0);
    assert.equal(page.timers.size, 0);
    assert.ok([page.window, page.document, page.root].every(target => !target.listenerTypes().some(type => ['scroll', 'wheel', 'mousemove', 'pointermove'].includes(type))));
  }
  const hidden = browser({ hidden: true }); hidden.observers.forEach(observer => observer.emit(true));
  hidden.clock.advance(60000); accessibleFace(hidden, 0);
  assert.equal(hidden.timers.size, 0);
  assert.equal(hidden.root.classList.contains('is-visible'), false);
  assert.doesNotMatch(posterFlipScript, /requestAnimationFrame|setInterval/);
});
