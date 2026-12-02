// The Agent page of the Fernway dashboard, one turn of it: the pictures of the docs.
//
//   node agent.mjs <out-dir> --demo=<target-dir> [--local=http://127.0.0.1:8841] [--chrome=/path/to/chrome]
//                  [--playwright=/path/to/node_modules/playwright] [--pace=1] [--keep]
//                  [--mermaid=/path/to/mermaid.min.js] [--handwriting=/path/to/caveat-600.woff2]
//
// The page is driven as a person would — a slash, a skill, an Allow, an answer — and a picture is taken
// at each stop, in the format of shots.mjs (1440×900 at 1.5, WebP; needs Playwright and ffmpeg). The agent is the stand-in of the kit
// (bin/fernway-agent, see its head): its commands are Larapilot's own, run on Fernway, so the turn really
// plans US-015. `bin/agent-reset.sh` puts Fernway back before and after; `--keep` leaves the turn there.
// On a failure the page is saved as _failed.webp, with what it read in _failed.txt.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, readFileSync, rmSync } from 'node:fs';
import { resolve, join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const args = process.argv.slice(2);
const opts = Object.fromEntries(args.filter(a => a.startsWith('--')).map(a => { const i = a.indexOf('='); return i < 0 ? [a.slice(2), 'true'] : [a.slice(2, i), a.slice(i + 1)]; }));
const [outDir] = args.filter(a => !a.startsWith('--'));
if (!outDir || !opts.demo) { console.error('usage: node agent.mjs <out-dir> --demo=<target-dir>'); process.exit(2); }
const kit = dirname(fileURLToPath(import.meta.url));
const require = createRequire(import.meta.url);
const { chromium } = require(opts.playwright ?? 'playwright');
const local = new URL(opts.local ?? 'http://127.0.0.1:8841');
const base = 'http://fernway.test';
const demo = resolve(opts.demo);
mkdirSync(outDir, { recursive: true });

const reset = () => execFileSync(join(kit, 'bin', 'agent-reset.sh'), [demo], { stdio: 'inherit' });
const pace = (value) => writeFileSync(join(demo, 'work', 'agents', 'pace'), `${value}\n`);
const sleep = ms => new Promise(r => setTimeout(r, ms));

reset();
// How fast the stand-in types: 1 is the pace of the video, so the turn takes on the pictures what it takes there.
pace(opts.pace ?? '1');

const browser = await chromium.launch({
  executablePath: opts.chrome,
  args: [`--host-resolver-rules=MAP fernway.test ${local.hostname}:${local.port}`, '--hide-scrollbars', '--force-color-profile=srgb', '--font-render-hinting=none'],
});

// A window of the dashboard: a laptop by default, in light.
async function open({ width = 1440, height = 900, scale = 1.5, dark = false, mobile = false } = {}) {
  const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: scale, isMobile: mobile, hasTouch: mobile, colorScheme: dark ? 'dark' : 'light', reducedMotion: 'reduce' });
  if (opts.mermaid) {
    const mermaid = readFileSync(opts.mermaid);
    await context.route('https://cdn.jsdelivr.net/npm/mermaid**', route => route.fulfill({ status: 200, contentType: 'application/javascript', body: mermaid }));
  }
  if (opts.handwriting) {
    const handwriting = readFileSync(opts.handwriting);
    await context.route('https://cdn.jsdelivr.net/fontsource/**', route => route.fulfill({ status: 200, contentType: 'font/woff2', headers: { 'Access-Control-Allow-Origin': '*' }, body: handwriting }));
  }
  const page = await context.newPage();
  const problems = [];
  page.on('pageerror', e => problems.push(String(e)));
  page.on('console', m => { if (m.type() === 'error') problems.push(m.text()); });
  // Playwright's own screenshot is the one that comes out at the scale of the device (2160×1350): a PNG,
  // which ffmpeg writes as the WebP the other pictures are.
  const shoot = async (name, wait = 450) => {
    await sleep(wait);
    const png = resolve(outDir, `${name}.png`);
    await page.screenshot({ path: png, type: 'png', scale: 'device', animations: 'allow' });
    execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', png, '-c:v', 'libwebp', '-quality', '86', resolve(outDir, `${name}.webp`)], { stdio: 'inherit' });
    rmSync(png);
    report.push({ name, at: page.url(), errors: problems.splice(0) });
    console.error('shot', name);
  };
  return { context, page, shoot };
}

const report = [];
const card = '[data-ask]:not([hidden])';
const { context, page, shoot } = await open();
let failed = null;

