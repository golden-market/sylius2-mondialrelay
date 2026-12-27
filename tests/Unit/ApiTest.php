<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusMondialRelayPlugin\Unit;

use GoldenMarket\SyliusMondialRelayPlugin\Api\Address;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelClient;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelRequest;
use GoldenMarket\SyliusMondialRelayPlugin\Api\MondialRelayException;
use GoldenMarket\SyliusMondialRelayPlugin\Api\PickupPointClient;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Payment\Encryption\EncrypterInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/** The answers are written after the documentation and the WSDL: no call reaches Mondial Relay. */
final class ApiTest extends TestCase
{
    public function testTheSearchIsSignedInTheOrderOfTheDocumentation(): void
    {
        $sent = '';
        $points = $this->search(new MockHttpClient(function (string $method, string $url, array $options) use (&$sent): MockResponse {
            $sent = $options['body'];

            return new MockResponse($this->searchResponse('0'));
        }))->search($this->settings(), 'fr', '59510');

        self::assertStringContainsString('<Security>' . strtoupper(md5('AB123456FR5951024R10fake-private-key')) . '</Security>', $sent);
        self::assertStringNotContainsString('fake-private-key', $sent);
        self::assertCount(1, $points);
        self::assertSame(['number' => '066974', 'name' => 'RELAIS TEST', 'street' => '1 RUE DU TEST', 'postcode' => '59510', 'city' => 'HEM', 'country' => 'FR'], $points[0]->jsonSerialize());
    }

    /** @return iterable<string, array{string, int}> */
    public static function failures(): iterable
    {
        yield 'refused' => ['<e xmlns="http://www.mondialrelay.fr/webservice/"><WSI4_PointRelais_RechercheResult><STAT>97</STAT></WSI4_PointRelais_RechercheResult></e>', 200];
        yield 'not XML' => ['<html', 200];
        yield 'server error' => ['', 500];
    }

    #[DataProvider('failures')]
    public function testAFailedSearchIsNotAnEmptyList(string $body, int $status): void
    {
        $this->expectException(MondialRelayException::class);

        $this->search(new MockHttpClient(new MockResponse($body, ['http_code' => $status])))->search($this->settings(), 'FR', '59510');
    }

    public function testTheLabelIsAskedWithTextTheServiceAccepts(): void
    {
        $sent = [];
        $client = new LabelClient(new MockHttpClient(function (string $method, string $url, array $options) use (&$sent): MockResponse {
            $sent = [$url, $options['body']];

            return new MockResponse('<?xml version="1.0" encoding="utf-16"?><ShipmentCreationResponse xmlns="http://www.example.org/Response"><ShipmentsList><Shipment ShipmentNumber="96408887"><LabelList><Label><Output>https://connect.example/label.pdf?a=1&amp;b=2</Output></Label></LabelList></Shipment></ShipmentsList><StatusList/></ShipmentCreationResponse>');
        }), $this->encrypter());

        $label = $client->create($this->settings(), $this->labelRequest());

        self::assertSame('96408887', $label->shipmentNumber);
        self::assertSame('https://connect.example/label.pdf?a=1&b=2', $label->url);
        self::assertSame('https://connect-api-sandbox.mondialrelay.com/api/shipment', $sent[0]);
        self::assertStringContainsString('<DeliveryMode Mode="24R" Location="FR-066974"/>', $sent[1]);
        self::assertStringContainsString('<Lastname>Lefevre</Lastname>', $sent[1]);
        self::assertStringContainsString('<Firstname>Helene</Firstname>', $sent[1]);
        self::assertStringContainsString('<AddressAdd1>Mairie de l\'Ecole</AddressAdd1>', $sent[1]);
        self::assertStringContainsString('<Weight Value="1200" Unit="gr"/>', $sent[1]);
    }

    public function testARefusedLabelGivesTheReason(): void
    {
        $client = new LabelClient(new MockHttpClient(new MockResponse('<ShipmentCreationResponse><ShipmentsList/><StatusList><Status Code="10044" Level="Error" Message="Invalid postcode"/></StatusList></ShipmentCreationResponse>')), $this->encrypter());

        $this->expectExceptionMessage('10044 Invalid postcode');

        $client->create($this->settings(), $this->labelRequest());
    }

    private function labelRequest(): LabelRequest
    {
        return new LabelRequest(
            '000000123',
            1200,
            'FR',
            '066974',
            new Address('', '', "Mairie de l'École", '4 avenue Antoine Pinay', '59510', 'Hem', 'FR'),
            new Address('Hélène', 'Lefèvre', '', '10 rue de l’Église', '75001', 'Paris', 'FR', '06 12 34 56 78', 'helene@example.test'),
        );
    }

    private function search(MockHttpClient $httpClient): PickupPointClient
    {
        return new PickupPointClient($httpClient, $this->encrypter());
    }

    private function encrypter(): EncrypterInterface
    {
        $encrypter = $this->createStub(EncrypterInterface::class);
        $encrypter->method('decrypt')->willReturnCallback(static fn (string $value): string => substr($value, strlen('encrypted:')));

        return $encrypter;
    }

    private function settings(): Settings
    {
        $settings = new Settings();
        $settings->setBrand('ab123456');
        $settings->setPrivateKey('encrypted:fake-private-key');
        $settings->setApiLogin('fake-login');
        $settings->setApiPassword('encrypted:fake-password');

        return $settings;
    }

    private function searchResponse(string $status): string
    {
        return '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><WSI4_PointRelais_RechercheResponse xmlns="http://www.mondialrelay.fr/webservice/"><WSI4_PointRelais_RechercheResult>'
            . '<STAT>' . $status . '</STAT><PointsRelais><PointRelais_Details><Num>066974</Num><LgAdr1>RELAIS TEST</LgAdr1><LgAdr3>1 RUE DU TEST</LgAdr3><LgAdr4/><CP>59510</CP><Ville>HEM</Ville><Pays>FR</Pays></PointRelais_Details></PointsRelais>'
            . '</WSI4_PointRelais_RechercheResult></WSI4_PointRelais_RechercheResponse></soap:Body></soap:Envelope>';
    }
}
