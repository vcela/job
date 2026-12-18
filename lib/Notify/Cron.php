<?php
declare(strict_types=1);

namespace App\Notify;

use App\Core\Db;
use App\Core\Lang;
use App\Core\Mailer;
use App\Core\Settings;
use App\Feeds\Ats;
use App\Feeds\Search;
use App\Repos\SavedSearches;

/** Background jobs. Run hourly by the hosting cron (tools/cron.php or /cron/{key}). Every step is limited so one run stays short. */
final class Cron
{
    private const SEARCHES_PER_RUN = 40;
    private const COMPANIES_PER_RUN = 60;

    /** @return array<string, mixed> summary per step */
    public static function run(): array
    {
        if ((int) Db::value("SELECT GET_LOCK('job_cron', 0)") !== 1) {
            return ['skipped' => 'already running'];
        }
        $started = microtime(true);
        $out = [];
        foreach (['searches', 'companies', 'tracker', 'push', 'digest', 'prune'] as $step) {
            try {
                $out[$step] = self::$step();
            } catch (\Throwable $e) {
                $out[$step] = 'error: ' . mb_substr($e->getMessage(), 0, 200);
                error_log('cron ' . $step . ': ' . $e->getMessage());
            }
        }
        $out['ms'] = (int) round((microtime(true) - $started) * 1000);
        Settings::set('cron.last_run', date('Y-m-d H:i:s'));
        Settings::set('cron.last_result', (string) json_encode($out, JSON_UNESCAPED_UNICODE));
        Db::value("SELECT RELEASE_LOCK('job_cron')");
        return $out;
    }

    /** New offers for saved searches (each search at most once a day). */
    private static function searches(): int
    {
        $list = Db::all(
            'SELECT s.*, u.locale FROM saved_searches s JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
             WHERE s.notify = 1 AND (s.last_checked IS NULL OR s.last_checked < NOW() - INTERVAL 20 HOUR)
             ORDER BY s.last_checked IS NULL DESC, s.last_checked LIMIT ' . self::SEARCHES_PER_RUN
        );
        $sent = 0;
        foreach ($list as $s) {
            $res = Search::run(SavedSearches::toQuery($s));
            $new = SavedSearches::unseen((int) $s['id'], $res['jobs']);
            if ($new) {
                Lang::set($s['locale'] ?: 'cs');
                $titles = implode(', ', array_slice(array_column($new, 'title'), 0, 3));
                Notifications::add((int) $s['user_id'], 'search', t('notify.search_title', ['n' => (string) count($new), 'name' => $s['name']]), $titles, '/app/hledani?' . SavedSearches::params(SavedSearches::toQuery($s)));
                SavedSearches::markSeen((int) $s['id'], array_column($new, 'hash'));
                $sent++;
            }
            Db::run('UPDATE saved_searches SET last_checked = NOW() WHERE id = ?', [$s['id']]);
        }
        return $sent;
    }

    /** New positions on watched companies' careers feeds. */
    private static function companies(): int
    {
        $list = Db::all(
            "SELECT c.*, u.locale FROM companies c JOIN users u ON u.id = c.user_id AND u.deleted_at IS NULL
             WHERE c.ats IS NOT NULL AND c.mode = 'watch' AND (c.ats_checked IS NULL OR c.ats_checked < NOW() - INTERVAL 20 HOUR)
             ORDER BY c.ats_checked IS NULL DESC, c.ats_checked LIMIT " . self::COMPANIES_PER_RUN
        );
        $sent = 0;
        foreach (Ats::check($list) as $id => $r) {
            if (!$r['new']) {
                continue;
            }
            $c = array_values(array_filter($list, static fn($x) => (int) $x['id'] === $id))[0];
            Lang::set($c['locale'] ?: 'cs');
            Notifications::add((int) $c['user_id'], 'company', t('notify.company_title', ['company' => $c['name'], 'n' => (string) count($r['new'])]), implode(', ', array_slice(array_column($r['new'], 'title'), 0, 3)), '/app/firmy/' . $id . '#pozice');
            $sent++;
        }
        return $sent;
    }

    /** Due next steps and applications without an answer for 7 days. */
    private static function tracker(): int
    {
        $due = Db::all(
            "SELECT t.*, u.locale FROM tracker_items t JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
             WHERE t.status <> 'closed' AND t.next_action_at IS NOT NULL AND t.next_action_at <= CURDATE()
               AND (t.reminded_at IS NULL OR t.reminded_at < t.next_action_at) LIMIT 200"
        );
        $quiet = Db::all(
            "SELECT t.*, u.locale FROM tracker_items t JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
             WHERE t.status = 'applied' AND t.updated_at < NOW() - INTERVAL 7 DAY
               AND (t.reminded_at IS NULL OR t.reminded_at < t.updated_at) LIMIT 200"
        );
        $n = 0;
        foreach ([['due', $due], ['silent', $quiet]] as [$kind, $rows]) {
            foreach ($rows as $t) {
                Lang::set($t['locale'] ?: 'cs');
                $title = $kind === 'due'
                    ? t('notify.tracker_due', ['title' => $t['title']])
                    : t('notify.tracker_silent', ['title' => $t['title']]);
                $body = $kind === 'due' ? (string) $t['next_action'] : t('notify.tracker_silent_body');
                Notifications::add((int) $t['user_id'], 'tracker', $title, $body, '/app/tracker/' . $t['id']);
                Db::run('UPDATE tracker_items SET reminded_at = NOW(), updated_at = updated_at WHERE id = ?', [$t['id']]);
                $n++;
            }
        }
        $steps = Db::all(
            "SELECT s.*, u.locale FROM roadmap_steps s JOIN goals g ON g.id = s.goal_id AND g.active = 1
             JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
             WHERE s.done_at IS NULL AND s.due IS NOT NULL AND s.due <= CURDATE() AND s.reminded_at IS NULL LIMIT 200"
        );
        foreach ($steps as $st) {
            Lang::set($st['locale'] ?: 'cs');
            Notifications::add((int) $st['user_id'], 'goal', t('notify.step_due', ['title' => $st['title']]), null, '/app/cil#kroky');
            Db::run('UPDATE roadmap_steps SET reminded_at = NOW() WHERE id = ?', [$st['id']]);
            $n++;
        }
        return $n;
    }

