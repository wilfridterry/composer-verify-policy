<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Attestation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WilfridTerry\VerifyPolicy\Attestation\CannotDetermineSigner;
use WilfridTerry\VerifyPolicy\Attestation\ExpectedSigner;
use WilfridTerry\VerifyPolicy\Lock\Dist;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Lock\Source;
use WilfridTerry\VerifyPolicy\Policy\AttestationRequirement;

#[CoversClass(ExpectedSigner::class)]
#[CoversClass(CannotDetermineSigner::class)]
final class ExpectedSignerTest extends TestCase
{
    public function testTakesTagAndCommitFromLockedPackage(): void
    {
        $signer = ExpectedSigner::forPackage(PieFixture::package(), self::requirement());

        self::assertSame('php/pie', $signer->repository);
        self::assertSame('php', $signer->owner());
        self::assertSame('1.2.0', $signer->tag);
        self::assertSame(PieFixture::COMMIT, $signer->commit);
        self::assertSame('refs/tags/1.2.0', $signer->gitRef());
        self::assertSame('https://github.com/php/pie/.github/workflows/build-phar.yml@refs/tags/1.2.0', $signer->certificateIdentity());
    }

    public function testKeepsTheTagNameAsLocked(): void
    {
        $signer = ExpectedSigner::forPackage(PieFixture::package(version: 'v1.2.0'), self::requirement());

        self::assertSame('refs/tags/v1.2.0', $signer->gitRef());
    }

    #[DataProvider('repositoryUrls')]
    public function testFindsGitHubRepositoryInLock(?Source $source, ?Dist $dist, string $expected): void
    {
        $package = new LockedPackage('acme/lib', '1.0.0', $source, $dist, false);

        self::assertSame($expected, ExpectedSigner::forPackage($package, self::requirement())->repository);
    }

    /**
     * @return iterable<string, array{?Source, ?Dist, string}>
     */
    public static function repositoryUrls(): iterable
    {
        yield 'https source' => [new Source('git', 'https://github.com/acme/lib.git', null), null, 'acme/lib'];
        yield 'https source without .git' => [new Source('git', 'https://github.com/acme/lib', null), null, 'acme/lib'];
        yield 'ssh source' => [new Source('git', 'git@github.com:acme/lib.git', null), null, 'acme/lib'];
        yield 'dotted repository name' => [new Source('git', 'https://github.com/acme/lib.php.git', null), null, 'acme/lib.php'];
        yield 'zipball dist only' => [null, new Dist('zip', 'https://api.github.com/repos/acme/lib/zipball/abc', null), 'acme/lib'];
    }

    public function testPolicyRepositoryWinsOverLock(): void
    {
        $signer = ExpectedSigner::forPackage(PieFixture::package(), self::requirement(repository: 'php/pie-builds'));

        self::assertSame('php/pie-builds', $signer->repository);
    }

    public function testIgnoresReferenceThatIsNotACommitSha(): void
    {
        $signer = ExpectedSigner::forPackage(PieFixture::package(commit: 'main'), self::requirement());

        self::assertNull($signer->commit);
    }

    public function testRejectsDevelopmentVersions(): void
    {
        $this->expectException(CannotDetermineSigner::class);
        $this->expectExceptionMessage('version "dev-main" is not a tagged release');

        ExpectedSigner::forPackage(PieFixture::package(version: 'dev-main'), self::requirement());
    }

    public function testRejectsPackagesOutsideGitHub(): void
    {
        $package = new LockedPackage('acme/lib', '1.0.0', new Source('git', 'https://gitlab.com/acme/lib.git', null), null, false);

        $this->expectException(CannotDetermineSigner::class);
        $this->expectExceptionMessage('set "repository" in the policy');

        ExpectedSigner::forPackage($package, self::requirement());
    }

    /**
     * @param non-empty-string|null $repository
     */
    private static function requirement(?string $repository = null): AttestationRequirement
    {
        return new AttestationRequirement('php/pie', PieFixture::WORKFLOW, $repository);
    }
}
