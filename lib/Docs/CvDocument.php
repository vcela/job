<?php
declare(strict_types=1);

namespace App\Docs;

use App\Ai\CvTailor;
use App\Repos\Jobs;
use App\Repos\Tracker;

/**
 * Turns the profile and the settings from the query string into the data of a printable CV.
 * Nothing is stored and nothing is invented: tailoring only reorders and marks what is already there.
 */
final class CvDocument
{
    public const VARIANTS = ['europass', 'de', 'uk'];
    public const LOOKS = ['clean', 'bold'];
    public const LANGS = ['cs', 'en'];
    public const SECTIONS = ['summary', 'experience', 'skills', 'languages', 'education', 'interests'];
    public const LIMITS = ['name' => 120, 'phone' => 40, 'city' => 120, 'email' => 190, 'about' => 700];

    private const ORDER = [
        'europass' => ['summary', 'experience', 'education', 'skills', 'languages', 'interests'],
        'de' => ['summary', 'experience', 'education', 'skills', 'languages', 'interests'],
        'uk' => ['summary', 'skills', 'experience', 'education', 'languages', 'interests'],
    ];

    private const LABELS = [
        'cs' => [
            'title_europass' => 'Životopis', 'title_de' => 'Životopis', 'title_uk' => 'Životopis',
            'summary' => 'Profil', 'experience' => 'Pracovní zkušenosti', 'education' => 'Vzdělání', 'skills' => 'Dovednosti',
            'languages' => 'Jazyky', 'interests' => 'Zájmy', 'personal' => 'Osobní údaje', 'name' => 'Jméno',
            'city' => 'Bydliště', 'phone' => 'Telefon', 'email' => 'E-mail', 'hard' => 'Odborné', 'soft' => 'Měkké',
            'years_1' => '{n} rok', 'years_2' => '{n} roky', 'years_5' => '{n} let',
            'photo' => 'Fotografie', 'signature' => 'Podpis',
        ],
        'en' => [
            'title_europass' => 'Curriculum vitae', 'title_de' => 'Curriculum vitae', 'title_uk' => 'CV',
            'summary' => 'Profile', 'experience' => 'Work experience', 'education' => 'Education', 'skills' => 'Skills',
            'languages' => 'Languages', 'interests' => 'Interests', 'personal' => 'Personal details', 'name' => 'Name',
            'city' => 'Location', 'phone' => 'Phone', 'email' => 'E-mail', 'hard' => 'Professional', 'soft' => 'Personal',
            'years_1' => '{n} year', 'years_2' => '{n} years', 'years_5' => '{n} years',
            'photo' => 'Photo', 'signature' => 'Signature',
        ],
    ];

    private const LANGUAGE_NAMES = [
        ['Čeština', 'Czech'], ['Slovenština', 'Slovak'], ['Angličtina', 'English'], ['Němčina', 'German'],
        ['Francouzština', 'French'], ['Španělština', 'Spanish'], ['Italština', 'Italian'], ['Polština', 'Polish'],
        ['Ruština', 'Russian'], ['Ukrajinština', 'Ukrainian'], ['Maďarština', 'Hungarian'], ['Portugalština', 'Portuguese'],
    ];

    // Words too common in adverts to say anything about a match.
    private const STOPWORDS = [
        'prace', 'praci', 'pracovni', 'firma', 'firmy', 'nase', 'vase', 'nabizime', 'hledame', 'pozice', 'znalost', 'zkusenost', 'zkusenosti',
        'work', 'working', 'with', 'team', 'skills', 'company', 'position', 'experience', 'knowledge', 'your', 'from', 'that', 'this',
    ];

    public static function label(string $lang, string $key): string
    {
        return self::LABELS[$lang][$key] ?? $key;
    }

