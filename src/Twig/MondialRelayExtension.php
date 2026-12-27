<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Twig;

use GoldenMarket\SyliusMondialRelayPlugin\Entity\PickupPoint;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Sylius\Component\Core\Model\ShipmentInterface as CoreShipmentInterface;
use Sylius\Component\Shipping\Model\ShipmentInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class MondialRelayExtension extends AbstractExtension
{
    public function __construct(private readonly MondialRelay $mondialRelay)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('golden_market_mondial_relay_settings', fn (): Settings => $this->mondialRelay->settings()),
            new TwigFunction('golden_market_mondial_relay_point', fn (ShipmentInterface $shipment): ?PickupPoint => $this->mondialRelay->pickupPoint($shipment)),
            new TwigFunction('golden_market_mondial_relay_label_blocker', fn (CoreShipmentInterface $shipment): ?string => $this->mondialRelay->labelBlocker($shipment)),
            new TwigFunction('golden_market_mondial_relay_is_used', fn (ShipmentInterface $shipment): bool => $this->mondialRelay->isMondialRelay($shipment)),
        ];
    }
}
