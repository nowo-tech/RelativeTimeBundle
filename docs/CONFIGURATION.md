# Configuration

Root key: `nowo_relative_time`.

| Option | Type | Default | Description |
| ------ | ---- | ------- | ----------- |
| `just_now_threshold_seconds` | int (≥0) | `10` | Absolute difference below which the `just_now` message is used |
| `max_unit` | enum | `year` | Largest unit: `year`, `month`, `week`, `day`, `hour`, `minute`, `second` |
| `translation_domain` | string | `NowoRelativeTimeBundle` | Symfony translation domain |
| `default_locale` | string\|null | `null` | Locale when none is passed to `format()`; otherwise translator locale |
| `default_timezone` | string\|null | `null` | Timezone used when parsing date strings: any value `new \DateTimeZone()` accepts (identifier such as `Europe/Madrid`, offset such as `+02:00`, abbreviation such as `CEST`). Values PHP rejects fail at container compile time; `null` or `''` use the PHP default timezone |
| `runtime_settings.source` | enum | `config` | 1.4: where the [runtime settings](#runtime-settings-req-runtime-004) come from: `config` or `instance_settings` (env-only) |

Under FrankenPHP worker with `FRANKENPHP_RESET_KERNEL=false`, prefer setting `default_timezone` explicitly so parsing does not depend on process-level `date.timezone`. See [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).

## Example

```yaml
nowo_relative_time:
    just_now_threshold_seconds: 30
    max_unit: day
    translation_domain: NowoRelativeTimeBundle
    default_locale: es
    default_timezone: Europe/Madrid
```

## Supported locales (REQ-I18N-002)

Bundled catalogues (key parity with `en`):

`en`, `es`, `it`, `fr`, `pt`, `de`, `nl`

Validate with:

```bash
make validate-translations
```

## Runtime settings (REQ-RUNTIME-004)

Since 1.4 the four formatting settings are served by one port,
`Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface::current(): RelativeTimeConfig`. The formatter
asks it on every `format()` call, never when the container is built, so a value saved in the database applies to the
next call without a cache clear or a worker restart (FrankenPHP worker mode, no kernel reset). `RelativeTimeConfig`
validates every value: a provider is never trusted. The same list is exposed in code as
`RelativeTimeSettings::SETTINGS` / `settings()`, and `RelativeTimeSettings::runtimeKeys()` lists the keys the port
serves.

### Settings table

**Served by the port (may come from the database).** The key is the Instance Settings field of the `relative_time`
section and the `nowo_relative_time` configuration key.

| Key | Type and range | Default | Secret | Env-only | An invalid value |
| --- | --- | --- | --- | --- | --- |
| `just_now_threshold_seconds` | int, 0..31536000 s | `10` | no | no | clamped; a stored non-integer falls back to the configured value |
| `max_unit` | enum: `year`, `month`, `week`, `day`, `hour`, `minute`, `second` | `year` | no | no | falls back to the configured value |
| `default_locale` | string\|null: letters, digits, `@`, `_`, `.`, `-` (at most 35) | `null` (translator / request locale) | no | no | falls back to the configured value |
| `default_timezone` | string\|null: any value `new \DateTimeZone()` accepts | `null` (PHP default timezone) | no | no | falls back to the configured value |

**Env-only (rule 6): read when the container is built, never from the database.** The bundle owns no secret, stores
nothing and makes no outbound request.

| Key | Type | Default | Why env-only |
| --- | --- | --- | --- |
| `translation_domain` | string | `NowoRelativeTimeBundle` | wiring: the catalogue the messages are read from |
| `runtime_settings.source` | enum | `config` | selects the provider (wiring) |

### Serving them from the database

- **Do nothing**: the configuration (and the `%env()%` values in it) serves the settings, exactly as in 1.3.
- **Instance Settings** (`nowo-tech/instance-settings-bundle` `^1.25` installed and enabled):

  ```yaml
  nowo_relative_time:
      runtime_settings:
          source: instance_settings
  ```

  The `relative_time` section appears in the settings admin (7 languages). A field left empty falls back to the
  configuration; a stored value the formatter cannot use (an unknown unit, locale or timezone) falls back to the
  configuration and a threshold out of range is clamped; a store that cannot be read falls back to the configuration
  (the warning carries the exception class only). Without the bundle the build fails.
- **Your own store**: alias the port to your service (no other override is needed):

  ```yaml
  services:
      Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface: '@App\Settings\DbRelativeTimeConfigProvider'
  ```

  Return a `RelativeTimeConfig`; it validates the values again. Keep the implementation worker-safe: no memo across
  requests, or reset it on `kernel.reset`. An explicit locale passed to `format()` / the Twig filters still wins over
  `default_locale`.
