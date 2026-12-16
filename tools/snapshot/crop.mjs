// node tools/snapshot/crop.mjs <refPng> <localPng> <y0> <y1> <out> [step]  side by side, image px
import { PNG } from 'pngjs'; import fs from 'node:fs';
const [ra, rb, y0s, y1s, out, ss = '1'] = process.argv.slice(2); const y0 = +y0s, y1 = +y1s, s = +ss;
const a = PNG.sync.read(fs.readFileSync(ra)), b = PNG.sync.read(fs.readFileSync(rb));
const w = Math.floor(a.width / s), h = Math.floor((y1 - y0) / s), o = new PNG({ width: w * 2 + 8, height: h }); o.data.fill(255);
for (const [im, ox] of [[a, 0], [b, w + 8]]) for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
  const sy = y0 + y * s; if (sy >= im.height) continue; const si = (sy * im.width + x * s) * 4, di = (y * o.width + ox + x) * 4;
  for (let k = 0; k < 3; k++) o.data[di + k] = im.data[si + k]; o.data[di + 3] = 255; }
fs.writeFileSync(out, PNG.sync.write(o));
