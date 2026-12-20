<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Artifact;

use WilfridTerry\VerifyPolicy\Lock\Dist;

interface ArtifactDigester
{
    /**
     * @return non-empty-string lower-case hex SHA-256 of the dist artifact
     *
     * @throws ArtifactUnavailable
     * @throws ArtifactMismatch
     */
    public function sha256(Dist $dist): string;
}
