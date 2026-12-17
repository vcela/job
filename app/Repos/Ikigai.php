<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;

final class Ikigai
{
    /** Step number => circle; step 5 is the reflection. */
    public const CIRCLES = [1 => 'love', 2 => 'good_at', 3 => 'world_needs', 4 => 'paid_for'];
    public const STEPS = 5;
    public const REFLECTIONS = ['meaning', 'no_money', 'others'];
    public const MAX_ITEMS = 15;

    public static function load(int $userId): array
    {
        $row = Db::one('SELECT * FROM ikigai WHERE user_id = ?', [$userId]);
        $data = ['step' => 1, 'completed_at' => null, 'reflections' => []];
        foreach (self::CIRCLES as $circle) {
            $data[$circle] = [];
        }
        if ($row === null) {
            return $data;
        }
        foreach (self::CIRCLES as $circle) {
            $data[$circle] = self::decode($row[$circle]);
        }
        $data['reflections'] = self::decode($row['reflections']);
        $data['step'] = (int) $row['step'];
        $data['completed_at'] = $row['completed_at'];
        return $data;
    }

    /** Items from a textarea (one per line) or an array; trimmed, unique, limited. */
    public static function items(mixed $raw): array
    {
        $list = is_array($raw) ? $raw : preg_split('/\R/u', (string) $raw);
        $out = [];
        foreach ($list as $item) {
            $item = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $item) ?? ''), 0, 80);
            if ($item !== '' && !in_array(mb_strtolower($item), array_map('mb_strtolower', $out), true)) {
                $out[] = $item;
            }
        }
        return array_slice($out, 0, self::MAX_ITEMS);
    }

    public static function saveCircle(int $userId, int $step, array $items): void
    {
        $circle = self::CIRCLES[$step];
        Db::run(
            "INSERT INTO ikigai (user_id, $circle, step) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE $circle = VALUES($circle), step = GREATEST(step, VALUES(step))",
            [$userId, json_encode($items, JSON_UNESCAPED_UNICODE), min(self::STEPS, $step + 1)]
        );
    }

    public static function saveReflections(int $userId, array $answers): bool
    {
        $clean = [];
        foreach (self::REFLECTIONS as $key) {
            $clean[$key] = mb_substr(trim((string) ($answers[$key] ?? '')), 0, 1000);
        }
        Db::run(
            'INSERT INTO ikigai (user_id, reflections, step, completed_at) VALUES (?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE reflections = VALUES(reflections), step = VALUES(step), completed_at = COALESCE(completed_at, VALUES(completed_at))',
            [$userId, json_encode($clean, JSON_UNESCAPED_UNICODE), self::STEPS]
        );
        return true;
    }

    /** 0–3 per circle: how much is filled in, used for the map. */
    public static function levels(array $data): array
    {
        $levels = [];
        foreach (self::CIRCLES as $circle) {
            $n = count($data[$circle]);
            $levels[$circle] = $n === 0 ? 0 : ($n < 3 ? 1 : ($n < 6 ? 2 : 3));
        }
        return $levels;
    }

    /**
     * Rule-based reading of the map: translation keys with the circle they talk about.
     * Strong = 3+ items, weak = 0–1 items.
     */
    public static function insights(array $data): array
    {
        $n = array_map(static fn(string $c) => count($data[$c]), array_combine(self::CIRCLES, self::CIRCLES));
        $strong = static fn(string $c) => $n[$c] >= 3;
        $weak = static fn(string $c) => $n[$c] <= 1;
        $out = [];
        if ($strong('love') && $strong('good_at') && $weak('paid_for')) {
            $out[] = 'monetize';
        }
        if ($strong('paid_for') && $strong('good_at') && $weak('love')) {
            $out[] = 'transition';
        }
        if ($strong('love') && $strong('world_needs') && $weak('good_at')) {
            $out[] = 'learn';
        }
        if (!array_filter(self::CIRCLES, $weak)) {
            $out[] = 'balanced';
        }
        asort($n);
        $weakest = array_key_first($n);
        if ($n[$weakest] < 3) {
            $out[] = 'weak_' . $weakest;
        }
        return array_slice(array_unique($out), 0, 3);
    }

    private static function decode(?string $json): array
    {
        $value = $json ? json_decode($json, true) : null;
        return is_array($value) ? $value : [];
    }
}
