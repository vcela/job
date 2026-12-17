<?php
declare(strict_types=1);

namespace App\Stats;

use DateTimeImmutable;

/** Numbers for the Statistiky page. Every query is bound to the chosen period. */
final class Report
{
    public const PERIODS = [
        '7d' => [7, '7 dní'],
        '30d' => [30, '30 dní'],
        '3m' => [91, '3 měsíce'],
        '12m' => [365, '12 měsíců'],
    ];

    public string $key;
    public bool $weekly;
    public string $from;
    public string $to;
    public string $prevFrom;
    public string $prevTo;

    /** The last N days including today, and the equally long period before. */
    public function __construct(string $key)
    {
        $this->key = isset(self::PERIODS[$key]) ? $key : '30d';
        $days = self::PERIODS[$this->key][0];
        $today = new DateTimeImmutable('today');
        $this->weekly = $days > 91;
        $this->from = $today->modify('-' . ($days - 1) . ' days')->format('Y-m-d');
        $this->to = $today->format('Y-m-d');
        $this->prevFrom = $today->modify('-' . (2 * $days - 1) . ' days')->format('Y-m-d');
        $this->prevTo = $today->modify('-' . $days . ' days')->format('Y-m-d');
    }

    private function rows(string $sql, bool $previous = false): array
    {
        return Db::all($sql, $previous ? [$this->prevFrom, $this->prevTo] : [$this->from, $this->to]);
    }

    private function value(string $sql, bool $previous = false): float
    {
        return (float) ($this->rows($sql, $previous)[0]['v'] ?? 0);
    }

    public function hasAnyData(): bool
    {
        return Db::value('SELECT 1 FROM stats_pageviews LIMIT 1') !== null;
    }

    /** Only when the whole previous period was measured; a part of it would show false growth. */
    public function canCompare(): bool
    {
        $first = Db::value('SELECT MIN(day) FROM stats_pageviews');
        return $first !== null && $first <= $this->prevFrom;
    }

    public function kpis(bool $previous): array
    {
        return [
            // A visitor is known only within one day, so visitors are summed day by day.
            'visitors' => $this->value('SELECT SUM(c) v FROM (SELECT COUNT(DISTINCT visitor) c FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200 GROUP BY day) t', $previous),
            'visits' => $this->value('SELECT COUNT(DISTINCT session) v FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200', $previous),
            'pageviews' => $this->value('SELECT COUNT(*) v FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200', $previous),
            'duration' => $this->value('SELECT AVG(s) v FROM (SELECT SUM(engaged_ms) s FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200 GROUP BY session) t', $previous) / 1000,
            'bounce' => $this->value('SELECT AVG(n = 1) * 100 v FROM (SELECT COUNT(*) n FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200 GROUP BY session) t', $previous),
            'contacts' => $this->value("SELECT COUNT(*) v FROM stats_events WHERE day BETWEEN ? AND ? AND type IN ('tel', 'mail', 'form')", $previous),
            'links' => $this->value("SELECT COUNT(*) v FROM stats_events WHERE day BETWEEN ? AND ? AND type IN ('link', 'file', 'map')", $previous),
        ];
    }

    /** Visitors and page views per day, or per week for a year. */
    public function timeline(): array
    {
        $byDay = array_column($this->rows('SELECT day, visitors, pageviews FROM stats_daily WHERE day BETWEEN ? AND ?'), null, 'day');
        foreach ($this->rows('SELECT day, COUNT(DISTINCT visitor) visitors, COUNT(*) pageviews FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200 GROUP BY day') as $row) {
            $byDay[$row['day']] = $row;
        }
        $points = [];
        for ($date = new DateTimeImmutable($this->from); ($day = $date->format('Y-m-d')) <= $this->to; $date = $date->modify('+1 day')) {
            $key = $this->weekly ? $date->modify('monday this week')->format('Y-m-d') : $day;
            $points[$key] ??= ['date' => $key, 'visitors' => 0, 'pageviews' => 0];
            $points[$key]['visitors'] += (int) ($byDay[$day]['visitors'] ?? 0);
            $points[$key]['pageviews'] += (int) ($byDay[$day]['pageviews'] ?? 0);
        }
        return array_values($points);
    }

    public function sourceTypes(): array
    {
        return $this->rows('SELECT source_type name, COUNT(*) visits FROM stats_pageviews WHERE day BETWEEN ? AND ? AND is_entry = 1 AND status = 200 GROUP BY source_type ORDER BY visits DESC');
    }

