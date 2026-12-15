# Database

MySQL 8.4, managed by Doctrine migrations. Tables and columns are named in English.

The [diagrams](../diagrams/README.md) show the conceptual and logical data models.

## Logical data model

Primary keys are in bold, foreign keys start with `#`.

| Table | Columns |
| --- | --- |
| `role` | **id**, code, label |
| `user_account` | **id**, email, password, first_name, last_name, created_at, banned_at, deleted_at, #role_id |
| `address` | **id**, street, postal_code, city, country, #user_id |
| `species` | **id**, name |
| `variety` | **id**, name, description, #species_id |
| `plant_status` | **id**, code, label |
| `plant` | **id**, price, size_cm, stock, summary, created_at, #variety_id, #status_id |
| `plant_photo` | **id**, path, alt_text, position, #plant_id |
| `order_status` | **id**, code, label |
| `customer_order` | **id**, reference, created_at, total, shipping_cost, payment_id, shipping address (5 columns), #user_id, #status_id |
| `order_item` | **#order_id, #plant_id**, quantity, unit_price |
| `care_tip` | **id**, title, content, icon, position |
| `conversation` | **id**, subject, contact_name, contact_email, created_at, #user_id (optional) |
| `message` | **id**, content, from_shop, created_at, read_at, #conversation_id |

## Design choices

- **Stock on the plant.** A plant is a variety in a given size, with a number of units. A check
  constraint refuses a negative stock, whatever the source of the query.
- **Prices copied on the order line.** `unit_price` keeps the amount paid. Changing the price of a
  plant never changes a past order.
- **Delivery address copied on the order**, for the same reason: a customer can edit or delete an
  address without altering the history.
- **Species separated from variety.** The species name is stored once (third normal form) and feeds
  the first catalogue filter.
- **No cart table.** The cart lives in the browser until the order is placed.
- **Accounts are anonymised, not deleted**, when orders exist: accounting records must be kept
  while personal data is erased.

## Views

| View | Purpose |
| --- | --- |
| `plant_catalog_view` | Plants with their variety, species, status and cover photo |
| `available_plant_view` | Plants on sale and in stock |
| `order_tracking_view` | Order status, number of units and total, without the customer email |

## Commands

| Command (in `backend/`) | Purpose |
| --- | --- |
| `composer db:seed` | Migrate the development database and reload the sample data |
| `composer db:test` | Same for the PHPUnit database |

`composer db:seed` erases the development data first. It must never be used in production.

More examples in [queries.sql](queries.sql).
