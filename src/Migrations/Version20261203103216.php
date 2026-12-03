<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203103216 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add an optional estimated current value to each property';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE rental_property ADD estimated_value NUMERIC(14, 2) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE rental_property DROP estimated_value');
    }
}
