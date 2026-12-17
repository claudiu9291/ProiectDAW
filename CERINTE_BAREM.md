# Maparea proiectului AgroLocal pe baremul de evaluare

Fiecare criteriu din „Barem de evaluare – Proiect de dezvoltare web”, cu locul unde este implementat și cum se verifică.

## Nota 2 – Funcționalități de bază și arhitectura aplicației

| Criteriu | Implementare | Verificare |
|---|---|---|
| **01. Bază de date în 3NF** | `database/schema.sql` (MySQL) și `database/schema.sqlite.sql`: 9 tabele (`counties`, `localities`, `users`, `farmers`, `categories`, `eco_certificates`, `products`, `orders`, `order_items`). Fără dependențe tranzitive (județul este în `counties`), fără date derivate (prețul final și totalul comenzii se calculează), chei străine și constrângeri `CHECK`. Argumentarea este în antetul `schema.sql`. | Diagrama ER din `README.md`; testul `RepositoryTest::testForeignKeysAreEnforced` |
| **02. Minimum 4 scenarii complete** | 9 scenarii: înregistrare, autentificare, catalog + căutare, detalii produs, **adăugare**, **editare**, **ștergere** produs, istoric comenzi, administrare roluri (lista din `README.md`). | `/produse`, `/produse/adauga`, `/fermier/produse`, `/comenzi`, `/admin` |
| **03. Arhitectură MVC / Repository** | Front Controller `public/index.php` → `src/Core/App.php` → `Router` → `src/Controllers/*` → `src/Repositories/*` (Repository peste PDO, prin interfețele din `src/Contracts`) → `views/*` (View). Plus Factory (`ProductFactory`) și Dependency Injection (`Container`). | Structura de directoare |
| **04. Imagini, text, tabele, linkuri** | Imagini: carusel, carduri produs, ilustrații SVG. Tabele: calendarul recoltelor și comparația tipurilor (`/despre`), specificații produs, „Produsele mele”, comenzi, admin, jurnal. Linkuri interne și externe (MADR, EUR-Lex). | `/despre`, `/produs/miere-bio-de-salcam` |

## Nota 3 – Programare orientată pe obiecte și controlul accesului

| Criteriu | Implementare |
|---|---|
| **01. Minimum 3 clase** | Peste 25 de clase în `src/` (modele, controllere, repository-uri, nucleu, excepții). |
| **02. Interfață definită și folosită** | `ProductRepositoryInterface`, `UserRepositoryInterface`, `OrderRepositoryInterface` (implementate de repository-urile PDO și, în teste, de `InMemoryUserRepository`). |
| **03. Autentificare** | `src/Security/AuthService.php`: parole `password_hash`/`password_verify` (bcrypt), regenerarea ID-ului de sesiune la login, cookie `HttpOnly` + `SameSite`. |
| **04. Autorizare pe roluri** | `src/Models/Role.php` (client / fermier / admin, cu permisiuni), rute protejate cu `roles`/`auth` în `App::registerRoutes()`, verificarea proprietății (`User::canManageProduct`: fermierul își editează doar produsele lui). Accesul interzis întoarce 403. |

## Nota 4 – Concepte OOP și elemente interactive

| Criteriu | Implementare |
|---|---|
| **01. Moștenire** | `AbstractProduct` → `BioProduct` / `TraditionalProduct` (polimorfism în `calculateFinalPrice()`); `Controller` → 7 controllere; `AppException` → 5 excepții. |
| **02. Minimum 2 tipuri de excepții tratate** | `InvalidArgumentException` (validare modele), `ValidationException`, `AuthenticationException`, `AuthorizationException`, `NotFoundException`, `MethodNotAllowedException`, `PDOException`, tratate în `App::handleException()` și în controllere. |
| **03. Carusel de imagini** | Bootstrap Carousel cu 3 imagini, autoplay, indicatori și controale (`views/home/index.php`). |
| **04. Animație** | `public/assets/css/animations.css`: `@keyframes` fadeUp, zoomIn, float, pulseRing, slideDown, apariție la derulare (IntersectionObserver în `app.js`), cu `prefers-reduced-motion`. |

## Nota 5 – Stilizare și design responsive

| Criteriu | Implementare |
|---|---|
| **01. ≥ 2 fișiere CSS, ≥ 10 proprietăți** | 3 fișiere proprii: `main.css`, `animations.css`, `responsive.css`, cu zeci de proprietăți distincte (grid, flex, transform, transition, box-shadow, aspect-ratio, object-fit, backdrop-filter etc.). |
| **02. Responsive** | Bootstrap 5 + `responsive.css` cu breakpoint-uri pentru desktop mare, laptop, tabletă (≤ 991px), telefon (≤ 575px), telefon în mod peisaj și imprimare. Meniul se restrânge pe mobil. |

## Nota 6 – Testare și automatizare

| Criteriu | Implementare |
|---|---|
| **01. Minimum 5 teste unitare** | `tests/Unit`: teste pentru produse (preț, reducere bio, validare), autentificare, roluri și router + `tests/Integration` (SQLite în memorie și kernel HTTP: login, 403, 404, publicare produs). |
| **02. Git** | Repository `github.com/claudiu9291/ProiectDAW`. |
| **03. GitHub Actions** | `.github/workflows/ci-cd.yml`: lint, teste unitare și de integrare pe PHP 8.2 și 8.3, build Docker + smoke test. |

## Nota 7 – Monitorizare și publicare

| Criteriu | Implementare |
|---|---|
| **01. Logging în fișier, consultabil ulterior** | `src/Logging/FileActivityLogger.php` (implementează `ActivityLoggerInterface`) scrie în `storage/logs/activity.log` câte o linie JSON per acțiune: dată, nivel, acțiune, utilizator, IP, cerere și detalii. Se înregistrează autentificările (reușite și eșuate), deconectarea, înregistrarea, adăugarea/editarea/ștergerea produselor, căutările, schimbările de rol, accesul interzis (403), paginile inexistente (404), erorile și vizualizările de pagini. Parolele sunt înlocuite cu `***`. Consultare și filtrare în `/admin/jurnal`, descărcare din `/admin/jurnal/descarca` (doar administratorul). Teste: `FileActivityLoggerTest`, `HttpKernelTest`. |
| **02. Hosting** | Publicare pe Render din `Dockerfile` (PHP 8.2 + Apache), configurată în `render.yaml`, cu deploy automat la fiecare push pe `main`. `docker/start.sh` adaptează portul Apache la variabila `PORT` dată de Render. Instrucțiuni în `README.md`. |

## Nota 8 – Nota 10

SEO și plățile online (nota 8) și cerințele de securitate (notele 9 și 10) urmează să fie implementate.
