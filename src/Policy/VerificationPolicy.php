<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Policy;

final readonly class VerificationPolicy
{
    public const EXTRA_KEY = 'verify-policy';

    private const REPOSITORY_PATTERN = '~^[A-Za-z0-9-]+/[A-Za-z0-9._-]+$~';
    private const WORKFLOW_PATTERN = '~^\.github/workflows/[^@\s]+\.ya?ml$~';

    /**
     * @param array<string, AttestationRequirement> $requirements keyed by lower-case package name
     */
    private function __construct(private array $requirements) {}

    /**
     * @param array<mixed> $extra the root package's "extra" section
     *
     * @throws InvalidPolicy
     */
    public static function fromExtra(array $extra): self
    {
        $config = $extra[self::EXTRA_KEY] ?? [];
        if (!\is_array($config)) {
            throw InvalidPolicy::at(self::EXTRA_KEY, 'must be an object');
        }

        $attestations = $config['attestations'] ?? [];
        if (!\is_array($attestations)) {
            throw InvalidPolicy::at(self::EXTRA_KEY . '.attestations', 'must be an object keyed by package name');
        }

        $requirements = [];
        foreach ($attestations as $packageName => $rule) {
            $path = \sprintf('%s.attestations.%s', self::EXTRA_KEY, $packageName);
            $requirement = self::requirement((string) $packageName, $rule, $path);
            $requirements[strtolower($requirement->packageName)] = $requirement;
        }

        return new self($requirements);
    }

    public function requirementFor(string $packageName): ?AttestationRequirement
    {
        return $this->requirements[strtolower($packageName)] ?? null;
    }

    /**
     * @return list<string>
     */
    public function packageNames(): array
    {
        return array_values(array_map(static fn(AttestationRequirement $r): string => $r->packageName, $this->requirements));
    }

    public function isEmpty(): bool
    {
        return $this->requirements === [];
    }

    private static function requirement(string $packageName, mixed $rule, string $path): AttestationRequirement
    {
        if (!\is_array($rule)) {
            throw InvalidPolicy::at($path, 'must be an object');
        }

        $workflow = $rule['workflow'] ?? null;
        if (!\is_string($workflow) || $workflow === '' || preg_match(self::WORKFLOW_PATTERN, $workflow) !== 1) {
            throw InvalidPolicy::at($path . '.workflow', 'must be a workflow path such as ".github/workflows/release.yml"');
        }

        $repository = $rule['repository'] ?? null;
        if ($repository !== null && (!\is_string($repository) || $repository === '' || preg_match(self::REPOSITORY_PATTERN, $repository) !== 1)) {
            throw InvalidPolicy::at($path . '.repository', 'must be a GitHub repository such as "owner/repo"');
        }

        $unknown = array_diff(array_keys($rule), ['workflow', 'repository']);
        if ($unknown !== []) {
            throw InvalidPolicy::at($path, \sprintf('unknown key "%s"', implode('", "', $unknown)));
        }

        return new AttestationRequirement($packageName, $workflow, $repository);
    }
}
