<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

/** A sender or a recipient, before it is cut to what the label service accepts. */
final class Address
{
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $company,
        public readonly string $street,
        public readonly string $postcode,
        public readonly string $city,
        public readonly string $country,
        public readonly string $phone = '',
        public readonly string $email = '',
    ) {
    }
}
