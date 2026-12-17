# 🌾 AgroLocal – piața online a fermierilor români

Aplicație web **PHP 8.2 (MVC + Repository)** în care fermierii își vând produsele direct clienților.
Produsele **bio certificate RO-ECO** primesc automat 5% reducere.

> Maparea pe baremul de evaluare este în **[CERINTE_BAREM.md](CERINTE_BAREM.md)**.

---

## Funcționalități (scenarii de utilizare)

| # | Scenariu | Cine | Unde |
|---|----------|------|------|
| 1 | Înregistrare cont (client / fermier) | vizitator | `/inregistrare` |
| 2 | Autentificare / deconectare (bcrypt, regenerare sesiune) | toți | `/autentificare` |
| 3 | Vizualizare catalog, căutare, filtrare pe categorii, paginare | toți | `/produse` |
| 4 | Detalii produs (tabel specificații, produse similare) | toți | `/produs/{slug}` |
| 5 | Adăugare produs | fermier | `/produse/adauga` |
| 6 | Editare produs | fermier (propriile) / admin (toate) | `/produse/{id}/editare` |
| 7 | Ștergere produs (arhivare dacă există comenzi) | fermier / admin | `/fermier/produse` |
| 8 | Istoric comenzi | utilizator autentificat | `/comenzi` |
| 9 | Administrare: statistici, schimbare roluri, toate comenzile | admin | `/admin` |
| 10 | Jurnal de activitate (filtrare + descărcare fișier log) | admin | `/admin/jurnal` |
| 11 | Cumpărare produs cu plată online prin Stripe Checkout | utilizator autentificat | `/produs/{slug}` → `/checkout` |

## Conturi demo

Create automat din datele demonstrative (`database/schema*.sql`) – **doar pentru mediul de test**:

| Rol | Email | Parolă |
|-----|-------|--------|
| Administrator | `admin@agrolocal.ro` | `Admin!2026` |
| Fermier (Ferma Bio Hărman) | `fermier@agrolocal.ro` | `Fermier!2026` |
| Fermier (Livada Voinești) | `livada@agrolocal.ro` | `Fermier!2026` |
| Client | `client@agrolocal.ro` | `Client!2026` |

---

## Arhitectură

```
ProiectDAW/
├── public/                    # DocumentRoot – singurul director accesibil din web
│   ├── index.php              # Front Controller
│   ├── .htaccess              # rescriere URL către Front Controller
│   ├── assets/css/            # main.css, animations.css, responsive.css
│   ├── assets/js/app.js       # confirmare ștergere, previzualizare preț, câmpuri fermier, reveal
│   └── uploads/               # imaginile produselor
├── src/
│   ├── Core/                  # App (kernel), Router, Request, Response, View, Session, Container, Env
│   ├── Controllers/           # Controller (abstract) + Home, Product, Auth, Order, Admin
│   ├── Models/                # AbstractProduct → BioProduct / TraditionalProduct, ProductFactory, User, Role, Order
│   ├── Contracts/             # interfețe: ProductRepository, UserRepository, OrderRepository, ActivityLogger
│   ├── Repositories/          # implementări PDO (prepared statements)
│   ├── Logging/               # FileActivityLogger (jurnal în storage/logs/activity.log)
│   ├── Security/              # AuthService
│   └── Exceptions/            # AppException → Validation, Authentication, Authorization, NotFound, MethodNotAllowed
├── views/                     # șabloane (layout, partials, pagini)
├── database/                  # schema.sql (MySQL, 3NF) + schema.sqlite.sql
├── storage/                   # database.sqlite (creată automat), logs/activity.log
├── tests/                     # Unit (PHPUnit) + Integration (SQLite în memorie, kernel HTTP)
└── .github/workflows/         # ci-cd.yml (teste + build Docker)
```

Fluxul unei cereri: `public/index.php` → `App::handle()` → sesiune → **Router** →
verificare **rol** → Controller → Repository (PDO) → View → jurnal de activitate.

### Baza de date (3NF)

```mermaid
erDiagram
    counties ||--o{ localities : "are"
    localities ||--o{ farmers : "localizează"
    users ||--o| farmers : "profil fermă"
    users ||--o{ orders : "plasează"
    farmers ||--o{ products : "vinde"
    categories ||--o{ products : "grupează"
    eco_certificates ||--o{ products : "certifică"
    orders ||--|{ order_items : "conține"
    products ||--o{ order_items : "apare în"
```

Argumentare 3NF:

- **1NF:** toate atributele sunt atomice (fără liste sau coloane repetitive);
- **2NF:** singura cheie compusă (`order_items`) are atributele dependente de întreaga cheie (`unit_price` este prețul din momentul cumpărării);
- **3NF:** nu există dependențe tranzitive: județul este în `counties` (localitate → județ), numele fermei și al categoriei se obțin prin JOIN, iar prețul final și totalul comenzii sunt calculate, nu stocate.

---

## Rulare

### Varianta 1 – Docker (PHP 8.2 + Apache + MySQL 8)

```bash
docker compose up -d --build
```

Aplicația: **http://localhost:8000** (MySQL este inițializat automat din `database/schema.sql`).

### Varianta 2 – PHP local (SQLite, fără configurare)

```bash
composer install
php -S localhost:8000 -t public public/index.php
```

La prima cerere se creează automat `storage/database.sqlite` cu datele demo.

---

## Teste

```bash
vendor/bin/phpunit --testdox            # toate testele
vendor/bin/phpunit --testsuite Unit     # doar testele unitare
```

Testele rulează automat în GitHub Actions (`.github/workflows/ci-cd.yml`) pe PHP 8.2 și 8.3, urmate de build-ul imaginii Docker și un smoke test (pagina principală cu carusel, catalogul).

## Publicare (hosting) pe Render

Aplicația este publicată pe [Render](https://render.com) din `Dockerfile` (PHP 8.2 + Apache), pe planul gratuit:

1. Render → **New → Blueprint** → se alege repository-ul; `render.yaml` creează serviciul web `agrolocal`.
2. Render construiește imaginea și pornește containerul; `docker/start.sh` face ca Apache să asculte pe portul
   primit de la Render (variabila `PORT`).
3. La fiecare push pe `main`, site-ul este republicat automat.

### Plăți Stripe (mod test)

În Render → **Environment** se completează `STRIPE_SECRET_KEY` (cheia `sk_test_...` din Stripe Dashboard → Developers
→ API keys) și, pentru confirmarea prin webhook, `STRIPE_WEBHOOK_SECRET` (endpoint `https://<site>/stripe/webhook`,
evenimentul `checkout.session.completed`). Plata se testează cu cardul de test Stripe `4242 4242 4242 4242`, orice dată
viitoare și orice CVC. Fără cheie, aplicația folosește procesatorul demonstrativ (plata este simulată).

Baza de date este SQLite, creată automat la pornire cu datele demo. Pe planul gratuit discul nu este persistent,
deci datele noi și jurnalul de activitate se resetează la fiecare redeploy sau repornire.

