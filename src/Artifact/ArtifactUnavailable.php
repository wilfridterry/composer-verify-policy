<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Artifact;

final class ArtifactUnavailable extends \RuntimeException
{
    public static function unsupportedDist(string $type, string $url): self
    {
        return new self(\sprintf('dist "%s" (%s) is not a downloadable HTTPS archive', $url, $type));
    }

    public static function downloadFailed(string $url, string $reason): self
    {
        return new self(\sprintf('could not download %s: %s', $url, $reason));
    }
}
