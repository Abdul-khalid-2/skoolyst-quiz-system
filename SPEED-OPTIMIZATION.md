# Speed optimization (December 2026)

## What changed in the code
| Area | Change |
|---|---|
| Views | `View::render` compiled every template on every request just to name its cache file. Now a template is compiled once and reused until it changes. |
| Database | `Subject::allWithCounts` joined topics x questions (rows multiplied per subject). Now two small grouped sub-queries; `TestType::allWithCounts` likewise. Results are identical (verified on random data). |
| Data cache | `storage/cache/data` file cache: home page data and subject/test-type counts (5 min), sitemap (1 h), search suggestions (2 min). Cleared automatically after any admin POST. Off when `APP_DEBUG=true`. |
| Search | Typed `%` and `_` are now literal (they used to act as wildcards); suggestions are cached per term. |
| Images | `favicon.png` 1.38 MB -> 136 KB, plus `favicon-32.png`, `favicon-192.png`, `apple-touch-icon.png`; layouts load the small icons. |
| CSS/JS | `asset()` adds `?v=<file time>`; `asset_min()` serves `*.min.css/js` (18-46 % smaller) only while they match the source. `npm run build:assets` rebuilds them. |
| Browser cache | CSS/JS/fonts cached 1 year (`immutable`), images 30 days, more types gzip-compressed. |
| Ads | Ads server calls time out after 2 s / 3 s (was 10 s / 20 s) and a failure is remembered for 20 s so one slow ads server cannot stall every page. |
| Icons font | Bootstrap Icons font is preloaded (it was only discovered after the CSS finished loading). |

## After every CSS/JS edit
```
npm install        # first time only
npm run build:assets
git add public/assets && git commit
```
(Forgetting is safe: the readable source is served until the minified copy is rebuilt.)

## Server checklist (Hostinger)
1. `storage/` must be writable: `chmod -R 775 storage`.
2. `.env` (production): `APP_DEBUG=false`, `ADS_CACHE_TTL=120`; leave `CACHE_ENABLED` empty.
3. OPcache is already on (PHP 8.3, 196 MB) - nothing to do.
4. `composer install --no-dev --optimize-autoloader` on the server after each deploy.
5. Verify (replace the domain if needed):
```
curl -sI -H "Accept-Encoding: br, gzip" https://mcqs.skoolyst.com/assets/css/style.min.css | grep -iE "content-encoding|cache-control|expires"
curl -s -o /dev/null -w "TTFB %{time_starttransfer}s  total %{time_total}s\n" https://mcqs.skoolyst.com/
```
6. Test: PageSpeed Insights (mobile), GTmetrix, and Search Console -> Core Web Vitals.

## Not done (needs a decision)
- Bootstrap + Bootstrap Icons still load from jsdelivr (~230 KB CSS, 130 KB icon font). Self-hosting with a trimmed icon font would save more but needs visual testing of every page.
- `LIKE '%term%'` search scans the questions table; fine for thousands of rows, add a FULLTEXT index if it gets slow.
