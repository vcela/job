# Nasazení a provoz – JOB (Webglobe, czech-this.com/job)

## Příkazy

| Účel | Příkaz |
|---|---|
| Instalace nástrojů pro build | `npm install` |
| Build (CSS, JS, ikony) | `npm run build` |
| Vývoj se sledováním změn | `npm run watch` |
| Lokální migrace DB | `php tools/migrate.php` |
| Lokální admin | `php tools/create-admin.php email "Jméno"` |
| Cron ručně (lokálně) | `php tools/cron.php` |
| Lokální server | ze složky nad `job/`: `php -S localhost:8000 job/tools/dev-router.php` |

Composer není potřeba (žádné PHP závislosti; web push je napsaný nad OpenSSL).

## 0. Ověření serveru (jednorázově, před prvním nasazením)

1. V `tools/env-check.php` nastav `const KEY` na náhodný řetězec.
2. Nahraj soubor přes FTP jako `/public/job/env-check.php` (mimo složku `tools/`, ta je pro web zamčená). Bez správného klíče skript schválně vrací 404.
3. Otevři `https://czech-this.com/job/env-check.php?key=…` a výsledek pošli Claudovi.
4. **Soubor hned smaž ze serveru.**

Ověřeno 16. 12. 2026: PHP 8.5 (FPM), všechna potřebná rozšíření včetně intl a gmp, HTTPS. Na FTP je aplikace ve složce `/public/job`.

## 1. Co se nahrává na FTP do `/job/`

Nahrát:
- `index.php`, `.htaccess`, `sw.js`, `manifest.webmanifest`
- `lib/`, `components/` (stačí `.php`), `templates/`, `lang/`, `migrations/`
- `assets/` (po `npm run build`)
- `storage/` a `uploads/` jen se soubory `.htaccess` / `.gitkeep` (obsah na serveru nepřepisovat)
- `tools/.htaccess` (složka zamčená; CLI skripty na serveru nejsou potřeba)
- `config.php` – jen při prvním nasazení nebo změně, nikdy ne do Gitu

Nenahrávat: `node_modules/`, `src/`, `build.mjs`, `package*.json`, `.git/`, `README.md`, `DEPLOY.md`, `PLAN.md`, `wireframes/`, `tools/*.php`.

Složky `storage/logs`, `storage/cache` a `uploads/` musí být zapisovatelné pro PHP.

## 2. Konfigurace (`config.php`)

Vytvoř z `config.example.php`. Klíče (jen názvy, hodnoty patří jen na server):
- `env` = `production`, `base_url` = `https://czech-this.com`, `base_path` = `/job`
- `db.host`, `db.name`, `db.user`, `db.pass` – MariaDB z administrace Webglobe
- `mail.from`, `mail.from_name` – odesílatel; doména musí mít SPF/DKIM
- `security.app_key` – 64 hex znaků (`php -r "echo bin2hex(random_bytes(32));"`), slouží k pseudonymizaci analytiky; **po spuštění neměnit**
- `security.hsts` – `true` až po ověření, že HTTPS funguje
- `setup_token` – náhodný řetězec jen pro první instalaci, potom vymazat
- `openai.api_key` – viz AI níže
- `vapid.subject` – kontakt pro push služby (`mailto:…`); samotné klíče se vytvoří v administraci (viz Nabídky a upozornění)
- `feeds.adzuna.app_id`, `feeds.adzuna.app_key` – registrace zdarma na developer.adzuna.com (DE, AT, CH, IT, ES, GB)
- `feeds.jooble.CZ`, `feeds.jooble.DE`… – klíč Jooble pro každou zemi zvlášť (jooble.org/api/about)
- `cron_key` – náhodný řetězec aspoň 16 znaků, jen když Webglobe cron volá URL

## 3. Databáze a první spuštění (bez SSH)

