<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds what Doctrine mapping cannot describe: check constraints, SQL views and reference data.
 */
final class Version20261215130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add business constraints, SQL views and reference data';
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
        // Last line of defence: these rules hold even if a query bypasses the API.
        $this->addSql('ALTER TABLE plant
            ADD CONSTRAINT chk_plant_price CHECK (price >= 0),
            ADD CONSTRAINT chk_plant_stock CHECK (stock >= 0),
            ADD CONSTRAINT chk_plant_size CHECK (size_cm > 0)');
        $this->addSql('ALTER TABLE order_item
            ADD CONSTRAINT chk_order_item_quantity CHECK (quantity > 0),
            ADD CONSTRAINT chk_order_item_unit_price CHECK (unit_price >= 0)');
        $this->addSql('ALTER TABLE customer_order
            ADD CONSTRAINT chk_order_total CHECK (total >= 0),
            ADD CONSTRAINT chk_order_shipping_cost CHECK (shipping_cost >= 0)');

        // Safe to replay: existing rows are kept, because other tables may already use them.
        $this->addSql("INSERT INTO role (code, label) VALUES
            ('ROLE_ADMIN', 'Administrateur'),
            ('ROLE_CUSTOMER', 'Client')
            ON DUPLICATE KEY UPDATE label = VALUES(label)");
        $this->addSql("INSERT INTO plant_status (code, label) VALUES
            ('available', 'Disponible'),
            ('pre_order', 'Précommande'),
            ('acclimating', 'En acclimatation'),
            ('archived', 'Archivée')
            ON DUPLICATE KEY UPDATE label = VALUES(label)");
        $this->addSql("INSERT INTO order_status (code, label) VALUES
            ('pending', 'En attente'),
            ('confirmed', 'Validée'),
            ('preparing', 'En préparation'),
            ('shipped', 'En transit'),
            ('delivered', 'Reçue'),
            ('cancelled', 'Annulée')
            ON DUPLICATE KEY UPDATE label = VALUES(label)");

        $this->addSql('CREATE VIEW plant_catalog_view AS
            SELECT p.id, v.name AS variety, s.name AS species, p.price, p.size_cm, p.stock,
                   ps.code AS status,
                   (SELECT ph.path FROM plant_photo ph WHERE ph.plant_id = p.id ORDER BY ph.position LIMIT 1) AS cover
            FROM plant p
            INNER JOIN variety v ON v.id = p.variety_id
            INNER JOIN species s ON s.id = v.species_id
            INNER JOIN plant_status ps ON ps.id = p.status_id');
        $this->addSql("CREATE VIEW available_plant_view AS
            SELECT * FROM plant_catalog_view WHERE status = 'available' AND stock > 0");
        // The customer email is left out on purpose: tracking an order does not require it.
        $this->addSql('CREATE VIEW order_tracking_view AS
            SELECT o.id, o.reference, o.created_at, o.user_id, o.shipping_city, o.shipping_country,
                   os.code AS status, os.label AS status_label,
                   SUM(oi.quantity) AS units, o.shipping_cost, o.total
            FROM customer_order o
            INNER JOIN order_status os ON os.id = o.status_id
            INNER JOIN order_item oi ON oi.order_id = o.id
            GROUP BY o.id, os.id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP VIEW order_tracking_view');
        $this->addSql('DROP VIEW available_plant_view');
        $this->addSql('DROP VIEW plant_catalog_view');
        // Reference rows stay: accounts, plants and orders depend on them.
        $this->addSql('ALTER TABLE customer_order DROP CHECK chk_order_total, DROP CHECK chk_order_shipping_cost');
        $this->addSql('ALTER TABLE order_item DROP CHECK chk_order_item_quantity, DROP CHECK chk_order_item_unit_price');
        $this->addSql('ALTER TABLE plant DROP CHECK chk_plant_price, DROP CHECK chk_plant_stock, DROP CHECK chk_plant_size');
    }
}
