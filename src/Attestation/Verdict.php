<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

final readonly class Verdict
{
    private function __construct(
        public VerificationStatus $status,
        public string $reason,
    ) {}

    public static function verified(string $reason): self
    {
        return new self(VerificationStatus::Verified, $reason);
    }

    public static function notRequired(): self
    {
        return new self(VerificationStatus::NotRequired, '');
    }

    public static function noAttestation(string $reason): self
    {
        return new self(VerificationStatus::NoAttestation, $reason);
    }

    public static function rejected(string $reason): self
    {
        return new self(VerificationStatus::Rejected, $reason);
    }

    public static function unverifiable(string $reason): self
    {
        return new self(VerificationStatus::Unverifiable, $reason);
    }
}
