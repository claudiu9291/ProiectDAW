-- =============================================================================
-- AgroLocal – schema relațională (SQLite) – normalizată în a treia formă normală (3NF)
-- Folosită automat de aplicație la prima rulare (storage/database.sqlite) și în teste.
-- Varianta MySQL echivalentă: database/schema.sql
-- =============================================================================
PRAGMA foreign_keys = ON;

-- Județe și localități: localitatea determină județul => tabele separate (fără dependență tranzitivă)
CREATE TABLE counties (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE localities (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    county_id INTEGER NOT NULL REFERENCES counties(id) ON DELETE RESTRICT,
    name      TEXT NOT NULL,
    UNIQUE (county_id, name)
);

-- Utilizatori (autentificare + rol pentru autorizare)
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'farmer', 'admin')),
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Profilul de fermă (relație 1:1 cu users; cheia primară este chiar user_id)
CREATE TABLE farmers (
    user_id     INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    farm_name   TEXT NOT NULL,
    locality_id INTEGER REFERENCES localities(id) ON DELETE SET NULL,
    description TEXT
);

CREATE TABLE categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    slug TEXT NOT NULL UNIQUE
);

-- Certificatele ecologice RO-ECO (un certificat poate acoperi mai multe produse)
CREATE TABLE eco_certificates (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    code         TEXT NOT NULL UNIQUE,
    issuing_body TEXT,
    valid_until  TEXT
);

-- Produse: prețul final NU este stocat (se calculează în clasa BioProduct/TraditionalProduct),
-- iar numele fermei/categoriei se obțin prin JOIN => fără date derivate sau redundante.
CREATE TABLE products (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    farmer_id          INTEGER NOT NULL REFERENCES farmers(user_id) ON DELETE CASCADE,
    category_id        INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    eco_certificate_id INTEGER REFERENCES eco_certificates(id) ON DELETE SET NULL,
    name               TEXT NOT NULL,
    slug               TEXT NOT NULL UNIQUE,
    description        TEXT NOT NULL DEFAULT '',
    base_price         NUMERIC NOT NULL CHECK (base_price > 0),
    stock              INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    unit               TEXT NOT NULL DEFAULT 'buc',
    image_filename     TEXT NOT NULL,
    is_active          INTEGER NOT NULL DEFAULT 1,
    created_at         TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TEXT
);
CREATE INDEX idx_products_farmer ON products(farmer_id);
CREATE INDEX idx_products_category ON products(category_id);

-- Comenzi: totalul se calculează din order_items (nu este stocat redundant)
CREATE TABLE orders (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id           INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status            TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'cancelled')),
    payment_provider  TEXT NOT NULL,
    payment_reference TEXT UNIQUE,
    created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at           TEXT
);
CREATE INDEX idx_orders_user ON orders(user_id);

-- Liniile comenzii: cheie compusă; unit_price = prețul din momentul cumpărării (depinde de întreaga cheie)
CREATE TABLE order_items (
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    unit_price NUMERIC NOT NULL CHECK (unit_price > 0),
    PRIMARY KEY (order_id, product_id)
);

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
