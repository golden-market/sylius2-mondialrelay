<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

/** The phone numbers the label service accepts (Dual Carrier documentation V2.7.1). */
final class Phone
{
    /** Dialling code => what follows it. */
    private const INTERNATIONAL = [
        '33' => '[1-9][0-9]{8}', '34' => '[1-9][0-9]{8}', '32' => '4?[0-9]{8}', '49' => '[0-9]{5,11}',
        '352' => '[0-9]{5,9}', '351' => '[0-9]{5,9}', '43' => '[0-9]{4,13}', '44' => '[0-9]{7,10}',
        '39' => '[0-9]{9,10}', '594' => '[1-9][0-9]{8}', '590' => '[1-9][0-9]{8}', '596' => '[1-9][0-9]{8}',
        '262' => '[1-9][0-9]{8}', '31' => '[0-9]{9}', '353' => '[0-9]{9}', '377' => '[0-9]{5,9}',
        '41' => '[0-9]{9}', '48' => '[0-9]{9}',
    ];

    /** The number as the service takes it, or an empty string when it has no accepted shape. */
    public static function accepted(string $phone, string $country): string
    {
        $digits = (string) preg_replace('/[^0-9+]/', '', $phone);
        $international = (string) preg_replace('/^00/', '+', $digits);
        foreach (self::INTERNATIONAL as $code => $rest) {
            if (1 === preg_match('/^\+' . $code . $rest . '$/', $international)) {
                return $international;
            }
        }

        // Without a dialling code, only a French number can be told apart.
        return 'FR' === $country && 1 === preg_match('/^0[1-9][0-9]{8}$/', $digits) ? $digits : '';
    }
}
