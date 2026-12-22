<?php
declare(strict_types=1);

namespace App\Guide;

use App\Radar\Radar;

/**
 * Transition simulator: an orientational model of switching from the current work to a target profession.
 * Three scenarios (safe, balanced, bold) are compared with staying, month by month over three years.
 */
final class Simulator
{
    public const MONTHS = 36;
    public const SCENARIOS = ['safe', 'balanced', 'bold'];
    private const DRIFT = ['grow' => 0.03, 'stable' => 0.0, 'transform' => -0.02, 'decline' => -0.06];
    private const SHAPE = [
        // hours multiplier, side-project months, part-time months, side income share of target, quits the job for the side phase
        'safe' => [1.0, 6, 6, 0.05, false],
        'balanced' => [1.25, 4, 3, 0.1, false],
        'bold' => [1.6, 3, 0, 0.25, true],
    ];

    /** Cleans the form input; defaults come from the profile and the active goal. */
    public static function input(array $q, array $profile, ?string $goalSlug, ?string $current): array
    {
        $num = static fn(string $k, int $def, int $min, int $max): int => isset($q[$k]) && $q[$k] !== ''
            ? max($min, min($max, (int) preg_replace('/\D/', '', (string) $q[$k]))) : $def;
        $traits = Paths::traits();
        $to = is_string($q['to'] ?? null) && isset($traits[$q['to']]) ? $q['to'] : ($goalSlug && isset($traits[$goalSlug]) ? $goalSlug : null);
        $from = is_string($q['from'] ?? null) && isset($traits[$q['from']]) ? $q['from'] : ($current && isset($traits[$current]) ? $current : null);
        $currency = in_array($profile['currency'] ?? '', ['CZK', 'EUR', 'GBP', 'CHF'], true) ? $profile['currency'] : 'CZK';
        $big = $currency === 'CZK';
        $income = $num('income', (int) ($profile['min_salary'] ?? 0) ?: ($big ? 40000 : 2500), 0, $big ? 1_000_000 : 50_000);
        return [
            'to' => $to,
            'from' => $from,
            'currency' => $currency,
            'income' => $income,
            'target' => $num('target', 0, 0, $big ? 1_000_000 : 50_000),
            'expenses' => $num('expenses', (int) round($income * 0.7), 0, $big ? 1_000_000 : 50_000),
            'reserve' => $num('reserve', $income * 3, 0, $big ? 50_000_000 : 2_000_000),
            'hours' => $num('hours', 6, 1, 40),
        ];
    }

    public static function run(array $in, array $ctx): ?array
    {
        if ($in['to'] === null) {
            return null;
        }
        $traits = Paths::traits();
        $t = $traits[$in['to']];
        $score = Paths::score($in['to'], $ctx);
        $fromPay = $in['from'] ? $traits[$in['from']]['pay'] : 3;
        $ratio = max(0.6, min(1.8, $t['pay'] / max(1, $fromPay)));
        $target = $in['target'] > 0 ? $in['target'] : (int) (round($in['income'] * $ratio / 100) * 100);
        $gap = 100 - $score['skill'];
        $hoursNeeded = (int) (round((60 + $gap * 4 + $t['effort'] * 50) / 10) * 10);
        $fromProf = $in['from'] ? Radar::find($in['from']) : null;
        $drift = self::DRIFT[$fromProf['trend'] ?? 'stable'];

        $stay = [];
        for ($m = 0; $m < self::MONTHS; $m++) {
            $stay[] = (int) round($in['income'] * (1 + $drift * $m / 12));
        }
        $out = [];
        foreach (self::SCENARIOS as $key) {
            $out[$key] = self::scenario($key, $in, $target, $hoursNeeded, $stay);
        }
        return [
            'profession' => $score,
            'target' => $target,
            'hours_needed' => $hoursNeeded,
            'stay' => $stay,
            'stay_trend' => $fromProf['trend'] ?? null,
            'from_name' => $fromProf['name'] ?? null,
            'scenarios' => $out,
            'max' => max(array_merge($stay, ...array_map(static fn($s) => $s['series'], array_values($out)))),
        ];
    }

    private static function scenario(string $key, array $in, int $target, int $hoursNeeded, array $stay): array
    {
        [$mult, $sideLen, $partLen, $sideShare, $quits] = self::SHAPE[$key];
        $perMonth = $in['hours'] * $mult * 4.33;
        $learn = (int) max(1, min(24, ceil($hoursNeeded / $perMonth)));
        $phases = [['learn', 0, $learn], ['side', $learn, $sideLen]];
        if ($partLen > 0) {
            $phases[] = ['part', $learn + $sideLen, $partLen];
        }
        $switch = $learn + $sideLen + $partLen;
        $phases[] = ['full', $switch, max(0, self::MONTHS - $switch)];

        $series = [];
        $balance = 0;
        $low = 0;
        $cum = 0;
        $cumStay = 0;
        $even = null;
        for ($m = 0; $m < self::MONTHS; $m++) {
            if ($m < $learn) {
                $v = $in['income'];
            } elseif ($m < $learn + $sideLen) {
                $v = ($quits ? 0 : $in['income']) + $target * $sideShare * (($m - $learn + 1) / $sideLen);
            } elseif ($m < $switch) {
                $v = $in['income'] * 0.5 + $target * 0.45;
            } else {
                $v = $target * min(1.0, 0.85 + 0.15 * ($m - $switch) / 12);
            }
            $v = (int) round($v);
            $series[] = $v;
            $balance += $v - $in['expenses'];
            $low = min($low, $balance);
            $cum += $v;
            $cumStay += $stay[$m];
            if ($even === null && $m >= $switch && $cum >= $cumStay) {
                $even = $m + 1;
            }
        }
        $minIncome = min($series);
        return [
            'key' => $key,
            'phases' => $phases,
            'learn' => $learn,
            'switch' => $switch,
            'series' => $series,
            'min' => $minIncome,
            'reserve_used' => (int) max(0, -$low),
            'reserve_ok' => $in['reserve'] + $low >= 0,
            'even' => $even,
            'end' => $series[self::MONTHS - 1],
            'diff' => $cum - $cumStay,
        ];
    }

    /** Milestones of one scenario as roadmap steps: [title, months from now]. */
    public static function milestones(array $s, array $result): array
    {
        $name = $result['profession']['name'];
        $out = [[t('sim.ms_learn', ['h' => $result['hours_needed']]), $s['learn']]];
        $out[] = [t('sim.ms_side', ['name' => $name]), $s['learn'] + 1];
        foreach ($s['phases'] as [$phase, $start]) {
            if ($phase === 'part') {
                $out[] = [t('sim.ms_part'), $start];
            }
        }
        $out[] = [t('sim.ms_full', ['name' => $name]), $s['switch']];
        return $out;
    }
}
