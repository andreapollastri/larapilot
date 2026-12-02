// The videos of the docs site, recorded frame by frame from Chrome's screencast at twice the pixels,
// then encoded with ffmpeg.
//
//   node video.mjs <out-dir> [--scene=tour|agent] [--demo=<target-dir>] [--local=http://127.0.0.1:8841] [--chrome=/path/to/chrome]
//                  [--mermaid=/path/to/mermaid.min.js] [--handwriting=/path/to/caveat-600.woff2]
//                  [--fonts=/dir/with/Geist.woff2] [--playwright=/path/to/node_modules/playwright] [--scale=2] [--keep]
//
//   tour   a minute through the Fernway dashboard                  → demo.mp4, demo-poster.jpg
//   agent  the Agent page at work: one turn that plans a story     → agent.mp4, agent-poster.jpg
//
// H.264, 1920×1200. Needs Playwright and ffmpeg. The captions and the cursor are drawn into the page
// while it records: nothing is edited afterwards. `--scale` is how many pixels the page is drawn with:
// 2 (2560×1600 frames, the default) on a machine with a GPU; 1.5 is the size of the video itself, and
// what a machine that draws in software — a CI runner — keeps up with.
//
// The agent of the second scene is the stand-in of the kit (bin/fernway-agent, see its head): what it
// runs are Larapilot's own commands, so the turn really plans US-015 on Fernway. It needs `--demo`, the
// folder bin/build.sh built: bin/agent-reset.sh puts Fernway back before and after (`--keep`: not after).
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, readFileSync, existsSync, rmSync } from 'node:fs';
import { resolve, join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const args = process.argv.slice(2);
const opts = Object.fromEntries(args.filter(a => a.startsWith('--')).map(a => { const i = a.indexOf('='); return i < 0 ? [a.slice(2), 'true'] : [a.slice(2, i), a.slice(i + 1)]; }));
const [outDir] = args.filter(a => !a.startsWith('--'));
const scene = opts.scene ?? 'tour';
if (!outDir || !['tour', 'agent'].includes(scene) || (scene === 'agent' && !opts.demo)) { console.error('usage: node video.mjs <out-dir> [--scene=tour|agent] [--demo=<target-dir>]'); process.exit(2); }
const name = scene === 'tour' ? 'demo' : 'agent';
const kit = dirname(fileURLToPath(import.meta.url));
const reset = () => execFileSync(join(kit, 'bin', 'agent-reset.sh'), [resolve(opts.demo)], { stdio: 'inherit' });
const require = createRequire(import.meta.url);
const { chromium } = require(opts.playwright ?? 'playwright');
const local = new URL(opts.local ?? 'http://127.0.0.1:8841');
const base = 'http://fernway.test';
const W = 1280, H = 800, SCALE = Number(opts.scale ?? 2);
if (!(SCALE >= 1 && SCALE <= 3)) { console.error('--scale is between 1 and 3'); process.exit(2); }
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
  // The scale is forced on the browser too: where the screencast follows the surface and not the page
  // (Chrome on Linux), an emulated scale alone records 1280×800 and the video is that, stretched.
  args: [`--host-resolver-rules=MAP fernway.test ${local.hostname}:${local.port}`, '--hide-scrollbars', '--force-color-profile=srgb', `--force-device-scale-factor=${SCALE}`],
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
      #demo-end small { display: block; margin-top: 26px; font-size: 14px; color: #8a8a8a; }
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

// Record: every frame Chrome paints, with its time — written as it comes, so a long scene is not held in memory.
const cdp = await context.newCDPSession(page);
const shots = [];
cdp.on('Page.screencastFrame', async ({ data, metadata, sessionId }) => {
  const file = join(frames, `f${String(shots.length).padStart(5, '0')}.jpg`);
  shots.push({ t: metadata.timestamp, file });
  writeFileSync(file, Buffer.from(data, 'base64'));
  await cdp.send('Page.screencastFrameAck', { sessionId }).catch(() => {});
});

if (scene === 'agent') {
  reset();
  writeFileSync(join(resolve(opts.demo), 'work', 'agents', 'pace'), '1\n');
}

await go('/larapilot');
await page.mouse.move(980, 300);
await cdp.send('Page.startScreencast', { format: 'jpeg', quality: 92, maxWidth: W * SCALE, maxHeight: H * SCALE, everyNthFrame: 1 });
const started = Date.now() / 1000;
// The frame the poster is taken from, in seconds from the start.
let poster = 1.2;
await sleep(600);

// A scene that stops half way leaves its last frame and what the page read, not half a video.
let failure = null;
try {
if (scene === 'tour') {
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
} else {
// The Agent page at work: the agent of this machine plans US-015 from the dashboard.
const card = '[data-ask]:not([hidden])';
const story = '.board .spec-card:has-text("US-015")';
const storyCard = `[...document.querySelectorAll('.board .spec-card')].find(e => /US-015/.test(e.textContent))`;

// 1 — a story that waits
await caption('1', 'US-015 is still to do — its plan is one skill away');
await scrollTo(storyCard, 330, 1100);
await moveTo(story, 36); await sleep(1700);

// 2 — the agent, in the dashboard
await caption('2', 'Workspace → Agent: the coding agent of this machine');
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), click('.sidebar a:has-text("Agent")')]);
await page.waitForSelector('[data-pick="agent"] option', { state: 'attached' });
await sleep(500);
await moveTo('.ag-starters .ag-starter >> nth=3', 30); await sleep(1500);

