<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Attestation;

use ThePhpFoundation\Attestation\BundleSource\BundleSource;
use ThePhpFoundation\Attestation\BundleSource\OnDiskBundle;
use WilfridTerry\VerifyPolicy\Attestation\ThePhpFoundationVerifier;
use WilfridTerry\VerifyPolicy\Lock\Dist;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Lock\Source;

/**
 * The php/pie 1.2.0 release, whose GitHub attestation is stored in tests/fixtures/attestation.
 */
final class PieFixture
{
    public const BUNDLE = __DIR__ . '/../fixtures/attestation/pie-1.2.0.sigstore.json';
    public const SHA256 = '5ea836df7244a05d62b300a2294b5b6ae10c951f4f6a5e0d2ae2de84541142f0';
    public const COMMIT = '4b20e778e116a3e77ece8ad26d4a44dd64bbeaf6';
    public const WORKFLOW = '.github/workflows/build-phar.yml';

    public static function package(string $version = '1.2.0', string $commit = self::COMMIT): LockedPackage
    {
        return new LockedPackage(
            'php/pie',
            $version,
            new Source('git', 'https://github.com/php/pie.git', $commit),
            new Dist('zip', 'https://api.github.com/repos/php/pie/zipball/' . $commit, null),
            false,
        );
    }

    public static function offlineVerifier(): ThePhpFoundationVerifier
    {
        return new ThePhpFoundationVerifier(static fn(string $owner): BundleSource => new OnDiskBundle(self::BUNDLE));
    }
}
