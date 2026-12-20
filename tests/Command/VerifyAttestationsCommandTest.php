<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Command;

use Composer\Composer;
use Composer\Console\Application;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;
use Symfony\Component\Console\Tester\ApplicationTester;
use WilfridTerry\VerifyPolicy\Attestation\PackageVerifier;
use WilfridTerry\VerifyPolicy\Command\VerifyAttestationsCommand;
use WilfridTerry\VerifyPolicy\Policy\VerificationPolicy;
use WilfridTerry\VerifyPolicy\Tests\Attestation\FakeDigester;
use WilfridTerry\VerifyPolicy\Tests\Attestation\PieFixture;

#[CoversClass(VerifyAttestationsCommand::class)]
final class VerifyAttestationsCommandTest extends TestCase
{
    private const FIXTURE_PROJECT = __DIR__ . '/../fixture-project';
    private const ISOLATED_ENV = ['COMPOSER_HOME', 'COMPOSER_AUTH', 'GITHUB_TOKEN'];

    private string $workingDir;
    private string $tempDir;

    /** @var array<string, string|false> */
    private array $previousEnv = [];

    protected function setUp(): void
    {
        $this->workingDir = (string) getcwd();
        $this->tempDir = sys_get_temp_dir() . '/verify-policy-' . bin2hex(random_bytes(4));
        mkdir($this->tempDir . '/home', 0o777, true);

        foreach (self::ISOLATED_ENV as $name) {
            $this->previousEnv[$name] = getenv($name);
            putenv($name);
        }
        putenv('COMPOSER_HOME=' . $this->tempDir . '/home');
    }

    protected function tearDown(): void
    {
        chdir($this->workingDir);

        foreach ($this->previousEnv as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }

        exec('rm -rf ' . escapeshellarg($this->tempDir));
    }

    public function testListsPackagesWhenNoPolicyIsConfigured(): void
    {
        $tester = $this->runCommand(self::FIXTURE_PROJECT);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertMatchesRegularExpression('~\| psr/log\s+\| 3\.0\.2\s+\| -\s+\| not required\s+\|~', $tester->getDisplay());
        self::assertStringContainsString('No packages require attestations', $tester->getDisplay());
    }

    public function testExplainsHowToProvideMissingGitHubToken(): void
    {
        $tester = $this->runCommand($this->pieProject(PieFixture::WORKFLOW));

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Cannot verify attestations: no GitHub token.', $tester->getDisplay());
        self::assertStringContainsString('composer config --global github-oauth.github.com <token>', $tester->getDisplay());
        self::assertStringContainsString('GITHUB_TOKEN=<token> composer verify-attestations', $tester->getDisplay());
    }

    public function testVerifiesPackagesRequiredByPolicy(): void
    {
        putenv('GITHUB_TOKEN=test-token');

        $tester = $this->runCommand($this->pieProject(PieFixture::WORKFLOW), offline: true);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertMatchesRegularExpression(
            '~\| php/pie\s+\| 1\.2\.0\s+\| php/pie \.github/workflows/build-phar\.yml @ 1\.2\.0\s+\| ✔ verified\s+\|~',
            $tester->getDisplay(),
        );
        self::assertStringContainsString('All 1 required package(s) verified.', $tester->getDisplay());
    }

    public function testFailsWhenAttestationComesFromAnotherWorkflow(): void
    {
        putenv('GITHUB_TOKEN=test-token');

        $tester = $this->runCommand($this->pieProject('.github/workflows/release.yml'), offline: true);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('✘ rejected', $tester->getDisplay());
        self::assertStringContainsString('identity mismatch', $tester->getDisplay());
        self::assertStringContainsString('1 of 1 required package(s) failed verification.', $tester->getDisplay());
    }

    public function testReportsInvalidPolicy(): void
    {
        $tester = $this->runCommand($this->pieProject('build.yml'));

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Invalid verification policy at extra.verify-policy.attestations.php/pie.workflow', $tester->getDisplay());
    }

    public function testFailsWhenProjectHasNoLockFile(): void
    {
        $dir = $this->tempDir . '/no-lock';
        mkdir($dir);
        file_put_contents($dir . '/composer.json', '{"name": "acme/empty"}');

        $tester = $this->runCommand($dir);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('No composer.lock found', $tester->getDisplay());
    }

    private function pieProject(string $workflow): string
    {
        $dir = $this->tempDir . '/project';
        @mkdir($dir);

        $pie = PieFixture::package();
        file_put_contents($dir . '/composer.json', json_encode([
            'name' => 'acme/app',
            'require' => ['php/pie' => '1.2.0'],
            'extra' => [VerificationPolicy::EXTRA_KEY => ['attestations' => ['php/pie' => ['workflow' => $workflow]]]],
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));
        file_put_contents($dir . '/composer.lock', json_encode([
            'packages' => [[
                'name' => $pie->name,
                'version' => $pie->version,
                'source' => ['type' => 'git', 'url' => $pie->source?->url, 'reference' => PieFixture::COMMIT],
                'dist' => ['type' => 'zip', 'url' => $pie->dist?->url, 'reference' => PieFixture::COMMIT, 'shasum' => ''],
            ]],
            'packages-dev' => [],
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));

        return $dir;
    }

    private function runCommand(string $projectDir, bool $offline = false): ApplicationTester
    {
        $verifierFactory = $offline
            ? static fn(Composer $composer, VerificationPolicy $policy): PackageVerifier => new PackageVerifier(
                $policy,
                new FakeDigester(),
                PieFixture::offlineVerifier(),
            )
            : null;

        $application = new Application();
        $application->setAutoExit(false);
        $application->setCommandLoader(new FactoryCommandLoader([
            VerifyAttestationsCommand::NAME => static fn(): VerifyAttestationsCommand => new VerifyAttestationsCommand(verifierFactory: $verifierFactory),
        ]));

        $tester = new ApplicationTester($application);
        $tester->run(
            ['command' => VerifyAttestationsCommand::NAME, '--working-dir' => $projectDir, '--no-plugins' => true, '--no-interaction' => true],
            ['capture_stderr_separately' => false],
        );

        return $tester;
    }
}
