<?php
declare(strict_types=1);

namespace App\Ai;

use App\Core\Config;
use App\Core\Db;
use App\Core\Settings;

/** Limits and cost log for every AI call. */
final class Budget
{
    public static function model(): string
    {
        return Settings::get('ai.model', 'gpt-6-luna');
    }

    public static function hasKey(): bool
    {
        return trim((string) Config::get('openai.api_key', '')) !== '' || OpenAi::fake();
    }

    public static function monthSpend(): float
    {
        return (float) Db::value("SELECT COALESCE(SUM(cost_usd), 0) FROM ai_usage WHERE created_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')");
    }

    public static function userCallsToday(int $userId, string $feature): int
    {
        return (int) Db::value(
            "SELECT COUNT(*) FROM ai_usage WHERE user_id = ? AND feature = ? AND status = 'ok' AND created_at >= UTC_DATE()",
            [$userId, $feature]
        );
    }

    /** Throws AiException when the call must not run. */
    public static function guard(int $userId, string $feature, int $dailyLimit): void
    {
        if (Settings::get('ai.enabled', '1') !== '1' || !self::hasKey()) {
            throw new AiException('off');
        }
        if (self::monthSpend() >= (float) Settings::get('ai.monthly_budget', '5')) {
            throw new AiException('budget');
        }
        if (self::userCallsToday($userId, $feature) >= $dailyLimit) {
            throw new AiException('limit');
        }
    }

    public static function cost(int $in, int $out): float
    {
        return $in / 1e6 * (float) Settings::get('ai.price_in', '0.10') + $out / 1e6 * (float) Settings::get('ai.price_out', '0.50');
    }

    public static function log(?int $userId, string $feature, string $model, int $in, int $out, ?string $error = null): void
    {
        try {
            Db::insert('ai_usage', [
                'user_id' => $userId,
                'feature' => $feature,
                'model' => substr($model, 0, 60),
                'input_tokens' => $in,
                'output_tokens' => $out,
                'cost_usd' => round(self::cost($in, $out), 6),
                'status' => $error === null ? 'ok' : 'error',
                'error' => $error === null ? null : mb_substr($error, 0, 255),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('AI usage log failed: ' . $e->getMessage());
        }
    }
}
