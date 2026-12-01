// The demo video of the docs site: a minute through the Fernway dashboard, recorded frame by frame
// from Chrome's screencast at twice the pixels, then encoded with ffmpeg.
//
//   node video.mjs <out-dir> [--local=http://127.0.0.1:8841] [--chrome=/path/to/chrome] [--mermaid=/path/to/mermaid.min.js] [--handwriting=/path/to/caveat-600.woff2]
//                  [--fonts=/dir/with/Geist.woff2] [--playwright=/path/to/node_modules/playwright]
//
// Writes <out-dir>/demo.mp4 (H.264, 1920×1200) and <out-dir>/demo-poster.jpg. Needs Playwright and ffmpeg.
// The captions and the cursor are drawn into the page while it records: nothing is edited afterwards.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, readFileSync, existsSync, rmSync } from 'node:fs';
import { resolve, join } from 'node:path';

const args = process.argv.slice(2);
const opts = Object.fromEntries(args.filter(a => a.startsWith('--')).map(a => { const i = a.indexOf('='); return i < 0 ? [a.slice(2), 'true'] : [a.slice(2, i), a.slice(i + 1)]; }));
const [outDir] = args.filter(a => !a.startsWith('--'));
if (!outDir) { console.error('usage: node video.mjs <out-dir>'); process.exit(2); }
const require = createRequire(import.meta.url);
const { chromium } = require(opts.playwright ?? 'playwright');
const local = new URL(opts.local ?? 'http://127.0.0.1:8841');
const base = 'http://fernway.test';
const W = 1280, H = 800, SCALE = 2;
const frames = resolve(outDir, 'frames');
rmSync(frames, { recursive: true, force: true });
mkdirSync(frames, { recursive: true });

const font = (name) => {
  const file = opts.fonts ? join(opts.fonts, `${name}.woff2`) : null;
  return file && existsSync(file) ? `url(data:font/woff2;base64,${readFileSync(file).toString('base64')}) format('woff2')` : null;
};
const geist = font('Geist');

const browser = await chromium.launch({
  executablePath: opts.chrome,
  args: [`--host-resolver-rules=MAP fernway.test ${local.hostname}:${local.port}`, '--hide-scrollbars', '--force-color-profile=srgb'],
});
const context = await browser.newContext({ viewport: { width: W, height: H }, deviceScaleFactor: SCALE, colorScheme: 'light', reducedMotion: 'no-preference' });
if (opts.mermaid) {
  const mermaid = readFileSync(opts.mermaid);
  await context.route('https://cdn.jsdelivr.net/npm/mermaid**', route => route.fulfill({ status: 200, contentType: 'application/javascript', body: mermaid }));
}
if (opts.handwriting) {
  const handwriting = readFileSync(opts.handwriting);
  await context.route('https://cdn.jsdelivr.net/fontsource/**', route => route.fulfill({ status: 200, contentType: 'font/woff2', headers: { 'Access-Control-Allow-Origin': '*' }, body: handwriting }));
}

