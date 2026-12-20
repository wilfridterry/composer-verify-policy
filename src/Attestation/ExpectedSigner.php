<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Policy\AttestationRequirement;

final readonly class ExpectedSigner
{
    public const GITHUB_ACTIONS_ISSUER = 'https://token.actions.githubusercontent.com';

    private const GITHUB_REPOSITORY_URL_PATTERNS = [
        '~^https://github\.com/([A-Za-z0-9-]+/[A-Za-z0-9._-]+?)(?:\.git)?/?$~',
        '~^git@github\.com:([A-Za-z0-9-]+/[A-Za-z0-9._-]+?)(?:\.git)?$~',
        '~^https://api\.github\.com/repos/([A-Za-z0-9-]+/[A-Za-z0-9._-]+)/(?:zipball|tarball)/~',
    ];

    /**
     * @param non-empty-string      $repository "owner/repo"
     * @param non-empty-string      $workflow
     * @param non-empty-string      $tag
     * @param non-empty-string|null $commit     full commit SHA the artifact must be built from
     */
    public function __construct(
        public string $repository,
        public string $workflow,
        public string $tag,
        public ?string $commit,
    ) {}

    /**
     * @throws CannotDetermineSigner
     */
    public static function forPackage(LockedPackage $package, AttestationRequirement $requirement): self
    {
        if (!$package->isTaggedRelease() || $package->version === '') {
            throw CannotDetermineSigner::notATaggedRelease($package->version);
        }

        $repository = $requirement->repository ?? self::repositoryFromLock($package);
        if ($repository === null) {
            throw CannotDetermineSigner::unknownRepository();
        }

        $reference = $package->source->reference ?? null;
        $commit = $reference !== null && preg_match('~^[0-9a-f]{40}$~', $reference) === 1 ? $reference : null;

        return new self($repository, $requirement->workflow, $package->version, $commit);
    }

    /**
     * @return non-empty-string
     */
    public function owner(): string
    {
        $owner = strstr($this->repository, '/', true);

        return $owner === false || $owner === '' ? $this->repository : $owner;
    }

    /**
     * @return non-empty-string
     */
    public function repositoryUrl(): string
    {
        return 'https://github.com/' . $this->repository;
    }

    /**
     * @return non-empty-string
     */
    public function ownerUrl(): string
    {
        return 'https://github.com/' . $this->owner();
    }

    /**
     * @return non-empty-string
     */
    public function gitRef(): string
    {
        return 'refs/tags/' . $this->tag;
    }

    /**
     * The certificate identity (SAN) GitHub Actions puts in the signing certificate.
     *
     * @return non-empty-string
     */
    public function certificateIdentity(): string
    {
        return \sprintf('%s/%s@%s', $this->repositoryUrl(), $this->workflow, $this->gitRef());
    }

    /**
     * @return non-empty-string|null
     */
    private static function repositoryFromLock(LockedPackage $package): ?string
    {
        foreach ([$package->source->url ?? null, $package->dist->url ?? null] as $url) {
            if ($url === null) {
                continue;
            }
            foreach (self::GITHUB_REPOSITORY_URL_PATTERNS as $pattern) {
                if (preg_match($pattern, $url, $matches) === 1) {
                    return $matches[1];
                }
            }
        }

        return null;
    }
}
