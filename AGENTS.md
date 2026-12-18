# AGENTS.md

Ten plik jest przewodnikiem dla agentów AI pracujących w repozytorium **VinoKeep** (`my-app`). Przed wprowadzeniem zmian przeczytaj go razem z `README.md` i sprawdź aktualny stan kodu. Nie zakładaj, że opisana funkcja istnieje, dopóki nie potwierdzisz tego w plikach projektu.

## Cel projektu

VinoKeep to aplikacja dla winnicy i enoturystyki, tworzona w ramach kursu *Wstęp do Projektowania Aplikacji Internetowych* (WdPAI). Jest napisana w czystym PHP 8.3 i korzysta z lekkiej, samodzielnie zaimplementowanej architektury MVC, bez frameworka PHP. Działa w kontenerach Docker Compose.

Role użytkowników (enum `App\Model\Role`, uprawnienia w `Role::permissions()`):

- `GUEST` — gość: przegląda ofertę, a po zalogowaniu rezerwuje i anuluje miejsca na degustacje (`POST /api/reservations`, `DELETE /api/reservations/{id}`; to czynność każdego zalogowanego użytkownika, nie osobne uprawnienie),
- `CELLAR_MASTER` — piwniczy: dodaje i edytuje wina (`Permission::ManageWines`),
- `ADMIN` — administrator (może być wielu): jak piwniczy, a dodatkowo usuwa wina (`Permission::DeleteWines`) i zarządza wszystkimi kontami, także innych administratorów (`Permission::ManageUsers`): blokuje, usuwa i nadaje role. Własnego konta nie zablokuje, nie usunie ani nie zdegraduje (`UserAdminService`), więc zawsze zostaje co najmniej jeden administrator. Dawna rola `WINERY_OWNER` została połączona z `ADMIN` (`database/12-merge-owner-into-admin.sql`); nie przywracaj jej.

Aktualnie aplikacja obsługuje:

