<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\DependencyInjection;

use Sylius\Bundle\CoreBundle\DependencyInjection\PrependDoctrineMigrationsTrait;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\Yaml\Yaml;

final class GoldenMarketSyliusMondialRelayExtension extends Extension implements PrependExtensionInterface
{
    use PrependDoctrineMigrationsTrait;

    public function load(array $configs, ContainerBuilder $container): void
    {
        (new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config')))->load('services.php');
    }

    public function prepend(ContainerBuilder $container): void
    {
        $this->prependDoctrineMigrations($container);

        $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => ['GoldenMarketSyliusMondialRelayPlugin' => [
            'is_bundle' => false,
            'type' => 'attribute',
            'dir' => \dirname(__DIR__) . '/Entity',
            'prefix' => 'GoldenMarket\SyliusMondialRelayPlugin\Entity',
        ]]]]);

        // The host shop has nothing to import for the plugin's blocks to show.
        /** @var array{sylius_twig_hooks: array<string, mixed>} $hooks */
        $hooks = Yaml::parseFile(\dirname(__DIR__, 2) . '/config/twig_hooks/hooks.yaml');
        $container->prependExtensionConfig('sylius_twig_hooks', $hooks['sylius_twig_hooks']);
    }

    protected function getMigrationsNamespace(): string
    {
        return 'GoldenMarket\SyliusMondialRelayPlugin\Migrations';
    }

    protected function getMigrationsDirectory(): string
    {
        return '@GoldenMarketSyliusMondialRelayPlugin/src/Migrations';
    }

    /** @return list<string> */
    protected function getNamespacesOfMigrationsExecutedBefore(): array
    {
        return ['Sylius\Bundle\CoreBundle\Migrations'];
    }
}
