// Capture reference snapshots of the live WordPress site (one-time, low rate).
//   node tools/snapshot/capture.mjs
// Output (reference/):
//   html/<name>.html            raw server HTML (no JS executed)
//   rendered/<name>.html        DOM after JS (1440px), screenshot pages only
//   screenshots/<w>/<name>.png  full-page screenshots at 375 / 768 / 1440
//   manifest.json               status, final URL, title, CSS/JS assets, blocked requests
// Tracking/analytics requests are blocked so the capture does not pollute GA/Ads/Pixel data.

import { chromium, request as pwRequest } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const OUT = path.join(ROOT, 'reference');
const URLS = JSON.parse(await fs.readFile(path.join(ROOT, 'tools/snapshot/urls.json'), 'utf8'));

const DELAY_MS = 3000;                       // minimum gap between requests to the live site
const VIEWPORTS = [
  { name: '375', width: 375, height: 812, isMobile: true, hasTouch: true, deviceScaleFactor: 2 },
  { name: '768', width: 768, height: 1024, isMobile: true, hasTouch: true, deviceScaleFactor: 1 },
  { name: '1440', width: 1440, height: 900, isMobile: false, hasTouch: false, deviceScaleFactor: 1 },
];
const BLOCKED_HOSTS = [
  'googletagmanager.com', 'google-analytics.com', 'analytics.google.com', 'doubleclick.net',
  'googleadservices.com', 'googlesyndication.com', 'facebook.net', 'facebook.com',
  'ipify.org', 'ipapi.co', 'clarity.ms', 'hotjar.com', 'omappapi.com', 'optinmonster.com',
];
const FORBIDDEN_PATHS = /\/(wp-login\.php|wp-admin)(\/|$|\?)/;

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let lastHit = 0;
async function throttle() {
  const wait = lastHit + DELAY_MS - Date.now();
  if (wait > 0) await sleep(wait);
  lastHit = Date.now();
}
const nameFor = (u) => {
  const url = new URL(u);
  let n = url.pathname.replace(/^\/|\/$/g, '').replace(/\//g, '__') || 'home';
  if (url.search) n += '__' + url.search.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '');
  return n.replace(/[^a-z0-9_.-]/gi, '-');
};
const isBlocked = (u) => {
  try { const h = new URL(u).hostname; return BLOCKED_HOSTS.some((b) => h === b || h.endsWith('.' + b)); }
  catch { return false; }
};

for (const d of ['html', 'rendered', ...VIEWPORTS.map((v) => `screenshots/${v.name}`)]) {
  await fs.mkdir(path.join(OUT, d), { recursive: true });
}

const manifest = { captured_at: new Date().toISOString(), delay_ms: DELAY_MS, blocked_hosts: BLOCKED_HOSTS, pages: [] };
let consecutive403 = 0;

// ---- 1. raw HTML for every URL (no JavaScript, so no tracking fires) ----
const api = await pwRequest.newContext({ ignoreHTTPSErrors: false });
for (const item of URLS) {
  const entry = { url: item.url, kind: item.kind, name: nameFor(item.url), screenshot: item.screenshot };
  manifest.pages.push(entry);
  if (FORBIDDEN_PATHS.test(item.url)) { entry.skipped = 'login/admin path'; continue; }
  for (let attempt = 1; attempt <= 2; attempt++) {
    await throttle();
    try {
      const res = await api.get(item.url, { maxRedirects: 5, timeout: 45000 });
      entry.status = res.status();
      entry.final_url = res.url();
      if (FORBIDDEN_PATHS.test(entry.final_url)) { entry.skipped = 'redirected to login/admin'; break; }
      if ((entry.status === 429 || entry.status === 503) && attempt === 1) { await sleep(60000); continue; }
      consecutive403 = entry.status === 403 ? consecutive403 + 1 : 0;
      const body = await res.body();
      const ext = item.kind === 'raw' ? (item.url.endsWith('.txt') ? '.txt' : '.xml') : '.html';
      await fs.writeFile(path.join(OUT, 'html', entry.name + ext), body);
      entry.bytes = body.length;
      entry.content_type = res.headers()['content-type'];
      const t = body.toString('utf8').match(/<title[^>]*>([\s\S]*?)<\/title>/i);
      if (t) entry.title = t[1].trim();
      break;
    } catch (e) {
      entry.error = String(e.message || e).slice(0, 200);
    }
  }
  console.log(`[html] ${entry.status ?? 'ERR'} ${item.url}`);
  if (consecutive403 >= 3) { manifest.aborted = 'three consecutive 403 responses (firewall?)'; break; }
}
await api.dispose();

// ---- 2. rendered DOM + screenshots for template pages ----
if (!manifest.aborted) {
  const browser = await chromium.launch();
  for (const vp of VIEWPORTS) {
    const context = await browser.newContext({
      viewport: { width: vp.width, height: vp.height },
      isMobile: vp.isMobile, hasTouch: vp.hasTouch, deviceScaleFactor: vp.deviceScaleFactor,
      reducedMotion: 'no-preference',
    });
    const blocked = new Set();
    await context.route('**/*', (route) => {
      const u = route.request().url();
      if (isBlocked(u)) { blocked.add(new URL(u).hostname); return route.abort(); }
      return route.continue();
    });
    const page = await context.newPage();
    for (const entry of manifest.pages.filter((p) => p.screenshot && !p.skipped && p.status && p.status < 500)) {
      await throttle();
      const assets = { css: new Set(), js: new Set() };
      const onReq = (r) => {
        const t = r.resourceType();
        if (t === 'stylesheet') assets.css.add(r.url());
        if (t === 'script' && !isBlocked(r.url())) assets.js.add(r.url());
      };
      page.on('request', onReq);
      try {
        await page.goto(entry.url, { waitUntil: 'load', timeout: 60000 });
        await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
        // scroll through the page so AOS animations and lazy images fire, then back to top
        await page.evaluate(async () => {
          const step = Math.max(200, Math.floor(window.innerHeight * 0.8));
          for (let y = 0; y < document.body.scrollHeight; y += step) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 150)); }
          window.scrollTo(0, 0);
        });
        await page.waitForTimeout(1500);
        await page.screenshot({ path: path.join(OUT, 'screenshots', vp.name, entry.name + '.png'), fullPage: true, animations: 'disabled' });
        if (vp.name === '1440') {
          await fs.writeFile(path.join(OUT, 'rendered', entry.name + '.html'), await page.content());
          entry.assets = { css: [...assets.css], js: [...assets.js] };
        }
        (entry.screenshots ??= []).push(vp.name);
        console.log(`[shot ${vp.name}] ${entry.url}`);
      } catch (e) {
        (entry.screenshot_errors ??= {})[vp.name] = String(e.message || e).slice(0, 200);
        console.log(`[shot ${vp.name}] FAILED ${entry.url}: ${e.message}`);
      }
      page.off('request', onReq);
    }
    manifest[`blocked_requests_${vp.name}`] = [...blocked];
    await context.close();
  }
  await browser.close();
}

manifest.finished_at = new Date().toISOString();
await fs.writeFile(path.join(OUT, 'manifest.json'), JSON.stringify(manifest, null, 2));
const ok = manifest.pages.filter((p) => p.status === 200).length;
console.log(`DONE: ${manifest.pages.length} urls, ${ok} HTTP 200, screenshots on ${manifest.pages.filter((p) => p.screenshots?.length === 3).length} pages${manifest.aborted ? ' — ABORTED: ' + manifest.aborted : ''}`);
