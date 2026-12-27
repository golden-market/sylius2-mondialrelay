<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the Mondial Relay collection mode';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE golden_market_mondial_relay_settings ADD collection_mode VARCHAR(3) DEFAULT \'CCC\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE golden_market_mondial_relay_settings DROP collection_mode');
    }
}
