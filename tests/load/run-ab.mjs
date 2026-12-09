// Gentle load test with Apache Bench (ab). Runs on YOUR PC, never on the server.
//
//   node tests/load/run-ab.mjs                        # live site, 5 -> 100 concurrent users
//   node tests/load/run-ab.mjs https://mcqs.skoolyst.com --max 25      # smaller first run
//   node tests/load/run-ab.mjs --ab "B:\xampp-8.2\apache\bin\ab.exe"   # XAMPP ships ab.exe
//   node tests/load/run-ab.mjs http://localhost/skoolyst-mcqs/public   # your local copy
//
// Options: --max <n> highest concurrency (default 100) | --stages 5,10,25 | --pause <sec> between runs (default 8)
//          --urls /,/typing-practice,/topics/x | --ab <path to ab>
//
// Read-only GET requests only (no login, no form posts). It stops by itself when the server starts
// failing (>2% errors) or p95 passes 5 s, so a weak shared host is not hammered into the ground.

import { spawnSync } from 'node:child_process';

const args = process.argv.slice(2);
const opt = (name, def) => { const i = args.indexOf('--' + name); return i >= 0 ? args[i + 1] : def; };
const BASE = (args.find((a) => /^https?:\/\//.test(a)) || 'https://mcqs.skoolyst.com').replace(/\/+$/, '');
const AB = opt('ab', 'ab');
const MAX = Number(opt('max', 100));
const STAGES = (opt('stages', '5,10,25,50,100')).split(',').map(Number).filter((c) => c > 0 && c <= MAX);
const PAUSE = Number(opt('pause', 8));
const sleep = (s) => new Promise((r) => setTimeout(r, s * 1000));

async function pickUrls() {
  if (opt('urls')) return opt('urls').split(',').map((u) => u.trim());
  const urls = ['/', '/typing-practice', '/sitemap.xml'];
  try {
    const xml = await (await fetch(BASE + '/sitemap.xml')).text();
    const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => new URL(m[1].trim()).pathname);
    for (const re of [/^\/topics\/[^/]+$/, /^\/practice\/[^/]+$/, /^\/subjects\/[^/]+$/, /^\/mock-tests\/[^/]+$/]) {
      const hit = locs.find((p) => re.test(p));
      if (hit) urls.push(hit);
    }
  } catch (e) { console.warn('! sitemap not readable, using the 3 basic pages:', e.message); }
  return urls;
}

function runAb(url, c) {
  const n = Math.max(100, c * 10);
  const r = spawnSync(AB, ['-k', '-q', '-s', '30', '-n', String(n), '-c', String(c), '-H', 'Accept-Encoding: gzip', BASE + url], { encoding: 'utf8', timeout: 180000 });
  if (r.error) throw new Error(`Could not run "${AB}": ${r.error.message}. Use --ab with the full path to ab.exe`);
  const out = (r.stdout || '') + (r.stderr || '');
  const num = (re) => { const m = out.match(re); return m ? Number(m[1]) : NaN; };
  return {
    n, c,
    complete: num(/Complete requests:\s+(\d+)/),
    failed: num(/Failed requests:\s+(\d+)/),
    non2xx: num(/Non-2xx responses:\s+(\d+)/) || 0,
    rps: num(/Requests per second:\s+([\d.]+)/),
    mean: num(/Time per request:\s+([\d.]+) \[ms\] \(mean\)\s*$/m),
    p50: num(/^\s*50%\s+(\d+)/m), p95: num(/^\s*95%\s+(\d+)/m), max: num(/^\s*100%\s+(\d+)/m),
    raw: out,
  };
}

const urls = await pickUrls();
console.log(`Base ${BASE}\nUsing: ${AB}\nPages: ${urls.join('  ')}\nStages (concurrent users): ${STAGES.join(', ')}  | pause ${PAUSE}s\n`);

const summary = [];
for (const url of urls) {
  console.log(`== ${url}`);
  console.log('users  requests  req/s   mean ms   p50   p95   max   errors');
  let safe = 0, stopped = '';
  for (const c of STAGES) {
    const r = runAb(url, c);
    if (!Number.isFinite(r.rps)) { console.log(`${String(c).padStart(5)}  ab gave no result:\n${r.raw.slice(0, 400)}`); stopped = 'ab failed'; break; }
    const errors = (r.failed || 0) + r.non2xx;
    console.log(`${String(c).padStart(5)}  ${String(r.n).padStart(8)}  ${r.rps.toFixed(1).padStart(6)}  ${r.mean.toFixed(0).padStart(8)}  ${String(r.p50).padStart(4)}  ${String(r.p95).padStart(4)}  ${String(r.max).padStart(5)}  ${errors}`);
    if (errors === 0 && r.p95 <= 1500) safe = c;
    if (errors / r.n > 0.02) { stopped = `more than 2% errors at ${c} users`; break; }
    if (r.p95 > 5000) { stopped = `p95 above 5 s at ${c} users`; break; }
    if (c !== STAGES[STAGES.length - 1]) await sleep(PAUSE);
  }
  if (stopped) console.log(`   stopped early: ${stopped}`);
  summary.push({ url, safe, stopped });
  console.log('');
  await sleep(PAUSE);
}

console.log('Summary (highest users with 0 errors and p95 <= 1.5 s):');
for (const s of summary) console.log(`  ${s.url.padEnd(32)} ${s.safe ? s.safe + ' users' : 'below ' + STAGES[0] + ' users'}${s.stopped ? '  (' + s.stopped + ')' : ''}`);
