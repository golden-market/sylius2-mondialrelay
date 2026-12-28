<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusMondialRelayPlugin\Unit;

use GoldenMarket\SyliusMondialRelayPlugin\Api\CountryCode;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function numbers(): iterable
    {
        yield 'French, national' => ['06 12 34 56 78', 'FR', '0612345678'];
        yield 'French, with 00' => ['0033 6 12 34 56 78', 'FR', '+33612345678'];
        yield 'Belgian' => ['+32 470 12 34 56', 'BE', '+32470123456'];
        yield 'Monaco' => ['+377 93 15 00 00', 'FR', '+37793150000'];
        yield 'Belgian without dialling code' => ['0470 12 34 56', 'BE', ''];
        yield 'not a number' => ['call me', 'FR', ''];
    }

    #[DataProvider('numbers')]
    public function testOnlyAcceptedShapesAreSent(string $phone, string $country, string $expected): void
    {
        self::assertSame($expected, Phone::accepted($phone, $country));
    }

    public function testMonacoIsAskedAsFrance(): void
    {
        self::assertSame('FR', CountryCode::forService('MC'));
        self::assertSame('BE', CountryCode::forService('BE'));
    }
}
