<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Artifact;

final class ArtifactMismatch extends \RuntimeException
{
    public static function shasum(string $url, string $expected, string $actual): self
    {
        return new self(\sprintf('%s does not match the shasum in composer.lock (expected %s, got %s)', $url, $expected, $actual));
    }
}
