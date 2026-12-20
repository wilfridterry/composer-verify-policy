<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Attestation;

use Composer\Downloader\TransportException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ThePhpFoundation\Attestation\BundleSource\BundleSource;
use ThePhpFoundation\Attestation\BundleSource\Exception\MissingAttestation;
use ThePhpFoundation\Attestation\FilenameWithChecksum;
use WilfridTerry\VerifyPolicy\Attestation\ExpectedSigner;
use WilfridTerry\VerifyPolicy\Attestation\ThePhpFoundationVerifier;
use WilfridTerry\VerifyPolicy\Attestation\Verdict;
use WilfridTerry\VerifyPolicy\Attestation\VerificationStatus;

#[CoversClass(ThePhpFoundationVerifier::class)]
#[CoversClass(Verdict::class)]
final class ThePhpFoundationVerifierTest extends TestCase
{
    public function testVerifiesGenuineArtifactFromExpectedSigner(): void
    {
        $verdict = PieFixture::offlineVerifier()->verify(PieFixture::SHA256, self::pieSigner());

        self::assertSame(VerificationStatus::Verified, $verdict->status, $verdict->reason);
        self::assertSame('signed by https://github.com/php/pie/.github/workflows/build-phar.yml@refs/tags/1.2.0', $verdict->reason);
    }

    /**
     * @param non-empty-string $sha256
     */
    #[DataProvider('mismatches')]
    public function testRejectsAttestationThatDoesNotMatchExpectations(string $sha256, ExpectedSigner $signer, string $expectedReason): void
    {
        $verdict = PieFixture::offlineVerifier()->verify($sha256, $signer);

        self::assertSame(VerificationStatus::Rejected, $verdict->status);
        self::assertStringContainsString($expectedReason, $verdict->reason);
    }

    /**
     * @return iterable<string, array{non-empty-string, ExpectedSigner, string}>
     */
    public static function mismatches(): iterable
    {
        yield 'different artifact' => [str_repeat('0', 64), self::pieSigner(), 'checksum'];
        yield 'different tag' => [PieFixture::SHA256, self::pieSigner(tag: '1.3.0'), 'refs/tags/1.3.0'];
        yield 'different workflow' => [PieFixture::SHA256, self::pieSigner(workflow: '.github/workflows/release.yml'), 'identity mismatch'];
        yield 'different repository' => [PieFixture::SHA256, self::pieSigner(repository: 'php/pie-fork'), 'https://github.com/php/pie-fork'];
        yield 'different commit' => [PieFixture::SHA256, self::pieSigner(commit: str_repeat('a', 40)), str_repeat('a', 40)];
    }

    public function testReportsMissingAttestation(): void
    {
        $verifier = new ThePhpFoundationVerifier(static fn(string $owner): BundleSource => new class implements BundleSource {
            public function getBundles(FilenameWithChecksum $file): array
            {
                throw MissingAttestation::from($file);
            }
        });

        $verdict = $verifier->verify(PieFixture::SHA256, self::pieSigner());

        self::assertSame(VerificationStatus::NoAttestation, $verdict->status);
        self::assertStringContainsString('sha256:' . PieFixture::SHA256, $verdict->reason);
    }

    public function testExplainsRejectedGitHubToken(): void
    {
        $verifier = new ThePhpFoundationVerifier(static fn(string $owner): BundleSource => new class implements BundleSource {
            public function getBundles(FilenameWithChecksum $file): array
            {
                $e = new TransportException('Could not authenticate against github.com', 401);
                $e->setStatusCode(401);

                throw $e;
            }
        });

        $verdict = $verifier->verify(PieFixture::SHA256, self::pieSigner());

        self::assertSame(VerificationStatus::Unverifiable, $verdict->status);
        self::assertStringContainsString('GitHub rejected the token (HTTP 401)', $verdict->reason);
    }

    /**
     * @param non-empty-string $repository
     * @param non-empty-string $workflow
     * @param non-empty-string $tag
     * @param non-empty-string $commit
     */
    private static function pieSigner(
        string $repository = 'php/pie',
        string $workflow = PieFixture::WORKFLOW,
        string $tag = '1.2.0',
        string $commit = PieFixture::COMMIT,
    ): ExpectedSigner {
        return new ExpectedSigner($repository, $workflow, $tag, $commit);
    }
}