// The overlay: a cursor that follows the mouse, a ring on each click, and a caption at the foot.
await context.addInitScript(({ geist }) => {
  const install = () => {
    if (document.getElementById('demo-overlay')) return;
    const style = document.createElement('style');
    style.textContent = `
      ${geist ? `@font-face { font-family: 'DemoGeist'; src: ${geist}; font-weight: 100 900; }` : ''}
      #demo-cursor { position: fixed; z-index: 2147483647; left: 0; top: 0; width: 22px; height: 22px; pointer-events: none; transform: translate(-3px, -2px); transition: opacity .2s; filter: drop-shadow(0 2px 3px rgb(0 0 0 / .35)); }
      .demo-ring { position: fixed; z-index: 2147483646; width: 34px; height: 34px; margin: -17px 0 0 -17px; border-radius: 50%; border: 2px solid #f59e0b; pointer-events: none; animation: demo-ring .55s ease-out forwards; }
      @keyframes demo-ring { from { transform: scale(.3); opacity: 1; } to { transform: scale(1.4); opacity: 0; } }
      #demo-caption { position: fixed; z-index: 2147483645; left: 50%; bottom: 28px; transform: translate(-50%, 12px); opacity: 0; transition: opacity .35s, transform .35s; pointer-events: none;
        display: flex; align-items: center; gap: 12px; padding: 12px 20px 12px 14px; border-radius: 999px; background: rgb(10 10 10 / .92); color: #fafafa;
        font: 600 18px/1.2 ${geist ? "'DemoGeist'," : ''} Inter, system-ui, sans-serif; letter-spacing: -0.01em; box-shadow: 0 10px 30px rgb(0 0 0 / .25); white-space: nowrap; }
      #demo-caption.on { opacity: 1; transform: translate(-50%, 0); }
      #demo-caption b { display: grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; background: #fde047; color: #0a0a0a; font-size: 14px; }
      #demo-end { position: fixed; inset: 0; z-index: 2147483644; display: grid; place-items: center; background: #fafaf7; opacity: 0; transition: opacity .6s; pointer-events: none;
        font-family: ${geist ? "'DemoGeist'," : ''} Inter, system-ui, sans-serif; color: #0a0a0a; text-align: center; }
      #demo-end.on { opacity: 1; }
      #demo-end h1 { font-size: 60px; line-height: 1.08; letter-spacing: -0.045em; margin: 18px 0 16px; font-weight: 700; }
      #demo-end p { font-size: 22px; color: #525252; margin: 0 0 28px; }
      #demo-end code { display: inline-block; padding: 14px 22px; border-radius: 14px; background: #0a0a0a; color: #fafafa; font: 500 20px/1 ui-monospace, 'Geist Mono', monospace; }
      #demo-end .mark { background: linear-gradient(transparent 55%, #fde047 55%, #fde047 92%, transparent 92%); padding: 0 6px; }`;
    document.documentElement.appendChild(style);
    const overlay = document.createElement('div');
    overlay.id = 'demo-overlay';
    overlay.innerHTML = `<svg id="demo-cursor" viewBox="0 0 24 24"><path d="M4 2l15 9.5-6.6 1.4L16 20l-3 1.4-3.6-7.2L4 18.5z" fill="#0a0a0a" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>
      <div id="demo-caption"><b></b><span></span></div>`;
    document.documentElement.appendChild(overlay);
    const cursor = overlay.querySelector('#demo-cursor');
    const at = JSON.parse(sessionStorage.getItem('demo-cursor') || '[640,400]');
    cursor.style.left = at[0] + 'px'; cursor.style.top = at[1] + 'px';
    addEventListener('mousemove', e => { cursor.style.left = e.clientX + 'px'; cursor.style.top = e.clientY + 'px'; sessionStorage.setItem('demo-cursor', JSON.stringify([e.clientX, e.clientY])); }, true);
    addEventListener('mousedown', e => { const r = document.createElement('div'); r.className = 'demo-ring'; r.style.left = e.clientX + 'px'; r.style.top = e.clientY + 'px'; document.documentElement.appendChild(r); setTimeout(() => r.remove(), 600); }, true);
    const saved = sessionStorage.getItem('demo-caption');
    if (saved) { const [n, text] = JSON.parse(saved); overlay.querySelector('#demo-caption b').textContent = n; overlay.querySelector('#demo-caption span').textContent = text; overlay.querySelector('#demo-caption').classList.add('on'); }
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', install); else install();
}, { geist });

const page = await context.newPage();
const sleep = ms => new Promise(r => setTimeout(r, ms));
const caption = async (n, text) => {
  await page.evaluate(([n, text]) => {
    sessionStorage.setItem('demo-caption', JSON.stringify([n, text]));
    const c = document.getElementById('demo-caption');
    c.classList.remove('on');
    setTimeout(() => { c.querySelector('b').textContent = n; c.querySelector('span').textContent = text; c.classList.add('on'); }, 250);
  }, [n, text]);
  await sleep(450);
};
const box = async (selector) => { const b = await page.locator(selector).first().boundingBox(); return b ? [b.x + b.width / 2, b.y + b.height / 2] : null; };
const moveTo = async (selector, steps = 28) => { const p = await box(selector); if (p) await page.mouse.move(p[0], p[1], { steps }); return p; };
const click = async (selector) => { const p = await moveTo(selector); await sleep(180); if (p) await page.mouse.click(p[0], p[1]); };
const scrollTo = async (expression, offset = 80, wait = 1400) => {
  await page.evaluate(([expression, offset]) => { const el = eval(expression); if (el) window.scrollTo({ top: el.getBoundingClientRect().top + scrollY - offset, behavior: 'smooth' }); }, [expression, offset]);
  await sleep(wait);
};
const go = async (path) => { await page.goto(base + path, { waitUntil: 'networkidle' }); await sleep(300); };
const strong = (text) => `[...document.querySelectorAll('.markdown strong, h2, h3')].find(e => /${text}/.test(e.textContent))`;

// Record: every frame Chrome paints, with its time.
const cdp = await context.newCDPSession(page);
const shots = [];
cdp.on('Page.screencastFrame', async ({ data, metadata, sessionId }) => {
  shots.push({ t: metadata.timestamp, data });
  await cdp.send('Page.screencastFrameAck', { sessionId }).catch(() => {});
});

await go('/larapilot');
await page.mouse.move(980, 300);
await cdp.send('Page.startScreencast', { format: 'jpeg', quality: 92, maxWidth: W * SCALE, maxHeight: H * SCALE, everyNthFrame: 1 });
const started = Date.now() / 1000;
await sleep(600);

// 1 — the board
await caption('1', 'Your backlog, as files in your repo — drawn at /larapilot');
await moveTo('.board .spec-card >> nth=5', 40); await sleep(700);
await moveTo('.board .spec-card >> nth=8', 30); await sleep(1200);

// 2 — search everything
await caption('2', '⌘K searches everything Larapilot keeps');
await click('[data-cmdk-open]');
await sleep(300);
await page.keyboard.type('waitlist', { delay: 110 });
await sleep(1500);
await page.keyboard.press('ArrowDown'); await sleep(350);
await page.keyboard.press('ArrowUp'); await sleep(500);
await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.keyboard.press('Enter')]);
await sleep(600);

