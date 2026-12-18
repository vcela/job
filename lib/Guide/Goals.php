<?php
declare(strict_types=1);

namespace App\Guide;

use App\Core\Db;
use App\Core\Input;
use App\Radar\Radar;
use App\Repos\Tracker;

/** "My goal" and its roadmap of steps. One active goal per user. */
final class Goals
{
    public const TYPES = ['learn', 'project', 'network', 'search', 'apply', 'milestone', 'own'];

    public static function active(int $userId): ?array
    {
        $goal = Db::one('SELECT * FROM goals WHERE user_id = ? AND active = 1 ORDER BY id DESC LIMIT 1', [$userId]);
        if ($goal === null) {
            return null;
        }
        $goal['steps'] = Db::all('SELECT * FROM roadmap_steps WHERE goal_id = ? ORDER BY done_at IS NOT NULL, due IS NULL, due, sort, id', [$goal['id']]);
        $total = count($goal['steps']);
        $done = count(array_filter($goal['steps'], static fn($s) => $s['done_at'] !== null));
        $goal['progress'] = $total ? (int) round($done / $total * 100) : 0;
        $goal['done'] = $done;
        $goal['total'] = $total;
        $goal['next'] = array_values(array_filter($goal['steps'], static fn($s) => $s['done_at'] === null))[0] ?? null;
        return $goal;
    }

    /** Creates a goal from a recommended profession and generates its roadmap. */
    public static function fromProfession(int $userId, string $slug, string $band, string $why, int $effort): int
    {
        $p = Radar::find($slug);
        $months = max(2, min(12, $effort * 2));
        $goalId = self::create($userId, $band, $slug, $p['name'], $why, $months);
        $steps = [];
        $week = 2;
        foreach (array_slice($p['learn'], 0, 3) as $item) {
            $steps[] = ['learn', t('road.learn', ['what' => $item]), $week, null];
            $week += 3;
        }
        $steps[] = ['search', t('road.search', ['name' => $p['name']]), 1, '/app/hledani?q=' . rawurlencode(self::searchTerm($p['name']))];
        $steps[] = ['network', t('road.network'), 4, null];
        $steps[] = ['project', t('road.project', ['name' => $p['name']]), $week, null];
        $steps[] = ['apply', t('road.apply'), $week + 3, '/app/tracker'];
        $steps[] = ['milestone', t('road.review'), max($week + 4, $months * 4), null];
        self::insertSteps($userId, $goalId, $steps);
        return $goalId;
    }

    /** Creates a goal from an own-project idea. */
    public static function fromIdea(int $userId, array $idea): int
    {
        $goalId = self::create($userId, 'own', null, $idea['title'], $idea['fit'] ?? null, 6);
        $steps = [];
        $week = 1;
        foreach ($idea['first_steps'] ?? [] as $s) {
            $steps[] = ['own', $s, $week, null];
            $week += 2;
        }
        $steps[] = ['milestone', t('road.first_customer'), $week + 4, null];
        $steps[] = ['milestone', t('road.review'), 24, null];
        self::insertSteps($userId, $goalId, $steps);
        return $goalId;
    }

    private static function create(int $userId, string $band, ?string $slug, string $title, ?string $why, int $months): int
    {
        Db::run('UPDATE goals SET active = 0 WHERE user_id = ?', [$userId]);
        return Db::insert('goals', [
            'user_id' => $userId,
            'band' => $band,
            'slug' => $slug,
            'title' => mb_substr($title, 0, 200),
            'why' => $why !== null ? mb_substr($why, 0, 500) : null,
            'target_date' => date('Y-m-d', strtotime('+' . $months . ' months')),
        ]);
    }

    /** @param list<array{0: string, 1: string, 2: int, 3: ?string}> $steps [type, title, week, link] */
    private static function insertSteps(int $userId, int $goalId, array $steps): void
    {
        foreach ($steps as $i => [$type, $title, $week, $link]) {
            Db::insert('roadmap_steps', [
                'goal_id' => $goalId,
                'user_id' => $userId,
                'title' => mb_substr($title, 0, 200),
                'type' => $type,
                'due' => date('Y-m-d', strtotime('+' . $week . ' weeks')),
                'link' => $link,
                'sort' => $i,
            ]);
        }
    }

    private static function searchTerm(string $name): string
    {
        return trim((string) preg_replace('/\/\S*|\s+a\s+.*$|\s+and\s+.*$/u', '', $name));
    }

    public static function step(int $userId, int $id): ?array
    {
        return Db::one('SELECT * FROM roadmap_steps WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function toggle(int $userId, int $id): void
    {
        Db::run('UPDATE roadmap_steps SET done_at = IF(done_at IS NULL, NOW(), NULL) WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function addStep(int $userId, array $in): bool
    {
        $goal = self::active($userId);
        $title = Input::text($in['title'] ?? '', 200);
        if ($goal === null || $title === null) {
            return false;
        }
        Db::insert('roadmap_steps', [
            'goal_id' => $goal['id'], 'user_id' => $userId, 'title' => $title, 'type' => 'own',
            'due' => Input::date($in['due'] ?? ''), 'sort' => 100,
        ]);
        return true;
    }

    public static function setDue(int $userId, int $id, string $due): void
    {
        Db::run('UPDATE roadmap_steps SET due = ?, reminded_at = NULL WHERE id = ? AND user_id = ?', [Input::date($due), $id, $userId]);
    }

    public static function deleteStep(int $userId, int $id): void
    {
        Db::run('DELETE FROM roadmap_steps WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** Puts a step into the tracker as an idea with the step as the next action. */
    public static function toTracker(int $userId, int $id): ?int
    {
        $step = self::step($userId, $id);
        if ($step === null) {
            return null;
        }
        if ($step['tracker_id'] && Db::value('SELECT id FROM tracker_items WHERE id = ? AND user_id = ?', [$step['tracker_id'], $userId])) {
            return (int) $step['tracker_id'];
        }
        $goal = Db::one('SELECT title FROM goals WHERE id = ?', [$step['goal_id']]);
        $trackerId = Tracker::create($userId, ['title' => mb_substr(($goal['title'] ?? '') . ': ' . $step['title'], 0, 200)]);
        if ($trackerId === null) {
            return null;
        }
        Db::run('UPDATE tracker_items SET next_action = ?, next_action_at = ? WHERE id = ?', [mb_substr($step['title'], 0, 200), $step['due'], $trackerId]);
        Db::run('UPDATE roadmap_steps SET tracker_id = ? WHERE id = ?', [$trackerId, $id]);
        return $trackerId;
    }

    public static function abandon(int $userId): void
    {
        Db::run('UPDATE goals SET active = 0 WHERE user_id = ?', [$userId]);
    }
}
