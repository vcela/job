# Nasazení a provoz – Job Ikigai (Webglobe, czech-this.com/job)

## Příkazy

| Účel | Příkaz |
|---|---|
| Instalace nástrojů pro build | `npm install` |
| Build (CSS, JS, ikony) | `npm run build` |
| Vývoj se sledováním změn | `npm run watch` |
| Lokální migrace DB | `php tools/migrate.php` |
| Lokální admin | `php tools/create-admin.php email "Jméno"` |
| Cron ručně (lokálně) | `php tools/cron.php` |
| Kontrola překladů (cs = en) | `php tools/lang-check.php` |
| Import připravených článků (lokálně) | `php tools/import-articles.php` |
| Výchozí share obrázky `assets/img/share-{cs,en}.png` | `php tools/share-image.php` |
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
- U volání se loguje jen tokeny, cena a chyba. Obsah životopisů se neukládá; jedinou výjimkou jsou CV na míru a motivační dopisy (tabulka `ai_documents`). Nahraný soubor se maže hned po přečtení, odpověď AI je jen v session do potvrzení (max. 1 hodina).
- Lokálně bez klíče: v `config.php` nastav `env` na `development` a `openai.fake` na `true`, odpovědi se pak berou z `tools/fake/cv.json`.

## CV na míru a motivační dopis

- Migrace `012_ai_docs.sql` (Admin → Databáze): tabulka `ai_documents` a limity `ai.tailor_daily_limit`, `ai.letter_daily_limit` (výchozí 10 na uživatele a den, mění se v Admin → AI a náklady).
- Stránka `/app/prizpusobit`; nahrát `lib/Ai/`, `lib/Controllers/AiDocs.php`, `lib/Repos/AiDocs.php`, `lib/routes/ai-docs.php`, `lib/Docs/`, `components/ai-*/` a `components/cvdoc-*/`, šablony a `lang/*/aidocs.php`.
- OpenAI dostane text nabídky a profil bez jména a e-mailu. Server navíc vyřadí dovednosti, které v profilu nejsou, a věty s čísly, která v podkladech nejsou.
- Lokálně bez klíče odpovídá `tools/fake/cv_tailor.json` a `tools/fake/cover_letter.json`.

## CV do PDF

- Bez migrace i bez PHP knihovny: `/app/cv/dokument` je stránka pro tisk a PDF vytvoří prohlížeč („Uložit jako PDF“).
- Nahrát: `lib/Docs/`, `lib/Controllers/CvDoc.php`, `lib/routes.php`, `templates/layouts/print.php`, `templates/pages/app/cv-doc.php`, `templates/pages/app/cv.php`, `components/cvdoc-*/` (stačí `.php`), `lang/cs/cvdoc.php`, `lang/en/cvdoc.php`, `assets/` (po `npm run build`).
- Údaje z formuláře se neukládají, ale jsou v adrese stránky (GET), takže se objeví i v přístupovém logu serveru.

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

## Veřejné profily

- Migrace `008_public.sql` (sloupec `profiles.avatar`, tabulky `public_profiles`, `portfolio_items`, `profile_messages`, `profile_reports`; IP adresy se neukládají).
- Na FTP musí být zapisovatelné složky `uploads/avatars/` a `uploads/portfolio/` (vytvoří se samy, pokud je zapisovatelné `uploads/`). PHP se v `uploads/` nespouští díky `uploads/.htaccess`, ten musí na serveru zůstat.
- Profil je ve výchozím stavu vypnutý; vyhledávačům a do sitemap jde jen se zaškrtnutou indexací. Hlášení nevhodného obsahu a skrývání profilů: Admin → Veřejné profily.
- Zprávy z kontaktního formuláře se posílají majiteli profilu přes `mail()` (adresa odesílatele z `mail.from`); limity: 10 zpráv za hodinu na profil, 3 za 15 minut na relaci.

## Zkušenosti, simulátor, hra a sdílení (F5)

- Migrace `009_experience.sql` (tabulky `user_experience`, `user_education`: profil, CV a veřejný profil) a `010_play.sql` (tabulka `shares` pro odkazy ke sdílení).
- Simulátor přechodu `/app/simulator` nic neukládá; model je v `lib/Guide/Simulator.php` (orientační, bez AI).
- Veřejný test kariérního typu `/test` bez registrace; výsledek je 24 h v relaci a po registraci/přihlášení se uloží k profilu.
- Odkazy ke sdílení `/s/{token}` s obrázkem 1200 × 630 `/s/{token}/obrazek.png`. Obrázek kreslí PHP GD s písmy `lib/Play/fonts/*.ttf` (Bricolage Grotesque a Outfit, licence SIL OFL) a kaprem `lib/Play/koi.png`; ukládá se do `storage/share/` (musí být zapisovatelná, je mimo Git a z webu zamčená).
- Šupiny na přehledu (`lib/Play/Journey.php`) se počítají z existujících dat, nic dalšího se neukládá.
- Překlady: hlavní soubory `lang/cs.php`, `lang/en.php` a části podle funkcí `lang/cs/*.php`, `lang/en/*.php` (načítají se automaticky). Po úpravě spusť `php tools/lang-check.php`.
- Maskot kapr koi: komponenta `components/koi` (+ `koi-stream`), ikona `src/icons/koi.svg`, favicony v `assets/img/`.

