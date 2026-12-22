<?php
declare(strict_types=1);

namespace App\Play;

use App\Core\Session;
use App\Guide\Paths;
use App\Guide\Quizzes;
use App\Radar\Radar;

/** The public career-type test: the discover questionnaire without an account, kept in the session until sign-up. */
final class Test
{
    private const KEY = 'anon_test';

    public static function store(array $answers): array
    {
        $result = Quizzes::result('discover', $answers);
        Session::set(self::KEY, ['answers' => $answers, 'result' => $result, 'at' => time()]);
        return $result;
    }

    public static function current(): ?array
    {
        $t = Session::get(self::KEY);
        return is_array($t) && time() - (int) $t['at'] < 86400 ? $t : null;
    }

    /** After sign-up or sign-in the anonymous result becomes the user's discover questionnaire. */
    public static function claim(int $userId): void
    {
        $t = self::current();
        if ($t !== null) {
            Quizzes::save($userId, 'discover', $t['answers']);
            Session::forget(self::KEY);
        }
    }

    /** Professions whose interest code fits the type scores best. */
    public static function fits(array $scores, int $n = 4): array
    {
        $out = [];
        foreach (Paths::traits() as $slug => $t) {
            $w = [0.55, 0.3, 0.15];
            $sum = 0;
            foreach (str_split($t['riasec']) as $i => $letter) {
                $sum += ($scores[$letter] ?? 0) * $w[$i];
            }
            $p = Radar::find($slug);
            $out[] = ['slug' => $slug, 'name' => $p['name'], 'trend' => $p['trend'], 'score' => $sum + ($p['trend'] === 'grow' ? 8 : ($p['trend'] === 'decline' ? -15 : 0))];
        }
        usort($out, static fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($out, 0, $n);
    }
}
