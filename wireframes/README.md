# JOB – mapa obrazovek a wireframy (v1, 16. 12. 2026)

Wireframy (návrhové plátno, design systém Czech Th!s): https://claude.ai/artifact/NbJGvPF3i3vzP8MdSyG7tn

Artboardy: Mapa obrazovek · Landing page (desktop, responzivní) · Dashboard (desktop) · Dashboard (mobil).
Čísla a firmy v ukázkách jsou ilustrační.

## Mapa obrazovek

### Veřejné (indexované)
| Obrazovka | URL |
|---|---|
| Homepage / landing | /job/ |
| Profese (SEO stránky) | /job/profese/{slug} |
| AI radar – žebříčky | /job/ai-radar |
| Práce v zemích | /job/zeme/{cc} |
| Veřejný profil uživatele | /job/u/{nick} |
| FAQ, podmínky, GDPR | /job/o-sluzbe |

### Účet a onboarding
| Obrazovka | URL |
|---|---|
| Registrace / přihlášení | /job/prihlaseni |
| Magic link, Google OAuth | /job/auth/* |
| Onboarding dotazník | /job/start |
| Ikigai dotazník | /job/start/ikigai |
| Import CV / LinkedIn | /job/start/import |

### Dashboard – já (noindex)
Přehled /job/app · Profil /app/profil · Ikigai /app/ikigai · Dotazníky /app/dotazniky · Kariérní cesty /app/cesty · Můj cíl + roadmapa /app/cil · Simulátor /app/simulator · AI radar osobní /app/radar · Peníze × zábava /app/matice

### Dashboard – hledání (noindex)
Nabídky /app/nabidky · Uložená hledání /app/hlidani · Firmy /app/firmy · Tracker /app/tracker · CV /app/cv · Můj veřejný profil /app/verejny-profil · Notifikace /app/upozorneni · Nastavení a GDPR /app/nastaveni · Admin (AI rozpočet, statistiky) /job/admin

(`/app/...` = `/job/app/...`)

## Doplněno ve v0.5 (blog, administrace, ikony)

| Obrazovka | URL | Artboard |
|---|---|---|
| Výpis článků | `/job/blog` | BlogList |
| Detail článku | `/job/blog/{slug}` | BlogDetail |
| Admin – přehled a statistiky | `/job/admin` | AdminOverview |
| Admin – editor článku | `/job/admin/clanky/{id}` | AdminArticle |

Úvodní strana nově obsahuje sekci se 6 posledními články.

**Ikony:** origami styl podle aktuálního czech-this.com (grafit ve dvou odstínech + žlutý díl). 5 ve stylu navigace webu (home, about, work, blog, contact) + 10 nových pro JOB (ikigai, cesty, radar, firmy, tracker, cv, profil-verejny, uzivatele, simulator, statistiky). Artboard Icons; komponenta JobIcon.
