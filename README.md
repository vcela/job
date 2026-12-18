# JOB · kariérní navigátor (czech-this.com/job)

Veřejná webová aplikace, která pomáhá najít práci se smyslem i budoucností: profil, ikigai, AI radar profesí, kariérní cesty, hlídání nabídek v ČR a šesti zemích Evropy, tracker a CV. Hotové je zatím: úvodní web, blog, účty, administrace se statistikami, profil, ikigai dotazník a mapa, sledované firmy, ručně přidané nabídky a tracker přihlášek (kanban s historií) import životopisu přes OpenAI (PDF, DOCX nebo text, s náhledem před uložením a hlídáním rozpočtu v administraci) veřejný AI radar profesí (/ai-radar, 53 profesí, data v `lib/Radar/professions.php`) F4: dotazníky (zájmy po vzoru RIASEC, přenositelné dovednosti, stěhování, podnikání), kariérní cesty ve třech pásmech s ikigai skóre, matice peníze × zábava, můj AI radar, Můj cíl s roadmapou kroků a AI nápady na vlastní projekt (`lib/Guide/`), a F3: hledání nabídek napříč zdroji (Bundesagentur, Arbeitnow, Remotive, Adzuna, Jooble) s odstraněním duplicit a skóre shody s profilem, hlídaná hledání, hlídání kariérních stránek firem (Greenhouse, Lever, Ashby, Recruitee, Workable, SmartRecruiters, Personio), upozornění v aplikaci, web push a e-mailový souhrn (`lib/Feeds/`, `lib/Notify/`, cron `tools/cron.php`). Plán a rozsah jsou v [PLAN.md](PLAN.md), mapa obrazovek ve [wireframes/README.md](wireframes/README.md).

## Stav

Fáze F2 (MVP) – hotový základ:
- landing page (CZ/EN) s 6 posledními články,
- blog: výpis s kategoriemi a stránkováním, detail s obsahem a sdílením, RSS, sitemap, llms.txt,
- účty: registrace, přihlášení, ověření e-mailu, obnova hesla,
- administrace: přehled, uživatelé, pseudonymní produktová analytika, správa článků s blokovým editorem a nahráváním obrázků (WebP), migrace databáze,
- PWA: manifest, service worker, web push (RFC 8291 + VAPID bez knihoven, `lib/Notify/WebPush.php`).

Statistiky návštěvnosti (Admin → Návštěvnost) běží na modulu ze skillu „statistiky-webu“, zabudovaném do MariaDB: bez cookies a bez IP adres, roboti zvlášť (`lib/Stats/`, `src/js/navstevy.js`, tabulky `stats_*`).

## Stack

- PHP 8.3+ (server má 8.5) bez frameworku (vlastní router, PDO, šablony), MariaDB (utf8mb4)
- LESS s BEM → minifikované CSS, vanilla JS (ES moduly → jeden bundle přes esbuild)
- Build jen lokálně (Node 18+), na server jde hotové `assets/`
- Fonty lokálně (Montserrat Alternates, IBM Plex Mono, WOFF2), ikony jako SVG sprite

## Struktura

```
index.php              front controller
.htaccess              přepis URL, zákaz privátních složek, cache
lib/                   jádro (Core/), kontrolery, repozitáře, routes.php
components/<název>/    komponenty: <název>.php + .less + .js
templates/             layouty, stránky, feedy
lang/                  překlady cs/en
migrations/            SQL migrace (spouští Admin → Databáze nebo tools/migrate.php)
src/less, src/js       zdroje stylů a skriptů
src/icons              origami ikony (zdroj spritu)
assets/                sestavené CSS/JS, fonty, ikony, obrázky
uploads/               nahrané obrázky (bez spouštění skriptů)
storage/               logy a cache
tools/                 CLI nástroje, dev router, testovací skript serveru
```

## Lokální spuštění

```bash
npm install
npm run build                 # nebo npm run watch
cp config.example.php config.php   # vyplnit DB, env = development, base_url = http://localhost:8000
php tools/migrate.php
php tools/create-admin.php you@example.com "Jméno"
cd .. && php -S localhost:8000 job/tools/dev-router.php
```

Aplikace pak běží na http://localhost:8000/job/, administrace na /job/admin. V režimu `development` se e-maily nezasílají, ale zapisují do `storage/logs/mail.log`.