    /** Push for fresh notifications, outside each user's quiet hours. */
    private static function push(): int|string
    {
        Db::run('UPDATE notifications SET pushed_at = NOW() WHERE pushed_at IS NULL AND created_at < NOW() - INTERVAL 2 DAY');
        if (!WebPush::ready()) {
            return 'no keys';
        }
        $rows = Db::all(
            'SELECT n.*, u.locale, COALESCE(p.push, 1) AS push_on, COALESCE(p.quiet_from, 21) AS quiet_from, COALESCE(p.quiet_to, 8) AS quiet_to
             FROM notifications n JOIN users u ON u.id = n.user_id LEFT JOIN notification_prefs p ON p.user_id = n.user_id
             WHERE n.pushed_at IS NULL ORDER BY n.id LIMIT 300'
        );
        $hour = (int) date('G');
        $messages = [];
        $done = [];
        foreach ($rows as $n) {
            if (!$n['push_on']) {
                $done[] = (int) $n['id'];
                continue;
            }
            if (Notifications::quiet($n, $hour)) {
                continue;
            }
            $done[] = (int) $n['id'];
            Lang::set($n['locale'] ?: 'cs');
            foreach (Db::all('SELECT * FROM push_subscriptions WHERE user_id = ?', [$n['user_id']]) as $sub) {
                $messages[] = ['sub' => $sub, 'payload' => ['title' => $n['title'], 'body' => (string) $n['body'], 'url' => url($n['url'] ?: '/app/upozorneni')]];
            }
        }
        $ok = 0;
        foreach (array_chunk($messages, 50) as $chunk) {
            foreach (WebPush::send($chunk) as $i => $status) {
                $sub = $chunk[$i]['sub'];
                if ($status >= 200 && $status < 300) {
                    $ok++;
                    Db::run('UPDATE push_subscriptions SET last_ok = NOW() WHERE id = ?', [$sub['id']]);
                } elseif (in_array($status, [404, 410], true)) {
                    Db::run('DELETE FROM push_subscriptions WHERE id = ?', [$sub['id']]);
                }
            }
        }
        foreach ($done as $id) {
            Db::run('UPDATE notifications SET pushed_at = NOW() WHERE id = ?', [$id]);
        }
        return $ok;
    }

    /** E-mail summary of unread notifications, daily or weekly, sent in the morning. */
    private static function digest(?int $hour = null): int
    {
        $hour ??= (int) date('G');
        if ($hour < 7 || $hour > 10) {
            return 0;
        }
        $users = Db::all(
            "SELECT u.id, u.email, u.locale, COALESCE(p.digest, 'weekly') AS digest, p.last_digest
             FROM users u LEFT JOIN notification_prefs p ON p.user_id = u.id
             WHERE u.deleted_at IS NULL AND u.verified_at IS NOT NULL AND COALESCE(p.digest, 'weekly') <> 'off'
               AND EXISTS (SELECT 1 FROM notifications n WHERE n.user_id = u.id AND n.read_at IS NULL AND n.emailed_at IS NULL)
             LIMIT 80"
        );
        $sent = 0;
        foreach ($users as $u) {
            $gap = $u['digest'] === 'daily' ? 20 * 3600 : 6 * 86400 + 20 * 3600;
            if ($u['last_digest'] && strtotime((string) $u['last_digest']) > time() - $gap) {
                continue;
            }
            if ($u['digest'] === 'weekly' && (int) date('N') !== 1 && $u['last_digest'] !== null) {
                continue;
            }
            Lang::set($u['locale'] ?: 'cs');
            $items = Db::all('SELECT * FROM notifications WHERE user_id = ? AND read_at IS NULL AND emailed_at IS NULL ORDER BY created_at DESC LIMIT 30', [$u['id']]);
            $lines = [t('notify.digest_intro'), ''];
            foreach ($items as $n) {
                $lines[] = '• ' . $n['title'] . ($n['body'] ? "\n  " . $n['body'] : '');
                $lines[] = '  ' . abs_url($n['url'] ?: '/app/upozorneni');
                $lines[] = '';
            }
            $lines[] = t('notify.digest_settings', ['url' => abs_url('/app/upozorneni') . '#nastaveni']);
            if (Mailer::send($u['email'], t('notify.digest_subject', ['n' => (string) count($items)]), implode("\n", $lines))) {
                Db::run('UPDATE notifications SET emailed_at = NOW() WHERE user_id = ? AND id IN (' . implode(',', array_map('intval', array_column($items, 'id'))) . ')', [$u['id']]);
                Db::run(
                    "INSERT INTO notification_prefs (user_id, last_digest) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE last_digest = NOW()",
                    [$u['id']]
                );
                $sent++;
            }
        }
        return $sent;
    }

    private static function prune(): int
    {
        Db::run('DELETE FROM notifications WHERE created_at < NOW() - INTERVAL 120 DAY');
        return Search::prune();
    }
}