try {
  // The empty chat: what a project starts from.
  // The page asks the command lines who is there as soon as it is drawn: the picture waits for the answer.
  const asked = page.waitForResponse(r => r.url().includes('/agent/status'), { timeout: 30000 }).catch(() => {});
  await page.goto(`${base}/larapilot/agent`, { waitUntil: 'load' });
  await page.waitForSelector('[data-pick="agent"] option', { state: 'attached' });
  await asked;
  await shoot('agent', 700);

  // A slash lists the skills; Enter takes the first, and the story is typed after it.
  const input = page.locator('[data-input]');
  await input.click();
  await page.keyboard.type('/larapilot-p', { delay: 25 });
  await page.waitForSelector('[data-slash]:not([hidden]) .ag-slash-item');
  await shoot('agent-skills');
  await page.keyboard.type('lan', { delay: 25 });
  await page.keyboard.press('Enter');
  await page.keyboard.type('US-015', { delay: 25 });
  await page.keyboard.press('Enter');

  // Ask first: the first command waits for Allow, Always allow, or Deny.
  await page.waitForSelector(`${card}.is-permission .ag-code`, { timeout: 45000 });
  await shoot('agent-permission');
  await page.locator(`${card} button`, { hasText: 'Always allow' }).click();
  await page.waitForSelector('[data-rules]:not([hidden])', { timeout: 15000 });

  // The open question of the story, as a card: an option, then the answer.
  await page.waitForSelector(`${card}.is-question .ag-opt`, { timeout: 45000 });
  await page.locator(`${card} .ag-opt`).first().click();
  await shoot('agent-question');
  await page.locator(`${card} button`, { hasText: 'Send answer' }).click();

  // The payload of the plan is a file: its diff, before it is written.
  await page.waitForSelector(`${card}.is-permission .ag-diff`, { timeout: 45000 });
  await shoot('agent-write');
  await page.locator(`${card}`).getByRole('button', { name: 'Allow', exact: true }).click();

  // The end of the turn: the plan saved, and what the turn took.
  await page.waitForSelector('.ag-result', { timeout: 90000 });
  if (await page.locator('.ag-result.is-ok').count() === 0) throw new Error('The turn did not end well: ' + (await page.locator('[data-items]').innerText()).slice(-1500));
  await page.evaluate(() => { const t = document.querySelector('[data-thread]'); t.scrollTop = t.scrollHeight; });
  await shoot('agent-done', 900);

  // The same chat from its first line: the skill, the to-do, the commands, what was asked.
  await page.evaluate(() => { document.querySelector('[data-thread]').scrollTop = 0; });
  await shoot('agent-chat');

  // A command opened on what it printed.
  const saved = page.locator('.ag-tool', { hasText: 'spec-plan' }).last();
  await saved.locator('summary').click();
  await saved.evaluate(el => { const t = document.querySelector('[data-thread]'); t.scrollTop += el.getBoundingClientRect().top - t.getBoundingClientRect().top - 24; });
  await shoot('agent-command');
  await saved.locator('summary').click();

  // Agents & accounts: what this machine has of each command line.
  await page.locator('[data-accounts]').click();
  await Promise.all([page.waitForResponse(r => r.url().includes('/agent/status'), { timeout: 30000 }), page.locator('[data-recheck]').click()]);
  await page.waitForFunction(() => ![...document.querySelectorAll('.ag-pill')].some(p => /Checking/.test(p.textContent)));
  await shoot('agent-accounts', 600);
  await page.locator('[data-dialog-close]').click();

  // The chat again, in dark and on a phone.
  const chats = await page.evaluate(() => fetch(document.querySelector('[data-agent]').dataset.base + '/conversations', { headers: { Accept: 'application/json' } }).then(r => r.json()));
  const id = chats.conversations?.[0]?.id;
  if (!id) throw new Error('No conversation was kept.');
  for (const [name, look] of [['agent-dark', { dark: true }], ['agent-mobile', { width: 390, height: 844, scale: 2, mobile: true }]]) {
    const other = await open(look);
    await other.page.goto(`${base}/larapilot/agent?c=${id}`, { waitUntil: 'load' });
    await other.page.waitForSelector('.ag-result');
    await other.page.evaluate(() => { const t = document.querySelector('[data-thread]'); t.scrollTop = t.scrollHeight; });
    await other.shoot(name, 900);
    await other.context.close();
  }

  // What the turn left behind: the story planned, on the Board and on its own page.
  await page.goto(`${base}/larapilot`, { waitUntil: 'load' });
  // The story in its new column, with the head of the column still in the picture.
  await page.locator('.board .spec-card', { hasText: 'US-015' }).evaluate(el => window.scrollTo(0, el.getBoundingClientRect().bottom + scrollY - 800));
  await shoot('agent-board', 800);
  await page.goto(`${base}/larapilot/specs/US-015`, { waitUntil: 'load' });
  await shoot('agent-story', 1200);
} catch (error) {
  failed = error;
  await shoot('_failed', 0).catch(() => {});
  const text = await page.evaluate(() => document.body.innerText).catch(() => '');
  writeFileSync(resolve(outDir, '_failed.txt'), `${error.stack ?? error}\n\n--- the page read\n${text.slice(0, 6000)}\n`);
}

await context.close();
await browser.close();
pace('1');
if (!opts.keep) reset();
console.log(JSON.stringify(report, null, 1));
if (failed) { console.error(String(failed)); process.exit(1); }
