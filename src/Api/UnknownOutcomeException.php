<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

/** The request left but no readable answer came back: the shipment may exist at Mondial Relay. */
final class UnknownOutcomeException extends \RuntimeException
{
}
