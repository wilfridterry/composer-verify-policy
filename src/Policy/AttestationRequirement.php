<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Policy;

final readonly class AttestationRequirement
{
    /**
     * @param non-empty-string      $workflow   path of the workflow file that must have signed the artifact
     * @param non-empty-string|null $repository "owner/repo" on GitHub; null to take it from composer.lock
     */
    public function __construct(
        public string $packageName,
        public string $workflow,
        public ?string $repository = null,
    ) {}
}
