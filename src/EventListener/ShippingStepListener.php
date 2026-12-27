<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\EventListener;

use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Sylius\Bundle\ResourceBundle\Event\ResourceControllerEvent;
use Sylius\Component\Core\Model\OrderInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Keeps the customer on the shipping step until a pickup point is chosen. The checkout form is redrawn
 * without its errors, so the message is a flash; the last step is guarded by a validation constraint.
 */
#[AsEventListener(event: 'sylius.order.pre_select_shipping')]
final class ShippingStepListener
{
    public function __construct(
        private readonly MondialRelay $mondialRelay,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(ResourceControllerEvent $event): void
    {
        $order = $event->getSubject();
        if (!$order instanceof OrderInterface || !$this->mondialRelay->isPickupPointMissing($order)) {
            return;
        }
        $event->stop('golden_market_mondial_relay.pickup_point.required', ResourceControllerEvent::TYPE_ERROR);
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('sylius_shop_checkout_select_shipping')));
    }
}
