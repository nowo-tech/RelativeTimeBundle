<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Settings;

/**
 * {@see RelativeTimeConfigProviderInterface} that reads only the bundle configuration (and the `%env()%` values in it):
 * the 1.3 behaviour, and the default unless the host opts in to `runtime_settings.source: instance_settings` or aliases
 * the port to its own provider.
 *
 * The values are fixed for the process (they come from env and YAML), so the provider builds its settings once.
 * Immutable and stateless: worker-safe.
 */
final readonly class ConfiguredRelativeTimeConfigProvider implements RelativeTimeConfigProviderInterface
{
    private RelativeTimeConfig $config;

    /**
     * @param mixed $justNowThresholdSeconds `just_now_threshold_seconds` (raw: an `%env(int:…)%` value is resolved by the container)
     * @param mixed $maxUnit `max_unit`
     * @param mixed $defaultLocale `default_locale`
     * @param mixed $defaultTimezone `default_timezone`
     */
    public function __construct(
        mixed $justNowThresholdSeconds = RelativeTimeConfig::DEFAULT_THRESHOLD,
        mixed $maxUnit = RelativeTimeConfig::DEFAULT_MAX_UNIT,
        mixed $defaultLocale = null,
        mixed $defaultTimezone = null,
    ) {
        $this->config = new RelativeTimeConfig($justNowThresholdSeconds, $maxUnit, $defaultLocale, $defaultTimezone);
    }

    /**
     * The configured settings.
     */
    public function current(): RelativeTimeConfig
    {
        return $this->config;
    }
}
