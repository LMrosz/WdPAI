# AGENTS.md

Przewodnik dla agentów AI w repozytorium **VinoKeep**. Przed zmianą przeczytaj go razem z `README.md` i sprawdź aktualny kod: nie zakładaj, że opisana funkcja istnieje, dopóki nie potwierdzisz tego w plikach.

## Kryteria kursu są nadrzędne

Projekt powstaje na kurs *Wstęp do Projektowania Aplikacji Internetowych* (WdPAI) i jest oceniany według kryteriów prowadzącego: https://ii.pk.edu.pl/~awidlak/content/39 (36 kryteriów, warunek konieczny: obiektowy backend). Gdy zalecenie z tej strony różni się od tego pliku albo od README, wygrywa strona prowadzącego. W szczególności:

- README zachowuje minimalną strukturę z tej strony, w tej kolejności: Autorzy i zakres odpowiedzialności, Opis problemu i główne funkcje, Zrzuty ekranu (co najmniej 5 mobilnych i 5 webowych), Architektura, Diagram ERD (Mermaid `erDiagram`, zgodny ze schematem), Routing / endpointy, Uruchomienie przez Docker, Zmienne środowiskowe, Import bazy i dane demonstracyjne, Testy, Raport WCAG, Security Bingo, Zadanie CRON i wysyłka e-mail, Deploy. Dodatkowe opisy idą do sekcji „Szczegóły implementacji”.
- README opisuje stan obecny: bez kolumn statusu, bez historii zmian („wcześniej”, „dawna wersja”) i bez zapowiedzi („docelowo”, „planowane”). Wyjątek to sekcja Deploy, dopóki wdrożenia nie ma.
- Każda zmiana schematu aktualizuje ERD, tabelę tabel, listę skryptów SQL i eksport bazy.
- Wdrożenia na serwer jeszcze nie ma: nie opisuj go jako wykonanego.

## Cel i role

VinoKeep to aplikacja dla winnicy i enoturystyki w czystym PHP 8.3 z własnym MVC, bez frameworka, w Docker Compose. Role (enum `App\Model\Role`, uprawnienia w `Role::permissions()`):

- `GUEST` przegląda ofertę, a po zalogowaniu rezerwuje i anuluje miejsca na degustacje (każdy zalogowany, bez osobnego uprawnienia),
- `CELLAR_MASTER` dodaje i edytuje wina (`Permission::ManageWines`),
- `ADMIN` (może być wielu) dodatkowo usuwa wina (`DeleteWines`), zarządza wszystkimi kontami, także innych administratorów (`ManageUsers`), i edytuje teksty serwisu (`ManageContent`). Własnego konta nie zablokuje, nie usunie ani nie zdegraduje (`UserAdminService`). Rola `WINERY_OWNER` została połączona z `ADMIN` (`database/12-merge-owner-into-admin.sql`); nie przywracaj jej.

## Mapa funkcji

| Obszar | Gdzie |
|---|---|
| Strona główna, „O winnicy” | `DefaultController`, `AboutController`; teksty z `config/content*.php` i zmian z panelu |
| Katalog i strona wina | `WineController`, `PostgresWineRepository` (`wines`, `wine_pairings`, `wine_translations`); zły format `id`/`type` 400, brak wina 404 |
| Dodawanie, edycja, usuwanie win, zdjęcia | `WineManagementController`, `ImageUploader` (2 MB, MIME przez `finfo`, losowa nazwa, `public/uploads/wines/`, w bazie tylko `wines.image_path`); formularz w języku innym niż polski edytuje tłumaczenie |
| Rejestracja, logowanie, wylogowanie, konto | `SecurityController`, `AccountController`, `AuthService`, `Session`, `LoginThrottle`, `RegistrationThrottle`, `MailService` (e-mail powitalny, `MailException`) |
| Panel kont i API JSON | `AdminController`, `UserApiController`, `public/js/users.js`, `UserAdminService` |
| Degustacje i rezerwacje | `TastingController`, `ReservationApiController`, `public/js/reservations.js`, `PostgresReservationRepository::book()` (transakcja z `SELECT … FOR UPDATE` na terminie); błędy biznesowe to `ReservationException` mapowany na kod HTTP |
| Edycja tekstów serwisu | `ContentController` (`/admin/content`), `ContentEditor` (lista pól, walidacja, zmienione pola), `SiteContent` (nakładanie zmian), `PostgresSiteTextRepository` (tabela `site_texts`), widok `admin-content.html.php` |
| Języki i waluty | `LanguageController`, `Locale`, `CurrencyController`, `CurrencyContext`, `Formatter`; pola rozwijane w nagłówku: `partials/switcher.html.php` (`<details>` z odsyłaczami, bez `<select>` przełączającego stronę przy zmianie — WCAG 3.2.2) i `js/modules/switcher-menu.js`; `config/content.en.php` zawiera tylko różnice |
| Przypomnienia CRON | `bin/send-tasting-reminders.php`, `TastingReminderJob`, `docker/cron/crontab`; `reservations.reminder_sent_at` chroni przed podwójną wysyłką |
| Błędy | `ErrorController::show()` i `showJson()` (pod `/api/`); router rzuca `NotFoundException`, front controller zamienia `HttpException` na stronę błędu |

