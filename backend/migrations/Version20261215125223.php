<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the tables, indexes and foreign keys generated from the Doctrine entities.
 */
final class Version20261215125223 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the Edena Plants schema';
    }

    /**
     * MySQL commits each schema change on its own, so a wrapping transaction would be useless.
     */
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE address (id INT AUTO_INCREMENT NOT NULL, street VARCHAR(100) NOT NULL, postal_code VARCHAR(10) NOT NULL, city VARCHAR(50) NOT NULL, country CHAR(2) NOT NULL, user_id INT NOT NULL, INDEX IDX_D4E6F81A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE care_tip (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(80) NOT NULL, content LONGTEXT NOT NULL, icon VARCHAR(30) NOT NULL, position SMALLINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE conversation (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, subject VARCHAR(120) NOT NULL, contact_name VARCHAR(101) NOT NULL, contact_email VARCHAR(180) NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_8A8E26E9A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE customer_order (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, total NUMERIC(8, 2) NOT NULL, payment_id VARCHAR(100) DEFAULT NULL, shipping_name VARCHAR(101) NOT NULL, shipping_street VARCHAR(100) NOT NULL, shipping_postal_code VARCHAR(10) NOT NULL, shipping_city VARCHAR(50) NOT NULL, shipping_country CHAR(2) NOT NULL, shipping_cost NUMERIC(8, 2) NOT NULL, user_id INT NOT NULL, status_id INT NOT NULL, UNIQUE INDEX UNIQ_3B1CE6A3AEA34913 (reference), UNIQUE INDEX UNIQ_3B1CE6A34C3A3BB (payment_id), INDEX idx_order_created_at (created_at), INDEX IDX_3B1CE6A3A76ED395 (user_id), INDEX IDX_3B1CE6A36BF700BD (status_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, read_at DATETIME DEFAULT NULL, content LONGTEXT NOT NULL, from_shop TINYINT NOT NULL, conversation_id INT NOT NULL, INDEX IDX_B6BD307F9AC0396 (conversation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_item (unit_price NUMERIC(8, 2) NOT NULL, quantity SMALLINT NOT NULL, order_id INT NOT NULL, plant_id INT NOT NULL, INDEX IDX_52EA1F098D9F6D38 (order_id), INDEX IDX_52EA1F091D935652 (plant_id), PRIMARY KEY (order_id, plant_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_status (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(30) NOT NULL, label VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_B88F75C977153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE plant (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, price NUMERIC(8, 2) NOT NULL, size_cm SMALLINT NOT NULL, stock INT NOT NULL, summary VARCHAR(255) NOT NULL, variety_id INT NOT NULL, status_id INT NOT NULL, INDEX IDX_AB030D7278C2BC47 (variety_id), INDEX IDX_AB030D726BF700BD (status_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE plant_photo (id INT AUTO_INCREMENT NOT NULL, path VARCHAR(255) NOT NULL, alt_text VARCHAR(150) NOT NULL, position SMALLINT NOT NULL, plant_id INT NOT NULL, INDEX IDX_E76D1D901D935652 (plant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE plant_status (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(30) NOT NULL, label VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_9890B49777153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE role (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(30) NOT NULL, label VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_57698A6A77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE species (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_A50FF7125E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_account (id INT AUTO_INCREMENT NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, banned_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, email VARCHAR(180) NOT NULL, first_name VARCHAR(50) NOT NULL, last_name VARCHAR(50) NOT NULL, role_id INT NOT NULL, UNIQUE INDEX UNIQ_253B48AEE7927C74 (email), INDEX IDX_253B48AED60322AC (role_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE variety (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, description LONGTEXT NOT NULL, species_id INT NOT NULL, UNIQUE INDEX UNIQ_38D691175E237E06 (name), INDEX IDX_38D69117B2A1D860 (species_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE address ADD CONSTRAINT FK_D4E6F81A76ED395 FOREIGN KEY (user_id) REFERENCES user_account (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E9A76ED395 FOREIGN KEY (user_id) REFERENCES user_account (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE customer_order ADD CONSTRAINT FK_3B1CE6A3A76ED395 FOREIGN KEY (user_id) REFERENCES user_account (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE customer_order ADD CONSTRAINT FK_3B1CE6A36BF700BD FOREIGN KEY (status_id) REFERENCES order_status (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307F9AC0396 FOREIGN KEY (conversation_id) REFERENCES conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F098D9F6D38 FOREIGN KEY (order_id) REFERENCES customer_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F091D935652 FOREIGN KEY (plant_id) REFERENCES plant (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE plant ADD CONSTRAINT FK_AB030D7278C2BC47 FOREIGN KEY (variety_id) REFERENCES variety (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE plant ADD CONSTRAINT FK_AB030D726BF700BD FOREIGN KEY (status_id) REFERENCES plant_status (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE plant_photo ADD CONSTRAINT FK_E76D1D901D935652 FOREIGN KEY (plant_id) REFERENCES plant (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_account ADD CONSTRAINT FK_253B48AED60322AC FOREIGN KEY (role_id) REFERENCES role (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE variety ADD CONSTRAINT FK_38D69117B2A1D860 FOREIGN KEY (species_id) REFERENCES species (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE address DROP FOREIGN KEY FK_D4E6F81A76ED395');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E9A76ED395');
        $this->addSql('ALTER TABLE customer_order DROP FOREIGN KEY FK_3B1CE6A3A76ED395');
        $this->addSql('ALTER TABLE customer_order DROP FOREIGN KEY FK_3B1CE6A36BF700BD');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307F9AC0396');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F098D9F6D38');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F091D935652');
        $this->addSql('ALTER TABLE plant DROP FOREIGN KEY FK_AB030D7278C2BC47');
        $this->addSql('ALTER TABLE plant DROP FOREIGN KEY FK_AB030D726BF700BD');
        $this->addSql('ALTER TABLE plant_photo DROP FOREIGN KEY FK_E76D1D901D935652');
        $this->addSql('ALTER TABLE user_account DROP FOREIGN KEY FK_253B48AED60322AC');
        $this->addSql('ALTER TABLE variety DROP FOREIGN KEY FK_38D69117B2A1D860');
        $this->addSql('DROP TABLE address');
        $this->addSql('DROP TABLE care_tip');
        $this->addSql('DROP TABLE conversation');
        $this->addSql('DROP TABLE customer_order');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE order_status');
        $this->addSql('DROP TABLE plant');
        $this->addSql('DROP TABLE plant_photo');
        $this->addSql('DROP TABLE plant_status');
        $this->addSql('DROP TABLE role');
        $this->addSql('DROP TABLE species');
        $this->addSql('DROP TABLE user_account');
        $this->addSql('DROP TABLE variety');
    }
}
