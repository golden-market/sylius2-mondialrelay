<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusMondialRelayPlugin\Unit;

use GoldenMarket\SyliusMondialRelayPlugin\Api\Address;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Label;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelClient;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelRequest;
use GoldenMarket\SyliusMondialRelayPlugin\Api\UnknownOutcomeException;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Payment\Encryption\EncrypterInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class LabelOutcomeTest extends TestCase
{
    public function testAShipmentNumberIsKeptEvenWithoutTheLabelAddress(): void
    {
        $label = $this->create(new MockResponse('<r><ShipmentsList><Shipment ShipmentNumber="96408887"/></ShipmentsList><StatusList><Status Code="10025" Message="Invalid location"/></StatusList></r>'));

        self::assertSame('96408887', $label->shipmentNumber);
        self::assertSame('', $label->url);
        self::assertTrue($label->ignoredTheDeliveryPlace());
    }

    /** @return iterable<string, array{string, int}> */
    public static function unreadable(): iterable
    {
        yield 'server error' => ['', 500];
        yield 'not XML' => ['<html', 200];
        yield 'no number and no reason' => ['<r/>', 200];
    }

    #[DataProvider('unreadable')]
    public function testAnUnreadableAnswerIsNotARefusal(string $body, int $status): void
    {
        $this->expectException(UnknownOutcomeException::class);

        $this->create(new MockResponse($body, ['http_code' => $status]));
    }

    private function create(MockResponse $response): Label
    {
        $encrypter = $this->createStub(EncrypterInterface::class);
        $encrypter->method('decrypt')->willReturn('fake-password');
        $address = new Address('Test', 'Membre', '', '1 rue du test', '59510', 'Hem', 'FR');

        return (new LabelClient(new MockHttpClient($response), $encrypter))->create(new Settings(), new LabelRequest('1', 100, 'FR', '066974', $address, $address));
    }
}
