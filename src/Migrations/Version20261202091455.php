<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202091455 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE document ADD expense_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76F395DB7B FOREIGN KEY (expense_id) REFERENCES expense (id)');
        $this->addSql('CREATE INDEX IDX_D8698A76F395DB7B ON document (expense_id)');
        $this->addSql('ALTER TABLE inspection ADD previous_version_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE inspection ADD CONSTRAINT FK_F9F134853CBC65BC FOREIGN KEY (previous_version_id) REFERENCES inspection (id)');
        $this->addSql('CREATE INDEX IDX_F9F134853CBC65BC ON inspection (previous_version_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76F395DB7B');
        $this->addSql('DROP INDEX IDX_D8698A76F395DB7B ON document');
        $this->addSql('ALTER TABLE document DROP expense_id');
        $this->addSql('ALTER TABLE inspection DROP FOREIGN KEY FK_F9F134853CBC65BC');
        $this->addSql('DROP INDEX IDX_F9F134853CBC65BC ON inspection');
        $this->addSql('ALTER TABLE inspection DROP previous_version_id');
    }
}
