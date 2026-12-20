<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

enum VerificationStatus: string
{
    case Verified = 'verified';
    case NotRequired = 'not required';
    case NoAttestation = 'no attestation';
    case Rejected = 'rejected';
    case Unverifiable = 'could not verify';

    public function satisfiesPolicy(): bool
    {
        return $this === self::Verified || $this === self::NotRequired;
    }
}
