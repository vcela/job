# Job Ikigai – kariérní navigátor (czech-this.com/job)

> **Stav k 22. 12. 2026:** hotové F2–F6. Nový název **Job Ikigai** (adresa zůstává `/job`), maskot **kapr koi** (plave proti proudu, zlátne s vyplněnými kruhy ikigai). F5: simulátor přechodu (M8), CV do PDF (M14), veřejné profily (M14b), zkušenosti a vzdělání v profilu, veřejný test kariérního typu, odkazy ke sdílení s obrázkem, „cesta proti proudu“ (12 šupin, M13), interaktivní ikigai na úvodu, menu ve 4 skupinách, 6 článků jako koncepty. F6: relokační karty 7 zemí (M15), přizpůsobení CV a motivační dopis přes AI, účet a zabezpečení (2FA se záložními kódy, přihlášení Google, export dat, smazání účtu). Čeká na Andyho: Google OAuth klíče a ověření AI funkcí se skutečným klíčem OpenAI.


**Produktový a technický plán, verze 0.5** · 16. 12. 2026
Stav: návrh k připomínkám. Kód ani grafika zatím nevznikají – nejdřív schválení plánu a odpovědi na zbývající otázky (kapitola 10).

## Rozhodnuto

| # | Rozhodnutí | Dopad na plán |
|---|---|---|
| 1 | **Veřejná služba** – registrace pro kohokoli od spuštění | Důraz na GDPR, moderaci, škálování nákladů, kvóty, onboarding pro cizí lidi, právní dokumenty (podmínky, zásady ochrany osobních údajů) už v MVP |
| 2 | **AI = OpenAI**, rozpočet si nastavíš sám v administraci | Kap. 4: nastavení modelů, měsíčního stropu a kvót v adminu, evidence nákladů |
| 3 | **Webglobe, tarif Max** | Kap. 5: PHP 8.3, 512 MB paměti pro PHP, 20 PHP workerů, neomezeně databází; detaily (cron, SSH, rozšíření) ověříme v administraci hostingu |
| 4 | **Tvůj standard web-standards** | Kap. 5: PHP + vanilla JS + LESS (BEM) + MariaDB přes PDO, komponenty, nasazení přes FTP, statistiky v adminu, README/DEPLOY |
| 5 | **Zdarma** na start, případné zpoplatnění některých funkcí později | Architektura připravená na tarify (feature flags, kvóty dle tarifu), ale žádné platby v MVP |
| 6 | **Provozovatel: Andy** | Andy uveden jako správce osobních údajů v zásadách a podmínkách |
| 7 | **OpenAI API účet existuje** | Klíč jen v konfiguraci mimo Git |
| 8 | **Webglobe: cron ano, SSH ne**; PHP 8.3, `memory_limit` 512M, `max_execution_time` 1800 s | Úlohy na pozadí přes cron + frontu v DB; Composer jen lokálně a `vendor` nahrát přes FTP; dostupnost rozšíření ověří testovací skript |
| 9 | **Design navazuje na czech-this.com**, hraje si se stíny (soft UI) | Nová kap. 7a – směr designu |
| 10 | **Ikigai = princip uvnitř aplikace**, může se propsat i do značky | Ikigai mapa v dashboardu, motiv čtyř kruhů v logu/brandu volitelně |
| 11 | **Portály a firmy navrhuji já** | Kap. 3.3 a 3.4 – startovací seznamy k odsouhlasení |

---

## 0. Shrnutí v kostce

JOB je webová aplikace (dashboard + PWA na mobilu), která člověku pomůže odpovědět na tři otázky:

1. **Kdo jsem a co umím?** → profil (dovednosti, zkušenosti, zájmy, hodnoty) postavený přes několik dotazníků.
2. **Kam můžu jít a má to budoucnost?** → kariérní průvodce, doporučení i mimo hlavní obor, AI radar (které profese mizí / rostou a kdy), platy vs. naplnění, simulátor přechodu a roadmapa kroků.
3. **Jak se tam dostanu?** → vyhledávání a hlídání nabídek (CZ + DE, IT, ES, UK, CH, AT), watchlist firem, tracker přihlášek, generátor CV (PDF), notifikace na mobil.

Veřejná část: landing page (homepage), SEO obsah (stránky profesí „Budoucnost profese X“) a **veřejné profily uživatelů** (volitelně). Neveřejná část: interaktivní dashboard po přihlášení.

### 0.1 Duše produktu: Ikigai
Celý nástroj stavíme na japonském konceptu **ikigai** – „důvod ráno vstát“. Nejde jen o práci, ale o to, co dává životu hodnotu, radost a smysl. Na Západě se vykládá jako průnik čtyř kruhů:

| Kruh | Otázka | Odkud bereme data |
|---|---|---|
| ❤️ **Co miluješ** | Co tě baví, u čeho zapomeneš na čas? | Zájmy, koníčky, dotazník hodnot |
| 💪 **V čem jsi dobrý** | Co umíš, co ti jde? | Dovednosti, zkušenosti, portfolio |
| 🌍 **Co svět potřebuje** | Kde je poptávka a smysl? | AI radar, trendy, nabídky práce |
| 💰 **Za co můžeš být placen** | Co se dá zpeněžit? | Platy, matice peníze × zábava, nápady na vlastní projekt |

Jak se to propisuje do aplikace:
- **Ikigai mapa** je ústřední vizuál dashboardu (čtyři kruhy, které se vyplňují s tím, jak roste profil) a hlavní motiv landing page.
- Každá doporučená cesta (M5) má **ikigai skóre** – ve kterých kruzích je silná a kde jí něco chybí („tohle tě baví a svět to potřebuje, ale zatím ti za to nikdo nezaplatí → tady jsou kroky“).
- Tón celé aplikace je lidský a povzbudivý, ne jen „HR nástroj“: krátké reflexe, otázky k zamyšlení, prostor i pro mimopracovní smysl (vztahy, koníčky, malé každodenní radosti). Vedle kariérních cílů lze mít i **osobní cíle** (např. „víc fotit“).
- Mezery v kruzích jsou motorem doporučení: „Miluješ + umíš, ale chybí placení“ → monetizace koníčku; „Placen + umíš, ale nemiluješ“ → hledat přechod.

---

## 1. Pro koho to je (persony)