- katalog win pod `/wines` z filtrem `?type=` oraz rozbudowaną stronę wina pod `/wines/{id}` (opis, notatki degustacyjne, potrawy, sekcja „Zobacz także”; `WineController`, model `App\Model\Wine`, repozytorium `App\Repository\PostgresWineRepository` czytające tabele `wines` i `wine_pairings` z PostgreSQL); zły format `id` lub `type` daje 400, brak wina 404,
- stronę główną pod `/` (`DefaultController::index`) — hero z opisem posiadłości i kartami statystyk, dane na razie zapisane na sztywno w kontrolerze,
- rejestrację (`/register`), logowanie (`/login`) i wylogowanie (`POST /logout`) w `SecurityController` oraz konto (`/account`) w `AccountController`: walidacja przez `Validator`, hasła jako `password_hash`, sesja uruchamiana raz w `public/index.php` przez `App\Service\Session`, token CSRF w każdym formularzu POST, nowe id sesji po zalogowaniu; logika rejestracji i weryfikacji hasła jest w `App\Service\AuthService`,
- dodawanie, edycję i usuwanie win (`WineManagementController`, trasy `/wines/new`, `/wines/{id}/edit`, `POST /wines`, `POST /wines/{id}/edit`, `POST /wines/{id}/delete`) z walidacją, uprawnieniami ról i komunikatami po przekierowaniu (`flash()`),
- strony błędów 400, 401, 403, 404 i 500 (`ErrorController::show`, widok `error.html.php`); router rzuca `NotFoundException`, a front controller zamienia `HttpException` (w tym `UnauthorizedException` i `ForbiddenException`) na stronę błędu,
- walidację formularzy po stronie serwera (`App\Service\Validator`, komunikaty w `config/content.php` pod kluczem `validation`); reguły pól są zapisane tekstem (`'max_length:254'`) w jednym miejscu i trafiają zarówno do `Validator::withRules()`, jak i do atrybutu `data-rules`,
- JavaScript w `public/js/app.js` i `public/js/modules/`: walidacja formularzy w przeglądarce (te same reguły co serwer), pokazywanie błędów w DOM, przycisk „Pokaż hasło”, licznik znaków i wyszukiwarka win; teksty dla JS są w `config/content.php` (sekcje `validation`, `forms`, `js`, a w panelu użytkowników także `admin` i `roles`), a bez JS strona działa jak wcześniej,
- panel użytkowników pod `/admin/users` (`AdminController`, `public/js/users.js`) i API JSON (`UserApiController`: `GET /api/users`, `DELETE /api/users/{id}`, `PATCH /api/users/{id}/block`, `PATCH /api/users/{id}/role`) z blokowaniem kont (`users.is_blocked`), tokenem CSRF w nagłówku `X-CSRF-Token` i regułami w `App\Service\UserAdminService`; błędy pod `/api/` są w JSON (`ErrorController::showJson`, teksty w `api_errors`).
- rezerwacje degustacji na `/tastings` (`public/js/reservations.js`, `ReservationApiController`: `GET /api/tasting-sessions`, `POST /api/reservations`, `DELETE /api/reservations/{id}`): rezerwacja działa tylko z JavaScriptem, zapis idzie w transakcji z `SELECT ... FOR UPDATE` na wierszu terminu (`PostgresReservationRepository::book`), błędy biznesowe to `ReservationException` z powodem mapowanym na kod HTTP w kontrolerze; nie liczymy miejsc w PHP ani w innym zapytaniu niż widok `tasting_session_availability`.
- zabezpieczenia (Security Bingo A1–E5; tabela dowodów jest w README, sekcja „Bezpieczeństwo — Security Bingo”): HTTPS (nginx z certyfikatem samopodpisanym, przekierowanie z HTTP na adres z `APP_URL`, nigdy z nagłówka `Host`, `FORCE_HTTPS`, `AppController::requireSecureConnection()`), nagłówki `Content-Security-Policy` (bez skryptów inline: motyw przed renderem ustawia `public/js/theme-init.js`) i `Permissions-Policy` w `docker/nginx/app-common.conf`, limit rejestracji (`App\Service\RegistrationThrottle`, tabela `registration_attempts`: 5 prób z IP na godzinę, najwyżej jedna wiadomość do właściciela zajętego adresu na godzinę), stały skrót `AuthService::DUMMY_HASH` dla nieistniejących kont (ten sam czas logowania), odrzucanie tekstu spoza UTF-8 w `AppController::postString()` (400), limit prób logowania (`App\Service\LoginThrottle`: 5 błędów na parę e-mail+IP albo 20 na IP w 15 minut, odpowiedź 429 z `Retry-After`), dziennik nieudanych logowań bez haseł (tabela `failed_logins`, `PostgresFailedLoginRepository`, linia `[security]` w logu), singleton `PostgresUserRepository::instance()` na wspólnym połączeniu `Database::shared()` oraz skrót hasła pobierany tylko przy logowaniu (`findByEmail`, `create`).
- pocztę, upload i CRON (opis w README, sekcja „Poczta, upload i CRON”): e-mail powitalny po rejestracji przez PHPMailera (`App\Service\MailService`, ustawienia `config/mail.php` ze zmiennych `MAIL_*`, `MailException` łapany w `SecurityController`, wynik w adresie `?mail=sent|failed`, lokalnie Mailpit), upload zdjęcia wina (`App\Service\ImageUploader`: limit 2 MB, prawdziwy MIME przez `finfo`, rozszerzenie, losowa nazwa, zapis w `public/uploads/wines/`, w bazie tylko `wines.image_path`; nginx serwuje `uploads/` wyłącznie statycznie) oraz zadanie CRON (`bin/send-tasting-reminders.php`, `TastingReminderJob`, `docker/cron/crontab`, kontener `cron`; kolumna `reservations.reminder_sent_at` chroni przed podwójną wysyłką). Konfiguracja wyłącznie w `.env` (wzór `.env.example`), nigdy w kodzie.
- dwa języki PL/EN (`LanguageController`, trasa `/language/{code}`, `App\Service\Locale`, katalogi `config/content.php` i `config/content.en.php` — angielski zawiera tylko to, co się różni; nazwy i opisy win oraz degustacji w tabelach `wine_translations` i `tasting_translations`, język konta w `users.locale`; formularz wina w języku innym niż polski edytuje tłumaczenie, a pola wspólne zapisuje w `wines`), ceny w PLN, EUR i USD (`CurrencyController`, trasa `/currency/{code}`, `App\Service\CurrencyContext`, tabela `currencies`, migawka ceny i kursu w `reservations`), stronę `/about` (`AboutController`), testy jednostkowe PHPUnit w `tests/`, raport WCAG i eksport bazy `database/export/vinokeep-export.sql` (opis w README).

