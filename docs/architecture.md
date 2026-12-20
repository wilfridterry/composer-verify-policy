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
    P[extra.verify-policy] --> C[Package verifier]
    B --> C
    C --> D[Dist downloader]
    C --> E[Attestation verifier]
    E --> F[Report / exit code]

    classDef done fill:#d4edda,stroke:#28a745;
    class A,B,P,C,D,E,F done;
```

| Stage | Responsibility | Status |
|---|---|---|
| Lock reader | Turn `composer.lock` data into typed, validated `LockedPackage`, `Source` and `Dist` objects. | Done |
| Policy | Read `extra.verify-policy` into `AttestationRequirement`s; reject unknown keys and malformed values. | Done (attestation rule) |
| Package verifier | For each required package: work out the `ExpectedSigner`, get the artifact digest, ask the attestation verifier. Packages outside the policy are never downloaded. | Done |
| Dist downloader | Download the dist with Composer's own `HttpDownloader` (auth, proxy, TLS), compute SHA-256, check the lock's `shasum`, delete the file. | Done |
| Attestation verifier | `ThePhpFoundationVerifier` adapts thephpf/attestation: fetch bundles for the digest from GitHub, verify chain, transparency log, SLSA provenance v1 and signer claims. | Done (GitHub) |
| Report | Table for people; exit code `1` when a required package is not verified. JSON for CI is planned. | Table done |

## Code layout

```
src/
├── Plugin.php                         Composer entry point, exposes capabilities
├── CommandProvider.php                Registers the plugin's commands
├── Command/
│   └── VerifyAttestationsCommand.php  `composer verify-attestations`: wiring and output only
├── Lock/                              composer.lock → LockedPackage { Source, Dist }
├── Policy/                            extra.verify-policy → VerificationPolicy, AttestationRequirement
├── Artifact/                          ArtifactDigester interface, DistDownloader
├── Attestation/
│   ├── ExpectedSigner.php             repository, workflow, tag and commit the certificate must carry
│   ├── ArtifactVerifier.php           interface: digest + expected signer → Verdict
│   ├── ThePhpFoundationVerifier.php   the only class that knows thephpf/attestation
│   ├── PackageVerifier.php            applies the policy to one locked package
│   └── Verdict, VerificationResult, VerificationStatus
└── GitHub/
    └── GitHubAuthentication.php       token lookup and error messages
```

## Design decisions

- **What is expected comes from the lock, not from the attestation.** The tag is the locked `version` (`refs/tags/<version>`), the commit is the locked `source.reference`, and the repository is the locked source URL unless the policy names one. An attestation for another release, commit or repository is rejected.
- **The library sits behind one interface.** Only `ThePhpFoundationVerifier` imports thephpf/attestation, and it translates the library's exceptions into a `Verdict`. A second backend (k2gl/sigstore-verify, or Packagist's signatures) plugs in through `ArtifactVerifier` without changing the command.
- **Digest-only verification.** GitHub provenance attestations sign the artifact's SHA-256, so the verifier needs only the digest. The downloaded file is deleted right after hashing, and tests run offline against a stored Sigstore bundle.
- **Composer's HTTP client.** Downloads and API calls go through Composer's `HttpDownloader`, so the user's auth, proxy and certificate settings apply.
- **Token check before any network call.** The attestations API needs a token. Without one, the command stops early with instructions instead of failing for every package.
- **Fail closed.** Every outcome other than "verified" (no attestation, rejected, could not verify) fails the command for a required package.
- **Lock data comes from Composer's `Locker`.** The command honours `COMPOSER`, `--working-dir` and custom lock file names in the same way as Composer itself.
- **Empty strings become `null`.** Packagist writes `"shasum": ""` for GitHub zipballs, and an empty checksum must never be mistaken for a real one.
- **Immutable value objects.** Domain objects are `final readonly`, so data cannot change between stages.

## Quality gates

Every push and pull request runs:

- `composer validate --strict`
- PHP-CS-Fixer with PER-CS 2.0
- PHPStan at level `max` with strict rules
- PHPUnit on PHP 8.3–8.6, plus PHP 8.3 with the lowest dependency versions
