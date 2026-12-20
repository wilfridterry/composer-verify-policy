<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Lock;

final readonly class LockedPackage
{
    public function __construct(
        public string $name,
        public string $version,
        public ?Source $source,
        public ?Dist $dist,
        public bool $dev,
    ) {}

    public function isTaggedRelease(): bool
    {
        return !str_starts_with($this->version, 'dev-') && !str_ends_with($this->version, '-dev');
    }
}
