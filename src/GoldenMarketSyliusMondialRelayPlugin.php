<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin;

use GoldenMarket\SyliusMondialRelayPlugin\DependencyInjection\Compiler\ShippingStepValidationPass;
use Sylius\Bundle\CoreBundle\Application\SyliusPluginTrait;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class GoldenMarketSyliusMondialRelayPlugin extends Bundle
{
    use SyliusPluginTrait;

    public function build(ContainerBuilder $container): void
    {
        // Before the parameter is injected into the form type.
        $container->addCompilerPass(new ShippingStepValidationPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 100);
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
