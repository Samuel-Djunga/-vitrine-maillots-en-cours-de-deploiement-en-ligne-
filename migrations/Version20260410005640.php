<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260410005640 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart DROP session_id, DROP updated_at, CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE `order` ADD updated_at DATETIME DEFAULT NULL, DROP stripe_client_secret, CHANGE shipping_postal_code shipping_postal_code VARCHAR(20) DEFAULT NULL, CHANGE shipping_city shipping_city VARCHAR(120) DEFAULT NULL, CHANGE shipping_country shipping_country VARCHAR(120) DEFAULT NULL, CHANGE shipping_phone shipping_phone VARCHAR(30) DEFAULT NULL, CHANGE shipping_method shipping_method VARCHAR(20) DEFAULT \'standard\' NOT NULL, CHANGE subtotal subtotal DOUBLE PRECISION NOT NULL, CHANGE shipping_cost shipping_cost DOUBLE PRECISION NOT NULL, CHANGE total total DOUBLE PRECISION NOT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE order_item CHANGE unit_price unit_price DOUBLE PRECISION NOT NULL, CHANGE size size VARCHAR(20) DEFAULT NULL, CHANGE product_name product_name VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart ADD session_id VARCHAR(100) DEFAULT NULL, ADD updated_at DATETIME NOT NULL, CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `order` ADD stripe_client_secret VARCHAR(255) DEFAULT NULL, DROP updated_at, CHANGE subtotal subtotal NUMERIC(10, 2) NOT NULL, CHANGE shipping_cost shipping_cost NUMERIC(10, 2) NOT NULL, CHANGE total total NUMERIC(10, 2) NOT NULL, CHANGE shipping_method shipping_method VARCHAR(20) NOT NULL, CHANGE shipping_postal_code shipping_postal_code VARCHAR(10) DEFAULT NULL, CHANGE shipping_city shipping_city VARCHAR(100) DEFAULT NULL, CHANGE shipping_country shipping_country VARCHAR(60) DEFAULT NULL, CHANGE shipping_phone shipping_phone VARCHAR(20) DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE order_item CHANGE product_name product_name VARCHAR(200) NOT NULL, CHANGE unit_price unit_price NUMERIC(10, 2) NOT NULL, CHANGE size size VARCHAR(10) DEFAULT NULL');
    }
}
