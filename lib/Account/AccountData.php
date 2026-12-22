<?php
declare(strict_types=1);

namespace App\Account;

use App\Core\Db;

/** GDPR: export of everything stored about a user, and full account deletion. */
final class AccountData
{
    /** Tables with a user_id column whose rows belong to the user (secrets excluded below). */
    private const TABLES = [
        'profiles', 'user_languages', 'user_skills', 'user_interests', 'user_experience', 'user_education',
        'values_profiles', 'ikigai', 'quiz_results', 'goals', 'roadmap_steps', 'own_ideas',
        'companies', 'jobs', 'tracker_items', 'saved_searches', 'notifications', 'notification_prefs',
        'public_profiles', 'portfolio_items', 'profile_messages', 'shares', 'ai_documents', 'consents',
    ];

    public static function export(int $userId): array
    {
        $user = Db::one('SELECT id, email, name, role, locale, country, verified_at, last_login_at, created_at, totp_enabled_at, google_sub IS NOT NULL AS google_linked FROM users WHERE id = ?', [$userId]);
        $out = [
            'format' => 'job-ikigai-export/1',
            'exported_at' => gmdate('c'),
            'account' => $user,
        ];
        foreach (self::TABLES as $table) {
            try {
                $rows = Db::all('SELECT * FROM `' . $table . '` WHERE user_id = ?', [$userId]);
            } catch (\Throwable) {
                continue;
            }
            $out[$table] = array_map([self::class, 'decodeJson'], $rows);
        }
        $out['tracker_events'] = Db::all('SELECT e.* FROM tracker_events e JOIN tracker_items i ON i.id = e.item_id WHERE i.user_id = ?', [$userId]);
        $out['push_devices'] = (int) Db::value('SELECT COUNT(*) FROM push_subscriptions WHERE user_id = ?', [$userId]);
        $out['ai_usage'] = Db::all('SELECT feature, model, input_tokens, output_tokens, status, created_at FROM ai_usage WHERE user_id = ?', [$userId]);
        return $out;
    }

    private static function decodeJson(array $row): array
    {
        foreach ($row as $k => $v) {
            if (is_string($v) && $v !== '' && ($v[0] === '{' || $v[0] === '[')) {
                $d = json_decode($v, true);
                if (is_array($d)) {
                    $row[$k] = $d;
                }
            }
        }
        return $row;
    }

    public static function isLastAdmin(int $userId): bool
    {
        $role = Db::value('SELECT role FROM users WHERE id = ?', [$userId]);
        return $role === 'admin' && (int) Db::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL") <= 1;
    }

    /** Removes files first, then the user row; all personal rows go with ON DELETE CASCADE. */
    public static function delete(int $userId): void
    {
        \App\Repos\PublicProfile::purgeFiles($userId);
        foreach (Db::all('SELECT token FROM shares WHERE user_id = ?', [$userId]) as $s) {
            @unlink(\App\Play\OgImage::path((string) $s['token']));
        }
        Db::run('DELETE FROM users WHERE id = ?', [$userId]);
    }
}
