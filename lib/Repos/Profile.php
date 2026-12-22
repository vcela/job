<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;

final class Profile
{
    public const GOALS = ['job', 'change', 'abroad', 'business', 'explore'];
    public const WORK_MODES = ['onsite', 'hybrid', 'remote'];
    public const EMPLOYMENT = ['full', 'part', 'contract', 'seasonal'];
    public const COUNTRIES = ['CZ', 'DE', 'AT', 'CH', 'IT', 'ES', 'GB'];

    /** Countries offered as relocation targets: every country with a relocation card. */
    public static function relocateCodes(): array
    {
        return array_map('strtoupper', \App\Relocate\Relocate::codes());
    }
    public const CEFR = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
    public const DEPTHS = ['hobby', 'advanced', 'semipro'];
    public const VALUES = ['money', 'fun', 'meaning', 'freedom', 'stability', 'risk'];
    public const MAX_ROWS = 30;

    public static function load(int $userId): array
    {
        $profile = Db::one('SELECT * FROM profiles WHERE user_id = ?', [$userId]) ?? [];
        $values = Db::one('SELECT * FROM values_profiles WHERE user_id = ?', [$userId]);
        return [
            'profile' => $profile,
            'work_modes' => self::set($profile['work_modes'] ?? null),
            'employment_types' => self::set($profile['employment_types'] ?? null),
            'relocate' => self::set($profile['relocate_countries'] ?? null),
            'languages' => Db::all('SELECT lang, cefr FROM user_languages WHERE user_id = ? ORDER BY sort, id', [$userId]),
            'skills' => Db::all('SELECT name, kind, level, years FROM user_skills WHERE user_id = ? ORDER BY sort, id', [$userId]),
            'interests' => Db::all('SELECT name, depth FROM user_interests WHERE user_id = ? ORDER BY sort, id', [$userId]),
            'experience' => Db::all('SELECT title, company, period, description FROM user_experience WHERE user_id = ? ORDER BY sort, id', [$userId]),
            'education' => Db::all('SELECT school, field, period FROM user_education WHERE user_id = ? ORDER BY sort, id', [$userId]),
            'values' => $values,
        ];
    }

    /** Saves the whole profile form; the repeated rows are replaced. */
    public static function save(int $userId, array $in): void
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $goal = in_array($in['main_goal'] ?? '', self::GOALS, true) ? $in['main_goal'] : null;
            $salary = (int) preg_replace('/\D/', '', (string) ($in['min_salary'] ?? ''));
            $currency = in_array($in['currency'] ?? '', ['CZK', 'EUR', 'GBP', 'CHF'], true) ? $in['currency'] : 'CZK';
            Db::run(
                'INSERT INTO profiles (user_id, headline, location, main_goal, work_modes, employment_types, relocate_countries, min_salary, currency)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE headline = VALUES(headline), location = VALUES(location), main_goal = VALUES(main_goal),
                   work_modes = VALUES(work_modes), employment_types = VALUES(employment_types), relocate_countries = VALUES(relocate_countries),
                   min_salary = VALUES(min_salary), currency = VALUES(currency)',
                [
                    $userId,
                    self::text($in['headline'] ?? '', 160),
                    self::text($in['location'] ?? '', 120),
                    $goal,
                    self::pick($in['work_modes'] ?? [], self::WORK_MODES),
                    self::pick($in['employment_types'] ?? [], self::EMPLOYMENT),
                    self::pick($in['relocate'] ?? [], self::relocateCodes()),
                    $salary > 0 ? min($salary, 99_999_999) : null,
                    $currency,
                ]
            );

            Db::run('DELETE FROM user_languages WHERE user_id = ?', [$userId]);
            foreach (self::rows($in['languages'] ?? []) as $i => $row) {
                $lang = self::text($row['lang'] ?? '', 40);
                if ($lang !== null) {
                    Db::insert('user_languages', ['user_id' => $userId, 'lang' => $lang, 'cefr' => in_array($row['cefr'] ?? '', self::CEFR, true) ? $row['cefr'] : 'B1', 'sort' => $i]);
                }
            }

            Db::run('DELETE FROM user_skills WHERE user_id = ?', [$userId]);
            foreach (self::rows($in['skills'] ?? []) as $i => $row) {
                $name = self::text($row['name'] ?? '', 80);
                if ($name !== null) {
                    $years = trim((string) ($row['years'] ?? ''));
                    Db::insert('user_skills', [
                        'user_id' => $userId,
                        'name' => $name,
                        'kind' => ($row['kind'] ?? '') === 'soft' ? 'soft' : 'hard',
                        'level' => max(1, min(5, (int) ($row['level'] ?? 3))),
                        'years' => $years === '' ? null : max(0, min(60, (int) $years)),
                        'sort' => $i,
                    ]);
                }
            }

