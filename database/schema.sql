-- =============================================================================
-- AgroLocal – schema relațională MySQL 8 / MariaDB 10.4+ – a treia formă normală (3NF)
-- Încărcată automat de containerul MySQL din docker-compose.yml.
-- Varianta SQLite echivalentă (folosită implicit și în teste): database/schema.sqlite.sql
--
-- Argumentare 3NF:
--  * 1NF: toate atributele sunt atomice (fără liste/coloane repetitive);
--  * 2NF: singura cheie compusă (order_items) are atributele dependente de întreaga cheie;
--  * 3NF: nu există dependențe tranzitive – județul este în `counties` (localitate -> județ),
--         numele fermei/categoriei se obțin prin JOIN, prețul final și totalul comenzii sunt calculate,
--         nu stocate.
-- =============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items, orders, products, eco_certificates, categories, farmers, users, localities, counties;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE counties (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_counties_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE localities (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    county_id INT UNSIGNED NOT NULL,
    name      VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_localities_county_name (county_id, name),
    CONSTRAINT fk_localities_county FOREIGN KEY (county_id) REFERENCES counties (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'customer',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT chk_users_role CHECK (role IN ('customer', 'farmer', 'admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE farmers (
    user_id     INT UNSIGNED NOT NULL,
    farm_name   VARCHAR(120) NOT NULL,
    locality_id INT UNSIGNED NULL,
    description TEXT NULL,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_farmers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_farmers_locality FOREIGN KEY (locality_id) REFERENCES localities (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80)  NOT NULL,
    slug VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE eco_certificates (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(30)  NOT NULL,
    issuing_body VARCHAR(120) NULL,
    valid_until  DATE NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_eco_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    farmer_id          INT UNSIGNED NOT NULL,
    category_id        INT UNSIGNED NOT NULL,
    eco_certificate_id INT UNSIGNED NULL,
    name               VARCHAR(120) NOT NULL,
    slug               VARCHAR(150) NOT NULL,
    description        TEXT NOT NULL,
    base_price         DECIMAL(10, 2) NOT NULL,
    stock              INT UNSIGNED NOT NULL DEFAULT 0,
    unit               VARCHAR(20) NOT NULL DEFAULT 'buc',
    image_filename     VARCHAR(255) NOT NULL,
    is_active          TINYINT(1) NOT NULL DEFAULT 1,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_slug (slug),
    KEY idx_products_farmer (farmer_id),
    KEY idx_products_category (category_id),
    CONSTRAINT chk_products_price CHECK (base_price > 0),
    CONSTRAINT fk_products_farmer FOREIGN KEY (farmer_id) REFERENCES farmers (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT,
    CONSTRAINT fk_products_eco FOREIGN KEY (eco_certificate_id) REFERENCES eco_certificates (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           INT UNSIGNED NOT NULL,
    status            VARCHAR(20) NOT NULL DEFAULT 'pending',
    payment_provider  VARCHAR(20) NOT NULL,
    payment_reference VARCHAR(255) NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at           DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_reference (payment_reference),
    KEY idx_orders_user (user_id),
    CONSTRAINT chk_orders_status CHECK (status IN ('pending', 'paid', 'cancelled')),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    order_id   INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity   INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (order_id, product_id),
    CONSTRAINT chk_items_qty CHECK (quantity > 0),
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Date demonstrative (conturile demo sunt documentate în README.md)
-- =============================================================================
INSERT INTO counties (id, name) VALUES (1, 'Brașov'), (2, 'Dâmbovița'), (3, 'Cluj'), (4, 'Vrancea');
INSERT INTO localities (id, county_id, name) VALUES
    (1, 1, 'Hărman'), (2, 1, 'Moieciu'), (3, 1, 'Brașov'),
    (4, 2, 'Voinești'), (5, 3, 'Cluj-Napoca'), (6, 4, 'Focșani');

INSERT INTO users (id, name, email, password_hash, role) VALUES
    (1, 'Admin AgroLocal', 'admin@agrolocal.ro', '{{HASH_ADMIN}}', 'admin'),
    (2, 'Gheorghe Hărman', 'fermier@agrolocal.ro', '{{HASH_FARMER}}', 'farmer'),
    (3, 'Maria Popa', 'client@agrolocal.ro', '{{HASH_CLIENT}}', 'customer'),
    (4, 'Ana Voinea', 'livada@agrolocal.ro', '{{HASH_FARMER}}', 'farmer');

INSERT INTO farmers (user_id, farm_name, locality_id, description) VALUES
    (2, 'Ferma Bio Hărman', 1, 'Fermă de familie din Țara Bârsei: stupină, legume și lactate tradiționale.'),
    (4, 'Livada Voinești', 4, 'Livadă de meri și găini crescute liber în bazinul pomicol Voinești.');

INSERT INTO categories (id, name, slug) VALUES
    (1, 'Miere și apicultură', 'miere-apicultura'),
    (2, 'Legume', 'legume'),
    (3, 'Fructe', 'fructe'),
    (4, 'Lactate', 'lactate'),
    (5, 'Ouă', 'oua');

INSERT INTO eco_certificates (id, code, issuing_body, valid_until) VALUES
    (1, 'RO-ECO-451', 'Ecoinspect', '2027-12-31'),
    (2, 'RO-ECO-102', 'CertRom', '2027-12-31'),
    (3, 'RO-ECO-307', 'Bio Garantie', '2027-06-30');

INSERT INTO products (id, farmer_id, category_id, eco_certificate_id, name, slug, description, base_price, stock, unit, image_filename, created_at) VALUES
    (1, 2, 1, 1, 'Miere Bio de Salcâm', 'miere-bio-de-salcam', 'Miere de salcâm extrasă la rece, cristalizare lentă, borcan de 500 g. Recoltă 2026.', 45.00, 30, 'borcan', 'default_honey.jpg', '2026-11-01 09:00:00'),
    (2, 2, 2, 2, 'Roșii Inimă de Bou', 'rosii-inima-de-bou', 'Roșii cărnoase din soiuri vechi, cultivate în solar fără pesticide de sinteză.', 20.00, 100, 'kg', 'default_tomatoes.jpg', '2026-11-02 09:00:00'),
    (3, 4, 3, 3, 'Mere Ionatan de Voinești', 'mere-ionatan-de-voinesti', 'Mere crocante, acrișoare, culese manual din livada certificată ecologic.', 6.50, 250, 'kg', 'assets/img/products/mere.svg', '2026-11-03 09:00:00'),
    (4, 2, 4, NULL, 'Brânză de Burduf Tradițională', 'branza-de-burduf-traditionala', 'Brânză frământată după rețeta ciobanilor din Moieciu, maturată în coajă de brad.', 48.00, 15, 'kg', 'assets/img/products/branza.svg', '2026-11-04 09:00:00'),
    (5, 4, 5, NULL, 'Ouă de Țară (10 bucăți)', 'oua-de-tara-10-bucati', 'Ouă de la găini crescute liber, hrănite cu porumb și grâu din gospodărie.', 18.00, 40, 'buc', 'assets/img/products/oua.svg', '2026-11-05 09:00:00');

INSERT INTO orders (id, user_id, status, payment_provider, payment_reference, created_at, paid_at) VALUES
    (1, 3, 'paid', 'demo', 'demo_cs_seed000000000000000000001', '2026-11-10 12:30:00', '2026-11-10 12:31:10');
INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
    (1, 1, 2, 42.75),
    (1, 3, 3, 6.18);
