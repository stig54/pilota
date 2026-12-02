<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202084221 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE audit_event (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(100) NOT NULL, details JSON NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE charge_settlement (id INT AUTO_INCREMENT NOT NULL, from_month VARCHAR(7) NOT NULL, to_month VARCHAR(7) NOT NULL, expenses NUMERIC(14, 2) NOT NULL, paid_provisions NUMERIC(14, 2) NOT NULL, balance NUMERIC(14, 2) NOT NULL, snapshot JSON NOT NULL, created_at DATETIME NOT NULL, lease_id INT NOT NULL, INDEX IDX_45249BC7D3CA542C (lease_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deposit_movement (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, amount NUMERIC(14, 2) NOT NULL, date DATE NOT NULL, notes LONGTEXT DEFAULT NULL, lease_id INT NOT NULL, INDEX IDX_865D771D3CA542C (lease_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE document (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, category VARCHAR(40) NOT NULL, storage_name VARCHAR(80) NOT NULL, mime_type VARCHAR(100) NOT NULL, size INT NOT NULL, uploaded_at DATETIME NOT NULL, property_id INT DEFAULT NULL, tenant_id INT DEFAULT NULL, lease_id INT DEFAULT NULL, inspection_id INT DEFAULT NULL, INDEX IDX_D8698A76549213EC (property_id), INDEX IDX_D8698A769033212A (tenant_id), INDEX IDX_D8698A76D3CA542C (lease_id), INDEX IDX_D8698A76F02F2DDF (inspection_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE expense (id INT AUTO_INCREMENT NOT NULL, label VARCHAR(180) NOT NULL, category VARCHAR(40) NOT NULL, spent_at DATE NOT NULL, amount NUMERIC(14, 2) NOT NULL, recoverable TINYINT NOT NULL, notes LONGTEXT DEFAULT NULL, property_id INT NOT NULL, INDEX IDX_2D3A8DA6549213EC (property_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE expense_allocation (id INT AUTO_INCREMENT NOT NULL, amount NUMERIC(14, 2) NOT NULL, expense_id INT NOT NULL, lease_id INT NOT NULL, settlement_id INT DEFAULT NULL, INDEX IDX_EC501C23F395DB7B (expense_id), INDEX IDX_EC501C23D3CA542C (lease_id), INDEX IDX_EC501C23C2B9C425 (settlement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inspection (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, date DATE NOT NULL, participants LONGTEXT NOT NULL, `keys` LONGTEXT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, finalized_at DATETIME DEFAULT NULL, snapshot JSON DEFAULT NULL, pdf MEDIUMBLOB DEFAULT NULL, lease_id INT NOT NULL, INDEX IDX_F9F13485D3CA542C (lease_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inspection_room (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, `condition` VARCHAR(30) NOT NULL, equipment LONGTEXT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, inspection_id INT NOT NULL, INDEX IDX_588D3287F02F2DDF (inspection_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE investor (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, name VARCHAR(180) NOT NULL, address LONGTEXT NOT NULL, phone VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_8BBAED26E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lease (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(30) NOT NULL, starts_at DATE NOT NULL, ends_at DATE DEFAULT NULL, due_day INT NOT NULL, rent NUMERIC(14, 2) NOT NULL, charges NUMERIC(14, 2) NOT NULL, charge_mode VARCHAR(20) NOT NULL, deposit NUMERIC(14, 2) NOT NULL, currency VARCHAR(3) NOT NULL, status VARCHAR(20) NOT NULL, notes LONGTEXT DEFAULT NULL, property_id INT NOT NULL, INDEX IDX_E6C77495549213EC (property_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lease_tenant (lease_id INT NOT NULL, tenant_id INT NOT NULL, INDEX IDX_32081F82D3CA542C (lease_id), INDEX IDX_32081F829033212A (tenant_id), PRIMARY KEY (lease_id, tenant_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE management_task (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(180) NOT NULL, status VARCHAR(30) NOT NULL, due_at DATE DEFAULT NULL, description LONGTEXT DEFAULT NULL, property_id INT DEFAULT NULL, lease_id INT DEFAULT NULL, expense_id INT DEFAULT NULL, INDEX IDX_C6960C31549213EC (property_id), INDEX IDX_C6960C31D3CA542C (lease_id), INDEX IDX_C6960C31F395DB7B (expense_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE meter (id INT AUTO_INCREMENT NOT NULL, serial VARCHAR(120) NOT NULL, energy VARCHAR(30) NOT NULL, unit VARCHAR(10) NOT NULL, starts_at DATE NOT NULL, ends_at DATE DEFAULT NULL, unit_price NUMERIC(14, 6) DEFAULT NULL, monthly_fixed_cost NUMERIC(14, 2) DEFAULT NULL, property_id INT NOT NULL, INDEX IDX_5E010CAE549213EC (property_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE meter_reading (id INT AUTO_INCREMENT NOT NULL, read_at DATE NOT NULL, value NUMERIC(16, 3) NOT NULL, notes LONGTEXT DEFAULT NULL, meter_id INT NOT NULL, UNIQUE INDEX meter_date_unique (meter_id, read_at), INDEX IDX_814A20F96E15CA9E (meter_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE payment (id INT AUTO_INCREMENT NOT NULL, amount NUMERIC(14, 2) NOT NULL, paid_at DATE NOT NULL, method VARCHAR(30) NOT NULL, reference VARCHAR(180) DEFAULT NULL, cancelled_at DATETIME DEFAULT NULL, cancellation_reason LONGTEXT DEFAULT NULL, due_id INT NOT NULL, INDEX IDX_6D28840D866D9843 (due_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE receipt (id INT AUTO_INCREMENT NOT NULL, number VARCHAR(80) NOT NULL, type VARCHAR(30) NOT NULL, snapshot JSON NOT NULL, issued_at DATETIME NOT NULL, cancelled_at DATETIME DEFAULT NULL, pdf MEDIUMBLOB NOT NULL, due_id INT NOT NULL, UNIQUE INDEX UNIQ_5399B64596901F54 (number), INDEX IDX_5399B645866D9843 (due_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE rent_due (id INT AUTO_INCREMENT NOT NULL, month VARCHAR(7) NOT NULL, due_at DATE NOT NULL, rent NUMERIC(14, 2) NOT NULL, charges NUMERIC(14, 2) NOT NULL, currency VARCHAR(3) NOT NULL, lease_id INT NOT NULL, UNIQUE INDEX lease_month_unique (lease_id, month), INDEX IDX_DF55668FD3CA542C (lease_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE rent_revision (id INT AUTO_INCREMENT NOT NULL, month VARCHAR(7) NOT NULL, rent NUMERIC(14, 2) NOT NULL, reason LONGTEXT NOT NULL, lease_id INT NOT NULL, UNIQUE INDEX lease_revision_month (lease_id, month), INDEX IDX_3D87488BD3CA542C (lease_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE rental_property (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, type VARCHAR(30) NOT NULL, address VARCHAR(255) NOT NULL, city VARCHAR(120) NOT NULL, postal_code VARCHAR(20) NOT NULL, country VARCHAR(2) NOT NULL, currency VARCHAR(3) NOT NULL, surface NUMERIC(10, 2) DEFAULT NULL, rooms INT DEFAULT NULL, acquired_at DATE DEFAULT NULL, acquisition_price NUMERIC(14, 2) DEFAULT NULL, acquisition_fees NUMERIC(14, 2) DEFAULT NULL, annual_property_tax NUMERIC(14, 2) DEFAULT NULL, insurer VARCHAR(180) DEFAULT NULL, insurance_reference VARCHAR(180) DEFAULT NULL, annual_insurance NUMERIC(14, 2) DEFAULT NULL, insurance_expires_at DATE DEFAULT NULL, notes LONGTEXT DEFAULT NULL, archived TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tenant (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(120) NOT NULL, last_name VARCHAR(120) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, address LONGTEXT DEFAULT NULL, birth_date DATE DEFAULT NULL, occupation VARCHAR(180) DEFAULT NULL, guarantor_name VARCHAR(180) DEFAULT NULL, guarantor_contact LONGTEXT DEFAULT NULL, emergency_contact LONGTEXT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, archived TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE charge_settlement ADD CONSTRAINT FK_45249BC7D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE deposit_movement ADD CONSTRAINT FK_865D771D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76549213EC FOREIGN KEY (property_id) REFERENCES rental_property (id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A769033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76F02F2DDF FOREIGN KEY (inspection_id) REFERENCES inspection (id)');
        $this->addSql('ALTER TABLE expense ADD CONSTRAINT FK_2D3A8DA6549213EC FOREIGN KEY (property_id) REFERENCES rental_property (id)');
        $this->addSql('ALTER TABLE expense_allocation ADD CONSTRAINT FK_EC501C23F395DB7B FOREIGN KEY (expense_id) REFERENCES expense (id)');
        $this->addSql('ALTER TABLE expense_allocation ADD CONSTRAINT FK_EC501C23D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE expense_allocation ADD CONSTRAINT FK_EC501C23C2B9C425 FOREIGN KEY (settlement_id) REFERENCES charge_settlement (id)');
        $this->addSql('ALTER TABLE inspection ADD CONSTRAINT FK_F9F13485D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE inspection_room ADD CONSTRAINT FK_588D3287F02F2DDF FOREIGN KEY (inspection_id) REFERENCES inspection (id)');
        $this->addSql('ALTER TABLE lease ADD CONSTRAINT FK_E6C77495549213EC FOREIGN KEY (property_id) REFERENCES rental_property (id)');
        $this->addSql('ALTER TABLE lease_tenant ADD CONSTRAINT FK_32081F82D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lease_tenant ADD CONSTRAINT FK_32081F829033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE management_task ADD CONSTRAINT FK_C6960C31549213EC FOREIGN KEY (property_id) REFERENCES rental_property (id)');
        $this->addSql('ALTER TABLE management_task ADD CONSTRAINT FK_C6960C31D3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE management_task ADD CONSTRAINT FK_C6960C31F395DB7B FOREIGN KEY (expense_id) REFERENCES expense (id)');
        $this->addSql('ALTER TABLE meter ADD CONSTRAINT FK_5E010CAE549213EC FOREIGN KEY (property_id) REFERENCES rental_property (id)');
        $this->addSql('ALTER TABLE meter_reading ADD CONSTRAINT FK_814A20F96E15CA9E FOREIGN KEY (meter_id) REFERENCES meter (id)');
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D866D9843 FOREIGN KEY (due_id) REFERENCES rent_due (id)');
        $this->addSql('ALTER TABLE receipt ADD CONSTRAINT FK_5399B645866D9843 FOREIGN KEY (due_id) REFERENCES rent_due (id)');
        $this->addSql('ALTER TABLE rent_due ADD CONSTRAINT FK_DF55668FD3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
        $this->addSql('ALTER TABLE rent_revision ADD CONSTRAINT FK_3D87488BD3CA542C FOREIGN KEY (lease_id) REFERENCES lease (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE charge_settlement DROP FOREIGN KEY FK_45249BC7D3CA542C');
        $this->addSql('ALTER TABLE deposit_movement DROP FOREIGN KEY FK_865D771D3CA542C');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76549213EC');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A769033212A');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76D3CA542C');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76F02F2DDF');
        $this->addSql('ALTER TABLE expense DROP FOREIGN KEY FK_2D3A8DA6549213EC');
        $this->addSql('ALTER TABLE expense_allocation DROP FOREIGN KEY FK_EC501C23F395DB7B');
        $this->addSql('ALTER TABLE expense_allocation DROP FOREIGN KEY FK_EC501C23D3CA542C');
        $this->addSql('ALTER TABLE expense_allocation DROP FOREIGN KEY FK_EC501C23C2B9C425');
        $this->addSql('ALTER TABLE inspection DROP FOREIGN KEY FK_F9F13485D3CA542C');
        $this->addSql('ALTER TABLE inspection_room DROP FOREIGN KEY FK_588D3287F02F2DDF');
        $this->addSql('ALTER TABLE lease DROP FOREIGN KEY FK_E6C77495549213EC');
        $this->addSql('ALTER TABLE lease_tenant DROP FOREIGN KEY FK_32081F82D3CA542C');
        $this->addSql('ALTER TABLE lease_tenant DROP FOREIGN KEY FK_32081F829033212A');
        $this->addSql('ALTER TABLE management_task DROP FOREIGN KEY FK_C6960C31549213EC');
        $this->addSql('ALTER TABLE management_task DROP FOREIGN KEY FK_C6960C31D3CA542C');
        $this->addSql('ALTER TABLE management_task DROP FOREIGN KEY FK_C6960C31F395DB7B');
        $this->addSql('ALTER TABLE meter DROP FOREIGN KEY FK_5E010CAE549213EC');
        $this->addSql('ALTER TABLE meter_reading DROP FOREIGN KEY FK_814A20F96E15CA9E');
        $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D866D9843');
        $this->addSql('ALTER TABLE receipt DROP FOREIGN KEY FK_5399B645866D9843');
        $this->addSql('ALTER TABLE rent_due DROP FOREIGN KEY FK_DF55668FD3CA542C');
        $this->addSql('ALTER TABLE rent_revision DROP FOREIGN KEY FK_3D87488BD3CA542C');
        $this->addSql('DROP TABLE audit_event');
        $this->addSql('DROP TABLE charge_settlement');
        $this->addSql('DROP TABLE deposit_movement');
        $this->addSql('DROP TABLE document');
        $this->addSql('DROP TABLE expense');
        $this->addSql('DROP TABLE expense_allocation');
        $this->addSql('DROP TABLE inspection');
        $this->addSql('DROP TABLE inspection_room');
        $this->addSql('DROP TABLE investor');
        $this->addSql('DROP TABLE lease');
        $this->addSql('DROP TABLE lease_tenant');
        $this->addSql('DROP TABLE management_task');
        $this->addSql('DROP TABLE meter');
        $this->addSql('DROP TABLE meter_reading');
        $this->addSql('DROP TABLE payment');
        $this->addSql('DROP TABLE receipt');
        $this->addSql('DROP TABLE rent_due');
        $this->addSql('DROP TABLE rent_revision');
        $this->addSql('DROP TABLE rental_property');
        $this->addSql('DROP TABLE tenant');
    }
}