            Db::run('DELETE FROM user_interests WHERE user_id = ?', [$userId]);
            foreach (self::rows($in['interests'] ?? []) as $i => $row) {
                $name = self::text($row['name'] ?? '', 80);
                if ($name !== null) {
                    Db::insert('user_interests', ['user_id' => $userId, 'name' => $name, 'depth' => in_array($row['depth'] ?? '', self::DEPTHS, true) ? $row['depth'] : 'hobby', 'sort' => $i]);
                }
            }

            Db::run('DELETE FROM user_experience WHERE user_id = ?', [$userId]);
            foreach (self::rows($in['experience'] ?? []) as $i => $row) {
                $title = self::text($row['title'] ?? '', 120);
                if ($title !== null) {
                    Db::insert('user_experience', [
                        'user_id' => $userId, 'title' => $title, 'company' => self::text($row['company'] ?? '', 120),
                        'period' => self::text($row['period'] ?? '', 40), 'description' => self::text($row['description'] ?? '', 600), 'sort' => $i,
                    ]);
                }
            }

            Db::run('DELETE FROM user_education WHERE user_id = ?', [$userId]);
            foreach (self::rows($in['education'] ?? []) as $i => $row) {
                $school = self::text($row['school'] ?? '', 160);
                if ($school !== null) {
                    Db::insert('user_education', [
                        'user_id' => $userId, 'school' => $school, 'field' => self::text($row['field'] ?? '', 160),
                        'period' => self::text($row['period'] ?? '', 40), 'sort' => $i,
                    ]);
                }
            }

