# Security hardening (December 2026)

## What changed
| Area | Change |
|---|---|
| CSRF | `csrf_verify()` rejected empty/array tokens (an empty `_csrf` used to pass when the session had no token yet). Token is rotated on login and logout. |
| Brute force | Login throttling: 5 failed attempts per email or 20 per IP in 15 minutes -> HTTP 429. Only SHA-256 hashes are stored (`mcq_login_attempts`). Fails open if the table is missing. |
| Passwords | Constant-time login for unknown emails (dummy hash), automatic rehash, max length 128 on register/change-password, email/name max 255. |
| Sessions | `use_strict_mode`, `use_only_cookies`, `use_trans_sid=0`. |
| XSS | JSON-LD blocks now use `JSON_HEX_TAG`/`JSON_HEX_AMP` so question text containing `</script>` can no longer break out. Ad fallback link only allows http(s). Inline `onsubmit` handlers replaced by `data-confirm`. |
| Ads | Ad id validated before it is placed in the ads-API URL. |
| Headers | HSTS (HTTPS, non-local only), Content-Security-Policy with per-request nonce (report-only by default), COOP, `Cache-Control: no-store` for dashboard/login/register/mock-test take+result, `X-Powered-By` removed, dotfiles denied. |
| Router | Trailing-slash redirect can never produce `//host` or `/\host`. |
| Import | Admin MCQ import capped at 2 MB / 500 questions / JSON depth 32. |

## Deploy steps
1. Run `database/migrations/2026_12_08_100000_create_mcq_login_attempts_table.sql` on the database.
2. Copy the new keys from `.env.example` to the server `.env` (`CSP_MODE`, `HSTS_MAX_AGE`, `TRUSTED_PROXY_HEADER`).
3. Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE=true`.
4. Browse the whole site (home, topic, practice, mock test, login, dashboard) with DevTools -> Console open.
   Any `Content-Security-Policy-Report-Only` message means something would be blocked.
   When the console is clean, set `CSP_MODE=enforce`.
5. Check https://securityheaders.com and https://www.ssllabs.com/ssltest/ for the live domain.

## Still open (needs a decision)
- Local sign-up does not verify email addresses (account pre-hijacking risk when the same email later signs in with Google/Skoolyst).
- "Login with Skoolyst" links an existing account by email; safe only if skoolyst.com verifies emails.
- Admin role is read at login and kept in the session until logout.
- `/ads/impression/{id}` is public and can be used to inflate impressions (add rate limiting at the web server).
