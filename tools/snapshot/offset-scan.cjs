// For bands of the local screenshot, find the vertical offset (css px) that best matches the reference.
// node tools/snapshot/offset-scan.cjs <ref.png> <local.png> <dpr> [stepCss=100]
const fs = require('fs'), { PNG } = require('pngjs');
const [rp, lp, dprS, stepS = '100'] = process.argv.slice(2), dpr = +dprS, step = +stepS;
const r = PNG.sync.read(fs.readFileSync(rp)), l = PNG.sync.read(fs.readFileSync(lp)), W = Math.min(r.width, l.width);
const diffRow = (yr, yl) => { let d = 0; for (let x = 0; x < W; x += 2) { const i = (yr * r.width + x) * 4, j = (yl * l.width + x) * 4;
  d += Math.abs(r.data[i] - l.data[j]) + Math.abs(r.data[i + 1] - l.data[j + 1]) + Math.abs(r.data[i + 2] - l.data[j + 2]); } return d; };
let last = null;
for (let yc = 0; yc + 40 < l.height / dpr; yc += step) {
  let best = [Infinity, 0];
  for (let off = -80; off <= 80; off++) { let s = 0; const y0 = Math.round((yc + off) * dpr);
    if (y0 < 0 || y0 + 40 * dpr >= r.height) continue;
    for (let k = 0; k < 40 * dpr; k += 2) s += diffRow(y0 + k, Math.round(yc * dpr) + k);
    if (s < best[0]) best = [s, off]; }
  if (best[1] !== last) { console.log(`local y=${yc} css -> ref offset ${best[1]}`); last = best[1]; }
}