// 3 — a slash starts a skill
await caption('3', 'A slash starts a skill: here, the plan of a story');
await click('[data-input]');
await page.keyboard.type('/larapilot-pl', { delay: 95 });
await sleep(1200);
await page.keyboard.press('Enter'); await sleep(350);
await page.keyboard.type('US-015', { delay: 110 });
await sleep(500);
await page.keyboard.press('Enter');

// 4 — it asks before it acts
await page.waitForSelector(`${card}.is-permission .ag-code`, { timeout: 45000 });
await caption('4', 'It asks before it acts: allow once, always, or deny');
await sleep(1500);
await click(`${card} button:has-text("Always allow")`);

// 5 — the open question of the story
await page.waitForSelector(`${card}.is-question .ag-opt`, { timeout: 45000 });
await caption('5', 'The story has an open question: the agent asks it here');
await sleep(1600);
await click(`${card} .ag-opt >> nth=0`); await sleep(800);
poster = Date.now() / 1000 - started;
await click(`${card} button:has-text("Send answer")`);

// 6 — a file, before it is written
await page.waitForSelector(`${card}.is-permission .ag-diff`, { timeout: 45000 });
await caption('6', 'A file it writes is shown before it is written');
await sleep(1800);
await click(`${card} button.btn.small:not(.outline):has-text("Allow")`);

// 7 — the work, as it happens
await caption('7', 'Commands, to-dos, and replies as they happen');
await page.waitForSelector('.ag-result', { timeout: 90000 });
if (await page.locator('.ag-result.is-ok').count() === 0) throw new Error('The turn did not end well: ' + (await page.locator('[data-items]').innerText()).slice(-1500));
await sleep(700);
await caption('8', 'Done — with the time, the cost, and the tokens of the turn');
await moveTo('.ag-result', 30); await sleep(2600);

// 8 — the Board follows
await caption('9', 'And the Board follows: US-015 is planned');
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), click('.sidebar a:has-text("Board")')]);
await sleep(500);
await scrollTo(storyCard, 330, 1300);
await moveTo(story, 36); await sleep(2800);
}
} catch (error) {
  failure = error;
  await page.screenshot({ path: resolve(outDir, `_failed-${scene}.png`) }).catch(() => {});
  writeFileSync(resolve(outDir, `_failed-${scene}.txt`), `${error.stack ?? error}\n\n--- the page read\n${(await page.evaluate(() => document.body.innerText).catch(() => '')).slice(0, 6000)}\n`);
}

