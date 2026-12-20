<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests\Lock;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WilfridTerry\VerifyPolicy\Lock\Dist;
use WilfridTerry\VerifyPolicy\Lock\InvalidLockFile;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Lock\LockReader;
use WilfridTerry\VerifyPolicy\Lock\Source;

#[CoversClass(LockReader::class)]
#[CoversClass(LockedPackage::class)]
#[CoversClass(Dist::class)]
#[CoversClass(Source::class)]
#[CoversClass(InvalidLockFile::class)]
final class LockReaderTest extends TestCase
{
    private const FIXTURE_LOCK = __DIR__ . '/../fixture-project/composer.lock';

    public function testReadsFixtureLockFile(): void
    {
        $packages = [];
        foreach ((new LockReader())->readFile(self::FIXTURE_LOCK) as $package) {
            $packages[$package->name] = $package;
        }

        self::assertArrayHasKey('psr/log', $packages);
        self::assertArrayHasKey('wilfridterry/composer-verify-policy', $packages);

        $log = $packages['psr/log'];
        self::assertSame('3.0.2', $log->version);
        self::assertFalse($log->dev);
        self::assertEquals(new Source('git', 'https://github.com/php-fig/log.git', 'f16e1d5863e37f8d8c2a01719f5b34baa2b714d3'), $log->source);
        self::assertEquals(
            new Dist('zip', 'https://api.github.com/repos/php-fig/log/zipball/f16e1d5863e37f8d8c2a01719f5b34baa2b714d3', null),
            $log->dist,
        );

        $plugin = $packages['wilfridterry/composer-verify-policy'];
        self::assertNotNull($plugin->dist);
        self::assertSame('path', $plugin->dist->type);
        self::assertSame('../..', $plugin->dist->url);
    }

    public function testReadsDevPackagesPackagesWithoutDistAndShasums(): void
    {
        $packages = (new LockReader())->read([
            'packages' => [
                ['name' => 'acme/meta', 'version' => '1.0.0', 'type' => 'metapackage'],
            ],
            'packages-dev' => [
                [
                    'name' => 'acme/tool',
                    'version' => '2.1.0',
                    'dist' => ['type' => 'zip', 'url' => 'https://example.test/tool.zip', 'shasum' => 'abc123'],
                ],
            ],
        ]);

        self::assertEquals(
            [
                new LockedPackage('acme/meta', '1.0.0', null, null, false),
                new LockedPackage('acme/tool', '2.1.0', null, new Dist('zip', 'https://example.test/tool.zip', 'abc123'), true),
            ],
            $packages,
        );
    }

    public function testEmptyLockDataYieldsNoPackages(): void
    {
        self::assertSame([], (new LockReader())->read([]));
    }

    /**
     * @param array<mixed> $lockData
     */
    #[DataProvider('malformedLockData')]
    public function testRejectsMalformedLockData(array $lockData, string $expectedMessage): void
    {
        $this->expectException(InvalidLockFile::class);
        $this->expectExceptionMessage($expectedMessage);

        (new LockReader())->read($lockData);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function malformedLockData(): iterable
    {
        yield 'section is not a list' => [['packages' => 'nope'], '"packages" must be a list'];
        yield 'entry is not an object' => [['packages' => ['nope']], 'packages[0] must be an object'];
        yield 'missing name' => [['packages' => [['version' => '1.0.0']]], 'packages[0].name must be a non-empty string'];
        yield 'missing version' => [['packages-dev' => [['name' => 'a/b']]], 'packages-dev[0].version must be a non-empty string'];
        yield 'dist is not an object' => [
            ['packages' => [['name' => 'a/b', 'version' => '1.0.0', 'dist' => 'nope']]],
            'packages[0].dist must be an object',
        ];
        yield 'dist without url' => [
            ['packages' => [['name' => 'a/b', 'version' => '1.0.0', 'dist' => ['type' => 'zip']]]],
            'packages[0].dist.url must be a non-empty string',
        ];
    }

    public function testRejectsMissingFile(): void
    {
        $this->expectException(InvalidLockFile::class);
        $this->expectExceptionMessage('Lock file not found');

        (new LockReader())->readFile(__DIR__ . '/does-not-exist.lock');
    }

    public function testRejectsInvalidJson(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'lock');
        self::assertIsString($path);
        file_put_contents($path, '{not json');

        try {
            $this->expectException(InvalidLockFile::class);
            $this->expectExceptionMessage('Lock file is not valid JSON');

            (new LockReader())->readFile($path);
        } finally {
            unlink($path);
        }
    }
}