## Články z `content/blog`

- Připravené články (JSON, cs + en) jsou v `content/blog/`, úvodní obrázky v `assets/img/blog/`. Složka `content/` je z webu zamčená (`.htaccess`).
- Na serveru: Admin → Články → **Zveřejnit připravené články**. Chybějící články vloží a rovnou zveřejní, dříve načtené koncepty se stejným slugem zveřejní; články, které už jsou zveřejněné nebo naplánované, nechá být.

## Účet, zabezpečení a relokace (F6)

- Migrace `011_account.sql` (Admin → Databáze): sloupce v `users` pro dvoufázové ověření a Google, tabulka `user_recovery_codes`.
- `/app/ucet`: změna hesla, dvoufázové ověření (TOTP, kompatibilní s Google/Microsoft Authenticator), 8 záložních kódů, export všech dat (JSON) a smazání účtu (soubory se smažou, řádky odejdou přes ON DELETE CASCADE). Jediný administrátor účet smazat nemůže.
- Tajný klíč 2FA je v DB šifrovaný klíčem odvozeným z `security.app_key`. **`app_key` po spuštění neměň**, jinak si uživatelé musí 2FA nastavit znovu.
- Přihlášení přes Google: v Google Cloud Console → APIs & Services → Credentials vytvoř OAuth client ID typu *Web application*, přidej Authorized redirect URI `https://czech-this.com/job/prihlaseni/google/zpet`, v OAuth consent screen nastav název Job Ikigai a scopes `openid email profile`. `client_id` a `client_secret` dej do `config.php` → `google`. Bez nich se tlačítko neukazuje. Administrátor se přes Google přihlásit nemůže (jen heslem + 2FA v administraci).
- AI radar má 190 profesí: základ v `lib/Radar/professions.php`, doplňky v `lib/Radar/more/*.php`, rysy pro doporučování v `lib/Guide/traits.php` a `lib/Guide/traits-more/*.php` (každá profese musí mít obojí). Popis „Co tahle profese dělá“ je v `lib/Radar/about/*.php` (podle slugu, cs i en).
- Relokační karty `/relokace`, `/relokace/{kód}` a `/app/relokace`: 22 zemí, data v `lib/Relocate/countries.php` a doplňcích `lib/Relocate/more/*.php` (redakční odhad 2026, aktualizuj ročně). Bez migrace.
- Trasy nových funkcí jsou v `lib/routes/*.php` (načítají se automaticky za `lib/routes.php`).

## Czech Th!s Report

- Ověření vlastnictví (`czech-this-verify`) a měřicí skript `report.czech-this.com/ctr.js` jsou v `templates/partials/head.php`. Skript se nevkládá do administrace a tiskových stránek (`$ctrReport = false` v jejich layoutu). CSP povoluje `https://report.czech-this.com` ve `script-src` a `connect-src` (`lib/Core/Security.php`).
- Záznam robotů: `ctr-bots.php` v kořeni, načítá ho `index.php` hned po bootstrapu. Tajný klíč je v `config.php` jako `ctr.bot_key`; bez klíče se nic neposílá.
- IndexNow: soubor `a214d703aaa01f3c65561956fc83f4ee.txt` v kořeni `/job/`.

## Vzhled a rychlost (23. 12. 2026)

- Vlastní vzhled odlišný od czech-this.com: krémové pozadí, písma Bricolage Grotesque (nadpisy) a Outfit (text), lokální WOFF2 ve variabilní podobě. Čtyři barvy ikigai: korálová, žlutá, tyrkysová, fialová. Tokeny jsou v `src/less/tokens.less`.
- CSS je rozdělené na tři soubory: `site.min.css` (každá stránka), `app.min.css` (aplikace, admin, tisk) a `admin.min.css` (administrace). Který layout co načítá, určuje `$cssBundles` v `templates/layouts/*.php`. Vstupy buildu: `src/less/site.less`, `app.less`, `admin-bundle.less`.
- Obálky článků mají vedle sebe zmenšenou verzi `název-800.webp`, web ji sám nabídne přes `srcset` (`cover_srcset()` v `lib/helpers.php`).
- Service worker má verzi `job-v3`, po nasazení si prohlížeče stáhnou nové soubory.
- Na FTP lze smazat už nepoužívané soubory: `assets/css/app.min.css` se teď používá jen v aplikaci (nepřepisuj ho starým), staré písmo `assets/fonts/montserrat-alternates-*`, `assets/fonts/ibm-plex-mono-*` a `lib/Play/fonts/montserrat-alternates-*.ttf`.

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
