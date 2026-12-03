if (matchMedia('(prefers-reduced-motion: no-preference)').matches && CSS.supports('animation-timeline: view()')) document.documentElement.setAttribute('data-8b-live', '');

(() => {
  const root = document.getElementById('navigation');
  if (!root) return;
  const bar = root.querySelector('.nav__bar');
  const overlay = root.querySelector('.nav__overlay');
  const openBtn = root.querySelector('.nav__menu-btn');
  const closeBtn = root.querySelector('.nav__close');
  if (!bar || !overlay || !openBtn || !closeBtn) return;
  let lastY = window.scrollY, travel = 0, dir = 0;
  const onScroll = () => {
    const y = window.scrollY;
    const delta = y - lastY;
    lastY = y;
    if (delta === 0) return;
    const d = delta > 0 ? 1 : -1;
    if (d !== dir) { dir = d; travel = 0; }
    travel += Math.abs(delta);
    bar.classList.toggle('is-solid', y > 40);
    if (y < 120) { bar.classList.remove('is-hidden'); return; }
    if (dir > 0 && travel > 24) bar.classList.add('is-hidden');
    if (dir < 0 && travel > 24) bar.classList.remove('is-hidden');
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  bar.classList.toggle('is-solid', window.scrollY > 40);
  const setOpen = open => {
    overlay.classList.toggle('is-open', open);
    openBtn.setAttribute('aria-expanded', String(open));
    if (open) { closeBtn.focus(); } else { openBtn.focus(); }
  };
  openBtn.addEventListener('click', () => setOpen(true));
  closeBtn.addEventListener('click', () => setOpen(false));
  overlay.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });
  overlay.querySelectorAll('a').forEach(a => a.addEventListener('click', () => { overlay.classList.remove('is-open'); openBtn.setAttribute('aria-expanded', 'false'); }));
})();

(() => {
const live = document.documentElement.hasAttribute('data-8b-live');
const measures = new Set();
let queued = false;
const run = fn => { try { fn(); } catch (error) { console.error('[motion-kit] measure failed', error); } };
const remeasure = () => {
  if (queued) return;
  queued = true;
  requestAnimationFrame(() => { queued = false; measures.forEach(run); realign(); });
};
const realign = () => document.getAnimations().forEach(animation => {
  if (animation.timeline && animation.timeline !== document.timeline && animation.playState === 'running') { animation.pause(); animation.play(); }
});
window.motionKit = {
  live,
  box(element) {
    if (!(element instanceof HTMLElement)) { const r = element.getBoundingClientRect(); return { x: r.left + scrollX, y: r.top + scrollY, w: r.width, h: r.height }; }
    let x = 0, y = 0, node = element;
    while (node) { x += node.offsetLeft; y += node.offsetTop; node = node.offsetParent; }
    return { x, y, w: element.offsetWidth, h: element.offsetHeight };
  },
  set(element, vars) { for (const [name, value] of Object.entries(vars)) element.style.setProperty(name, String(value)); },
  measure(fn) { if (!live) return; measures.add(fn); run(fn); },
  scene(id, fn) {
    if (!live) return;
    try { fn(); } catch (error) {
      console.error(`[motion-kit] scene ${id} failed`, error);
    }
  }
};
if (!live) { window.motionReady = Promise.resolve(); return; }
const number = () => document.querySelectorAll('[data-8b-items]').forEach(group => {
  let items;
  try { items = [...group.querySelectorAll(group.getAttribute('data-8b-items'))]; } catch { return; }
  items.forEach((item, index) => { item.style.setProperty('--i', index); item.style.setProperty('--n', items.length); });
});
number();
measures.add(number);
requestAnimationFrame(realign);
new ResizeObserver(remeasure).observe(document.body);
document.fonts?.ready.then(remeasure);
addEventListener('load', remeasure);
window.motionReady = (document.fonts?.ready ?? Promise.resolve()).then(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
})();

(() => {
const kit = window.motionKit;
if (!kit || !kit.live) return;
const at = element => {
  const own = /^(\d{1,3}(?:\.\d+)?)%$/.exec((element.getAttribute('data-8b-enter') || '').trim());
  return own && +own[1] <= 100 ? own[1] / 100 : 0.88;
};
let pending = [...document.querySelectorAll('[data-8b-motion]')].map(element => ({ element, y: 0, at: at(element) }));
let queued = false;
const check = () => {
  queued = false;
  pending = pending.filter(item => {
    if (item.y > scrollY + innerHeight * item.at) return true;
    item.element.classList.add('is-in');
    return false;
  });
};
const queue = () => { if (!queued) { queued = true; requestAnimationFrame(check); } };
kit.measure(() => { pending.forEach(item => { item.y = kit.box(item.element).y; }); queue(); });
addEventListener('scroll', queue, { passive: true });
})();
