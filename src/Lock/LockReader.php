<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Lock;

final class LockReader
{
    private const SECTIONS = ['packages' => false, 'packages-dev' => true];

    /**
     * @return list<LockedPackage>
     *
     * @throws InvalidLockFile
     */
    public function readFile(string $path): array
    {
        if (!is_file($path)) {
            throw InvalidLockFile::notFound($path);
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw InvalidLockFile::unreadable($path, $e);
        }

        if (!\is_array($data)) {
            throw InvalidLockFile::unreadable($path);
        }

        return $this->read($data);
    }

    /**
     * @param array<mixed> $lockData
     *
     * @return list<LockedPackage>
     *
     * @throws InvalidLockFile
     */
    public function read(array $lockData): array
    {
        $packages = [];
        foreach (self::SECTIONS as $section => $dev) {
            $entries = $lockData[$section] ?? [];
            if (!\is_array($entries)) {
                throw InvalidLockFile::malformed(\sprintf('"%s" must be a list', $section));
            }

            foreach ($entries as $index => $entry) {
                if (!\is_array($entry)) {
                    throw InvalidLockFile::malformed(\sprintf('%s[%s] must be an object', $section, $index));
                }
                $packages[] = $this->package($entry, $dev, \sprintf('%s[%s]', $section, $index));
            }
        }

        return $packages;
    }

    /**
     * @param array<mixed> $entry
     */
    private function package(array $entry, bool $dev, string $path): LockedPackage
    {
        return new LockedPackage(
            name: self::requiredString($entry, 'name', $path),
            version: self::requiredString($entry, 'version', $path),
            source: $this->source($entry['source'] ?? null, $path . '.source'),
            dist: $this->dist($entry['dist'] ?? null, $path . '.dist'),
            dev: $dev,
        );
    }

    private function source(mixed $source, string $path): ?Source
    {
        if ($source === null) {
            return null;
        }
        if (!\is_array($source)) {
            throw InvalidLockFile::malformed(\sprintf('%s must be an object', $path));
        }

        return new Source(
            type: self::requiredString($source, 'type', $path),
            url: self::requiredString($source, 'url', $path),
            reference: self::optionalString($source, 'reference'),
        );
    }

    private function dist(mixed $dist, string $path): ?Dist
    {
        if ($dist === null) {
            return null;
        }
        if (!\is_array($dist)) {
            throw InvalidLockFile::malformed(\sprintf('%s must be an object', $path));
        }

        return new Dist(
            type: self::requiredString($dist, 'type', $path),
            url: self::requiredString($dist, 'url', $path),
            shasum: self::optionalString($dist, 'shasum'),
        );
    }

    /**
     * @param array<mixed> $data
     */
    private static function optionalString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return \is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param array<mixed> $data
     */
    private static function requiredString(array $data, string $key, string $path): string
    {
        $value = $data[$key] ?? null;
        if (!\is_string($value) || $value === '') {
            throw InvalidLockFile::malformed(\sprintf('%s.%s must be a non-empty string', $path, $key));
        }

        return $value;
    }
}
