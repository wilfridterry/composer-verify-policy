<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Attestation;

use WilfridTerry\VerifyPolicy\Artifact\ArtifactDigester;
use WilfridTerry\VerifyPolicy\Lock\Dist;

final class FakeDigester implements ArtifactDigester
{
    /** @var list<string> */
    public array $downloaded = [];

    /**
     * @param non-empty-string|\Throwable $result
     */
    public function __construct(private readonly string|\Throwable $result = PieFixture::SHA256) {}

    public function sha256(Dist $dist): string
    {
        $this->downloaded[] = $dist->url;

        if ($this->result instanceof \Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}
