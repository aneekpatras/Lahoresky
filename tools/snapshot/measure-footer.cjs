// Render the saved live HTML (assets served from the local copies) and the local page; print footer block heights.
const { chromium } = require('playwright');
const fs = require('fs');
const [name, slug] = process.argv.slice(2);
(async () => {
  const b = await chromium.launch();
  const measure = async (setup) => {
    const ctx = await b.newContext({ viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 });
    await ctx.route('**/*', async (r) => {
      const u = new URL(r.request().url());
      if (u.pathname === '/__ref__') return r.fallback();
      if (u.hostname === 'lahoresky.com.pk') {
        const res = await r.fetch({ url: 'http://127.0.0.1:8000' + u.pathname + u.search }).catch(() => null);
        return res ? r.fulfill({ response: res }) : r.abort();
      }
      if (/googletagmanager|facebook|tawk|ipify|ipapi/.test(u.hostname)) return r.abort();
      return r.continue();
    });
    const p = await ctx.newPage();
    await setup(p);
    await p.waitForTimeout(2000);
    const out = await p.evaluate(() => [...document.querySelectorAll('footer .col-lg-4, footer .col-12, footer .powered, footer')]
      .map((e) => `${e.tagName.toLowerCase()}.${String(e.className).trim().split(/\s+/).slice(0, 2).join('.')} h=${e.getBoundingClientRect().height.toFixed(1)}`));
    await ctx.close();
    return out;
  };
  const live = await measure(async (p) => {
    await p.route('https://lahoresky.com.pk/__ref__', (r) => r.fulfill({ contentType: 'text/html', body: fs.readFileSync(`reference/html/${name}.html`, 'utf8') }));
    await p.goto('https://lahoresky.com.pk/__ref__', { waitUntil: 'load' });
  });
  const local = await measure(async (p) => p.goto(`http://127.0.0.1:8000/${slug}/`, { waitUntil: 'load' }));
  for (let i = 0; i < Math.max(live.length, local.length); i++) if (live[i] !== local[i]) console.log('live:', live[i], ' | local:', local[i]);
  await b.close();
})();
