<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;
use App\Core\Images;

final class PublicProfile
{
    public const OPEN_TO = ['collab', 'gig', 'volunteer', 'mentoring', 'freelance', 'job'];
    public const SECTIONS = ['ikigai', 'work', 'dream', 'portfolio', 'skills'];
    public const KINDS = ['photo', 'video', 'link', 'project'];
    public const LEVELS = ['pro', 'learning'];
    public const MAX_ITEMS = 24;
    public const AVATAR_PX = 480;
    public const RESERVED = [
        'admin', 'administrator', 'api', 'app', 'assets', 'blog', 'cs', 'en', 'help', 'ikigai', 'info', 'job', 'jobikigai',
        'job-ikigai', 'kontakt', 'login', 'mail', 'me', 'moderator', 'navsteva', 'null', 'podpora', 'podminky', 'prihlaseni',
        'profil', 'registrace', 'root', 'sitemap', 'soukromi', 'static', 'support', 'system', 'u', 'undefined', 'uploads',
        'user', 'www', 'czech-this', 'czechthis', 'ai-radar', 'cron', 'odhlaseni', 'abuse', 'security', 'webmaster',
    ];

    public static function forUser(int $userId): ?array
    {
        $row = Db::one('SELECT * FROM public_profiles WHERE user_id = ?', [$userId]);
        return $row ? self::decorate($row) : null;
    }

    /** A profile that anyone may see: enabled, not hidden, account active. */
    public static function findPublic(string $nick): ?array
    {
        $row = Db::one(
            'SELECT pp.* FROM public_profiles pp JOIN users u ON u.id = pp.user_id
             WHERE pp.nick = ? AND pp.enabled = 1 AND pp.hidden_by_admin = 0 AND u.deleted_at IS NULL',
            [$nick]
        );
        return $row ? self::decorate($row) : null;
    }

    public static function findByNick(string $nick): ?array
    {
        $row = Db::one('SELECT * FROM public_profiles WHERE nick = ?', [$nick]);
        return $row ? self::decorate($row) : null;
    }

    private static function decorate(array $row): array
    {
        $row['open_to'] = self::set($row['open_to']);
        $row['sections'] = $row['sections'] === null ? self::SECTIONS : self::set($row['sections']);
        return $row;
    }

    /** @return string[] */
    private static function set(?string $csv): array
    {
        return $csv === null || $csv === '' ? [] : explode(',', $csv);
    }

