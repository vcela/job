<?php
declare(strict_types=1);

namespace App\Feeds;

/** Orientation score 0–100 of how well an offer fits the profile, with the reasons behind it. */
final class Fit
{
    private array $skills = [];
    private array $countries = [];
    private array $modes = [];
    private ?int $minSalary = null;
    private ?string $currency = null;
    private bool $empty;

    public function __construct(array $profile)
    {
        foreach ($profile['skills'] ?? [] as $s) {
            $name = Text::fold((string) $s['name']);
            if (mb_strlen($name) >= 2) {
                $this->skills[$name] = (string) $s['name'];
            }
        }
        $p = $profile['profile'] ?? [];
        if (!empty($p['country'])) {
            $this->countries[] = $p['country'];
        }
        $this->countries = array_unique(array_merge($this->countries, $profile['relocate'] ?? []));
        $this->modes = $profile['work_modes'] ?? [];
        $this->minSalary = !empty($p['min_salary']) ? (int) $p['min_salary'] : null;
        $this->currency = $p['currency'] ?? null;
        $this->empty = !$this->skills && !$this->countries && !$this->modes && !$this->minSalary;
    }

    public function hasProfile(): bool
    {
        return !$this->empty;
    }

    /** @return array{score: int, reasons: list<string>} */
    public function score(array $job): array
    {
        if ($this->empty) {
            return ['score' => 0, 'reasons' => []];
        }
        $text = ' ' . Text::fold($job['title'] . ' ' . ($job['snippet'] ?? '')) . ' ';
        $title = ' ' . Text::fold((string) $job['title']) . ' ';
        $points = 0;
        $max = 0;
        $reasons = [];

        if ($this->skills) {
            $max += 50;
            $hits = [];
            foreach ($this->skills as $folded => $label) {
                $re = '/(?<![\p{L}\p{N}])' . preg_quote($folded, '/') . '(?![\p{L}\p{N}])/u';
                if (preg_match($re, $title)) {
                    $hits[$label] = 2;
                } elseif (preg_match($re, $text)) {
                    $hits[$label] = 1;
                }
            }
            if ($hits) {
                $points += min(50, 18 * array_sum($hits));
                $reasons[] = t('match.skills', ['list' => implode(', ', array_slice(array_keys($hits), 0, 4))]);
            }
        }
        if ($this->countries) {
            $max += 20;
            if (!empty($job['remote'])) {
                $points += 20;
            } elseif (!empty($job['country']) && in_array($job['country'], $this->countries, true)) {
                $points += 20;
                $reasons[] = t('match.country');
            }
        }
        if ($this->modes) {
            $max += 15;
            if (!empty($job['remote']) && in_array('remote', $this->modes, true)) {
                $points += 15;
                $reasons[] = t('match.remote');
            } elseif (empty($job['remote']) && array_intersect($this->modes, ['onsite', 'hybrid'])) {
                $points += 10;
            }
        }
        if ($this->minSalary) {
            $max += 15;
            $top = (int) ($job['salary_max'] ?: $job['salary_min']);
            if ($top > 0 && (!$this->currency || !$job['currency'] || $job['currency'] === $this->currency)) {
                if ($top >= $this->minSalary) {
                    $points += 15;
                    $reasons[] = t('match.salary');
                }
            } else {
                $points += 5;
            }
        }
        return ['score' => $max > 0 ? (int) round($points / $max * 100) : 0, 'reasons' => $reasons];
    }

    /** Adds score and reasons to each job and sorts best first (stable for equal scores). */
    public function rank(array $jobs): array
    {
        foreach ($jobs as $i => $j) {
            $jobs[$i] += $this->score($j);
            $jobs[$i]['_i'] = $i;
        }
        if (!$this->empty) {
            usort($jobs, static fn($a, $b) => [$b['score'], $a['_i']] <=> [$a['score'], $b['_i']]);
        }
        return $jobs;
    }
}
