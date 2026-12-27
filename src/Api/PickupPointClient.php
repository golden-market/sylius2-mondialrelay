<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use Sylius\Component\Payment\Encryption\EncrypterInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Pickup point search: method WSI4_PointRelais_Recherche of the Mondial Relay web service (SOAP).
 * The element names are those of https://api.mondialrelay.com/Web_Services.asmx?WSDL.
 */
final class PickupPointClient
{
    private const URL = 'https://api.mondialrelay.com/Web_Services.asmx';

    private const NAMESPACE = 'http://www.mondialrelay.fr/webservice/';

    /** In the order of the documentation, which is also the order of the security hash. */
    private const PARAMETERS = [
        'Enseigne', 'Pays', 'NumPointRelais', 'Ville', 'CP', 'Latitude', 'Longitude', 'Taille', 'Poids',
        'Action', 'DelaiEnvoi', 'RayonRecherche', 'TypeActivite', 'NombreResultats',
    ];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly EncrypterInterface $encrypter,
    ) {
    }

    /**
     * @return list<Point>
     *
     * @throws MondialRelayException
     * @throws \Sylius\Component\Payment\Encryption\Exception\EncryptionException when the key cannot be read
     */
    public function search(Settings $settings, string $country, string $postcode, string $number = ''): array
    {
        $values = array_fill_keys(self::PARAMETERS, '');
        $values['Enseigne'] = $settings->getBrand();
        $values['Pays'] = strtoupper($country);
        $values['NumPointRelais'] = $number;
        $values['CP'] = $postcode;
        // The type filter belongs to a search; asking for one point by its number is sent without it.
        $values['Action'] = '' === $number ? $settings->getDeliveryMode() : '';
        $values['NombreResultats'] = '10';

        $document = new \DOMDocument('1.0', 'UTF-8');
        $envelope = $document->appendChild($document->createElementNS('http://schemas.xmlsoap.org/soap/envelope/', 'soap:Envelope'));
        $body = $envelope->appendChild($document->createElementNS('http://schemas.xmlsoap.org/soap/envelope/', 'soap:Body'));
        $call = $body->appendChild($document->createElementNS(self::NAMESPACE, 'WSI4_PointRelais_Recherche'));
        foreach ($values + ['Security' => $this->security($values, $settings)] as $name => $value) {
            $call->appendChild($document->createElementNS(self::NAMESPACE, $name))->appendChild($document->createTextNode($value));
        }

        try {
            $response = $this->httpClient->request('POST', self::URL, [
                'headers' => ['Content-Type' => 'text/xml; charset=utf-8', 'SOAPAction' => '"' . self::NAMESPACE . 'WSI4_PointRelais_Recherche"'],
                'body' => (string) $document->saveXML(),
                'timeout' => 10,
                'max_duration' => 15,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new MondialRelayException('The pickup point search did not answer.', 0, $exception);
        }

        return $this->points($response);
    }

    /** @param array<string, string> $values */
    private function security(array $values, Settings $settings): string
    {
        return strtoupper(md5(implode('', $values) . $this->encrypter->decrypt($settings->getPrivateKey())));
    }

    /** @return list<Point> */
    private function points(string $response): array
    {
        $document = new \DOMDocument();
        if ('' === $response || !@$document->loadXML($response, \LIBXML_NONET)) {
            throw new MondialRelayException('The pickup point search returned something that is not XML.');
        }
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('mr', self::NAMESPACE);
        $status = $xpath->evaluate('string(//mr:WSI4_PointRelais_RechercheResult/mr:STAT)');
        if ('0' !== $status) {
            throw new MondialRelayException(sprintf('The pickup point search was refused with status "%s".', is_string($status) ? $status : ''));
        }

        $points = [];
        foreach ($xpath->query('//mr:PointRelais_Details') ?: [] as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }
            $read = static function (string $name) use ($xpath, $node): string {
                $value = $xpath->evaluate(sprintf('string(mr:%s)', $name), $node);

                return is_string($value) ? trim($value) : '';
            };
            if ('' === $read('Num')) {
                continue;
            }
            $points[] = new Point($read('Num'), $read('LgAdr1'), trim($read('LgAdr3') . ' ' . $read('LgAdr4')), $read('CP'), $read('Ville'), $read('Pays'));
        }

        return $points;
    }
}