Baza PostgreSQL jest podłączona dla win (`wines`, `wine_pairings`, `wine_translations`), degustacji (`tastings`, `tasting_wines`, `tasting_sessions`, `tasting_translations`; wolne miejsca czyta widok `tasting_session_availability`), rezerwacji (`reservations` przez `PostgresReservationRepository`), walut (`currencies`), kont (`users`, `roles` przez `PostgresUserRepository`) oraz dzienników nieudanych logowań (`failed_logins`) i prób rejestracji (`registration_attempts`). Edycji treści w panelu jeszcze nie ma — nie opisuj jej jako istniejącej. Nie opisuj też wdrożenia na serwer jako wykonanego — jest planowane.

## Stack technologiczny

- PHP 8.3 z `declare(strict_types=1)`
- Composer i autoloading PSR-4; zależności: PHPMailer (produkcyjna) i PHPUnit 11 (deweloperska)
- PostgreSQL przez PDO (`pdo_pgsql`)
- Nginx jako serwer HTTP (HTTPS z certyfikatem samopodpisanym)
- PHP-FPM do wykonywania kodu PHP
- Docker oraz Docker Compose (usługi: `server`, `php`, `db`, `cron`, `mailpit`, `pgadmin-wdpai`)
- HTML, CSS i JavaScript (moduły ES) bez frameworka frontendowego

## Struktura katalogów

```text
.
├── bin/                       # skrypty CLI: demo-wines-crud.php, demo-repositories.php, demo-auth.php, demo-security.php (uruchamiane w kontenerze php) oraz send-tasting-reminders.php (zadanie CRON)
├── config/                    # content.php i content.en.php (teksty i dane marki po polsku i angielsku), database.php (połączenie z bazą ze zmiennych środowiskowych), mail.php (SMTP i nadawca ze zmiennych MAIL_*)
├── database/                  # skrypty SQL: 01-schema, 02-indexes, 03-seed, 04-user-administration, 05-tasting-availability, 06-login-security, 07-wine-photos, 08-reservation-reminders, 09-translations, 10-currencies, 11-registration-limit, 12-merge-owner-into-admin (wykonywane raz przy pierwszym starcie bazy; 04–12 można też uruchomić na istniejącej bazie, 05 dopisuje terminy na najbliższe soboty)
│   └── export/                # vinokeep-export.sql — pełny eksport bazy (pg_dump), nie wykonuje się przy starcie
├── docs/screenshots/          # zrzuty ekranu do README (telefon i komputer, raport Lighthouse)
├── docker/
│   ├── db/                    # obraz PostgreSQL
│   ├── cron/                  # crontab i start.sh kontenera cron (zadania cykliczne)
│   ├── nginx/                 # obraz i konfiguracja Nginx
│   └── php/                   # obraz PHP-FPM, rozszerzenia PHP i Composer
├── public/                    # jedyny publicznie dostępny katalog
│   ├── uploads/wines/         # zdjęcia win wgrane z formularza (poza gitem, w repozytorium tylko .gitkeep)
│   ├── css/style.css          # globalne style i zmienne projektu
│   ├── js/                    # app.js (moduły ES z modules/, m.in. mobile-menu.js), users.js (panel użytkowników), reservations.js (rezerwacje na /tastings), theme.js, theme-init.js (motyw przed renderem, bez skryptu inline)
│   ├── index.php              # front controller i definicje tras
│   └── views/                 # szablony HTML (*.html.php)
│       ├── layout.html.php    # wspólny szkielet: head, nagłówek, stopka, teksty dla JS i skrypty
│       ├── partials/          # head, header, footer, csrf-field, form-field, form-errors, form-alert, wine-card i inne części wspólne
│       ├── home.html.php      # strona główna
│       ├── wines.html.php     # katalog win
│       ├── wine.html.php      # strona jednego wina
│       ├── tastings.html.php  # degustacje i rezerwacje (rezerwacje obsługuje js/reservations.js)
│       ├── about.html.php     # o winnicy
│       ├── login.html.php     # logowanie
│       ├── register.html.php  # rejestracja
│       ├── account.html.php   # konto zalogowanego użytkownika
│       ├── admin-users.html.php # panel użytkowników (listę rysuje js/users.js)
│       ├── wine-form.html.php # formularz dodawania i edycji wina
│       └── error.html.php     # błędy 400, 401, 403, 404, 500
├── src/
│   ├── controllers/           # App\Controller\* — AppController oraz Default, Wine, WineManagement, Tasting, About, Security, Account, Admin, UserApi, ReservationApi, Language, Currency, Error
│   ├── Exception/             # App\Exception\* — HttpException, BadRequest/Unauthorized/Forbidden/NotFoundException, ApiException, ReservationException, UploadException, MailException, AccountBlockedException, EmailAlreadyUsed/DuplicateWineException
│   ├── Dto/                   # App\Dto\* — WineData (DTO do zapisu)
│   ├── Model/                 # App\Model\* — Wine, User, Tasting, TastingSession, Reservation, TastingReminder, TastedWine, Currency, Email (Value Object), Role i Permission (enumy)
│   ├── Database.php           # App\Database — jedyne miejsce tworzące połączenie PDO
│   ├── Repository/            # App\Repository\* — interfejsy i implementacje PostgreSQL: Wine, User, Tasting, Reservation, Reminder, FailedLogin, RegistrationAttempt, Currency
│   ├── Service/               # App\Service\* — SiteContent, Locale, CurrencyContext, PreferenceCookie, Formatter, Validator, Session, AuthService, LoginThrottle, RegistrationThrottle, UserAdminService, MailService, MailConfig, ImageUploader, TastingReminderJob
│   └── Routing.php            # App\Routing — rejestracja i obsługa tras
├── tests/                     # testy jednostkowe PHPUnit (Model, Service, Support; bootstrap.php), konfiguracja w phpunit.xml
├── AGENTS.md                  # ten plik
├── README.md                  # opis projektu dla ludzi
├── composer.json              # autoloading i zależności (PHPMailer, PHPUnit jako require-dev)
├── phpunit.xml                # konfiguracja testów
└── docker-compose.yaml        # usługi: server, php, db, cron, mailpit, pgadmin-wdpai
```

