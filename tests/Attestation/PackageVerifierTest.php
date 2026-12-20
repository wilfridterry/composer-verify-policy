<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Attestation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WilfridTerry\VerifyPolicy\Artifact\ArtifactDigester;
use WilfridTerry\VerifyPolicy\Artifact\ArtifactMismatch;
use WilfridTerry\VerifyPolicy\Artifact\ArtifactUnavailable;
use WilfridTerry\VerifyPolicy\Attestation\PackageVerifier;
use WilfridTerry\VerifyPolicy\Attestation\VerificationResult;
use WilfridTerry\VerifyPolicy\Attestation\VerificationStatus;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Policy\VerificationPolicy;

#[CoversClass(PackageVerifier::class)]
#[CoversClass(VerificationResult::class)]
#[CoversClass(VerificationStatus::class)]
final class PackageVerifierTest extends TestCase
{
    public function testVerifiesRequiredPackage(): void
    {
        $result = self::verifier()->verify(PieFixture::package());

        self::assertSame(VerificationStatus::Verified, $result->verdict->status, $result->verdict->reason);
        self::assertNotNull($result->expectedSigner);
        self::assertSame('1.2.0', $result->expectedSigner->tag);
    }

    public function testDoesNotDownloadPackagesOutsideThePolicy(): void
    {
        $digester = new FakeDigester();
        $result = self::verifier($digester)->verify(new LockedPackage('psr/log', '3.0.2', null, null, false));

        self::assertSame(VerificationStatus::NotRequired, $result->verdict->status);
        self::assertTrue($result->verdict->status->satisfiesPolicy());
        self::assertSame([], $digester->downloaded);
    }

    public function testDevelopmentVersionCannotBeVerified(): void
    {
        $result = self::verifier()->verify(PieFixture::package(version: 'dev-main'));

        self::assertSame(VerificationStatus::Unverifiable, $result->verdict->status);
        self::assertFalse($result->verdict->status->satisfiesPolicy());
    }

    public function testPackageWithoutDistCannotBeVerified(): void
    {
        $pie = PieFixture::package();
        $result = self::verifier()->verify(new LockedPackage($pie->name, $pie->version, $pie->source, null, false));

        self::assertSame(VerificationStatus::Unverifiable, $result->verdict->status);
        self::assertStringContainsString('no dist artifact', $result->verdict->reason);
    }

    public function testDownloadFailureCannotBeVerified(): void
    {
        $result = self::verifier(new FakeDigester(ArtifactUnavailable::downloadFailed('https://x.test/a.zip', 'timeout')))
            ->verify(PieFixture::package());

        self::assertSame(VerificationStatus::Unverifiable, $result->verdict->status);
        self::assertStringContainsString('timeout', $result->verdict->reason);
    }

    public function testShasumMismatchIsRejected(): void
    {
        $result = self::verifier(new FakeDigester(ArtifactMismatch::shasum('https://x.test/a.zip', 'aaa', 'bbb')))
            ->verify(PieFixture::package());

        self::assertSame(VerificationStatus::Rejected, $result->verdict->status);
    }

    public function testWrongArtifactIsRejected(): void
    {
        $result = self::verifier(new FakeDigester(str_repeat('f', 64)))->verify(PieFixture::package());

        self::assertSame(VerificationStatus::Rejected, $result->verdict->status);
    }

    private static function verifier(?ArtifactDigester $digester = null): PackageVerifier
    {
        return new PackageVerifier(
            VerificationPolicy::fromExtra(['verify-policy' => ['attestations' => ['php/pie' => ['workflow' => PieFixture::WORKFLOW]]]]),
            $digester ?? new FakeDigester(),
            PieFixture::offlineVerifier(),
        );
    }
}