Wolne miejsca do wyświetlania czyta widok `tasting_session_availability`; przy rezerwacji limit pilnuje transakcja z blokadą terminu w `PostgresReservationRepository`. Nie dodawaj trzeciego miejsca liczenia miejsc.

Nowy tekst do edycji w panelu: klucz w `ContentEditor::FIELDS` (typ i limit), wartość domyślna w `config/content.php`, etykieta `admin_content.fields.<klucz_z_podkreślnikami>` w obu katalogach tekstów. Teksty interfejsu (przyciski, komunikaty, e-maile) nie trafiają do panelu.

## Stack i struktura

PHP 8.3 (`declare(strict_types=1)`), Composer z PSR-4 (PHPMailer, PHPUnit 11 jako `require-dev`), PostgreSQL przez PDO, nginx z HTTPS, PHP-FPM, Docker Compose (`server`, `php`, `db`, `cron`, `mailpit`, `pgadmin-wdpai`), HTML, CSS i JavaScript (moduły ES) bez frameworków.

```text
bin/            # CLI: send-tasting-reminders.php (CRON), demo-*.php (pokazy w kontenerze php)
config/         # content.php, content.en.php, database.php, mail.php
database/       # 01–13 (wykonywane raz przy pustym wolumenie; 04–13 można uruchamiać ponownie), export/vinokeep-export.sql
docker/         # nginx, php, cron, db
public/         # document root: index.php (front controller i trasy), css/style.css, js/, views/ (+ partials/), uploads/wines/
src/            # controllers/, Service/, Repository/, Model/, Dto/, Exception/, Database.php, Routing.php
tests/          # PHPUnit: Controller/, Model/, Service/, RoutingTest.php, Support/ (atrapy repozytoriów, ControllerProbe do pomocników AppController), bootstrap.php
```

W `public/` nie umieszczaj logiki ani danych wrażliwych.

## Architektura MVC

```text
przeglądarka -> nginx -> public/index.php -> Routing -> kontroler -> serwis / repozytorium -> widok albo JSON
```

- **Front controller.** `public/index.php` ładuje tylko `vendor/autoload.php` (bez ręcznych `require_once` klas) i rejestruje trasy: `$routing->get('/example', ExampleController::class, 'index');`. Trasy ze stałym fragmentem (`/wines/new`) rejestruj przed trasami z parametrem (`/wines/{id}`).
- **Router.** `src/Routing.php` obsługuje GET, POST, PATCH i DELETE. Parametry `{name}` trafiają do akcji jako `string` przez nazwane argumenty; format sprawdza kontroler (zły format `BadRequestException` 400, brak rekordu `NotFoundException` 404). Bez logiki biznesowej w routerze.
- **Kontroler** (`src/controllers/`, `App\Controller`, dziedziczy po `AppController`) jest cienki: odbiera i waliduje wejście, woła serwis lub repozytorium, wybiera widok przez `render()`. Bez SQL, HTML i stylów. Akcje chronione zaczynają się od `requireLogin()` (401), `requireUser()` albo `requirePermission(Permission::...)` (403). POST wywołuje potem `requireValidCsrf()`, a formularz zawiera `partials/csrf-field.html.php`; API (`POST`, `PATCH`, `DELETE`) wywołuje `requireValidCsrfHeader()` i odpowiada przez `json()` albo `noContent()`. `can()` tylko pokazuje lub ukrywa przyciski. Po udanym POST: `flash('flash.klucz')` i `redirect()` (tylko ścieżki wewnętrzne).
- **Model.** Encje (`Wine`, `User`, `Tasting`, `TastingSession`, `Reservation`) są niezmienne, DTO (`WineData`, `TastedWine`) przenoszą dane, Value Object (`Email`) waliduje się w konstruktorze. Wiersz mapuj na obiekt ręcznie (nie `FETCH_CLASS`). Połączenie PDO tworzy tylko `App\Database` (`Database::shared()`), cały SQL jest w repozytoriach, zawsze z parametrami. Zmiany schematu to nowy numerowany plik w `database/`, a nie edycja wykonanego skryptu.
- **Widok** (`public/views/*.html.php`) zawiera tylko swój `<main>`; `render(..., true)` dokłada `layout.html.php`. Powtarzalne części są w `partials/`. Semantyczny HTML, `label` przy polach, `aria-current="page"` w aktywnym linku. Każdą wartość z bazy lub od użytkownika escapuj przez `$e()`:

