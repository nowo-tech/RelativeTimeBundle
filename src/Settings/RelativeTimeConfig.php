<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Settings;

use DateTimeZone;
use Exception;

use function in_array;
use function is_int;
use function is_string;
use function max;
use function min;
use function preg_match;
use function strlen;

/**
 * Effective runtime settings of the formatter (1.4, REQ-RUNTIME-004). Immutable; validates every value it gets, so a
 * provider is never trusted.
 *
 * - `justNowThresholdSeconds`: clamped to {@see self::MIN_THRESHOLD}..{@see self::MAX_THRESHOLD}; a value that is not
 *   an integer becomes {@see self::DEFAULT_THRESHOLD}.
 * - `maxUnit`: one of {@see self::UNITS}; anything else becomes {@see self::DEFAULT_MAX_UNIT}.
 * - `defaultLocale`: a locale Symfony's translator accepts; anything else (or empty) becomes null (the translator or
 *   request locale).
 * - `defaultTimezone`: a timezone `new DateTimeZone()` accepts; anything else (or empty) becomes null (the PHP default
 *   timezone).
 */
final readonly class RelativeTimeConfig
{
    /** @var list<string> */
    public const UNITS = ['year', 'month', 'week', 'day', 'hour', 'minute', 'second'];

    public const DEFAULT_THRESHOLD = 10;

    public const DEFAULT_MAX_UNIT = 'year';

    public const MIN_THRESHOLD = 0;

    /** One year (the largest unit). */
    public const MAX_THRESHOLD = 31_536_000;

    /** Longest locale accepted (an ICU locale id is far shorter). */
    public const MAX_LOCALE_LENGTH = 35;

    /** Absolute difference (seconds) below which "just now" is used. */
    public int $justNowThresholdSeconds;

    /** Largest unit used when formatting. */
    public string $maxUnit;

    /** Locale used when format() gets none; null = the translator (request) locale. */
    public ?string $defaultLocale;

    /** Timezone used to parse date strings and timestamps; null = the PHP default timezone. */
    public ?string $defaultTimezone;

    /**
     * @param mixed $justNowThresholdSeconds `just_now_threshold_seconds`
     * @param mixed $maxUnit `max_unit`
     * @param mixed $defaultLocale `default_locale`
     * @param mixed $defaultTimezone `default_timezone`
     */
    public function __construct(
        mixed $justNowThresholdSeconds = self::DEFAULT_THRESHOLD,
        mixed $maxUnit = self::DEFAULT_MAX_UNIT,
        mixed $defaultLocale = null,
        mixed $defaultTimezone = null,
    ) {
        $this->justNowThresholdSeconds = is_int($justNowThresholdSeconds)
            ? max(self::MIN_THRESHOLD, min(self::MAX_THRESHOLD, $justNowThresholdSeconds))
            : self::DEFAULT_THRESHOLD;
        $this->maxUnit         = self::isUnit($maxUnit) ? $maxUnit : self::DEFAULT_MAX_UNIT;
        $this->defaultLocale   = self::isLocale($defaultLocale) ? $defaultLocale : null;
        $this->defaultTimezone = self::isTimezone($defaultTimezone) ? $defaultTimezone : null;
    }

    /**
     * Whether the value is one of {@see self::UNITS}.
     *
     * @phpstan-assert-if-true string $value
     */
    public static function isUnit(mixed $value): bool
    {
        return is_string($value) && in_array($value, self::UNITS, true);
    }

    /**
     * Whether the value is a non-empty locale Symfony's translator accepts (letters, digits, `@`, `_`, `.`, `-`).
     *
     * @phpstan-assert-if-true non-empty-string $value
     */
    public static function isLocale(mixed $value): bool
    {
        return is_string($value)
            && $value !== ''
            && strlen($value) <= self::MAX_LOCALE_LENGTH
            && preg_match('/^[a-z0-9@_.\-]+$/i', $value) === 1;
    }

    /**
     * Whether the value is a non-empty timezone `new DateTimeZone()` accepts on this host.
     *
     * @phpstan-assert-if-true non-empty-string $value
     */
    public static function isTimezone(mixed $value): bool
    {
        if (!is_string($value) || $value === '') {
            return false;
        }

        try {
            new DateTimeZone($value);
        } catch (Exception) {
            return false;
        }

        return true;
    }
}
