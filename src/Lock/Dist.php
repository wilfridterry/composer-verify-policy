<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Lock;

final class Dist
{
    public function __construct(
        public readonly string $type,
        public readonly string $url,
        public readonly ?string $shasum,
    ) {}
}
