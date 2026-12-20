<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Lock;

final class InvalidLockFile extends \RuntimeException
{
    public static function notFound(string $path): self
    {
        return new self(\sprintf('Lock file not found: %s', $path));
    }

    public static function unreadable(string $path, ?\Throwable $previous = null): self
    {
        return new self(\sprintf('Lock file is not valid JSON: %s', $path), 0, $previous);
    }

    public static function malformed(string $reason): self
    {
        return new self(\sprintf('Malformed lock data: %s', $reason));
    }
}