Usługi Docker Compose:

| Usługa | Rola | Port na hoście |
|---|---|---|
| `server` | Nginx, document root `public/`, HTTPS z certyfikatem samopodpisanym | `8080` (przekierowanie na HTTPS), `8443` (HTTPS) |
| `php` | PHP-FPM z Xdebugiem (przy starcie wykonuje `composer install --no-dev`, a bez sieci tylko `composer dump-autoload`) | Xdebug: `9003` (połączenie z IDE) |
| `db` | PostgreSQL (z healthcheckiem; kod PHP łączy się przez `db:5432`, a `5433` jest dla klientów na hoście) | `POSTGRES_PORT` (domyślnie `5433`) |
| `cron` | ten sam obraz co `php`; `crond` uruchamia co godzinę `bin/send-tasting-reminders.php` według `docker/cron/crontab` | brak |
| `mailpit` | podgląd wysyłanych e-maili (dev) | `MAILPIT_PORT` (domyślnie `8025`) |
| `pgadmin-wdpai` | panel administracyjny bazy (nazwa kontenera z `PGADMIN_CONTAINER_NAME`, domyślnie `pg-admin`) | `PGADMIN_PORT` (domyślnie `5050`) |

Nie umieszczaj logiki aplikacji ani danych wrażliwych w `public/`. Ten katalog jest document rootem Nginx i służy tylko jako punkt wejścia oraz miejsce na widoki i zasoby publiczne.

## Architektura MVC

Projekt stosuje uproszczony przepływ MVC:

```text
przeglądarka
    -> Nginx
    -> public/index.php
    -> Routing
    -> Controller
    -> Model / serwis (gdy zostanie dodany)
    -> View
    -> odpowiedź HTML
```

### Front Controller

`public/index.php` jest jedynym punktem wejścia aplikacji. Ładuje wyłącznie autoloader Composera (`vendor/autoload.php`) — nie dodawaj ręcznych `require_once` klas. Rejestruje trasy, przekazuje metodę HTTP i URI do routera oraz uruchamia widok 404 ze statusem 404, gdy żadna trasa nie pasuje.

Nowe trasy dodawaj w tym pliku w postaci:

```php
$routing->get('/example', ExampleController::class, 'index');
$routing->post('/example', ExampleController::class, 'store');
```

