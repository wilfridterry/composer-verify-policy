<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

use WilfridTerry\VerifyPolicy\Lock\LockedPackage;

final readonly class VerificationResult
{
    public function __construct(
        public LockedPackage $package,
        public Verdict $verdict,
        public ?ExpectedSigner $expectedSigner = null,
    ) {}
}
