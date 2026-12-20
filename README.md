# composer-verify-policy

[![CI](https://github.com/wilfridterry/composer-verify-policy/actions/workflows/ci.yml/badge.svg)](https://github.com/wilfridterry/composer-verify-policy/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.3-777bb4)

Verification policies for Composer: require that your dependencies were signed and built by the source you expect.

> **Status: early development.** The plugin reads `composer.lock` and lists the artifacts that will be verified. Attestation verification and policies are not implemented yet. See the [roadmap](#roadmap).

## Problem

Packagist is adding Sigstore signatures and build provenance attestations to package artifacts ([Artifact integrity for Packagist and Composer](https://blog.packagist.com/artifact-integrity-for-packagist-and-composer/)). Composer will verify them on download.

Verifying that a signature is valid is only half of it. A project also needs to say which signatures it expects, for example:

- this package must be built by its own repository's CI, not from a developer laptop;
- a package that was signed before must not suddenly ship an unsigned version.

The Packagist team lists these verification and selection policies in Composer as future work that is not yet funded.

## Requirements

- PHP 8.3 or newer
- Composer 2.3 or newer

## Installation

```bash
composer require --dev wilfridterry/composer-verify-policy
```

Composer asks you to allow the plugin. To allow it without the prompt:

```bash
composer config allow-plugins.wilfridterry/composer-verify-policy true
```

## Usage

```bash
composer verify-attestations           # all locked packages
composer verify-attestations --no-dev  # skip require-dev packages
```

```
+-----------+---------+-----------+--------------------------------------------------------+-------------+
| Package   | Version | Dist type | Dist URL                                               | Dist shasum |
+-----------+---------+-----------+--------------------------------------------------------+-------------+
| psr/log   | 3.0.2   | zip       | https://api.github.com/repos/php-fig/log/zipball/f16e… | -           |
+-----------+---------+-----------+--------------------------------------------------------+-------------+
```

Packagist does not set a `shasum` for GitHub zipballs, so `composer.lock` alone cannot prove that an artifact is the one its maintainers published. Closing this gap is the purpose of this project.

## Roadmap

1. **Inventory** (done): read `composer.lock` and list the dist artifacts of every locked package.
2. **Attestation verification**: download the artifacts, fetch their GitHub artifact attestations, and verify them with existing Sigstore libraries ([thephpf/attestation](https://packagist.org/packages/thephpf/attestation), [k2gl/sigstore-verify](https://packagist.org/packages/k2gl/sigstore-verify)) instead of new crypto code.
3. **Policies** on top of Composer's dependency policy framework (`config.policy`):
   - require a valid attestation for chosen packages or vendors;
   - require a specific signing identity (repository, CI workflow);
   - warn or block when a previously signed package publishes an unsigned version.
4. **Packagist signatures**: support Packagist's own signatures when they go live.
5. **Upstream**: work with the Composer and Packagist maintainers so the policy format can move into Composer itself.

The design is described in [docs/architecture.md](docs/architecture.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). To report a security issue, follow [SECURITY.md](SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).
