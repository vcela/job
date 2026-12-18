<?php
declare(strict_types=1);

namespace App\Ai;

/** Error safe to show to the user; $reason is a translation key suffix. */
final class AiException extends \RuntimeException
{
    public function __construct(public readonly string $reason, string $detail = '')
    {
        parent::__construct($detail !== '' ? $detail : $reason);
    }
}
