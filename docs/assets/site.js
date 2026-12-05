// Larapilot docs — small, dependency-free behaviour. Everything works without it.
(() => {
  const root = document.documentElement;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  root.classList.add('js');

  // ---- theme
  const store = { get: k => { try { return localStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch {} } };
  document.querySelectorAll('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = next;
    store.set('lp-theme', next);
  }));

  // ---- header border once the page scrolls
  const header = document.querySelector('.site-header');
  const onScroll = () => header && header.classList.toggle('scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // ---- copy buttons
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    const src = b.dataset.copy ? document.getElementById(b.dataset.copy) : b.closest('.code, .install')?.querySelector('code');
    const text = (src?.innerText || '').replace(/\n$/, '');
    const done = () => { b.classList.add('done'); b.setAttribute('aria-label', 'Copied'); setTimeout(() => { b.classList.remove('done'); b.setAttribute('aria-label', 'Copy'); }, 1600); };
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, () => {}); else done();
  });

  // ---- reveal, the marker, and diagrams that draw themselves
  const prepareSketch = svg => {
    svg.querySelectorAll('path.s, path.mk').forEach((p, i) => {
      let len = 0;
      try { len = p.getTotalLength(); } catch { return; }
      if (!len) return;
      p.style.strokeDasharray = `${len} ${len}`;
      p.style.strokeDashoffset = `${len}`;
      p.style.transition = `stroke-dashoffset ${Math.min(1.1, .35 + len / 900)}s cubic-bezier(.6,.05,.3,1) ${Math.min(1.6, i * 0.012)}s`;
    });
    svg.querySelectorAll('path.h').forEach(p => { p.style.opacity = '0'; p.style.transition = 'opacity .8s ease 1s'; });
    svg.querySelectorAll('text').forEach((t, i) => { t.style.opacity = '0'; t.style.transition = `opacity .5s ease ${0.3 + Math.min(1.2, i * 0.04)}s`; });
  };
  const drawSketch = svg => {
    svg.querySelectorAll('path.s, path.mk').forEach(p => { p.style.strokeDashoffset = '0'; });
    svg.querySelectorAll('path.h, text').forEach(p => { p.style.opacity = ''; });
  };
  const targets = document.querySelectorAll('.reveal, .mark.draw, .diagram .sketch');
  if (!reduced && 'IntersectionObserver' in window) {
    document.querySelectorAll('.diagram .sketch').forEach(prepareSketch);
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (!en.isIntersecting) return;
      en.target.classList.add('in');
      if (en.target.matches('.sketch')) drawSketch(en.target);
      io.unobserve(en.target);
    }), { rootMargin: '0px 0px -12% 0px' });
    targets.forEach(t => io.observe(t));
  } else {
    targets.forEach(t => t.classList.add('in'));
  }

  // ---- the demo video: paused for reduced motion, a pause button for everyone
  document.querySelectorAll('[data-video]').forEach(wrap => {
    const v = wrap.querySelector('video'), btn = wrap.querySelector('.video-toggle');
    if (!v || !btn) return;
    const sync = () => { btn.classList.toggle('paused', v.paused); btn.setAttribute('aria-label', v.paused ? 'Play the demo' : 'Pause the demo'); btn.querySelector('.label').textContent = v.paused ? 'Play' : 'Pause'; };
    let userPaused = reduced;
    if (reduced) { v.removeAttribute('autoplay'); v.pause(); }
    btn.addEventListener('click', () => { userPaused = !v.paused; v.paused ? v.play() : v.pause(); });
    v.addEventListener('play', sync); v.addEventListener('pause', sync); sync();
    // Plays while it is on screen (unless someone paused it), rests when it is not.
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => {
        if (en.isIntersecting && !userPaused) v.play().catch(() => {});
        else if (!en.isIntersecting && !v.paused) v.pause();
      }, { threshold: 0.25 }).observe(v);
    }
  });
  document.querySelectorAll('[data-play-demo]').forEach(a => a.addEventListener('click', e => {
    const v = document.querySelector('[data-video] video');
    if (!v) return;
    e.preventDefault();
    v.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'center' });
    v.currentTime = 0; v.play().catch(() => {});
  }));

  // ---- tour tabs
  document.querySelectorAll('[data-tabs]').forEach(tabs => {
    const buttons = [...tabs.querySelectorAll('[role="tab"]')];
    const select = b => {
      buttons.forEach(x => { const on = x === b; x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !on; });
    };
    buttons.forEach((b, i) => {
      b.addEventListener('click', () => select(b));
      b.addEventListener('keydown', e => {
        const d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        const n = buttons[(i + d + buttons.length) % buttons.length]; select(n); n.focus();
      });
    });
  });

  // ---- lightbox
  const box = document.createElement('div');
  box.className = 'lightbox'; box.hidden = true; box.innerHTML = '<img alt="">';
  document.body.appendChild(box);
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-zoom]');
    if (!a) return;
    e.preventDefault();
    const img = box.querySelector('img');
    img.src = a.href; img.alt = a.querySelector('img')?.alt || '';
    box.hidden = false;
  });
  box.addEventListener('click', () => { box.hidden = true; });
  addEventListener('keydown', e => { if (e.key === 'Escape') box.hidden = true; });

  // ---- docs: mobile menu, the active heading
  const nav = document.querySelector('.docs-nav');
  document.querySelectorAll('[data-menu]').forEach(b => b.addEventListener('click', () => {
    if (!nav) { location.href = '/docs/'; return; }
    const open = nav.classList.toggle('open');
    b.setAttribute('aria-expanded', open);
  }));
  const tocLinks = [...document.querySelectorAll('.toc a[href^="#"]')];
  if (tocLinks.length && 'IntersectionObserver' in window) {
    const heads = tocLinks.map(a => document.getElementById(decodeURIComponent(a.hash.slice(1)))).filter(Boolean);
    const spy = new IntersectionObserver(() => {
      let current = heads[0];
      for (const h of heads) if (h.getBoundingClientRect().top < 140) current = h;
      tocLinks.forEach(a => a.classList.toggle('active', a.hash === '#' + current.id));
    }, { rootMargin: '0px 0px -70% 0px', threshold: [0, 1] });
    heads.forEach(h => spy.observe(h));
    addEventListener('scroll', () => {
      let current = heads[0];
      for (const h of heads) if (h.getBoundingClientRect().top < 140) current = h;
      tocLinks.forEach(a => a.classList.toggle('active', a.hash === '#' + current.id));
    }, { passive: true });
  }

  // ---- search: ⌘K or / anywhere, over every section of the docs
  const dialog = document.querySelector('.search-dialog');
  if (dialog) {
    const input = dialog.querySelector('input'), list = dialog.querySelector('.search-results');
    let index = null, items = [], active = 0;
    const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const hl = (s, words) => { let out = esc(s); words.forEach(w => { if (w.length > 1) out = out.replace(new RegExp(`(${w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi'), '<mark>$1</mark>'); }); return out; };
    const open = () => {
      dialog.hidden = false; input.value = ''; input.focus(); render();
      if (!index) fetch('/search.json').then(r => r.json()).then(d => { index = d.map(x => ({ ...x, n: norm(`${x.t} ${x.h} ${x.x}`), nh: norm(`${x.t} ${x.h}`) })); render(); });
    };
    const close = () => { dialog.hidden = true; };
    const render = () => {
      const q = norm(input.value.trim()), words = q.split(/\s+/).filter(Boolean);
      if (!index) { list.innerHTML = '<div class="search-empty">Loading…</div>'; return; }
      if (!words.length) { items = index.filter(x => x.top).slice(0, 8); }
      else {
        items = index.filter(x => words.every(w => x.n.includes(w)))
          .map(x => ({ x, s: words.reduce((a, w) => a + (x.nh.includes(w) ? 10 : 1), 0) - (x.h ? 0 : -2) }))
          .sort((a, b) => b.s - a.s).slice(0, 12).map(r => r.x);
      }
      active = 0;
      list.innerHTML = items.length ? items.map((x, i) => `<a href="${x.u}" role="option" aria-selected="${i === 0}"><b>${hl(x.h || x.t, words)}</b><small>${esc(x.t)}</small><span>${hl(x.x.slice(0, 220), words)}</span></a>`).join('')
        : `<div class="search-empty">Nothing in the docs matches “${esc(input.value)}”.</div>`;
    };
    const move = d => {
      const links = [...list.querySelectorAll('a')];
      if (!links.length) return;
      active = (active + d + links.length) % links.length;
      links.forEach((a, i) => a.setAttribute('aria-selected', i === active));
      links[active].scrollIntoView({ block: 'nearest' });
    };
    input.addEventListener('input', render);
    input.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
      if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
      if (e.key === 'Enter') { const a = list.querySelectorAll('a')[active]; if (a) { location.href = a.href; close(); } }
    });
    dialog.addEventListener('click', e => { if (e.target === dialog) close(); });
    document.querySelectorAll('[data-search]').forEach(b => b.addEventListener('click', open));
    addEventListener('keydown', e => {
      const typing = /input|textarea|select/i.test(document.activeElement?.tagName || '') || document.activeElement?.isContentEditable;
      if ((e.key === 'k' && (e.metaKey || e.ctrlKey)) || (e.key === '/' && !typing)) { e.preventDefault(); dialog.hidden ? open() : close(); }
      if (e.key === 'Escape' && !dialog.hidden) close();
    });
    const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
    document.querySelectorAll('[data-kbd]').forEach(k => { k.textContent = isMac ? '⌘K' : 'Ctrl K'; });
  }

  // ---- the anchors of the old one-page site lead to their new page
  if (location.pathname === '/' && location.hash.length > 1) {
    const map = window.LP_LEGACY || {};
    const to = map[location.hash.slice(1)];
    if (to) location.replace(to);
  }
})();

// ---------------------------------------------------------------- the family (footer)
// The projects scroll by themselves, slowly, in a loop; hovering, focusing, touching or the pause button
// stops them, and so does a preference for reduced motion. Arrows, drag and the keyboard move by a card.
(function () {
  var band = document.querySelector('[data-family]');
  if (!band) return;

  var viewport = band.querySelector('.family-viewport');
  var track = band.querySelector('[data-family-track]');
  var play = band.querySelector('[data-family-play]');
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // A copy of the cards after the originals makes the loop seamless; screen readers see the originals only.
  var originals = Array.prototype.slice.call(track.children);
  originals.forEach(function (card) {
    var copy = card.cloneNode(true);
    copy.setAttribute('aria-hidden', 'true');
    copy.querySelectorAll('a').forEach(function (a) { a.setAttribute('tabindex', '-1'); });
    track.appendChild(copy);
  });

  var paused = reduced, hovering = false, dragging = false, last = 0, speed = 0.035, carry = 0;
  var half = function () { return track.scrollWidth / 2; };
  var step = function () { var card = originals[0]; return card ? card.getBoundingClientRect().width + 16 : 260; };

  // Start with the current site in view.
  var here = track.querySelector('.is-here');
  if (here) viewport.scrollLeft = Math.max(0, here.offsetLeft - 24);

  function wrap() {
    var h = half();
    if (viewport.scrollLeft >= h) viewport.scrollLeft -= h;
    else if (viewport.scrollLeft <= 0) viewport.scrollLeft += h;
  }

  function tick(now) {
    if (!last) last = now;
    var dt = Math.min(64, now - last);
    last = now;
    if (!paused && !hovering && !dragging && document.visibilityState === 'visible') {
      carry += dt * speed;
      var whole = Math.floor(carry);
      if (whole >= 1) { viewport.scrollLeft += whole; carry -= whole; wrap(); }
    }
    requestAnimationFrame(tick);
  }
  requestAnimationFrame(tick);

  function setPaused(value) {
    paused = value;
    play.setAttribute('aria-pressed', value ? 'true' : 'false');
    play.setAttribute('aria-label', value ? 'Play the carousel' : 'Pause the carousel');
  }
  setPaused(paused);

  play.addEventListener('click', function () { setPaused(!paused); });
  band.querySelector('[data-family-prev]').addEventListener('click', function () { wrap(); viewport.scrollBy({ left: -step(), behavior: reduced ? 'auto' : 'smooth' }); });
  band.querySelector('[data-family-next]').addEventListener('click', function () { wrap(); viewport.scrollBy({ left: step(), behavior: reduced ? 'auto' : 'smooth' }); });

  viewport.addEventListener('mouseenter', function () { hovering = true; });
  viewport.addEventListener('mouseleave', function () { hovering = false; last = 0; });
  viewport.addEventListener('focusin', function () { hovering = true; });
  viewport.addEventListener('focusout', function () { hovering = false; last = 0; });
  viewport.addEventListener('keydown', function (event) {
    if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
      event.preventDefault();
      wrap();
      viewport.scrollBy({ left: event.key === 'ArrowRight' ? step() : -step(), behavior: reduced ? 'auto' : 'smooth' });
    }
  });
  viewport.addEventListener('scroll', function () { if (!dragging) wrap(); }, { passive: true });

  // Drag with the mouse; touch scrolls natively (and pauses while the finger is down).
  var startX = 0, startLeft = 0, moved = false;
  viewport.addEventListener('pointerdown', function (event) {
    if (event.pointerType !== 'mouse' || event.button !== 0) { hovering = true; return; }
    dragging = true; moved = false; startX = event.clientX; startLeft = viewport.scrollLeft;
  });
  window.addEventListener('pointermove', function (event) {
    if (!dragging) return;
    var dx = event.clientX - startX;
    if (Math.abs(dx) > 4) { moved = true; viewport.classList.add('is-dragging'); }
    viewport.scrollLeft = startLeft - dx;
  });
  window.addEventListener('pointerup', function (event) {
    if (event.pointerType !== 'mouse') { hovering = false; last = 0; }
    if (!dragging) return;
    dragging = false;
    setTimeout(function () { viewport.classList.remove('is-dragging'); }, 0);
    wrap();
  });
  viewport.addEventListener('click', function (event) { if (moved) { event.preventDefault(); moved = false; } }, true);
})();
