<?php

declare(strict_types=1);

use GoldenMarket\SyliusMondialRelayPlugin\Menu\AdminMenuListener;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure();

    $services->load('GoldenMarket\SyliusMondialRelayPlugin\\', '../src/')
        // One call: each call of exclude() replaces the previous list.
        ->exclude([
            '../src/{DependencyInjection,Entity,Migrations,Controller,Menu}/',
            '../src/GoldenMarketSyliusMondialRelayPlugin.php',
            '../src/Api/{LabelRequest,Address,Point,Label,CountryCode,Phone,MondialRelayException,UnknownOutcomeException}.php',
            '../src/Validator/PickupPointChosen.php',
        ]);
    $services->load('GoldenMarket\SyliusMondialRelayPlugin\Controller\\', '../src/Controller/')
        ->tag('controller.service_arguments');
    // Calls to Mondial Relay, per visitor address.
    $services->set('golden_market_mondial_relay.limiter.storage', CacheStorage::class)->args([service('cache.app')]);
    $services->set('golden_market_mondial_relay.limiter', RateLimiterFactory::class)
        ->args([['id' => 'golden_market_mondial_relay', 'policy' => 'sliding_window', 'limit' => 30, 'interval' => '10 minutes'], service('golden_market_mondial_relay.limiter.storage')]);
    $services->set(AdminMenuListener::class)
        ->tag('kernel.event_listener', ['event' => 'sylius.menu.admin.main', 'method' => '__invoke']);
};