1. V administraci Webglobe vytvoř databázi (utf8mb4, kolace `utf8mb4_czech_ci`).
2. Do `config.php` vyplň přístup a `setup_token`.
3. Otevři `https://czech-this.com/job/admin/setup?token=…` → proběhnou migrace a vytvoříš prvního administrátora.
4. Vymaž `setup_token` v `config.php` (prázdný = instalace vypnutá).
5. Další migrace po aktualizaci kódu: **Admin → Databáze → Provést migrace**.

Pozor: žádná složka v kořeni aplikace se nesmí jmenovat stejně jako URL cesta (např. `app`). Apache by na takovou adresu odpověděl 403 dřív, než se dostane k `index.php`. Proto je PHP kód ve `lib/`; starou složku `app/` ze serveru smaž.

| Migrace | Obsah |
|---|---|
| `001_init.sql` | uživatelé, tokeny, souhlasy, limity, blog, produktová analytika, nastavení |
| `002_stats.sql` | statistiky návštěvnosti `stats_*` |
| `003_profile.sql` | profil, jazyky, dovednosti, zájmy, hodnoty, ikigai |
| `004_jobs.sql` | sledované firmy, nabídky, tracker přihlášek a jeho historie |
| `005_ai.sql` | log volání AI a výchozí nastavení AI (model, ceny, rozpočet, limit importů CV) |

## AI (OpenAI)

- Klíč patří jen do `config.php` na serveru (`openai.api_key`), nikdy do Gitu ani do chatu.
- Model, ceny za 1M tokenů, měsíční rozpočet a denní limit importů CV se nastavují v **Admin → AI a náklady**. Po vyčerpání rozpočtu se AI funkce do konce měsíce samy vypnou.
- Výchozí model `gpt-6-luna` (umí strukturovaný výstup i čtení PDF). Při změně modelu uprav i ceny podle ceníku OpenAI.
- Ukládá se jen log volání (tokeny, cena, chyba), ne obsah životopisů ani odpovědi. Nahraný soubor se maže hned po přečtení, odpověď AI je jen v session do potvrzení (max. 1 hodina).
- Lokálně bez klíče: v `config.php` nastav `env` na `development` a `openai.fake` na `true`, odpovědi se pak berou z `tools/fake/cv.json`.

## AI radar

- Data jsou v souboru `lib/Radar/professions.php` (redakční odhad, bez databáze). Po úpravě změň `Radar::REVIEWED` v `lib/Radar/Radar.php` na datum kontroly a nahraj oba soubory.
- Kontrola obsahu čtvrtletně. Stránky profesí jsou v sitemap a ve statistikách návštěvnosti automaticky.

## 4. Hlavní web czech-this.com

- Do `robots.txt` hlavního webu přidat řádek `Sitemap: https://czech-this.com/job/sitemap.xml`.
- Ověřit, že `.htaccess` hlavního webu nepřepisuje požadavky do `/job/` (podsložka má vlastní `.htaccess`).
- `llms.txt` JOBu je na `/job/llms.txt`; odkaz na něj lze přidat do `llms.txt` hlavního webu.

## 5. Bezpečnost

- Hlavičky (CSP s nonce, nosniff, Referrer-Policy, Permissions-Policy, frame-ancestors, COOP) nastavuje centrálně `lib/Core/Security.php` pro všechny stránky včetně adminu a chyb.
- Hesla: Argon2id. Přihlášení, registrace a obnova hesla mají limity pokusů (tabulka `rate_limits`).
- Administrace má `noindex` a není v sitemap.
- Nahrané obrázky se převádí do WebP (metadata se zahodí), ve `uploads/` se nespouští skripty.

## Statistiky návštěvnosti

