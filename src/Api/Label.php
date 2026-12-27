<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

/** A shipment created at Mondial Relay. The address of the label may be missing. */
final class Label
{
    /** @param list<string> $warnings "code message" as the service sends them */
    public function __construct(
        public readonly string $shipmentNumber,
        public readonly string $url,
        public readonly array $warnings = [],
    ) {
    }

    /** Status 10025: the service says it ignored the delivery place. */
    public function ignoredTheDeliveryPlace(): bool
    {
        foreach ($this->warnings as $warning) {
            if (str_starts_with($warning, '10025')) {
                return true;
            }
        }

        return false;
    }
}