```php
<?php $e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
```

Nowe klasy: nazwa pliku i katalogu zgodna z przestrzenią nazw (`src/Model/Wine.php` → `App\Model\Wine`), potem `composer dump-autoload`.

## Stylowanie (CSS)

Jeden arkusz `public/css/style.css`, system „Terroir & Heritage Luxe”.

- Kolory, fonty, odstępy, promienie i cienie tylko przez zmienne z `:root` (motyw ciemny: `html[data-theme="dark"]`); nie wpisuj wartości bezpośrednio w reguły.
- Mobile-first, jedyny breakpoint `@media (min-width: 64rem)`. **Nie dodawaj breakpointu tabletowego** — decyzja właściciela projektu.
- Każdy element interaktywny ma `:hover` i widoczny `:focus-visible` (kontur 3 px, na ciemnym tle `--color-gold-light`).
- Kontrast tekstu co najmniej 4,5:1, style w klasach (bez atrybutów `style`), nazwy klas po angielsku w `kebab-case`.

## Konwencje

- `declare(strict_types=1)`, typy parametrów, wyników i właściwości; klasy `PascalCase`, metody i zmienne `camelCase`; nazwy techniczne po angielsku, interfejs po polsku i angielsku.
- Nowy tekst interfejsu trafia do `config/content.php` i `config/content.en.php` (pilnuje tego `TranslationsTest`).
- Nowe pole formularza ma limit długości w regułach `Validator` (reguły tekstem, np. `'max_length:254'`, trafiają też do `data-rules`), a wartość w widoku idzie przez `$e()`.
- Dane do widoku przekazuj jawnie w `render()` (zawsze `pageTitle`). Nie używaj `$_GET`, `$_POST`, `$_SERVER` poza warstwą wejścia.
- Bez skryptów i stylów inline (`<script>…</script>`, `on*=`, `style=`): blokuje je CSP; kod JS w `public/js/`.
- Hasła tylko jako `password_hash()`/`password_verify()`, nigdy w logach ani widokach; rolę nowego konta ustawia serwer (`GUEST`). Skrót hasła pobiera tylko `findByEmail()` i `create()`; repozytorium użytkowników bierz przez `PostgresUserRepository::instance()`.
- Do logów nie trafiają hasła, tokeny ani całe `$_POST`; nie wyłączaj `zend.exception_ignore_args` ani `display_errors=0` (`docker/php/security.ini`, `public/index.php`).
- Sekrety tylko w `.env`; nowa zmienna trafia też do `.env.example` (bez prawdziwej wartości) i do README.
- Bez nowych frameworków i dużych bibliotek bez zgody użytkownika; nie edytuj `vendor/`.
- Zachowuj zakres zadania i nie zmieniaj niezwiązanych plików. Końce linii ustala `.gitattributes`: w repozytorium LF, w katalogu roboczym na Windowsie CRLF, a pliki czytane przez kontenery (`*.sh`, `*.conf`, `*.ini`, `Dockerfile`, `docker/cron/crontab`) zawsze LF — nie zmieniaj ich masowo.

## Uruchamianie

```bash
docker compose up --build -d
```