            $values = [];
            foreach (self::VALUES as $key) {
                $values[$key] = max(1, min(5, (int) ($in['values'][$key] ?? 3)));
            }
            Db::run(
                'INSERT INTO values_profiles (user_id, ' . implode(', ', self::VALUES) . ') VALUES (?' . str_repeat(', ?', count(self::VALUES)) . ')
                 ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(static fn($k) => "$k = VALUES($k)", self::VALUES)),
                array_merge([$userId], array_values($values))
            );
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Adds items picked from an imported CV to the profile without removing anything.
     * @return array{skills:int, languages:int, interests:int, basics:int, experience:int}
     */
    public static function merge(int $userId, array $picked): array
    {
        $count = ['skills' => 0, 'languages' => 0, 'interests' => 0, 'basics' => 0, 'experience' => 0];
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $basics = array_filter([
                'headline' => isset($picked['headline']) ? self::text($picked['headline'], 160) : null,
                'location' => isset($picked['location']) ? self::text($picked['location'], 120) : null,
            ]);
            if ($basics) {
                Db::run('INSERT IGNORE INTO profiles (user_id) VALUES (?)', [$userId]);
                Db::update('profiles', $basics, 'user_id = :uid', ['uid' => $userId]);
                $count['basics'] = count($basics);
            }

            $lower = static fn(string $s): string => mb_strtolower(trim($s));
            $have = array_map($lower, array_column(Db::all('SELECT name FROM user_skills WHERE user_id = ?', [$userId]), 'name'));
            $sort = (int) Db::value('SELECT COALESCE(MAX(sort), -1) FROM user_skills WHERE user_id = ?', [$userId]);
            foreach ($picked['skills'] ?? [] as $row) {
                $name = self::text($row['name'] ?? '', 80);
                if ($name === null || in_array($lower($name), $have, true) || count($have) >= self::MAX_ROWS) {
                    continue;
                }
                Db::insert('user_skills', [
                    'user_id' => $userId, 'name' => $name, 'kind' => ($row['kind'] ?? '') === 'soft' ? 'soft' : 'hard',
                    'level' => max(1, min(5, (int) ($row['level'] ?? 3))),
                    'years' => isset($row['years']) && $row['years'] !== null ? max(0, min(60, (int) $row['years'])) : null,
                    'sort' => ++$sort,
                ]);
                $have[] = $lower($name);
                $count['skills']++;
            }

            $langs = [];
            foreach (Db::all('SELECT id, lang FROM user_languages WHERE user_id = ?', [$userId]) as $r) {
                $langs[$lower($r['lang'])] = (int) $r['id'];
            }
            $sort = (int) Db::value('SELECT COALESCE(MAX(sort), -1) FROM user_languages WHERE user_id = ?', [$userId]);
            foreach ($picked['languages'] ?? [] as $row) {
                $lang = self::text($row['lang'] ?? '', 40);
                $cefr = in_array($row['cefr'] ?? '', self::CEFR, true) ? $row['cefr'] : 'B1';
                if ($lang === null) {
                    continue;
                }
                if (isset($langs[$lower($lang)])) {
                    Db::run('UPDATE user_languages SET cefr = ? WHERE id = ?', [$cefr, $langs[$lower($lang)]]);
                } elseif (count($langs) < self::MAX_ROWS) {
                    $langs[$lower($lang)] = Db::insert('user_languages', ['user_id' => $userId, 'lang' => $lang, 'cefr' => $cefr, 'sort' => ++$sort]);
                }
                $count['languages']++;
            }

            $have = array_map($lower, array_column(Db::all('SELECT name FROM user_interests WHERE user_id = ?', [$userId]), 'name'));
            $sort = (int) Db::value('SELECT COALESCE(MAX(sort), -1) FROM user_interests WHERE user_id = ?', [$userId]);
            foreach ($picked['interests'] ?? [] as $row) {
                $name = self::text($row['name'] ?? '', 80);
                if ($name === null || in_array($lower($name), $have, true) || count($have) >= self::MAX_ROWS) {
                    continue;
                }
                Db::insert('user_interests', ['user_id' => $userId, 'name' => $name, 'depth' => 'hobby', 'sort' => ++$sort]);
                $have[] = $lower($name);
                $count['interests']++;
            }

            $have = array_map(static fn($r) => $lower($r['title'] . '|' . $r['company']), Db::all('SELECT title, COALESCE(company, \'\') company FROM user_experience WHERE user_id = ?', [$userId]));
            $sort = (int) Db::value('SELECT COALESCE(MAX(sort), -1) FROM user_experience WHERE user_id = ?', [$userId]);
            foreach ($picked['experience'] ?? [] as $row) {
                $title = self::text($row['title'] ?? '', 120);
                $company = self::text($row['company'] ?? '', 120);
                if ($title === null || in_array($lower($title . '|' . $company), $have, true) || count($have) >= self::MAX_ROWS) {
                    continue;
                }
                Db::insert('user_experience', ['user_id' => $userId, 'title' => $title, 'company' => $company, 'period' => self::text($row['period'] ?? '', 40), 'sort' => ++$sort]);
                $have[] = $lower($title . '|' . $company);
                $count['experience']++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $count;
    }

    /** Share of the profile that is filled in, 0–100, with the missing parts in order of importance. */
    public static function completeness(int $userId): array
    {
        $p = Db::one('SELECT headline, location, main_goal FROM profiles WHERE user_id = ?', [$userId]) ?? [];
        $checks = [
            'goal' => !empty($p['main_goal']),
            'headline' => !empty($p['headline']),
            'skills' => (int) Db::value('SELECT COUNT(*) FROM user_skills WHERE user_id = ?', [$userId]) >= 3,
            'interests' => (int) Db::value('SELECT COUNT(*) FROM user_interests WHERE user_id = ?', [$userId]) >= 2,
            'languages' => (int) Db::value('SELECT COUNT(*) FROM user_languages WHERE user_id = ?', [$userId]) >= 1,
            'location' => !empty($p['location']),
            'values' => Db::value('SELECT 1 FROM values_profiles WHERE user_id = ?', [$userId]) !== null,
            'ikigai' => Db::value('SELECT 1 FROM ikigai WHERE user_id = ? AND completed_at IS NOT NULL', [$userId]) !== null,
        ];
        $done = count(array_filter($checks));
        return ['percent' => (int) round($done / count($checks) * 100), 'missing' => array_keys(array_filter($checks, static fn($v) => !$v))];
    }

    private static function set(?string $value): array
    {
        return $value ? explode(',', $value) : [];
    }

    private static function pick(mixed $values, array $allowed): ?string
    {
        $picked = array_values(array_intersect($allowed, is_array($values) ? $values : []));
        return $picked ? implode(',', $picked) : null;
    }

    private static function rows(mixed $rows): array
    {
        return is_array($rows) ? array_slice(array_values(array_filter($rows, 'is_array')), 0, self::MAX_ROWS) : [];
    }

    private static function text(mixed $value, int $max): ?string
    {
        $value = is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : '';
        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
