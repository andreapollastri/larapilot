// The images and the video of the site, into docs/: the screenshots of the Fernway demo (and a 1080-wide
// copy of each for small screens), the demo video and its poster, and the icons drawn from the robot.
//
//   node media.mjs --shots=/tmp/shots [--video=/tmp/video] [--sharp=/path/to/node_modules/sharp]
//
// The screenshots come from tools/docs-demo (shots.mjs and agent.mjs), the videos from tools/docs-demo/video.mjs.
import { createRequire } from 'node:module';
import { readdirSync, mkdirSync, copyFileSync, existsSync, writeFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const docs = join(here, '..', '..', 'docs');
const opt = Object.fromEntries(process.argv.slice(2).filter(a => a.startsWith('--')).map(a => a.slice(2).split('=')));
const require = createRequire(import.meta.url);
const sharp = require(opt.sharp ?? 'sharp');

if (opt.shots) {
  const out = join(docs, 'img', 'dashboard');
  mkdirSync(out, { recursive: true });
  for (const f of readdirSync(opt.shots).filter(f => f.endsWith('.webp'))) {
    const name = f.replace(/\.webp$/, '');
    const img = sharp(join(opt.shots, f));
    const meta = await img.metadata();
    await img.webp({ quality: 82, effort: 6 }).toFile(join(out, `${name}.webp`));
    if (meta.width > 1400) await sharp(join(opt.shots, f)).resize(1080).webp({ quality: 80, effort: 6 }).toFile(join(out, `${name}-1080.webp`));
    console.log(`img/dashboard/${name}.webp ${meta.width}×${meta.height}`);
  }
}

if (opt.video) {
  const out = join(docs, 'video');
  mkdirSync(out, { recursive: true });
  // The tour of the dashboard and the Agent page at work (video.mjs --scene=agent): each one that was recorded.
  for (const name of ['demo', 'agent']) {
    if (!existsSync(join(opt.video, `${name}.mp4`))) continue;
    copyFileSync(join(opt.video, `${name}.mp4`), join(out, `${name}.mp4`));
    await sharp(join(opt.video, `${name}-poster.jpg`)).resize(1920).webp({ quality: 82 }).toFile(join(out, `${name}-poster.webp`));
    await sharp(join(opt.video, `${name}-poster.jpg`)).resize(1280).jpeg({ quality: 82, mozjpeg: true }).toFile(join(out, `${name}-poster.jpg`));
    console.log(`video/${name}.mp4, ${name}-poster.webp, ${name}-poster.jpg`);
  }
}

// The robot, white on ink, as every icon the browsers ask for.
const robot = (bg = '#0a0a0a', fg = '#fafaf7', pad = 0) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${-pad} ${-pad} ${32 + 2 * pad} ${32 + 2 * pad}">${pad ? `<rect x="${-pad}" y="${-pad}" width="${32 + 2 * pad}" height="${32 + 2 * pad}" fill="${bg}"/>` : `<rect width="32" height="32" rx="7.5" fill="${bg}"/>`}<g fill="${fg}"><circle cx="16" cy="4.9" r="1.6"/><rect x="15.2" y="6" width="1.6" height="3.8" rx=".8"/><rect x="4.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="24.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="7.4" y="9.4" width="17.2" height="15.8" rx="3.6"/></g><g fill="${bg}"><circle cx="12.7" cy="15.6" r="2"/><circle cx="19.3" cy="15.6" r="2"/><rect x="12.3" y="20.3" width="7.4" height="1.7" rx=".85"/></g></svg>`;
writeFileSync(join(docs, 'favicon.svg'), robot() + '\n');
const png = (svg, size, file) => sharp(Buffer.from(svg), { density: 1200 }).resize(size, size).png().toFile(join(docs, file));
await png(robot(), 192, 'icon-192.png');
await png(robot(), 512, 'icon-512.png');
await png(robot('#0a0a0a', '#fafaf7', 8), 512, 'icon-maskable.png');
await png(robot('#0a0a0a', '#fafaf7', 3), 180, 'apple-touch-icon.png');
// favicon.ico: one 32×32 PNG inside the ICO container (6-byte header, one 16-byte entry).
const ico = await sharp(Buffer.from(robot()), { density: 1200 }).resize(32, 32).png().toBuffer();
const head = Buffer.alloc(22);
head.writeUInt16LE(0, 0); head.writeUInt16LE(1, 2); head.writeUInt16LE(1, 4);
head.writeUInt8(32, 6); head.writeUInt8(32, 7); head.writeUInt16LE(1, 10); head.writeUInt16LE(32, 12);
head.writeUInt32LE(ico.length, 14); head.writeUInt32LE(22, 18);
writeFileSync(join(docs, 'favicon.ico'), Buffer.concat([head, ico]));
console.log('favicon.svg, favicon.ico, icon-192/512, icon-maskable, apple-touch-icon');
