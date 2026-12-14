<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Tests\Unit\Settings;

use DateTimeImmutable;
use DateTimeZone;
use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Nowo\RelativeTimeBundle\DependencyInjection\Configuration;
use Nowo\RelativeTimeBundle\DependencyInjection\NowoRelativeTimeExtension;
use Nowo\RelativeTimeBundle\Service\RelativeTimeFormatter;
use Nowo\RelativeTimeBundle\Settings\ConfiguredRelativeTimeConfigProvider;
use Nowo\RelativeTimeBundle\Settings\InstanceSettingsRelativeTimeConfigProvider;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeConfig;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeRuntimeSettingsSection;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeSettings;
use Nowo\RelativeTimeBundle\Tests\Support\MutableRelativeTimeConfigProvider;
use Nowo\RelativeTimeBundle\Tests\Support\RecordingInstanceSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Compiler\MergeExtensionConfigurationPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_filter;
use function array_keys;
use function array_map;
use function array_values;
use function explode;
use function iterator_to_array;
use function json_encode;
use function sort;
use function str_repeat;

use const JSON_THROW_ON_ERROR;

/**
 * REQ-RUNTIME-004 (1.4): the settings port, its value object, the declared settings and the Instance Settings
 * provider and section.
 */
#[CoversClass(RelativeTimeConfig::class)]
#[CoversClass(ConfiguredRelativeTimeConfigProvider::class)]
#[CoversClass(InstanceSettingsRelativeTimeConfigProvider::class)]
#[CoversClass(RelativeTimeRuntimeSettingsSection::class)]
#[CoversClass(RelativeTimeSettings::class)]
#[CoversClass(NowoRelativeTimeExtension::class)]
#[CoversClass(RelativeTimeFormatter::class)]
final class RuntimeSettingsTest extends TestCase
{
    public function testDefaultsMatchTheConfigurationDefaults(): void
    {
        $config = new RelativeTimeConfig();
        self::assertSame(10, $config->justNowThresholdSeconds);
        self::assertSame('year', $config->maxUnit);
        self::assertNull($config->defaultLocale);
        self::assertNull($config->defaultTimezone);

        $processed = (new Processor())->processConfiguration(new Configuration(), []);
        foreach (RelativeTimeSettings::SETTINGS as $setting) {
            $value = $processed;
            foreach (explode('.', $setting['config']) as $part) {
                self::assertIsArray($value);
                self::assertArrayHasKey($part, $value, $setting['config']);
                $value = $value[$part];
            }
            self::assertSame($setting['default'], $value, $setting['config']);
        }
    }

    public function testEveryValueIsValidated(): void
    {
        $low = new RelativeTimeConfig(-9);
        self::assertSame(0, $low->justNowThresholdSeconds);
        self::assertSame(31_536_000, (new RelativeTimeConfig(99_999_999_999))->justNowThresholdSeconds);

        $valid = new RelativeTimeConfig(30, 'day', 'es_ES', 'Europe/Madrid');
        self::assertSame(30, $valid->justNowThresholdSeconds);
        self::assertSame('day', $valid->maxUnit);
        self::assertSame('es_ES', $valid->defaultLocale);
        self::assertSame('Europe/Madrid', $valid->defaultTimezone);

        // Anything the formatter cannot use falls back to the safe default (an unresolved placeholder, a bad string).
        $invalid = new RelativeTimeConfig('30', 'fortnight', 'es ES/<x>', 'Mars/Olympus');
        self::assertSame(10, $invalid->justNowThresholdSeconds);
        self::assertSame('year', $invalid->maxUnit);
        self::assertNull($invalid->defaultLocale);
        self::assertNull($invalid->defaultTimezone);

        $empty = new RelativeTimeConfig(10, 'year', '', '');
        self::assertNull($empty->defaultLocale);
        self::assertNull($empty->defaultTimezone);
        self::assertFalse(RelativeTimeConfig::isLocale(str_repeat('a', 36)));
        foreach ([3, null, ['UTC']] as $notAString) {
            self::assertFalse(RelativeTimeConfig::isTimezone($this->mixed($notAString)));
            self::assertFalse(RelativeTimeConfig::isUnit($this->mixed($notAString)));
            self::assertFalse(RelativeTimeConfig::isLocale($this->mixed($notAString)));
        }
    }

    public function testConfiguredProviderServesTheConfiguration(): void
    {
        $provider = new ConfiguredRelativeTimeConfigProvider(5, 'hour', 'fr', 'UTC');
        self::assertSame(5, $provider->current()->justNowThresholdSeconds);
        self::assertSame('hour', $provider->current()->maxUnit);
        self::assertSame('fr', $provider->current()->defaultLocale);
        self::assertSame('UTC', $provider->current()->defaultTimezone);
        self::assertSame(10, (new ConfiguredRelativeTimeConfigProvider())->current()->justNowThresholdSeconds);
    }

