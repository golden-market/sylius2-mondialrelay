<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Validator;

use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Sylius\Component\Core\Model\OrderInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/** No order goes through with a Mondial Relay method and no pickup point in the delivery country. */
final class PickupPointChosenValidator extends ConstraintValidator
{
    public function __construct(private readonly MondialRelay $mondialRelay)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof PickupPointChosen) {
            throw new UnexpectedTypeException($constraint, PickupPointChosen::class);
        }
        if ($value instanceof OrderInterface && $this->mondialRelay->isPickupPointMissing($value)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