Aplikacja: `https://localhost:8443` (certyfikat samopodpisany), `http://localhost:8080` przekierowuje na HTTPS (`FORCE_HTTPS=0` wyłącza wymuszanie). Mailpit: http://localhost:8025, log CRON: `docker compose logs cron`. Brak `vendor/`: `docker compose run --rm php composer install`.

Istniejąca baza (wolumen sprzed nowych migracji) dostaje brakujące skrypty jednym poleceniem; `04`–`13` pomijają to, co już jest:

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/04-user-administration.sql -f /docker-entrypoint-initdb.d/05-tasting-availability.sql -f /docker-entrypoint-initdb.d/06-login-security.sql -f /docker-entrypoint-initdb.d/07-wine-photos.sql -f /docker-entrypoint-initdb.d/08-reservation-reminders.sql -f /docker-entrypoint-initdb.d/09-translations.sql -f /docker-entrypoint-initdb.d/10-currencies.sql -f /docker-entrypoint-initdb.d/11-registration-limit.sql -f /docker-entrypoint-initdb.d/12-merge-owner-into-admin.sql -f /docker-entrypoint-initdb.d/13-site-texts.sql
```

`05` dopisuje też terminy degustacji na najbliższe soboty (przydatne przed demo). Eksport bazy odświeżaj w PostgreSQL 16 według README („Import bazy i dane demonstracyjne”), żeby plik działał na PostgreSQL 16 i nowszych.

## Weryfikacja zmian

- Testy: `docker compose exec php composer install --no-interaction`, potem `docker compose exec php vendor/bin/phpunit` (oczekiwane `OK` bez ostrzeżeń). Testy nie łączą się z bazą: `tests/bootstrap.php` podmienia źródło tekstów z panelu na atrapę w pamięci.
- `php -l` dla każdego zmienionego pliku PHP, `composer dump-autoload` po zmianach klas.
- Zmienione endpointy w działających kontenerach (`/`, `/wines`, `/tastings`, `/about`, `/login`, `/register`, nieistniejąca trasa → 404) i `docker compose logs` bez nowych błędów.
- Przy zmianach CSS: 375 px i ≥ 1024 px bez poziomego przewijania, `:hover` i `:focus-visible` (Tab).
- GitHub Actions (`.github/workflows/tests.yml`) uruchamia `php -l` i PHPUnit przy każdym pushu i PR; nowe rozszerzenie PHP w `docker/php/Dockerfile` dopisz też do `extensions` w tym workflow.
- Po zmianie widoków powtórz audyt Lighthouse (kategoria Accessibility) i podmień raporty w `docs/wcag/` oraz zrzut `docs/screenshots/lighthouse-accessibility-home.png`.
- Nie twierdź, że testy przeszły, jeżeli ich nie uruchomiono.

## Git

- Praca na osobnej gałęzi, nigdy na `main`; nazwa: prefiks typu i opis przez myślniki (`feat/content-editor`). Przed pracą sprawdź `git branch --show-current`; na `main` podaj użytkownikowi `git switch -c <prefiks>/<opis>` i poczekaj. Istniejąca gałąź tematu jest używana dalej.
- **Commity, push i scalanie wykonuje użytkownik.** Agent nie robi `git commit` ani `git push`; po kroku podaje pliki do `git add` i proponuje tytuł commitu w stylu Conventional Commits:

| Prefiks | Zastosowanie | Przykład |
| :--- | :--- | :--- |
| feat | Nowa funkcja | feat: add registration form |
| fix | Naprawa błędu | fix: validate empty email |
| docs | Dokumentacja | docs: explain docker setup |
| refactor | Zmiana struktury | refactor: extract user repository |
| test | Testy | test: cover login validation |
| chore | Konfiguracja | chore: configure nginx |

## Zasady dla agentów AI

- Najpierw przeczytaj pliki związane z zadaniem i sprawdź `git status`; zachowaj zmiany użytkownika.
- Wprowadzaj najmniejszą spójną zmianę i utrzymuj rozdział odpowiedzialności MVC.
- Bez refaktoryzacji, migracji i zależności spoza zakresu zadania bez uzasadnienia; przy zadaniach kursowych rób dokładnie to, co opisuje polecenie.
- Przy niejednoznacznym wymaganiu wybierz rozwiązanie zgodne z istniejącymi wzorcami; pytaj tylko, gdy wybór istotnie zmienia zachowanie aplikacji.
- Po zakończeniu opisz zmienione pliki i wykonaną weryfikację.