    /** Translation key of the problem, or null when the nick is usable for this user. */
    public static function nickError(string $nick, int $userId): ?string
    {
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]$/', $nick)) {
            return 'pub.err_nick_format';
        }
        if (in_array($nick, self::RESERVED, true) || str_contains($nick, '--')) {
            return 'pub.err_nick_reserved';
        }
        $owner = Db::value('SELECT user_id FROM public_profiles WHERE nick = ?', [$nick]);
        if ($owner !== null && (int) $owner !== $userId) {
            return 'pub.err_nick_taken';
        }
        return null;
    }

    public static function suggestNick(string $name, int $userId): string
    {
        $base = substr(trim(preg_replace('/-+/', '-', slugify($name)) ?? '', '-'), 0, 24);
        if (strlen($base) < 3 || $base === 'clanek') {
            $base = 'ikigai';
        }
        $nick = $base;
        for ($i = 2; self::nickError($nick, $userId) !== null && $i < 50; $i++) {
            $nick = $base . '-' . $i;
        }
        return $nick;
    }

    public static function save(int $userId, array $f): void
    {
        Db::run(
            'INSERT INTO public_profiles (user_id, nick, enabled, indexable, display_name, intro, dream, help_with, open_to, sections)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE nick = VALUES(nick), enabled = VALUES(enabled), indexable = VALUES(indexable),
               display_name = VALUES(display_name), intro = VALUES(intro), dream = VALUES(dream), help_with = VALUES(help_with),
               open_to = VALUES(open_to), sections = VALUES(sections)',
            [
                $userId, $f['nick'], $f['enabled'] ? 1 : 0, $f['indexable'] ? 1 : 0, $f['display_name'], $f['intro'],
                $f['dream'], $f['help_with'], implode(',', $f['open_to']), implode(',', $f['sections']),
            ]
        );
    }

    public static function disable(int $userId): void
    {
        Db::run('UPDATE public_profiles SET enabled = 0 WHERE user_id = ?', [$userId]);
    }

    // Avatar ---------------------------------------------------------------

    public static function avatar(int $userId): ?string
    {
        $v = Db::value('SELECT avatar FROM profiles WHERE user_id = ?', [$userId]);
        return is_string($v) && $v !== '' ? $v : null;
    }

    public static function avatarUrl(?string $name): ?string
    {
        return $name ? base_path() . '/uploads/avatars/' . $name : null;
    }

    /** Stores the upload as a centred square WebP and returns the filename relative to uploads/avatars. */
    public static function storeAvatar(int $userId, array $file): string
    {
        $name = self::relative(Images::storeUpload($file, 'avatars'), 'avatars');
        $path = ROOT . '/uploads/avatars/' . $name;
        $src = imagecreatefromwebp($path);
        if ($src) {
            $w = imagesx($src);
            $h = imagesy($src);
            $side = min($w, $h);
            $out = min(self::AVATAR_PX, $side);
            $dst = imagecreatetruecolor($out, $out);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $out, $out, $side, $side);
            imagewebp($dst, $path, 82);
            imagedestroy($src);
            imagedestroy($dst);
        }
        $old = self::avatar($userId);
        Db::run('INSERT INTO profiles (user_id, avatar) VALUES (?, ?) ON DUPLICATE KEY UPDATE avatar = VALUES(avatar)', [$userId, $name]);
        self::unlinkUpload('avatars', $old);
        return $name;
    }

    public static function removeAvatar(int $userId): void
    {
        $old = self::avatar($userId);
        Db::run('UPDATE profiles SET avatar = NULL WHERE user_id = ?', [$userId]);
        self::unlinkUpload('avatars', $old);
    }

    private static function relative(string $url, string $folder): string
    {
        $prefix = base_path() . '/uploads/' . $folder . '/';
        return str_starts_with($url, $prefix) ? substr($url, strlen($prefix)) : basename($url);
    }

    private static function unlinkUpload(string $folder, ?string $name): void
    {
        if ($name && preg_match('#^[0-9/]*[a-f0-9]{16}\.webp$#', $name)) {
            $path = ROOT . '/uploads/' . $folder . '/' . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    // Portfolio ------------------------------------------------------------

    public static function items(int $userId): array
    {
        $rows = Db::all('SELECT * FROM portfolio_items WHERE user_id = ? ORDER BY sort, id', [$userId]);
        foreach ($rows as &$r) {
            $r['embed'] = $r['kind'] === 'video' && $r['url'] ? self::embedUrl($r['url']) : null;
            $r['image_url'] = $r['image'] ? base_path() . '/uploads/portfolio/' . $r['image'] : null;
            $r['image_size'] = null;
            if ($r['image']) {
                $size = @getimagesize(ROOT . '/uploads/portfolio/' . $r['image']);
                $r['image_size'] = $size ? [$size[0], $size[1]] : [1200, 900];
            }
        }
        return $rows;
    }

    public static function countItems(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM portfolio_items WHERE user_id = ?', [$userId]);
    }

    /** Privacy-friendly embed address for YouTube and Vimeo links, null for anything else. */
    public static function embedUrl(string $url): ?string
    {
        $p = parse_url($url);
        $host = strtolower(preg_replace('/^(www\.|m\.)/', '', $p['host'] ?? '') ?? '');
        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $q);
        $id = null;
        if ($host === 'youtu.be') {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
            if (isset($q['v']) && is_string($q['v'])) {
                $id = $q['v'];
            } elseif (preg_match('#^/(?:embed|shorts|live|v)/([^/?]+)#', $path, $m)) {
                $id = $m[1];
            }
        }
        if ($id !== null) {
            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
        }
        if ($host === 'vimeo.com' || $host === 'player.vimeo.com') {
            if (preg_match('#/(?:video/)?(\d{6,12})(?:/|$)#', $path, $m)) {
                return 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1';
            }
        }
        return null;
    }

    public static function addItem(int $userId, array $item): int
    {
        $sort = (int) Db::value('SELECT COALESCE(MAX(sort), -1) FROM portfolio_items WHERE user_id = ?', [$userId]) + 1;
        return Db::insert('portfolio_items', $item + ['user_id' => $userId, 'sort' => $sort]);
    }

    public static function storePortfolioImage(array $file): string
    {
        return self::relative(Images::storeUpload($file, 'portfolio'), 'portfolio');
    }

    public static function deleteItem(int $userId, int $id): bool
    {
        $row = Db::one('SELECT image FROM portfolio_items WHERE id = ? AND user_id = ?', [$id, $userId]);
        if (!$row) {
            return false;
        }
        Db::run('DELETE FROM portfolio_items WHERE id = ? AND user_id = ?', [$id, $userId]);
        self::unlinkUpload('portfolio', $row['image']);
        return true;
    }

    public static function moveItem(int $userId, int $id, int $dir): void
    {
        $ids = array_map('intval', array_column(Db::all('SELECT id FROM portfolio_items WHERE user_id = ? ORDER BY sort, id', [$userId]), 'id'));
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($dir < 0 ? -1 : 1);
        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $pos => $itemId) {
            Db::run('UPDATE portfolio_items SET sort = ? WHERE id = ? AND user_id = ?', [$pos, $itemId, $userId]);
        }
    }

    /** Files to remove when the account is deleted; the rows go away with the FK cascade. */
    public static function purgeFiles(int $userId): void
    {
        foreach (Db::all('SELECT image FROM portfolio_items WHERE user_id = ? AND image IS NOT NULL', [$userId]) as $r) {
            self::unlinkUpload('portfolio', $r['image']);
        }
        self::unlinkUpload('avatars', self::avatar($userId));
    }

    // Messages and reports -------------------------------------------------

    public static function messages(int $userId): array
    {
        return Db::all('SELECT id, from_name, from_email, body, created_at FROM profile_messages WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100', [$userId]);
    }

    public static function addMessage(int $userId, string $name, string $email, string $body): int
    {
        return Db::insert('profile_messages', ['user_id' => $userId, 'from_name' => $name, 'from_email' => $email, 'body' => $body]);
    }

    public static function deleteMessage(int $userId, int $id): bool
    {
        return Db::run('DELETE FROM profile_messages WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    public static function addReport(int $userId, string $reason): int
    {
        return Db::insert('profile_reports', ['user_id' => $userId, 'reason' => $reason]);
    }

    /** Sitemap entries: enabled, indexable and not hidden. */
    public static function indexable(): array
    {
        return Db::all(
            'SELECT pp.nick, pp.updated_at FROM public_profiles pp JOIN users u ON u.id = pp.user_id
             WHERE pp.enabled = 1 AND pp.indexable = 1 AND pp.hidden_by_admin = 0 AND u.deleted_at IS NULL ORDER BY pp.updated_at DESC'
        );
    }
}
