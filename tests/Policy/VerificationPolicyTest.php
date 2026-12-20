<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Policy;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WilfridTerry\VerifyPolicy\Policy\AttestationRequirement;
use WilfridTerry\VerifyPolicy\Policy\InvalidPolicy;
use WilfridTerry\VerifyPolicy\Policy\VerificationPolicy;

#[CoversClass(VerificationPolicy::class)]
#[CoversClass(AttestationRequirement::class)]
#[CoversClass(InvalidPolicy::class)]
final class VerificationPolicyTest extends TestCase
{
    public function testReadsRequirementsFromExtra(): void
    {
        $policy = VerificationPolicy::fromExtra(['verify-policy' => ['attestations' => [
            'php/pie' => ['workflow' => '.github/workflows/build-phar.yml'],
            'Acme/Lib' => ['workflow' => '.github/workflows/release.yaml', 'repository' => 'acme/lib-builds'],
        ]]]);

        self::assertEquals(new AttestationRequirement('php/pie', '.github/workflows/build-phar.yml'), $policy->requirementFor('php/pie'));
        self::assertEquals(
            new AttestationRequirement('Acme/Lib', '.github/workflows/release.yaml', 'acme/lib-builds'),
            $policy->requirementFor('acme/lib'),
            'package names are case-insensitive',
        );
        self::assertNull($policy->requirementFor('psr/log'));
        self::assertSame(['php/pie', 'Acme/Lib'], $policy->packageNames());
        self::assertFalse($policy->isEmpty());
    }

    public function testNoConfigurationMeansEmptyPolicy(): void
    {
        self::assertTrue(VerificationPolicy::fromExtra([])->isEmpty());
        self::assertTrue(VerificationPolicy::fromExtra(['verify-policy' => []])->isEmpty());
    }

    /**
     * @param array<mixed> $extra
     */
    #[DataProvider('invalidPolicies')]
    public function testRejectsInvalidPolicy(array $extra, string $expectedMessage): void
    {
        $this->expectException(InvalidPolicy::class);
        $this->expectExceptionMessage($expectedMessage);

        VerificationPolicy::fromExtra($extra);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function invalidPolicies(): iterable
    {
        $rule = static fn(array $rule): array => ['verify-policy' => ['attestations' => ['a/b' => $rule]]];

        yield 'policy is not an object' => [['verify-policy' => 'yes'], 'extra.verify-policy: must be an object'];
        yield 'attestations is not an object' => [['verify-policy' => ['attestations' => 'a/b']], 'extra.verify-policy.attestations: must be an object'];
        yield 'rule is not an object' => [['verify-policy' => ['attestations' => ['a/b' => true]]], 'extra.verify-policy.attestations.a/b: must be an object'];
        yield 'missing workflow' => [$rule([]), 'attestations.a/b.workflow: must be a workflow path'];
        yield 'workflow outside .github/workflows' => [$rule(['workflow' => 'build.yml']), 'attestations.a/b.workflow'];
        yield 'workflow with ref' => [$rule(['workflow' => '.github/workflows/build.yml@main']), 'attestations.a/b.workflow'];
        yield 'invalid repository' => [$rule(['workflow' => '.github/workflows/b.yml', 'repository' => 'https://github.com/a/b']), 'attestations.a/b.repository'];
        yield 'unknown key' => [$rule(['workflow' => '.github/workflows/b.yml', 'branch' => 'main']), 'unknown key "branch"'];
    }
}