### Router

`src/Routing.php` (`App\Routing`) łączy metodę HTTP i ścieżkę URL z publiczną metodą kontrolera. Parametry zapisane jako `{name}` pasują do dowolnego fragmentu ścieżki bez ukośnika i trafiają do akcji kontrolera jako `string` przez nazwane argumenty. Format parametru sprawdza kontroler: zły format to `BadRequestException` (400), a poprawny format bez rekordu to `NotFoundException` (404).

Przykład: trasa `/wines/{id}` wywołuje `WineController::show(string $id)`.

Router obsługuje metody GET, POST, PATCH i DELETE (`get()`, `post()`, `patch()`, `delete()`); PATCH i DELETE służą do API wywoływanego z JavaScriptu. Nie dodawaj logiki biznesowej do routera.

### Controller

Kontrolery znajdują się w `src/controllers/`, używają przestrzeni nazw `App\Controller` i dziedziczą po `AppController`. Ich zadaniem jest:

- odebranie i walidacja danych wejściowych,
- wywołanie modelu lub serwisu,
- przygotowanie danych dla widoku,
- wybranie szablonu przez `$this->render()`.

Akcje chronione zaczynają się od jednego z pomocników `AppController`: `requireLogin()` (401 bez sesji), `requireUser()` (użytkownik z bazy) albo `requirePermission(Permission::...)` (403 przy niewłaściwej roli). Akcje POST wywołują potem `requireValidCsrf()`, a formularz musi zawierać `partials/csrf-field.html.php`; akcje API (PATCH, DELETE) wywołują `requireValidCsrfHeader()` (token w nagłówku `X-CSRF-Token`), a odpowiedź wysyłają przez `json()` albo `noContent()`. Rola z sesji (`can()`) służy tylko do pokazywania lub ukrywania przycisków; nigdy nie zastępuje sprawdzenia po stronie serwera. Po udanym POST użyj `redirect()` (kończy skrypt, przyjmuje tylko ścieżki wewnętrzne), a komunikat dla następnej strony zapisz przez `flash('flash.klucz')`. Trasy ze stałym fragmentem (`/wines/new`) rejestruj przed trasami z parametrem (`/wines/{id}`).

Kontroler powinien być cienki. Nie umieszczaj w nim rozbudowanych zapytań do bazy, HTML ani stylów. Dane „na sztywno” w `DefaultController` są tymczasowe i mają trafić do modelu/repozytorium, gdy pojawi się baza.

### Model

Warstwa Model: encje (`Wine`, `User`, `Tasting`, `TastingSession`) mają tożsamość i są niezmienne, DTO (`App\Dto\WineData`, `TastedWine`) tylko przenoszą dane, a Value Object (`Email`) waliduje się w konstruktorze. Wynik zapytania mapuj na obiekt w repozytorium ręcznie (nie `FETCH_CLASS`, bo omija konstruktor i wymaga publicznych pól). Połączenie PDO tworzy wyłącznie `App\Database`, a cały SQL jest w repozytoriach (`PostgresWineRepository`, `PostgresUserRepository`, `PostgresTastingRepository`) (prepared statements z parametrami, nigdy konkatenacja danych do SQL). Gdy funkcja wymaga trwałego przechowywania danych, wydziel klasy modelu/repozytorium zamiast dodawać zapytania SQL do kontrolera. Zmiany schematu zapisuj w `database/` jako nowe, numerowane pliki SQL, a nie przez edycję wykonanych skryptów.

