<?php
declare(strict_types=1);

namespace App\Ai;

use App\Core\Config;

/** Minimal client for the OpenAI Responses API with structured (JSON schema) output. */
final class OpenAi
{
    private const ENDPOINT = 'https://api.openai.com/v1/responses';

    /** Development only: answers from a canned file instead of calling the API. */
    public static function fake(): bool
    {
        return Config::get('env') === 'development' && (bool) Config::get('openai.fake', false);
    }

    /**
     * @param list<array> $content Responses API content parts (input_text, input_file)
     * @return array{data: array, input_tokens: int, output_tokens: int, model: string}
     */
    public static function structured(string $instructions, array $content, string $schemaName, array $schema, ?string $fakeFile = null): array
    {
        $model = Budget::model();
        if (self::fake()) {
            $data = json_decode((string) file_get_contents((string) $fakeFile), true);
            return ['data' => is_array($data) ? $data : [], 'input_tokens' => 1500, 'output_tokens' => 400, 'model' => $model . ' (fake)'];
        }
        $body = [
            'model' => $model,
            'instructions' => $instructions,
            'input' => [['role' => 'user', 'content' => $content]],
            'reasoning' => ['effort' => 'low'],
            'store' => false,
            'text' => ['format' => ['type' => 'json_schema', 'name' => $schemaName, 'schema' => $schema, 'strict' => true]],
        ];
        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . Config::get('openai.api_key'),
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        if ($raw === false) {
            throw new AiException('failed', 'Network: ' . $curlError);
        }
        $res = json_decode((string) $raw, true);
        if ($status !== 200 || !is_array($res)) {
            $msg = is_array($res) ? (string) ($res['error']['message'] ?? 'HTTP ' . $status) : 'HTTP ' . $status;
            throw new AiException($status === 429 ? 'busy' : 'failed', $msg);
        }
        $text = '';
        foreach ($res['output'] ?? [] as $item) {
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? '') === 'refusal') {
                    throw new AiException('refused', 'Model refused');
                }
                if (($part['type'] ?? '') === 'output_text') {
                    $text .= $part['text'];
                }
            }
        }
        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw new AiException('failed', 'Invalid JSON in response (' . ($res['status'] ?? '?') . ')');
        }
        return [
            'data' => $data,
            'input_tokens' => (int) ($res['usage']['input_tokens'] ?? 0),
            'output_tokens' => (int) ($res['usage']['output_tokens'] ?? 0),
            'model' => (string) ($res['model'] ?? $model),
        ];
    }
}