// 3 — a story you can see
await caption('3', 'Stories you can see: screens, flows, architecture');
await scrollTo(strong('Screens'), 70, 2200);
await scrollTo(strong('How it works'), 70, 2600);
await scrollTo(strong('Architecture'), 70, 2200);
await caption('4', 'Criteria as EARS requirements — proven by tests');
await scrollTo(strong('Acceptance Criteria'), 70, 2000);
await scrollTo("document.getElementById('verification')", 70, 2600);

// 4 — the plan, both ways
await caption('5', 'A plan with dates — the traditional way, or with AI');
await go('/larapilot/plan');
await moveTo('a.chip:has-text("With AI")', 30); await sleep(300);
await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), click('a.chip:has-text("With AI")')]);
await sleep(1800);
await scrollTo("document.querySelector('.gantt, [class*=gantt], table')", 120, 2200);

// 5 — economics
await caption('6', 'Price it: AI or traditional, and who keeps the saving');
await go('/larapilot/economics');
await moveTo('.card >> nth=1', 30); await sleep(1600);
await scrollTo(`[...document.querySelectorAll('h2,h3')].find(e => /traditional/i.test(e.textContent))`, 80, 2600);

// 6 — MCP
await caption('7', 'MCP both ways: Larapilot for your agents, their servers in one list');
await go('/larapilot/mcp-servers');
await sleep(1200);
await scrollTo(`[...document.querySelectorAll('h2,h3')].find(e => /Servers of the project/i.test(e.textContent))`, 90, 2200);

// 7 — dark
await caption('8', 'Light or dark, on every page');
await go('/larapilot');
await click('[data-theme-toggle]');
await sleep(2200);
await click('[data-theme-toggle]');
await sleep(600);

// The end card.
await page.evaluate(() => {
  const end = document.createElement('div');
  end.id = 'demo-end';
  end.innerHTML = `<div><svg width="76" height="76" viewBox="0 0 32 32"><rect width="32" height="32" rx="7" fill="#171717"/><circle cx="16" cy="4.9" r="1.6" fill="#fafafa"/><path d="M16 6.5v3" stroke="#fafafa" stroke-width="1.6" stroke-linecap="round"/><rect x="4.6" y="14.2" width="2.8" height="5.2" rx="1.2" fill="#fafafa"/><rect x="24.6" y="14.2" width="2.8" height="5.2" rx="1.2" fill="#fafafa"/><rect x="7.4" y="9.4" width="17.2" height="15.8" rx="3.6" fill="#fafafa"/><circle cx="12.7" cy="15.6" r="2" fill="#171717"/><circle cx="19.3" cy="15.6" r="2" fill="#171717"/><rect x="12.3" y="20.3" width="7.4" height="1.7" rx=".85" fill="#171717"/></svg>
    <h1>AI writes the code.<br><span class="mark">Larapilot keeps it on spec.</span></h1><p>Spec-driven AI development for Laravel — open source, MIT.</p>
    <code>composer require andreapollastri/larapilot --dev</code></div>`;
  document.documentElement.appendChild(end);
  document.getElementById('demo-caption').classList.remove('on');
  requestAnimationFrame(() => requestAnimationFrame(() => end.classList.add('on')));
});
await sleep(3600);
await cdp.send('Page.stopScreencast');
const ended = Date.now() / 1000;
await browser.close();

// Frames → a concat list with the time each one stayed on screen → H.264.
const list = [];
shots.sort((a, b) => a.t - b.t);
shots.forEach((s, i) => {
  const file = join(frames, `f${String(i).padStart(5, '0')}.jpg`);
  writeFileSync(file, Buffer.from(s.data, 'base64'));
  const next = i + 1 < shots.length ? shots[i + 1].t : s.t + Math.max(0.5, ended - started - (s.t - shots[0].t));
  list.push(`file '${file}'`, `duration ${Math.max(0.001, next - s.t).toFixed(4)}`);
});
list.push(`file '${join(frames, `f${String(shots.length - 1).padStart(5, '0')}.jpg`)}'`);
writeFileSync(join(frames, 'list.txt'), list.join('\n') + '\n');
const mp4 = resolve(outDir, 'demo.mp4');
execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(frames, 'list.txt'), '-vf', 'fps=30,scale=1920:1200:flags=lanczos,format=yuv420p',
  '-c:v', 'libx264', '-preset', 'veryfast', '-crf', String(opts.crf ?? 24), '-movflags', '+faststart', '-an', mp4], { stdio: 'inherit' });
execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', mp4, '-ss', '1.2', '-frames:v', '1', '-q:v', '3', resolve(outDir, 'demo-poster.jpg')], { stdio: 'inherit' });
console.log(`${shots.length} frames, ${(ended - started).toFixed(1)} s → ${mp4}`);
