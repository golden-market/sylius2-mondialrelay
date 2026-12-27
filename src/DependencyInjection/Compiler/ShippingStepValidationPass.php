<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** Adds the plugin's validation group to the checkout's shipping step, keeping those of the shop. */
final class ShippingStepValidationPass implements CompilerPassInterface
{
    public const GROUP = 'golden_market_mondial_relay_shipping';

    private const PARAMETER = 'sylius.form.type.checkout_select_shipping.validation_groups';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(self::PARAMETER)) {
            return;
        }
        /** @var list<string> $groups */
        $groups = $container->getParameter(self::PARAMETER);
        $container->setParameter(self::PARAMETER, array_values(array_unique([...$groups, self::GROUP])));
    }
}
