// Diff a live screenshot against local after removing the top N CSS px of the live image (e.g. a cached admin bar).
// node tools/snapshot/offset-diff.mjs <ref.png> <local.png> <topCssPx> <dpr>
import fs from 'node:fs';
import { PNG } from 'pngjs';
import pixelmatch from 'pixelmatch';
const [refP, locP, topS, dprS] = process.argv.slice(2);
const ref = PNG.sync.read(fs.readFileSync(refP)), loc = PNG.sync.read(fs.readFileSync(locP));
const skip = Math.round(+topS * +dprS), w = Math.min(ref.width, loc.width), h = Math.min(ref.height - skip, loc.height);
const a = new PNG({ width: w, height: h }), b = new PNG({ width: w, height: h });
for (let y = 0; y < h; y++) {
  ref.data.copy(a.data, y * w * 4, ((y + skip) * ref.width) * 4, ((y + skip) * ref.width + w) * 4);
  loc.data.copy(b.data, y * w * 4, (y * loc.width) * 4, (y * loc.width + w) * 4);
}
const out = new PNG({ width: w, height: h });
const n = pixelmatch(a.data, b.data, out.data, w, h, { threshold: 0.1 });
const rows = [];
for (let y = 0; y < h; y++) { let c = 0; for (let x = 0; x < w; x++) if (out.data[(y * w + x) * 4] === 255 && out.data[(y * w + x) * 4 + 1] === 0) c++; if (c) rows.push(y); }
const reg = []; for (const y of rows) { const r = reg[reg.length - 1]; if (r && y - r[1] <= 8 * +dprS) r[1] = y; else reg.push([y, y]); }
fs.writeFileSync(locP.replace(/\.png$/, '.offset-diff.png'), PNG.sync.write(out));
console.log(`diff ${(100 * n / (w * h)).toFixed(2)}% regions(css px y): ` + reg.slice(0, 12).map(([s, e]) => `${Math.round(s / dprS)}-${Math.round(e / dprS)}`).join(' '));
