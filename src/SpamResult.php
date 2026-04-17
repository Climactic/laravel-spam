<?php

namespace Climactic\Spam;

use Climactic\Spam\Enums\SpamReason;

final class SpamResult
{
    public function __construct(
        public readonly bool $isSpam,
        public readonly SpamReason $reason,
    ) {}

    public static function clean(): self
    {
        return new self(false, SpamReason::Clean);
    }

    public static function spam(SpamReason $reason): self
    {
        return new self(true, $reason);
    }

    public function isClean(): bool
    {
        return ! $this->isSpam;
    }
}
