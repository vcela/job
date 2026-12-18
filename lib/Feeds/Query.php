<?php
declare(strict_types=1);

namespace App\Feeds;

final class Query
{
    public function __construct(
        public readonly string $q,
        public readonly ?string $country = null,
        public readonly string $location = '',
        public readonly bool $remote = false,
    ) {
    }

    public function hash(): string
    {
        return sha1(mb_strtolower(trim($this->q)) . '|' . $this->country . '|' . mb_strtolower(trim($this->location)) . '|' . (int) $this->remote);
    }

    /** True when the text contains every word of the query (accent- and case-insensitive). */
    public function matches(string $text): bool
    {
        $hay = Text::fold($text);
        foreach (preg_split('/\s+/u', Text::fold($this->q)) ?: [] as $word) {
            if ($word !== '' && !str_contains($hay, $word)) {
                return false;
            }
        }
        return true;
    }
}
