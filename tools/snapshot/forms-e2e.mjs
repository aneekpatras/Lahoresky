// End-to-end check of the lead forms in a real browser (CSRF cookie -> header, JSON shape, redirect).
// Run only against a server whose webhooks/queue are disabled (see PROGRESS.md, Step 5).
import { chromium } from 'playwright';
const base = process.argv[2];
const browser = await chromium.launch();
const page = await browser.newPage();
const result = {};
await page.route(/google|facebook|tawk|gstatic|doubleclick|youtube/, (r) => r.abort());
// the dev server answers one request at a time: skip images/media/fonts so the POST is not queued behind them
await page.route('**/*', (r) => (['image', 'media', 'font'].includes(r.request().resourceType()) ? r.abort() : r.continue()));
page.setDefaultTimeout(90000);
await page.goto(base + '/contact-us/', { waitUntil: 'load', timeout: 180000 });
await page.fill('form#footer-form >> nth=0 >> [name=name]', 'E2E Visitor');
await page.fill('form#footer-form >> nth=0 >> [name=email]', 'e2e@example.test');
await page.fill('form#footer-form >> nth=0 >> [name=phone]', '5550100');
await page.fill('form#footer-form >> nth=0 >> [name=message]', 'End-to-end test');
const [resp] = await Promise.all([
  page.waitForResponse((r) => r.url().endsWith('/leads/submit')),
  // the "Schedule a visit" popup opens on load and covers the page: submit through the form's own submit event
  page.locator('form#footer-form').first().evaluate((f) => f.requestSubmit()),
]);
result.status = resp.status();
result.body = await resp.json().catch(() => "(page already redirected)");
await page.waitForURL(/thank-you/, { timeout: 15000 }).then(() => (result.landed = page.url())).catch(() => (result.landed = page.url()));
console.log(JSON.stringify(result));
await browser.close();