| Persona | Situace | Co od nástroje chce |
|---|---|---|
| **Andy – „přecházející profík“** | Web developer, cítí tlak AI, má koníčky (foto, motorka, cestování) | Jak dlouho ještě obor vydrží, kam plynule přejít, i nečekané kombinace (např. průvodce moto tour na Sardinii) |
| **Hledající práci teď** | Potřebuje práci do 1–3 měsíců | Rychlé filtrování nabídek, upozornění, CV, tracker |
| **Absolvent / začátečník** | Neví, co chce | Objevovací dotazníky, přehled profesí s budoucností, kroky k první práci |
| **Relokace do zahraničí** | Chce do DE/AT/CH/IT/ES/UK | Nabídky v zemi, plat vs. životní náklady, víza/povolení, jazyk, CV dle zvyklostí země |
| **Budoucí podnikatel** | Chce si práci „vytvořit“ | Nápady na vlastní projekt z kombinace dovedností a zájmů, první kroky (OSVČ, validace nápadu) |

Je to **veřejná služba**: tvoje persona 1 je výchozí testovací případ, ale vše stavíme rovnou pro cizí uživatele.

---

## 2. Moduly a funkce

Legenda priority: **P1** = MVP, **P2** = druhá vlna, **P3** = později. Položky označené ➕ jsou doplněné nad rámec tvého zadání.

### M1 Landing page (homepage) – P1
- Hero s hlavní hodnotou („Zjisti, kam tvoje kariéra může jít – dřív, než ji přepíše AI“), CTA „Začít zdarma“.
- Sekce funkcí (profil, AI radar, nabídky, simulátor, CV, mobil), screenshoty/animace z dashboardu.
- Ukázka AI radaru zdarma bez registrace (lead magnet: „Zadej svou profesi → uvidíš její výhled“). ➕
- FAQ (zároveň pro SEO/GEO), patička s GDPR, kontakt.
- Graficky jiná než dashboard (víc „storytelling“, scroll animace), ale ze stejného design systému.

### M2 Účet a přihlášení – P1
- Registrace e-mail + heslo (argon2id), ověření e-mailu, reset hesla.
- ➕ Magic link (přihlášení odkazem z e-mailu) – pohodlné na mobilu.
- ➕ OAuth: Google (P1), LinkedIn / Apple (P2). LinkedIn přihlášení dá i jméno a fotku, ne ale celý profil.
- ➕ Volitelně 2FA (TOTP) – P3.
- Role: uživatel, admin.
- ➕ GDPR: export všech mých dat (JSON + PDF), smazání účtu, správa souhlasů.

### M3 Profil – P1
- **Základ:** jméno, lokalita, jazyky a úroveň (CEFR A1–C2), ochota stěhovat se (země), remote/hybrid/onsite, min. plat, typ úvazku (HPP, IČO, part-time, sezónní).
- **Zkušenosti:** pracovní historie (pozice, firma, období, popis, dosažené výsledky).
- **Dovednosti:** tvrdé i měkké, úroveň 1–5, roky praxe. Napojení na evropskou taxonomii **ESCO** (má češtinu i všechny cílové jazyky) → dovednosti jsou strojově porovnatelné s nabídkami. ➕
- **Vzdělání, certifikace, kurzy.**
- **Zájmy a koníčky:** foto, moto, cestování… s „hloubkou“ (hobby / pokročilý / poloprofi) a co z nich už umím (např. vlastní fotovýbava, řidičák A, znalost regionů).
- **Hodnoty a preference:** peníze vs. smysl vs. svoboda vs. jistota, tolerance rizika, kolik chci cestovat.
- ➕ **Import:** nahrání stávajícího CV (PDF/DOCX) nebo PDF exportu z LinkedInu → AI předvyplní profil.
- ➕ **Úplnost profilu** (progress bar) – motivuje doplnit data, ze kterých se pak lépe doporučuje.

### M4 Dotazníky – P1 (základ), P2 (rozšíření)
Několik krátkých dotazníků podle toho, co člověk právě řeší (tvůj nápad – rozpracováno):

| Dotazník | Délka | Výstup |
|---|---|---|
| **Onboarding** – „Kde teď jsem“ | 3–5 min | Výchozí profil, hlavní cíl (hledám práci / chci změnu / zvažuji zahraničí / chci podnikat / jen se rozhlížím) |
| **Ikigai** – čtyři kruhy | 10 min | První ikigai mapa: co miluješ, v čem jsi dobrý, co svět potřebuje, za co tě zaplatí; reflexní otázky |
| **Objevování** – zájmy a osobnost (inspirováno modelem RIASEC/Holland, nikoli kopie licencovaných testů) | 8–10 min | Typ osobnosti, oblasti, které mě baví |
| **Hodnoty a životní styl** | 5 min | Váhy pro doporučení (peníze/zábava/svoboda/stabilita) |
| **Přenositelné dovednosti** – „co z tvé práce umíš použít jinde“ | 5 min | Mapování dovedností na jiné obory |
| **Relokace** | 5 min | Země, jazyk, rodina, časový horizont |
| **Podnikatelský** | 5 min | Ochota riskovat, kapitál, nápad vs. žádný nápad |

- Dotazník jde přerušit a vrátit se k němu, lze ho opakovat (vývoj v čase).
- ➕ Adaptivní otázky: AI může doplnit 2–3 doplňující otázky podle předchozích odpovědí.

### M5 Kariérní průvodce / Discovery – P2 (jádro produktu)
- Doporučené **cesty** ve třech pásmech:
  1. **Blízké** – navazuje na hlavní kariéru (web dev → AI integrátor, UX engineer, solutions architect).
  2. **Hybridní** – hlavní dovednost + zájem (web dev + foto → tvůrce obsahu/foto-tech; web dev + moto + cestování → produkt pro moto turistiku).
  3. **Mimo obor** – jen ze zájmů (průvodce motocyklových tour na Sardinii, cestovní fotograf).
- Každá cesta ukazuje: popis, proč se mi hodí (vysvětlení – „protože máš X a baví tě Y“), shoda v %, budoucnost (z M6), platové pásmo (M7), zábava/naplnění, náročnost přechodu, **existující nabídky**, **firmy, které by mě mohly zaměstnat**, a ➕ **„Nikdo to nedělá? Vytvoř si to“** – návrh vlastního projektu (stručný koncept, cílovka, první 3 kroky, odhad příjmu, rizika).
- U každé cesty **ikigai skóre** (silné a slabé kruhy) a co je potřeba, aby chybějící kruh dorostl.
- Uložení cesty jako **„Můj cíl“** → navazuje M8 a M9.

