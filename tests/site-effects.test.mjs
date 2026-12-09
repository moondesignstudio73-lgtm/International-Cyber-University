import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import { effectsScript, effectsStyles } from '../worker/site-chrome.mjs';

function eventTarget(target = {}) {
  const listeners = new Map();
  return Object.assign(target, {
    addEventListener(type, listener) { const list = listeners.get(type) || []; list.push(listener); listeners.set(type, list); },
    fire(type, event = {}) { for (const listener of listeners.get(type) || []) listener(event); },
    listenerCount() { return [...listeners.values()].reduce((sum, list) => sum + list.length, 0); },
  });
}
function element() {
  const classes = new Set(), attributes = new Map(), transformWrites = [];
  const node = eventTarget({ dataset: {}, children: [], hidden: false, disabled: false, tabIndex: 0, transformWrites,
    rect: { left: 100, top: 100, right: 200, bottom: 144, width: 100, height: 44 },
    computed: { visibility: 'visible', display: 'block', opacity: '1' },
    style: new Proxy({}, { set(target, name, value) { if (name === 'transform') transformWrites.push(value); target[name] = value; return true; } }),
    classList: {
      add(...names) { names.forEach(name => classes.add(name)); },
      remove(...names) { names.forEach(name => classes.delete(name)); },
      contains(name) { return classes.has(name); },
      toggle(name, force) { const on = force === undefined ? !classes.has(name) : force; if (on) classes.add(name); else classes.delete(name); return on; },
    },
    setAttribute(name, value) { attributes.set(name, String(value)); },
    getAttribute(name) { return attributes.get(name) ?? null; },
    removeAttribute(name) { attributes.delete(name); },
    append(...nodes) { this.children.push(...nodes); },
    contains(other) { return other === this || this.children.some(child => child.contains(other)); },
    getBoundingClientRect() { return this.rect; },
  });
  Object.defineProperty(node, 'className', { get: () => [...classes].join(' '), set(value) { classes.clear(); value.split(/\s+/).filter(Boolean).forEach(name => classes.add(name)); } });
  Object.defineProperty(node, 'value', { get() { throw new Error('Presentation must not read form values'); } });
  return node;
}

function browser({ reduced = false, fine = true, optIn = true, markup = true, enhanced = false } = {}) {
  const body = element(), chrome = element(), marquee = element(), toggle = element(), label = element(), fab = element(), button = element();
  const created = [], frames = new Map();
  let frameId = 0, mediaReads = 0;
  body.dataset.siteChrome = optIn ? 'yes' : 'no';
  if (enhanced) chrome.dataset.enhanced = 'yes';
  if (markup) body.children.push(chrome);
  body.querySelector = selector => { assert.equal(selector, '.site-chrome[data-site-chrome-ui]'); return markup ? chrome : null; };
  body.querySelectorAll = selector => { assert.match(selector, /^main /); return [button]; };
  const nodes = new Map([['.community-marquee', marquee], ['[data-marquee-toggle]', toggle], ['[data-marquee-toggle-label]', label], ['[data-kakao-fab]', fab]]);
  chrome.querySelector = selector => { assert.ok(nodes.has(selector), 'Unexpected presentation query'); return nodes.get(selector); };
  fab.rect = { left: 900, top: 700, right: 956, bottom: 756, width: 56, height: 56 };
  const motion = eventTarget({ matches: reduced }), precision = eventTarget({ matches: fine }), small = eventTarget({ matches: !fine });
  const queries = new Map([['(prefers-reduced-motion: reduce)', motion], ['(hover: hover) and (pointer: fine)', precision], ['(max-width: 760px), (pointer: coarse)', small]]);
  const window = eventTarget({ innerHeight: 800, scrollX: 0, scrollY: 0, visualViewport: eventTarget(),
    matchMedia(query) { mediaReads++; assert.ok(queries.has(query), 'Unexpected media query'); return queries.get(query); },
    getComputedStyle(node) { return node.computed; },
  });
  const document = eventTarget({ body, documentElement: element(), readyState: 'complete', hidden: false, activeElement: null,
    createElement(tag) { assert.equal(tag, 'span'); const node = element(); created.push(node); return node; },
  });
  const forbidden = () => { throw new Error('Presentation must not access network, cookies or application storage'); };
  Object.defineProperty(document, 'cookie', { get: forbidden, set: forbidden });
  for (const name of ['localStorage', 'sessionStorage']) Object.defineProperty(window, name, { get: forbidden });
  window.fetch = forbidden;
  const sandbox = { window, document, fetch: forbidden, XMLHttpRequest: forbidden, navigator: { sendBeacon: forbidden },
    requestAnimationFrame(callback) { const id = ++frameId; frames.set(id, callback); return id; },
    cancelAnimationFrame(id) { frames.delete(id); },
  };
  for (const name of ['localStorage', 'sessionStorage']) Object.defineProperty(sandbox, name, { get: forbidden });
  const flush = () => {
    for (let count = 0; frames.size; count++) {
      assert.ok(count < 20, 'Unexpected continuous animation loop');
      const pending = [...frames.values()]; frames.clear(); pending.forEach(callback => callback());
    }
  };
  vm.runInNewContext(effectsScript, sandbox, { timeout: 1000 });
  return { body, chrome, marquee, toggle, label, fab, button, created, window, document, motion, precision, flush, frames, mediaReads: () => mediaReads };
}

