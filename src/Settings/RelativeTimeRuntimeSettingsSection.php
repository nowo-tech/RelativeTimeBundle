<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Settings;

use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Timezone;

/**
 * The `relative_time` Instance Settings section (1.4, REQ-RUNTIME-004): the runtime settings of
 * {@see RelativeTimeSettings} that may come from the database. Registered only with
 * `runtime_settings.source: instance_settings`. Every field left empty falls back to the bundle configuration
 * ({@see InstanceSettingsRelativeTimeConfigProvider}). The constraints match the checks of {@see RelativeTimeConfig}.
 */
final class RelativeTimeRuntimeSettingsSection extends AbstractSettingsSection
{
    public const TRANSLATION_DOMAIN = 'NowoRelativeTimeBundle';

    /**
     * `relative_time`.
     */
    public function getName(): string
    {
        return RelativeTimeSettings::SECTION;
    }

    /**
     * Title key.
     */
    public function getLabel(): string
    {
        return 'settings.relative_time.label';
    }

    /**
     * `NowoRelativeTimeBundle`.
     */
    public function getTranslationDomain(): string
    {
        return self::TRANSLATION_DOMAIN;
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'settings.relative_time.intro';
    }

    /**
     * UiKit icon.
     */
    public function getIcon(): string
    {
        return 'tabler:clock';
    }

    /**
     * Fields in form order.
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        yield SettingField::int(RelativeTimeSettings::JUST_NOW_THRESHOLD_SECONDS, null, 'settings.relative_time.just_now_threshold_seconds', constraints: [new Range(min: RelativeTimeConfig::MIN_THRESHOLD, max: RelativeTimeConfig::MAX_THRESHOLD)]);

        $units = [];
        foreach (RelativeTimeConfig::UNITS as $unit) {
            $units['settings.relative_time.unit.' . $unit] = $unit;
        }
        yield SettingField::choice(RelativeTimeSettings::MAX_UNIT, $units, null, 'settings.relative_time.max_unit');
        yield SettingField::string(RelativeTimeSettings::DEFAULT_LOCALE, null, 'settings.relative_time.default_locale', constraints: [new Length(max: RelativeTimeConfig::MAX_LOCALE_LENGTH), new Regex('/^[a-z0-9@_.\-]+$/i')]);
        yield SettingField::string(RelativeTimeSettings::DEFAULT_TIMEZONE, null, 'settings.relative_time.default_timezone', constraints: [new Timezone()]);
    }
}