### M6 AI radar – budoucnost profesí – P1 (statický obsah), P2 (personalizace)
Zvýrazněná sekce, jak chceš:
- **Žebříček ohrožených profesí** – riziko nahrazení AI/automatizací + odhadovaná **timeline** (do 1 / 2 / 3 / 5 let / dál), s rozlišením „zmizí“ vs. „promění se“ (častější případ).
- **Žebříček rostoucích profesí** – nové i existující, kterým roste význam a plat.
- **Detail profese:** které úkoly AI přebírá a které ne, co se naučit, aby člověk zůstal relevantní, výhled poptávky, platové trendy.
- **Osobní verze:** „Tvoje profese web developer – výhled“ + co konkrétně v mém profilu zvyšuje/snižuje odolnost.
- ➕ **Metodika a zdroje vždy viditelné** – nikdo neumí budoucnost předpovědět přesně, proto skóre skládáme z veřejných studií a značíme nejistotu (rozsah, ne jedno číslo). Zdroje: WEF Future of Jobs 2025, ILO (index expozice generativní AI), OECD, Cedefop (prognózy dovedností EU), Anthropic Economic Index, O*NET (popis úkolů profesí), data z nabídek (trend počtu inzerátů). Aktualizace čtvrtletně.
- ➕ Skvělé jako veřejný **SEO/GEO obsah**: každá profese = veřejná stránka (viz kap. 7).

### M7 Peníze vs. zábava – P2
- **Matice** profitabilita × naplnění (bublinový graf): osa X plat, osa Y „zábava“ dle mých hodnot, velikost = budoucnost.
- Platy podle země; ➕ přepočet na **kupní sílu / životní náklady** (1 000 € v Curychu ≠ 1 000 € v Seville) a ➕ hrubá → čistá orientačně.
- Zdroje: ČR – ISPV (MPSV), platy z inzerátů; zahraničí – Eurostat, data z Adzuna, inzeráty (např. v DE/AT/CH bývá plat v inzerátu povinný/častý).

### M8 Simulátor přechodu – P2/P3
- Vstup: současná profese → cílová cesta, kolik hodin týdně můžu učení věnovat, finanční rezerva.
- Výstup: **timeline přechodu** (např. 6–18 měsíců), fáze (učení → vedlejší projekt → částečný úvazek → plný přechod), **příjmová křivka** (kdy možný propad, kdy návrat), riziko „zůstat“ vs. „přejít“ ve vztahu k AI radaru.
- Scénáře vedle sebe (konzervativní / vyvážený / odvážný) a „co kdyby“ posuvníky.

### M9 Roadmapa kroků – P2
- Pro „Můj cíl“ vygeneruje plán: dovednosti k doplnění (gap analýza proti ESCO), kurzy/certifikace (odkazy), praktické projekty do portfolia, networking (komunity, akce), milníky.
- Kroky jako checklist s termíny → propojení s progresem (M13) a s trackerem (status „nejdřív se musím naučit X“).

### M10 Vyhledávání nabídek – P2
- Jednotné vyhledávání napříč zdroji (kap. 3), filtry: země, město + okruh, remote, plat, úvazek, jazyk, obor, shoda s profilem.
- **Skóre shody** (dovednosti, jazyk, lokalita, plat) + krátké AI zdůvodnění „proč ano / co ti chybí“.
- Deduplikace (stejná nabídka z více zdrojů).
- **Uložená hledání** → upozornění na nové nabídky (M12).
- Ruční přidání nabídky: vložím URL nebo text → AI vytáhne pozici, firmu, plat, požadavky. ➕ Bookmarklet / „Sdílet do JOB“ z mobilu (Web Share Target v PWA).

### M11 Sledované firmy (watchlist) – P1 (ruční), P2 (automatické hlídání)
- Seznam firem, které mě zajímají: název, web, země, obor, proč mě zajímá, kontaktní osoba, poznámky.
- Typ: **„hlídat pozice“** vs. **„chci je oslovit sám“** (i když nic nevypsali).
- Automatické hlídání kariérních stránek tam, kde to jde legálně a technicky (veřejné ATS feedy – Greenhouse, Lever, Ashby, Workable, Personio, Recruitee, SmartRecruiters…; jinde aspoň „sleduj změnu stránky“).
- ➕ **Doporučené firmy** podle profilu a cesty (např. moto-tour operátoři na Sardinii, AI agentury v Mnichově).
- ➕ Šablona **oslovovacího e-mailu / spontánní přihlášky** generovaná AI (odeslání vždy ručně uživatelem).

### M12 Notifikace – P2
- **Web push** do PWA (Android i iOS ≥ 16.4 – na iPhonu jen když je aplikace přidaná na plochu).
- E-mailový digest (denně / týdně), ➕ tiché hodiny, nastavení na úrovni každého uloženého hledání a firmy.
- Typy: nové nabídky, nová pozice u sledované firmy, připomínky z trackeru (follow-up po 7 dnech), milníky roadmapy, ➕ změna výhledu mé profese v AI radaru.

### M13 Tracker a progres – P1
- **Kanban** nabídek a firem se statusy (návrh, upravitelný):
  `Uloženo → Nejdřív se doučit → Připraveno k oslovení → Kontaktováno / Přihláška odeslána → Odpověď → Pohovor → Nabídka → Přijato / Odmítnuto / Zamítnuto`
- Ke každé položce: poznámky, kontakty, termíny, přiložené CV/dopis, historie změn.
- **Přehled progresu**: kolik oslovení, odpovědí, pohovorů (konverzní trychtýř), splněné kroky roadmapy, vývoj profilu v čase.
- ➕ Lehká gamifikace (série aktivity, milníky) – P3, volitelné.

