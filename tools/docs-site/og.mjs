// The social cards of the site: one 1200×630 PNG per page, into docs/og/<slug>.png — the title of the page
// on paper, the robot, and a screenshot of the dashboard peeking in. Reads og-cards.json (build.php writes it).
//
//   node og.mjs [--playwright=/path/to/node_modules/playwright] [--sharp=/path/to/node_modules/sharp] [--chrome=/path/to/chrome]
//
// Run it after media.mjs (the screenshots) and build.php; the cards change only when a title does.
// It also writes the diagrams as transparent WebP, light and dark, for the README (docs/img/diagrams/).
import { createRequire } from 'node:module';
import { readFileSync, mkdirSync, copyFileSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const docs = join(here, '..', '..', 'docs');
const opt = Object.fromEntries(process.argv.slice(2).filter(a => a.startsWith('--')).map(a => a.slice(2).split('=')));
const require = createRequire(import.meta.url);
const { chromium } = require(opt.playwright ?? 'playwright');
const sharp = require(opt.sharp ?? 'sharp');
const cards = JSON.parse(readFileSync(join(here, 'og-cards.json'), 'utf8'));
// Fonts and screenshots inline as data: a page set from a string may not read file:// addresses.
const data = (file, type) => `data:${type};base64,${readFileSync(file).toString('base64')}`;
const font = n => data(join(here, 'assets', 'fonts', `${n}.woff2`), 'font/woff2');
const shotFor = {
  home: 'board', 'getting-started': 'board', docs: 'board', 'how-it-works': 'plan', stories: 'spec-diagrams', skills: 'skills',
  releases: 'plan-ai', customize: 'skills', dashboard: 'board-dark', access: 'login', economics: 'economics', 'mcp-cli-api': 'mcp-servers',
  integrations: 'mcp-servers', security: 'security', configuration: 'settings', upgrading: 'updates', 'whats-new': 'search-dark', 'use-cases': 'roadmap-public',
  agent: 'agent-question',
};
const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const robot = `<svg viewBox="0 0 32 32" width="46" height="46"><rect width="32" height="32" rx="7.5" fill="#0a0a0a"/><g fill="#fafaf7"><circle cx="16" cy="4.9" r="1.6"/><rect x="15.2" y="6" width="1.6" height="3.8" rx=".8"/><rect x="4.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="24.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="7.4" y="9.4" width="17.2" height="15.8" rx="3.6"/></g><g fill="#0a0a0a"><circle cx="12.7" cy="15.6" r="2"/><circle cx="19.3" cy="15.6" r="2"/><rect x="12.3" y="20.3" width="7.4" height="1.7" rx=".85"/></g></svg>`;

function html(card) {
  // The marker goes on what {braces} name, else on the last two words (the last one alone for a short title).
  let title;
  if (card.title.includes('{')) {
    title = esc(card.title).replace(/\{(.+?)\}/, '<mark>$1</mark>');
  } else {
    const words = card.title.split(' ');
    const cut = words.length > 4 ? words.length - 2 : words.length - 1;
    title = `${esc(words.slice(0, cut).join(' '))} <mark>${esc(words.slice(cut).join(' '))}</mark>`;
  }
  card = { ...card, title: card.title.replace(/[{}]/g, '') };
  const size = card.title.length > 44 ? 66 : card.title.length > 28 ? 78 : 92;
  const shot = shotFor[card.slug] ?? 'board';
  const img = data(join(docs, 'img', 'dashboard', `${shot}-1080.webp`), 'image/webp');
  return `<!doctype html><meta charset="utf-8"><style>
    @font-face { font-family: Geist; src: url(${font('Geist')}); font-weight: 100 900; }
    @font-face { font-family: GeistMono; src: url(${font('GeistMono')}); font-weight: 100 900; }
    @font-face { font-family: Caveat; src: url(${font('Caveat')}); font-weight: 400 700; }
    * { box-sizing: border-box; margin: 0; }
    body { width: 1200px; height: 630px; overflow: hidden; background: #fafaf7; font-family: Geist; color: #0a0a0a; position: relative; }
    body::before { content: ""; position: absolute; inset: 0; background-image: radial-gradient(rgb(10 10 10 / .13) 1.2px, transparent 1.6px); background-size: 24px 24px; -webkit-mask-image: linear-gradient(100deg, #000 30%, transparent 75%); }
    .in { position: absolute; left: 72px; top: 64px; width: 690px; bottom: 60px; display: flex; flex-direction: column; }
    .brand { display: flex; align-items: center; gap: 14px; font-weight: 700; font-size: 30px; letter-spacing: -0.03em; }
    .kicker { margin-top: 44px; font: 500 21px/1 GeistMono; color: #6b6a63; display: flex; align-items: center; gap: 12px; }
    .kicker::before { content: ""; width: 28px; height: 3px; border-radius: 3px; background: #e2a400; }
    h1 { margin-top: 22px; font-size: ${size}px; line-height: 1; letter-spacing: -0.055em; font-weight: 760; }
    mark { color: inherit; background: linear-gradient(104deg, transparent 6px, #fde047 10px, #fde047 calc(100% - 10px), transparent calc(100% - 4px)) no-repeat 0 78% / 100% 52%; padding: 0 6px; margin: 0 -6px; -webkit-box-decoration-break: clone; }
    .foot { margin-top: auto; display: flex; justify-content: space-between; align-items: baseline; font-size: 22px; color: #6b6a63; }
    .foot b { color: #0a0a0a; font-weight: 600; }
    .hand { font-family: Caveat; font-weight: 600; font-size: 34px; color: #0a0a0a; transform: rotate(-4deg); }
    .shot { position: absolute; left: 790px; top: 120px; width: 760px; border-radius: 18px; overflow: hidden; transform: rotate(-5deg); box-shadow: 0 40px 80px -24px rgb(0 0 0 / .35), 0 0 0 1px rgb(0 0 0 / .08); background: #fff; }
    .shot .bar { height: 30px; background: #f2f1ec; border-bottom: 1px solid #e7e5de; display: flex; gap: 7px; align-items: center; padding: 0 12px; }
    .shot .bar i { width: 10px; height: 10px; border-radius: 50%; background: #d5d2c8; }
    .shot img { display: block; width: 100%; }
  </style>
  <div class="shot"><div class="bar"><i></i><i></i><i></i></div><img src="${img}"></div>
  <div class="in">
    <div class="brand">${robot}Larapilot</div>
    <div class="kicker">${esc(card.kicker)}</div>
    <h1>${title}</h1>
    <div class="foot"><span><b>larapilot.web.ap.it</b></span><span class="hand">open source · MIT</span></div>
  </div>`;
}

mkdirSync(join(docs, 'og'), { recursive: true });
const browser = await chromium.launch({ executablePath: opt.chrome, args: ['--allow-file-access-from-files'] });
const page = await browser.newPage({ viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
for (const card of cards.filter(c => c.path !== '/404.html')) {
  await page.setContent(html(card), { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(80);
  await page.screenshot({ path: join(docs, 'og', `${card.slug}.png`), type: 'png' });
  console.log(`og/${card.slug}.png`);
}
await browser.close();
// The address older pages and READMEs point at.
copyFileSync(join(docs, 'og', 'home.png'), join(docs, 'img', 'og-card.png'));

// The diagrams as PNG, light and dark, transparent — for the README, where an SVG cannot load its fonts.
const sketchCss = readFileSync(join(here, 'assets', 'site.css'), 'utf8').match(/\.sketch path[\s\S]*?\.sketch \.faint \{[^}]*\}/)[0];
const out = join(docs, 'img', 'diagrams');
mkdirSync(out, { recursive: true });
const shooter = await chromium.launch({ executablePath: opt.chrome });
for (const theme of ['light', 'dark']) {
  const p = await shooter.newPage({ viewport: { width: 1300, height: 900 }, deviceScaleFactor: 2 });
  for (const name of ['loop', 'story', 'status', 'mcp', 'files', 'ai-vs-traditional', 'verify']) {
    const svg = readFileSync(join(here, 'diagrams', `${name}.svg`), 'utf8');
    const vars = theme === 'dark'
      ? '--marker:#eab308;--marker-line:#facc15;--faint:#6b6a63;color:#f0f6fc'
      : '--marker:#fde047;--marker-line:#e2a400;--faint:#a8a29e;color:#1f2328';
    await p.setContent(`<!doctype html><meta charset="utf-8"><style>
      @font-face { font-family: Geist; src: url(${font('Geist')}); font-weight: 100 900; }
      @font-face { font-family: "Geist Mono"; src: url(${font('GeistMono')}); font-weight: 100 900; }
      @font-face { font-family: Caveat; src: url(${font('Caveat')}); font-weight: 400 700; }
      :root { --sans: Geist; --mono: "Geist Mono"; --hand: Caveat; ${vars} }
      html, body { margin: 0; background: transparent; }
      #d { width: 1200px; padding: 16px; } .sketch { width: 100%; height: auto; display: block; overflow: visible; }
      ${sketchCss}
      ${theme === 'dark' ? '.sketch .mk { opacity: .4; } .sketch .h.m { opacity: .55; }' : ''}
    </style><div id="d">${svg}</div>`, { waitUntil: 'load' });
    await p.evaluate(() => document.fonts.ready);
    const png = await p.locator('#d').screenshot({ omitBackground: true });
    await sharp(png).webp({ quality: 88, alphaQuality: 90, effort: 6 }).toFile(join(out, `${name}-${theme}.webp`));
  }
  await p.close();
}
await shooter.close();
console.log('img/diagrams/*-light.webp, *-dark.webp');