Dla nowych klas zgodnych z mapowaniem `App\` w Composerze preferuj katalogi i nazwy klas o zgodnej wielkości liter, np.:

```text
src/Model/Wine.php                   -> App\Model\Wine
src/Repository/PostgresWineRepository.php -> App\Repository\PostgresWineRepository
```

Po dodaniu lub przeniesieniu klas odśwież autoloader poleceniem `composer dump-autoload`.

### View

Widoki znajdują się w `public/views/` i mają nazwy `*.html.php`. `AppController::render()` przekazuje do nich dane jako zmienne przy użyciu `extract(..., EXTR_SKIP)`. Widok strony zawiera tylko swój `<main>`, a `render(..., true)` otacza go wspólnym `layout.html.php` (`<head>` z `partials/head.html.php`, `header` z nawigacją, `footer`, teksty dla JavaScriptu i skrypty). Części powtarzające się w wielu widokach trzymaj w `public/views/partials/`.

Widoki odpowiadają za prezentację. Dozwolone są w nich proste instrukcje warunkowe i pętle, ale nie logika biznesowa, dostęp do bazy ani obsługa routingu.

Używaj semantycznego HTML (`header`, `nav`, `main`, `section`, `article`, `footer`, `dl`, `fieldset`), etykiet `label` powiązanych z polami oraz `aria-current="page"` w aktywnym linku nawigacji.

Każda wartość pochodząca od użytkownika lub z bazy musi być escapowana w kontekście HTML — widoki definiują w tym celu pomocnik `$e`:

```php
<?php $e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<?= $e($value) ?>
```

## Stylowanie (CSS)

Cały wygląd mieści się w jednym arkuszu `public/css/style.css`, zgodnym z systemem projektowym „Terroir & Heritage Luxe” (projekt widoków powstał w Figma/Stitch; materiały źródłowe nie są częścią repozytorium).

- **Zmienne** w `:root`: kolory (`--color-primary`, `--color-primary-deep`, `--color-primary-hover`, `--color-gold`, `--color-gold-light`, `--color-canvas`, `--color-surface`, `--color-text`, `--color-muted`, `--color-border`, `--color-gold-trim`, `--color-on-primary`), fonty (`--font-serif`, `--font-sans`), odstępy (`--space-xs` … `--space-2xl`, `--page-margin`, `--page-max`), promienie (`--radius`, `--radius-lg`) i cień (`--shadow-ambient`). Nie wpisuj wartości kolorów ani odstępów bezpośrednio w regułach — dodaj lub użyj zmiennej.
- **Typografia:** Playfair Display (nagłówki) i Plus Jakarta Sans (tekst), ładowane z Google Fonts w `<head>` widoków.
- **Układ:** Flexbox (nagłówek, nawigacja, rzędy akcji) i Grid (hero, karty statystyk). Kontener strony to klasa `.page`.
- **Mobile-first:** style bazowe dotyczą widoku mobilnego, a jedyny breakpoint to `@media (min-width: 64rem)` (desktop). **Nie dodawaj breakpointu tabletowego** — to wyraźna decyzja właściciela projektu.
- **Stany interaktywne:** każdy element interaktywny ma `:hover` oraz widoczny `:focus-visible` (kontur 3 px, na ciemnym tle hero w kolorze `--color-gold-light`). Nigdy nie usuwaj konturu fokusu bez zamiennika.
- Zachowuj kontrast tekstu co najmniej 4,5:1 (WCAG AA), a styl komponentów trzymaj w klasach, nie w atrybutach `style`.
- Nazwy klas zapisuj po angielsku, w `kebab-case`.

## Konwencje implementacji

- Zachowuj `declare(strict_types=1)` we wszystkich nowych plikach PHP.
- Używaj deklaracji typów parametrów, zwracanych wartości i właściwości.
- Nazwy klas zapisuj w `PascalCase`, a metod i zmiennych w `camelCase`.
- Nazwy techniczne w kodzie zapisuj po angielsku; tekst interfejsu jest po polsku (`<html lang="pl">`).
- Jeden kontroler powinien obsługiwać jeden spójny obszar aplikacji.
- Dane przekazuj do widoku jawnie w tablicy drugiego argumentu `render()` (każdy widok dostaje m.in. `pageTitle`).
- Nie twórz globalnego stanu i nie używaj `$_GET`, `$_POST` ani `$_SERVER` poza warstwą wejścia, jeżeli dane można przekazać jako argument.
- Nie dodawaj frameworka ani dużej biblioteki bez wyraźnej potrzeby i zgody użytkownika.
- Sekrety umieszczaj w `.env`; nigdy nie commituj haseł, tokenów ani danych dostępowych. Nowa zmienna środowiskowa trafia też do `.env.example` (bez prawdziwej wartości) i do README.
- Hasła przechowuj wyłącznie jako `password_hash()`, sprawdzaj przez `password_verify()` i nigdy ich nie loguj ani nie odsyłaj do widoku; rolę nowego konta ustawia serwer (`GUEST`), nie formularz.
- Nie dodawaj skryptów ani stylów inline (`<script>…</script>`, atrybuty `on*=`, `style=`): nagłówek Content-Security-Policy je blokuje; kod JavaScriptu trafia do plików w `public/js/`.
- Repozytoria użytkowników i połączenie z bazą bierz przez `PostgresUserRepository::instance()` i `Database::shared()`, a nie przez `new Database()`; skrót hasła pobiera tylko `findByEmail()` (logowanie).
- Do logów i dziennika nie przekazuj haseł, tokenów ani całych tablic `$_POST`; nie wyłączaj `zend.exception_ignore_args` ani `display_errors` w `docker/php/security.ini` i `public/index.php`.
- Nowe pole formularza z danymi od użytkownika dostaje limit długości w regułach `Validator`, a wartość w widoku jest escapowana przez `$e()`.
- Nie edytuj `vendor/` ręcznie.
- Zachowuj zakres zadania i nie zmieniaj niezwiązanych plików.
- Pliki w repozytorium mają końcówki linii zgodne z ustawieniami użytkownika (Windows, CRLF w katalogu roboczym) — nie zmieniaj ich masowo.

## Dodawanie nowej funkcji

Typowy porządek prac:

0. Zanim zaczniesz, upewnij się, że praca idzie na osobnej gałęzi, a nie na `main` (zob. „Git i współpraca").
1. Dodaj trasę w `public/index.php`.
2. Dodaj albo rozszerz kontroler w `src/controllers/`.
3. Dodaj model, repozytorium lub serwis, jeśli funkcja zawiera logikę biznesową albo dostęp do danych.
4. Dodaj widok w `public/views/` i przekaż do niego tylko potrzebne dane.
5. Dodaj lub zmień style w `public/css/style.css`, korzystając ze zmiennych.
6. Sprawdź poprawną trasę, dane wejściowe, HTML, widok mobilny i desktopowy oraz zachowanie dla błędów i 404.

## Uruchamianie projektu

```bash
docker compose up --build -d
```

Aplikacja jest dostępna pod `https://localhost:8443` (certyfikat samopodpisany z obrazu nginx, przeglądarka pokaże ostrzeżenie); `http://localhost:8080` przekierowuje na HTTPS. Zmienna `FORCE_HTTPS=0` w `.env` wyłącza wymuszanie HTTPS i pozwala pracować pod `http://localhost:8080`. Zmiany w `docker/` wymagają `docker compose up --build -d`.