### M14 CV a dokumenty – P2
- **Generátor CV do PDF** z profilu, několik šablon; varianty **podle země a jazyka** (DE/AT/CH tradičně tabulkový Lebenslauf často s fotkou, UK/US CV bez fotky a data narození, Europass formát).
- **Přizpůsobení na konkrétní nabídku** – AI zvýrazní relevantní zkušenosti (nikdy nevymýšlí nové).
- ➕ Motivační dopis, ➕ příprava na pohovor (typické otázky pro danou pozici) – P3.
### M14b Veřejný profil „Co umím a co bych rád dělal“ – P2
Vychází z tvého zadání: člověk nasbírá zkušenosti hlavně tím, čím se živí, ale to nemusí být to, co ho baví (např. foto, drony, video). Chybí mu místo, kde ukázat **co umí** a hlavně **co by rád dělal, kdyby se tomu mohl víc věnovat**.
- Volitelná veřejná stránka `czech-this.com/job/u/{přezdívka}` – výchozí stav **neveřejný**, uživatel zapíná sám a vybírá, které sekce ukázat.
- Sekce: krátké představení, **ikigai mapa**, „Čím se živím“ (zkušenosti), **„Co bych rád dělal“** (vysněné role a projekty, s čím chci pomoct), **portfolio** (galerie fotek, videa z YouTube/Vimeo, drony, projekty, odkazy), dovednosti, „otevřen/a“ štítky (spolupráce, brigáda, dobrovolnictví, mentoring, zakázky), kontaktní formulář (bez zveřejnění e-mailu).
- Rozlišení „profi“ a „začínám, ale baví mě to“ – aby i člověk bez praxe měl kde ukázat potenciál.
- ➕ Katalog/vyhledávání veřejných profilů (pro firmy a lidi, kteří hledají spolupracovníky) – P3.
- ➕ Volba indexace ve vyhledávačích (ano/ne), sdílecí karta pro sociální sítě (Open Graph), QR kód, PDF verze.
- Ochrana: anti-spam u kontaktního formuláře, nahlášení nevhodného obsahu, moderace v adminu, limity velikosti nahrávek (obrázky zmenšovat, videa jen jako odkaz/embed – hosting nemá na video kapacitu), GDPR (fotky s jinými lidmi, odvolání souhlasu = okamžité skrytí).
- Navazuje na CV (M14): z veřejného profilu jde jedním klikem vygenerovat PDF.

### M15 Relokace – P3 ➕
- Karty zemí: pracovní povolení (pozor: **CH** není v EU – volný pohyb osob, ale s registrací/povolením; **UK** po Brexitu vyžaduje pracovní vízum pro občany EU), uznávání kvalifikací, jazyk, daně a odvody orientačně, životní náklady, zdravotní pojištění.
- Napojení na EURES (oficiální evropský portál mobility).

### M16 Administrace – P1
Samostatná zaheslovaná část `/job/admin` (noindex, mimo sitemap), přihlášení jen pro roli admin (+ 2FA).
- **Přehled:** návštěvnost (tvůj skill „Statistiky návštěvnosti“), registrovaní uživatelé, aktivní uživatelé (den/týden/měsíc), nové registrace, spotřeba AI vůči rozpočtu.
- **Uživatelé:** seznam (hledání, filtr, stav účtu), detail bez citlivého obsahu profilu, blokace, smazání na žádost (GDPR), export.
- **Analytika produktu (agregovaně, anonymizovaně):** co lidé řeší – hlavní cíle z onboardingu, nejčastější současné a cílové profese, oblíbené země, ikigai „nejslabší kruh“, dokončenost dotazníků, trychtýř registrace → onboarding → zvolený cíl → první oslovení → pohovor, nejsledovanější firmy, využití funkcí, notifikace (odesláno/otevřeno). Data z vlastní tabulky událostí v MariaDB, žádný externí tracker; malé skupiny (pod 5 lidí) se nezobrazují.
- **Blog / články:** tvorba a úprava článků (CZ + EN), viz M17.
- **AI:** rozpočet, kvóty, modely, log nákladů (kap. 4.2), schvalování AI textů pro AI radar.
- **Zdroje dat:** zapnutí/vypnutí konektorů, stav importů, chyby.
- **Moderace:** nahlášené veřejné profily a zprávy.

### M17 Blog a články – P1 (výpis a detail), P2 (kategorie, štítky, autoři)
- **Homepage:** blok „Z blogu“ se **6 posledními články**.
- **Výpis článků** `/job/blog` (stránkování, kategorie, štítky, hledání) a **detail článku** `/job/blog/{slug}` (obsah, autor, datum, doba čtení, obsah článku/TOC, související články, sdílení, CTA do aplikace).
- **Editor v administraci:** titulek, perex, obsah (bloky: nadpis H2/H3, odstavec, obrázek, citace, seznam, CTA), úvodní obrázek + share obrázek 1200×630, kategorie, štítky, SEO (title, description, slug), stav koncept/naplánováno/publikováno, jazyková verze CZ/EN. Volitelně AI pomocník na osnovu a SEO popisky (OpenAI, v rámci rozpočtu).
- SEO/GEO: `Article`/`BlogPosting` JSON-LD, sitemap se generuje automaticky po publikaci, RSS feed, hreflang.
- Témata: budoucnost profesí, AI a práce, kariérní přechody, ikigai, práce v zahraničí – zároveň zdroj organické návštěvnosti.

### Ikony
Vizuální jazyk podle aktuálního czech-this.com: **origami ikony** ze skládaného papíru (grafitové plochy ve dvou odstínech podél přehybu + žlutý akcentový díl, jemný stín), stejně jako navigace webu a tukan Tuk. Starší izometrické kostky z design systému nepoužíváme. Pro JOB je sada 15 ikon: 5 ve stylu navigace webu (home, work, about, blog, contact) a 10 nových (ikigai, cesty, radar, firmy, tracker, cv, profil-verejny, uzivatele, simulator, statistiky). V kódu budou jako inline SVG sprite; čárové ikony jen pro ovládání.

---

## 3. Zdroje pracovních nabídek – co jde a co ne

### 3.1 Právní rámec (důležité, tohle bylo v zadání opomenuté)
- **Podmínky užití portálů** většinou zakazují automatizované stahování (scraping). Porušení = riziko zablokování, výzvy k ukončení, náhrady škody.
- **Zvláštní právo pořizovatele databáze** (autorský zákon č. 121/2000 Sb., §88 a násl.; EU směrnice 96/9/ES) chrání databáze inzerátů jako celek – opakované vytěžování podstatné části je protiprávní.
- **GDPR** – inzeráty obsahují jména a kontakty recruiterů; ukládat jen nezbytné, mazat po expiraci.
- **Závěr:** stavíme na **oficiálních API, partnerských feedech a agregátorech**, scraping vynecháváme. Kde API není, nabízíme **chytré odkazy** (předvyplněné vyhledávání na daném portálu) + **ruční přidání** nabídky uživatelem.

### 3.2 Návrh zdrojů (k ověření ve Fázi 0)

