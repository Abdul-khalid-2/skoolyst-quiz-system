# Mobile manual test checklist (phone par karna hai)

Kaise karein: apne phone ke browser (Chrome Android / Safari iPhone) mein https://mcqs.skoolyst.com kholo.
Do alag phones ya do browsers mein ho sake to behtar. Har cheez ke aage tick lagao, kuch toota ho to screenshot lo.
Pehle `node mobile-check.mjs` (tests/e2e) chala lo, wo layout ki aam ghaltiyan khud pakar leta hai. Ye list woh cheezein hai jo sirf haath se dikhti hain.

## 1. Pehli nazar (home page)
- [ ] Page 3 second ke andar khul jata hai (mobile data par)
- [ ] Left/right scroll nahi hota (page sirf neeche scroll ho)
- [ ] Navbar ka menu button dabane par menu khulta hai aur dobara dabane par band hota hai
- [ ] Search box mein 2-3 lafz likho: suggestions aate hain, aur kisi suggestion par tap karne se sahi page khulta hai
- [ ] Phone ko seedha aur aara (portrait/landscape) karo: layout toot'ta nahi

## 2. MCQ practice (/practice/...)
- [ ] Kisi topic ka practice kholo, option par tap karo: sahi jawab hara, galat jawab laal dikhta hai
- [ ] Option par ungli ek hi tap mein lagti hai (chhote button par bar bar nahi marna parta)
- [ ] Lambi Urdu / English question bina kate dikhta hai, text chhota nahi lagta
- [ ] Neeche "Submit/Next" button keyboard ya screen ke neeche chhup nahi jata
- [ ] Login ke baghair submit par login ka sawal aata hai, login ke baad wapas usi quiz par aate ho

## 3. Mock test (/mock-tests/...)
- [ ] Test shuru karo: timer nazar aata hai aur ghalat nahi chalta
- [ ] Question palette / "mark for review" mobile par dabti hai
- [ ] Test ke beech mein browser ka back dabao: kuch ghalat save nahi hota (ya sahi warning aati hai)
- [ ] Submit ke baad result page score, sahi/ghalat jawab theek dikhata hai
- [ ] Phone ki screen lock karke 30 second baad kholo: test abhi bhi chal raha hai

## 4. Typing practice (/typing-practice)
- [ ] Teeno level (Basic, Medium, Advanced) tap se badalte hain
- [ ] Text box par tap karte hi phone ka keyboard khulta hai
- [ ] Keyboard khulne ke baad bhi chalta hua text nazar aata hai (keyboard ke peeche nahi chhupta)
- [ ] Ghalat letter laal, sahi letter hara hota hai, Backspace kaam karta hai
- [ ] Advanced level mein symbols (# $ % { } [ ]) phone keyboard se likhe ja sakte hain
- [ ] Aakhir mein "Well done" card aata hai, "Try another text" naya text deta hai

## 5. Login / Register
- [ ] Email aur password ka keyboard sahi qism ka khulta hai (email wale mein @ dikhta hai)
- [ ] Password dikhane/chhupane ka option ya autofill theek chalta hai
- [ ] Galat password par saaf message aata hai
- [ ] Google / Skoolyst login buttons tap par sahi page par le jate hain

## 6. Dikhawat aur readability
- [ ] Koi text kisi doosre text par chadha hua nahi
- [ ] Buttons kam az kam ungli jitne bade (taqreeban 44 px) hain
- [ ] Dark mode on karke dekho: text parha ja sakta hai
- [ ] Ads (agar dikhein) content ko dhaanp nahi lete aur page ko sarka nahi dete

## 7. Slow connection
- [ ] Chrome DevTools nahi, bas phone par WiFi band karke mobile data (3G jaisi slow) par home aur ek practice page kholo
- [ ] Page dheere hi sahi, bina toote khulta hai (pehle text, phir images)

## Result
Jo cheez fail ho uska: page ka link, kaun sa phone/browser, kya hua, screenshot. Mujhe bhej do.