test('public opt-in and markup guards leave other pages untouched', () => {
  for (const options of [{ optIn: false }, { markup: false }, { enhanced: true }]) {
    const page = browser(options);
    assert.equal(page.body.classList.contains('site-enhanced'), false);
    assert.equal(page.created.length, 0);
    assert.equal(page.mediaReads(), 0);
    assert.equal(page.window.listenerCount() + page.document.listenerCount(), 0);
    assert.equal(page.frames.size, 0);
  }
});

test('initial reduced motion pauses marquee, disables toggle and never creates custom pointers', () => {
  const page = browser({ reduced: true });
  page.window.fire('pointermove', { pointerType: 'mouse', clientX: 30, clientY: 40 }); page.flush();
  page.toggle.fire('click');
  assert.equal(page.created.length, 0);
  assert.equal(page.marquee.classList.contains('is-paused'), true);
  assert.equal(page.toggle.disabled, true);
  assert.equal(page.toggle.hidden, false);
  assert.equal(page.toggle.getAttribute('aria-pressed'), 'true');
  assert.equal(page.document.documentElement.classList.contains('site-chrome-smooth'), false);
});

test('coarse or non-hover devices and touch input do not create custom pointers', () => {
  for (const fine of [false, true]) {
    const page = browser({ fine });
    page.window.fire('pointermove', { pointerType: 'touch', clientX: 30, clientY: 40 });
    if (!fine) page.window.fire('pointermove', { pointerType: 'mouse', clientX: 30, clientY: 40 });
    page.flush(); assert.equal(page.created.length, 0);
  }
});

test('mouse pointers use viewport coordinates and scrolling never repositions them', () => {
  const page = browser(); page.flush();
  page.window.scrollX = 1000; page.window.scrollY = 2000;
  page.window.fire('pointermove', { pointerType: 'mouse', clientX: 37, clientY: 83, pageX: 1037, pageY: 2083 }); page.flush();
  assert.equal(page.created.length, 2);
  const expected = 'translate3d(37px,83px,0) translate(-50%,-50%)';
  for (const pointer of page.created) {
    assert.equal(pointer.style.transform, expected);
    assert.equal(pointer.classList.contains('is-visible'), true);
    assert.equal(pointer.getAttribute('aria-hidden'), 'true');
  }
  const counts = page.created.map(pointer => pointer.transformWrites.length);
  page.window.scrollX = 5000; page.window.scrollY = 9000;
  page.window.fire('scroll'); page.window.visualViewport.fire('scroll'); page.flush();
  assert.deepEqual(page.created.map(pointer => pointer.style.transform), [expected, expected]);
  assert.deepEqual(page.created.map(pointer => pointer.transformWrites.length), counts);
  const pointerRule = effectsStyles.match(/body\[data-site-chrome="yes"\] \.site-pointer-ring,body\[data-site-chrome="yes"\] \.site-pointer-dot\{([^}]+)\}/)?.[1];
  assert.ok(pointerRule, 'Pointer styling must be present');
  assert.match(pointerRule, /position:fixed;/); assert.match(pointerRule, /pointer-events:none;/);
});

test('keyboard use cancels a pending pointer frame and hides existing pointers', () => {
  const page = browser(); page.flush();
  page.window.fire('pointermove', { pointerType: 'mouse', clientX: 20, clientY: 30 }); page.flush();
  page.window.fire('pointermove', { pointerType: 'mouse', clientX: 50, clientY: 60 });
  page.document.fire('keydown', { key: 'Tab' }); page.flush();
  for (const pointer of page.created) {
    assert.equal(pointer.classList.contains('is-visible'), false);
    assert.equal(pointer.transformWrites.length, 1, 'Cancelled pointer draw must not reappear after keyboard input');
  }
});

test('FAB leaves the tab order while overlapping a main button and restores when clear', () => {
  const page = browser();
  page.button.rect = { left: 910, top: 710, right: 980, bottom: 760, width: 70, height: 50 };
  page.flush();
  assert.equal(page.fab.classList.contains('is-occluded'), true);
  assert.equal(page.fab.getAttribute('aria-hidden'), 'true');
  assert.equal(page.fab.tabIndex, -1);
  page.button.rect = { left: 100, top: 100, right: 200, bottom: 144, width: 100, height: 44 };
  page.window.fire('scroll'); page.flush();
  assert.equal(page.fab.classList.contains('is-occluded'), false);
  assert.equal(page.fab.getAttribute('aria-hidden'), null);
  assert.equal(page.fab.tabIndex, 0);
});

test('occlusion does not hide the focused FAB, and a live reduced-motion change hides pointers', () => {
  const page = browser(); page.flush();
  page.window.fire('pointermove', { pointerType: 'mouse', clientX: 20, clientY: 30 }); page.flush();
  page.motion.matches = true; page.motion.fire('change'); page.flush();
  assert.equal(page.toggle.disabled, true);
  assert.equal(page.marquee.classList.contains('is-paused'), true);
  assert.ok(page.created.every(pointer => !pointer.classList.contains('is-visible')));
  page.button.rect = { ...page.fab.rect }; page.document.activeElement = page.fab;
  page.document.fire('focusin'); page.flush();
  assert.equal(page.fab.classList.contains('is-occluded'), false);
  assert.equal(page.fab.tabIndex, 0);
});
