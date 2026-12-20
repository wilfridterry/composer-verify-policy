# Attestation fixtures

`pie-1.2.0.sigstore.json` is the GitHub artifact attestation (Sigstore bundle, SLSA provenance v1) for
`pie.phar` from [php/pie](https://github.com/php/pie) release 1.2.0:

- artifact SHA-256: `5ea836df7244a05d62b300a2294b5b6ae10c951f4f6a5e0d2ae2de84541142f0`
- signer: `https://github.com/php/pie/.github/workflows/build-phar.yml@refs/tags/1.2.0`
- commit: `4b20e778e116a3e77ece8ad26d4a44dd64bbeaf6`

It is copied from the test fixtures of [thephpf/attestation](https://github.com/ThePHPF/attestation)
0.0.10 (`test/fixture/bundle.json`), BSD-3-Clause. Verifying a provenance bundle needs only the
artifact's digest, so the 6 MB phar itself is not included.
