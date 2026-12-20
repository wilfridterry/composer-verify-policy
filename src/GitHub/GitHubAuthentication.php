<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\GitHub;

use Composer\Downloader\TransportException;
use Composer\IO\IOInterface;
use Composer\Util\Platform;

/**
 * The GitHub attestations API does not answer anonymous requests, so a token is required.
 */
final class GitHubAuthentication
{
    public const HOST = 'github.com';
    public const TOKEN_ENV = 'GITHUB_TOKEN';

    public const MISSING_TOKEN_HELP = <<<'TEXT'
        A GitHub token is required: the GitHub attestations API does not answer anonymous requests.

        Set one for Composer:
            composer config --global github-oauth.github.com <token>
        or export it for this command only, for example in CI:
            GITHUB_TOKEN=<token> composer verify-attestations

        A token without extra scopes is enough for public repositories.
        Create one at https://github.com/settings/tokens
        TEXT;

    /**
     * Returns true when Composer has a token for github.com, or one was taken from GITHUB_TOKEN.
     */
    public static function ensureToken(IOInterface $io): bool
    {
        if ($io->hasAuthentication(self::HOST)) {
            return true;
        }

        $token = Platform::getEnv(self::TOKEN_ENV);
        if (!\is_string($token) || trim($token) === '') {
            return false;
        }

        $io->setAuthentication(self::HOST, trim($token), 'x-oauth-basic');

        return true;
    }

    public static function describeTransportFailure(TransportException $e): string
    {
        return match ($e->getStatusCode()) {
            401 => 'GitHub rejected the token (HTTP 401). Check that it is valid and not expired.',
            403 => 'GitHub refused the request (HTTP 403). The token may lack access, or the API rate limit was reached.',
            default => $e->getMessage(),
        };
    }
}
