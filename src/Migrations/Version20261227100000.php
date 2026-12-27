<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Settings and pickup points (MySQL / MariaDB). */
final class Version20261227100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the Mondial Relay tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE golden_market_mondial_relay_pickup_point (id INT AUTO_INCREMENT NOT NULL, number VARCHAR(6) NOT NULL, name VARCHAR(72) NOT NULL, street VARCHAR(100) NOT NULL, postcode VARCHAR(10) NOT NULL, city VARCHAR(40) NOT NULL, country VARCHAR(2) NOT NULL, shipment_number VARCHAR(32) DEFAULT NULL, label_url LONGTEXT DEFAULT NULL, shipment_id INT NOT NULL, UNIQUE INDEX UNIQ_A1E61CD7BE036FC (shipment_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE golden_market_mondial_relay_settings (id INT AUTO_INCREMENT NOT NULL, brand VARCHAR(8) NOT NULL, private_key LONGTEXT NOT NULL, api_login VARCHAR(255) NOT NULL, api_password LONGTEXT NOT NULL, mode VARCHAR(16) NOT NULL, delivery_mode VARCHAR(3) NOT NULL, shipping_method_codes JSON NOT NULL, grams_per_weight_unit INT NOT NULL, sender_name VARCHAR(30) NOT NULL, sender_street VARCHAR(40) NOT NULL, sender_postcode VARCHAR(10) NOT NULL, sender_city VARCHAR(30) NOT NULL, sender_country VARCHAR(2) NOT NULL, sender_phone VARCHAR(20) NOT NULL, sender_email VARCHAR(70) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE golden_market_mondial_relay_pickup_point ADD CONSTRAINT FK_A1E61CD7BE036FC FOREIGN KEY (shipment_id) REFERENCES sylius_shipment (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE golden_market_mondial_relay_pickup_point');
        $this->addSql('DROP TABLE golden_market_mondial_relay_settings');
    }
}
