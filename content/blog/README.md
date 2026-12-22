# Články pro blog Job Ikigai

6 článků, každý česky a anglicky. Jeden soubor = jeden řádek tabulky `articles`. Vše je ve stavu `draft`, nic není zveřejněné.

Název souboru: `{pořadí}-{translation_key}.{jazyk}.json`

| Pole | Kam patří |
|---|---|
| `lang`, `slug`, `title`, `perex`, `seo_title`, `seo_description`, `reading_minutes`, `status`, `published_at`, `cover_path`, `cover_alt` | stejnojmenné sloupce v `articles` |
| `body` | sloupec `body` (JSON), pole bloků `{type, text}` pro `App\Core\Blocks`; použité typy: `p`, `h2`, `h3`, `list`, `callout` |
| `category_slug` | `article_categories.slug` → `category_id` |
| `tags` | řádky v `article_tags` |
| `translation_key` | spojuje jazykové verze: nejdřív vložit `cs`, jeho `id` pak zapsat do `translation_of` anglické verze |
| `order` | navržené pořadí čtení, v databázi se neukládá |

## Na co dát pozor
- Odkazy uvnitř aplikace jsou zapsané i s předponou `/job` (anglicky `/job/en`), protože `Blocks::inline()` ji sám nedoplňuje.
- Články na sebe odkazují přes `slug`. Zveřejnit je společně, nebo při změně adresy upravit i odkazy.
- Úvodní obrázky (1600 × 900, WebP) jsou v `covers/`. Před importem je zkopírovat do `assets/img/blog/`, kam míří `cover_path`. Složka `content/blog` je z webu nepřístupná a `uploads/` se neukládá do Gitu.
- `reading_minutes` je orientační, správnou hodnotu dá `Blocks::readingMinutes()`.
- Čísla a zdroje byly ověřené 22. 12. 2026. Texty 03 a 06 stojí na datech z let 2025 a 2026, za rok je projít znovu.
- Složka má vlastní `.htaccess` (`Require all denied`), aby koncepty po nahrání na FTP nešly otevřít z webu.
