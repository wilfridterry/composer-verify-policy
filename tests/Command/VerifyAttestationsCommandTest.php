<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Command;

use Composer\Console\Application;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;
use Symfony\Component\Console\Tester\ApplicationTester;
use WilfridTerry\VerifyPolicy\Command\VerifyAttestationsCommand;

#[CoversClass(VerifyAttestationsCommand::class)]
final class VerifyAttestationsCommandTest extends TestCase
{
    private const FIXTURE_PROJECT = __DIR__ . '/../fixture-project';

    private string $workingDir;

    protected function setUp(): void
    {
        $this->workingDir = (string) getcwd();
    }

    protected function tearDown(): void
    {
        chdir($this->workingDir);
    }

    public function testListsLockedPackagesWithDistInfo(): void
    {
        $tester = $this->runCommand(['--working-dir' => self::FIXTURE_PROJECT]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $display = $tester->getDisplay();
        self::assertStringContainsString('Dist shasum', $display);
        self::assertMatchesRegularExpression('~\| psr/log\s+\| 3\.0\.2\s+\| zip\s+\| https://api\.github\.com/repos/php-fig/log/zipball/\w+ \| -\s+\|~', $display);
        self::assertMatchesRegularExpression('~\| wilfridterry/composer-verify-policy\s+\| dev-main\s+\| path\s+\| \.\./\.\.~', $display);
    }

    public function testFailsWhenProjectHasNoLockFile(): void
    {
        $dir = sys_get_temp_dir() . '/verify-policy-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/composer.json', '{"name": "acme/empty"}');

        try {
            $tester = $this->runCommand(['--working-dir' => $dir]);

            self::assertSame(Command::FAILURE, $tester->getStatusCode());
            self::assertStringContainsString('No composer.lock found', $tester->getDisplay());
        } finally {
            unlink($dir . '/composer.json');
            rmdir($dir);
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runCommand(array $options): ApplicationTester
    {
        $application = new Application();
        $application->setAutoExit(false);
        $application->setCommandLoader(new FactoryCommandLoader([
            VerifyAttestationsCommand::NAME => static fn(): VerifyAttestationsCommand => new VerifyAttestationsCommand(),
        ]));

        $tester = new ApplicationTester($application);
        $tester->run(
            ['command' => VerifyAttestationsCommand::NAME, '--no-plugins' => true, '--no-interaction' => true] + $options,
            ['capture_stderr_separately' => false],
        );

        return $tester;
    }
}