    /** Form values: defaults come from the account and profile until the form is submitted. */
    public static function options(array $query, array $user, array $profile, string $uiLang): array
    {
        $str = static function (string $key) use ($query): string {
            $v = is_string($query[$key] ?? null) ? trim(str_replace("\r\n", "\n", $query[$key])) : '';
            return mb_substr($v, 0, self::LIMITS[$key] ?? 40);
        };
        $one = static fn(string $key, array $allowed, string $default): string => in_array($query[$key] ?? null, $allowed, true) ? $query[$key] : $default;
        $sent = isset($query['f']);
        $o = [
            'v' => $one('v', self::VARIANTS, 'europass'),
            'lang' => $one('lang', self::LANGS, $uiLang === 'en' ? 'en' : 'cs'),
            'tpl' => $one('tpl', self::LOOKS, 'clean'),
            's' => $sent ? array_values(array_intersect(self::SECTIONS, is_array($query['s'] ?? null) ? $query['s'] : [])) : self::SECTIONS,
            'photo' => $sent ? ($query['photo'] ?? '') === '1' : true,
            'offer' => preg_match('/^[jt]\d{1,9}$/', $str('offer')) ? $str('offer') : '',
        ];
        $defaults = [
            'name' => (string) ($user['name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'city' => (string) ($profile['location'] ?? ''),
            'phone' => '',
            'about' => '',
        ];
        foreach ($defaults as $key => $default) {
            $o[$key] = $sent ? $str($key) : $default;
        }
        return $o;
    }

    /** Saved offers and tracker items of this user, value => label. */
    public static function offers(int $userId): array
    {
        $out = [];
        $jobs = [];
        foreach (Jobs::all($userId) as $j) {
            $out['j' . $j['id']] = self::offerLabel($j);
            $jobs[(int) $j['id']] = true;
        }
        foreach (Tracker::board($userId) as $items) {
            foreach ($items as $item) {
                if (!isset($jobs[(int) $item['job_id']])) {
                    $out['t' . $item['id']] = self::offerLabel($item);
                }
            }
        }
        return $out;
    }

    /** Text of the chosen offer, or an empty string when it does not belong to the user. */
    public static function offerText(int $userId, string $ref): string
    {
        if ($ref === '') {
            return '';
        }
        $id = (int) substr($ref, 1);
        $row = $ref[0] === 'j' ? Jobs::find($userId, $id) : Tracker::find($userId, $id);
        if ($row === null) {
            return '';
        }
        $parts = [$row['title'], $row['notes'] ?? '', $row['job_title'] ?? ''];
        if ($ref[0] === 't' && !empty($row['job_id'])) {
            $parts[] = Jobs::find($userId, (int) $row['job_id'])['notes'] ?? '';
        }
        return trim(implode(' ', array_filter($parts)));
    }

    /** Lays an AI tailored version over the profile data; the profile itself stays as it is. */
    public static function tailor(array $data, array $ai): array
    {
        if (($ai['headline'] ?? '') !== '') {
            $data['profile']['headline'] = $ai['headline'];
        }
        $rank = array_flip($ai['skills_order'] ?? []);
        usort($data['skills'], static fn($a, $b) => ($rank[$a['name']] ?? PHP_INT_MAX) <=> ($rank[$b['name']] ?? PHP_INT_MAX));
        $bullets = array_column($ai['experience'] ?? [], 'bullets', 'key');
        foreach ($data['experience'] as &$row) {
            $row['bullets'] = $bullets[CvTailor::rowKey($row)] ?? [];
        }
        unset($row);
        $data['tailored'] = true;
        return $data;
    }

    public static function build(array $o, array $data, string $offerText, ?string $photoUrl): array
    {
        $lang = $o['lang'];
        $words = self::words($offerText);
        $haystack = ' ' . implode(' ', $words) . ' ';
        $hits = 0;

        $skills = [];
        foreach ($data['skills'] as $s) {
            $hit = $words !== [] && self::score($s['name'], $words, $haystack) > 0;
            $hits += (int) $hit;
            $years = $s['years'] === null || (int) $s['years'] === 0 ? '' : (int) $s['years'];
            $skills[] = [
                'name' => $s['name'],
                'kind' => $s['kind'] === 'soft' ? 'soft' : 'hard',
                'years' => $years === '' ? '' : str_replace('{n}', (string) $years, self::label($lang, $years === 1 ? 'years_1' : ($years < 5 ? 'years_2' : 'years_5'))),
                'hit' => $hit,
            ];
        }
        // usort is stable, so items with the same score keep the order from the profile.
        if (empty($data['tailored'])) {
            usort($skills, static fn($a, $b) => $b['hit'] <=> $a['hit']);
        }

        $experience = array_map(static fn($r) => ['period' => (string) $r['period'], 'title' => $r['title'], 'place' => (string) $r['company'], 'note' => (string) $r['description'], 'bullets' => $r['bullets'] ?? []], $data['experience'] ?? []);
        foreach ($experience as &$entry) {
            $entry['score'] = $words === [] ? 0 : self::score(implode(' ', [$entry['title'], $entry['place'], $entry['note']]), $words, $haystack);
            $entry['hit'] = $entry['score'] > 0;
            $hits += (int) $entry['hit'];
        }
        unset($entry);
        if (empty($data['tailored'])) {
            usort($experience, static fn($a, $b) => $b['score'] <=> $a['score']);
        }

        $languages = [];
        foreach ($data['languages'] as $l) {
            $name = $l['lang'];
            foreach (self::LANGUAGE_NAMES as $pair) {
                if (in_array(mb_strtolower($name), array_map('mb_strtolower', $pair), true)) {
                    $name = $pair[$lang === 'cs' ? 0 : 1];
                }
            }
            $languages[] = ['name' => $name, 'level' => $l['cefr']];
        }

        $content = [
            'summary' => $o['about'],
            'experience' => $experience,
            'education' => array_map(static fn($r) => ['period' => (string) $r['period'], 'title' => $r['school'], 'place' => (string) $r['field'], 'note' => ''], $data['education'] ?? []),
            'skills' => $skills,
            'languages' => $languages,
            'interests' => array_column($data['interests'], 'name'),
        ];
        $sections = [];
        foreach (self::ORDER[$o['v']] as $key) {
            if (in_array($key, $o['s'], true) && $content[$key] !== [] && $content[$key] !== '') {
                $sections[$key] = $content[$key];
            }
        }

        $contact = [];
        foreach (['city', 'phone', 'email'] as $key) {
            if ($o[$key] !== '') {
                $contact[$key] = $o[$key];
            }
        }

        return [
            'variant' => $o['v'],
            'look' => $o['tpl'],
            'lang' => $lang,
            'name' => $o['name'],
            'headline' => (string) ($data['profile']['headline'] ?? ''),
            'contact' => $contact,
            'city' => $o['city'],
            'date' => date($lang === 'cs' ? 'j. n. Y' : 'j F Y'),
            'photo' => $o['v'] === 'de' && $o['photo'] ? $photoUrl : null,
            'sections' => $sections,
            'hits' => $hits,
        ];
    }


    private static function offerLabel(array $row): string
    {
        return mb_strimwidth($row['title'] . (empty($row['company']) ? '' : ' – ' . $row['company']), 0, 70, '…');
    }

    /** Lower-case words without diacritics; keeps + and # for names such as C++ or C#. */
    private static function words(string $text): array
    {
        $text = strtr(mb_strtolower($text), [
            'á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n', 'ó' => 'o', 'ř' => 'r',
            'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss',
        ]);
        return preg_split('/[^\p{L}\p{N}+#]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private static function score(string $phrase, array $offerWords, string $haystack): int
    {
        $own = self::words($phrase);
        if ($own === []) {
            return 0;
        }
        $score = str_contains($haystack, ' ' . implode(' ', $own) . ' ') ? 2 : 0;
        foreach (array_unique($own) as $word) {
            if (strlen($word) < 4 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            // Compare stems so that Czech and German word endings still match.
            $stem = substr($word, 0, max(4, strlen($word) - 3));
            foreach ($offerWords as $other) {
                if ($other === $word || (strlen($word) >= 6 && str_starts_with($other, $stem))) {
                    $score++;
                    break;
                }
            }
        }
        return $score;
    }
}
