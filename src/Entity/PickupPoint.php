<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Entity;

use Doctrine\ORM\Mapping as ORM;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Label;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Point;
use Sylius\Component\Shipping\Model\ShipmentInterface;

/** The pickup point of a shipment, and the label once created. No column is added to the shop's tables. */
#[ORM\Entity]
#[ORM\Table(name: 'golden_market_mondial_relay_pickup_point')]
class PickupPoint
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: ShipmentInterface::class)]
    #[ORM\JoinColumn(name: 'shipment_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private ShipmentInterface $shipment;

    #[ORM\Column(length: 6)]
    private string $number = '';

    #[ORM\Column(length: 72)]
    private string $name = '';

    #[ORM\Column(length: 100)]
    private string $street = '';

    #[ORM\Column(length: 10)]
    private string $postcode = '';

    #[ORM\Column(length: 40)]
    private string $city = '';

    #[ORM\Column(length: 2)]
    private string $country = '';

    #[ORM\Column(name: 'shipment_number', length: 32, nullable: true)]
    private ?string $shipmentNumber = null;

    #[ORM\Column(name: 'label_url', type: 'text', nullable: true)]
    private ?string $labelUrl = null;

    public function __construct(ShipmentInterface $shipment)
    {
        $this->shipment = $shipment;
    }

    public function choose(Point $point): void
    {
        $this->number = $point->number;
        $this->name = mb_substr($point->name, 0, 72);
        $this->street = mb_substr($point->street, 0, 100);
        $this->postcode = mb_substr($point->postcode, 0, 10);
        $this->city = mb_substr($point->city, 0, 40);
        $this->country = mb_substr($point->country, 0, 2);
    }

    public function record(Label $label): void
    {
        $this->shipmentNumber = mb_substr($label->shipmentNumber, 0, 32);
        $this->labelUrl = '' === $label->url ? null : $label->url;
    }

    public function getShipment(): ShipmentInterface
    {
        return $this->shipment;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function getPostcode(): string
    {
        return $this->postcode;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getShipmentNumber(): ?string
    {
        return $this->shipmentNumber;
    }

    public function getLabelUrl(): ?string
    {
        return $this->labelUrl;
    }
}
