import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import { effectsScript, effectsStyles, siteChromeMarkup } from '../worker/site-chrome.mjs';

function eventTarget(target = {}) {
  const listeners = new Map();
  return Object.assign(target, {
    addEventListener(type, callback, options) { const list = listeners.get(type) || []; list.push({ callback, options }); listeners.set(type, list); },
    fire(type, event = {}) { for (const item of [...listeners.get(type) || []]) { item.callback({ target: this, ...event }); if (item.options?.once) listeners.set(type, listeners.get(type).filter(other => other !== item)); } },
    listenerTypes() { return [...listeners.keys()]; },
  });
}
function element(tag = 'div') {
  const classes = new Set(), attributes = new Map();
  const node = eventTarget({ tagName: tag.toUpperCase(), dataset: {}, children: [], parentElement: null, tabIndex: 0, style: {},
    rect: { left: 100, top: 100, right: 200, bottom: 144, width: 100, height: 44 },
    computed: { visibility: 'visible', display: 'block', opacity: '1' },
    classList: {
      add(...names) { names.forEach(name => classes.add(name)); },
      remove(...names) { names.forEach(name => classes.delete(name)); },
      contains(name) { return classes.has(name); },
      toggle(name, force) { const on = force === undefined ? !classes.has(name) : force; if (on) classes.add(name); else classes.delete(name); return on; },
    },
    setAttribute(name, value) { attributes.set(name, String(value)); },
    getAttribute(name) { return attributes.get(name) ?? null; },
    removeAttribute(name) { attributes.delete(name); },
    append(...nodes) { nodes.forEach(child => { child.parentElement = this; this.children.push(child); }); },
    contains(other) { return other === this || this.children.some(child => child.contains(other)); },
    closest(selector) { assert.equal(selector, 'section'); for (let item = this; item; item = item.parentElement) if (item.tagName === 'SECTION') return item; return null; },
    getBoundingClientRect() { return this.rect; },
  });
  Object.defineProperty(node, 'className', { get: () => [...classes].join(' '), set(value) { classes.clear(); value.split(/\s+/).filter(Boolean).forEach(name => classes.add(name)); } });
  Object.defineProperty(node, 'value', { get() { throw new Error('Presentation must not read form values'); } });
  return node;
}

function browser({ reduced = false, fine = true, optIn = true, markup = true, enhanced = false, io = true, focusedSection = false } = {}) {
  const body = element('body'), main = element('main'), chrome = element(), marquee = element(), fab = element('a'), button = element('button');
  const visible = element('section'), below = element('section'), focused = element('section'), nested = element('section'), input = element('input');
  visible.rect = { left: 0, top: 100, right: 800, bottom: 400, width: 800, height: 300 };
  below.rect = { ...visible.rect, top: 1000, bottom: 1300 };
  focused.rect = { ...visible.rect, top: 1500, bottom: 1800 };
  nested.rect = { ...below.rect };
  body.append(main); main.append(visible, below, focused, button); below.append(nested); focused.append(input);
  const sections = [visible, below, nested, focused];
  const created = [], frames = new Map(), observers = [];
  let frameId = 0, frameRequests = 0, mediaReads = 0;
  body.dataset.siteChrome = optIn ? 'yes' : 'no';
  if (enhanced) chrome.dataset.enhanced = 'yes';
  if (markup) body.append(chrome);
  body.querySelector = selector => { assert.equal(selector, '.site-chrome[data-site-chrome-ui]'); return markup ? chrome : null; };
  body.querySelectorAll = selector => { if (selector === 'main section') return sections; assert.match(selector, /^main input/); return [button, input]; };
  const nodes = new Map([['.community-marquee', marquee], ['[data-kakao-fab]', fab]]);
  chrome.querySelector = selector => { assert.ok(nodes.has(selector), 'Unexpected presentation query: ' + selector); return nodes.get(selector); };
  fab.rect = { left: 900, top: 700, right: 956, bottom: 756, width: 56, height: 56 };
  const motion = eventTarget({ matches: reduced }), precision = eventTarget({ matches: fine }), small = eventTarget({ matches: !fine });
  const queries = new Map([['(prefers-reduced-motion: reduce)', motion], ['(hover: hover) and (pointer: fine)', precision], ['(max-width: 760px), (pointer: coarse)', small]]);
  const window = eventTarget({ innerHeight: 800, innerWidth: 1200, visualViewport: eventTarget(),
    matchMedia(query) { mediaReads++; assert.ok(queries.has(query), 'Unexpected media query'); return queries.get(query); },
    getComputedStyle(node) { return node.computed; },
  });
  const document = eventTarget({ body, documentElement: element('html'), readyState: 'complete', hidden: false, activeElement: focusedSection ? input : null,
    createElement(tag) { const node = element(tag); created.push(node); return node; },
    querySelectorAll: body.querySelectorAll,
  });
  const forbidden = () => { throw new Error('Presentation must not access network, cookies or application storage'); };
  Object.defineProperty(document, 'cookie', { get: forbidden, set: forbidden });
  for (const name of ['localStorage', 'sessionStorage']) Object.defineProperty(window, name, { get: forbidden });
  window.fetch = forbidden;
  const sandbox = { window, document, fetch: forbidden, XMLHttpRequest: forbidden, navigator: { sendBeacon: forbidden },
    requestAnimationFrame(callback) { frameRequests++; const id = ++frameId; frames.set(id, callback); return id; },
    cancelAnimationFrame(id) { frames.delete(id); },
  };
  if (io) {
    class Observer {
      constructor(callback) { this.callback = callback; this.targets = new Set(); this.unobserved = []; observers.push(this); }
      observe(target) { this.targets.add(target); }
      unobserve(target) { this.targets.delete(target); this.unobserved.push(target); }
      disconnect() { this.targets.clear(); }
      emit(target, isIntersecting) { this.callback([{ target, isIntersecting, intersectionRatio: isIntersecting ? 1 : 0 }], this); }
    }
    window.IntersectionObserver = sandbox.IntersectionObserver = Observer;
  }
  for (const name of ['localStorage', 'sessionStorage']) Object.defineProperty(sandbox, name, { get: forbidden });
  const flush = () => {
    for (let count = 0; frames.size; count++) {
      assert.ok(count < 20, 'Unexpected continuous animation loop');
      const pending = [...frames.values()]; frames.clear(); pending.forEach(callback => callback());
    }
  };
  vm.runInNewContext(effectsScript, sandbox, { timeout: 1000 });
  return { body, chrome, marquee, fab, button, input, visible, below, focused, nested, sections, created, window, document, motion, precision, flush, frames, observers, mediaReads: () => mediaReads, frameRequests: () => frameRequests };
}

