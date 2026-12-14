# Upgrading

## Table of contents

- [Unreleased](#unreleased)
- [To 1.4.0](#to-140)
  - [Runtime settings (REQ-RUNTIME-004, 1.4)](#runtime-settings-req-runtime-004-14)
- [To 1.3.1](#to-131)
- [To 1.3.0](#to-130)
- [To 1.2.0](#to-120)
- [To 1.1.1](#to-111)
- [To 1.1.0](#to-110)
- [To 1.0.9](#to-109)
- [To 1.0.8](#to-108)
- [To 1.0.7](#to-107)
- [From 1.0.5 to 1.0.6](#from-105-to-106)
  - [Notable (non-breaking)](#notable-non-breaking)
- [From 1.0.4 to 1.0.5](#from-104-to-105)
- [From 1.0.3 to 1.0.4](#from-103-to-104)
- [From 1.0.2 to 1.0.3](#from-102-to-103)
- [From 1.0.1 to 1.0.2](#from-101-to-102)
- [From 1.0.0 to 1.0.1](#from-100-to-101)
- [From nothing → 1.0.0](#from-nothing--100)
  - [Install](#install)
  - [Integrator checklist](#integrator-checklist)

## Unreleased

## To 1.4.0

From **1.3.1**:

```bash
composer update nowo-tech/relative-time-bundle
```

### Runtime settings (REQ-RUNTIME-004, 1.4)

Nothing is required: without any change `just_now_threshold_seconds`, `max_unit`, `default_locale` and
`default_timezone` come from the configuration as in 1.3.

To serve them from the database, install `nowo-tech/instance-settings-bundle` `^1.25` and set:

```yaml
nowo_relative_time:
    runtime_settings:
        source: instance_settings
```

The `relative_time` section then holds the four fields; a field left empty keeps the configured value. To use your own
store, alias `Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface` to your service. Two edge cases
change: a configured `just_now_threshold_seconds` above 31536000 seconds (one year) is now clamped to that value, and a
configured `default_locale` the translator would refuse (characters other than letters, digits, `@`, `_`, `.`, `-`) is
now ignored (the request locale applies) instead of failing on every call. See
[CONFIGURATION](CONFIGURATION.md#runtime-settings-req-runtime-004).

## To 1.3.1

From **1.3.0**:

```bash
composer update nowo-tech/relative-time-bundle
```

## To 1.3.0

From **1.2.0**: minor, strictly additive, no configuration change.

```bash
composer update nowo-tech/relative-time-bundle
```

- New `Contract\RelativeTimeFormatterInterface`, aliased to `Service\RelativeTimeFormatter`. Type-hint the interface; a host can re-alias it. The class id and the Twig filters work as before.

## To 1.2.0

From **1.1.1**:

```bash
composer update nowo-tech/relative-time-bundle
```

## To 1.1.1

From **1.1.0** — default_timezone accepts every value DateTimeZone accepts (offsets, abbreviations).

```bash
composer update nowo-tech/relative-time-bundle
```

- `default_timezone` again accepts every value `new \DateTimeZone()` accepts (identifiers, offsets such as `+02:00`, abbreviations such as `CEST`). If 1.1.0 rejected your value, it works again without changes; the error message for invalid values changed.

## To 1.1.0

From **1.0.9** — framework-bundle required for the translator; default_timezone validated.

```bash
composer update nowo-tech/relative-time-bundle
```

- `symfony/framework-bundle` and `symfony/yaml` are now hard requirements (they were already needed at runtime). Standard Symfony apps are unaffected.
- `default_timezone` must be a valid timezone identifier (e.g. `Europe/Madrid`, `UTC`); invalid values now fail at container build time.

## To 1.0.9

From **1.0.8** — dependency refresh and repository maintenance.

```bash
composer update nowo-tech/relative-time-bundle
```

- No breaking changes. No application upgrade steps.

## To 1.0.8

From **1.0.7** — dependency refresh.

```bash
composer update nowo-tech/relative-time-bundle
```

- No breaking changes. No application upgrade steps.

## To 1.0.7

From **1.0.6** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/relative-time-bundle
php bin/console cache:clear
```

- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

## From 1.0.5 to 1.0.6

No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/relative-time-bundle
```

### Notable (non-breaking)

- Confirmed **100% compatible** with FrankenPHP **worker** mode when the host runs with **`FRANKENPHP_RESET_KERNEL=false`** (sticky Kernel). See [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).
- Maintainer QA: PHPStan uses `ruleset-worker-strict.neon`. Spec baseline adds **FR-WORKER-001** / **US-05**.

## From 1.0.4 to 1.0.5

Review the [CHANGELOG](CHANGELOG.md) entry. PHP **8.2+** is required.

```bash
composer update nowo-tech/relative-time-bundle
```

## From 1.0.3 to 1.0.4

No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/relative-time-bundle
```

## From 1.0.2 to 1.0.3

No breaking changes. Demos only: Hot Reload Bundle `^1.4`; Symfony 8 is the only shipped demo (Symfony 6/7 demo apps removed).

## From 1.0.1 to 1.0.2

No breaking changes to the bundle API or configuration.

- **Integrators:** No application code or config changes required. Continue requiring `nowo-tech/relative-time-bundle: ^1.0`.
- **Contributors / demos:** FrankenPHP mode is controlled by `FRANKENPHP_MODE` (`worker` default, `classic` for hot-reload). Recreate demo containers after changing it. Code of Conduct is at repository root `CODE_OF_CONDUCT.md`.

## From 1.0.0 to 1.0.1

No breaking changes to the bundle API or configuration.

- **Integrators:** No application code or config changes required.
- **Docs only:** Code of Conduct lived under `docs/CODE_OF_CONDUCT.md` in 1.0.1 (moved back to repo root in 1.0.2). Release security checklist (12.4.1) lives in [SECURITY.md](SECURITY.md).

## From nothing → 1.0.0

First public release. There is no previous Packagist version to migrate from.

### Install

```bash
composer require nowo-tech/relative-time-bundle
```

With Symfony Flex, the recipe registers the bundle and copies `config/packages/nowo_relative_time.yaml`.

### Integrator checklist

1. Ensure `symfony/translation` is enabled (`framework.translator`).
2. Review defaults in [Configuration](CONFIGURATION.md) (`just_now_threshold_seconds`, `max_unit`, locale/timezone).
3. Use the service or Twig helpers as in [Usage](USAGE.md).
4. Optionally override strings under `translations/NowoRelativeTimeBundle.<locale>.yaml` (REQ-I18N-001).
