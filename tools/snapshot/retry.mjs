// Retry failed reference screenshots once each (120 s timeout), same settings as capture.mjs.
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
const JOBS = [['768', 'lahore-sky-project'], ['768', 'thank-you'], ['768', 'studio-and-1-bedroom-apartments'], ['768', 'food-court'],
  ['768', 'dfo-mall'], ['768', 'residential-appartments'], ['768', 'hotel-appartments'],
  ['1440', 'lahore-sky-project'], ['1440', 'why-choose-us'], ['1440', 'thank-you']];
const VPS = { 768: [768, 1024, true], 1440: [1440, 900, false] };
const BLOCKED = ['googletagmanager.com', 'google-analytics.com', 'analytics.google.com', 'doubleclick.net', 'googleadservices.com',
  'googlesyndication.com', 'facebook.net', 'facebook.com', 'ipify.org', 'ipapi.co', 'clarity.ms', 'hotjar.com', 'omappapi.com', 'optinmonster.com'];
const isBlocked = (u) => { try { const h = new URL(u).hostname; return BLOCKED.some((b) => h === b || h.endsWith('.' + b)); } catch { return false; } };
const browser = await chromium.launch(); const results = [];
for (const [vp, slug] of JOBS) {
  const [w, h, mob] = VPS[vp]; const url = `https://lahoresky.com.pk/${slug}/`;
  const ctx = await browser.newContext({ viewport: { width: w, height: h }, isMobile: mob, hasTouch: mob });
  await ctx.route('**/*', (r) => (isBlocked(r.request().url()) ? r.abort() : r.continue()));
  const page = await ctx.newPage(); const t = Date.now();
  try {
    await page.goto(url, { waitUntil: 'load', timeout: 120000 });
    await page.evaluate(async () => { const st = Math.max(200, innerHeight * 0.8); for (let y = 0; y < document.body.scrollHeight; y += st) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 150)); } scrollTo(0, 0); });
    await page.waitForTimeout(1500);
    await page.screenshot({ path: `reference/screenshots/${vp}/${slug}.png`, fullPage: true });
    results.push({ vp, slug, ok: true, seconds: Math.round((Date.now() - t) / 1000) });
  } catch (e) { results.push({ vp, slug, ok: false, error: e.message.split('\n')[0] }); }
  await ctx.close(); console.log(JSON.stringify(results.at(-1)));
  await new Promise((r) => setTimeout(r, 3000));
}
await browser.close();
await fs.writeFile('reference/retry-results.json', JSON.stringify(results, null, 2));
