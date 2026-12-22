<?php
declare(strict_types=1);

namespace App\Ai;

/** Cover letter for one job offer, built only from the profile. */
final class CoverLetter
{
    public const FEATURE = 'cover_letter';
    public const DAILY_LIMIT = 10;
    public const TONES = ['friendly', 'formal', 'bold'];
    public const LENGTHS = ['short', 'standard'];
    public const LANGS = ['cs', 'en', 'de'];

    private const LANG_NAMES = ['cs' => 'Czech', 'en' => 'English', 'de' => 'German'];
    private const TONE_HINTS = [
        'friendly' => 'warm and human, still professional',
        'formal' => 'formal and matter-of-fact',
        'bold' => 'confident and direct, with a memorable first sentence, never boastful',
    ];

    public static function make(int $userId, array $profile, array $offer, string $lang, string $tone, string $length): array
    {
        $rules = Grounding::RULES;
        $name = self::LANG_NAMES[$lang] ?? 'English';
        $hint = self::TONE_HINTS[$tone] ?? self::TONE_HINTS['friendly'];
        $size = $length === 'short' ? '3 short paragraphs, about 150 words in total' : '3 to 4 paragraphs, about 250 to 300 words in total';
        $instructions = <<<TXT
You write a cover letter from a person to the employer in OFFER. {$rules}
Write in {$name}, the usual letter conventions of that language. Tone: {$hint}. Length: {$size}.
Say why this role, what the person has really done that helps (from PROFILE), and close with a concrete next step.
- subject: one line naming the position.
- greeting: without a personal name unless OFFER states the contact person.
- paragraphs: plain text, no lists, no placeholders such as [name].
- closing: the sign-off phrase only, without any name.
TXT;
        $facts = Grounding::facts($profile);
        $str = ['type' => 'string'];
        $schema = Grounding::object(['subject' => $str, 'greeting' => $str, 'paragraphs' => ['type' => 'array', 'items' => $str], 'closing' => $str]);
        $d = Grounding::ask($userId, self::FEATURE, $instructions, ['PROFILE' => $facts, 'OFFER' => $offer], $schema);

        $source = json_encode([$facts, $offer], JSON_UNESCAPED_UNICODE);
        $paragraphs = [];
        foreach (array_slice((array) ($d['paragraphs'] ?? []), 0, 4) as $p) {
            $p = Grounding::numbers(Grounding::clip($p, 1200), $source);
            if ($p !== '') {
                $paragraphs[] = $p;
            }
        }
        if (!$paragraphs) {
            throw new AiException('failed');
        }
        return [
            'lang' => $lang,
            'subject' => Grounding::clip($d['subject'] ?? '', 160),
            'greeting' => Grounding::clip($d['greeting'] ?? '', 120),
            'paragraphs' => $paragraphs,
            'closing' => Grounding::clip($d['closing'] ?? '', 80),
        ];
    }
}
