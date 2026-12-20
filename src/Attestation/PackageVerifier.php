<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

use WilfridTerry\VerifyPolicy\Artifact\ArtifactDigester;
use WilfridTerry\VerifyPolicy\Artifact\ArtifactMismatch;
use WilfridTerry\VerifyPolicy\Artifact\ArtifactUnavailable;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Policy\VerificationPolicy;

/**
 * Applies the verification policy to locked packages: download the artifact, then check its attestation.
 */
final readonly class PackageVerifier
{
    public function __construct(
        private VerificationPolicy $policy,
        private ArtifactDigester $digester,
        private ArtifactVerifier $verifier,
    ) {}

    public function verify(LockedPackage $package): VerificationResult
    {
        $requirement = $this->policy->requirementFor($package->name);
        if ($requirement === null) {
            return new VerificationResult($package, Verdict::notRequired());
        }

        try {
            $signer = ExpectedSigner::forPackage($package, $requirement);
        } catch (CannotDetermineSigner $e) {
            return new VerificationResult($package, Verdict::unverifiable($e->getMessage()));
        }

        if ($package->dist === null) {
            return new VerificationResult($package, Verdict::unverifiable('composer.lock has no dist artifact for this package'), $signer);
        }

        try {
            $sha256 = $this->digester->sha256($package->dist);
        } catch (ArtifactUnavailable $e) {
            return new VerificationResult($package, Verdict::unverifiable($e->getMessage()), $signer);
        } catch (ArtifactMismatch $e) {
            return new VerificationResult($package, Verdict::rejected($e->getMessage()), $signer);
        }

        return new VerificationResult($package, $this->verifier->verify($sha256, $signer), $signer);
    }
}
