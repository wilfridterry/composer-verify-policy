# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Composer plugin skeleton with the `verify-attestations` command, which lists locked packages and their dist artifacts.
- `--no-dev` option to skip `require-dev` packages.
- Validated reading of `composer.lock` into typed value objects.
