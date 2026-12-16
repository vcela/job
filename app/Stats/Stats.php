<?php
declare(strict_types=1);

namespace App\Stats;

use App\Core\Config;
use Throwable;

/**
 * Visit statistics. Only real people count: assets/navstevy.js reports a page view once the
 * page was really on screen for 2 s or the visitor touched, clicked, scrolled or pressed a key,
 * and the report must come from this site, from an ordinary browser and for a known page.
 * What is thrown away is counted by reason and shown on the Statistiky page.
 *
 * Privacy: no cookies and no IP addresses are stored. A visitor is a hash of a daily random
 * salt, the IP and the user agent; the salt changes every day, so days cannot be linked.
 */
final class Stats
{
    private const SESSION_TIMEOUT = 1800;
    private const RETENTION_DAYS = 400;
    private const DAILY_CAP = 150;
    private const EVENT_CAP = 200;
    private const EVENT_TYPES = ['tel', 'mail', 'map', 'link', 'file', 'form', 'section'];

    /** Known crawlers: user agent fragment => [name, kind]. More specific names first. */
    private const CRAWLERS = [
        'GPTBot' => ['GPTBot (OpenAI)', 'ai'],
        'OAI-SearchBot' => ['OAI-SearchBot (ChatGPT)', 'ai'],
        'ChatGPT-User' => ['ChatGPT-User', 'ai'],
        'ClaudeBot' => ['ClaudeBot (Anthropic)', 'ai'],
        'Claude-User' => ['Claude-User (Anthropic)', 'ai'],
        'Claude-SearchBot' => ['Claude-SearchBot (Anthropic)', 'ai'],
        'PerplexityBot' => ['PerplexityBot', 'ai'],
        'Perplexity-User' => ['Perplexity-User', 'ai'],
        'Google-Extended' => ['Google-Extended (Gemini)', 'ai'],
        'GoogleOther' => ['GoogleOther', 'ai'],
        'Applebot-Extended' => ['Applebot-Extended', 'ai'],
        'meta-externalagent' => ['Meta-ExternalAgent', 'ai'],
        'Bytespider' => ['Bytespider (ByteDance)', 'ai'],
        'CCBot' => ['CCBot (Common Crawl)', 'ai'],
        'MistralAI-User' => ['MistralAI-User', 'ai'],
        'DuckAssistBot' => ['DuckAssistBot', 'ai'],
        'Amazonbot' => ['Amazonbot', 'ai'],
        'Googlebot' => ['Googlebot', 'search'],
        'Google-InspectionTool' => ['Google (kontrola URL)', 'search'],
        'bingbot' => ['Bingbot', 'search'],
        'SeznamBot' => ['SeznamBot', 'search'],
        'DuckDuckBot' => ['DuckDuckBot', 'search'],
        'YandexBot' => ['YandexBot', 'search'],
        'Applebot' => ['Applebot', 'search'],
        'Baiduspider' => ['Baiduspider', 'search'],
        'facebookexternalhit' => ['Facebook (náhled odkazu)', 'other'],
        'WhatsApp' => ['WhatsApp (náhled odkazu)', 'other'],
        'AhrefsBot' => ['AhrefsBot (SEO)', 'other'],
        'SemrushBot' => ['SemrushBot (SEO)', 'other'],
        'MJ12bot' => ['MJ12bot (SEO)', 'other'],
        'DotBot' => ['DotBot (SEO)', 'other'],
        'PetalBot' => ['PetalBot', 'other'],
        'DataForSeoBot' => ['DataForSeoBot (SEO)', 'other'],
    ];

    /** Anything that is not a person in an ordinary browser. */
    private const BOT_PATTERN = '~(?<!cu)bot\b|(?<!cu)bot[/;_\-]|crawl|spider|slurp|fetch|scan|monitor|preview|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|statuscake|siteimprove|screaming|archiver|curl|wget|python|java/|go-http|libwww|scrapy|okhttp|axios|node-fetch|undici|httpclient|phantom|puppeteer|playwright|selenium|electron/|cypress|facebookexternalhit|embedly|whatsapp|telegram|discord|slack|skype|vkshare|^mozilla/5\.0$~i';

