-- Sample queries for the Edena Plants database (MySQL 8.4).
-- Run them on the sample data: composer db:seed

-- 1. Catalogue: Monstera on sale, cheapest first.
SELECT variety, price, size_cm, stock
FROM available_plant_view
WHERE species = 'Monstera'
ORDER BY price;

-- 2. Detail of an order: five tables joined, with the price paid at the time.
SELECT o.reference, u.first_name, v.name AS variety, oi.quantity, oi.unit_price,
       oi.quantity * oi.unit_price AS line_total, os.label AS status
FROM customer_order o
INNER JOIN user_account u ON u.id = o.user_id
INNER JOIN order_status os ON os.id = o.status_id
INNER JOIN order_item oi ON oi.order_id = o.id
INNER JOIN plant p ON p.id = oi.plant_id
INNER JOIN variety v ON v.id = p.variety_id
ORDER BY o.created_at DESC, v.name;

-- 3. Best sellers: units sold and revenue per variety, cancelled orders excluded.
SELECT v.name AS variety, SUM(oi.quantity) AS units_sold,
       SUM(oi.quantity * oi.unit_price) AS revenue
FROM order_item oi
INNER JOIN customer_order o ON o.id = oi.order_id
INNER JOIN order_status os ON os.id = o.status_id AND os.code <> 'cancelled'
INNER JOIN plant p ON p.id = oi.plant_id
INNER JOIN variety v ON v.id = p.variety_id
GROUP BY v.id
ORDER BY units_sold DESC;

-- 4. Low stock: plants on sale that need a new batch soon.
SELECT variety, size_cm, stock
FROM available_plant_view
WHERE stock <= 3
ORDER BY stock;

-- 5. Customers who never ordered.
SELECT u.id, u.first_name
FROM user_account u
INNER JOIN role r ON r.id = u.role_id AND r.code = 'ROLE_CUSTOMER'
LEFT JOIN customer_order o ON o.user_id = u.id
WHERE o.id IS NULL;
