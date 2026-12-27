<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Api;

use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use Sylius\Component\Payment\Encryption\EncrypterInterface;
use Symfony\Component\String\UnicodeString;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Shipment creation with the Mondial Relay "Dual Carrier" API (version 1.0 of its XML). */
final class LabelClient
{
    private const URLS = [
        Settings::SANDBOX => 'https://connect-api-sandbox.mondialrelay.com/api/shipment',
        Settings::PRODUCTION => 'https://connect-api.mondialrelay.com/api/shipment',
    ];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly EncrypterInterface $encrypter,
    ) {
    }

    /**
     * @throws MondialRelayException when the service refused: nothing was created
     * @throws UnknownOutcomeException when nobody can tell
     */
    public function create(Settings $settings, LabelRequest $request): Label
    {
        try {
            $response = $this->httpClient->request('POST', self::URLS[$settings->getMode()] ?? self::URLS[Settings::SANDBOX], [
                'headers' => ['Accept' => 'application/xml', 'Content-Type' => 'text/xml'],
                'body' => $this->body($settings, $request),
                'timeout' => 20,
                'max_duration' => 30,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new UnknownOutcomeException('The label service did not answer.', 0, $exception);
        }

        return $this->label($response);
    }

    private function body(Settings $settings, LabelRequest $request): string
    {
        $document = new \DOMDocument('1.0', 'utf-8');
        $add = static function (\DOMNode $parent, string $name, string $value = '', array $attributes = []) use ($document): \DOMElement {
            $element = $document->createElementNS('http://www.example.org/Request', $name);
            if ('' !== $value) {
                $element->appendChild($document->createTextNode($value));
            }
            foreach ($attributes as $attribute => $content) {
                $element->setAttribute((string) $attribute, (string) $content);
            }
            $parent->appendChild($element);

            return $element;
        };
        $root = $add($document, 'ShipmentCreationRequest');

        $context = $add($root, 'Context');
        $add($context, 'Login', $settings->getApiLogin());
        $add($context, 'Password', $this->encrypter->decrypt($settings->getApiPassword()));
        $add($context, 'CustomerId', $settings->getBrand());
        $add($context, 'Culture', 'fr-FR');
        $add($context, 'VersionAPI', '1.0');

        $output = $add($root, 'OutputOptions');
        $add($output, 'OutputFormat', '10x15');
        $add($output, 'OutputType', 'PdfUrl');

        $shipment = $add($add($root, 'ShipmentsList'), 'Shipment');
        $add($shipment, 'OrderNo', $this->clean($request->orderNumber, '0-9A-Za-z_-', 15));
        $add($shipment, 'ParcelCount', '1');
        $add($shipment, 'DeliveryMode', '', ['Mode' => $settings->getDeliveryMode(), 'Location' => $request->pickupPointCountry . '-' . $request->pickupPointNumber]);
        $add($shipment, 'CollectionMode', '', ['Mode' => $settings->getCollectionMode(), 'Location' => '']);
        $parcel = $add($add($shipment, 'Parcels'), 'Parcel');
        $add($parcel, 'Weight', '', ['Value' => $request->weightInGrams, 'Unit' => 'gr']);
        $this->address($add, $add($shipment, 'Sender'), $request->sender);
        $this->address($add, $add($shipment, 'Recipient'), $request->recipient);

        return (string) $document->saveXML();
    }

    /** @param \Closure(\DOMNode, string, string=, array<string, string|int>=): \DOMElement $add */
    private function address(\Closure $add, \DOMElement $parent, Address $address): void
    {
        $node = $add($parent, 'Address');
        $text = '0-9A-Za-z_\-\'., /';
        // Either the company, or the first and last names: the service ignores the company otherwise.
        $isCompany = '' === trim($address->lastName);
        $add($node, 'Firstname', $isCompany ? '' : $this->clean($address->firstName, $text, 15));
        $add($node, 'Lastname', $isCompany ? '' : $this->clean($address->lastName, $text, 16));
        $add($node, 'Streetname', $this->clean($address->street, $text, 40));
        $add($node, 'CountryCode', $address->country);
        $add($node, 'PostCode', $this->clean($address->postcode, 'A-Za-z0-9 -', 10));
        $add($node, 'City', $this->clean($address->city, 'A-Za-z_\-\' ', 30));
        $add($node, 'AddressAdd1', $isCompany ? $this->clean($address->company, $text, 30) : '');
        $add($node, 'MobileNo', $this->phone($address->phone));
        $add($node, 'Email', 1 === preg_match('/^[\w\-.@]{7,70}$/', $address->email) ? $address->email : '');
    }

    /** The service takes unaccented text of a limited length only. */
    private function clean(string $value, string $allowed, int $length): string
    {
        $ascii = (new UnicodeString($value))->ascii()->toString();
        $kept = (string) preg_replace('~[^' . $allowed . ']+~', ' ', $ascii);

        return trim(substr(trim((string) preg_replace('/\s+/', ' ', $kept)), 0, $length));
    }

    /** French numbers only are checked by the documentation: any other shape is left out. */
    private function phone(string $phone): string
    {
        $digits = (string) preg_replace('/[^0-9+]/', '', $phone);

        return 1 === preg_match('/^((00|\+)33|0)[1-9][0-9]{8}$/', $digits) ? $digits : '';
    }

    private function label(string $response): Label
    {
        // The documentation's example announces UTF-16 while the service says it writes UTF-8.
        $response = (string) preg_replace('/^<\?xml[^>]*\?>/', '', ltrim($response));
        $document = new \DOMDocument();
        if ('' === $response || !@$document->loadXML($response, \LIBXML_NONET)) {
            throw new UnknownOutcomeException('The label service returned something that is not XML.');
        }
        $xpath = new \DOMXPath($document);
        $shipment = $xpath->evaluate('string(//*[local-name()="Shipment"]/@ShipmentNumber)');
        $url = $xpath->evaluate('string(//*[local-name()="Label"]/*[local-name()="Output"])');
        $statuses = [];
        foreach ($xpath->query('//*[local-name()="Status"]') ?: [] as $status) {
            if ($status instanceof \DOMElement) {
                $statuses[] = trim($status->getAttribute('Code') . ' ' . $status->getAttribute('Message'));
            }
        }
        // A number means the shipment exists, with or without a usable address of the label.
        if (!is_string($shipment) || '' === $shipment) {
            if ([] === $statuses) {
                throw new UnknownOutcomeException('The label service answered without a shipment number nor a reason.');
            }

            throw new MondialRelayException('No label was created. ' . implode('; ', $statuses));
        }
        $url = is_string($url) && 1 === preg_match('~^https?://~', trim($url)) ? trim($url) : '';

        return new Label($shipment, $url, $statuses);
    }
}
