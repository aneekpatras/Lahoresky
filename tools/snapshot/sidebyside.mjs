// node tools/snapshot/sidebyside.mjs <vp> <name> <y0> <y1> <out.png> [scale]  -> reference | local, cropped rows y0..y1 (image px)
import { PNG } from 'pngjs';
import fs from 'node:fs';
const [vp, name, y0s, y1s, out, scaleS = '1'] = process.argv.slice(2);
const y0 = +y0s, y1 = +y1s, s = +scaleS;
const a = PNG.sync.read(fs.readFileSync(`reference/screenshots/${vp}/${name}.png`));
const b = PNG.sync.read(fs.readFileSync(`comparison/${vp}/${name}.local.png`));
const h = Math.floor((y1 - y0) / s), w = Math.floor(a.width / s), gap = 10;
const o = new PNG({ width: w * 2 + gap, height: h }); o.data.fill(255);
for (const [img, ox] of [[a, 0], [b, w + gap]])
  for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
    const sy = y0 + y * s, sx = x * s; if (sy >= img.height || sx >= img.width) continue;
    const si = (sy * img.width + sx) * 4, di = (y * o.width + ox + x) * 4;
    o.data[di] = img.data[si]; o.data[di + 1] = img.data[si + 1]; o.data[di + 2] = img.data[si + 2]; o.data[di + 3] = 255;
  }
fs.writeFileSync(out, PNG.sync.write(o));
