<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

final class LabelRequest
{
    public function __construct(
        public readonly string $orderNumber,
        public readonly int $weightInGrams,
        public readonly string $pickupPointCountry,
        public readonly string $pickupPointNumber,
        public readonly Address $sender,
        public readonly Address $recipient,
    ) {
    }
}
