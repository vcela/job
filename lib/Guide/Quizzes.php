<?php
declare(strict_types=1);

namespace App\Guide;

use App\Core\Db;
use App\Core\Lang;
use App\Feeds\Text;

final class Quizzes
{
    public const CODES = ['discover', 'transfer', 'relocation', 'business'];
    private static ?array $defs = null;

    public static function def(string $code): ?array
    {
        self::$defs ??= require __DIR__ . '/questions.php';
        return self::$defs[$code] ?? null;
    }

    /** Text in the current language from a [cs, en] pair or a cs/en keyed block. */
    public static function tr(array $pair): string
    {
        return (string) (Lang::current() === 'en' ? ($pair[1] ?? $pair[0]) : $pair[0]);
    }

    /** @return array{0: string, 1: string} [name, description] of a RIASEC-style type */
    public static function type(string $letter): array
    {
        $t = self::def('discover')['types'][$letter] ?? null;
        return $t ? ($t[Lang::current()] ?? $t['cs']) : [$letter, ''];
    }

    public static function typeName(string $letter): string
    {
        return self::type($letter)[0];
    }

    /** @return array<string, array{answers: array, result: array, updated_at: string}> */
    public static function all(int $userId): array
    {
        $out = [];
        foreach (Db::all('SELECT * FROM quiz_results WHERE user_id = ?', [$userId]) as $r) {
            $out[$r['quiz']] = ['answers' => json_decode($r['answers'], true) ?: [], 'result' => json_decode($r['result'], true) ?: [], 'updated_at' => $r['updated_at']];
        }
        return $out;
    }

    /** Validates posted answers; returns null when something is missing. */
    public static function clean(string $code, array $in): ?array
    {
        $def = self::def($code);
        $out = [];
        if ($code === 'discover') {
            foreach ($def['items'] as $i => $_) {
                $v = (int) ($in['a'][$i] ?? 0);
                if ($v < 1 || $v > 5) {
                    return null;
                }
                $out[$i] = $v;
            }
        } elseif ($code === 'transfer') {
            foreach ($def['items'] as [$key]) {
                $v = (int) ($in['a'][$key] ?? 0);
                $out[$key] = max(0, min(2, $v));
            }
        } else {
            foreach ($def['questions'] as [$key, , , $options]) {
                $v = (string) ($in['a'][$key] ?? '');
                if (!array_key_exists($v, $options)) {
                    return null;
                }
                $out[$key] = $v;
            }
        }
        return $out;
    }

    public static function save(int $userId, string $code, array $answers): array
    {
        $result = self::result($code, $answers, $userId);
        Db::run(
            'INSERT INTO quiz_results (user_id, quiz, answers, result) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE answers = VALUES(answers), result = VALUES(result), updated_at = NOW()',
            [$userId, $code, json_encode($answers), json_encode($result)]
        );
        return $result;
    }

    public static function result(string $code, array $a, int $userId = 0): array
    {
        $def = self::def($code);
        return match ($code) {
            'discover' => self::discover($def, $a),
            'transfer' => ['strengths' => array_keys(array_filter($a, static fn($v) => $v === 2)), 'some' => array_keys(array_filter($a, static fn($v) => $v === 1))],
            'relocation' => self::relocation($a, $userId),
            'business' => self::business($a),
        };
    }

    private static function discover(array $def, array $a): array
    {
        $sum = array_fill_keys(['R', 'I', 'A', 'S', 'E', 'C'], 0);
        $n = $sum;
        foreach ($def['items'] as $i => [$type]) {
            $sum[$type] += ($a[$i] ?? 3) - 1;
            $n[$type]++;
        }
        $scores = [];
        foreach ($sum as $t => $s) {
            $scores[$t] = $n[$t] ? (int) round($s / ($n[$t] * 4) * 100) : 0;
        }
        arsort($scores);
        $code = implode('', array_slice(array_keys(array_filter($scores, static fn($v) => $v >= 50)), 0, 3));
        return ['scores' => $scores, 'code' => $code !== '' ? $code : (string) array_key_first($scores)];
    }

    private static function relocation(array $a, int $userId): array
    {
        $pts = ['now' => 30, 'half' => 25, 'year' => 18, 'later' => 8, 'never' => 0][$a['horizon']]
            + ['alone' => 20, 'partner' => 14, 'kids' => 8][$a['family']]
            + ['none' => 5, 'basic' => 12, 'work' => 25, 'en' => 18][$a['language']]
            + ['0' => 0, '2' => 8, '6' => 15, '12' => 20][$a['savings']]
            + 5;
        $langs = $userId ? array_map(static fn($l) => [Text::fold($l['lang']), $l['cefr']], Db::all('SELECT lang, cefr FROM user_languages WHERE user_id = ?', [$userId])) : [];
        $map = ['DE' => ['nem', 'german', 'deutsch'], 'AT' => ['nem', 'german', 'deutsch'], 'CH' => ['nem', 'german', 'deutsch', 'franc', 'french'], 'IT' => ['ital'], 'ES' => ['span', 'espan'], 'GB' => ['angl', 'english']];
        $countries = [];
        foreach ($map as $country => $stems) {
            foreach ($langs as [$name, $cefr]) {
                foreach ($stems as $s) {
                    if (str_contains($name, $s)) {
                        $countries[$country] = max($countries[$country] ?? 0, array_search($cefr, ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], true) + 1);
                    }
                }
            }
        }
        arsort($countries);
        $tips = [];
        if ((int) $a['savings'] < 6) {
            $tips[] = 'savings';
        }
        if (in_array($a['language'], ['none', 'basic'], true)) {
            $tips[] = 'language';
        }
        if ($a['family'] === 'kids') {
            $tips[] = 'kids';
        }
        $tips[] = 'trial';
        $score = min(100, $pts);
        return ['score' => $score, 'level' => $a['horizon'] === 'never' ? 'stay' : ($score >= 70 ? 'ready' : ($score >= 45 ? 'prepare' : 'later')), 'countries' => array_keys($countries), 'tips' => $tips];
    }

    private static function business(array $a): array
    {
        $risk = (int) $a['risk'];
        $runway = (int) $a['runway'];
        $time = (int) $a['time'];
        $idea = $a['idea'];
        $route = match (true) {
            in_array($idea, ['clear', 'started'], true) && $risk >= 3 && $runway >= 6 => 'start',
            in_array($idea, ['clear', 'started'], true) && $time >= 5 => 'side',
            $idea === 'none' && $risk >= 2 => 'freelance',
            $time >= 5 => 'side',
            default => 'explore',
        };
        $score = (int) round(($risk - 1) / 3 * 30 + min($runway, 12) / 12 * 25 + min($time, 20) / 20 * 20 + ['none' => 0, 'vague' => 8, 'clear' => 18, 'started' => 25][$idea]);
        return ['score' => $score, 'route' => $route];
    }
}