| Zdroj | Země | Přístup | Poznámka |
|---|---|---|---|
| **Adzuna API** | UK, DE, AT, CH, IT, ES (+ další) | Oficiální API, registrace klíče | Nejlepší „jeden klíč na 6 zemí“, má i platová data. Ověřit limity a podmínky atribuce. |
| **Bundesagentur für Arbeit – Jobsuche API** | DE | Veřejné API | Největší databáze v DE. |
| **Úřad práce ČR / MPSV – volná pracovní místa** | CZ | Otevřená data | Oficiální, ale převaha méně kvalifikovaných pozic. |
| **EURES** | celá EU + CH | Portál EU | Ověřit dostupnost API/feedu pro třetí strany. |
| **Jooble REST API** | CZ + všechny cílové | Partnerské API | Agregátor, pokrývá i CZ portály. |
| **Careerjet API** | více zemí | Partnerské API | Agregátor, k ověření. |
| **Reed API** | UK | Oficiální API | K ověření aktuálnosti. |
| **InfoJobs API** | ES | Developer API | K ověření. |
| **AMS eJob-Room** | AT | Oficiální portál | Ověřit API. |
| **job-room.ch (SECO)** | CH | Oficiální portál | Ověřit API. |
| **ATS veřejné feedy** (Greenhouse, Lever, Ashby, Workable, Personio, Recruitee, SmartRecruiters, Teamio?) | firmy kdekoli | Veřejné JSON/XML kariérních stránek | Ideální pro **watchlist firem**. |
| **Jobs.cz, Prace.cz (Alma Career), StartupJobs.cz, Profesia** | CZ | Bez veřejného API | Jen chytré odkazy + ruční přidání; případně jednat o partnerství. |
| **LinkedIn, Indeed, Glassdoor, StepStone, XING** | vše | Bez API pro tento účel, scraping zakázán | Jen odkazy + ruční přidání (sdílení URL do JOB). |

### 3.3 Navržené portály podle zemí (k odsouhlasení)
Legenda: **API** = napojíme automaticky · **Odkaz** = chytrý odkaz s předvyplněným hledáním + ruční přidání nabídky.

| Země | Portály |
|---|---|
| 🇨🇿 CZ | Jobs.cz (Odkaz), Prace.cz (Odkaz), StartupJobs.cz (Odkaz, ověřit feed), Profesia.cz (Odkaz), Úřad práce ČR (API/otevřená data), Jooble (API), LinkedIn (Odkaz) |
| 🇩🇪 DE | Bundesagentur für Arbeit (API), Adzuna (API), StepStone (Odkaz), XING (Odkaz), Arbeitnow (ověřit veřejné API), LinkedIn/Indeed (Odkaz) |
| 🇦🇹 AT | Adzuna (API), AMS eJob-Room (ověřit), karriere.at (Odkaz), derStandard Karriere (Odkaz) |
| 🇨🇭 CH | Adzuna (API), job-room.ch / SECO (ověřit), jobs.ch a jobup.ch (Odkaz) |
| 🇮🇹 IT | Adzuna (API), InfoJobs.it (Odkaz), EURES, LinkedIn/Indeed (Odkaz) |
| 🇪🇸 ES | Adzuna (API), InfoJobs.net (ověřit developer API), Tecnoempleo – IT pozice (Odkaz), EURES |
| 🇬🇧 UK | Adzuna (API), Reed (ověřit API), Totaljobs a CV-Library (Odkaz), Guardian Jobs (Odkaz) |
| 🌍 Remote | Remotive a Remote OK (ověřit veřejné API), We Work Remotely (Odkaz/RSS) |
| 🏍️ Sezónní a cestovní práce | Sezónní práce průvodců a v turismu – Adzuna/EURES hledání + kariérní stránky cestovek (viz watchlist) |

### 3.4 Startovací watchlist firem (příklady k odsouhlasení)
Seznam slouží jako předvyplněná nabídka „Doporučené firmy“ – uživatel si vybere, co sledovat. U každé firmy ve F0/F3 ověříme kariérní stránku a ATS feed.

| Oblast (vazba na tvůj profil) | Příklady firem |
|---|---|
| Web a AI produkty v CZ (hlavní kariéra) | Apify, Make, Productboard, Mews, Rohlik Group, Seznam.cz, Kiwi.com, Smartsupp |
| AI a tech v DACH | DeepL (Kolín), Aleph Alpha (Heidelberg), Black Forest Labs (Freiburg), Google Zürich |
| Moto a outdoor aplikace (web dev + moto) | Calimoto (DE, moto navigace), komoot (DE, outdoor plánování tras) |
| Moto cestování a tour operátoři (moto + cestování) | Edelweiss Bike Travel (AT), IMTBike (ES), Hertz Ride (EU) |
| Drony a letecké snímkování (drony + foto) | Wingtra (CH), Flyability (CH), Quantum-Systems (DE) |
| Cestování a zážitky (cestování + web) | GetYourGuide (Berlín), Kiwi.com (Brno) |

### 3.5 Data pro AI radar a platy
ESCO (taxonomie profesí a dovedností, API, CZ i ostatní jazyky), O*NET (úkoly profesí), WEF Future of Jobs 2025, ILO GenAI exposure, OECD, Cedefop, Anthropic Economic Index, ISPV (platy ČR), Eurostat, ČSÚ. Ukládáme kurátorovaný dataset v DB, ne živé dotazy.

---

## 4. AI vrstva

### 4.1 Kde AI použít
| Úloha | Typ | Frekvence |
|---|---|---|
| Rozbor CV / nabídky (extrakce do struktury) | malý rychlý model | na akci |
| Mapování dovedností na ESCO | malý model + číselník | na akci |
| Zdůvodnění shody s nabídkou | malý model | na zobrazení detailu (cache) |
| Doporučení kariérních cest, „vytvoř si sám“ | větší model | pár× za měsíc na uživatele |
| Profily profesí pro AI radar | větší model + lidská kontrola | čtvrtletně, **sdílené pro všechny** |
| Roadmapa, simulátor (text) | větší model | na akci |
| CV na míru, dopis | střední model | na akci |

