# composer-verify-policy

Verification policies for Composer: require that your dependencies were signed and built by the source you expect.

Status: planning. No code yet.

## Problem

Packagist is adding Sigstore signatures and build provenance attestations to package artifacts ([Artifact integrity for Packagist and Composer](https://blog.packagist.com/artifact-integrity-for-packagist-and-composer/)). Composer will verify them on download.

Verifying that a signature is valid is only half of it. A project also needs to say which signatures it expects, for example:

- this package must be built by its own repository's CI, not from a developer laptop;
- a package that was signed before must not suddenly ship an unsigned version.

The Packagist team lists these verification and selection policies in Composer as future work that is not yet funded.

## Plan

- Policies on top of Composer 2.10's dependency policy framework (`config.policy`):
  - require a valid attestation for chosen packages or vendors;
  - require a specific signing identity (repository, CI workflow);
  - warn or block when a previously signed package publishes an unsigned version.
- Start with GitHub artifact attestations, which some packages already publish, and switch to Packagist's own signatures when they go live.
- Build on existing PHP libraries for Sigstore verification instead of writing new crypto:
  - [thephpf/attestation](https://packagist.org/packages/thephpf/attestation)
  - [k2gl/sigstore-verify](https://packagist.org/packages/k2gl/sigstore-verify)
- Work with the Composer and Packagist maintainers so the policy format can move into Composer itself later.

## License

MIT
