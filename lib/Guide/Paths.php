<?php
declare(strict_types=1);

namespace App\Guide;

use App\Core\Db;
use App\Core\Lang;
use App\Feeds\Text;
use App\Radar\Radar;
use App\Repos\Ikigai;
use App\Repos\Profile;

/**
 * Rule-based career path recommender. Combines profile skills, interests, ikigai answers,
 * questionnaires and values with editorial traits of the AI radar professions.
 */
final class Paths
{
    public const BANDS = ['close', 'hybrid', 'outside'];
    private const FUTURE = ['grow' => 95, 'transform' => 70, 'stable' => 60, 'decline' => 20];
    private static ?array $traits = null;

    public static function traits(): array
    {
        if (self::$traits === null) {
            self::$traits = require __DIR__ . '/traits.php';
            foreach (glob(__DIR__ . '/traits-more/*.php') ?: [] as $file) {
                self::$traits += require $file;
            }
        }
        return self::$traits;
    }

    /** Everything the recommender needs about the user, loaded once. */
    public static function context(int $userId): array
    {
        $p = Profile::load($userId);
        $ik = Ikigai::load($userId);
        $quiz = Quizzes::all($userId);
        $skills = [];
        foreach ($p['skills'] as $s) {
            $skills[Text::fold($s['name'])] = ['label' => $s['name'], 'w' => 0.6 + (int) $s['level'] * 0.15];
        }
        foreach ($ik['good_at'] as $s) {
            $skills[Text::fold($s)] ??= ['label' => $s, 'w' => 0.8];
        }
        $interests = [];
        foreach ($p['interests'] as $i) {
            $interests[Text::fold($i['name'])] = $i['name'];
        }
        foreach ($ik['love'] as $i) {
            $interests[Text::fold($i)] ??= $i;
        }
        $transfer = [];
        $tdef = Quizzes::def('transfer');
        foreach ($quiz['transfer']['answers'] ?? [] as $key => $level) {
            foreach ($tdef['items'] as [$k, $cs, $en, $stems]) {
                if ($k === $key && $level > 0) {
                    $transfer[$k] = ['label' => Quizzes::tr([$cs, $en]), 'w' => $level === 2 ? 1.0 : 0.5, 'stems' => $stems];
                }
            }
        }
        $v = $p['values'] ?? [];
        return [
            'skills' => $skills,
            'interests' => $interests,
            'transfer' => $transfer,
            'riasec' => $quiz['discover']['result']['scores'] ?? null,
            'values' => ['money' => (int) ($v['money'] ?? 3), 'fun' => (int) ($v['fun'] ?? 3), 'stability' => (int) ($v['stability'] ?? 3), 'meaning' => (int) ($v['meaning'] ?? 3)],
            'current' => $p['profile']['radar_slug'] ?? null,
            'filled' => count($skills) + count($interests) + count($transfer) + ($quiz['discover'] ?? null ? 3 : 0),
        ];
    }

    /** Does a keyword stem occur in a folded phrase (short stems must be whole words)? */
    private static function hit(string $stem, string $phrase): bool
    {
        if (mb_strlen($stem) <= 3) {
            return (bool) preg_match('/(?<![\p{L}\p{N}])' . preg_quote($stem, '/') . '(?![\p{L}\p{N}])/u', $phrase);
        }
        return str_contains($phrase, $stem) || (mb_strlen($phrase) >= 4 && str_contains($stem, $phrase));
    }