test('public opt-in and markup guards leave other pages untouched', () => {
  for (const options of [{ optIn: false }, { markup: false }, { enhanced: true }]) {
    const page = browser(options);
    assert.equal(page.body.classList.contains('site-enhanced'), false);
    assert.equal(page.created.length + page.observers.length + page.mediaReads() + page.frames.size, 0);
    assert.deepEqual(page.window.listenerTypes().concat(page.document.listenerTypes()), []);
  }
});

test('native cursor has an ordinary CSS fallback and never creates DOM pointer animation', () => {
  const page = browser(); page.flush();
  const before = page.frameRequests();
  page.window.fire('pointerover', { pointerType: 'mouse' });
  assert.equal(page.body.classList.contains('site-native-cursor'), true);
  for (let index = 0; index < 20; index++) page.window.fire('pointermove', { pointerType: 'mouse', clientX: index, clientY: index });
  page.window.fire('wheel'); page.flush();
  assert.equal(page.created.length, 0);
  assert.equal(page.frameRequests(), before);
  assert.ok(!page.window.listenerTypes().some(type => ['pointermove', 'mousemove', 'wheel'].includes(type)));
  assert.ok(!page.document.listenerTypes().includes('wheel'));
  assert.match(effectsStyles, /cursor:\s*url\([^)]*site-cursor\.svg[^)]*\)[^;}\n]*,\s*auto\s*(?:;|})/);
  assert.match(effectsStyles, /cursor:\s*url\([^)]*site-cursor\.svg[^)]*\)[^;}\n]*,\s*pointer\s*(?:;|})/);
  assert.doesNotMatch(effectsStyles, /cursor:\s*none/);
});

test('keyboard, touch, coarse pointers and reduced motion retain native default input behavior', () => {
  for (const options of [{ fine: false }, { reduced: true }]) {
    const page = browser(options); page.window.fire('pointerover', { pointerType: 'mouse' }); page.flush();
    assert.equal(page.body.classList.contains('site-native-cursor'), false);
    assert.equal(page.created.length, 0);
  }
  const page = browser(); page.flush();
  page.window.fire('pointerover', { pointerType: 'mouse' }); page.document.fire('keydown', { key: 'Tab' });
  assert.equal(page.body.classList.contains('site-native-cursor'), false);
  page.window.fire('pointerdown', { pointerType: 'mouse' }); page.window.fire('pointerdown', { pointerType: 'touch' });
  assert.equal(page.body.classList.contains('site-native-cursor'), false);
  page.window.fire('pointerover', { pointerType: 'mouse' }); page.window.fire('blur');
  assert.equal(page.body.classList.contains('site-native-cursor'), false);
});

