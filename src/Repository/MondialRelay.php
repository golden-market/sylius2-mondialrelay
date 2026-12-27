<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Repository;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\PickupPoint;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface as CoreShipmentInterface;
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

        return null !== $point && $point->getCountry() === $country ? $point : null;
    }
}
