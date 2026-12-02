// The hand-drawn diagrams of the docs site: rough.js strokes, a marker for emphasis, Caveat for the
// handwriting. Each one is written to diagrams/<name>.svg; build.php inlines them in the pages, where
// they take the colours of the theme (currentColor, --marker) and draw themselves when they scroll in.
//
//   node diagrams.mjs [--roughjs=/path/to/node_modules/roughjs]
//
// The seeds are fixed: the same source always gives the same strokes, so a rebuild is a clean diff.
import { createRequire } from 'node:module';
import { writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const opt = Object.fromEntries(process.argv.slice(2).filter(a => a.startsWith('--')).map(a => a.slice(2).split('=')));
const require = createRequire(import.meta.url);
const rough = require(opt.roughjs ?? 'roughjs');
const gen = rough.generator();
mkdirSync(join(here, 'diagrams'), { recursive: true });

// ------------------------------------------------------------------ primitives

let seed = 1;
const num = s => s.replace(/-?\d+\.\d+/g, n => (Math.round(parseFloat(n) * 10) / 10).toString());
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const base = { roughness: 1.15, bowing: 0.9, strokeWidth: 2.2, disableMultiStroke: false };

function draw(drawable, cls = 's') {
  return gen.toPaths(drawable).filter(p => p.stroke && p.stroke !== 'none').map(p => {
    const kind = p.stroke === 'FILL' ? cls.replace(/^s\b/, 'h') : cls;
    const width = Math.round(p.strokeWidth * 10) / 10;
    return `<path class="${kind}"${width !== 2.2 ? ` stroke-width="${width}"` : ''} d="${num(p.d)}"/>`;
  }).join('');
}
const o = (extra = {}) => ({ ...base, seed: seed++, stroke: 'INK', ...extra });
const rr = (x, y, w, h, r = 14) => `M${x + r},${y} H${x + w - r} Q${x + w},${y} ${x + w},${y + r} V${y + h - r} Q${x + w},${y + h} ${x + w - r},${y + h} H${x + r} Q${x},${y + h} ${x},${y + h - r} V${y + r} Q${x},${y} ${x + r},${y} Z`;

const box = (x, y, w, h, { r = 14, cls = 's', fill = null, rough: rg } = {}) =>
  (fill ? draw(gen.path(rr(x, y, w, h, r), o({ stroke: 'none', fill: 'FILL', fillStyle: 'hachure', hachureGap: 7, fillWeight: 2.6, hachureAngle: -38, roughness: 1.4 })), `s ${fill}`) : '')
  + draw(gen.path(rr(x, y, w, h, r), o(rg ? { roughness: rg } : {})), cls);
const line = (x1, y1, x2, y2, cls = 's', extra = {}) => draw(gen.line(x1, y1, x2, y2, o(extra)), cls);
const circle = (cx, cy, d, cls = 's', extra = {}) => draw(gen.circle(cx, cy, d, o(extra)), cls);
const ellipse = (cx, cy, w, h, cls = 's', extra = {}) => draw(gen.ellipse(cx, cy, w, h, o(extra)), cls);
const curve = (pts, cls = 's', extra = {}) => draw(gen.curve(pts, o(extra)), cls);
const pathd = (d, cls = 's', extra = {}) => draw(gen.path(d, o(extra)), cls);

// An arrow along points: a curve when there are more than two, a head at the end.
function arrow(pts, { cls = 's', head = 13, both = false } = {}) {
  const body = pts.length > 2 ? curve(pts, cls) : line(pts[0][0], pts[0][1], pts[1][0], pts[1][1], cls);
  const tip = (a, b) => {
    const ang = Math.atan2(b[1] - a[1], b[0] - a[0]);
    const l = [b[0] - head * Math.cos(ang - 0.45), b[1] - head * Math.sin(ang - 0.45)];
    const r = [b[0] - head * Math.cos(ang + 0.45), b[1] - head * Math.sin(ang + 0.45)];
    return line(l[0], l[1], b[0], b[1], cls, { roughness: 0.6 }) + line(r[0], r[1], b[0], b[1], cls, { roughness: 0.6 });
  };
  const n = pts.length;
  return body + tip(pts[n - 2], pts[n - 1]) + (both ? tip(pts[1], pts[0]) : '');
}

// A marker stroke behind words: wide, translucent, slightly tilted.
const marker = (x, y, w, h = 22, tilt = -1.2) =>
  `<path class="mk" d="M${x},${y + tilt} C${x + w * 0.3},${y - 1} ${x + w * 0.7},${y + 1.5} ${x + w},${y - tilt}" stroke-width="${h}"/>`;

const t = (x, y, s, { size = 30, cls = 'hand', anchor = 'start', rotate = 0, weight } = {}) =>
  `<text class="${cls}" x="${x}" y="${y}" font-size="${size}" text-anchor="${anchor}"${weight ? ` font-weight="${weight}"` : ''}${rotate ? ` transform="rotate(${rotate} ${x} ${y})"` : ''}>${esc(s)}</text>`;
const mono = (x, y, s, size = 17, anchor = 'start') => t(x, y, s, { size, cls: 'mono', anchor });
const sans = (x, y, s, size = 20, anchor = 'start', weight = 600) => t(x, y, s, { size, cls: 'sans', anchor, weight });

// ------------------------------------------------------------------ doodles (centred on cx, cy)

const doodle = {
  bulb: (cx, cy) => circle(cx, cy - 8, 40) + line(cx - 9, cy + 14, cx + 9, cy + 14) + line(cx - 7, cy + 21, cx + 7, cy + 21)
    + line(cx - 28, cy - 30, cx - 21, cy - 23, 's', { roughness: 0.5 }) + line(cx + 28, cy - 30, cx + 21, cy - 23, 's', { roughness: 0.5 })
    + line(cx, cy - 42, cx, cy - 34, 's', { roughness: 0.5 }) + curve([[cx - 6, cy + 2], [cx - 3, cy - 10], [cx + 3, cy - 10], [cx + 6, cy + 2]], 's m'),
  doc: (cx, cy) => pathd(`M${cx - 20},${cy - 26} H${cx + 9} L${cx + 20},${cy - 15} V${cy + 26} H${cx - 20} Z`) + line(cx + 9, cy - 26, cx + 9, cy - 15) + line(cx + 9, cy - 15, cx + 20, cy - 15)
    + line(cx - 12, cy - 6, cx + 12, cy - 6, 's m') + line(cx - 12, cy + 4, cx + 12, cy + 4) + line(cx - 12, cy + 14, cx + 4, cy + 14),
  cards: (cx, cy) => box(cx - 24, cy - 22, 36, 44, { r: 6 }) + box(cx - 10, cy - 14, 36, 44, { r: 6, fill: 'm' }) + line(cx - 3, cy, cx + 18, cy) + line(cx - 3, cy + 10, cx + 12, cy + 10),
  gantt: (cx, cy) => line(cx - 28, cy - 28, cx - 28, cy + 26) + line(cx - 28, cy + 26, cx + 30, cy + 26)
    + box(cx - 22, cy - 22, 26, 9, { r: 3, fill: 'm' }) + box(cx - 10, cy - 6, 32, 9, { r: 3 }) + box(cx + 4, cy + 10, 24, 9, { r: 3 }),
  code: (cx, cy) => line(cx - 12, cy - 16, cx - 28, cy) + line(cx - 28, cy, cx - 12, cy + 16) + line(cx + 12, cy - 16, cx + 28, cy) + line(cx + 28, cy, cx + 12, cy + 16) + line(cx + 6, cy - 22, cx - 6, cy + 22, 's m'),
  check: (cx, cy) => box(cx - 26, cy - 26, 52, 52, { r: 10 }) + line(cx - 13, cy + 1, cx - 3, cy + 12, 's m', { strokeWidth: 4 }) + line(cx - 3, cy + 12, cx + 15, cy - 12, 's m', { strokeWidth: 4 }),
  plane: (cx, cy) => pathd(`M${cx - 30},${cy + 2} L${cx + 30},${cy - 22} L${cx + 6},${cy + 26} L${cx - 2},${cy + 8} Z`) + line(cx - 2, cy + 8, cx + 30, cy - 22) + line(cx - 22, cy + 22, cx - 34, cy + 30, 's f') + line(cx - 14, cy + 28, cx - 22, cy + 36, 's f'),
  robot: (cx, cy, s = 1) => box(cx - 24 * s, cy - 18 * s, 48 * s, 42 * s, { r: 10 * s }) + circle(cx - 9 * s, cy + 1 * s, 10 * s) + circle(cx + 9 * s, cy + 1 * s, 10 * s)
    + line(cx - 7 * s, cy + 14 * s, cx + 7 * s, cy + 14 * s) + line(cx, cy - 18 * s, cx, cy - 28 * s) + circle(cx, cy - 31 * s, 7 * s, 's m', { fill: undefined })
    + line(cx - 30 * s, cy - 2 * s, cx - 30 * s, cy + 10 * s) + line(cx + 30 * s, cy - 2 * s, cx + 30 * s, cy + 10 * s),
  person: (cx, cy) => circle(cx, cy - 14, 22) + curve([[cx - 20, cy + 22], [cx - 14, cy + 4], [cx, cy + 1], [cx + 14, cy + 4], [cx + 20, cy + 22]]),
  db: (cx, cy) => ellipse(cx, cy - 18, 50, 16) + line(cx - 25, cy - 18, cx - 25, cy + 18) + line(cx + 25, cy - 18, cx + 25, cy + 18) + curve([[cx - 25, cy + 18], [cx, cy + 27], [cx + 25, cy + 18]]),
  folder: (cx, cy, w = 64, h = 48) => pathd(`M${cx - w / 2},${cy - h / 2 + 8} V${cy + h / 2} H${cx + w / 2} V${cy - h / 2 + 8} H${cx - 2} L${cx - 8},${cy - h / 2} H${cx - w / 2 + 4} Z`),
  laptop: (cx, cy) => box(cx - 34, cy - 26, 68, 44, { r: 5 }) + pathd(`M${cx - 44},${cy + 26} L${cx - 36},${cy + 18} H${cx + 36} L${cx + 44},${cy + 26} Z`),
  server: (cx, cy) => box(cx - 32, cy - 30, 64, 26, { r: 5 }) + box(cx - 32, cy + 2, 64, 26, { r: 5 }) + circle(cx + 20, cy - 17, 5, 's m') + circle(cx + 20, cy + 15, 5, 's m') + line(cx - 22, cy - 17, cx + 4, cy - 17) + line(cx - 22, cy + 15, cx + 4, cy + 15),
  lock: (cx, cy) => box(cx - 18, cy - 4, 36, 30, { r: 5, fill: 'm' }) + curve([[cx - 11, cy - 4], [cx - 11, cy - 22], [cx, cy - 27], [cx + 11, cy - 22], [cx + 11, cy - 4]]),
  eyeoff: (cx, cy) => curve([[cx - 28, cy], [cx - 12, cy - 14], [cx + 12, cy - 14], [cx + 28, cy]]) + curve([[cx - 28, cy], [cx - 12, cy + 14], [cx + 12, cy + 14], [cx + 28, cy]]) + circle(cx, cy, 14) + line(cx - 26, cy + 20, cx + 26, cy - 20, 's m', { strokeWidth: 3.5 }),
};

function svg(name, w, h, title, desc, body) {
  seed = 1;
  const content = body();
  const out = `<svg class="sketch" viewBox="0 0 ${w} ${h}" width="${w}" height="${h}" xmlns="http://www.w3.org/2000/svg" role="img" aria-labelledby="dg-${name}-t dg-${name}-d"><title id="dg-${name}-t">${esc(title)}</title><desc id="dg-${name}-d">${esc(desc)}</desc>${content}</svg>\n`;
  writeFileSync(join(here, 'diagrams', `${name}.svg`), out.replace(/INK/g, 'currentColor'));
  console.log(`diagrams/${name}.svg  ${(out.length / 1024).toFixed(1)} KB`);
}

// ------------------------------------------------------------------ the loop

const steps = [
  ['bulb', 'An idea', 'your words', null],
  ['doc', 'The PRD', '/larapilot-inception', 'inception'],
  ['cards', 'Stories', '/larapilot-spec', 'spec'],
  ['gantt', 'A plan', '/larapilot-plan', 'plan'],
  ['code', 'The code', '/larapilot-implement', 'implement'],
  ['check', 'Proven', 'larapilot:verify', 'verify'],
  ['plane', 'Shipped', '/larapilot-ship', 'ship'],
];

svg('loop', 1240, 470, 'How Larapilot works: the loop',
  'An idea becomes a PRD with /larapilot-inception, stories with /larapilot-spec, a plan with /larapilot-plan, code with /larapilot-implement, proof with larapilot:verify and your review, and a release with /larapilot-ship. After each story the loop goes back to the next one. Every step is a file in .larapilot/.',
  () => {
    let s = '';
    const gap = 172, x0 = 92, y = 230;
    steps.forEach(([d, label, cmd], i) => {
      const x = x0 + i * gap;
      if (i === 5) s += box(x - 70, y - 78, 140, 128, { r: 24, fill: 'm' });
      s += circle(x, y - 18, 108, i === 0 ? 's f' : 's');
      s += doodle[d](x, y - 18);
      s += t(x, y + 74, label, { size: 34, anchor: 'middle' });
      s += mono(x, y + 102, cmd, 15, 'middle');
      if (i < steps.length - 1) s += arrow([[x + 60, y - 18], [x + gap - 62, y - 18]]);
    });
    // the loop back: from "proven" to "stories", over the top
    const a = x0 + 5 * gap, b = x0 + 2 * gap;
    s += arrow([[a, y - 80], [a - 40, y - 150], [(a + b) / 2, y - 186], [b + 40, y - 150], [b, y - 80]], { cls: 's' });
    s += marker((a + b) / 2 - 96, y - 196, 192, 26);
    s += t((a + b) / 2, y - 188, 'next story, same loop', { size: 30, anchor: 'middle' });
    // you approve
    s += t(x0 + 5 * gap + 16, y - 92, 'you approve', { size: 26, rotate: -4 });
    // files
    s += line(40, y + 140, 1200, y + 140, 's f', { roughness: 2, strokeWidth: 1.6 });
    s += doodle.folder(70, y + 186, 46, 36);
    s += t(108, y + 196, 'every step is a file in .larapilot/ — reviewed in pull requests like your code', { size: 28 });
    return s;
  });

svg('loop-mobile', 420, 1060, 'How Larapilot works: the loop',
  'An idea becomes a PRD, stories, a plan, code, proof, and a release; after each story the loop goes back to the next one. Every step is a file in .larapilot/.',
  () => {
    let s = '';
    const x = 96, y0 = 70, gap = 140;
    steps.forEach(([d, label, cmd], i) => {
      const y = y0 + i * gap;
      if (i === 5) s += box(x - 66, y - 62, 360, 132, { r: 22, fill: 'm' });
      s += circle(x, y, 100, i === 0 ? 's f' : 's');
      s += doodle[d](x, y);
      s += t(x + 74, y - 2, label, { size: 36 });
      s += mono(x + 76, y + 26, cmd, 16);
      if (i < steps.length - 1) s += arrow([[x, y + 54], [x, y + gap - 54]]);
    });
    const a = y0 + 5 * gap, b = y0 + 2 * gap;
    s += arrow([[x + 270, a - 10], [x + 300, (a + b) / 2], [x + 270, b + 10]]);
    s += t(x + 288, (a + b) / 2 + 8, 'next story', { size: 26, anchor: 'end', rotate: -90 });
    s += t(x + 76, y0 + 5 * gap + 56, 'you approve', { size: 24, rotate: -3 });
    s += doodle.folder(52, 1010, 40, 32);
    s += t(84, 1018, 'every step is a file', { size: 28 });
    return s;
  });

// ------------------------------------------------------------------ the status machine

const states = ['TODO', 'PLANNED', 'IN PROGRESS', 'REVIEW', 'DONE'];
const gates = ['no open questions', 'spec-start', 'every criterion proven', 'you approve'];

svg('status', 1180, 360, 'The status of a story',
  'TODO becomes PLANNED once its open questions are answered and the plan is valid; IN PROGRESS when the work starts; REVIEW once every acceptance criterion is proven; DONE when you approve. Changes requested in review send it back to TODO.',
  () => {
    let s = '';
    const w = [130, 150, 190, 150, 120], gapx = 92, y = 150;
    let x = 30;
    const xs = [];
    states.forEach((st, i) => {
      xs.push([x, x + w[i]]);
      s += box(x, y - 34, w[i], 68, { r: 16, fill: i === 4 ? 'm' : null });
      s += sans(x + w[i] / 2, y + 7, st, 20, 'middle', 650);
      x += w[i] + gapx;
    });
    gates.forEach((g, i) => {
      const a = xs[i][1] + 8, b = xs[i + 1][0] - 8;
      s += arrow([[a, y], [b, y]]);
      s += t((a + b) / 2, y - 50 - (i % 2) * 0, g, { size: 25, anchor: 'middle', rotate: -3 });
    });
    // back from review to todo
    const r = (xs[3][0] + xs[3][1]) / 2, todo = (xs[0][0] + xs[0][1]) / 2;
    s += arrow([[r, y + 40], [r - 60, y + 130], [(r + todo) / 2, y + 158], [todo + 60, y + 130], [todo, y + 40]]);
    s += marker((r + todo) / 2 - 200, y + 168, 400, 24);
    s += t((r + todo) / 2, y + 176, 'changes requested — your feedback travels with it', { size: 27, anchor: 'middle' });
    return s;
  });

svg('status-mobile', 420, 760, 'The status of a story',
  'TODO, PLANNED, IN PROGRESS, REVIEW, DONE; changes requested send a story back to TODO.',
  () => {
    let s = '';
    const x = 96, w = 200, gap = 150, y0 = 40;
    states.forEach((st, i) => {
      const y = y0 + i * gap;
      s += box(x, y, w, 62, { r: 16, fill: i === 4 ? 'm' : null });
      s += sans(x + w / 2, y + 38, st, 20, 'middle', 650);
      if (i < 4) {
        s += arrow([[x + w / 2, y + 66], [x + w / 2, y + gap - 6]]);
        s += t(x + w / 2 + 14, y + 112, gates[i], { size: 24 });
      }
    });
    s += arrow([[x - 6, y0 + 3 * gap + 31], [x - 74, y0 + 1.5 * gap + 31], [x - 6, y0 + 31]]);
    s += t(x - 30, y0 + 1.5 * gap + 31, 'changes requested', { size: 24, anchor: 'middle', rotate: -90 });
    return s;
  });

// ------------------------------------------------------------------ anatomy of a story

svg('story', 1100, 640, 'The anatomy of a Larapilot story',
  'A story says who wants what and why, shows the screens as wireframes and the path of a request as a diagram, lists numbered EARS acceptance criteria with how each is proven, and keeps the open questions that hold the plan.',
  () => {
    let s = '';
    const x = 300, y = 30, w = 500;
    s += box(x, y, w, 580, { r: 22 });
    s += mono(x + 26, y + 40, 'US-006', 16);
    s += sans(x + 26, y + 72, 'Waitlist with automatic promotion', 22, 'start', 650);
    // user story
    s += line(x + 26, y + 100, x + w - 40, y + 100, 's f') + line(x + 26, y + 114, x + w - 110, y + 114, 's f');
    // screens
    s += box(x + 26, y + 138, 210, 120, { r: 8 });
    s += line(x + 40, y + 160, x + 160, y + 160) + line(x + 40, y + 182, x + 200, y + 182, 's f');
    s += box(x + 40, y + 206, 120, 30, { r: 8, fill: 'm' });
    // how it works
    const sx = x + 262;
    [0, 70, 140].forEach((dx, i) => { s += box(sx + dx, y + 138, 56, 26, { r: 6 }); s += line(sx + dx + 28, y + 166, sx + dx + 28, y + 258, 's f', { strokeWidth: 1.6 }); });
    s += arrow([[sx + 30, y + 190], [sx + 96, y + 190]], { head: 9 }) + arrow([[sx + 100, y + 216], [sx + 166, y + 216]], { head: 9 }) + arrow([[sx + 166, y + 240], [sx + 32, y + 240]], { head: 9 });
    // criteria
    const cy = y + 300;
    ['AC-1', 'AC-2', 'AC-3', 'AC-4'].forEach((k, i) => {
      const yy = cy + i * 42;
      s += box(x + 26, yy - 16, 22, 22, { r: 5 });
      if (i < 3) s += line(x + 30, yy - 4, x + 36, yy + 2, 's', { strokeWidth: 3 }) + line(x + 36, yy + 2, x + 46, yy - 12, 's', { strokeWidth: 3 });
      s += mono(x + 60, yy + 2, k, 16);
      s += line(x + 118, yy - 4, x + 380 - i * 30, yy - 4, 's f');
      s += mono(x + 400, yy + 2, i === 3 ? 'manual' : 'test', 14);
    });
    // questions
    s += mono(x + 26, y + 500, 'Q-1', 16) + line(x + 70, y + 496, x + 320, y + 496, 's f');
    s += box(x + 340, y + 478, 130, 32, { r: 16, fill: 'm' });
    s += t(x + 405, y + 502, 'answered', { size: 24, anchor: 'middle' });
    s += line(x + 26, y + 548, x + 250, y + 548, 's f');
    // callouts — left
    s += t(36, y + 108, 'who wants what,', { size: 30 }) + t(36, y + 140, 'and why', { size: 30 });
    s += arrow([[200, y + 120], [x + 18, y + 106]]);
    s += t(28, y + 224, 'the screens,', { size: 30 }) + t(28, y + 256, 'as wireframes', { size: 30 });
    s += arrow([[200, y + 236], [x + 20, y + 200]]);
    s += t(28, cy + 40, 'criteria anyone', { size: 30 }) + t(28, cy + 72, 'can test (EARS)', { size: 30 });
    s += arrow([[220, cy + 50], [x + 18, cy + 30]]);
    s += t(28, y + 500, 'questions first:', { size: 30 }) + t(28, y + 532, 'the plan waits', { size: 30 });
    s += arrow([[210, y + 506], [x + 18, y + 498]]);
    // callouts — right
    s += t(830, y + 170, 'the path of', { size: 30 }) + t(830, y + 202, 'a request', { size: 30 });
    s += mono(830, y + 230, '```mermaid', 15);
    s += arrow([[826, y + 182], [x + w - 20, y + 200]]);
    s += t(830, cy + 40, 'how each one', { size: 30 }) + t(830, cy + 72, 'is proven', { size: 30 });
    s += mono(830, cy + 100, 'verify: test', 15);
    s += arrow([[826, cy + 50], [x + w - 46, cy + 40]]);
    s += marker(828, y + 590, 230, 24);
    s += t(838, y + 598, 'larapilot:verify', { size: 28 });
    s += arrow([[826, y + 588], [x + w - 10, y + 540]]);
    return s;
  });

// ------------------------------------------------------------------ everything is a file

const files = [
  ['config.yaml', 'how this project works'],
  ['docs/PRD.md', 'the product contract'],
  ['backlog.yaml · specs/', 'stories and their status'],
  ['plans/US-006-plan.yaml', 'tasks, hours, commits'],
  ['decisions.yaml', 'what you chose, and when'],
  ['docs/test-results/', 'the proof of every criterion'],
  ['releases.yaml · roadmap.yaml', 'versions, in public words'],
  ['mockups/ · design-systems/', 'the screens to build'],
  ['usage/ledger.jsonl', 'time and tokens'],
];

svg('files', 1000, 600, 'Everything Larapilot keeps is a file in .larapilot/',
  'config.yaml, the PRD, the backlog and the specs, the plans, the decision journal, the test results, the releases and the roadmap, the mockups, and the usage ledger: files in the repository, committed with the code.',
  () => {
    let s = '';
    s += doodle.folder(80, 64, 92, 66);
    s += mono(140, 76, '.larapilot/', 26);
    files.forEach(([f, why], i) => {
      const y = 140 + i * 50;
      s += line(80, y - 30, 80, y - 8, 's f', { roughness: 0.8 }) + line(80, y - 8, 104, y - 8, 's f', { roughness: 0.8 });
      if (i === 2 || i === 5) s += marker(112, y - 13, f.length * 10.2 + 8, 22);
      s += mono(116, y - 2, f, 18);
      s += t(520, y, why, { size: 29 });
      s += line(116 + f.length * 10.4 + 14, y - 8, 504, y - 8, 's f', { strokeWidth: 1.2, roughness: 2.2 });
    });
    s += box(760, 6, 226, 92, { r: 18, fill: 'm' });
    s += t(873, 46, 'no SaaS, no DB:', { size: 30, anchor: 'middle' });
    s += t(873, 78, 'git is the history', { size: 30, anchor: 'middle' });
    return s;
  });

// ------------------------------------------------------------------ AI or the traditional way

svg('ai-vs-traditional', 1080, 490, 'The same scope, the traditional way and with AI',
  'The plan hours are the traditional effort. With AI, each kind of task keeps a share of its hours — about a third fewer hours at the typical level — while review and coordination keep all of theirs. The pricing basis decides who gets the saving.',
  () => {
    let s = '';
    const x0 = 230, unit = 6.6;
    // traditional: 85 build + 15 review
    s += t(40, 116, 'traditional', { size: 34 });
    s += box(x0, 84, 85 * unit, 48, { r: 10 });
    s += box(x0 + 85 * unit, 84, 15 * unit, 48, { r: 10, fill: 'f' });
    s += mono(x0 + 18, 114, 'building · 85 h', 17);
    s += mono(x0 + 100 * unit + 16, 114, '100 h', 20);
    // with AI: ~51 build + 15 review
    s += t(40, 236, 'with AI', { size: 34 });
    s += box(x0, 204, 51 * unit, 48, { r: 10, fill: 'm' });
    s += box(x0 + 51 * unit, 204, 15 * unit, 48, { r: 10, fill: 'f' });
    s += mono(x0 + 18, 234, 'building · ~51 h', 17);
    s += mono(x0 + 66 * unit + 16, 234, '~66 h', 20);
    s += marker(x0 + 66 * unit + 100, 230, 200, 26);
    s += t(x0 + 66 * unit + 106, 238, 'about a third less', { size: 30 });
    // review keeps its hours
    s += arrow([[x0 + 58 * unit, 300], [x0 + 60 * unit, 262]]);
    s += t(x0 + 40 * unit, 330, 'review & coordination keep every hour', { size: 28 });
    // pricing basis
    const tags = [['traditional', 'the saving is your margin'], ['shared', 'half the saving each'], ['ai', 'the client gets it all']];
    tags.forEach(([k, v], i) => {
      const x = 40 + i * 350;
      s += box(x, 382, 150, 40, { r: 20 });
      s += mono(x + 75, 408, k, 17, 'middle');
      s += t(x + 4, 462, v, { size: 28 });
    });
    s += t(40, 362, 'pricing_basis — who keeps the saving?', { size: 26, cls: 'hand faint' });
    return s;
  });

// ------------------------------------------------------------------ MCP both ways

svg('mcp', 1160, 520, 'MCP both ways',
  'Your coding agents reach Larapilot\'s own MCP server, over stdio on this machine or over HTTP from elsewhere, with tools for the backlog, a spec, the search, diagnostics, and the read-only commands. Larapilot also keeps the MCP servers of every agent — Linear, GitHub, Sentry, Notion, Figma, Context7, Playwright — as one list, written to each agent\'s own file.',
  () => {
    let s = '';
    const agents = ['Claude Code', 'Cursor', 'VS Code', 'Gemini CLI', 'Junie', 'Kiro', 'OpenCode'];
    s += t(40, 50, 'your agents', { size: 32 });
    agents.forEach((a, i) => { s += box(40, 74 + i * 58, 190, 44, { r: 22 }); s += sans(135, 102 + i * 58, a, 18, 'middle', 600); });
    // robot
    s += box(430, 150, 300, 250, { r: 28, fill: 'm' });
    s += doodle.robot(580, 220, 1.3);
    s += sans(580, 300, 'Larapilot', 24, 'middle', 700);
    s += mono(580, 330, 'backlog · spec · search', 16, 'middle');
    s += mono(580, 354, 'diagnostics · read commands', 16, 'middle');
    s += arrow([[240, 200], [330, 210], [420, 240]]);
    s += arrow([[240, 330], [330, 330], [420, 300]]);
    s += t(254, 186, 'stdio', { size: 26, rotate: -6 });
    s += t(270, 372, 'HTTP + token', { size: 26, rotate: 4 });
    // servers
    const servers = ['Linear', 'GitHub', 'Sentry', 'Notion', 'Figma', 'Context7', 'Playwright'];
    s += t(1120, 50, 'their MCP servers', { size: 32, anchor: 'end' });
    servers.forEach((a, i) => { s += box(930, 74 + i * 58, 190, 44, { r: 22 }); s += sans(1025, 102 + i * 58, a, 18, 'middle', 600); });
    s += arrow([[740, 270], [830, 270], [920, 270]], { both: true });
    s += t(830, 236, 'one list,', { size: 28, anchor: 'middle' });
    s += t(830, 316, 'every agent\'s file', { size: 28, anchor: 'middle' });
    s += t(580, 466, 'mcp:start larapilot · POST /larapilot/mcp · larapilot:mcp-add', { size: 18, cls: 'mono', anchor: 'middle' });
    return s;
  });

// ------------------------------------------------------------------ where the dashboard opens

svg('environments', 1120, 430, 'Who gets into the dashboard',
  'On a developer\'s machine (APP_ENV local) the dashboard is open. On staging and every other shared host it asks for a user: a password, an optional authenticator, or a passkey, and each role sees its pages. In production it is hidden unless LARAPILOT_FORCE_IN_PROD is true, and then every user needs a passkey or a password and an authenticator.',
  () => {
    let s = '';
    const cols = [
      [190, 'laptop', 'your machine', 'APP_ENV=local', ['open — you are', 'the admin']],
      [560, 'server', 'staging, QA, preview…', 'any other APP_ENV', ['sign-in: password,', 'authenticator, passkey']],
      [930, 'eyeoff', 'production', 'APP_ENV=production', ['hidden — unless', 'you force it']],
    ];
    cols.forEach(([x, d, title, env, note], i) => {
      s += doodle[d](x, 90);
      s += sans(x, 170, title, 22, 'middle', 650);
      s += mono(x, 198, env, 16, 'middle');
      s += box(x - 150, 226, 300, 96, { r: 18, fill: i === 1 ? 'm' : null });
      s += t(x, 266, note[0], { size: 29, anchor: 'middle' });
      s += t(x, 298, note[1], { size: 29, anchor: 'middle' });
    });
    s += marker(470, 376, 190, 22);
    s += t(560, 384, 'roles: admin · dev · pm · ext (your client)', { size: 28, anchor: 'middle' });
    s += t(930, 360, 'then passkey, or', { size: 24, anchor: 'middle', cls: 'hand faint' });
    s += t(930, 386, 'password + authenticator', { size: 24, anchor: 'middle', cls: 'hand faint' });
    return s;
  });

// ------------------------------------------------------------------ verify

svg('verify', 1120, 380, 'How a story is proven',
  'Each test names the criterion it proves and runs in the story\'s Pest group. larapilot:verify runs the group, or reads the JUnit report from CI, maps every test to its criterion, checks the evidence of benchmarks and manual checks, and keeps the table beside the story. spec-review waits for every criterion to be proven.',
  () => {
    let s = '';
    s += box(30, 60, 330, 150, { r: 16 });
    s += mono(50, 100, "it('AC-2 promotes the", 16);
    s += mono(50, 124, "   first member', …)", 16);
    s += mono(50, 160, "  ->group('US-006');", 16);
    s += t(40, 42, 'a test names its criterion', { size: 28 });
    s += arrow([[370, 135], [450, 135]]);
    s += box(460, 60, 300, 230, { r: 16 });
    s += mono(482, 96, 'larapilot:verify US-006', 16);
    [['AC-1', 'pass'], ['AC-2', 'pass'], ['AC-3', 'pass'], ['AC-4', 'pass'], ['AC-5', 'evidence']].forEach(([k, v], i) => {
      const y = 134 + i * 30;
      s += mono(482, y, k, 16) + line(540, y - 5, 640, y - 5, 's f', { strokeWidth: 1.2 }) + mono(650, y, v, 15);
    });
    s += marker(470, 316, 280, 24);
    s += t(610, 324, 'verify.md beside the story', { size: 27, anchor: 'middle' });
    s += arrow([[770, 175], [850, 175]]);
    s += box(860, 110, 230, 130, { r: 18, fill: 'm' });
    s += sans(975, 160, 'REVIEW', 22, 'middle', 700);
    s += t(975, 200, 'opens only when', { size: 26, anchor: 'middle' });
    s += t(975, 226, 'all are proven', { size: 26, anchor: 'middle' });
    s += t(900, 300, 'benchmark & manual:', { size: 24, cls: 'hand faint' });
    s += t(900, 326, 'an evidence file', { size: 24, cls: 'hand faint' });
    return s;
  });

// ------------------------------------------------------------------ the agent of the dashboard

svg('agent', 1180, 440, 'How the Agent page runs a coding agent',
  'The page writes what you ask — a message, an answer, a stop — to the inbox of the chat under .larapilot/agent/, and reads what was said and done from its events file. A runner, php artisan larapilot:agent-run, in a process of its own, takes the inbox, drives the command line you installed — Claude Code, Cursor, or Codex — in the root of the project, and writes every event down. A request never runs an agent, so the turn goes on with the page closed.',
  () => {
    let s = '';
    // you, on the page
    s += doodle.person(96, 112);
    s += doodle.laptop(96, 214);
    s += sans(96, 274, 'the page', 22, 'middle', 650);
    s += mono(96, 300, '/larapilot/agent', 15, 'middle');
    s += arrow([[158, 188], [212, 180], [262, 188]]);
    s += arrow([[262, 244], [212, 254], [158, 244]]);
    s += t(210, 160, 'asks', { size: 27, anchor: 'middle', rotate: -4 });
    s += t(210, 290, 'reads', { size: 27, anchor: 'middle', rotate: 3 });
    // the files of a chat
    s += box(274, 104, 326, 222, { r: 18 });
    s += doodle.folder(322, 150, 52, 40);
    s += mono(362, 157, '.larapilot/agent/', 16);
    s += mono(298, 214, 'inbox/', 16);
    s += t(446, 216, 'what you ask', { size: 25 });
    s += mono(298, 254, 'events.ndjson', 16);
    s += t(446, 256, 'what it did', { size: 25 });
    s += mono(298, 294, 'meta.json', 16);
    s += t(446, 296, 'where it is', { size: 25 });
    s += arrow([[612, 214], [650, 210], [686, 214]], { both: true });
    // the runner
    s += box(698, 124, 236, 182, { r: 24, fill: 'm' });
    s += sans(816, 184, 'the runner', 24, 'middle', 700);
    s += mono(816, 216, 'larapilot:agent-run', 15, 'middle');
    s += t(816, 262, 'a process of its own', { size: 26, anchor: 'middle' });
    s += arrow([[946, 214], [972, 210], [996, 214]], { both: true });
    // the command lines
    s += t(1154, 78, 'the command line you installed', { size: 28, anchor: 'end' });
    ['Claude Code', 'Cursor', 'Codex'].forEach((a, i) => { s += box(1006, 110 + i * 76, 150, 46, { r: 23 }); s += sans(1081, 139 + i * 76, a, 18, 'middle', 600); });
    s += t(1081, 356, 'on your plan,', { size: 25, anchor: 'middle' });
    s += t(1081, 384, 'or your API key', { size: 25, anchor: 'middle' });
    // what follows from it
    s += marker(292, 372, 292, 24);
    s += t(438, 380, 'a request never runs an agent', { size: 27, anchor: 'middle' });
    s += t(816, 352, 'the turn goes on', { size: 26, anchor: 'middle' });
    s += t(816, 380, 'with the page closed', { size: 26, anchor: 'middle' });
    s += t(590, 424, 'JSON lines on stdin and stdout · in the root of the project · nothing of .env handed over', { size: 16, cls: 'mono', anchor: 'middle' });
    return s;
  });

// ------------------------------------------------------------------ the door of the dashboard
//
// The artwork beside the sign-in, drawn like the site: the loop around the pilot, a marker on what you
// approve. Written straight to the package as a Blade partial, with the handwriting embedded: a subset of
// Caveat to the letters it uses (fontTools, `--caveat=/path/to/Caveat[wght].ttf`), so the dashboard loads
// nothing remote. Every stroke carries pathLength="1": the door draws itself in, unless motion is reduced.

if (opt.caveat) {
  const { execFileSync } = await import('node:child_process');
  seed = 1;
  const W = 640, H = 690, cx = 320, cy = 300, R = 192, d = 92;
  const at = deg => [cx + R * Math.cos(deg * Math.PI / 180), cy + R * Math.sin(deg * Math.PI / 180)];
  const stations = [
    ['bulb', 'an idea'], ['doc', 'the PRD'], ['cards', 'stories'], ['gantt', 'a plan'],
    ['code', 'the code'], ['check', 'proven'], ['plane', 'shipped'],
  ];
  const step = 360 / stations.length, start = -141;
  const group = (i, body, cls = '') => `<g${cls ? ` class="${cls}"` : ''} style="--i:${i}">${body}</g>`;
  const halo = (x, y, s, size, anchor = 'middle', rotate = 0) => t(x, y, s, { size, anchor, rotate, cls: 'hand halo' });
  let s = '';

  // the pilot, on a splash of marker
  s += group(0, draw(gen.circle(cx, cy, 168, o({ stroke: 'none', fill: 'FILL', fillStyle: 'hachure', hachureGap: 8, fillWeight: 3, hachureAngle: -38, roughness: 1.6 })), 's m')
    + doodle.robot(cx, cy + 10, 2.4), 'pilot');

  stations.forEach(([doo, label], i) => {
    const a = start + i * step;
    const [x, y] = at(a);
    let g = '';
    if (doo === 'check') g += box(x - 62, y - 62, 124, 124, { r: 24, fill: 'm' });
    g += `<circle class="paper" cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="${d / 2}"/>`;
    g += circle(x, y, d, i === 0 ? 's f' : 's');
    g += doodle[doo](x, y);
    // the label beside the station, away from the loop: left or right of it on the sides, above or below it otherwise
    const c = Math.cos(a * Math.PI / 180), sn = Math.sin(a * Math.PI / 180);
    if (doo === 'check') g += halo(x - 74, y + 10, label, 34, 'end');
    else if (Math.abs(c) > 0.55) g += halo(x + Math.sign(c) * (d / 2 + 12), y + 10, label, 34, c > 0 ? 'start' : 'end');
    else g += halo(x + c * 24, y + (sn < 0 ? -(d / 2 + 16) : d / 2 + 36), label, 34);
    // the arc to the next station, clockwise, with its head
    const gap = st => ((st === 'check' ? 66 : d / 2) + 10) / R * 180 / Math.PI;
    const g0 = gap(doo), g1 = gap(stations[(i + 1) % stations.length][0]);
    const pts = [0, 0.33, 0.66, 1].map(k => at(a + g0 + k * (step - g0 - g1)));
    g += arrow(pts, { head: 11 });
    s += group(i + 1, g);
  });

  // what is yours to do
  const [px, py] = at(start + 5 * step);
  s += group(8, halo(px + 8, py + 108, 'you approve', 28, 'middle', -4)
    + arrow([[px - 56, py + 96], [px - 74, py + 84], [px - 70, py + 66]], { head: 10 }));

  // the line under it all
  const y2 = H - 44;
  s += group(9, marker(302, y2 - 12, 276, 34, -1.5)
    + t(W / 2, y2, 'Specs in, software out.', { size: 58, anchor: 'middle' }), 'motto');

  const body = s.replace(/<path /g, '<path pathLength="1" ').replace(/INK/g, 'currentColor');
  const words = [...body.matchAll(/<text[^>]*class="hand[^"]*"[^>]*>([^<]*)<\/text>/g)].map(m => m[1]).join('')
    .replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>');
  const py3 = [
    'import sys, base64, io',
    'from fontTools.ttLib import TTFont',
    'from fontTools.varLib import instancer',
    'from fontTools import subset',
    'f = instancer.instantiateVariableFont(TTFont(sys.argv[1]), {"wght": 600})',
    'o = subset.Options(); o.flavor = "woff2"; o.layout_features = []; o.name_IDs = [0, 1, 2]; o.notdef_outline = False; o.hinting = False',
    's = subset.Subsetter(o); s.populate(text=sys.argv[2]); s.subset(f)',
    'b = io.BytesIO(); f.flavor = "woff2"; f.save(b); sys.stdout.write(base64.b64encode(b.getvalue()).decode())',
  ].join('\n');
  const font = execFileSync('python3', ['-c', py3, opt.caveat, [...new Set(words)].join('')], { encoding: 'utf8' });
  const out = `{{--
    The artwork of the door, drawn like larapilot.web.ap.it: the loop of a story around the pilot, a marker
    on what is yours to approve, in rough.js strokes and Caveat's handwriting (a subset of ${new Set(words).size} letters, OFL).
    Written by tools/docs-site/diagrams.mjs --caveat=… — edit the drawing there, not here. Takes the colours of
    the theme (--door-ink, --door-marker); draws itself in once, unless motion is reduced.
--}}
<style>@font-face { font-family: "Larapilot Hand"; src: url(data:font/woff2;base64,${font}) format("woff2"); font-weight: 600; font-display: block; }</style>
<svg class="door-sketch" viewBox="0 0 ${W} ${H}" preserveAspectRatio="xMidYMid meet" role="img" aria-label="A hand-drawn loop around the Larapilot robot: an idea, the PRD, stories, a plan, the code, proven — you approve — and shipped. Specs in, software out." focusable="false">${body}</svg>
`;
  writeFileSync(join(here, '../../resources/views/shared/door-art.blade.php'), out);
  console.log(`resources/views/shared/door-art.blade.php  ${(out.length / 1024).toFixed(1)} KB (font ${(font.length / 1024).toFixed(1)} KB)`);
}
