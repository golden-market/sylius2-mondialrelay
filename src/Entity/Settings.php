<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Entity;

use Doctrine\ORM\Mapping as ORM;

/** The contract with Mondial Relay, typed in the admin. One row. The two secrets are stored encrypted. */
#[ORM\Entity]
#[ORM\Table(name: 'golden_market_mondial_relay_settings')]
class Settings
{
    public const SANDBOX = 'sandbox';

    public const PRODUCTION = 'production';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 8)]
    private string $brand = '';

    #[ORM\Column(name: 'private_key', type: 'text')]
    private string $privateKey = '';

    #[ORM\Column(name: 'api_login', length: 255)]
    private string $apiLogin = '';

    #[ORM\Column(name: 'api_password', type: 'text')]
    private string $apiPassword = '';

    #[ORM\Column(length: 16)]
    private string $mode = self::SANDBOX;

    #[ORM\Column(name: 'delivery_mode', length: 3)]
    private string $deliveryMode = '24R';

    /** How parcels reach the network: collected at the merchant (CCC) or dropped at a pickup point (REL). */
    #[ORM\Column(name: 'collection_mode', length: 3, options: ['default' => 'CCC'])]
    private string $collectionMode = 'CCC';

    /** @var list<string> */
    #[ORM\Column(name: 'shipping_method_codes', type: 'json')]
    private array $shippingMethodCodes = [];

    /** Grams in one unit of the weights typed on product variants. */
    #[ORM\Column(name: 'grams_per_weight_unit', type: 'integer')]
    private int $gramsPerWeightUnit = 1000;

    #[ORM\Column(name: 'sender_name', length: 30)]
    private string $senderName = '';

    #[ORM\Column(name: 'sender_street', length: 40)]
    private string $senderStreet = '';

    #[ORM\Column(name: 'sender_postcode', length: 10)]
    private string $senderPostcode = '';

    #[ORM\Column(name: 'sender_city', length: 30)]
    private string $senderCity = '';

    #[ORM\Column(name: 'sender_country', length: 2)]
    private string $senderCountry = 'FR';

    #[ORM\Column(name: 'sender_phone', length: 20)]
    private string $senderPhone = '';

    #[ORM\Column(name: 'sender_email', length: 70)]
    private string $senderEmail = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBrand(): string
    {
        return $this->brand;
    }

    public function setBrand(?string $brand): void
    {
        $this->brand = strtoupper(trim((string) $brand));
    }

    public function getPrivateKey(): string
    {
        return $this->privateKey;
    }

    public function setPrivateKey(string $encrypted): void
    {
        $this->privateKey = $encrypted;
    }

    public function getApiLogin(): string
    {
        return $this->apiLogin;
    }

    public function setApiLogin(?string $apiLogin): void
    {
        $this->apiLogin = trim((string) $apiLogin);
    }

    public function getApiPassword(): string
    {
        return $this->apiPassword;
    }

    public function setApiPassword(string $encrypted): void
    {
        $this->apiPassword = $encrypted;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
    }

    public function getDeliveryMode(): string
    {
        return $this->deliveryMode;
    }

    public function setDeliveryMode(string $deliveryMode): void
    {
        $this->deliveryMode = $deliveryMode;
    }

    public function getCollectionMode(): string
    {
        return $this->collectionMode;
    }

    public function setCollectionMode(string $collectionMode): void
    {
        $this->collectionMode = $collectionMode;
    }

    /** @return list<string> */
    public function getShippingMethodCodes(): array
    {
        return $this->shippingMethodCodes;
    }

    /** @param array<string> $codes */
    public function setShippingMethodCodes(array $codes): void
    {
        $this->shippingMethodCodes = array_values($codes);
    }

    public function getGramsPerWeightUnit(): int
    {
        return $this->gramsPerWeightUnit;
    }

    public function setGramsPerWeightUnit(?int $grams): void
    {
        $this->gramsPerWeightUnit = (int) $grams;
    }

    public function getSenderName(): string
    {
        return $this->senderName;
    }

    public function setSenderName(?string $value): void
    {
        $this->senderName = (string) $value;
    }

    public function getSenderStreet(): string
    {
        return $this->senderStreet;
    }

    public function setSenderStreet(?string $value): void
    {
        $this->senderStreet = (string) $value;
    }

    public function getSenderPostcode(): string
    {
        return $this->senderPostcode;
    }

    public function setSenderPostcode(?string $value): void
    {
        $this->senderPostcode = (string) $value;
    }

    public function getSenderCity(): string
    {
        return $this->senderCity;
    }

    public function setSenderCity(?string $value): void
    {
        $this->senderCity = (string) $value;
    }

    public function getSenderCountry(): string
    {
        return $this->senderCountry;
    }

    public function setSenderCountry(?string $value): void
    {
        $this->senderCountry = strtoupper((string) $value);
    }

    public function getSenderPhone(): string
    {
        return $this->senderPhone;
    }

    public function setSenderPhone(?string $value): void
    {
        $this->senderPhone = (string) $value;
    }

    public function getSenderEmail(): string
    {
        return $this->senderEmail;
    }

    public function setSenderEmail(?string $value): void
    {
        $this->senderEmail = (string) $value;
    }

    /** The pickup point search needs the merchant code and the private key. */
    public function canSearch(): bool
    {
        return '' !== $this->brand && '' !== $this->privateKey;
    }

    public function canCreateLabels(): bool
    {
        return '' !== $this->brand && '' !== $this->apiLogin && '' !== $this->apiPassword &&
            '' !== $this->senderName && '' !== $this->senderStreet && '' !== $this->senderPostcode && '' !== $this->senderCity;
    }
}