    /** Host => [source name, type]. A trailing dot stands for any domain ending. More specific hosts first. */
    private const SOURCES = [
        'mail.google.com' => ['Gmail', 'email'],
        'email.seznam.cz' => ['Seznam Email', 'email'],
        'outlook.' => ['Outlook', 'email'],
        'chatgpt.com' => ['ChatGPT', 'ai'],
        'chat.openai.com' => ['ChatGPT', 'ai'],
        'perplexity.ai' => ['Perplexity', 'ai'],
        'claude.ai' => ['Claude', 'ai'],
        'gemini.google.com' => ['Gemini', 'ai'],
        'copilot.microsoft.com' => ['Microsoft Copilot', 'ai'],
        'chat.mistral.ai' => ['Mistral Le Chat', 'ai'],
        'deepseek.com' => ['DeepSeek', 'ai'],
        'grok.com' => ['Grok', 'ai'],
        'mapy.' => ['Mapy.com', 'referral'],
        'firmy.cz' => ['Firmy.cz', 'referral'],
        'maps.google.' => ['Google Mapy', 'referral'],
        'google.' => ['Google', 'search'],
        'seznam.cz' => ['Seznam', 'search'],
        'bing.com' => ['Bing', 'search'],
        'duckduckgo.com' => ['DuckDuckGo', 'search'],
        'yahoo.' => ['Yahoo', 'search'],
        'ecosia.org' => ['Ecosia', 'search'],
        'search.brave.com' => ['Brave Search', 'search'],
        'yandex.' => ['Yandex', 'search'],
        'facebook.com' => ['Facebook', 'social'],
        'fb.com' => ['Facebook', 'social'],
        'instagram.com' => ['Instagram', 'social'],
        'youtube.com' => ['YouTube', 'social'],
        'whatsapp.com' => ['WhatsApp', 'social'],
        't.co' => ['X (Twitter)', 'social'],
        'x.com' => ['X (Twitter)', 'social'],
        'linkedin.com' => ['LinkedIn', 'social'],
        'tiktok.com' => ['TikTok', 'social'],
        'pinterest.' => ['Pinterest', 'social'],
    ];

    public const SOURCE_TYPES = [
        'search' => 'Vyhledávače',
        'direct' => 'Přímo (adresa, záložka, aplikace)',
        'referral' => 'Odkazy z jiných webů',
        'social' => 'Sociální sítě',
        'ai' => 'AI asistenti (ChatGPT a spol.)',
        'email' => 'E-maily',
        'campaign' => 'Kampaně',
    ];

    public const REFUSE_REASONS = [
        'bot' => 'Robot nebo skript (podle prohlížeče)',
        'foreign' => 'Hlášení odjinud než z tohoto webu',
        'page' => 'Neznámá adresa stránky',
        'limit' => 'Přes 150 stránek za den od jednoho návštěvníka',
        'data' => 'Poškozená data',
    ];

    // --------------------------------------------------------------- collect

    /** One report from assets/navstevy.js. Never throws: statistics must not break the website. */
    public static function collect(array $server, string $body): void
    {
        try {
            $data = json_decode($body, true);
            $data = is_array($data) ? $data : [];
            $type = $data['t'] ?? '';
            $reason = self::refuse($server, $data);
            if ($reason !== null) {
                if ($type === 'pv') {
                    self::refused($reason);
                }
                return;
            }
            match ($type) {
                'pv' => self::pageview($server, $data),
                'time' => self::engaged($data['id'], (int) ($data['ms'] ?? 0)),
                'ev' => self::event($data['id'], self::clean($data['k'] ?? '', 20), self::clean($data['n'] ?? '', 200)),
                default => null,
            };
        } catch (Throwable $e) {
            error_log('Stats: ' . $e->getMessage());
        }
    }

