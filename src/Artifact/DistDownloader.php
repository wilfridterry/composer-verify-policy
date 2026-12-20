<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Artifact;

use Composer\Downloader\TransportException;
use Composer\Util\HttpDownloader;
use WilfridTerry\VerifyPolicy\GitHub\GitHubAuthentication;
use WilfridTerry\VerifyPolicy\Lock\Dist;

/**
 * Downloads a dist artifact with Composer's own HTTP client (same auth, proxy and TLS settings)
 * to a temporary file, and returns its SHA-256. The file is always removed afterwards.
 */
final readonly class DistDownloader implements ArtifactDigester
{
    public function __construct(private HttpDownloader $httpDownloader) {}

    public function sha256(Dist $dist): string
    {
        if (!str_starts_with($dist->url, 'https://')) {
            throw ArtifactUnavailable::unsupportedDist($dist->type, $dist->url);
        }

        $file = tempnam(sys_get_temp_dir(), 'verify-policy-');
        if ($file === false) {
            throw ArtifactUnavailable::downloadFailed($dist->url, 'cannot create a temporary file');
        }

        try {
            $this->httpDownloader->copy($dist->url, $file);

            $sha256 = hash_file('sha256', $file);
            if ($sha256 === false) {
                throw ArtifactUnavailable::downloadFailed($dist->url, 'cannot read the downloaded file');
            }

            if ($dist->shasum !== null) {
                $sha1 = (string) hash_file('sha1', $file);
                if (!hash_equals(strtolower($dist->shasum), $sha1)) {
                    throw ArtifactMismatch::shasum($dist->url, $dist->shasum, $sha1);
                }
            }

            return $sha256;
        } catch (TransportException $e) {
            throw ArtifactUnavailable::downloadFailed($dist->url, GitHubAuthentication::describeTransportFailure($e));
        } finally {
            @unlink($file);
        }
    }
}