### 4.2 Poskytovatel, náklady a limity
- **Poskytovatel: OpenAI.** Levnější rychlý model na extrakci a párování, výkonnější na doporučení a delší texty. Konkrétní modely a ceny vybereme ve F0 podle aktuální nabídky OpenAI. Volání přes PHP (cURL nebo oficiální/komunitní knihovna), API klíč jen v konfiguraci mimo Git.
- Z nabídky OpenAI využijeme i **embeddings** (vektorové porovnání profilu s nabídkami a profesemi – přesnější párování než jen klíčová slova; vektory uložené v MariaDB, porovnání v PHP na předfiltrovaných kandidátech) a bezplatné **Moderation API** (kontrola textů ve veřejných profilech a kontaktním formuláři).
- **Nastavení v administraci (tvoje rozhodnutí):**
  - měsíční **strop rozpočtu** celé služby (po dosažení se AI funkce přepnou do omezeného režimu a dostaneš upozornění, např. při 50 / 80 / 100 %),
  - **kvóty na uživatele** (počet AI akcí denně/měsíčně, zvlášť pro levné a drahé úlohy),
  - výběr modelu pro každý typ úlohy (bez zásahu do kódu),
  - přehled spotřeby: náklady po dnech, úlohách a uživatelích.
- Úspory: **sdílený obsah generovat jednou** (profese, trendy), cache výsledků, dávkové zpracování přes noc (OpenAI Batch API je levnější), párování nabídek nejdřív levně v DB a AI jen na top výsledky.
- Úspory: **sdílený obsah generovat jednou** (profese, trendy), cache výsledků, prompt caching, dávkové zpracování přes noc (batch API), párování nabídek nejdřív levně v MySQL (dovednosti, filtry) a AI jen na top výsledky.
- **Kvóty na uživatele** (např. X AI akcí měsíčně zdarma), log nákladů v adminu, nouzová brzda při překročení rozpočtu.
- Bezpečnost: text inzerátů je cizí obsah → ochrana proti prompt injection (AI z inzerátu jen extrahuje data, nikdy neprovádí „pokyny“ z něj).
- Transparentnost: označení „vygenerováno AI“, u odhadů budoucnosti vždy disclaimer a zdroje.

---

## 5. Technická architektura (Webglobe)

### 5.1 Stack
- **Hosting:** Webglobe Max – PHP 8.3, `memory_limit` 512 MB, 20 PHP workerů, neomezeně databází, e-maily max. 100 za minutu (pro digesty veřejné služby to časem nebude stačit → transakční e-mailová služba, viz níže). Cron je k dispozici, SSH ne. `max_execution_time` 1800 s stačí na dávkové stahování nabídek. **Rozšíření:** obrazovka PHP nastavení u Webglobe ukazuje jen proměnné php.ini, ne nainstalovaná rozšíření, takže `gmp` a `intl` tam vidět nejsou. Ve F0 nahrajeme na chvíli testovací skript (`get_loaded_extensions()`, chráněný heslem a hned smazaný) a ověříme `openssl`, `gmp`, `intl`, `mbstring`, `gd`/`imagick`, `curl`, `sodium`, `pdo_mysql`. Záložní řešení: web push funguje i bez `gmp` (jen pomaleji podepisuje, u nás nevadí); bez `intl` použijeme vlastní formátování data/měn a řazení přes kolaci MariaDB.
- **Backend:** PHP 8.3 podle tvého standardu – vlastní lehká struktura (router, PDO s připravenými dotazy, šablony jako znovupoužitelné komponenty: PHP šablona + LESS + JS pod stejným názvem). Pár knihoven přes Composer (PDF, web push, e-mail), sestavených lokálně a nahraných i se složkou `vendor` přes FTP. Framework (Nette/Slim) jen pokud ho budeš chtít – otázka č. 3.
- **DB:** MariaDB, utf8mb4, InnoDB, fulltext indexy pro vyhledávání.
- **Frontend:** LESS s třídami podle BEM → CSS (kompilace **při buildu lokálně**, na server jde jen hotové minifikované CSS), proměnné (barvy, písma, rozestupy, breakpointy) na jednom místě, vanilla JS v samostatných souborech (ES moduly), grafy přes malou knihovnu (Chart.js) nebo vlastní SVG, drag&drop kanbanu SortableJS. Fonty lokálně ve WOFF2. Bez těžkého SPA → rychlé, SEO-friendly, jednoduché na hostingu.
- **PDF:** mPDF nebo Dompdf (plná podpora češtiny, šablony HTML/CSS). Headless Chrome na sdíleném hostingu nepoběží.
- **Web push:** knihovna `minishlink/web-push` (VAPID) – potřebuje PHP rozšíření openssl (+ ideálně gmp) → ověřit na Webglobe.
- **E-maily:** na start SMTP Webglobe; pro veřejnou službu transakční služba (Brevo, Mailgun, Postmark…) kvůli limitu 100/min a doručitelnosti. SPF, DKIM, DMARC.
- **Úlohy na pozadí:** cron (ověřit minimální interval na Webglobe) + **fronta v DB** (tabulka jobs): stahování nabídek, párování, notifikace, AI dávky. Žádné trvalé procesy.

### 5.2 Nasazení do podsložky /job
- Konfigurace `base path = /job`, všechny URL relativní k ní.
- PWA: `manifest.webmanifest` se `start_url` a `scope` = `/job/`, service worker umístěný v `/job/` (scope).
- Ověřit, jak je postaven zbytek czech-this.com (sdílené přihlášení? stejný design? kolize .htaccess).
- Prostředí: lokální vývoj (DDEV) → staging (např. `/job-staging` s heslem) → produkce. Nasazení přes FTP, kód v Gitu.
- Projektové soubory podle standardu: `README.md`, `DEPLOY.md` (build, FTP, konfigurace, migrace DB, cron, zálohy, názvy klíčů), `.gitignore`, `config.example.php`. VAPID privátní klíč a API klíč OpenAI nikdy v Gitu.

### 5.3 Bezpečnost
HTTPS, argon2id, CSRF tokeny, PDO prepared statements, centrálně nastavené bezpečnostní hlavičky (CSP s nonce/hash bez `unsafe-inline`, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, `frame-ancestors`, HSTS po ověření HTTPS), rate limiting přihlášení a AI endpointů, šifrování citlivých polí, zálohy DB (denně), audit log.

---

## 6. Datový model (první návrh)

