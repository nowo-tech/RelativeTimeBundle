<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\DependencyInjection;

use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Nowo\RelativeTimeBundle\Settings\ConfiguredRelativeTimeConfigProvider;
use Nowo\RelativeTimeBundle\Settings\InstanceSettingsRelativeTimeConfigProvider;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeRuntimeSettingsSection;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

use function interface_exists;

/**
 * Dependency injection extension for the Relative Time Bundle.
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
class NowoRelativeTimeExtension extends Extension
{
    /**
     * @param string $instanceSettingsInterface InstanceSettings interface to probe (tests pass another one)
     */
    public function __construct(
        private readonly string $instanceSettingsInterface = InstanceSettingsInterface::class,
    ) {
    }

    /**
     * Loads bundle services and registers configuration parameters.
     *
     * @param array<int, array<string, mixed>> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $configuration = new Configuration();
        $config        = $this->processConfiguration($configuration, $configs);

        $container->setParameter('nowo_relative_time.just_now_threshold_seconds', $config['just_now_threshold_seconds']);
        $container->setParameter('nowo_relative_time.max_unit', $config['max_unit']);
        $container->setParameter('nowo_relative_time.translation_domain', $config['translation_domain']);
        $container->setParameter('nowo_relative_time.default_locale', $config['default_locale']);
        $container->setParameter('nowo_relative_time.default_timezone', $config['default_timezone']);

        /** @var array{source: string} $runtimeSettings */
        $runtimeSettings = $config['runtime_settings'];
        $this->registerConfigProvider($container, $runtimeSettings['source'], [
            $config['just_now_threshold_seconds'],
            $config['max_unit'],
            $config['default_locale'],
            $config['default_timezone'],
        ]);
    }

    /**
     * 1.4 (REQ-RUNTIME-004): the settings port. {@see ConfiguredRelativeTimeConfigProvider} gets the raw configured
     * values (an `%env(int:…)%` placeholder is resolved by the container, never cast here); with
     * `runtime_settings.source: instance_settings` the Instance Settings provider and its `relative_time` section are
     * registered on top of it. The alias is set here, so a host alias in its own services wins.
     *
     * @param list<mixed> $configured threshold, largest unit, default locale, default timezone
     */
    private function registerConfigProvider(ContainerBuilder $container, string $source, array $configured): void
    {
        $container->setDefinition(ConfiguredRelativeTimeConfigProvider::class, new Definition(ConfiguredRelativeTimeConfigProvider::class, $configured));
        $default = ConfiguredRelativeTimeConfigProvider::class;
        if ($source === 'instance_settings') {
            if (!interface_exists($this->instanceSettingsInterface)) {
                throw new InvalidConfigurationException('nowo_relative_time.runtime_settings.source is "instance_settings", but nowo-tech/instance-settings-bundle is not installed. Install and enable it, or use source "config".');
            }
            $container->setDefinition(InstanceSettingsRelativeTimeConfigProvider::class, new Definition(InstanceSettingsRelativeTimeConfigProvider::class, [
                new Reference(InstanceSettingsInterface::class),
                new Reference(ConfiguredRelativeTimeConfigProvider::class),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]));
            $container->setDefinition(RelativeTimeRuntimeSettingsSection::class, (new Definition(RelativeTimeRuntimeSettingsSection::class))->addTag(NowoInstanceSettingsBundle::SECTION_TAG));
            $default = InstanceSettingsRelativeTimeConfigProvider::class;
        }
        $container->setAlias(RelativeTimeConfigProviderInterface::class, $default)->setPublic(true);
    }

    public function getAlias(): string
    {
        return 'nowo_relative_time';
    }
}
