<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Settings;

/**
 * Declared settings of the bundle (1.4, REQ-RUNTIME-004 rule 5), the same list as the table in docs/CONFIGURATION.md.
 *
 * - `source: port`: runtime settings served by {@see RelativeTimeConfigProviderInterface}; they may come from the
 *   database (`env_only` false). `key` is the Instance Settings field name (section {@see self::SECTION}).
 * - `source: config`: env-only settings (`env_only` true): compile-time wiring, read from the bundle configuration when
 *   the container is built and never from the database.
 *
 * `config` is the `nowo_relative_time` configuration path. The bundle owns no secret and makes no outbound request.
 */
final class RelativeTimeSettings
{
    /** Instance Settings section name of the runtime settings (key prefix `relative_time.`). */
    public const SECTION = 'relative_time';

    public const JUST_NOW_THRESHOLD_SECONDS = 'just_now_threshold_seconds';

    public const MAX_UNIT = 'max_unit';

    public const DEFAULT_LOCALE = 'default_locale';

    public const DEFAULT_TIMEZONE = 'default_timezone';

    /** {@see self::SETTINGS} `source` of the settings served by {@see RelativeTimeConfigProviderInterface}. */
    public const SOURCE_PORT = 'port';

    /** {@see self::SETTINGS} `source` of the env-only settings. */
    public const SOURCE_CONFIG = 'config';

    /**
     * The env-style settings of the `nowo_relative_time` configuration: type, default, secret, env_only, source and
     * configuration path.
     *
     * @var array<string, array{type: string, default: bool|int|string|null, secret: bool, env_only: bool, source: string, config: string}>
     */
    public const SETTINGS = [
        // Runtime settings (REQ-RUNTIME-004): from the bundle configuration or, when the host opts in, the database.
        self::JUST_NOW_THRESHOLD_SECONDS => ['type' => 'int', 'default' => RelativeTimeConfig::DEFAULT_THRESHOLD, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'just_now_threshold_seconds'],
        self::MAX_UNIT                   => ['type' => 'string', 'default' => RelativeTimeConfig::DEFAULT_MAX_UNIT, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'max_unit'],
        self::DEFAULT_LOCALE             => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'default_locale'],
        self::DEFAULT_TIMEZONE           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'default_timezone'],

        // Env-only (rule 6): wiring.
        'translation_domain'      => ['type' => 'string', 'default' => 'NowoRelativeTimeBundle', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'translation_domain'],
        'runtime_settings.source' => ['type' => 'string', 'default' => 'config', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'runtime_settings.source'],
    ];

    /**
     * Every declared setting.
     *
     * @return array<string, array{type: string, default: bool|int|string|null, secret: bool, env_only: bool, source: string, config: string}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys (Instance Settings field names) of the settings the port serves.
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        $keys = [];
        foreach (self::SETTINGS as $key => $setting) {
            if ($setting['source'] === self::SOURCE_PORT) {
                $keys[] = $key;
            }
        }

        return $keys;
    }
}
