<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class PickupPointChosen extends Constraint
{
    public string $message = 'golden_market_mondial_relay.pickup_point.required';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }

    public function validatedBy(): string
    {
        return PickupPointChosenValidator::class;
    }
}
