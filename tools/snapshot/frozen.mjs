// Deterministic screenshots: all Swiper carousels stopped on their first slide.
//   capture: node tools/snapshot/frozen.mjs capture <url> <outDir> <name>
//   diff:    node tools/snapshot/frozen.mjs diff <refDir> <localDir> <name>
// The schedule-visit phone prefill is cleared on both sides (geo default differs by design).
import { chromium } from 'playwright';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';
import fs from 'node:fs/promises';
import path from 'node:path';

const VPS = { 375: [375, 812, true, 2], 768: [768, 1024, true, 1], 1440: [1440, 900, false, 1] };
const BLOCKED = ['googletagmanager.com', 'google-analytics.com', 'analytics.google.com', 'doubleclick.net', 'googleadservices.com',
  'googlesyndication.com', 'facebook.net', 'facebook.com', 'ipify.org', 'ipapi.co', 'clarity.ms', 'hotjar.com', 'omappapi.com', 'tawk.to'];
const isBlocked = (u) => { try { const h = new URL(u).hostname; return BLOCKED.some((b) => h === b || h.endsWith('.' + b)); } catch { return false; } };
const [mode, a, b, name, vpOnly] = process.argv.slice(2);
// FROZEN_TIMEOUT (ms, default 120000) and FROZEN_NO_RETRY=1 (single attempt) for slow live pages
const TIMEOUT = Number(process.env.FROZEN_TIMEOUT || 120000);
const RETRY = process.env.FROZEN_NO_RETRY !== '1';

if (mode === 'capture') {
  const browser = await chromium.launch();
  for (const [vp, [w, h, mobile, dpr]] of Object.entries(VPS).filter(([v]) => !vpOnly || vpOnly.split(',').includes(v))) {
    const ctx = await browser.newContext({ viewport: { width: w, height: h }, isMobile: mobile, hasTouch: mobile, deviceScaleFactor: dpr });
    await ctx.route('**/*', (r) => (isBlocked(r.request().url()) ? r.abort() : r.continue()));
    const page = await ctx.newPage();
    let resp;
    try { // 120 s timeout, one retry for slow pages
      resp = await page.goto(a, { waitUntil: 'load', timeout: TIMEOUT });
    } catch (err) {
      if (!RETRY) throw err;
      console.log('retry', vp, a, err.message.split('\n')[0]);
      await new Promise((r) => setTimeout(r, 3000));
      resp = await page.goto(a, { waitUntil: 'load', timeout: TIMEOUT });
    }
    await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
    await page.evaluate(async () => {
      const step = Math.max(200, Math.floor(innerHeight * 0.8));
      for (let y = 0; y < document.body.scrollHeight; y += step) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 150)); }
      scrollTo(0, 0);
      document.querySelectorAll('.swiper').forEach((el) => {
        const s = el.swiper; if (!s) return;
        s.autoplay?.stop(); s.params.loop ? s.slideToLoop(0, 0, false) : s.slideTo(0, 0, false);
      });
      document.querySelectorAll('#inputPhone').forEach((i) => { i.value = ''; });
    });
    await page.waitForTimeout(1500);
    await fs.mkdir(path.join(b, vp), { recursive: true });
    await page.screenshot({ path: path.join(b, vp, name + '.png'), fullPage: true, animations: 'disabled' });
    // FROZEN_SAVE_HTML=<dir>: also keep the raw server HTML of this same page load (no extra request)
    if (process.env.FROZEN_SAVE_HTML && resp) {
      await fs.mkdir(process.env.FROZEN_SAVE_HTML, { recursive: true });
      await fs.writeFile(path.join(process.env.FROZEN_SAVE_HTML, name + '.' + vp + '.html'), await resp.text());
    }
    await ctx.close();
    console.log('captured', vp, a);
    await new Promise((r) => setTimeout(r, 3000)); // keep live requests slow
  }
  await browser.close();
} else if (mode === 'diff') {
  for (const vp of Object.keys(VPS).filter((v) => !vpOnly || vpOnly.split(',').includes(v))) {
    const ref = PNG.sync.read(await fs.readFile(path.join(a, vp, name + '.png')));
    const loc = PNG.sync.read(await fs.readFile(path.join(b, vp, name + '.png')));
    const w = Math.max(ref.width, loc.width), h = Math.max(ref.height, loc.height);
    const pad = (p) => { const o = new PNG({ width: w, height: h }); o.data.fill(255); PNG.bitblt(p, o, 0, 0, p.width, p.height, 0, 0); return o; };
    const diff = new PNG({ width: w, height: h });
    const n = pixelmatch(pad(ref).data, pad(loc).data, diff.data, w, h, { threshold: 0.1 });
    await fs.writeFile(path.join(b, vp, name + '.diff.png'), PNG.sync.write(diff));
    // list changed regions: runs of rows containing changed pixels
    const rows = []; for (let y = 0; y < h; y++) { let c = 0; for (let x = 0; x < w; x++) { const i = (y * w + x) * 4; if (diff.data[i] === 255 && diff.data[i + 1] === 0) c++; } rows.push(c); }
    const regions = []; let start = -1;
    for (let y = 0; y <= h; y++) { const on = y < h && rows[y] > 0; if (on && start < 0) start = y; if (!on && start >= 0) { if (y - start >= 2) regions.push([start, y]); start = -1; } }
    const merged = []; for (const r of regions) { const l = merged[merged.length - 1]; if (l && r[0] - l[1] < 20) l[1] = r[1]; else merged.push([...r]); }
    const dpr = VPS[vp][3];
    console.log(`${vp}: ref ${ref.width}x${ref.height} local ${loc.width}x${loc.height} diff ${(100 * n / (w * h)).toFixed(2)}% regions(css px y):`,
      merged.slice(0, 12).map(([s, e]) => `${Math.round(s / dpr)}-${Math.round(e / dpr)}(${rows.slice(s, e).reduce((p, q) => p + q, 0)}px)`).join(' '));
  }
}
