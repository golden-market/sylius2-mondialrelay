<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

final class Label
{
    public function __construct(
        public readonly string $shipmentNumber,
        public readonly string $url,
    ) {
    }
}
