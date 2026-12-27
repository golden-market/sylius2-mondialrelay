<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Sylius\Bundle\ResourceBundle\Event\ResourceControllerEvent;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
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
        #[Autowire(service: 'sylius.order_processing.order_processor')]
        private readonly OrderProcessorInterface $orderProcessor,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(ResourceControllerEvent $event): void
    {
        $order = $event->getSubject();
        if (!$order instanceof OrderInterface || !$this->mondialRelay->isPickupPointMissing($order)) {
            return;
        }
        // The chosen method is saved, so that the step comes back with it and its picker.
        $this->orderProcessor->process($order);
        $this->entityManager->flush();
        $event->stop('golden_market_mondial_relay.pickup_point.required', ResourceControllerEvent::TYPE_ERROR);
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('sylius_shop_checkout_select_shipping')));
    }
}