    /** Why a report is refused, or null when it may be stored. */
    public static function refuse(array $server, array $data): ?string
    {
        $host = parse_url('//' . ($server['HTTP_HOST'] ?? ''), PHP_URL_HOST);
        $origin = parse_url((string) ($server['HTTP_ORIGIN'] ?? ''), PHP_URL_HOST);
        if (!is_string($origin) || strcasecmp($origin, (string) $host) !== 0 || ($server['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
            return 'foreign';
        }
        if (self::isBot((string) ($server['HTTP_USER_AGENT'] ?? '')) || trim((string) ($server['HTTP_ACCEPT_LANGUAGE'] ?? '')) === '') {
            return 'bot';
        }
        if (!is_string($data['id'] ?? null) || !preg_match('/^[a-f0-9]{32}$/', $data['id'])) {
            return 'data';
        }
        return null;
    }

    private static function pageview(array $server, array $data): void
    {
        $status = ($data['s'] ?? 200) === 404 ? 404 : 200;
        $path = self::path(self::clean($data['p'] ?? '/', 500));
        if ($status === 200 && !Pages::isKnown($path)) {
            self::refused('page');
            return;
        }

        $now = time();
        $ip = (string) ($server['REMOTE_ADDR'] ?? '');
        $ua = (string) ($server['HTTP_USER_AGENT'] ?? '');
        $visitor = substr(hash('sha256', self::dailySalt() . '|' . $ip . '|' . $ua), 0, 24);
        if ((int) Db::value('SELECT COUNT(*) FROM stats_pageviews WHERE visitor = ?', [$visitor]) >= self::DAILY_CAP) {
            self::refused('limit');
            return;
        }

        // The visit goes on while the visitor was active within the last half hour.
        $last = Db::one('SELECT session, ts, source, source_type FROM stats_pageviews WHERE visitor = ? ORDER BY ts DESC, id DESC LIMIT 1', [$visitor]);
        $isEntry = $last === null || $now - (int) $last['ts'] > self::SESSION_TIMEOUT;

        $utm = array_map(static fn (string $k): string => self::clean($data[$k] ?? '', 80), ['us', 'um', 'uc']);
        $ref = self::classify(self::clean($data['r'] ?? '', 500), self::host($server), $utm[0], $utm[1]);
        // Further pages of the same visit keep the source the visitor came from.
        if (!$isEntry) {
            $ref['source'] = $last['source'];
            $ref['type'] = $last['source_type'];
        }
        $agent = self::agent($ua);
        $lang = strtolower(substr(self::clean($data['l'] ?? '', 10), 0, 2));

        Db::run(
            'INSERT IGNORE INTO stats_pageviews (pv_key, ts, day, visitor, session, is_entry, path, status, source, source_type, ref, campaign, device, browser, os, lang, country)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['id'], $now, date('Y-m-d', $now), $visitor, $isEntry ? bin2hex(random_bytes(12)) : $last['session'], $isEntry ? 1 : 0,
                $path, $status, $ref['source'], $ref['type'], $isEntry ? $ref['ref'] : null,
                $isEntry && $utm[0] !== '' ? implode(' / ', array_filter($utm, 'strlen')) : null,
                $agent['device'], $agent['browser'], $agent['os'],
                preg_match('/^[a-z]{2}$/', $lang) ? $lang : null,
                GeoIp::country($ip, __DIR__ . '/geoip-country.mmdb'),
            ]
        );
        self::maintenance();
    }

    private static function engaged(string $id, int $ms): void
    {
        // At most 30 minutes per page, longer is a forgotten tab.
        Db::run('UPDATE stats_pageviews SET engaged_ms = GREATEST(engaged_ms, ?) WHERE pv_key = ? AND ts > ?', [max(0, min($ms, 1_800_000)), $id, time() - 7200]);
    }

    private static function event(string $id, string $type, string $label): void
    {
        if (!in_array($type, self::EVENT_TYPES, true) || $type === 'section') {
            return;
        }
        // The page view is sent a moment earlier by another request, which may still be running.
        for ($try = 0; ; $try++) {
            $pv = Db::one('SELECT session, path FROM stats_pageviews WHERE pv_key = ? AND ts > ?', [$id, time() - 7200]);
            if ($pv !== null) {
                break;
            }
            if ($try === 2) {
                return;
            }
            usleep(250_000);
        }
        // A section counts once per visit, repeated clicks on the same thing once a minute.
        $since = $type === 'section' ? 0 : time() - 60;
        $seen = Db::one('SELECT COUNT(*) total, COALESCE(SUM(type = ? AND label = ? AND ts > ?), 0) same FROM stats_events WHERE session = ?', [$type, $label, $since, $pv['session']]);
        if ((int) $seen['same'] > 0 || (int) $seen['total'] >= self::EVENT_CAP) {
            return;
        }
        Db::run('INSERT INTO stats_events (ts, day, session, path, type, label) VALUES (?, ?, ?, ?, ?, ?)', [time(), date('Y-m-d'), $pv['session'], $pv['path'], $type, $label]);
    }

    /** Logs a page served to a known crawler. Crawlers run no JavaScript, so only the server sees them. */
    public static function logCrawler(string $ua, string $path): void
    {
        $bot = self::crawler($ua);
        if ($bot === null) {
            return;
        }
        try {
            $path = self::path($path);
            if (!Pages::isKnown($path)) {
                return;
            }
            Db::run('INSERT INTO stats_bots (day, bot, kind, path, hits) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE hits = hits + 1', [date('Y-m-d'), $bot[0], $bot[1], $path]);
        } catch (Throwable $e) {
            error_log('Stats: ' . $e->getMessage());
        }
    }

    private static function refused(string $reason): void
    {
        Db::run('INSERT INTO stats_refused (day, reason, hits) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE hits = hits + 1', [date('Y-m-d'), $reason]);
    }

    /** Daily totals for the long-term history and removal of old detail, once a day. */
    private static function maintenance(): void
    {
        $today = date('Y-m-d');
        if (Db::meta('maintenance_day') === $today) {
            return;
        }
        Db::setMeta('maintenance_day', $today);
        Db::run(
            'INSERT IGNORE INTO stats_daily (day, visitors, visits, pageviews)
             SELECT day, COUNT(DISTINCT visitor), COUNT(DISTINCT session), COUNT(*)
             FROM stats_pageviews WHERE day < ? AND status = 200 GROUP BY day',
            [$today]
        );
        $limit = date('Y-m-d', strtotime('-' . self::RETENTION_DAYS . ' days'));
        foreach (['stats_pageviews', 'stats_events', 'stats_bots', 'stats_refused'] as $table) {
            Db::run("DELETE FROM $table WHERE day < ?", [$limit]);
        }
    }

    public static function dailySalt(): string
    {
        $name = 'salt_' . date('Y-m-d');
        $salt = Db::meta($name);
        if ($salt === null) {
            Db::run('INSERT IGNORE INTO stats_meta (name, value) VALUES (?, ?)', [$name, bin2hex(random_bytes(16))]);
            Db::run("DELETE FROM stats_meta WHERE name LIKE 'salt_%' AND name <> ?", [$name]);
            $salt = (string) Db::meta($name);
        }
        return $salt;
    }

    // ------------------------------------------------------------ classifying

    /** Path inside the app: no query, no base path, no index file. */
    public static function path(string $url): string
    {
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        $base = rtrim((string) Config::get('base_path', ''), '/');
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }
        return mb_substr((string) preg_replace('~/index\.(html?|php)$~', '/', '/' . ltrim($path, '/')), 0, 250);
    }

