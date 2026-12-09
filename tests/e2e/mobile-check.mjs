// Mobile smoke test for Skoolyst MCQs (Playwright, real Chromium with phone viewports).
//
//   cd tests/e2e && npm install && npx playwright install chromium
//   node mobile-check.mjs                              # live site
//   node mobile-check.mjs http://localhost/skoolyst-mcqs/public    # local XAMPP
//
// It reads <base>/sitemap.xml, picks one page of each kind, opens each on 3 phone sizes and checks:
// HTTP status, horizontal overflow, console/CSP errors, failed requests, missing viewport tag,
// tiny text, tiny tap targets, plus 2 interactions (navbar menu, typing practice).
// Screenshots + report.json + report.md go to ./output. Exit code 1 when a hard check fails.
// Read-only: it never logs in or submits anything. Be gentle with shared hosting: pages run one by one.

import { chromium, devices } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const BASE = (process.argv[2] || 'https://mcqs.skoolyst.com').replace(/\/+$/, '');
const OUT = path.resolve('output');
const DEVICES = [
  { name: 'iPhone-SE', opts: devices['iPhone SE'] },
  { name: 'Pixel-7', opts: devices['Pixel 7'] },
  { name: 'Small-Android-360', opts: { viewport: { width: 360, height: 640 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, userAgent: devices['Pixel 7'].userAgent } },
];
const STATIC_PAGES = ['/', '/typing-practice', '/about', '/login'];
const KINDS = [/\/subjects\/[^/]+$/, /\/test-types\/[^/]+$/, /\/topics\/[^/]+$/, /\/practice\/[^/]+$/, /\/mock-tests\/[^/]+$/];

const slug = (u) => (new URL(u, BASE).pathname.replace(/\W+/g, '_').replace(/^_|_$/g, '') || 'home');
const fix = (u) => (u.startsWith('http') ? u.replace(/^https?:\/\/[^/]+/, BASE) : BASE + u);

async function pickPages() {
  const pages = new Set(STATIC_PAGES.map(fix));
  try {
    const xml = await (await fetch(BASE + '/sitemap.xml')).text();
    const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => fix(m[1].trim()));
    for (const re of KINDS) {
      const hit = locs.find((l) => re.test(new URL(l).pathname));
      if (hit) pages.add(hit);
    }
  } catch (e) {
    console.warn('! could not read sitemap.xml, using static pages only:', e.message);
  }
  return [...pages];
}

async function inspect(page) {
  return page.evaluate(() => {
    const vw = document.documentElement.clientWidth;
    const label = (el) => el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : '');
    const visible = (el) => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' && s.opacity !== '0'; };

    const overflowBy = document.documentElement.scrollWidth - document.documentElement.clientWidth;
    const offenders = [];
    if (overflowBy > 1) {
      for (const el of document.body.querySelectorAll('*')) {
        const r = el.getBoundingClientRect();
        if (r.width > 0 && r.right > vw + 1 && visible(el)) { offenders.push(label(el) + ' (right=' + Math.round(r.right) + ')'); if (offenders.length >= 3) break; }
      }
    }
    const tiny = [];
    for (const el of document.querySelectorAll('a[href], button, input:not([type=hidden]), select, [role=button]')) {
      if (!visible(el)) continue;
      const r = el.getBoundingClientRect();
      if (Math.min(r.width, r.height) < 24 && !(el.tagName === 'A' && el.closest('p, li, td, span.small'))) tiny.push(label(el) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
    }
    const small = [];
    for (const el of document.body.querySelectorAll('*')) {
      if (![...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim())) continue;
      if (!visible(el)) continue;
      if (parseFloat(getComputedStyle(el).fontSize) < 12) small.push(label(el));
    }
    return {
      viewportTag: !!document.querySelector('meta[name=viewport]'),
      overflowBy, offenders,
      tinyTargets: tiny.length, tinyExamples: tiny.slice(0, 3),
      smallText: small.length, smallExamples: [...new Set(small)].slice(0, 3),
      title: document.title, h1: document.querySelectorAll('h1').length,
    };
  });
}

async function checkPage(browser, dev, url) {
  const ctx = await browser.newContext(dev.opts);
  const page = await ctx.newPage();
  const problems = [], warnings = [];
  page.on('console', (m) => {
    const t = m.text();
    if (m.type() === 'error' || /content security policy/i.test(t)) problems.push('console: ' + t.slice(0, 160));
  });
  page.on('pageerror', (e) => problems.push('js error: ' + e.message.slice(0, 160)));
  page.on('requestfailed', (r) => warnings.push('request failed: ' + r.url().slice(0, 100)));
  page.on('response', (r) => { if (r.status() >= 400 && r.url() !== url && !/favicon/.test(r.url())) warnings.push(r.status() + ' ' + r.url().slice(0, 100)); });

  const t0 = Date.now();
  let status = 0;
  try { status = (await page.goto(url, { waitUntil: 'load', timeout: 30000 }))?.status() ?? 0; }
  catch (e) { problems.push('navigation failed: ' + e.message.slice(0, 120)); }
  const ms = Date.now() - t0;
  await page.waitForTimeout(400);

  let m = {};
  if (status) {
    m = await inspect(page);
    if (status >= 400) problems.push('HTTP ' + status);
    if (!m.viewportTag) problems.push('no <meta name="viewport">');
    if (m.overflowBy > 1) problems.push('horizontal scroll +' + m.overflowBy + 'px: ' + m.offenders.join(', '));
    if (m.h1 !== 1) warnings.push('h1 count = ' + m.h1);
    if (m.tinyTargets) warnings.push(m.tinyTargets + ' tap target(s) < 24px: ' + m.tinyExamples.join(', '));
    if (m.smallText) warnings.push(m.smallText + ' text element(s) < 12px: ' + m.smallExamples.join(', '));
    const dir = path.join(OUT, dev.name); fs.mkdirSync(dir, { recursive: true });
    await page.screenshot({ path: path.join(dir, slug(url) + '.png'), fullPage: true });
  }
  await ctx.close();
  return { device: dev.name, url, status, ms, problems, warnings };
}