test('marquee has no pause control or hover pause and one observer pauses it only offscreen or hidden', () => {
  assert.doesNotMatch(siteChromeMarkup, /data-marquee-toggle/);
  assert.doesNotMatch(effectsStyles, /community-marquee:hover/);
  assert.match(effectsStyles, /\.community-marquee__track\{animation:[^}]*infinite/);
  assert.match(effectsStyles, /\.community-marquee\.is-offscreen[^}]*animation-play-state:paused/);
  const page = browser(); page.flush(); assert.equal(page.observers.length, 1);
  const observer = page.observers[0]; assert.ok(observer.targets.has(page.marquee));
  observer.emit(page.marquee, false); assert.equal(page.marquee.classList.contains('is-offscreen'), true);
  page.marquee.fire('mouseenter'); page.marquee.fire('mouseleave');
  assert.equal(page.marquee.classList.contains('is-offscreen'), true);
  observer.emit(page.marquee, true); assert.equal(page.marquee.classList.contains('is-offscreen'), false);
  page.marquee.fire('mouseenter'); assert.equal(page.marquee.classList.contains('is-offscreen'), false);
  page.document.hidden = true; page.document.fire('visibilitychange'); assert.equal(page.marquee.classList.contains('is-offscreen'), true);
  page.document.hidden = false; page.document.fire('visibilitychange'); assert.equal(page.marquee.classList.contains('is-offscreen'), false);
});

test('sections already visible or focused stay visible, and an offscreen section reveals only once', () => {
  const page = browser({ focusedSection: true }); page.flush();
  const observer = page.observers[0]; assert.equal(page.observers.length, 1);
  assert.equal(page.visible.classList.contains('site-enter-pending'), false);
  assert.equal(page.focused.classList.contains('site-enter-pending'), false);
  assert.equal(page.nested.classList.contains('site-enter-pending'), false);
  assert.equal(page.below.classList.contains('site-enter-pending'), true);
  assert.ok(observer.targets.has(page.below)); assert.ok(!observer.targets.has(page.nested));
  observer.emit(page.below, true);
  assert.equal(page.below.classList.contains('site-enter-pending'), false);
  assert.equal(page.below.classList.contains('site-enter-done'), true);
  assert.ok(observer.unobserved.includes(page.below)); assert.ok(!observer.targets.has(page.below));
  observer.emit(page.below, false);
  observer.emit(page.below, true);
  assert.equal(page.below.classList.contains('site-enter-pending'), false);
  assert.equal(observer.unobserved.filter(target => target === page.below).length, 1);
});

test('missing IntersectionObserver and initial reduced motion never hide content', () => {
  for (const options of [{ io: false }, { reduced: true }]) {
    const page = browser(options); page.flush();
    assert.ok(page.sections.every(section => !section.classList.contains('site-enter-pending')));
    assert.equal(page.created.length, 0);
    if (options.reduced) assert.equal(page.document.documentElement.classList.contains('site-chrome-smooth'), false);
  }
  assert.match(effectsStyles, /@media\(prefers-reduced-motion:reduce\)/);
  assert.match(effectsStyles, /white-space:normal/);
});

test('live reduced motion and keyboard focus reveal pending content without reading form values', () => {
  const page = browser(); page.flush();
  assert.equal(page.focused.classList.contains('site-enter-pending'), true);
  page.document.activeElement = page.input; page.document.fire('focusin', { target: page.input }); page.flush();
  assert.equal(page.focused.classList.contains('site-enter-pending'), false);
  page.window.fire('pointerover', { pointerType: 'mouse' });
  assert.equal(page.body.classList.contains('site-native-cursor'), true);
  page.motion.matches = true; page.motion.fire('change'); page.flush();
  assert.ok(page.sections.every(section => !section.classList.contains('site-enter-pending')));
  assert.equal(page.document.documentElement.classList.contains('site-chrome-smooth'), false);
  assert.equal(page.body.classList.contains('site-native-cursor'), false);
});

test('FAB guard coalesces event work, stays idle, and restores visibility and tab order after overlap', () => {
  const page = browser(); page.flush();
  assert.equal(page.frames.size, 0); const idleRequests = page.frameRequests();
  page.flush(); page.flush(); assert.equal(page.frameRequests(), idleRequests);
  page.button.rect = { left: 910, top: 710, right: 980, bottom: 760, width: 70, height: 50 };
  for (let index = 0; index < 20; index++) page.window.fire('scroll');
  assert.equal(page.frames.size, 1); page.flush();
  assert.equal(page.fab.classList.contains('is-occluded'), true);
  assert.equal(page.fab.getAttribute('aria-hidden'), 'true'); assert.equal(page.fab.tabIndex, -1);
  page.button.rect = { left: 100, top: 100, right: 200, bottom: 144, width: 100, height: 44 };
  page.window.fire('scroll'); page.flush();
  assert.equal(page.fab.classList.contains('is-occluded'), false);
  assert.equal(page.fab.getAttribute('aria-hidden'), null); assert.equal(page.fab.tabIndex, 0);
  page.button.rect = { ...page.fab.rect }; page.document.activeElement = page.fab;
  page.document.fire('focusin', { target: page.fab }); page.flush();
  assert.equal(page.fab.classList.contains('is-occluded'), false); assert.equal(page.fab.tabIndex, 0);
  assert.equal(page.frames.size, 0);
});
