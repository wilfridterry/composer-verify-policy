<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\GitHub;

use Composer\IO\BufferIO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WilfridTerry\VerifyPolicy\GitHub\GitHubAuthentication;

#[CoversClass(GitHubAuthentication::class)]
final class GitHubAuthenticationTest extends TestCase
{
    private string|false $previousToken;

    protected function setUp(): void
    {
        $this->previousToken = getenv(GitHubAuthentication::TOKEN_ENV);
        putenv(GitHubAuthentication::TOKEN_ENV);
    }

    protected function tearDown(): void
    {
        putenv($this->previousToken === false ? GitHubAuthentication::TOKEN_ENV : GitHubAuthentication::TOKEN_ENV . '=' . $this->previousToken);
    }

    public function testUsesTokenComposerAlreadyHas(): void
    {
        $io = new BufferIO();
        $io->setAuthentication('github.com', 'composer-token', 'x-oauth-basic');

        self::assertTrue(GitHubAuthentication::ensureToken($io));
        self::assertSame('composer-token', $io->getAuthentication('github.com')['username']);
    }

    public function testFallsBackToGitHubTokenEnvironmentVariable(): void
    {
        putenv('GITHUB_TOKEN=env-token');
        $io = new BufferIO();

        self::assertTrue(GitHubAuthentication::ensureToken($io));
        self::assertSame(['username' => 'env-token', 'password' => 'x-oauth-basic'], $io->getAuthentication('github.com'));
    }

    public function testReportsMissingToken(): void
    {
        self::assertFalse(GitHubAuthentication::ensureToken(new BufferIO()));
    }
}
