// For each top-level section on the local page, find where the same pixels sit in the reference screenshot.
// node tools/snapshot/locate-offsets.mjs <localUrl> <vp> <name>
import { chromium } from 'playwright';
import { PNG } from 'pngjs';
import fs from 'node:fs';
const [url, vp, name] = process.argv.slice(2);
const W = { 375: [375, 812, 2], 768: [768, 1024, 1], 1440: [1440, 900, 1] }[vp];
const b = await chromium.launch();
const p = await (await b.newContext({ viewport: { width: W[0], height: W[1] }, deviceScaleFactor: W[2] })).newPage();
await p.goto(url, { waitUntil: 'load' });
await p.waitForTimeout(1500);
const secs = await p.evaluate(() => [...document.querySelectorAll('body > *:not(script):not(style):not(link):not(noscript), .header, .desktop-slider, .mobile-slider, section, footer')]
  .map((e) => ({ sel: e.tagName.toLowerCase() + (e.className && typeof e.className === 'string' ? '.' + e.className.trim().split(/\s+/).slice(0, 2).join('.') : ''),
    top: Math.round(e.getBoundingClientRect().top + scrollY), h: Math.round(e.getBoundingClientRect().height), vis: getComputedStyle(e).display !== 'none' }))
  .filter((s) => s.vis && s.h > 20));
await b.close();
const ref = PNG.sync.read(fs.readFileSync(`reference/screenshots/${vp}/${name}.png`));
const loc = PNG.sync.read(fs.readFileSync(`comparison/${vp}/${name}.local.png`));
const s = W[2];
const strip = (img, y) => { const out = []; for (let yy = y; yy < y + 12 * s; yy += s) for (let x = 0; x < img.width; x += 7) { const i = (yy * img.width + x) * 4; out.push(img.data[i], img.data[i + 1], img.data[i + 2]); } return out; };
const dist = (a, c) => { let d = 0; for (let i = 0; i < a.length; i++) d += Math.abs(a[i] - c[i]); return d / a.length; };
for (const sec of secs) {
  const ly = (sec.top + 4) * s; if (ly + 12 * s >= loc.height) continue;
  const a = strip(loc, ly); let best = [1e9, 0];
  for (let dy = -300 * s; dy <= 300 * s; dy += s) { const ry = ly + dy; if (ry < 0 || ry + 12 * s >= ref.height) continue; const d = dist(a, strip(ref, ry)); if (d < best[0]) best = [d, dy / s]; }
  console.log(`${String(sec.top).padStart(5)}  h=${String(sec.h).padStart(4)}  refOffset=${String(best[1]).padStart(4)}  match=${best[0].toFixed(1)}  ${sec.sel}`);
}
