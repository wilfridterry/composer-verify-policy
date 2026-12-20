<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Policy;

final class InvalidPolicy extends \RuntimeException
{
    public static function at(string $path, string $reason): self
    {
        return new self(\sprintf('Invalid verification policy at extra.%s: %s', $path, $reason));
    }
}