```
users (id, email, password_hash, name, locale, country, created_at, verified_at, role)
auth_providers (user_id, provider, provider_uid)
sessions / magic_links / password_resets
consents (user_id, type, granted_at, revoked_at)

profiles (user_id, headline, location, relocate_countries JSON, work_mode, min_salary, currency, availability)
experiences (id, user_id, title, company, from, to, description, esco_occupation_id)
educations, certifications
skills (id, esco_uri, name_cs, name_en, …)            -- číselník
user_skills (user_id, skill_id, level, years, source)
interests (id, name, category) / user_interests (user_id, interest_id, depth, notes)
languages / user_languages (user_id, lang, cefr)
values_profile (user_id, money, fun, freedom, stability, risk, travel)
ikigai (user_id, love JSON, good_at JSON, world_needs JSON, paid_for JSON, reflections TEXT, updated_at)
personal_goals (id, user_id, title, ikigai_circle, done_at)
public_profiles (user_id, slug, is_public, indexable, sections JSON, bio, dream_roles JSON, open_to JSON)
portfolio_items (id, user_id, type[foto|video|projekt|odkaz], title, media_path, embed_url, description, sort, is_public)
profile_messages (id, profile_user_id, sender_name, sender_email, body, created_at, spam_score)
reports (id, target_type, target_id, reason, status)

questionnaires (id, code, version) / questions / answers (user_id, question_id, value, answered_at)
questionnaire_results (user_id, questionnaire_id, result JSON, created_at)

occupations (id, esco_uri, isco_code, names…, description)
occupation_outlook (occupation_id, country, ai_risk_min, ai_risk_max, horizon, demand_trend, salary_p25/p50/p75, sources JSON, valid_from, reviewed_by)
career_paths (id, user_id, type[blízká|hybridní|mimo obor|vlastní projekt], occupation_id NULL, title, rationale, match, status)
goals (id, user_id, career_path_id, target_date)
roadmap_steps (id, goal_id, title, type, due, done_at, link)
simulations (id, user_id, goal_id, params JSON, result JSON)

job_sources (id, code, country, type, enabled, last_run, config)
jobs (id, source_id, external_id, url, title, company_id, location, country, remote, salary_min/max, currency, description, posted_at, expires_at, hash_dedup)
job_skills (job_id, skill_id)
companies (id, name, website, country, industry, ats_type, ats_slug, size)
saved_searches (id, user_id, query JSON, notify_channel, frequency)
watchlist (user_id, company_id, mode[hlídat|oslovit], reason, contact_name, contact_email, notes)

tracker_items (id, user_id, job_id NULL, company_id NULL, custom_title, status, priority, next_action_at, notes)
tracker_events (id, item_id, from_status, to_status, note, created_at)

articles (id, lang, slug, title, perex, body JSON, cover_path, share_path, category_id, status[draft|scheduled|published], published_at, author_id, seo_title, seo_description, translation_of)
article_categories (id, lang, slug, name) / article_tags (article_id, tag)
events (id, user_id_hash, type, props JSON, created_at)   -- produktová analytika, pseudonymizovaná
documents (id, user_id, type[cv|dopis], template, lang, data JSON, pdf_path, created_at)
push_subscriptions (id, user_id, endpoint, p256dh, auth, ua, created_at)
notifications (id, user_id, type, payload JSON, sent_at, read_at, channel)
ai_calls (id, user_id, task, model, tokens_in, tokens_out, cost, created_at)
ai_settings (task, model, enabled)  /  app_settings (key, value)   -- měsíční strop rozpočtu, kvóty, prahy upozornění
embeddings (entity_type, entity_id, model, vector BLOB, updated_at)
queue_jobs (id, type, payload, run_at, attempts, status)
```

---

## 7. SEO, GEO, přístupnost, mobil, jazyky

- **SEO:** landing + veřejné stránky profesí (`/job/profese/web-developer` – „Budoucnost profese web developer 2027–2031“), stránky zemí („Práce v Německu pro Čechy“), blog/novinky (navázat na czech-this.com). Schema.org (`Occupation`, `FAQPage`, `Article`, `Organization`), sitemap, kanonické URL, rychlost (Core Web Vitals). Dashboard `noindex`.
- **GEO (vyhledávání přes AI):** jasně strukturované odpovědi, FAQ, citované zdroje a data, `llms.txt`, aktuální datum aktualizace u každé profese – AI asistenti pak rádi citují.
- **Přístupnost:** WCAG 2.2 AA – kontrast, ovládání klávesnicí, aria u grafů (+ tabulková alternativa ke grafům), formuláře s popisky, respektování „omezit animace“.
- **Mobil:** mobile-first dashboard (spodní navigace), PWA instalace, offline náhled uložených nabídek a trackeru, web push, sdílení nabídky do aplikace.
- **Jazyky (i18n) ➕:** návrh CZ + EN od začátku (texty v překladových souborech), DE později. Hreflang. Data (profese, dovednosti) vícejazyčně přes ESCO.
- **Statistiky návštěvnosti:** podle standardu stránka se statistikami v administraci přes tvůj skill „Statistiky návštěvnosti“. V téhle plánovací relaci není načtený; použije se při stavbě (F2), pokud bude v relaci dostupný – jinak se ozvu, nic vlastního potichu stavět nebudu.
- **Právní dokumenty pro veřejnou službu ➕:** podmínky užívání, zásady ochrany osobních údajů, informace o zpracování AI (OpenAI jako zpracovatel, přenos dat do USA), cookies jen nezbytné.

---

## 7a. Směr designu

Vychází z czech-this.com a tvých referencí (soft UI karty, skleněný dashboard, žluto-černé dashboardy Crextio a Tino).

- **Základ z czech-this.com:** světle šedé pozadí, bílé/světlé karty s **měkkými stíny** (neumorfní „vystouplé“ a „vtlačené“ prvky), výrazný **žlutý akcent**, tmavý text, výrazné tučné nadpisy, malé popisky v monospace stylu `[ TAG ]`, levá postranní navigace s ikonami. Písma převezmeme z czech-this.com (lokálně, WOFF2).
- **Z referencí:** velká čísla pro KPI (počet oslovení, shoda %, roky do změny), **černé kontrastní karty** pro to nejdůležitější (aktivní úkol, „Můj cíl“), pilulkové přepínače a štítky, jemný žlutý gradient v pozadí dashboardu, progress bary a prstencové grafy, ilustrované karty (u kariérních cest a zemí).
- **Ikigai mapa:** čtyři prolínající se kruhy jako středobod dashboardu, každý v jemném odstínu, průnik zvýrazněný žlutou. Motiv kruhů lze použít i v logu/favicon JOB.
- **Stíny s rozumem (přístupnost):** čistý neumorfismus má slabý kontrast hranic. Interaktivní prvky proto dostanou i jemný obrys nebo tmavší text, viditelný focus a kontrast WCAG 2.2 AA. Žlutá jen jako pozadí s tmavým textem, nikdy jako barva textu na světlém.
- **Landing page:** stejný jazyk jako czech-this.com (hero, karty funkcí, „živé“ ukázky dashboardu, žlutý CTA blok), víc ilustrací a scroll animací.
- **Dashboard:** mřížka karet (bento), na mobilu spodní navigace a karty pod sebou.
- **Tmavý režim:** až po spuštění (neumorfní stíny je v tmavém režimu potřeba navrhnout zvlášť).

