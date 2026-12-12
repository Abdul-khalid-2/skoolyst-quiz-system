# Tests

Sab kuch apne PC par chalta hai. **Server par kuch nahi chalana** (server par `composer install --no-dev` hai, is liye PHPUnit wahan nahi hota).

| Kya | Folder | Kahan chalana hai | Command |
|---|---|---|---|
| PHP unit tests (PHPUnit, SQLite, MySQL ki zaroorat nahi) | `tests/{Core,Helpers,Services,Seo,Views}` | PC par, project folder mein | `composer install` phir `.\vendor\bin\phpunit` |
| Mobile smoke test (Playwright, 3 phone sizes, screenshots) | `tests/e2e` | PC par | `cd tests/e2e; npm install; npx playwright install chromium; node mobile-check.mjs` |
| Load test (Node script, 5 se 100 users) | `tests/load` | PC par (server par nahi) | `node tests/load/run-load.mjs --max 25` |
| Haath se mobile test | `tests/MOBILE-CHECKLIST.md` | Phone par | list dekho |

## 1. PHPUnit
```
cd B:\xampp-8.2\htdocs\Projects\Skoolyst-mcqs-system\skoolyst-quiz-system   # apna project folder
composer install
.\vendor\bin\phpunit
```
- `pdo_sqlite` extension on honi chahiye (XAMPP: `php.ini` mein `extension=pdo_sqlite`).
- `failOnWarning` on hai: koi PHP warning aaye to test fail hota hai, ye jaan boojh kar hai.
- Naya test: `tests/<Folder>/<Name>Test.php`, namespace `Skoolyst\Tests\<Folder>`. DB chahiye to `TestDatabase::install()` se in-memory SQLite lo.
- Scoring ka logic `app/Services/ScoringService.php` mein hai (controller ne wahi call karta hai).
- `tests/Views/ViewRenderTest.php`: asli views ko jaali data (arrays) ke saath render karta hai, taake template compile ke masle (jaise `@section` mein bracket) deploy se pehle pakre jayen. Naya public page banao to uska ek render test yahan jodo. `@section('x', value)` ki line mein bracket/function call nahi (CLAUDE.md dekho).
- Abhi test nahi hue: `AuthController::login` ka poora flow, mock test submit ka HTTP endpoint, trailing-slash 301 (`exit` karta hai).

## 2. Mobile smoke test (Playwright)
```
cd tests/e2e
npm install
npx playwright install chromium
node mobile-check.mjs                       # live site
node mobile-check.mjs http://localhost/...  # local copy
```
- Ye `tests/e2e` ke andar apna alag `package.json` rakhta hai, app ka `package.json` aur server touch nahi hota.
- Ye sitemap se har qism ka ek page uthata hai aur 3 phones (iPhone SE, Pixel 7, 360px Android) par kholta hai.
- Check karta hai: status, left-right scroll, console/CSP errors, viewport tag, chhota text, chhote buttons, navbar menu, typing practice (teeno level).
- Output `tests/e2e/output/`: `report.md`, `report.json`, aur har page ka screenshot. Exit code 1 agar koi sakht masla ho.
- Sirf parhta hai (login ya submit nahi karta), to live site par chalana mehfooz hai.

## 3. Load test (Node, koi package nahi)
XAMPP ka `ab.exe` HTTPS nahi samajhta ("SSL not compiled in"), is liye hum apna chhota Node script use karte hain.
```
node tests/load/run-load.mjs --max 25     # pehle chhota
node tests/load/run-load.mjs              # phir 100 tak
```
- Project ki **root** folder se chalao (jahan `tests` folder dikhta hai), `tests\e2e` ke andar se nahi.
- Shared hosting ka khayal: pehle `--max 25`, kam traffic ke waqt (raat), aur hosting panel (hPanel) mein CPU/RAM graph saath khula rakho.
- Ye 5, 10, 25, 50, 100 users ke stages chalata hai, har stage ke darmiyan 8 second ruk'ta hai, aur khud ruk jata hai jab 2% se zyada errors aaein ya p95 5 second se upar jaye.
- Output parhna: **req/s** (jitna zyada behtar), **p95 ms** (95% logon ko is se kam waqt laga; 1500 ms se neeche achha), **errors** (0 hona chahiye; agar ho to saath mein status code dikhta hai, jaise `{"503":12}`). Aakhir ki Summary batati hai har page kitne users tak theek raha.
- Sirf GET pages test hote hain. Login ya quiz submit par load test mat chalao (spam attempts DB mein jama honge).
- Hostinger kabhi kabhi ek IP se bahut requests par rok deta hai. Agar achanak sab errors aane lagein to 15-30 minute ruk kar dobara chalao.
- Local XAMPP copy par bhi chal sakta hai: `node tests/load/run-load.mjs http://localhost/skoolyst-mcqs/public --max 25`.
