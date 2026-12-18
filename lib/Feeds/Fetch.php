<?php
declare(strict_types=1);

namespace App\Feeds;

use App\Core\Config;

/** Runs requests for several sources in parallel. In development, fixtures can stand in for the network. */
final class Fetch
{
    /**
     * @param array<string, array{url: string}> $requests
     * @return array<string, array{status: int, body: string, error: string, ms: int}>
     */
    public static function run(array $requests, int $timeout = 12): array
    {
        if (self::fake()) {
            $out = [];
            foreach ($requests as $key => $r) {
                $file = dirname(__DIR__, 2) . '/tools/fake/feeds/' . preg_replace('/[^a-z0-9_-]/', '', explode(':', (string) $key)[0]) . '.json';
                $out[$key] = is_file($file)
                    ? ['status' => 200, 'body' => (string) file_get_contents($file), 'error' => '', 'ms' => 1]
                    : ['status' => 0, 'body' => '', 'error' => 'No fixture', 'ms' => 0];
            }
            return $out;
        }
        return Http::multi($requests, $timeout);
    }

    public static function fake(): bool
    {
        return Config::get('env') === 'development' && (bool) Config::get('feeds.fake', false);
    }
}