    public function testInstanceSettingsProviderOverlaysStoredValuesOnEveryCall(): void
    {
        $settings = new RecordingInstanceSettings();
        $provider = new InstanceSettingsRelativeTimeConfigProvider($settings, new ConfiguredRelativeTimeConfigProvider(5, 'hour', 'fr', 'UTC'));

        $config = $provider->current();
        self::assertSame([5, 'hour', 'fr', 'UTC'], [$config->justNowThresholdSeconds, $config->maxUnit, $config->defaultLocale, $config->defaultTimezone], 'nothing stored: the configuration applies');

        // A value saved later applies to the next call, with no rebuild (worker mode).
        $settings->values = [
            'relative_time.just_now_threshold_seconds' => 60,
            'relative_time.max_unit'                   => 'day',
            'relative_time.default_locale'             => 'de',
            'relative_time.default_timezone'           => 'Europe/Berlin',
        ];
        $config = $provider->current();
        self::assertSame([60, 'day', 'de', 'Europe/Berlin'], [$config->justNowThresholdSeconds, $config->maxUnit, $config->defaultLocale, $config->defaultTimezone]);

        // Out of range is clamped; a value of the wrong type or one the formatter cannot use falls back to the configuration.
        $settings->values = [
            'relative_time.just_now_threshold_seconds' => -5,
            'relative_time.max_unit'                   => 'fortnight',
            'relative_time.default_locale'             => 'de DE',
            'relative_time.default_timezone'           => 'Mars/Olympus',
        ];
        $config = $provider->current();
        self::assertSame([0, 'hour', 'fr', 'UTC'], [$config->justNowThresholdSeconds, $config->maxUnit, $config->defaultLocale, $config->defaultTimezone]);

        $settings->values = ['relative_time.just_now_threshold_seconds' => 'soon'];
        self::assertSame(5, $provider->current()->justNowThresholdSeconds);
    }

    public function testOnlyRuntimeKeysAreRead(): void
    {
        $settings = new RecordingInstanceSettings(['relative_time.translation_domain' => 'other', 'relative_time.runtime_settings.source' => 'config']);
        (new InstanceSettingsRelativeTimeConfigProvider($settings, new ConfiguredRelativeTimeConfigProvider()))->current();

        $read = $settings->keys;
        sort($read);
        $expected = array_map(static fn (string $key): string => 'relative_time.' . $key, RelativeTimeSettings::runtimeKeys());
        sort($expected);
        self::assertSame($expected, $read);
        self::assertSame([], $settings->secretKeys);
    }