## 8. Roadmapa (fáze)

| Fáze | Obsah | Výsledek |
|---|---|---|
| **F0 – Příprava** | Odpovědi na otázky, ověření Webglobe (PHP, cron, rozšíření, SSH), registrace API (Adzuna, BA, Jooble…), právní kontrola zdrojů, rozpočet AI, výběr frameworku, informační architektura a wireframy | Schválené zadání + wireframy |
| **F1 – Design** | Design systém (barvy, typografie, komponenty, světlý/tmavý režim), UI landing + klíčové obrazovky dashboardu, prototyp | Schválená grafika |
| **F2 – MVP** | Kostra aplikace, **administrace (přehled, uživatelé, statistiky, blog)**, **blog na webu (homepage 6 článků, výpis, detail)**, přihlášení, profil + import CV, onboarding a **ikigai dotazník + ikigai mapa**, ruční přidávání nabídek, **tracker (kanban)**, **watchlist firem**, AI radar (statický kurátorovaný obsah top ~50 profesí), landing page, PWA základ | Použitelné pro tebe každý den |
| **F3 – Nabídky a notifikace** | Konektory zdrojů (Adzuna, BA, ÚP ČR, Jooble, ATS feedy), deduplikace, skóre shody, uložená hledání, hlídání firem, **web push + e-mail digest** | Automatický přísun nabídek na mobil |
| **F4 – Průvodce a AI** | Rozšířené dotazníky, kariérní cesty (blízké/hybridní/mimo obor/vlastní projekt), personalizovaný AI radar, matice peníze×zábava, roadmapa kroků | Jádro „objevování“ |
| **F5 – Simulátor, CV a veřejný profil** | Simulátor přechodu, generátor CV (PDF, varianty dle zemí), přizpůsobení CV, oslovovací e-maily, **veřejný profil s portfoliem** | Kompletní cesta od nápadu k přihlášce |
| **F6 – Růst** | Veřejné SEO stránky profesí a zemí, EN/DE verze, relokační karty, gamifikace, admin statistiky, výkon a bezpečnostní audit | Připraveno pro veřejnost |

Pořadí F3/F4 lze prohodit, pokud je pro tebe důležitější objevování než hlídání nabídek.

---

## 9. Rizika

| Riziko | Dopad | Opatření |
|---|---|---|
| Nedostupnost API českých portálů | Slabší pokrytí CZ | ÚP ČR + Jooble + ATS + chytré odkazy + ruční přidání; jednat o partnerství |
| Nepřesné předpovědi AI radaru | Ztráta důvěry, špatná rozhodnutí uživatelů | Rozsahy místo čísel, zdroje, datum, disclaimer, lidská kontrola |
| Náklady na AI při růstu uživatelů | Finanční | Kvóty, cache, sdílený obsah, levné modely, rozpočtová brzda |
| Omezení sdíleného hostingu (cron, výkon, rozšíření) | Technický | Ověřit ve F0, případně managed VPS u Webglobe |
| iOS push jen po přidání na plochu | Uživatelé na iPhonu nedostanou upozornění | Návod v aplikaci + e-mailová záloha |
| GDPR (citlivé kariérní údaje) | Právní | Minimalizace dat, souhlasy, export/smazání, zpracovatelské smlouvy (AI, e-mail) |
| Rozsah projektu | Nikdy nedokončeno | Striktní MVP, fáze s použitelným výsledkem |

---

## 10. Otevřené otázky pro tebe

**Rozsah a byznys**
1. ~~Veřejná, nebo jen pro tebe?~~ → **veřejná, zatím zdarma, provozovatel Andy.**
2. ~~Rozpočet na AI~~ → **nastavíš v administraci, AI = OpenAI, API účet existuje.**

**Technika**
3. Framework: podle tvého standardu navrhuju čisté PHP s vlastní lehkou strukturou. Souhlasíš, nebo chceš Nette/Slim? Je nějaký existující kód (např. z czech-this.com), na který navázat?
4. ~~Tarif~~ → **Webglobe Max, cron ano, SSH ne.** Rozšíření ověříme testovacím skriptem ve F0.
5. Na čem běží současný czech-this.com? Má JOB sdílet přihlášení, hlavičku/patičku a vizuální styl s hlavním webem, nebo být vizuálně samostatný?
6. ~~Poskytovatel AI~~ → **OpenAI.**

**Data a zdroje**
7. ~~Portály~~ → **navrženo v kap. 3.3** – stačí potvrdit nebo škrtnout/doplnit.
8. ~~Firmy~~ → **startovací seznam v kap. 3.4** – stačí potvrdit nebo doplnit.
9. Je OK, že AI radar bude založený na veřejných studiích + AI odhadech s uvedením zdrojů a nejistoty?

**Funkce**
10. Přihlášení: stačí e-mail + Google, nebo chceš i LinkedIn/Apple?
11. Jak často chceš upozornění (okamžitě / denně / týdně) a jestli i e-mailem?
12. CV: jaké jazyky, s fotkou nebo bez, máš oblíbený styl/vzor?
13. U „vytvoř si to sám“: stačí koncept a první kroky, nebo chceš i jednoduchý podnikatelský plán (náklady, ceny, cílovka)?
14. ~~Statistiky~~ → **tvůj skill „Statistiky návštěvnosti“.**
15. Jazyky rozhraní: CZ + EN stačí, nebo i DE (případně IT/ES)?

**Ikigai a veřejný profil**
16. ~~Ikigai jako značka?~~ → **princip uvnitř aplikace, do brandu volitelně.**
17. Veřejné profily: jen prezentace a kontaktní formulář, nebo i katalog, ve kterém firmy a lidé mohou profily vyhledávat?
18. Portfolio: stačí fotky nahrané na server a videa přes YouTube/Vimeo odkazy? (Videa na Webglobe hostovat nedoporučuji.)

**Design**
19. ~~Design~~ → **navázat na czech-this.com, soft UI se stíny** (kap. 7a).

---

## 11. Další krok
Po tvých odpovědích: (1) doplním plán o rozhodnutí, (2) připravím informační architekturu (mapa obrazovek) a wireframy dashboardu a landing page, (3) navrhneme design systém a grafiku.
