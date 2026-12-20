<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Attestation;

use Composer\Downloader\TransportException;
use Composer\Util\HttpDownloader;
use ThePhpFoundation\Attestation\AttestationException;
use ThePhpFoundation\Attestation\BundleSource\BundleSource;
use ThePhpFoundation\Attestation\BundleSource\DownloadGitHubBundle;
use ThePhpFoundation\Attestation\BundleSource\Exception\MissingAttestation;
use ThePhpFoundation\Attestation\FilenameWithChecksum;
use ThePhpFoundation\Attestation\FulcioSigstoreOidExtensions;
use ThePhpFoundation\Attestation\Verification\Exception\FailedToVerifyArtifact;
use ThePhpFoundation\Attestation\Verification\VerifyBundleWithOpenSsl;
use WilfridTerry\VerifyPolicy\GitHub\GitHubAuthentication;

/**
 * Verifies GitHub artifact attestations (SLSA provenance signed with Sigstore) using thephpf/attestation.
 */
final readonly class ThePhpFoundationVerifier implements ArtifactVerifier
{
    public const SLSA_PROVENANCE_V1 = 'https://slsa.dev/provenance/v1';

    private const GITHUB_API_URL = 'https://api.github.com';

    /**
     * @param \Closure(non-empty-string): BundleSource $bundleSourceForOwner
     */
    public function __construct(private \Closure $bundleSourceForOwner) {}

    public static function forGitHub(HttpDownloader $httpDownloader): self
    {
        return new self(
            static fn(string $owner): BundleSource => new DownloadGitHubBundle($owner, self::GITHUB_API_URL, $httpDownloader),
        );
    }

    public function verify(string $sha256, ExpectedSigner $signer): Verdict
    {
        $artifact = FilenameWithChecksum::fromFilenameAndChecksum('sha256:' . $sha256, $sha256);

        try {
            $bundles = ($this->bundleSourceForOwner)($signer->owner())->getBundles($artifact);

            VerifyBundleWithOpenSsl::factory(
                self::expectedExtensions($signer),
                $signer->certificateIdentity(),
                ExpectedSigner::GITHUB_ACTIONS_ISSUER,
                self::SLSA_PROVENANCE_V1,
            )->verify($bundles, $artifact);
        } catch (MissingAttestation) {
            return Verdict::noAttestation(\sprintf('GitHub has no attestation for sha256:%s under %s', $sha256, $signer->owner()));
        } catch (FailedToVerifyArtifact $e) {
            return Verdict::rejected($e->getMessage());
        } catch (\InvalidArgumentException $e) {
            return Verdict::rejected('malformed attestation: ' . $e->getMessage());
        } catch (AttestationException $e) {
            return Verdict::unverifiable($e->getMessage());
        } catch (TransportException $e) {
            return Verdict::unverifiable(GitHubAuthentication::describeTransportFailure($e));
        }

        return Verdict::verified('signed by ' . $signer->certificateIdentity());
    }

    /**
     * @return array<non-empty-string, string>
     */
    private static function expectedExtensions(ExpectedSigner $signer): array
    {
        $extensions = [
            FulcioSigstoreOidExtensions::SOURCE_REPOSITORY_URI => $signer->repositoryUrl(),
            FulcioSigstoreOidExtensions::SOURCE_REPOSITORY_OWNER_URI => $signer->ownerUrl(),
            FulcioSigstoreOidExtensions::SOURCE_REPOSITORY_REF => $signer->gitRef(),
        ];

        if ($signer->commit !== null) {
            $extensions[FulcioSigstoreOidExtensions::SOURCE_REPOSITORY_DIGEST] = $signer->commit;
        }

        return $extensions;
    }
}
