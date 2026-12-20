# Contributing

Thank you for helping. Issues and pull requests are welcome.

## Setup

```bash
git clone https://github.com/wilfridterry/composer-verify-policy.git
cd composer-verify-policy
composer install
```

## Checks

```bash
composer ci       # everything CI runs
composer test     # PHPUnit
composer analyse  # PHPStan, level max
composer cs       # coding style check
composer cs:fix   # fix coding style
```

## Trying the plugin

`tests/fixture-project` is a small project that installs the plugin from this checkout:

```bash
cd tests/fixture-project
composer install
composer verify-attestations
```

## Pull requests

- Keep each pull request focused on one change.
- Add or update tests for behaviour changes.
- Make sure `composer ci` passes.
- For larger changes, open an issue first so the design can be discussed. [docs/architecture.md](docs/architecture.md) describes the planned structure.