// The end card.
const robot = `<svg width="76" height="76" viewBox="0 0 32 32"><rect width="32" height="32" rx="7" fill="#171717"/><circle cx="16" cy="4.9" r="1.6" fill="#fafafa"/><path d="M16 6.5v3" stroke="#fafafa" stroke-width="1.6" stroke-linecap="round"/><rect x="4.6" y="14.2" width="2.8" height="5.2" rx="1.2" fill="#fafafa"/><rect x="24.6" y="14.2" width="2.8" height="5.2" rx="1.2" fill="#fafafa"/><rect x="7.4" y="9.4" width="17.2" height="15.8" rx="3.6" fill="#fafafa"/><circle cx="12.7" cy="15.6" r="2" fill="#171717"/><circle cx="19.3" cy="15.6" r="2" fill="#171717"/><rect x="12.3" y="20.3" width="7.4" height="1.7" rx=".85" fill="#171717"/></svg>`;
const ending = scene === 'tour'
  ? `<h1>AI writes the code.<br><span class="mark">Larapilot keeps it on spec.</span></h1><p>Spec-driven AI development for Laravel — open source, MIT.</p>
    <code>composer require andreapollastri/larapilot --dev</code>`
  : `<h1>Start the work from the page.<br><span class="mark">The agent asks you first.</span></h1><p>Claude Code, Cursor, or Codex — the one on your machine, on your own plan.</p>
    <code>/larapilot/agent</code><small>Recorded on Fernway, the demo app of the docs. The agent is a scripted stand-in; the commands it runs are real.</small>`;
await page.evaluate((html) => {
  const end = document.createElement('div');
  end.id = 'demo-end';
  end.innerHTML = `<div>${html}</div>`;
  document.documentElement.appendChild(end);
  document.getElementById('demo-caption').classList.remove('on');
  document.getElementById('demo-cursor').style.opacity = '0';
  requestAnimationFrame(() => requestAnimationFrame(() => end.classList.add('on')));
}, robot + ending);
await sleep(3600);
await cdp.send('Page.stopScreencast');
const ended = Date.now() / 1000;
await browser.close();
if (scene === 'agent' && !opts.keep) reset();
if (failure) { console.error(String(failure)); process.exit(1); }

// Frames → a concat list with the time each one stayed on screen → H.264.
const list = [];
shots.sort((a, b) => a.t - b.t);
shots.forEach((s, i) => {
  const next = i + 1 < shots.length ? shots[i + 1].t : s.t + Math.max(0.5, ended - started - (s.t - shots[0].t));
  list.push(`file '${s.file}'`, `duration ${Math.max(0.001, next - s.t).toFixed(4)}`);
});
list.push(`file '${shots[shots.length - 1].file}'`);
writeFileSync(join(frames, 'list.txt'), list.join('\n') + '\n');
const mp4 = resolve(outDir, `${name}.mp4`);
execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(frames, 'list.txt'), '-vf', 'fps=30,scale=1920:1200:flags=lanczos,format=yuv420p',
  '-c:v', 'libx264', '-preset', 'veryfast', '-crf', String(opts.crf ?? 24), '-movflags', '+faststart', '-an', mp4], { stdio: 'inherit' });
execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-ss', poster.toFixed(2), '-i', mp4, '-frames:v', '1', '-q:v', '3', resolve(outDir, `${name}-poster.jpg`)], { stdio: 'inherit' });
const size = shots.length ? JSON.parse(execFileSync('ffprobe', ['-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'json', shots[0].file]).toString()).streams[0] : null;
console.log(`${shots.length} frames${size ? ` of ${size.width}×${size.height}` : ''}, ${(ended - started).toFixed(1)} s → ${mp4}`);
