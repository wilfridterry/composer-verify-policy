<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Lock;

final class LockedPackage
{
    public function __construct(
        public readonly string $name,
        public readonly string $version,
        public readonly ?Dist $dist,
        public readonly bool $dev,
    ) {}
}
