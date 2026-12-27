<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Menu;

use Sylius\Bundle\UiBundle\Menu\Event\MenuBuilderEvent;

final class AdminMenuListener
{
    public function __invoke(MenuBuilderEvent $event): void
    {
        $event->getMenu()->getChild('configuration')
            ?->addChild('golden_market_mondial_relay', ['route' => 'golden_market_mondial_relay_admin_settings'])
            ->setLabel('golden_market_mondial_relay.ui.title')
            ->setLabelAttribute('icon', 'tabler:truck-delivery');
    }
}
