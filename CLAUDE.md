# CLAUDE.md - Skoolyst MCQs (mcqs.skoolyst.com)

Notes for Claude (and humans) so the next review/audit does not start from zero.
Read this first, then verify with the commands in **"How to re-check"**. Last updated: 2026-12-10.

## 1. Project at a glance
- Core PHP 8.3 MVC (no Laravel, no framework): `public/index.php` -> `app/Core/Router` -> Middleware -> Controller -> Service -> Model (PDO) -> `View` (own template engine, `{{ }}` auto-escapes).
- Stack rules (owner's decision): Core PHP, PDO, Bootstrap 5.3.3 (CDN), vanilla JS. **No** React/Node runtime/Vite/Tailwind/extra packages in the app. `package.json` exists only to minify CSS/JS.
- Layout: `app/{Core,Controllers,Services,Models,Middleware,Helpers}`, `routes/web.php`, `resources/views/{layouts,components,pages,admin,auth}`, `config/*.php`, `database/migrations/*.sql`, `public/` (web root), `storage/{logs,cache}` (not in git), `tools/build-assets.mjs`.
- Helpers are plain functions loaded by `bootstrap/helpers.php` (no autoload dump needed when adding one).
- DB tables are prefixed `mcq_`. Migrations: drop a `.sql` file in `database/migrations/` and run `php console migrate` (tracked in `mcq_migrations`).
- Production: Hostinger (PHP 8.3, OPcache on, Brotli on). App path: `~/domains/skoolyst.com/public_html/skoolyst_mcqs`. **Never run commands in `~/domains/skoolyst.com/public_html` itself** - that is a different Laravel project.
- Auth: local email+password, Google OAuth, Skoolyst OAuth (`app/Services/{Auth,GoogleAuth,SkoolystAuth}Service.php`).
- Ads come from ads.skoolyst.com (`app/Services/AdService.php`), emails from the same API (`EmailService`).

## 2. Security measures in place (branch `security-hardening`, restored on main in `af8b4c4`)
| Topic | What / where |
|---|---|
| CSRF | `app/Helpers/csrf.php`: `csrf_verify()` needs non-empty string tokens on both sides (empty or array `_csrf` is rejected); `csrf_rotate()` on login/logout. The 23 POST routes are covered by 24 `csrf_verify()` calls in the controllers (checked by reading the code, not by an automated test). |
| Brute force | `app/Helpers/security.php`: 5 failed logins per email or 20 per IP in 15 min -> HTTP 429. Table `mcq_login_attempts` (migration `2026_12_08_100000_...sql`), SHA-256 hashes only, fails open if table missing. Needs `TRUSTED_PROXY_HEADER` only behind Cloudflare/proxy. |
| Login | Constant-time for unknown emails (dummy bcrypt hash), `password_needs_rehash`, password max 128, email/name max 255 (`Validator` `max:` rule). |
| Sessions | `Session.php`: HttpOnly, SameSite=Lax, `Secure` only when `SESSION_SECURE=true` in `.env` (so it MUST be set on production), `use_strict_mode`, `use_only_cookies`, `use_trans_sid=0`; session id regenerated on login/logout. |
| XSS | All `json_encode` inside `<script>` uses `JSON_HEX_TAG\|JSON_HEX_AMP` (JSON-LD in practice/topics/mock-tests views). Ad fallback link only http(s). Admin rich text goes through `sanitize_rich_text()`. No inline `onclick/onsubmit`: use `data-confirm` (handled in `public/assets/js/app.js`). |
| CSP | `send_security_headers()` (called in `public/index.php`): nonce-based policy, `CSP_MODE=report` (default) / `enforce` / `off`. Inline `<script>` tags must carry `nonce="<?= csp_nonce() ?>"`. Allowed hosts: self + cdn.jsdelivr.net. |
| Other headers | HSTS (HTTPS, non-local only, `HSTS_MAX_AGE`), COOP, `Cache-Control: no-store` on dashboard/login/register/mock-test take+result, `X-Powered-By` removed, dotfiles denied in `public/.htaccess`. |
| Ads | `AdController` validates ad id (`^[A-Za-z0-9_-]{1,64}$`) before it reaches the ads API; click URLs are signed. |
| Router | Trailing-slash redirect cannot produce `//host`. |
| Import | Admin MCQ import capped: 2 MB, 500 questions, JSON depth 32. |
| Already good before | Prepared statements everywhere, `password_hash`, open-redirect guard (`safe_next_url`), Host-header-safe URLs (`site_origin`), OAuth `state` (Google + Skoolyst, `hash_equals`), `APP_DEBUG=false` hides errors. |

### Security: still open (needs owner decision)
1. Local sign-up does not verify email (pre-account-hijack risk when the same email later logs in with Google/Skoolyst).
2. "Login with Skoolyst" links existing accounts by email - safe only if skoolyst.com verifies emails / returns `email_verified`.
3. Admin role is stored in the session at login (a demoted admin keeps access until logout).
4. `/ads/impression/{id}` is public (impression inflation) - rate limit at web server if it matters.
5. CSP is still **report-only** on production. Switch `CSP_MODE=enforce` after the browser console shows no `Content-Security-Policy-Report-Only` warnings on home, topic, practice, mock test, login, dashboard.

## 3. Speed measures in place (branch `speed-optimization`)
| Topic | What / where |
|---|---|
| Template compile | `View::cacheFile()` names compiled files by source mtime+size; a template is compiled once (it used to compile on every request). Cache: `storage/cache/views`. |
| Queries | `Subject::allWithCounts` / `TestType::allWithCounts` use grouped sub-queries (the old topics x questions join multiplied rows). Same numbers (verified on random data). |
| Data cache | `app/Helpers/cache.php` (`cache_remember`, `cache_flush`): home payload + counts 5 min, sitemap 1 h, search suggestions 2 min, in `storage/cache/data`. **Off when `APP_DEBUG=true`.** Flushed automatically after any admin POST (`AdminMiddleware`). Only public data may be cached. |
| Assets | `asset()` appends `?v=<mtime>`; `asset_min()` serves `*.min.css/js` only if its first line `/*sk-src:<sha1>*/` matches the source (stale min can never ship). Rebuild: `npm install && npm run build:assets`, commit `public/assets/*.min.*`. Files: style.css, app.js, smart-search.js. |
| Browser cache | `.htaccess`: css/js/woff2 1 year `immutable`, images 30 days, extra gzip types. Brotli is done by the server. |
| Images | `favicon.png` 1.38 MB -> 136 KB; `favicon-32.png`, `favicon-192.png`, `apple-touch-icon.png` used in layouts. |
| Fonts | Bootstrap Icons woff2 is preloaded (URL includes the exact `?dd67030699838ea613ee6dbda90effa6` hash from the 1.11.3 CSS - **update it if the icons version changes**). |
| Ads | cURL timeouts 2 s / 3 s; failure back-off marker 20 s; `ADS_CACHE_TTL=120` recommended. |
| Search | `LIKE` wildcards typed by visitors (`%`, `_`) are escaped. |

### Speed: not done / ideas
- Bootstrap CSS + Icons font still come from jsdelivr (~360 KB). Self-host with a trimmed icon font = bigger win, needs visual check of every page.
- `LIKE '%term%'` full scan on `mcq_questions.question_text`; add FULLTEXT only if search becomes slow.
- Measured 2026-12-08 on production (before the security merge): Brotli on, TTFB ~0.39 s, server load was 35-40 (shared host). PageSpeed/GTmetrix scores: not yet recorded.

## 4. Other features/fixes worth knowing
- `public/llms.txt` (AI-search site map) - static; subjects/topics are DB-driven so only index pages + URL patterns are listed. A dynamic `/llms.txt` route is an option.
- Agent-ready work (branch series `seo-agent-ready-*`, from the owner's 11-item checker list; done step by step, each step waits for the owner's OK). **Step A (branch `seo-agent-ready-a`, not pushed/merged yet):** `public/robots.txt` has `Content-Signal: search=yes, ai-input=yes, ai-train=no` (owner's decision); `public/llms.txt` now also links `/contact` (it already existed on main via `seo-llms-txt`; the checker's 404 was probably production not deployed yet, NOT verified); new public page `/contact` (`resources/views/pages/contact.php`, route `contact`, in sitemap) shows the public email and phone; footer has Contact + mailto/tel links on every page; About links to Contact. **Contact details live in ONE place: `config/seo.php` (`contact_email`, `contact_phone`, `contact_phone_display`, `same_as`)**; to move to `info@skoolyst.com` change only `contact_email` there. Owner decisions: public email `skoolyst@gmail.com`; phone `0334 0673401` is public (owner uses it for both personal and business, may change it later); no address (Organization schema will get `contactPoint` only); `sameAs` = Facebook, Instagram, TikTok (no LinkedIn link given). Do not invent any other contact/social data. Still to do: B (JSON-LD items 1, 9, 10, 11; also remove the layout WebSite `SearchAction`), C (Link header, Markdown on `Accept`, with `Vary: Accept`), D (WebMCP, MCP Server Card: only after the owner's OK; there is no real MCP server). Idea, not started: store the site's own `/search` queries (no IP/user id; privacy policy line needed); Google keywords are only in Search Console.
- **Step B (branch `seo-agent-ready-b`, JSON-LD; not pushed/merged yet):** the site-wide Organization + WebSite graph moved from `layouts/app.php` into `app/Helpers/schema.php` (`site_schema_graph()`, `schema_json()` with `JSON_HEX_TAG|JSON_HEX_AMP`, `page_type_schema()`). The WebSite `SearchAction` is REMOVED (Google dropped the sitelinks search box; `/search` is blocked in robots.txt). Organization now has `email`, `telephone`, `contactPoint` (customer support, PK, English) and `sameAs` (all from `config/seo.php`); NO address (none published, do not invent one). New `AboutPage` and `ContactPage` schema on `/about` and `/contact` (they match the visible page). Existing `Quiz` (topics) and `BreadcrumbList` (breadcrumb component) kept; removed the double `htmlspecialchars()` around URLs inside `json_encode` in topics/show, practice and mock-tests/show. NOT added on purpose: FAQ/Product/Article/Review (nothing like that is visible on the pages). Possible later, needs a look at the data: `acceptedAnswer` inside the topic `Quiz` questions. Verified only in php-wasm (templates compile, helper output); real PHPUnit and Google Rich Results Test NOT run yet.
- **Step C (branch `seo-agent-ready-c`, Link header + Markdown; not pushed/merged yet):** `app/Helpers/discovery.php`. (1) `Link` response header (RFC 8288) on GET/HEAD of public pages via `send_discovery_headers()` in `public/index.php`: `</llms.txt>; rel="describedby"` everywhere, plus `rel="alternate"; type="text/markdown"` on `/` only; private/noindex paths (dashboard, login, register, logout, auth, ads, search, api, mock-test take/result, topic result) get none. (2) Markdown ONLY for the homepage: `PageController::home()` sends `Vary: Accept` always and, when `request_accepts_markdown()` (explicit `text/markdown` that beats HTML in q-value; browsers and `*/*` still get HTML), returns `home_markdown()` with `Content-Type: text/markdown; charset=utf-8`. The Markdown is built from the SAME `$data` as the HTML page (hero text, popular subjects, stats, test types, subjects, how-it-works, footer links, public email/phone from `config/seo.php`); no ads, nothing extra; text is stripped of HTML and Markdown-escaped (`md_text()`). Other pages have no Markdown yet (decision: homepage first; extend only if needed). Do NOT add full-page server/LiteSpeed cache on `/` (CSP nonce per page; Vary: Accept needed). Verified only in php-wasm (25 test cases via a tiny shim, output eyeballed); real PHPUnit (+25 tests in `tests/Seo/AgentDiscoveryTest.php`, expected total 112) and live `curl.exe` NOT run yet.
- Typing practice page `/typing-practice` (`resources/views/pages/typing.php`, `public/assets/js/typing.js`, `public/assets/css/typing.css`). `main` has the redesign from commit `081487a` (level cards, stats bar, progress, result card; styles in `typing.css`). A different, fancier redesign written by Claude in a sandbox (hero, on-screen keyboard, result ring) was never pushed and is not in the repo.
- Production `.env` must have: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://mcqs.skoolyst.com`, `SESSION_SECURE=true`, `ADS_CACHE_TTL=120`; optional `CSP_MODE`, `HSTS_MAX_AGE`, `TRUSTED_PROXY_HEADER`, `CACHE_ENABLED`. `.env` is never committed.
- Hostinger adds its own `content-security-policy: upgrade-insecure-requests` header; it coexists with our report-only policy.
- Typing practice (`/typing-practice`, `resources/views/pages/typing.php`, `public/assets/{js/typing.js,css/typing.css}`): 3 levels, no timer, all client-side. Linked from navbar/footer, in sitemap.
- `Router` answers HEAD like GET (no body) so uptime monitors/crawlers do not get 404 on `/sitemap.xml`. Navbar Login/Register links are `rel="nofollow"` (each page generated its own `?next=` URL, which showed up as ~100 "Blocked by robots.txt" URLs in Search Console).
- Public detail pages (`topicsShow`, `practice`, `subjectsShow`, `mockTestsShow`) cache their DB reads for 5 minutes (`cache_remember(..., false)`: a "not found" result is never cached, so bots cannot fill the cache folder). Admin POSTs flush the cache. Mock-test attempt counts can be up to 5 minutes stale.
- Scoring rules live in `app/Services/ScoringService.php` (pure functions, unit tested); `PageController::practiceSubmit` and `mockTestsSubmit` call it.

## 5. How to re-check (copy/paste)
**On the server** (`cd ~/domains/skoolyst.com/public_html/skoolyst_mcqs`):
```
git log --oneline -5                       # should contain "Restore security-hardening changes"
ls app/Helpers/security.php app/Helpers/cache.php
php console migrate                        # "Nothing to migrate" once mcq_login_attempts exists
ls storage/cache/data | head               # .json files appear after a few page views (needs APP_DEBUG=false)
ls -ld storage storage/cache               # writable (chmod -R 775 storage)
grep -E "^(APP_ENV|APP_DEBUG|APP_URL|SESSION_SECURE|CSP_MODE)" .env
```
**From anywhere:**
```
curl -sI https://mcqs.skoolyst.com/ | grep -iE "strict-transport|content-security|x-powered|cache-control"
curl -sI -H "Accept-Encoding: br, gzip" https://mcqs.skoolyst.com/assets/css/style.min.css | grep -iE "content-encoding|cache-control"
curl -s -o /dev/null -w "TTFB %{time_starttransfer}s total %{time_total}s\n" https://mcqs.skoolyst.com/
curl -s https://mcqs.skoolyst.com/ | grep -o 'style[.a-z]*css?v=[0-9]*'    # expect style.min.css?v=...
```
Expected: HSTS present, `content-security-policy-report-only` present, no `x-powered-by`, `content-encoding: br`, `immutable`.
**Manual:** log in with a wrong password 6 times -> "Too many failed login attempts"; browse key pages with DevTools Console open (no CSP warnings); run PageSpeed Insights (mobile) + securityheaders.com + SSL Labs.

## 6. Working rules for Claude on this repo
- Work on a new branch per task (`security-*`, `speed-*`, `seo-*`...), never commit to `main` directly unless the owner says so; push only when the owner provides/confirms a token. Use a one-off push URL; never store the token in `git config`, files or memory. Tell the owner to revoke tokens that were pasted in chat.
- **Merge conflicts: never "accept current/ours" blindly.** On 2026-12-08 a conflict resolution (`352f968`, `bd35fcb`) kept the old version of every file, so `main` had the security commits in history but none of their changes (`git diff` was empty). After any merge run `git diff <old-main> HEAD --stat` and make sure the intended files changed.
- Edit PHP carefully: there is no PHP in the assistant sandbox by default. Lint with the `php-parser` npm package and run real tests with `@php-wasm/node` (PHP 8.3; run from `node_modules/@php-wasm/node-8-3/asyncify`, pass `emscriptenOptions: { processId: 1 }`, the process does not exit by itself - use `timeout`).
- After editing `public/assets/css/style.css`, `app.js` or `smart-search.js`, run `npm run build:assets` and commit the `.min` files.
- Keep `README`/docs in sync: `SECURITY-HARDENING.md` and `SPEED-OPTIMIZATION.md` have the per-branch details; this file is the index.
- Owner prefers explanations in Roman Urdu, step by step, with exact commands and where to run them (project folder vs root).

## 7. Testing (added 2026-12-09, see `tests/README.md`)
What exists: 78 PHPUnit tests (+3 in `tests/Seo/AgentReadyFilesTest.php` from step A, real PHPUnit OK on the owner's PC, 81 tests; step B adds 6 in `tests/Seo/SiteSchemaTest.php`, not run with real PHPUnit yet; scoring, CSRF, cache, `asset_min`, login throttle, `AuthService`, Router; SQLite in memory, no MySQL), a Playwright mobile smoke test (`tests/e2e`, own `package.json`, never on the server), a dependency-free Node load script (`tests/load/run-load.mjs`; XAMPP's `ab.exe` has no HTTPS support, so Apache Bench is not used) and a manual phone checklist (`tests/MOBILE-CHECKLIST.md`).
- Run locally only: `composer install` then `.\vendor\bin\phpunit`. The server uses `--no-dev`, so PHPUnit is not there. In the assistant sandbox the suite was run in php-wasm (PHP 8.3) with a small PHPUnit-compatible runner (71/71 at the time); real PHPUnit on the owner's PC, 2026-12-10, after the helper renames: OK (78 tests, 133 assertions); real PHPUnit has `failOnWarning` on, so the owner's first run may show warnings to fix.
- Not covered yet: `AuthController::login` end to end, mock test submit endpoint (HTTP + DB), trailing-slash 301 (it `exit`s). Mobile script was validated against a fake local site only; the first run against the live site may report real layout problems.
- Load test: run from the owner's PC (not the server), start with `--max 25`, off-peak, hPanel graphs open. First run (2026-12-09, live site, before the page cache above): `/`, `/typing-practice`, `/sitemap.xml` were fine at 25 users (about 45-50 req/s, p95 about 1.1-1.4 s, 0 errors). Every DB-backed page (`/topics/x`, `/practice/x`, `/subjects/x`, `/mock-tests/x`) was fine at 5 users but returned **HTTP 500 for 26-38% of requests at 10 concurrent users**, while hPanel CPU/RAM barely moved. So the limit is probably not CPU/RAM but something per-connection (MySQL `max_user_connections`, entry/PHP process limit) or an uncaught exception under concurrency. Root cause NOT confirmed: read `storage/logs/app-YYYY-MM-DD.log` on the server for the load-test time window. The page cache should remove most DB connections for these pages; re-run `node tests/load/run-load.mjs --max 25` after deploying it and record the numbers here.
- Re-check: `.\vendor\bin\phpunit` (expect all green), `cd tests/e2e; node mobile-check.mjs` (expect "Hard problems: 0").
- Load test findings (2026-12-09, server log): all 121 errors were `SQLSTATE[HY000] [2002] Operation not permitted` from `Database.php` (`PDO->__construct()`), only between 16:06 and 16:08 (the load test); none outside it. A single connection works with both `127.0.0.1` and `localhost`, so credentials are fine: the failure is only under concurrent connections (probably a hosting/TCP connection limit; not confirmed). Server `.env` `DB_HOST` was changed from `127.0.0.1` to `localhost` (unix socket) by the owner, backup in `.env.bak` on the server (never commit `.env`).
- Load test after page cache + `DB_HOST=localhost` (2026-12-10, live site, `--max 25`): no HTTP 500 any more. `/` 25 users 0 errors (p95 1.3 s); `/mock-tests/x` 25 users 0 errors (p95 2.0 s); `/typing-practice` 10 users OK, p95 5.4 s at 25; `/sitemap.xml` 25 users 0 errors but p95 4.4 s; `/topics/x` 4 `error` (connection dropped, no HTTP status) at 5 users; `/practice/x` and `/subjects/x` 1 `error` each and p95 above 5 s at 10 users. Nothing new in the app log for this run, so those failures did not reach PHP: probably the hosting's PHP worker/entry-process limit, which also explains the slow no-DB pages. Check hPanel resource usage (entry processes / I/O) and, if it is hit, a plan upgrade or hosting support will help more than code.
- DB outage handling (branch `speed-db-connect`): `Database::connectWithRetry()` retries connection-level errors (MySQL 2002, 2003, 2006, 2013, 1040, 1203, 1226) up to 3 times with 150 ms/300 ms pauses plus jitter and a 5 s connect timeout; wrong password/unknown DB (1045/1049) are not retried. When it gives up it throws `DatabaseUnavailableException`; `ErrorHandler` answers that with **503 + `Retry-After: 5` + `Cache-Control: no-store`** and the standalone page `resources/views/errors/503.php` (no layout, no DB), and logs a single line without stack trace. Other exceptions still give the normal 500 page. Tests: `tests/Core/DatabaseRetryTest.php`.
- Do NOT add full-page LiteSpeed cache (LSCache) to public pages without solving the CSP nonce first: every page embeds a fresh `csp_nonce()`, a cached page would carry an old nonce and its inline scripts would be blocked.
- PHPUnit gotcha: never name a helper in a test class like a PHPUnit method (`run`, `fail`, `count`, `name`, `status`, `assert*`, `markTest*`): `TestCase`/`Assert` mark many of them `final`, so real PHPUnit dies with "Cannot override final method" while the php-wasm shim in the sandbox does not notice. Fixed so far: `RouterTest::run` -> `dispatchAndCapture`, `SecurityTest::fail` -> `recordFailedLogins`.
- The 3 lines `login throttle unavailable: ... no such table: mcq_login_attempts` printed during `phpunit` are expected: those tests check that the login throttle fails open when its table is missing; they are not failures.