    public function sources(): array
    {
        return $this->rows('SELECT source name, COUNT(*) visits FROM stats_pageviews WHERE day BETWEEN ? AND ? AND is_entry = 1 AND status = 200 GROUP BY source ORDER BY visits DESC LIMIT 12');
    }

    public function referrers(): array
    {
        return $this->rows("SELECT ref name, COUNT(*) visits FROM stats_pageviews WHERE day BETWEEN ? AND ? AND is_entry = 1 AND ref IS NOT NULL AND source_type <> 'search' GROUP BY ref ORDER BY visits DESC LIMIT 12");
    }

    public function campaigns(): array
    {
        return $this->rows('SELECT campaign name, COUNT(*) visits FROM stats_pageviews WHERE day BETWEEN ? AND ? AND is_entry = 1 AND campaign IS NOT NULL GROUP BY campaign ORDER BY visits DESC LIMIT 10');
    }

    /** Where the people who then got in touch came from. */
    public function contactSources(): array
    {
        return $this->rows("SELECT p.source name, COUNT(*) clicks FROM stats_events e JOIN stats_pageviews p ON p.session = e.session AND p.is_entry = 1 WHERE e.day BETWEEN ? AND ? AND e.type IN ('tel', 'mail', 'form') GROUP BY p.source ORDER BY clicks DESC LIMIT 12");
    }

    public function pages(): array
    {
        return $this->rows('SELECT path name, COUNT(*) views, COUNT(DISTINCT day, visitor) visitors, ROUND(AVG(NULLIF(engaged_ms, 0)) / 1000) seconds FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 200 GROUP BY path ORDER BY views DESC LIMIT 15');
    }

    public function entryPages(): array
    {
        return $this->rows(
            'SELECT e.path name, COUNT(*) visits, ROUND(AVG((SELECT COUNT(*) FROM stats_pageviews s WHERE s.session = e.session) = 1) * 100) bounce
             FROM stats_pageviews e WHERE e.day BETWEEN ? AND ? AND e.is_entry = 1 AND e.status = 200
             GROUP BY e.path ORDER BY visits DESC LIMIT 10'
        );
    }

    /** Share of home page visits that reached each section, in the order of the page. */
    public function sections(): array
    {
        $visits = $this->value("SELECT COUNT(DISTINCT session) v FROM stats_pageviews WHERE day BETWEEN ? AND ? AND path = '/' AND status = 200");
        $seen = array_column($this->rows("SELECT label, COUNT(DISTINCT session) visits FROM stats_events WHERE day BETWEEN ? AND ? AND type = 'section' GROUP BY label"), 'visits', 'label');
        $rows = [];
        foreach ([] as $id => $name) {
            $count = (int) ($seen[$id] ?? 0);
            $rows[] = ['name' => $name, 'visits' => $count, 'share' => $visits > 0 ? min(100, $count / $visits * 100) : 0];
        }
        return $rows;
    }

    /** Clicks, by what was clicked. */
    public function clicks(string ...$types): array
    {
        $in = implode(', ', array_map(static fn (string $t): string => "'" . preg_replace('/\W/', '', $t) . "'", $types));
        return $this->rows("SELECT CONCAT(type, ':', label) name, COUNT(*) clicks FROM stats_events WHERE day BETWEEN ? AND ? AND type IN ($in) GROUP BY type, label ORDER BY clicks DESC LIMIT 20");
    }

    /** Visits by a visitor attribute. */
    public function dimension(string $column): array
    {
        if (!in_array($column, ['device', 'browser', 'os', 'country', 'lang'], true)) {
            return [];
        }
        return $this->rows("SELECT COALESCE($column, '') name, COUNT(*) visits FROM stats_pageviews WHERE day BETWEEN ? AND ? AND is_entry = 1 AND status = 200 GROUP BY 1 ORDER BY visits DESC LIMIT 10");
    }

    public function notFound(): array
    {
        return $this->rows('SELECT path name, COUNT(*) hits FROM stats_pageviews WHERE day BETWEEN ? AND ? AND status = 404 GROUP BY path ORDER BY hits DESC LIMIT 10');
    }

    public function bots(): array
    {
        return $this->rows('SELECT bot name, kind, SUM(hits) hits FROM stats_bots WHERE day BETWEEN ? AND ? GROUP BY bot, kind ORDER BY hits DESC LIMIT 20');
    }

    public function refused(): array
    {
        return $this->rows('SELECT reason name, SUM(hits) hits FROM stats_refused WHERE day BETWEEN ? AND ? GROUP BY reason ORDER BY hits DESC');
    }
}
