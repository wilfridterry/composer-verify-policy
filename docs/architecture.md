# Architecture

## Goals

- **Small trusted core.** No cryptography is implemented here. Signature and certificate checks are delegated to maintained Sigstore libraries.
- **Composer-native.** The plugin uses Composer's own APIs (`Locker`, `BaseCommand`, plugin capabilities) and aims at a policy format that can later move into Composer itself.
- **Deterministic and offline-testable.** Each stage takes plain data and returns plain data, so it can be tested without network access or a Composer runtime.
- **Fail closed.** Missing or malformed data is an error, never a silent pass.

## Pipeline

```mermaid
flowchart LR
    A[composer.lock] --> B[Lock reader]
    B --> C[Artifact fetcher]
    C --> D[Attestation verifier]
    D --> E[Policy evaluator]
    E --> F[Report / exit code]

    classDef done fill:#d4edda,stroke:#28a745;
    classDef planned fill:#f8f9fa,stroke:#6c757d,stroke-dasharray: 4 3;
    class A,B,F done;
    class C,D,E planned;
```

| Stage | Responsibility | Status |
|---|---|---|
| Lock reader | Turn `composer.lock` data into typed, validated `LockedPackage` and `Dist` objects. | Done |
| Artifact fetcher | Download each dist artifact and compute its digest. | Planned |
| Attestation verifier | Fetch the attestation bundle for the digest and verify it with a Sigstore library. Output: verified signer identity, or a reason for failure. | Planned |
| Policy evaluator | Compare verified identities with the project's policy (`config.policy`) and with previously seen signatures. | Planned |
| Report | Render a table for people, and later JSON for CI. The exit code is non-zero when a policy blocks. | Table done |

## Code layout

```
src/
├── Plugin.php                         Composer entry point, exposes capabilities
├── CommandProvider.php                Registers the plugin's commands
├── Command/
│   └── VerifyAttestationsCommand.php  `composer verify-attestations`
└── Lock/
    ├── LockReader.php                 composer.lock → list<LockedPackage>
    ├── LockedPackage.php              name, version, dist, dev flag
    ├── Dist.php                       type, url, shasum
    └── InvalidLockFile.php            Domain exception for unreadable or malformed lock data
```

Planned stages will each get their own namespace (`Artifact\`, `Attestation\`, `Policy\`) next to `Lock\`. Commands stay thin: they read input, call the stages, and render the result.

## Design decisions

- **Lock data comes from Composer's `Locker`.** The command honours `COMPOSER`, `--working-dir` and custom lock file names in the same way as Composer itself. `LockReader::readFile()` also exists for use without a Composer runtime, such as in tests.
- **Empty strings become `null`.** Packagist writes `"shasum": ""` for GitHub zipballs, and an empty checksum must never be mistaken for a real one.
- **Immutable value objects.** `LockedPackage` and `Dist` are final and read-only, so data cannot change between stages.
- **Precise error paths.** Validation errors name the exact location, for example `packages[3].dist.url`, so a broken lock file is easy to fix.

## Quality gates

Every push and pull request runs:

- `composer validate --strict`
- PHP-CS-Fixer with PER-CS 2.0
- PHPStan at level `max` with strict rules
- PHPUnit on PHP 8.3–8.6, plus PHP 8.3 with the lowest dependency versions
