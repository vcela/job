<?php
declare(strict_types=1);

namespace App\Ai;

/** Rewrites the CV for one job offer without adding anything the person did not say. */
final class CvTailor
{
    public const FEATURE = 'cv_tailor';
    public const LANGS = ['cs', 'en'];
    public const DAILY_LIMIT = 10;
    private const LANG_NAMES = ['cs' => 'Czech (address the reader informally, "ty")', 'en' => 'English'];

    /**
     * @param array $profile Repos\Profile::load()
     * @param array $offer title, company, text
     */
    public static function make(int $userId, array $profile, array $offer, string $lang): array
    {
        $rules = Grounding::RULES;
        $name = self::LANG_NAMES[$lang] ?? 'English';
        $instructions = <<<TXT
You tailor a person's CV to one job OFFER. {$rules}
Write headline, summary and bullets in {$name}. Gap tips address the person directly.
- headline: max 90 characters, describes who the person is today (not the advertised title unless they already hold it).
- summary: 3 to 4 sentences, first person, concrete and calm, no clichés.
- skills_order: the person's skill names copied exactly from PROFILE, the most relevant for the offer first.
- experience: for each PROFILE experience row that has a description, 2 to 3 short bullets that only rephrase facts in that description, using words from the offer where they mean the same. For rows without a description return an empty bullet list.
- gaps: up to 5 things the offer asks for that the profile does not show, each with one practical tip how to get or prove it.
- keywords: up to 10 important terms from the offer, as written there.
TXT;
        $facts = Grounding::facts($profile);
        $str = ['type' => 'string'];
        $list = ['type' => 'array', 'items' => $str];
        $schema = Grounding::object([
            'headline' => $str,
            'summary' => $str,
            'skills_order' => $list,
            'experience' => ['type' => 'array', 'items' => Grounding::object(['id' => ['type' => 'integer'], 'bullets' => $list])],
            'gaps' => ['type' => 'array', 'items' => Grounding::object(['skill' => $str, 'tip' => $str])],
            'keywords' => $list,
        ]);
        $d = Grounding::ask($userId, self::FEATURE, $instructions, ['PROFILE' => $facts, 'OFFER' => $offer], $schema);
        return self::normalise($d, $facts, $lang);
    }

    /** Key of an experience row that survives reordering and editing of other rows. */
    public static function rowKey(array $row): string
    {
        return md5($row['title'] . '|' . ($row['company'] ?? '') . '|' . ($row['period'] ?? ''));
    }

    private static function normalise(array $d, array $facts, string $lang): array
    {
        $source = json_encode($facts, JSON_UNESCAPED_UNICODE);
        $lower = static fn(string $s): string => mb_strtolower(trim($s));

        $own = [];
        foreach ($facts['skills'] as $s) {
            $own[$lower($s['name'])] = $s['name'];
        }
        $order = [];
        foreach ((array) ($d['skills_order'] ?? []) as $skill) {
            $key = $lower(is_string($skill) ? $skill : '');
            if (isset($own[$key])) {
                $order[$key] = $own[$key];
            }
        }
        $order += $own;

        $bullets = [];
        foreach ((array) ($d['experience'] ?? []) as $row) {
            $bullets[(int) ($row['id'] ?? -1)] = (array) ($row['bullets'] ?? []);
        }
        $experience = [];
        foreach ($facts['experience'] as $row) {
            $clean = [];
            if (trim($row['description']) !== '') {
                $allowed = $row['description'] . ' ' . $row['title'] . ' ' . $row['company'] . ' ' . $row['period'];
                foreach (array_slice($bullets[$row['id']] ?? [], 0, 3) as $b) {
                    $b = Grounding::numbers(Grounding::clip($b, 220), $allowed);
                    if ($b !== '') {
                        $clean[] = $b;
                    }
                }
            }
            $experience[] = [
                'key' => self::rowKey($row), 'title' => $row['title'], 'company' => $row['company'],
                'period' => $row['period'], 'original' => $row['description'], 'bullets' => $clean,
            ];
        }

        $gaps = [];
        foreach (array_slice((array) ($d['gaps'] ?? []), 0, 5) as $g) {
            $skill = Grounding::clip($g['skill'] ?? '', 80);
            if ($skill !== '' && !isset($own[$lower($skill)])) {
                $gaps[] = ['skill' => $skill, 'tip' => Grounding::clip($g['tip'] ?? '', 220)];
            }
        }

        // Whether a keyword is backed by the profile is decided here, not by the model.
        $haystack = $lower(implode(' ', array_merge(
            [$facts['headline']],
            array_column($facts['skills'], 'name'),
            $facts['languages'],
            array_map(static fn($r) => $r['title'] . ' ' . $r['description'], $facts['experience']),
            array_map(static fn($r) => $r['school'] . ' ' . $r['field'], $facts['education'])
        )));
        $keywords = [];
        foreach (array_slice((array) ($d['keywords'] ?? []), 0, 10) as $word) {
            $word = Grounding::clip($word, 40);
            if ($word !== '') {
                // Cut the ending of longer words so that Czech inflection still matches.
                $stem = mb_strlen($word) >= 6 ? mb_substr($lower($word), 0, -2) : $lower($word);
                $keywords[$lower($word)] = ['word' => $word, 'have' => str_contains($haystack, $stem)];
            }
        }

        $out = [
            'lang' => $lang,
            'headline' => mb_substr(Grounding::numbers(Grounding::clip($d['headline'] ?? '', 90), $source), 0, 90),
            'summary' => Grounding::numbers(Grounding::clip($d['summary'] ?? '', 700), $source),
            'skills_order' => array_values($order),
            'experience' => $experience,
            'gaps' => $gaps,
            'keywords' => array_values($keywords),
        ];
        if ($out['summary'] === '') {
            throw new AiException('failed');
        }
        return $out;
    }
}
