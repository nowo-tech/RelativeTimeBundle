# Code inventory — 100% traceability

**Baseline spec**: [`spec.md`](spec.md)  
**Package**: `nowo-tech/relative-time-bundle`  
**Last audited**: 2026-12-30 (1.4.0; `git ls-files src` → 20)

This file proves that **every production source artifact** under `src/` is referenced by the baseline specification. PHPUnit under `tests/` is out of scope unless promoted in the spec.

## PHP classes (`src/**/*.php`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `NowoRelativeTimeBundle.php` | Bundle entry | FR-BUNDLE-001 |
| `DependencyInjection/Configuration.php` | Config tree | FR-CFG-001 |
| `DependencyInjection/NowoRelativeTimeExtension.php` | DI extension + parameters | FR-CFG-002 |
| `Contract/RelativeTimeFormatterInterface.php` | Formatter port (REQ-ARCH-001); type-hint target for hosts | FR-FMT-001 |
| `Service/RelativeTimeFormatter.php` | Relative formatting engine; worker-safe (`readonly`) | FR-FMT-001, FR-FMT-002, FR-FMT-003, FR-WORKER-001 |
| `Twig/RelativeTimeTwigExtension.php` | Twig API; worker-safe (`readonly`) | FR-TWIG-001, FR-WORKER-001 |
| `Settings/RelativeTimeConfigProviderInterface.php` | Runtime settings port (`current(): RelativeTimeConfig`) | FR-RUNTIME-001 |
| `Settings/RelativeTimeConfig.php` | Validated per-call config value object (threshold, max unit, locale, timezone) | FR-RUNTIME-001, FR-RUNTIME-002 |
| `Settings/RelativeTimeSettings.php` | Setting keys, types, defaults, runtime key list, source constants | FR-RUNTIME-002 |
| `Settings/ConfiguredRelativeTimeConfigProvider.php` | Default provider reading the bundle configuration | FR-RUNTIME-003 |
| `Settings/InstanceSettingsRelativeTimeConfigProvider.php` | Optional provider reading instance settings, falls back to config | FR-RUNTIME-003 |
| `Settings/RelativeTimeRuntimeSettingsSection.php` | Admin settings section (fields, labels, translation domain) | FR-RUNTIME-004 |

## Symfony config (`src/Resources/config/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/config/services.yaml` | Formatter + Twig wiring | FR-DI-001 |

## Translations (`src/Resources/translations/`)

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/translations/NowoRelativeTimeBundle.en.yaml` | Reference catalogue | FR-I18N-001 |
| `Resources/translations/NowoRelativeTimeBundle.es.yaml` | Locale parity | FR-I18N-001 |
| `Resources/translations/NowoRelativeTimeBundle.it.yaml` | Locale parity | FR-I18N-001 |
| `Resources/translations/NowoRelativeTimeBundle.fr.yaml` | Locale parity | FR-I18N-001 |
| `Resources/translations/NowoRelativeTimeBundle.pt.yaml` | Locale parity | FR-I18N-001 |
| `Resources/translations/NowoRelativeTimeBundle.de.yaml` | Locale parity | FR-I18N-001 |
| `Resources/translations/NowoRelativeTimeBundle.nl.yaml` | Locale parity | FR-I18N-001 |

## Coverage summary

| Category | Files | Mapped |
| --- | ---: | ---: |
| PHP classes | 12 | 12 |
| YAML config | 1 | 1 |
| Translation catalogues | 7 | 7 |
| **Total `src/` artifacts** | **20** | **20** |