    public function testAStoreThatCannotBeReadFallsBackAndLogsTheClassOnly(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string|Stringable, array<mixed>}> */
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [$level, $message, $context];
            }
        };
        $settings = new RecordingInstanceSettings([], new RuntimeException('detail that must not leak'));
        $provider = new InstanceSettingsRelativeTimeConfigProvider($settings, new ConfiguredRelativeTimeConfigProvider(5, 'hour'), $logger);

        self::assertSame(5, $provider->current()->justNowThresholdSeconds);
        self::assertSame('hour', $provider->current()->maxUnit);
        self::assertSame(['exception_class' => RuntimeException::class], $logger->records[0][2]);
        self::assertStringNotContainsString('must not leak', json_encode($logger->records, JSON_THROW_ON_ERROR));

        // No logger: still falls back.
        self::assertSame(5, (new InstanceSettingsRelativeTimeConfigProvider($settings, new ConfiguredRelativeTimeConfigProvider(5)))->current()->justNowThresholdSeconds);
    }

    public function testDeclaredSettingsAndRuntimeKeys(): void
    {
        self::assertSame(RelativeTimeSettings::SETTINGS, RelativeTimeSettings::settings());
        self::assertSame(['just_now_threshold_seconds', 'max_unit', 'default_locale', 'default_timezone'], RelativeTimeSettings::runtimeKeys());
        self::assertSame([], array_keys(array_filter(RelativeTimeSettings::settings(), static fn (array $setting): bool => $setting['secret'])), 'the bundle owns no secret');
        self::assertSame(['translation_domain', 'runtime_settings.source'], array_keys(array_filter(RelativeTimeSettings::settings(), static fn (array $setting): bool => $setting['env_only'])));
    }

    public function testSectionDeclaresTheRuntimeFieldsOnly(): void
    {
        $section = new RelativeTimeRuntimeSettingsSection();
        self::assertSame('relative_time', $section->getName());
        self::assertSame('NowoRelativeTimeBundle', $section->getTranslationDomain());
        self::assertSame('settings.relative_time.label', $section->getLabel());
        self::assertSame('settings.relative_time.intro', $section->getIntro());
        self::assertSame('tabler:clock', $section->getIcon());

        $fields = iterator_to_array($section->getFields(), false);
        self::assertSame(RelativeTimeSettings::runtimeKeys(), array_map(static fn (SettingField $field): string => $field->name, $fields));
        self::assertSame(RelativeTimeConfig::UNITS, array_values($fields[1]->choices));
    }

    public function testExtensionDefaultsToTheConfiguredProvider(): void
    {
        $container = $this->loaded(['just_now_threshold_seconds' => 12, 'max_unit' => 'week', 'default_locale' => 'it', 'default_timezone' => 'UTC']);

        self::assertSame(ConfiguredRelativeTimeConfigProvider::class, (string) $container->getAlias(RelativeTimeConfigProviderInterface::class));
        self::assertTrue($container->getAlias(RelativeTimeConfigProviderInterface::class)->isPublic());
        self::assertSame([12, 'week', 'it', 'UTC'], $container->getDefinition(ConfiguredRelativeTimeConfigProvider::class)->getArguments());
        self::assertFalse($container->hasDefinition(RelativeTimeRuntimeSettingsSection::class));
        self::assertFalse($container->hasDefinition(InstanceSettingsRelativeTimeConfigProvider::class));

        $settings = $container->getDefinition(RelativeTimeFormatter::class)->getArgument('$settings');
        self::assertInstanceOf(Reference::class, $settings);
        self::assertSame(RelativeTimeConfigProviderInterface::class, (string) $settings);
    }

    public function testExtensionPassesEnvPlaceholdersThroughUncast(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new NowoRelativeTimeExtension());
        $container->loadFromExtension('nowo_relative_time', ['just_now_threshold_seconds' => '%env(int:RELATIVE_TIME_THRESHOLD)%']);
        (new MergeExtensionConfigurationPass())->process($container);

        // The env placeholder reaches the provider untouched: the container resolves it at run time (never a 0 from a cast).
        $argument = $container->getDefinition(ConfiguredRelativeTimeConfigProvider::class)->getArgument(0);
        self::assertIsString($argument);
        self::assertStringContainsString('RELATIVE_TIME_THRESHOLD', $argument);
    }

    public function testExtensionRegistersTheInstanceSettingsProviderAndSectionOnOptIn(): void
    {
        $container = $this->loaded(['runtime_settings' => ['source' => 'instance_settings']]);

        self::assertSame(InstanceSettingsRelativeTimeConfigProvider::class, (string) $container->getAlias(RelativeTimeConfigProviderInterface::class));
        $section = $container->getDefinition(RelativeTimeRuntimeSettingsSection::class);
        self::assertTrue($section->hasTag(NowoInstanceSettingsBundle::SECTION_TAG));
        self::assertSame(ConfiguredRelativeTimeConfigProvider::class, (string) $container->getDefinition(InstanceSettingsRelativeTimeConfigProvider::class)->getArgument(1));
    }

    public function testOptInWithoutInstanceSettingsFailsTheBuild(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('nowo-tech/instance-settings-bundle is not installed');
        (new NowoRelativeTimeExtension('App\\Missing\\InstanceSettingsInterface'))
            ->load([['runtime_settings' => ['source' => 'instance_settings']]], new ContainerBuilder());
    }

    public function testUnknownSourceIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [['runtime_settings' => ['source' => 'database']]]);
    }

    public function testFormatterAsksThePortOnEveryCallWithoutARebuild(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn('en');
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string => $locale . ':' . $id . ':' . ($parameters['%count%'] ?? ''),
        );
        $provider = new MutableRelativeTimeConfigProvider();
        // The constructor values are ignored once a port is given.
        $formatter = new RelativeTimeFormatter($translator, 'NowoRelativeTimeBundle', 999, 'second', 'nl', 'Asia/Tokyo', null, $provider);
        $now       = new DateTimeImmutable('2026-07-18 12:00:00', new DateTimeZone('UTC'));

        self::assertSame('en:relative_time.ago.week:2', $formatter->format($now->modify('-14 days'), null, $now));
        self::assertSame('en:relative_time.just_now:', $formatter->format($now->modify('-5 seconds'), null, $now));

        // A value saved in the store applies to the next call of the same, still-alive formatter.
        $provider->config = new RelativeTimeConfig(0, 'day', 'es', 'UTC');
        self::assertSame('es:relative_time.ago.day:14', $formatter->format($now->modify('-14 days'), null, $now));
        self::assertSame('es:relative_time.ago.second:5', $formatter->format($now->modify('-5 seconds'), null, $now));
        self::assertSame('fr:relative_time.ago.day:14', $formatter->format($now->modify('-14 days'), 'fr', $now), 'an explicit locale still wins');

        // The default timezone from the port parses naive strings: 12:00 in Madrid is 10:00 UTC (two hours ago).
        $provider->config = new RelativeTimeConfig(10, 'year', null, 'Europe/Madrid');
        self::assertSame('en:relative_time.ago.hour:2', $formatter->format('2026-07-18 12:00:00', null, $now));
        $provider->config = new RelativeTimeConfig(10, 'year', null, 'UTC');
        self::assertSame('en:relative_time.just_now:', $formatter->format('2026-07-18 12:00:00', null, $now));
    }

    private function mixed(mixed $value): mixed
    {
        return $value;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function loaded(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new NowoRelativeTimeExtension())->load([$config], $container);

        return $container;
    }
}
