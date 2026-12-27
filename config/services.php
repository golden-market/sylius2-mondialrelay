<?php

declare(strict_types=1);

use GoldenMarket\SyliusMondialRelayPlugin\Menu\AdminMenuListener;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure();

    $services->load('GoldenMarket\SyliusMondialRelayPlugin\\', '../src/')
        ->exclude('../src/{DependencyInjection,Entity,Migrations,Controller,Menu}/')
        ->exclude('../src/GoldenMarketSyliusMondialRelayPlugin.php')
        ->exclude('../src/Api/{LabelRequest,Address,Point,Label,MondialRelayException}.php')
        ->exclude('../src/Validator/PickupPointChosen.php');
    $services->load('GoldenMarket\SyliusMondialRelayPlugin\Controller\\', '../src/Controller/')
        ->tag('controller.service_arguments');
    $services->set(AdminMenuListener::class)
        ->tag('kernel.event_listener', ['event' => 'sylius.menu.admin.main', 'method' => '__invoke']);
};