    /** @return array{0:string,1:string}|null */
    public static function crawler(string $ua): ?array
    {
        foreach (self::CRAWLERS as $needle => $bot) {
            if (stripos($ua, $needle) !== false) {
                return $bot;
            }
        }
        return null;
    }

    public static function isBot(string $ua): bool
    {
        return trim($ua) === '' || self::crawler($ua) !== null || preg_match(self::BOT_PATTERN, trim($ua)) === 1;
    }

    /** @return array{source:string,type:string,ref:?string} */
    public static function classify(string $referrer, string $ownHost, string $utmSource = '', string $utmMedium = ''): array
    {
        $parts = $referrer !== '' ? (parse_url($referrer) ?: []) : [];
        $host = preg_replace('/^www\./', '', strtolower((string) ($parts['host'] ?? '')));
        $own = preg_replace('/^www\./', '', strtolower($ownHost));
        $external = $host !== '' && $host !== $own && !str_ends_with($host, '.' . $own);
        $ref = $external ? mb_substr($host . rtrim((string) ($parts['path'] ?? ''), '/'), 0, 250) : null;

        if ($utmSource !== '') {
            $known = self::sourceMatch(strtolower($utmSource));
            $type = in_array(strtolower($utmMedium), ['email', 'e-mail', 'newsletter'], true) ? 'email' : ($known[1] ?? 'campaign');
            return ['source' => $known[0] ?? $utmSource, 'type' => $type, 'ref' => $ref];
        }
        if (!$external) {
            return ['source' => 'Přímo', 'type' => 'direct', 'ref' => null];
        }
        $known = self::sourceMatch($host);
        return ['source' => $known[0] ?? $host, 'type' => $known[1] ?? 'referral', 'ref' => $ref];
    }

    /** @return array{0:string,1:string}|null */
    private static function sourceMatch(string $host): ?array
    {
        foreach (self::SOURCES as $needle => $info) {
            // Whole labels only, so t.co does not match reddit.com.
            $hit = str_ends_with($needle, '.')
                ? str_starts_with($host, $needle) || str_contains($host, '.' . $needle)
                : $host === $needle || str_ends_with($host, '.' . $needle);
            if ($hit) {
                return $info;
            }
        }
        return null;
    }

    /** @return array{device:string,browser:string,os:string} */
    public static function agent(string $ua): array
    {
        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Jiný',
        };
        $browser = match (true) {
            str_contains($ua, 'FBAN') || str_contains($ua, 'FBAV') => 'Aplikace Facebook',
            str_contains($ua, 'Instagram') => 'Aplikace Instagram',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'SznProhlizec') => 'Seznam prohlížeč',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Jiný',
        };
        $tablet = str_contains($ua, 'iPad') || str_contains($ua, 'Tablet') || (str_contains($ua, 'Android') && !str_contains($ua, 'Mobile'));
        $device = $tablet ? 'Tablet' : (preg_match('/Mobi|iPhone/', $ua) ? 'Mobil' : 'Počítač');
        return ['device' => $device, 'browser' => $browser, 'os' => $os];
    }

    private static function host(array $server): string
    {
        return strtolower((string) parse_url('//' . ($server['HTTP_HOST'] ?? ''), PHP_URL_HOST));
    }

    private static function clean(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags(mb_convert_encoding($value, 'UTF-8', 'UTF-8'))), 0, $max) : '';
    }

}
