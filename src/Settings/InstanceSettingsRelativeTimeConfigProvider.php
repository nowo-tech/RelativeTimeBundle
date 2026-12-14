<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * {@see RelativeTimeConfigProviderInterface} over the `relative_time` Instance Settings section
 * ({@see RelativeTimeRuntimeSettingsSection}); every field left empty, or holding a value the formatter cannot use,
 * falls back to the bundle configuration ({@see ConfiguredRelativeTimeConfigProvider}). Selected with
 * `runtime_settings.source: instance_settings`.
 *
 * Only the runtime keys of {@see RelativeTimeSettings::runtimeKeys()} are read: an env-only setting is never taken from
 * the database. Every value goes through the checks of {@see RelativeTimeConfig}.
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next call, in FPM and in worker mode. A store that cannot be read
 * never breaks a page: the bundle configuration applies and a warning without any value is logged.
 */
final readonly class InstanceSettingsRelativeTimeConfigProvider implements RelativeTimeConfigProviderInterface
{
    /**
     * @param InstanceSettingsInterface $settings Instance Settings (the `relative_time` section)
     * @param RelativeTimeConfigProviderInterface $fallback bundle configuration ({@see ConfiguredRelativeTimeConfigProvider})
     * @param LoggerInterface|null $logger warnings without any stored value
     */
    public function __construct(
        private InstanceSettingsInterface $settings,
        private RelativeTimeConfigProviderInterface $fallback,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the bundle configuration.
     */
    public function current(): RelativeTimeConfig
    {
        $fallback = $this->fallback->current();

        try {
            $maxUnit  = $this->settings->getString($this->key(RelativeTimeSettings::MAX_UNIT));
            $locale   = $this->settings->getString($this->key(RelativeTimeSettings::DEFAULT_LOCALE));
            $timezone = $this->settings->getString($this->key(RelativeTimeSettings::DEFAULT_TIMEZONE));

            return new RelativeTimeConfig(
                $this->settings->getInt($this->key(RelativeTimeSettings::JUST_NOW_THRESHOLD_SECONDS)) ?? $fallback->justNowThresholdSeconds,
                RelativeTimeConfig::isUnit($maxUnit) ? $maxUnit : $fallback->maxUnit,
                RelativeTimeConfig::isLocale($locale) ? $locale : $fallback->defaultLocale,
                RelativeTimeConfig::isTimezone($timezone) ? $timezone : $fallback->defaultTimezone,
            );
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value.
            $this->logger?->warning('Relative Time settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => $e::class]);

            return $fallback;
        }
    }

    private function key(string $field): string
    {
        return RelativeTimeSettings::SECTION . '.' . $field;
    }
}
