<?php
declare(strict_types=1);

namespace App\Feeds;

/** Parallel HTTP requests with short timeouts; a slow source never blocks the others. */
final class Http
{
    public const UA = 'JOB-czech-this/1.0 (+https://czech-this.com/job)';

    /**
     * @param array<string, array{url: string, method?: string, headers?: list<string>, body?: string}> $requests
     * @return array<string, array{status: int, body: string, error: string, ms: int}>
     */
    public static function multi(array $requests, int $timeout = 12): array
    {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($requests as $key => $r) {
            $ch = curl_init($r['url']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => self::UA,
                CURLOPT_HTTPHEADER => array_merge(['Accept: application/json, application/xml;q=0.9'], $r['headers'] ?? []),
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            ]);
            if (($r['method'] ?? 'GET') === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $r['body'] ?? '');
            }
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }
        $start = microtime(true);
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 0.5);
            }
        } while ($running && $status === CURLM_OK);
        $out = [];
        foreach ($handles as $key => $ch) {
            $out[$key] = [
                'status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
                'body' => (string) curl_multi_getcontent($ch),
                'error' => curl_error($ch),
                'ms' => (int) round((float) curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000),
            ];
            curl_multi_remove_handle($mh, $ch);
        }
        curl_multi_close($mh);
        unset($start);
        return $out;
    }
}
