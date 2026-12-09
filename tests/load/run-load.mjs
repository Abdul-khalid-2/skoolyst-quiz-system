// Gentle load test in plain Node (no packages, https works). Runs on YOUR PC, never on the server.
//
//   node tests/load/run-load.mjs --max 25             # first run: 5 -> 25 concurrent users
//   node tests/load/run-load.mjs                      # 5 -> 100 users
//   node tests/load/run-load.mjs http://localhost/skoolyst-mcqs/public --max 25   # your local copy
//
// Options: --max <n> highest concurrency (default 100) | --stages 5,10,25 | --pause <sec> (default 8)
//          --urls /,/typing-practice,/topics/x
//
// Each "user" repeatedly GETs the page (HTTP keep-alive, gzip, like a browser) until the stage's request
// budget (10 per user, at least 100) is used up. Read-only GET requests: no login, no form posts.
// It stops by itself when the server starts failing (>2% errors) or p95 passes 5 s, so a weak shared
// host is not pushed over the edge.

import http from 'node:http';
import https from 'node:https';

const args = process.argv.slice(2);
const opt = (name, def) => { const i = args.indexOf('--' + name); return i >= 0 ? args[i + 1] : def; };
const BASE = (args.find((a) => /^https?:\/\//.test(a)) || 'https://mcqs.skoolyst.com').replace(/\/+$/, '');
const MAX = Number(opt('max', 100));
const STAGES = opt('stages', '5,10,25,50,100').split(',').map(Number).filter((c) => c > 0 && c <= MAX);
const PAUSE = Number(opt('pause', 8));
const TIMEOUT_MS = 30000;
const sleep = (s) => new Promise((r) => setTimeout(r, s * 1000));

const base = new URL(BASE);
const lib = base.protocol === 'https:' ? https : http;
const prefix = base.pathname.replace(/\/+$/, '');

function hit(agent, urlPath) {
  return new Promise((resolve) => {
    const t0 = performance.now();
    const done = (ok, status) => resolve({ ok, status, ms: performance.now() - t0 });
    const req = lib.request({
      hostname: base.hostname, port: base.port || undefined, path: prefix + urlPath, method: 'GET', agent, timeout: TIMEOUT_MS,
      headers: { 'accept-encoding': 'gzip', accept: 'text/html,application/xml', 'user-agent': 'skoolyst-loadtest/1.0' },
    }, (res) => {
      res.on('data', () => {});
      res.on('end', () => done(res.statusCode >= 200 && res.statusCode < 300, res.statusCode));
      res.on('error', () => done(false, 'error'));
    });
    req.on('timeout', () => { req.destroy(); done(false, 'timeout'); });
    req.on('error', () => done(false, 'error'));
    req.end();
  });
}

async function runStage(urlPath, c) {
  const n = Math.max(100, c * 10);
  const agent = new lib.Agent({ keepAlive: true, maxSockets: c });
  const times = [], statuses = {};
  let started = 0, errors = 0;
  const t0 = performance.now();
  await Promise.all(Array.from({ length: c }, async () => {
    while (started < n) {
      started++;
      const r = await hit(agent, urlPath);
      times.push(r.ms);
      if (!r.ok) { errors++; statuses[r.status] = (statuses[r.status] || 0) + 1; }
    }
  }));
  const secs = (performance.now() - t0) / 1000;
  agent.destroy();
  times.sort((a, b) => a - b);
  const pct = (p) => Math.round(times[Math.min(times.length - 1, Math.floor(times.length * p))]);
  return { n, c, errors, statuses, rps: n / secs, mean: times.reduce((a, b) => a + b, 0) / times.length, p50: pct(0.5), p95: pct(0.95), max: Math.round(times[times.length - 1]) };
}

async function pickUrls() {
  if (opt('urls')) return opt('urls').split(',').map((u) => u.trim());
  const urls = ['/', '/typing-practice', '/sitemap.xml'];
  try {
    const xml = await (await fetch(BASE + '/sitemap.xml')).text();
    const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => new URL(m[1].trim()).pathname);
    for (const re of [/\/topics\/[^/]+$/, /\/practice\/[^/]+$/, /\/subjects\/[^/]+$/, /\/mock-tests\/[^/]+$/]) {
      const hitPath = locs.find((p) => re.test(p));
      if (hitPath) urls.push(hitPath.startsWith(prefix) ? hitPath.slice(prefix.length) : hitPath);
    }
  } catch (e) { console.warn('! sitemap not readable, using the 3 basic pages:', e.message); }
  return urls;
}

const urls = await pickUrls();
console.log(`Base ${BASE}\nPages: ${urls.join('  ')}\nStages (concurrent users): ${STAGES.join(', ')}  | pause ${PAUSE}s\n`);

const summary = [];
for (const url of urls) {
  console.log(`== ${url}`);
  console.log('users  requests  req/s   mean ms   p50   p95   max   errors');
  let safe = 0, stopped = '';
  for (const c of STAGES) {
    const r = await runStage(url, c);
    const why = r.errors ? '  ' + JSON.stringify(r.statuses) : '';
    console.log(`${String(c).padStart(5)}  ${String(r.n).padStart(8)}  ${r.rps.toFixed(1).padStart(6)}  ${r.mean.toFixed(0).padStart(8)}  ${String(r.p50).padStart(4)}  ${String(r.p95).padStart(4)}  ${String(r.max).padStart(5)}  ${r.errors}${why}`);
    if (r.errors === 0 && r.p95 <= 1500) safe = c;
    if (r.errors / r.n > 0.02) { stopped = `more than 2% errors at ${c} users`; break; }
    if (r.p95 > 5000) { stopped = `p95 above 5 s at ${c} users`; break; }
    if (c !== STAGES[STAGES.length - 1]) await sleep(PAUSE);
  }
  if (stopped) console.log(`   stopped early: ${stopped}`);
  summary.push({ url, safe, stopped });
  console.log('');
  await sleep(PAUSE);
}

console.log('Summary (highest users with 0 errors and p95 <= 1.5 s):');
for (const s of summary) console.log(`  ${s.url.padEnd(44)} ${s.safe ? s.safe + ' users' : 'below ' + STAGES[0] + ' users'}${s.stopped ? '  (' + s.stopped + ')' : ''}`);
