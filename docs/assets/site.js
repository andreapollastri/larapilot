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
// One product at a time on the stage. It moves on when the bar under the selected tab is full (a CSS animation, so
// hovering, keyboard focus, the pause button and a band out of view simply hold it); with reduced motion it waits.
// The arrows, the tabs (and their arrow keys, Home and End) and a swipe on the stage choose.
(function () {
  var band = document.querySelector('[data-family]');
  if (!band) return;

  var tabs = Array.prototype.slice.call(band.querySelectorAll('[role="tab"]'));
  var panels = tabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
  var stage = band.querySelector('[data-family-stage]');
  var tablist = band.querySelector('[role="tablist"]');
  var play = band.querySelector('[data-family-play]');
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var index = Math.max(0, tabs.findIndex(function (tab) { return tab.getAttribute('aria-selected') === 'true'; }));

  function select(next, options) {
    options = options || {};
    next = (next + tabs.length) % tabs.length;
    if (next === index && !options.force) return;
    var forward = options.dir ? options.dir > 0 : next > index;
    band.style.setProperty('--family-dir', forward ? '1' : '-1');

    var leaving = panels[index];
    if (next !== index && leaving) {
      leaving.classList.add('is-leaving');
      setTimeout(function () { leaving.classList.remove('is-leaving'); }, 650);
    }
    index = next;

    tabs.forEach(function (tab, n) {
      var on = n === index;
      tab.setAttribute('aria-selected', on ? 'true' : 'false');
      tab.tabIndex = on ? 0 : -1;
      panels[n].classList.toggle('is-active', on);
      if (on) panels[n].removeAttribute('aria-hidden'); else panels[n].setAttribute('aria-hidden', 'true');
      var link = panels[n].querySelector('a');
      if (link) link.tabIndex = on ? 0 : -1;
    });

    band.style.setProperty('--fam-stage', tabs[index].getAttribute('data-color'));

    // Start the bar of the new tab from empty.
    var bar = tabs[index].querySelector('.family-progress');
    bar.style.animation = 'none';
    void bar.offsetWidth;
    bar.style.animation = '';

    if (options.focus) tabs[index].focus();
    if (tablist.scrollWidth > tablist.clientWidth) {
      var tab = tabs[index];
      tablist.scrollTo({ left: tab.offsetLeft - (tablist.clientWidth - tab.offsetWidth) / 2, behavior: reduced ? 'auto' : 'smooth' });
    }
  }

  function setPlaying(on) {
    band.classList.toggle('is-playing', on);
    play.setAttribute('aria-pressed', on ? 'false' : 'true');
    play.setAttribute('aria-label', on ? 'Pause' : 'Play');
    stage.setAttribute('aria-live', on ? 'off' : 'polite');
  }

  tabs.forEach(function (tab, n) {
    tab.addEventListener('click', function () { select(n); });
    tab.querySelector('.family-progress').addEventListener('animationend', function () {
      if (n === index && band.classList.contains('is-playing')) select(index + 1, { dir: 1 });
    });
  });

  tablist.addEventListener('keydown', function (event) {
    var moves = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 };
    if (!(event.key in moves)) return;
    event.preventDefault();
    select(moves[event.key], { focus: true, dir: event.key === 'ArrowLeft' || event.key === 'Home' ? -1 : 1 });
  });

  band.querySelector('[data-family-prev]').addEventListener('click', function () { select(index - 1, { dir: -1 }); });
  band.querySelector('[data-family-next]').addEventListener('click', function () { select(index + 1, { dir: 1 }); });
  play.addEventListener('click', function () { setPlaying(!band.classList.contains('is-playing')); });

  // A swipe on the stage goes to the next or the previous product, and is not a click on its link.
  var startX = null, swiped = false;
  stage.addEventListener('pointerdown', function (event) { startX = event.clientX; swiped = false; });
  stage.addEventListener('pointerup', function (event) {
    if (startX === null) return;
    var dx = event.clientX - startX;
    startX = null;
    if (Math.abs(dx) > 48) { swiped = true; select(index + (dx < 0 ? 1 : -1), { dir: dx < 0 ? 1 : -1 }); }
  });
  stage.addEventListener('click', function (event) { if (swiped) { event.preventDefault(); swiped = false; } }, true);

  // The bar only fills while the band is on screen.
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      band.classList.toggle('is-offscreen', !entries[0].isIntersecting);
    }, { threshold: 0.25 }).observe(band);
  }

  setPlaying(!reduced);
  select(index, { force: true });
})();

// ---- videos (helpers.php video_*): play with sound on request, one at a time; cards play in a dialog; the playlist swaps its stage
(() => {
  const stopOthers = (keep) => document.querySelectorAll('video').forEach(v => { if (v !== keep && !v.paused) v.pause(); });
  const start = (el, v) => { el.classList.add('playing'); v.controls = true; v.muted = false; const p = v.play(); if (p && p.catch) p.catch(() => {}); };
  document.querySelectorAll('[data-xv]').forEach(el => {
    const v = el.querySelector('video'), b = el.querySelector('.xv-play');
    if (!v || !b) return;
    b.addEventListener('click', () => start(el, v));
    v.addEventListener('play', () => { el.classList.add('playing'); v.controls = true; stopOthers(v); });
  });

  document.querySelectorAll('[data-xv-playlist]').forEach(pl => {
    const stage = pl.querySelector('.xv-stage'), v = stage.querySelector('video'), src = v.querySelector('source');
    pl.querySelectorAll('[data-xv-pick]').forEach(btn => btn.addEventListener('click', () => {
      pl.querySelectorAll('[data-xv-pick]').forEach(o => o.removeAttribute('aria-current'));
      btn.setAttribute('aria-current', 'true');
      v.pause(); v.poster = btn.dataset.poster; src.src = btn.dataset.src; v.load();
      v.setAttribute('aria-label', btn.dataset.title + ': ' + btn.dataset.summary);
      stage.querySelector('[data-xv-title]').textContent = btn.dataset.title;
      stage.querySelector('[data-xv-summary]').textContent = btn.dataset.summary;
      const m = stage.querySelector('.xv-meta'); if (m) m.textContent = btn.dataset.meta;
      start(stage, v);
      if (stage.getBoundingClientRect().top < 0) stage.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));
  });

  let dlg = null;
  const open = (btn) => {
    if (!dlg) {
      dlg = document.createElement('dialog');
      dlg.className = 'xv-modal';
      dlg.innerHTML = '<video playsinline controls></video><div class="xv-modal-bar"><b></b><span></span><button type="button">Close</button></div>';
      document.body.appendChild(dlg);
      dlg.querySelector('button').addEventListener('click', () => dlg.close());
      dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
      dlg.addEventListener('close', () => { const dv = dlg.querySelector('video'); dv.pause(); dv.removeAttribute('src'); dv.load(); });
    }
    const dv = dlg.querySelector('video');
    dv.poster = btn.dataset.poster; dv.src = btn.dataset.src;
    dv.setAttribute('aria-label', btn.dataset.title);
    dlg.querySelector('b').textContent = btn.dataset.title;
    dlg.querySelector('span').textContent = btn.dataset.meta;
    stopOthers(dv);
    dlg.showModal();
    const p = dv.play(); if (p && p.catch) p.catch(() => {});
  };
  document.querySelectorAll('[data-xv-open]').forEach(btn => btn.addEventListener('click', () => open(btn)));
})();
