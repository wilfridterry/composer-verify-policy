<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

final class CannotDetermineSigner extends \RuntimeException
{
    public static function notATaggedRelease(string $version): self
    {
        return new self(\sprintf('version "%s" is not a tagged release, so there is no tag to expect in the attestation', $version));
    }

    public static function unknownRepository(): self
    {
        return new self('cannot tell the GitHub repository from composer.lock; set "repository" in the policy');
    }
}
