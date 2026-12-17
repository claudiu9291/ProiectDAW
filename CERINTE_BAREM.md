# Maparea proiectului AgroLocal pe baremul de evaluare

Fiecare criteriu din „Barem de evaluare – Proiect de dezvoltare web”, cu locul unde este implementat și cum se verifică.

## Nota 2 – Funcționalități de bază și arhitectura aplicației

| Criteriu | Implementare | Verificare |
|---|---|---|
| **01. Bază de date în 3NF** | `database/schema.sql` (MySQL) și `database/schema.sqlite.sql`: 9 tabele (`counties`, `localities`, `users`, `farmers`, `categories`, `eco_certificates`, `products`, `orders`, `order_items`). Fără dependențe tranzitive (județul este în `counties`), fără date derivate (prețul final și totalul comenzii se calculează), chei străine și constrângeri `CHECK`. Argumentarea este în `README.md` (secțiunea „Baza de date (3NF)”). | Diagrama ER din `README.md`; testul `RepositoryTest::testForeignKeysAreEnforced` |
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

## Nota 8 – SEO și plăți online

| Criteriu | Implementare |
|---|---|
| **01. SEO minimum 90 (Lighthouse)** | Scor Lighthouse SEO **100** pe pagina principală, catalog, pagina de produs și „Despre noi”. `views/layouts/main.php`: `lang="ro"`, `title` și `meta description` unice, `meta robots` (`noindex` pe paginile private și pe rezultatele căutărilor), `link rel="canonical"`, Open Graph și Twitter Card, date structurate JSON-LD (`Organization`, `WebSite` cu căutare, `ItemList`, `Product` cu preț și stoc, `BreadcrumbList`). `SeoController`: `/robots.txt` și `/sitemap.xml` generat din baza de date. Imagini cu `alt`, un singur `h1` pe pagină. Teste în `HttpKernelTest`. |
| **02. Plăți cu Stripe** | Butonul „Plătește online cu cardul” de pe pagina produsului → `CheckoutController::create` creează comanda „în așteptare” și sesiunea **Stripe Checkout** (`src/Payments/StripeCheckoutGateway.php`, SDK `stripe/stripe-php`). La întoarcere, plata este **verificată pe server** la Stripe (nu din URL); abia atunci comanda devine „plătită” și stocul scade (o singură dată). Webhook `/stripe/webhook` cu **semnătură verificată** pentru confirmarea directă de la Stripe. Cheile se citesc din `STRIPE_SECRET_KEY` / `STRIPE_WEBHOOK_SECRET` (mod test); fără cheie se folosește `DemoCheckoutGateway` pentru rulare locală. Teste: `CheckoutTest`, `PaymentGatewayTest`. |

## Nota 9 – Securitate (I)

| Criteriu | Implementare |
|---|---|
| **01. CSRF** | `src/Security/CsrfProtection.php`: token per sesiune în fiecare formular POST (`View::csrfField()`), verificat cu `hash_equals` de kernel (`App::dispatch`) pentru toate cererile POST; tokenul se reînnoiește la autentificare. Cererile fără token valid sunt respinse (419) și înregistrate în jurnal (`CSRF_REJECTED`). Teste: `CsrfProtectionTest`, `HttpKernelTest`. |
| **02. XSS** | Ieșire: toate valorile afișate trec prin `e()` (`htmlspecialchars` cu `ENT_QUOTES`). Intrare: `InputSanitizer` elimină HTML-ul din nume, descrieri și numele fermei. JSON-LD codificat cu `JSON_HEX_TAG`. Content-Security-Policy fără `unsafe-inline` (nota 10). Teste: `XssProtectionTest`, `HttpKernelTest`. |
| **03. SQL Injection** | Toate interogările folosesc PDO cu **prepared statements** și parametri legați (`src/Repositories`); `PDO::ATTR_EMULATE_PREPARES = false`. Atacuri testate pe autentificare, căutare și parametrii din rute: `tests/Integration/SqlInjectionTest.php`. |
| **04. Încărcare fișiere maximum 12 MB** | `src/Security/ImageUpload.php` (`MAX_BYTES = 12 MB`), verificat și în browser (`app.js`), în formular (`MAX_FILE_SIZE`), în PHP (`upload_max_filesize = 12M`) și în Apache (`LimitRequestBody`). |
| **05. Doar extensii aprobate** | Doar `.jpg`, `.jpeg`, `.png`: se verifică extensia (una singură, fără `.php.jpg`), tipul MIME real (`finfo`) și conținutul imaginii; fișierul primește un nume aleator. Teste: `ImageUploadTest`, `HttpKernelTest`. |

## Nota 10 – Securitate (II)

| Criteriu | Implementare |
|---|---|
| **01. Rate limit (100 cereri / minut)** | `src/Security/RateLimiter.php`: fereastră glisantă per IP; la a 101-a cerere într-un minut IP-ul este blocat 60 de secunde cu **429 Too Many Requests** și antetul `Retry-After`; evenimentul `RATE_LIMITED` intră în jurnal. Limitele sunt configurabile (`RATE_LIMIT_*`). Teste: `RateLimiterTest`, `HttpKernelTest`. |
| **02. CAPTCHA** | `src/Security/ImageCaptcha.php`: imagine PNG generată pe server (GD), cu zgomot și distorsionare, 5 caractere, valabilă 5 minute și de unică folosință, la autentificare și înregistrare (`/captcha.png`, buton de reîmprospătare). Teste: `ImageCaptchaTest`, `HttpKernelTest`. |
| **03. Anti-steganografie** | Fiecare fotografie încărcată este **re-encodată** cu GD (JPEG nou, fără metadate EXIF, comentarii sau biții ascunși în pixeli), după ce sunt respinse fișierele cu cod (`<?php`, `<script`), arhive/executabile lipite (ZIP, RAR, PDF, ELF...) sau date după sfârșitul imaginii. Testul `ImageUploadTest` ascunde un mesaj în biții LSB și verifică faptul că dispare. |
| **04. Security Headers nota A** | `src/Security/SecurityHeaders.php`: `Content-Security-Policy` cu **nonce per cerere** (fără `unsafe-inline`), `Strict-Transport-Security`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy`; ascunse `X-Powered-By` și versiunea Apache (`ServerTokens Prod`). Verificate în teste și în smoke testul din CI. |
| **05. Protecție .htaccess** | `public/.htaccess`: fără listarea directoarelor, interzise fișierele ascunse (`.env`, `.htaccess`), de configurare, jurnalele, bazele de date și backup-urile, orice script PHP în afară de `index.php`, metodele HTTP în afară de GET/HEAD/POST, cereri peste 13 MB. `public/uploads/.htaccess`: doar imagini, PHP dezactivat. `.htaccess` în rădăcină și `Require all denied` în `src`, `views`, `storage`, `database`, `tests` pentru găzduirile fără folder `public`. Verificate în CI (403 pe `/.htaccess`, `/composer.json`, un `.php` din `uploads`). |
