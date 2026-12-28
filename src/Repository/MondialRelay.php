<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Repository;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Api\CountryCode;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\PickupPoint;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface as CoreShipmentInterface;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Component\Shipping\Model\ShipmentInterface;

/** What the plugin reads: its settings, and the pickup point of a shipment. */
class MondialRelay
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function settings(): Settings
    {
        return $this->entityManager->getRepository(Settings::class)->findOneBy([], ['id' => 'ASC']) ?? new Settings();
    }

    public function pickupPoint(ShipmentInterface $shipment): ?PickupPoint
    {
        return null === $shipment->getId() ? null
            : $this->entityManager->getRepository(PickupPoint::class)->findOneBy(['shipment' => $shipment]);
    }

    public function isMondialRelay(ShipmentInterface $shipment): bool
    {
        $code = $shipment->getMethod()?->getCode();

        return null !== $code && in_array($code, $this->settings()->getShippingMethodCodes(), true);
    }

    /**
     * Why no label can be bought for this shipment, null when one can. The same rule shows the form
     * and accepts it.
     */
    public function labelBlocker(CoreShipmentInterface $shipment): ?string
    {
        $order = $shipment->getOrder();

        return match (true) {
            !$order instanceof OrderInterface, OrderInterface::STATE_CART === $order->getState() => 'not_placed',
            OrderInterface::STATE_CANCELLED === $order->getState(), CoreShipmentInterface::STATE_CANCELLED === $shipment->getState() => 'cancelled',
            // Its tracking number, typed by hand or received, must not be replaced.
            CoreShipmentInterface::STATE_SHIPPED === $shipment->getState() => 'shipped',
            !$this->isMondialRelay($shipment) => 'other_method',
            null === $this->validPickupPoint($shipment) => 'no_point',
            OrderPaymentStates::STATE_PAID !== $order->getPaymentState() => 'unpaid',
            default => null,
        };
    }

    /** True when a shipment of the order goes by Mondial Relay without a usable pickup point. */
    public function isPickupPointMissing(OrderInterface $order): bool
    {
        foreach ($order->getShipments() as $shipment) {
            if ($this->isMondialRelay($shipment) && null === $this->validPickupPoint($shipment)) {
                return true;
            }
        }

        return false;
    }

    /** The point, only when it is in the country the order goes to. */
    public function validPickupPoint(CoreShipmentInterface $shipment): ?PickupPoint
    {
        $point = $this->pickupPoint($shipment);
        $country = $shipment->getOrder()?->getShippingAddress()?->getCountryCode();

        return null !== $point && null !== $country && $point->getCountry() === CountryCode::forService($country) ? $point : null;
    }
}
