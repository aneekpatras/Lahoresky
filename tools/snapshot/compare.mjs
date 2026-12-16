// Visual comparison: local Laravel page vs reference screenshot of the live site.
//   node tools/snapshot/compare.mjs <localBaseUrl> <path> <name> [viewports]
//   e.g. node tools/snapshot/compare.mjs http://127.0.0.1:8000 / home 375,768,1440
// Output: comparison/<vp>/<name>.local.png, <name>.diff.png and a JSON summary on stdout.

import { chromium } from 'playwright';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const [base, urlPath, name, vpArg = '375,768,1440'] = process.argv.slice(2);
const VIEWPORTS = {
  375: { width: 375, height: 812, isMobile: true, hasTouch: true, deviceScaleFactor: 2 },
  768: { width: 768, height: 1024, isMobile: true, hasTouch: true, deviceScaleFactor: 1 },
  1440: { width: 1440, height: 900, isMobile: false, hasTouch: false, deviceScaleFactor: 1 },
};
const BLOCKED = ['googletagmanager.com', 'google-analytics.com', 'analytics.google.com', 'doubleclick.net',
  'googleadservices.com', 'googlesyndication.com', 'facebook.net', 'facebook.com', 'ipify.org', 'ipapi.co',
  'clarity.ms', 'hotjar.com', 'omappapi.com', 'optinmonster.com'];
const blocked = (u) => { try { const h = new URL(u).hostname; return BLOCKED.some((b) => h === b || h.endsWith('.' + b)); } catch { return false; } };

const pad = (png, w, h) => {
  const out = new PNG({ width: w, height: h });
  out.data.fill(255);
  PNG.bitblt(png, out, 0, 0, Math.min(png.width, w), Math.min(png.height, h), 0, 0);
  return out;
};

const browser = await chromium.launch();
const results = [];
for (const vpName of vpArg.split(',')) {
  const vp = VIEWPORTS[vpName];
  const refFile = path.join(ROOT, 'reference/screenshots', vpName, name + '.png');
  const ref = await fs.readFile(refFile).then((b) => PNG.sync.read(b)).catch(() => null);
  if (!ref) { results.push({ viewport: vpName, error: 'no reference screenshot yet' }); continue; }

  const context = await browser.newContext({ viewport: { width: vp.width, height: vp.height }, isMobile: vp.isMobile,
    hasTouch: vp.hasTouch, deviceScaleFactor: vp.deviceScaleFactor });
  await context.route('**/*', (r) => (blocked(r.request().url()) ? r.abort() : r.continue()));
  const page = await context.newPage();
  await page.goto(base + urlPath, { waitUntil: 'load', timeout: 60000 });
  await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
  await page.evaluate(async () => {
    const step = Math.max(200, Math.floor(window.innerHeight * 0.8));
    for (let y = 0; y < document.body.scrollHeight; y += step) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 150)); }
    window.scrollTo(0, 0);
  });
  await page.waitForTimeout(1500);
  const outDir = path.join(ROOT, 'comparison', vpName);
  await fs.mkdir(outDir, { recursive: true });
  const localFile = path.join(outDir, name + '.local.png');
  await page.screenshot({ path: localFile, fullPage: true, animations: 'disabled' });
  await context.close();

  const local = PNG.sync.read(await fs.readFile(localFile));
  const w = Math.max(ref.width, local.width);
  const h = Math.max(ref.height, local.height);
  const a = pad(ref, w, h);
  const b = pad(local, w, h);
  const diff = new PNG({ width: w, height: h });
  const changed = pixelmatch(a.data, b.data, diff.data, w, h, { threshold: 0.1 });
  await fs.writeFile(path.join(outDir, name + '.diff.png'), PNG.sync.write(diff));

  // where do differences concentrate? report 10 horizontal bands (CSS px)
  const bands = [];
  const bandH = Math.ceil(h / 10);
  for (let i = 0; i < 10; i++) {
    let n = 0;
    for (let y = i * bandH; y < Math.min(h, (i + 1) * bandH); y++) {
      for (let x = 0; x < w; x++) { const k = (y * w + x) * 4; if (diff.data[k] === 255 && diff.data[k + 1] === 0) n++; }
    }
    bands.push(+(100 * n / (w * bandH)).toFixed(2));
  }
  results.push({ viewport: vpName, ref_size: `${ref.width}x${ref.height}`, local_size: `${local.width}x${local.height}`,
    diff_pixels: changed, diff_percent: +(100 * changed / (w * h)).toFixed(2), diff_percent_by_tenth_of_page: bands });
}
await browser.close();
console.log(JSON.stringify(results, null, 2));
