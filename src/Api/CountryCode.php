<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

/** The country codes Mondial Relay expects, where they differ from the shop's. */
final class CountryCode
{
    /** "We manage Monaco with the FR ISO Country Code" (search documentation V5.14). */
    public static function forService(string $country): string
    {
        return 'MC' === $country ? 'FR' : $country;
    }
}
