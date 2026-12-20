<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

interface ArtifactVerifier
{
    /**
     * Checks that an artifact with this SHA-256 digest carries a valid attestation from the expected signer.
     *
     * @param non-empty-string $sha256 lower-case hex digest
     */
    public function verify(string $sha256, ExpectedSigner $signer): Verdict;
}
