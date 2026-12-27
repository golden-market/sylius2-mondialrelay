<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

/** A pickup point as Mondial Relay describes it. */
final class Point implements \JsonSerializable
{
    public function __construct(
        public readonly string $number,
        public readonly string $name,
        public readonly string $street,
        public readonly string $postcode,
        public readonly string $city,
        public readonly string $country,
    ) {
    }

    /** @return array<string, string> */
    public function jsonSerialize(): array
    {
        return ['number' => $this->number, 'name' => $this->name, 'street' => $this->street, 'postcode' => $this->postcode, 'city' => $this->city, 'country' => $this->country];
    }
}