- Měří `assets/js/navstevy.min.js` (načítá se jen ve veřejném a uživatelském layoutu) → `POST /job/navsteva` → `lib/Stats/Stats.php`. Bez cookies, bez IP adres, návštěvník je otisk s denně měněnou solí.
- Roboti nespouštějí JS: známé crawlery zapisuje server (`App::run` → `Stats::logCrawler`) a dostávají stejné HTML jako lidé.
- Počítají se jen známé adresy (`lib/Stats/Pages.php`: statické stránky, kategorie a publikované články). Novou veřejnou stránku je potřeba přidat i tam.
- Tabulky `stats_*` (migrace `002_stats.sql`). Podrobnosti se mažou po 400 dnech, denní součty (`stats_daily`) zůstávají. Při nasazování data nepřepisovat.
- Prohlížeč, který otevře Admin → Návštěvnost, se sám přestane počítat (přepínač dole na stránce).
- `lib/Stats/geoip-country.mmdb` = DB-IP Lite (CC BY 4.0), novější verze: https://db-ip.com/db/download/ip-to-country-lite
- Veřejné stránky nenastavují žádnou cookie; session vzniká až s formulářem nebo přihlášením.

## Nabídky a upozornění (F3)

- Migrace `006_feeds.sql` (Admin → Databáze).
- Admin → **Zdroje a upozornění**: zapínání zdrojů, tlačítko „Otestovat všechny zdroje“ (ukáže počet nabídek, čas a chybu), test kariérní stránky firmy, stav cronu a vytvoření klíčů pro web push.
- Zdroje bez klíče: Bundesagentur für Arbeit (DE), Arbeitnow (DE + remote), Remotive (remote). S klíčem: Adzuna, Jooble. Výsledky se drží 6 hodin v `feed_jobs`/`feed_queries`, staré nabídky se mažou po 60 dnech.
- Kariérní stránky firem: Greenhouse, Lever, Ashby, Recruitee, Workable, SmartRecruiters, Personio (veřejná API, bez klíče). Rozpozná se z adresy kariérní stránky u firmy.
- Web push: klíče VAPID vytvoří tlačítko v administraci a uloží je do tabulky `app_settings` (soukromý klíč nikdy do Gitu ani do configu v repozitáři). Nové klíče odhlásí všechna zařízení.
- E-mailový souhrn chodí ráno (7–10 h) denně, nebo v pondělí, podle volby uživatele.

## Průvodce a AI (F4)

- Migrace `007_guide.sql` (tabulky `quiz_results`, `goals`, `roadmap_steps`, `own_ideas`, sloupec `profiles.radar_slug`, nastavení `ai.ideas_daily_limit`).
- Doporučení kariérních cest počítá aplikace sama (bez AI) z profilu, dotazníků a redakčních vlastností profesí v `lib/Guide/traits.php` (typ RIASEC, platové pásmo 1–5, náročnost přechodu, klíčová slova). Při přidání profese do AI radaru přidej i řádek sem.
- AI se volá jen pro „Vytvoř si to sám“ (3 nápady na vlastní projekt, funkce `own_ideas` v Admin → AI a náklady, denní limit `ai.ideas_daily_limit`).
- Cron posílá připomínky kroků k cíli v den termínu.

## 6. Cron

Nastav v administraci Webglobe **každou hodinu** jednu z variant:
- PHP skript: `tools/cron.php` (cesta na FTP `/public/job/tools/cron.php`; složka `tools/` je z webu zamčená, ale cron ji spustí přes PHP CLI),
- nebo URL: `https://czech-this.com/job/cron/<cron_key>` (hodnota z `config.php`).

Cron hlídá uložená hledání (každé jednou denně), kariérní stránky firem, připomínky trackeru, posílá push (mimo klidové hodiny uživatele) a e-mailové souhrny a uklízí stará data. Běh je chráněný zámkem, dva běhy se nepřekryjí. Poslední běh a výsledek je v Admin → Zdroje a upozornění.

## 7. Zálohy

- Databáze: denní záloha z administrace Webglobe; před každou migrací ruční export.
- Soubory: `uploads/` a `config.php` (config uložit mimo Git, např. ve správci hesel).

## 8. Logy

PHP chyby: `storage/logs/php-error.log` (pro web zamčeno). V `development` se e-maily zapisují do `storage/logs/mail.log`.
