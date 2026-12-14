# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## Table of contents

- [[Unreleased]](#unreleased)
- [[1.4.0] - 2026-12-14](#140---2026-12-14)
- [[1.3.1] - 2026-12-13](#131---2026-12-13)
- [[1.3.0] - 2026-11-13](#130---2026-11-13)
- [[1.2.0] - 2026-10-22](#120---2026-10-22)
- [[1.1.1] - 2026-10-13](#111---2026-10-13)
- [[1.1.0] - 2026-10-13](#110---2026-10-13)
- [[1.0.9] - 2026-10-13](#109---2026-10-13)
- [[1.0.8] - 2026-10-09](#108---2026-10-09)
- [[1.0.7] - 2026-09-27](#107---2026-09-27)
- [[1.0.6] - 2026-09-25](#106---2026-09-25)
- [[1.0.5] - 2026-08-24](#105---2026-08-24)
- [[1.0.4] - 2026-08-19](#104---2026-08-19)
- [[1.0.3] - 2026-08-18](#103---2026-08-18)
- [[1.0.2] - 2026-08-03](#102---2026-08-03)
- [[1.0.1] - 2026-07-18](#101---2026-07-18)
- [[1.0.0] - 2026-07-18](#100---2026-07-18)

## [Unreleased]

## [1.4.0] - 2026-12-14

### Added

- Runtime settings through a provider port (REQ-RUNTIME-004): `Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface::current(): RelativeTimeConfig`
  serves `just_now_threshold_seconds`, `max_unit`, `default_locale` and `default_timezone`. The formatter asks it on
  every `format()` call, so a value saved in the database applies to the next call without a cache clear or a worker
  restart. `RelativeTimeConfig` clamps the threshold to 0..31536000 seconds and replaces an unknown unit, locale or
  timezone with the default.
- `ConfiguredRelativeTimeConfigProvider` (default: the bundle configuration, the 1.3 behaviour) and, with the new
  env-only `runtime_settings.source: instance_settings`, `InstanceSettingsRelativeTimeConfigProvider` and the
  `relative_time` Instance Settings section (7 languages). A host can alias the port to its own provider instead.
- `RelativeTimeSettings::SETTINGS` / `settings()` / `runtimeKeys()`: the env-style settings with their type, default,
  secret flag and env-only flag; docs/CONFIGURATION.md has the full table, every configuration key included.
- `conflict` with `nowo-tech/instance-settings-bundle` < 1.25 and a `suggest` entry for it.
- `RelativeTimeFormatter` takes an optional trailing `?RelativeTimeConfigProviderInterface $settings` constructor
  argument; without it the constructor values apply as before (no BC break).

[1.4.0]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.4.0

## [1.3.1] - 2026-12-13

### Changed

- PHP 8.6 and Symfony 8.2 support in CI (both stable, no allowed failures): `composer.json` allows PHP below 8.7 (was below 8.6) and a forward-compatibility workflow runs the suite on PHP 8.6 and on Symfony 8.2.
- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60); the demo's own header is gone and the page uses the shell page header and section cards. The demo gains a minimal Playwright e2e (`make test-e2e`). Demo only, no bundle change.
- Spec Kit: `specs/001-baseline/code-inventory.md` maps `Contract/RelativeTimeFormatterInterface` (14/14 artifacts) (REQ-SPECKIT-001/003)
- Demo: `symfony/debug-bundle` in the Symfony 8 demo dev stack (REQ-DEMO-001)
- Demo: Symfony 8.2.

[1.3.1]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.3.1

## [1.3.0] - 2026-11-13

### Added

- `Contract\RelativeTimeFormatterInterface` (`format()`, `ago()`), implemented by `RelativeTimeFormatter` and aliased in the container; the Twig extension type-hints it (REQ-ARCH-001 rule 1).
- `docs/USAGE.md`: "Standard Symfony and DDD hosts" section.

### Tests

- Tests: kept-alive worker test `WorkerKeptAliveKernelTest` (one kernel or one kept set of services, never reset, 1,200 alternating iterations, memory bound) and `docs/FRANKENPHP-WORKER-AUDIT.md` refreshed for v1.2.0; no runtime change.

### Changed

- Demo uses the UiKit base style (REQ-DEMO-014)
- Dependencies: Symfony security release 2026-11-04 (7.4.23 / 8.1.11) in the dev lock.
- `default_timezone`: documented that backward-compatible aliases such as `Europe/Kiev` validate only where the host's timezone database ships them (PHP builds on system tzdata drop them without `tzdata-legacy`, e.g. the ubuntu-26.04 runner image). Validation still matches what the formatter can construct at runtime; use canonical identifiers such as `Europe/Kyiv`. Tests no longer assume the legacy alias exists.

[1.3.0]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.3.0

## [1.2.0] - 2026-10-22

PSR-20 clock for the default reference time, CI PHPStan and coverage gates, release-check chain, dependency refresh. See [UPGRADING](UPGRADING.md#to-120).

### Added

- `RelativeTimeFormatter` accepts an optional `Psr\Clock\ClockInterface` (wired to the `clock` service when available) as the default "now"; `psr/clock` is required (REQ-DI-001 / REQ-CS-007).

### Changed

- `release-check` runs sequentially from `ensure-up`, adds `check-open-prs` and a failing 100% `coverage-check` (REQ-MAKE-002 / REQ-TEST-003); new `demo-smoke` target and workflow (REQ-TEST-011).
- CI: new `phpstan` job and a 100% line-coverage gate in the coverage cell (REQ-CS-006 / REQ-TEST-003).
- Rector targets PHP 8.2 (REQ-CS-003); tests use `#[CoversClass]` / `#[DataProvider]` (REQ-TEST-010); the Twig extension relies on autoconfigure (REQ-SF-003).
- Demo healthcheck falls back to the `.env.example` port (8008) and follows redirects.

### Fixed

- `.scripts/check-no-cursor-coauthor.sh` also runs inside git worktrees (`.git` file instead of directory).

### Changed

- Dependencies refreshed (Composer and pnpm/npm lock files of the bundle and its demos, campaign 2026-10-19).
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` (REQ-CS-001).
- Documentation: wave-1 REQ compliance — README documentation list order (PSR under Additional documentation) and canonical FrankenPHP claim line, CONTRIBUTING Cursor Agent settings and post-release-commit trailer check, canonical bug-report template, doc TOCs.

[1.2.0]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.2.0

## [1.1.1] - 2026-10-13

### Fixed

- `default_timezone` validation (added in 1.1.0) only accepted `DateTimeZone::listIdentifiers()` names and rejected values PHP accepts and that worked before 1.1.0, such as UTC offsets (`+02:00`) and abbreviations (`CEST`). It now validates by constructing `new \DateTimeZone($value)`, so only what PHP itself rejects fails at container build time. `null` and `''` still mean the PHP default timezone.

[1.1.1]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.1.1

## [1.1.0] - 2026-10-13

### Fixed

- `default_timezone` is validated against `DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC)`: a typo now fails at container build time instead of throwing on the first `format()` call. `null` and `''` still mean the PHP default timezone.

### Changed

- `symfony/framework-bundle` and `symfony/yaml` moved from `require-dev` to `require`. The formatter depends on the `@translator` service and FrameworkBundle loads the bundle catalogues; the extension and the catalogues are YAML. Previously an app without FrameworkBundle failed at container compile time with a missing `translator` service.

[1.1.0]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.1.0

## [1.0.9] - 2026-10-13

### Changed

- Development: `composer.json` pins `config.platform.php` to 8.2.0 so the committed lock stays installable on the minimum PHP; CI overrides the platform per matrix cell.

[1.0.9]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.9

## [1.0.8] - 2026-10-09

### Dependencies

- `igor-php/igor-php` require-dev constraint bumped to `^0.10.0`; Dependabot bumps for `twig/twig` 3.30.0, PHPStan and `nowo-tech/phpstan-frankenphp`.
- Dev lock refreshed: Symfony 7.4.20, PHPStan 2.3.1, `phpstan/phpstan-symfony` 2.1.0, Rector 2.7.0, `nowo-tech/phpstan-frankenphp` 1.2.3.
- Demo `symfony8`: Symfony 8.1.8, Twig 3.30.0.

[1.0.8]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.8

## [1.0.7] - 2026-09-27

### Added

- **REQ-CS-008:** `igor-php/igor-php` (require-dev only), root `igor.json`, Composer/`Makefile` `igor` target, and `release-check` wiring for FrankenPHP worker-state audit.

### Changed

- **Worker safety (Igor):** justified `// @igor-ignore` annotations and/or `ResetInterface` / request-scoped fixes so `make igor` passes on package `src/`.

[1.0.7]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.7

## [1.0.6] - 2026-09-25

### Added

- FrankenPHP worker audit for sticky Kernel (`FRANKENPHP_RESET_KERNEL=false`): [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md) — **100% compatible** under Scenario B; no remediations required.
- Spec **FR-WORKER-001** / **US-05** documenting worker + long-lived kernel guarantees.
- Unit regression `testSharedInstanceDoesNotLeakLocaleAcrossConsecutiveCalls` (shared formatter, no kernel reset).

### Changed

- PHPStan now uses `nowo-tech/phpstan-frankenphp` `ruleset-worker-strict.neon` (includes worker rules).
- Docs: README / UPGRADING / RELEASE / baseline spec and code inventory updated for the worker audit.
- Dev lockfiles refreshed via `composer-sync` / demo path reference (release-check).

### Notes

- **No API or configuration changes** for integrators. Continue requiring `nowo-tech/relative-time-bundle: ^1.0`.

[1.0.6]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.6

## [1.0.5] - 2026-08-24

### Changed

- Raise minimum PHP to **8.2** and sync README badge (REQ-SF-001).
- **Makefile:** detect Docker Compose V2 (REQ-MAKE-010).
- **QA:** add `phpstan-frankenphp` extension (REQ-CS-005).
- **README:** FrankenPHP-friendly worker-mode banner (REQ-DOCS-017).
- **Docs:** PHP-FIG PSR evaluation (REQ-CS-007).

### Notes

- **No API or configuration changes** for integrators unless noted above.

[1.0.5]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.5

## [1.0.4] - 2026-08-19

### Security

- **CI:** run `composer audit --locked` after dependency install (REQ-SEC / P3).

[1.0.4]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.4

## [1.0.3] - 2026-08-18

### Changed

- **Demos:** pin `nowo-tech/hot-reload-bundle` to `^1.4` with FrankenPHP Mercure/`hot_reload` (`dev`/`test` only).
- **Demos:** Symfony 8 only; Symfony 6/7 demo apps removed.

[1.0.3]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.3

## [1.0.2] - 2026-08-03

### Changed

- Demos: FrankenPHP mode via `FRANKENPHP_MODE` (`worker` default / `classic`) and shared `docker/entrypoint.sh` (REQ-DEMO-010); no longer toggled by `APP_ENV`.
- Makefile soft-includes for optional monorepo `update-deps` helpers (REQ-MAKE-009).
- Demo aggregate `release-check` delegates to each demo’s `release-check` target; `ensure-up` creates `.env` from `.env.example` when missing.
- Code of Conduct moved to repository root `CODE_OF_CONDUCT.md` (README / CONTRIBUTING links updated).
- Docs: README structure, DEMO-FRANKENPHP (`FRANKENPHP_MODE`), SECURITY AI audit (REQ-SEC-004), TOC sections on maintainer docs.
- Dev dependencies: `rector/rector` 2.6.0 and Symfony 7.4.15 lock bumps from `composer-sync`.

### Notes

- **No API or configuration changes** for integrators. Continue requiring `nowo-tech/relative-time-bundle: ^1.0`.

[1.0.2]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.2

## [1.0.1] - 2026-07-18

### Changed

- REQ compliance: root only `README.md` (Code of Conduct moved to `docs/`); README Documentation order per REQ-DOCS-002; coverage section uses ~100%; `docs/SECURITY.md` adds Release security checklist (12.4.1); expanded Spec-driven development / Engram cross-links.

[1.0.1]: https://github.com/nowo-tech/RelativeTimeBundle/compare/v1.0.0...v1.0.1

## [1.0.0] - 2026-07-18

### Added

- Initial public release of **Relative Time Bundle** (`nowo-tech/relative-time-bundle`).
- **`RelativeTimeFormatter`**: format `DateTimeInterface`, UNIX timestamps, or date strings as localized past/future relative time (`just now`, `5 minutes ago`, `in 2 hours`, …).
- **Twig** filters and functions: `relative_time`, `ago` (optional locale and reference `now`).
- **i18n** catalogues (domain `NowoRelativeTimeBundle`) with key parity for `en`, `es`, `it`, `fr`, `pt`, `de`, `nl`.
- **Configuration** (`nowo_relative_time`): `just_now_threshold_seconds`, `max_unit`, `translation_domain`, `default_locale`, `default_timezone`.
- Symfony Flex recipe, demos for Symfony 7.4 and 8.1 (FrankenPHP), Spec Kit baseline, and Nowo maintainer tooling (CI, `make release-check`, `validate-translations`).

[Unreleased]: https://github.com/nowo-tech/RelativeTimeBundle/compare/v1.4.0...HEAD
[1.0.0]: https://github.com/nowo-tech/RelativeTimeBundle/releases/tag/v1.0.0
