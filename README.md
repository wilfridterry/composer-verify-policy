# composer-verify-policy

[![CI](https://github.com/wilfridterry/composer-verify-policy/actions/workflows/ci.yml/badge.svg)](https://github.com/wilfridterry/composer-verify-policy/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.3-777bb4)

Verification policies for Composer: require that your dependencies were signed and built by the source you expect.

> **Status: early development.** The plugin verifies GitHub artifact attestations for the packages your policy lists. Policy rules beyond "signed by this workflow" are not implemented yet. See the [roadmap](#roadmap).

## Problem

Packagist is adding Sigstore signatures and build provenance attestations to package artifacts ([Artifact integrity for Packagist and Composer](https://blog.packagist.com/artifact-integrity-for-packagist-and-composer/)). Composer will verify them on download.

Verifying that a signature is valid is only half of it. A project also needs to say which signatures it expects, for example:

- this package must be built by its own repository's CI, not from a developer laptop;
- a package that was signed before must not suddenly ship an unsigned version.

The Packagist team lists these verification and selection policies in Composer as future work that is not yet funded.

## Requirements

- PHP 8.3 or newer with the `openssl` extension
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

List the packages that must be attested, and the GitHub Actions workflow that must have signed them, in your project's `composer.json`:

```json
{
    "extra": {
        "verify-policy": {
            "attestations": {
                "vendor/package": {
                    "workflow": ".github/workflows/release.yml"
                }
            }
        }
    }
}
```

`repository` (`"owner/repo"`) is optional. By default it is taken from the package's source URL in `composer.lock`.

Then run:

```bash
composer verify-attestations           # all locked packages
composer verify-attestations --no-dev  # skip require-dev packages
```

For every listed package, the command:

1. downloads the dist artifact recorded in `composer.lock` and computes its SHA-256 (and checks the lock's `shasum` when there is one);
2. fetches the attestations for that digest from GitHub;
3. verifies them with [thephpf/attestation](https://github.com/ThePHPF/attestation): Sigstore certificate chain, transparency log and SLSA provenance v1, signed by
   - the workflow from the policy,
   - on the **tag of the locked version** (`refs/tags/<version>`),
   - from the **locked commit** (`source.reference`).

```
+---------+---------+--------------------------------------------------+--------------+
| Package | Version | Expected signer                                  | Result       |
+---------+---------+--------------------------------------------------+--------------+
| php/pie | 1.2.0   | php/pie .github/workflows/build-phar.yml @ 1.2.0 | ✔ verified   |
| psr/log | 3.0.2   | -                                                | not required |
+---------+---------+--------------------------------------------------+--------------+
All 1 required package(s) verified.
```

The command exits with `1` if any listed package is not verified: no attestation, a rejected attestation, or one that could not be checked. Packages outside the policy are not downloaded.

### GitHub token

The GitHub attestations API does not answer anonymous requests. The command uses Composer's GitHub token, or the `GITHUB_TOKEN` environment variable:

```bash
composer config --global github-oauth.github.com <token>
# or, for example in GitHub Actions:
GITHUB_TOKEN=${{ github.token }} composer verify-attestations
```

A token without extra scopes is enough for public repositories.

### Known limitations

- Packagist serves GitHub-generated zipballs as dist artifacts. Most maintainers attest the files their CI builds (for example a `.phar`), not these zipballs, so many packages will show "no attestation" until Packagist's own signatures are available.
- thephpf/attestation queries `/orgs/<owner>/attestations`, so attestations of repositories owned by personal accounts may not be found yet.
- thephpf/attestation depends on `composer/composer`, so installing this plugin also installs a copy of Composer and its dependencies into `vendor/`.

## Roadmap

1. **Inventory** (done): read `composer.lock` and list the dist artifacts of every locked package.
2. **Attestation verification** (done for GitHub): download the artifacts, fetch their GitHub artifact attestations, and verify them with an existing Sigstore library ([thephpf/attestation](https://packagist.org/packages/thephpf/attestation)) instead of new crypto code. [k2gl/sigstore-verify](https://packagist.org/packages/k2gl/sigstore-verify) can be added behind the same interface.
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