async function flowNavbar(browser, dev) {
  const ctx = await browser.newContext(dev.opts); const page = await ctx.newPage();
  const r = { device: dev.name, flow: 'navbar menu opens', ok: true, note: '' };
  try {
    await page.goto(BASE + '/', { waitUntil: 'load', timeout: 30000 });
    const toggler = page.locator('.navbar-toggler:visible').first();
    if (!(await toggler.count())) { r.note = 'no visible toggler (skipped)'; }
    else {
      await toggler.tap();
      await page.locator('.navbar-collapse.show').waitFor({ timeout: 3000 });
      const links = await page.locator('.navbar-collapse.show a:visible').count();
      r.ok = links >= 3; r.note = links + ' links visible';
    }
  } catch (e) { r.ok = false; r.note = e.message.slice(0, 120); }
  await ctx.close(); return r;
}

async function flowTyping(browser, dev) {
  const ctx = await browser.newContext(dev.opts); const page = await ctx.newPage();
  const r = { device: dev.name, flow: 'typing practice finishes (all 3 levels)', ok: true, note: '' };
  try {
    await page.goto(BASE + '/typing-practice', { waitUntil: 'load', timeout: 30000 });
    for (const level of ['basic', 'medium', 'advanced']) {
      await page.locator(`[data-level="${level}"]`).tap();
      const text = await page.locator('#skTypingText span').evaluateAll((s) => s.map((x) => x.textContent).join(''));
      await page.locator('#skTypingBox').tap();
      await page.keyboard.type(text, { delay: 5 });
      await page.locator('#skTypingResult').waitFor({ state: 'visible', timeout: 5000 });
      const acc = (await page.locator('#skTypingAccuracy').textContent()).trim();
      if (acc !== '100%') { r.ok = false; r.note += `${level}: accuracy ${acc}; `; }
      await page.locator('#skTypingAgain').tap();
    }
    r.note ||= 'basic, medium, advanced done with 100%';
  } catch (e) { r.ok = false; r.note = e.message.slice(0, 140); }
  await ctx.close(); return r;
}

const browser = await chromium.launch();
fs.mkdirSync(OUT, { recursive: true });
const pages = await pickPages();
console.log(`Base: ${BASE}\nPages (${pages.length}):\n  ` + pages.join('\n  ') + '\n');

const results = [], flows = [];
for (const dev of DEVICES) {
  for (const url of pages) {
    const r = await checkPage(browser, dev, url);
    results.push(r);
    const flag = r.problems.length ? 'FAIL' : r.warnings.length ? 'warn' : 'ok  ';
    console.log(`${flag} ${dev.name.padEnd(18)} ${String(r.status).padEnd(4)} ${String(r.ms).padStart(5)}ms ${new URL(url).pathname}`);
    for (const p of r.problems) console.log('       ✗ ' + p);
    for (const w of r.warnings) console.log('       · ' + w);
  }
  flows.push(await flowNavbar(browser, dev), await flowTyping(browser, dev));
}
await browser.close();

console.log('\nFlows:');
for (const f of flows) console.log(`${f.ok ? 'ok  ' : 'FAIL'} ${f.device.padEnd(18)} ${f.flow} - ${f.note}`);

const hard = results.reduce((n, r) => n + r.problems.length, 0) + flows.filter((f) => !f.ok).length;
const warn = results.reduce((n, r) => n + r.warnings.length, 0);
fs.writeFileSync(path.join(OUT, 'report.json'), JSON.stringify({ base: BASE, date: new Date().toISOString(), results, flows }, null, 2));
const md = ['# Mobile check', `Base: ${BASE}`, `Hard problems: ${hard}, warnings: ${warn}`, '',
  '| Device | Page | Status | ms | Problems | Warnings |', '|---|---|---|---|---|---|',
  ...results.map((r) => `| ${r.device} | ${new URL(r.url).pathname} | ${r.status} | ${r.ms} | ${r.problems.join('; ') || '-'} | ${r.warnings.length || '-'} |`),
  '', '| Device | Flow | Result |', '|---|---|---|', ...flows.map((f) => `| ${f.device} | ${f.flow} | ${f.ok ? 'ok' : 'FAIL'} - ${f.note} |`)].join('\n');
fs.writeFileSync(path.join(OUT, 'report.md'), md + '\n');
console.log(`\nHard problems: ${hard} | warnings: ${warn} | screenshots + report in ${OUT}`);
process.exit(hard ? 1 : 0);
