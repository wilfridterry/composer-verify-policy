# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- `verify-attestations` verifies GitHub artifact attestations with thephpf/attestation for packages listed under `extra.verify-policy.attestations`: signer workflow from the policy, tag and commit from `composer.lock`.
- Clear instructions when no GitHub token is available; `GITHUB_TOKEN` is used when Composer has no token.
- Dist `shasum` from `composer.lock` is checked when present.
- Composer plugin skeleton with the `verify-attestations` command.
- `--no-dev` option to skip `require-dev` packages.
- Validated reading of `composer.lock` into typed value objects.