Na istniejącą bazę (wolumen już istnieje) migracje dopisuje się poleceniami `docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/04-user-administration.sql` i tak samo `.../05-tasting-availability.sql`, `.../06-login-security.sql`, `.../07-wine-photos.sql`, `.../08-reservation-reminders.sql`, `.../09-translations.sql`, `.../10-currencies.sql`, `.../11-registration-limit.sql` oraz `.../12-merge-owner-into-admin.sql`. Kod czyta widok z `05`, tabelę z `06`, kolumny z `07` i `08`, tabele tłumaczeń i walut z `09` i `10` oraz tabelę limitu rejestracji z `11`, a `12` usuwa rolę `WINERY_OWNER`, więc bez tych migracji `/tastings`, logowanie, katalog win i rezerwacje nie działają. `05` można uruchamiać wielokrotnie: dopisuje terminy degustacji na najbliższe soboty (przydatne przed demo na starszej bazie albo po imporcie eksportu). Ścieżka pliku jest wewnątrz kontenera, więc polecenie działa w każdej powłoce (bez przekierowania `<`).

Przydatne polecenia:

```bash
docker compose ps
docker compose logs -f
docker compose exec php php -l src/Routing.php
docker compose exec php composer dump-autoload
docker compose down
```

Kontener `php` przy starcie robi `composer install` (PHPMailer; przy braku sieci tylko odświeża autoloader) i nadaje `www-data` prawa do `public/uploads`. Zadania cykliczne wykonuje kontener `cron` (`docker compose logs cron`), a wiadomości e-mail widać w Mailpit (http://localhost:8025). Jeśli katalog `vendor/` nie istnieje, zainstaluj zależności/autoloader poleceniem:

```bash
docker compose run --rm php composer install
```

## Weryfikacja zmian

Projekt ma testy jednostkowe PHPUnit 11 (`tests/`, konfiguracja `phpunit.xml`); narzędzia do formatowania nie ma. Kontener `php` przy starcie instaluje tylko zależności produkcyjne, więc przed testami doinstaluj deweloperskie. Po zmianie:

- uruchom testy: `docker compose exec php composer install --no-interaction`, a potem `docker compose exec php vendor/bin/phpunit` (oczekiwany wynik `OK` bez ostrzeżeń); nowy tekst interfejsu dopisz do `config/content.php` i `config/content.en.php`, bo `TranslationsTest` pilnuje kompletności obu katalogów,
- uruchom `php -l` dla każdego zmienionego pliku PHP,
- sprawdź `composer dump-autoload`, jeżeli zmieniałeś klasy lub namespace,
- uruchom kontenery i sprawdź zmienione endpointy (`/`, `/wines`, `/tastings`, `/about`, `/login`, `/register`, nieistniejąca trasa → 404),
- przy zmianach CSS sprawdź widok mobilny (np. 375 px) i desktopowy (≥ 1024 px) pod kątem braku poziomego przewijania oraz stany `:hover` i `:focus-visible` (nawigacja klawiszem Tab),
- upewnij się, że logi `docker compose logs` nie zawierają nowych błędów,
- nie twierdź, że testy przeszły, jeżeli ich faktycznie nie uruchomiono.

## Git i współpraca

- Praca jest zapisywana w małych, logicznych commitach w stylu Conventional Commits, np. `feat: add hover and focus-visible states`, `chore: ...`, `docs: ...`.
- **Każdy większy zakres prac powstaje na jednej, osobnej gałęzi.** Nie pracuj bezpośrednio na `main`. Nazwa gałęzi to prefiks zgodny z typem zmiany plus krótki opis małymi literami przez myślniki, np. `feat/validation-routing-forms`, `feat/-postgresql`. W obrębie gałęzi pracę dalej zapisujesz w małych, logicznych commitach (jeden commit na krok). Osobna gałąź jest potrzebna tylko wtedy, gdy zakres wyraźnie odbiega od reszty (np. niezwiązana poprawka lub dokumentacja). Po zakończeniu i sprawdzeniu gałąź jest scalana do `main` ( Pull Request), a `main` ma zawsze działającą wersję.
- Przed rozpoczęciem pracy agent sprawdza `git branch --show-current`. Jeżeli aktualną gałęzią jest `main`, przed edycją podaje użytkownikowi polecenie `git switch -c <prefiks>/<opis>` i nie zaczyna pracy, dopóki gałąź nie istnieje. Gdy gałąź bieżącego tematu już istnieje, praca toczy się na niej bez zakładania nowej. Gałęzie tworzy i scala użytkownik, tak samo jak commity.
- **Commity i push wykonuje użytkownik.** Agent nie wykonuje `git commit` ani `git push`; po zakończeniu kroku podaje, które pliki dodać (`git add`) i proponuje tytuł commitu.
- Nie wysyłaj zmian na GitHub bez wyraźnej prośby, jeśli zostaniesz o to poproszony nazywaj commity w następujący sposób:

| Prefiks | Zastosowanie | Przykład |
| :--- | :--- | :--- |
| feat | Nowa funkcja | feat: add registration form |
| fix | Naprawa błędu | fix: validate empty email |
| docs | Dokumentacja | docs: explain docker setup |
| refactor | Zmiana struktury | refactor: extract user repository |
| test | Testy | test: cover login validation |
| chore | Konfiguracja | chore: configure nginx |

## Zasady dla agentów AI

- Najpierw przeczytaj pliki bezpośrednio związane z zadaniem i potwierdź aktualną implementację.
- Przed edycją sprawdź `git status`; zachowaj zmiany użytkownika i nie cofaj ich.
- Wprowadzaj najmniejszą spójną zmianę realizującą wymaganie.
- Utrzymuj rozdział odpowiedzialności MVC.
- Nie rozszerzaj zakresu zadania o refaktoryzacje, migracje lub nowe zależności bez uzasadnienia.
- Przy zadaniach kursowych wykonuj dokładnie to, co opisuje polecenie — nic ponad nie.
- Jeśli wymaganie jest niejednoznaczne, wybierz rozwiązanie zgodne z istniejącymi wzorcami; pytaj tylko wtedy, gdy wybór istotnie zmieni zachowanie aplikacji.
- Po zakończeniu opisz zmienione pliki oraz wykonaną weryfikację.