    /** Scores one profession for the user. */
    public static function score(string $slug, array $ctx): array
    {
        $t = self::traits()[$slug];
        $prof = Radar::find($slug);
        $skillHits = [];
        $skillPts = 0.0;
        foreach ($ctx['skills'] as $folded => $s) {
            foreach ($t['keys'] as $k) {
                if (self::hit($k, $folded)) {
                    $skillHits[$s['label']] = true;
                    $skillPts += $s['w'];
                    break;
                }
            }
        }
        foreach ($ctx['transfer'] as $tr) {
            if (array_intersect($tr['stems'], $t['keys'])) {
                $dup = false;
                foreach (array_keys($skillHits) as $h) {
                    $dup = $dup || str_contains(Text::fold($tr['label']), Text::fold((string) $h));
                }
                if (!$dup) {
                    $skillHits[$tr['label']] = true;
                }
                $skillPts += $tr['w'] * 0.8;
            }
        }
        $interestHits = [];
        foreach ($ctx['interests'] as $folded => $label) {
            foreach ($t['keys'] as $k) {
                if (self::hit($k, $folded)) {
                    $interestHits[$label] = true;
                    break;
                }
            }
        }
        $skill = (int) min(100, round($skillPts * 28));
        $interest = (int) min(100, count($interestHits) * 40);
        $riasec = 50;
        if ($ctx['riasec']) {
            $weights = [0.55, 0.3, 0.15];
            $sum = 0;
            $wsum = 0;
            foreach (str_split($t['riasec']) as $i => $letter) {
                $sum += ($ctx['riasec'][$letter] ?? 0) * $weights[$i];
                $wsum += $weights[$i];
            }
            $riasec = (int) round($sum / $wsum);
        }
        $exposure = ($prof['exp'][0] + $prof['exp'][1]) / 2;
        $future = (int) max(0, min(100, self::FUTURE[$prof['trend']] - ($exposure - 3) * 5));
        $love = max($riasec, $interest);
        $fun = (int) round(0.6 * $riasec + 0.4 * $interest);
        $v = $ctx['values'];
        $match = 0.36 * $skill + 0.26 * $love + 0.22 * $future + 0.16 * ($t['pay'] * 20);
        $match += ($v['money'] - 3) * ($t['pay'] - 3) * 1.5 + ($v['stability'] - 3) * ($future - 60) / 15 + ($v['fun'] - 3) * ($fun - 50) / 15;
        $match -= ($t['effort'] - 3) * 2;
        $ikigai = ['love' => $love, 'good_at' => $skill, 'world_needs' => $future, 'paid_for' => $t['pay'] * 20];
        asort($ikigai);
        return [
            'slug' => $slug,
            'name' => $prof['name'],
            'summary' => $prof['summary'],
            'learn' => $prof['learn'],
            'exp' => $prof['exp'],
            'trend' => $prof['trend'],
            'match' => (int) max(5, min(97, round($match))),
            'skill' => $skill,
            'interest' => $interest,
            'riasec' => $riasec,
            'fun' => $fun,
            'future' => $future,
            'pay' => $t['pay'],
            'effort' => $t['effort'],
            'ikigai' => ['love' => $love, 'good_at' => $skill, 'world_needs' => $future, 'paid_for' => $t['pay'] * 20],
            'weak' => array_key_first($ikigai),
            'skill_hits' => array_slice(array_keys($skillHits), 0, 3),
            'interest_hits' => array_slice(array_keys($interestHits), 0, 2),
            'code' => $t['riasec'],
        ];
    }

    /** @return array{close: list<array>, hybrid: list<array>, outside: list<array>, all: list<array>} */
    public static function recommend(array $ctx, int $perBand = 3): array
    {
        $all = [];
        foreach (array_keys(self::traits()) as $slug) {
            if ($slug !== $ctx['current'] && Radar::exists($slug)) {
                $all[] = self::score($slug, $ctx);
            }
        }
        usort($all, static fn($a, $b) => $b['match'] <=> $a['match']);
        $bands = ['close' => [], 'hybrid' => [], 'outside' => []];
        foreach ($all as $p) {
            $band = match (true) {
                $p['skill'] >= 50 => 'close',
                $p['skill'] >= 20 && ($p['interest'] >= 40 || $p['riasec'] >= 60) => 'hybrid',
                $p['skill'] < 20 && ($p['interest'] >= 40 || $p['riasec'] >= 65) => 'outside',
                default => null,
            };
            if ($band !== null && count($bands[$band]) < $perBand) {
                $bands[$band][] = $p + ['band' => $band];
            }
        }
        $bands['all'] = $all;
        return $bands;
    }

    /** Human explanation: "because you have X and you enjoy Y". */
    public static function why(array $p): string
    {
        $parts = [];
        if ($p['skill_hits']) {
            $parts[] = t('paths.why_skills', ['list' => implode(', ', $p['skill_hits'])]);
        }
        if ($p['interest_hits']) {
            $parts[] = t('paths.why_interests', ['list' => implode(', ', $p['interest_hits'])]);
        } elseif ($p['riasec'] >= 60) {
            $parts[] = t('paths.why_type', ['type' => implode(' + ', array_map([Quizzes::class, 'typeName'], str_split(substr($p['code'], 0, 2))))]);
        }
        if ($p['trend'] === 'grow') {
            $parts[] = t('paths.why_grow');
        }
        return $parts ? implode(' ', $parts) : t('paths.why_none');
    }

    public static function current(int $userId): ?string
    {
        $slug = Db::value('SELECT radar_slug FROM profiles WHERE user_id = ?', [$userId]);
        return is_string($slug) && Radar::exists($slug) ? $slug : null;
    }
}
