<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Lock;

final readonly class Source
{
    public function __construct(
        public string $type,
        public string $url,
        public ?string $reference,
    ) {}
}
