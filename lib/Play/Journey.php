<?php
declare(strict_types=1);

namespace App\Play;

use App\Core\Db;
use App\Repos\Profile;

/** "Upstream journey": milestones (koi scales) computed from what the user has already done, plus a weekly streak. */
final class Journey
{
    public const BADGES = [
        'profile' => '/app/profil', 'ikigai' => '/app/ikigai', 'discover' => '/app/dotazniky/discover', 'quizzes' => '/app/dotazniky',
        'goal' => '/app/cesty', 'step' => '/app/cil', 'halfway' => '/app/cil', 'watch' => '/app/hledani',
        'apply' => '/app/tracker', 'interview' => '/app/tracker', 'public' => '/app/verejny-profil', 'share' => '/app',
    ];

    public static function load(int $userId): array
    {
        $count = static fn(string $sql): int => (int) Db::value($sql, [$userId]);
        $goal = Db::one('SELECT id FROM goals WHERE user_id = ? AND active = 1 ORDER BY id DESC LIMIT 1', [$userId]);
        $half = false;
        if ($goal) {
            $s = Db::one('SELECT COUNT(*) total, SUM(done_at IS NOT NULL) done FROM roadmap_steps WHERE goal_id = ?', [$goal['id']]);
            $half = (int) $s['total'] > 0 && (int) $s['done'] * 2 >= (int) $s['total'];
        }
        $earned = [
            'profile' => Profile::completeness($userId)['percent'] >= 60,
            'ikigai' => $count('SELECT COUNT(*) FROM ikigai WHERE user_id = ? AND completed_at IS NOT NULL') > 0,
            'discover' => $count("SELECT COUNT(*) FROM quiz_results WHERE user_id = ? AND quiz = 'discover'") > 0,
            'quizzes' => $count('SELECT COUNT(*) FROM quiz_results WHERE user_id = ?') >= 4,
            'goal' => $count('SELECT COUNT(*) FROM goals WHERE user_id = ?') > 0,
            'step' => $count('SELECT COUNT(*) FROM roadmap_steps WHERE user_id = ? AND done_at IS NOT NULL') > 0,
            'halfway' => $half,
            'watch' => $count('SELECT COUNT(*) FROM saved_searches WHERE user_id = ?') > 0,
            'apply' => $count("SELECT COUNT(*) FROM tracker_items WHERE user_id = ? AND status IN ('applied','interview','offer','closed')") > 0,
            'interview' => $count("SELECT COUNT(*) FROM tracker_items WHERE user_id = ? AND status IN ('interview','offer')") > 0,
            'public' => $count('SELECT COUNT(*) FROM public_profiles WHERE user_id = ? AND enabled = 1') > 0,
            'share' => $count('SELECT COUNT(*) FROM shares WHERE user_id = ?') > 0,
        ];
        $n = count(array_filter($earned));
        return [
            'badges' => $earned,
            'earned' => $n,
            'total' => count($earned),
            'percent' => (int) round($n / count($earned) * 100),
            'streak' => self::streak($userId),
            'next' => array_key_first(array_filter($earned, static fn($v) => !$v)),
        ];
    }

    /** Consecutive weeks (this or last week included) with at least one finished roadmap step. */
    public static function streak(int $userId): int
    {
        $weeks = array_map('intval', array_column(Db::all(
            'SELECT DISTINCT YEARWEEK(done_at, 3) w FROM roadmap_steps WHERE user_id = ? AND done_at IS NOT NULL ORDER BY w DESC LIMIT 60',
            [$userId]
        ), 'w'));
        if (!$weeks) {
            return 0;
        }
        $cursor = new \DateTimeImmutable('monday this week');
        $key = static fn(\DateTimeImmutable $d): int => (int) $d->format('oW');
        if ($weeks[0] !== $key($cursor)) {
            $cursor = $cursor->modify('-1 week');
            if ($weeks[0] !== $key($cursor)) {
                return 0;
            }
        }
        $n = 0;
        foreach ($weeks as $w) {
            if ($w !== $key($cursor)) {
                break;
            }
            $n++;
            $cursor = $cursor->modify('-1 week');
        }
        return $n;
    }
}
