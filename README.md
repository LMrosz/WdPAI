# VinoKeep

[![Testy](https://github.com/LMrosz/WdPAI/actions/workflows/tests.yml/badge.svg)](https://github.com/LMrosz/WdPAI/actions/workflows/tests.yml)

VinoKeep to aplikacja webowa dla winnic: prezentuje ofertę (wina, degustacje, historię posiadłości), przyjmuje rezerwacje degustacji i daje zespołowi panel do prowadzenia katalogu, kont i tekstów serwisu. Projekt na kurs „Wstęp do Projektowania Aplikacji Internetowych” (WdPAI), napisany w PHP 8.3 we własnej architekturze MVC, bez frameworka. Domyślna treść jest przygotowana dla winnicy Corvo Bianco, ale nazwa winnicy i napisy nie są wpisane w kod: leżą w katalogach tekstów, a najważniejsze z nich administrator zmienia w panelu.

## Opis problemu i główne funkcje

**Problem.** Mała winnica przyjmuje gości na degustacje, ale ofertę win i wolne terminy zwykle trzyma w arkuszach, a rezerwacje zbiera telefonicznie lub mailowo. Łatwo wtedy o podwójną rezerwację tego samego miejsca, nieaktualny katalog i gości, którzy zapomnieli o terminie. Zespół winnicy potrzebuje też prostego sposobu na prowadzenie katalogu, kont i tekstów strony bez dostępu do bazy ani do kodu.

**Rozwiązanie.** VinoKeep łączy w jednym miejscu katalog win z opisami i zdjęciami, ofertę degustacji z aktualną liczbą wolnych miejsc, rezerwacje online, w których baza nie pozwala sprzedać więcej miejsc, niż jest, oraz przypomnienia e-mailem dzień przed terminem. Uprawnienia zależą od roli: gość rezerwuje, piwniczy prowadzi katalog, a administrator (może być ich wielu) dodatkowo usuwa wina, zarządza kontami i zmienia teksty serwisu.

**Główny przepływ (do demo):** gość zakłada konto (e-mail powitalny w Mailpit) → loguje się → wybiera degustację na `/tastings` i rezerwuje miejsca bez przeładowania strony → dzień przed terminem zadanie CRON wysyła przypomnienie. Równolegle piwniczy dodaje wino ze zdjęciem, a administrator blokuje konta w `/admin/users` i zmienia nazwę winnicy w `/admin/content`, co od razu widać na każdej stronie.

**Dla odwiedzających**

| Obszar | Co robi |
|---|---|
| Strona główna (`/`) | Hero z opisem posiadłości, karty statystyk, przyciski do głównych sekcji |
| Nasze wina (`/wines`) | Katalog w siatce kart z filtrem rodzaju (`?type=`) i wyszukiwarką; strona wina (`/wines/{id}`) z opisem, notatkami degustacyjnymi, potrawami, temperaturą podawania, leżakowaniem, ceną i sekcją „Zobacz także” |
| Degustacje (`/tastings`) | Oferty z winami i najbliższymi terminami; wolne miejsca liczy widok bazy |
| O winnicy (`/about`) | Historia, fakty i cechy posiadłości |
| Dwa języki i trzy waluty | Pola rozwijane języka (PL/EN) i waluty (PLN/EUR/USD) w nagłówku; tłumaczone są widoki, komunikaty, e-maile oraz nazwy i opisy win i degustacji z bazy, a ceny przelicza kurs z tabeli `currencies` |
| Motyw jasny i ciemny | Tryb systemowy, jasny albo ciemny, zapamiętany w przeglądarce |

**Dla zalogowanych**

| Obszar | Co robi |
|---|---|
| Rejestracja i logowanie | Hasło jako `password_hash`, nowy identyfikator sesji po zalogowaniu, token CSRF, ta sama odpowiedź dla nowego i zajętego adresu, limity prób logowania i rejestracji, e-mail powitalny przez PHPMailer |
| Rezerwacje degustacji | Rezerwacja i anulowanie miejsc na `/tastings` przez Fetch API; zapis w transakcji z blokadą terminu, migawka ceny i kursu waluty |
| Przypomnienia | Co godzinę kontener `cron` wysyła e-mail o degustacji, która zaczyna się w ciągu 24 godzin, w języku konta gościa |
| Konto (`/account`) | Dane użytkownika, rola i uprawnienia |

**Dla zespołu winnicy**

| Obszar | Kto | Co robi |
|---|---|---|
| Katalog win (`/wines/new`, `/wines/{id}/edit`) | piwniczy, administrator | Dodawanie i edycja win ze zdjęciem; formularz w wersji angielskiej edytuje tłumaczenie; usuwa tylko administrator |
| Konta (`/admin/users`) | administrator | Lista kont przez Fetch API, blokowanie, usuwanie i nadawanie ról, także innym administratorom; własnego konta nie zablokuje, nie usunie ani nie zdegraduje |
| Teksty serwisu (`/admin/content`) | administrator | Nazwa winnicy, hasło, strona główna, „O winnicy” i stopka, osobno po polsku i po angielsku, z przywróceniem tekstów domyślnych |

## Zrzuty ekranu

Zrzuty pochodzą z działającej aplikacji (19 grudnia 2026); różne języki i motywy pokazują, że przełączniki działają.

**Komputer (1280 px)**

| Widok | Zrzut |
|---|---|
| Strona główna, polski, motyw jasny | ![Strona główna](docs/screenshots/home-pl-light.png) |
| Katalog win, polski, motyw jasny | ![Katalog win](docs/screenshots/wines-pl-light.png) |
| Strona wina, polski, motyw ciemny (cała strona) | ![Strona wina](docs/screenshots/wine-detail-pl-dark.png) |
| Degustacje, angielski, motyw jasny (cała strona) | ![Degustacje po angielsku](docs/screenshots/tastings-en-light.png) |
| Logowanie, polski | ![Logowanie](docs/screenshots/login-pl-light.png) |
| Panel użytkowników, angielski, motyw ciemny | ![Panel użytkowników](docs/screenshots/admin-users-en-dark.png) |
| Katalog win, angielski, ceny w euro (z objaśnieniem kursu) | ![Katalog win w euro](docs/screenshots/wines-en-eur-light.png) |
| Edycja tekstów serwisu, polski | ![Edycja tekstów serwisu](docs/screenshots/admin-content-pl-light.png) |

**Telefon (375 px)**

| Widok | Zrzut |
|---|---|
| Strona główna | ![Strona główna na telefonie](docs/screenshots/home-pl-mobile.png) |
| Katalog win | ![Katalog win na telefonie](docs/screenshots/wines-pl-mobile.png) |
| Strona wina, motyw ciemny | ![Strona wina na telefonie](docs/screenshots/wine-detail-pl-mobile.png) |
| Degustacje, angielski | ![Degustacje na telefonie](docs/screenshots/tastings-en-mobile.png) |
| Logowanie, motyw ciemny | ![Logowanie na telefonie](docs/screenshots/login-pl-mobile.png) |

## Architektura

Aplikacja ma własną, lekką architekturę MVC. Żądanie przechodzi przez warstwy w jednym kierunku, a każda warstwa korzysta tylko z tych, które leżą pod nią:

```mermaid
flowchart TD
    Browser[Przeglądarka] -->|HTTPS| Nginx[nginx]
    Nginx -->|FastCGI| Index["public/index.php (punkt wejścia)"]
    Index --> Routing["Routing: metoda + wzorzec adresu"]
    Routing --> Controller["Kontrolery (AppController i potomkowie): żądanie, status HTTP, odpowiedź"]
    Controller --> View["Widoki public/views + partiale: HTML, escapowanie"]
    Controller --> Service["Serwisy: AuthService, UserAdminService, LoginThrottle, MailService, ImageUploader, ContentEditor, Validator"]
    Controller --> RepoInterface["Interfejsy repozytoriów"]
    Service --> RepoInterface
    RepoInterface -.->|implementują| Repository["Postgres*Repository: cały SQL, zapytania parametryzowane"]
    Repository --> Database["Database (PDO)"]
    Database --> Postgres[(PostgreSQL)]
    Controller -.-> Model["Model, Dto, Exception: dane i błędy przekazywane między warstwami"]
    Service -.-> Model
    Repository -.-> Model
```

| Warstwa | Katalog | Odpowiedzialność | Czego nie robi |
|---|---|---|---|
| Wejście i routing | `public/index.php`, `src/Routing.php` | lista tras (biała lista metod i adresów), wywołanie akcji kontrolera, zamiana wyjątków HTTP na strony błędów | nie zawiera logiki biznesowej |
| Kontrolery | `src/controllers/` | odczyt żądania, walidacja wejścia, sprawdzenie uprawnień i tokenu CSRF, wybór statusu i widoku albo JSON-a | nie zawiera SQL (żaden kontroler nie woła `prepare()`), HTML składają widoki |
| Serwisy | `src/Service/` | reguły aplikacji: logowanie, limity prób, blokady i role, e-maile, upload zdjęć, edycja tekstów, język i waluta, zadanie CRON | nie renderuje widoków i nie zwraca odpowiedzi HTTP |
| Repozytoria | `src/Repository/` | interfejsy i implementacje dla PostgreSQL; jedyne miejsce z SQL, transakcje (`RunsInTransaction`) | nie decyduje o uprawnieniach |
| Model, DTO, wyjątki | `src/Model/`, `src/Dto/`, `src/Exception/` | typowane obiekty (`User`, `Wine`, `Reservation`, `Email`, `Role`, `Permission`) i wyjątki z kodem HTTP | nie sięga do bazy |
| Widoki i frontend | `public/views/`, `public/js/`, `public/css/` | HTML (layout i partiale), walidacja w przeglądarce, Fetch API, style | nie zna bazy; dane dostaje od kontrolera |

Kontroler zależy od serwisów i od **interfejsów** repozytoriów (np. `WineRepositoryInterface`), a implementację PostgreSQL tworzy tylko jego konstruktor (`$wines ?? new PostgresWineRepository(...)`), więc testy mogą podać własną. Wyjątek: modele `Tasting` i `TastingSession` używają pomocniczego `Formatter` do napisów ceny i daty.

### Przepływ żądania na przykładzie rezerwacji

1. `public/js/reservations.js` wysyła `POST /api/reservations` z JSON-em `{"sessionId": 5, "seats": 2}` i tokenem w nagłówku `X-CSRF-Token` (wspólny klient `js/modules/api-client.js`).
2. nginx przekazuje żądanie do `public/index.php`, który uruchamia sesję (`Session::start()`), rejestruje trasy i woła `Routing`. Trasa `POST /api/reservations` prowadzi do `ReservationApiController::create()`.
3. Kontroler sprawdza konto (`requireUser()`: 401 bez sesji), token (`requireValidCsrfHeader()`: 403) i treść żądania (400 albo 422), po czym woła `PostgresReservationRepository::book()` z walutą z `CurrencyContext`.
4. Repozytorium w jednej transakcji blokuje wiersz terminu (`SELECT … FOR UPDATE OF s` z `JOIN tastings`), sumuje potwierdzone miejsca, zapisuje rezerwację z ceną i kursem i robi `COMMIT`. Błąd biznesowy (brak miejsc, termin minął) to `ReservationException`, a kontroler zamienia go na 404, 409 albo 422.
5. Odpowiedź `201` z JSON-em wraca do skryptu, który odświeża liczbę miejsc w karcie terminu przez `textContent` i ogłasza wynik w regionie `role="status"`.

Strony HTML idą tą samą drogą, tylko kontroler kończy się `render()`: widok strony zwraca sam `<main>`, a resztę (nagłówek, stopka, teksty dla JavaScriptu) dokłada `layout.html.php`.

### Struktura katalogów

```text
WdPAI/
├── bin/                  # skrypty CLI: send-tasting-reminders.php (CRON) i pokazy demo-*.php
├── config/               # content.php (teksty PL), content.en.php (różnice EN), database.php, mail.php
├── database/             # 01–13: schemat, indeksy, dane demonstracyjne i migracje
│   └── export/           # vinokeep-export.sql: pełny eksport bazy
├── docker/               # obrazy i konfiguracja: nginx (HTTPS, nagłówki), php (security.ini, xdebug.ini), cron, db
├── docs/                 # screenshots/ (zrzuty ekranu do README), wcag/ (pełne raporty Lighthouse w HTML)
├── public/               # document root: index.php, css/, js/, views/, uploads/wines/
├── src/
│   ├── controllers/      # AppController i kontrolery obszarów (wina, degustacje, konta, panel, API)
│   ├── Service/          # logika aplikacji (AuthService, ContentEditor, MailService, …)
│   ├── Repository/       # interfejsy i implementacje PostgreSQL
│   ├── Model/, Dto/, Exception/
│   ├── Database.php      # jedyne miejsce tworzące połączenie PDO
│   └── Routing.php
├── tests/                # PHPUnit (Controller/, Model/, Service/, Support/, RoutingTest.php)
├── .github/workflows/    # tests.yml: składnia PHP i PHPUnit w GitHub Actions przy każdym pushu i PR
├── docker-compose.yaml
├── .env.example
├── .gitattributes        # LF w repozytorium; skrypty i konfiguracja kontenerów zawsze LF, także na Windowsie
└── AGENTS.md             # zasady pracy z asystentem AI
```

## Diagram ERD bazy danych

```mermaid
erDiagram
    roles ||--o{ users : "ma rolę"
    users ||--o{ reservations : "składa"
    users |o--o{ site_texts : "ostatnio zmienił"
    tasting_sessions ||--|| tasting_session_availability : "widok wolnych miejsc"
    tastings ||--o{ tasting_sessions : "ma terminy"
    tasting_sessions ||--o{ reservations : "dotyczy"
    tastings ||--o{ tasting_wines : "podaje"
    wines ||--o{ tasting_wines : "jest podawane"
    wines ||--o{ wine_pairings : "pasuje do potraw"
    wines ||--o{ wine_translations : "ma tłumaczenia"
    tastings ||--o{ tasting_translations : "ma tłumaczenia"
    currencies ||--o{ reservations : "waluta rezerwacji"

    roles {
        smallint id PK
        varchar code UK
        varchar name
    }
    users {
        bigint id PK
        varchar email UK
        varchar password_hash
        varchar display_name
        smallint role_id FK
        boolean is_blocked
        varchar locale
        timestamptz created_at
        timestamptz updated_at
    }
    wines {
        bigint id PK
        varchar name
        varchar category
        varchar type
        varchar grape
        smallint vintage
        numeric abv
        varchar award
        text notes
        text story
        text aroma
        text palate
        text finish
        varchar serving
        varchar cellaring
        numeric price
        varchar image_path
        timestamptz created_at
        timestamptz updated_at
    }
    wine_translations {
        bigint wine_id PK
        varchar locale PK
        varchar name
        varchar type
        varchar grape
        varchar award
        text notes
        text story
        text aroma
        text palate
        text finish
        varchar serving
        varchar cellaring
        varchar_array pairings
    }
    tasting_translations {
        bigint tasting_id PK
        varchar locale PK
        varchar name
        varchar badge
        text description
    }
    wine_pairings {
        bigint id PK
        bigint wine_id FK
        smallint sort_order
        varchar dish
    }
    tastings {
        bigint id PK
        varchar name UK
        varchar badge
        text description
        smallint duration_minutes
        smallint max_group_size
        numeric price_per_person
    }
    tasting_wines {
        bigint tasting_id PK, FK
        bigint wine_id PK, FK
    }
    tasting_sessions {
        bigint id PK
        bigint tasting_id FK
        timestamptz starts_at
        smallint seats_total
    }
    reservations {
        bigint id PK
        bigint user_id FK
        bigint session_id FK
        smallint seats
        varchar status
        numeric price_per_person_pln
        char currency_code FK
        numeric rate_per_pln
        numeric total_amount
        timestamptz reminder_sent_at
        timestamptz created_at
        timestamptz updated_at
    }
    currencies {
        char code PK
        varchar symbol
        numeric rate_per_pln
        smallint sort_order
        timestamptz updated_at
    }
    failed_logins {
        bigint id PK
        varchar email
        varchar ip_address
        varchar reason
        varchar user_agent
        timestamptz attempted_at
    }
    registration_attempts {
        bigint id PK
        varchar email
        varchar ip_address
        boolean notice_sent
        timestamptz attempted_at
    }
    site_texts {
        varchar text_key PK
        varchar locale PK
        jsonb value
        bigint updated_by FK
        timestamptz updated_at
    }
    tasting_session_availability {
        bigint session_id
        bigint tasting_id
        varchar tasting_name
        timestamptz starts_at
        smallint seats_total
        smallint max_seats
        bigint seats_booked
        bigint seats_free
    }
```

14 tabel i jeden widok. `tasting_session_availability` łączy terminy z rezerwacjami i liczy wolne miejsca do wyświetlania. `failed_logins` i `registration_attempts` to dzienniki bez kluczy obcych, bo wpis powstaje też dla adresów, których nie ma w `users`.

| Tabela | Do czego służy | Najważniejsze reguły |
|---|---|---|
| `roles` | Role użytkowników (`GUEST`, `CELLAR_MASTER`, `ADMIN`) | unikalny `code` |
| `users` | Konta; hasło tylko jako skrót z `password_hash()`, `is_blocked` zamyka logowanie, `locale` to język konta | unikalny e-mail zapisany małymi literami, rola wymagana (`RESTRICT`: roli z kontami nie da się usunąć) |
| `wines` | Katalog win; cena w PLN, napis „165 zł” składa aplikacja | `category` tylko `red`, `white`, `rose`, `sparkling`; cena od 0; moc 0–25; nazwa i rocznik nie mogą się powtórzyć; `image_path` tylko w kształcie `uploads/wines/<32 hex>.jpg\|png` |
| `wine_pairings` | Potrawy pasujące do wina (1:N) | kolejność w `sort_order`, usunięcie wina usuwa potrawy (`CASCADE`) |
| `wine_translations`, `tasting_translations` | Wersje językowe win i degustacji, klucz `(id, locale)` | `NULL` w polu oznacza „użyj wersji polskiej”, usunięcie rodzica usuwa tłumaczenia |
| `tastings` | Rodzaje degustacji z oferty | unikalna nazwa, czas, liczba osób i cena dodatnie |
| `tasting_wines` | Wina podawane na degustacji (M:N) | klucz główny złożony z obu kluczy obcych |
| `tasting_sessions` | Terminy degustacji z liczbą miejsc | jeden termin na degustację i godzinę; terminu z rezerwacjami nie da się usunąć (`RESTRICT`) |
| `reservations` | Rezerwacje z migawką ceny: cena za osobę w PLN, waluta, kurs i `total_amount` (kolumna generowana: miejsca × cena × kurs) | 1–12 miejsc, status `confirmed` albo `cancelled`, jedna rezerwacja użytkownika na termin, waluta z `currencies` (`RESTRICT`) |
| `currencies` | Waluty cen: kod ISO, symbol, kurs względem PLN, kolejność w przełączniku | kod z trzech wielkich liter, kurs dodatni, złoty zawsze 1 |
| `failed_logins` | Dziennik nieudanych logowań (e-mail, IP, powód, przeglądarka, czas; bez haseł) | powód `invalid_credentials` albo `account_blocked`, indeks pod limit prób |
| `registration_attempts` | Próby rejestracji (e-mail, IP, czy poszła wiadomość do właściciela adresu, czas; bez haseł) | indeksy pod limit z IP i limit wiadomości |
| `site_texts` | Teksty zmienione w panelu `/admin/content`: klucz, język, wartość JSON, autor i czas | klucz `(text_key, locale)`, format klucza i języka w `CHECK`; usunięcie autora zostawia tekst (`SET NULL`) |

Każdy klucz obcy ma jawne `ON DELETE` i `ON UPDATE`: dane zależne (potrawy, tłumaczenia, powiązania degustacji) znikają z rodzicem (`CASCADE`), słowniki i terminy z rezerwacjami są chronione (`RESTRICT`), a autor zmiany tekstu może zniknąć bez utraty tekstu (`SET NULL`). Limitu miejsc w terminie nie da się zapisać w `CHECK` (zależy od innych wierszy), więc pilnuje go transakcja z blokadą wiersza terminu. Indeksy poza kluczami: `wines (category)` dla filtra `?type=`, `users (role_id)`, `tasting_wines (wine_id)`, `tasting_sessions (starts_at)`, `reservations (user_id, created_at DESC)` i częściowy `reservations (session_id) WHERE status = 'confirmed'`.

### Skrypty SQL

Katalog `database/` jest zamontowany w kontenerze `db` jako `/docker-entrypoint-initdb.d`, a PostgreSQL wykonuje pliki po kolei przy pierwszym starcie z pustym wolumenem `pg-data`. Skrypty `04`–`13` można uruchamiać wielokrotnie (polecenie w sekcji „Aktualizacja istniejącej bazy”).

| Plik | Zawartość | Co nie działa bez niego |
|---|---|---|
| `01-schema.sql`, `02-indexes.sql` | tabele, klucze, ograniczenia i indeksy | cała aplikacja |
| `03-seed.sql` | dane demonstracyjne: role, konta, 10 win z potrawami, 3 degustacje z terminami, 2 rezerwacje | dane do demo |
| `04-user-administration.sql` | rola `ADMIN`, `users.is_blocked`, konto administratora | panel kont, logowanie |
| `05-tasting-availability.sql` | widok `tasting_session_availability` i terminy na cztery najbliższe soboty | `/tastings` |
| `06-login-security.sql` | tabela `failed_logins` | logowanie (limit prób) |
| `07-wine-photos.sql` | `wines.image_path` | katalog i formularz wina |
| `08-reservation-reminders.sql` | `reservations.reminder_sent_at` | rezerwacje, CRON |
| `09-translations.sql` | `users.locale`, tabele tłumaczeń z angielskimi wersjami win i degustacji | katalog, degustacje, rejestracja |
| `10-currencies.sql` | tabela `currencies` i migawka ceny w `reservations` | ceny, rezerwacje |
| `11-registration-limit.sql` | tabela `registration_attempts` | rejestracja |
| `12-merge-owner-into-admin.sql` | konta właściciela winnicy dostają rolę `ADMIN`, rola `WINERY_OWNER` znika | spójność ról z kodem |
| `13-site-texts.sql` | tabela `site_texts` | zapis w `/admin/content` (strony działają bez niej na tekstach domyślnych) |

### Warstwa danych

Wynik zapytania (`FETCH_ASSOC`) repozytorium zamienia ręcznie na obiekt, więc widoki i kontrolery nie znają nazw kolumn. Nie używamy `FETCH_CLASS`, bo omija konstruktor i wymaga publicznych, modyfikowalnych pól, a nasze obiekty są niezmienne (`readonly`).

| Rodzaj | Klasy | Rola |
|---|---|---|
| Entity (ma `id`) | `Wine`, `User`, `Tasting`, `TastingSession`, `Reservation` | wiersz z bazy jako obiekt z typami i drobną logiką (`TastingSession::seatsFree()`, `User::verifyPassword()`) |
| DTO | `App\Dto\WineData`, `TastedWine` | dane wina do zapisu (nowe wino nie ma `id`), skrót wina na liście degustacji |
| Value Object | `App\Model\Email`, enumy `Role` i `Permission` | `Email` normalizuje adres i waliduje się w konstruktorze |

| Interfejs | Implementacja | Zapytania |
|---|---|---|
| `WineRepositoryInterface`, `WineWriterInterface` | `PostgresWineRepository` | odczyt z tłumaczeniem (`LEFT JOIN wine_translations`, `COALESCE`), zapis w transakcjach, duplikat rzuca `DuplicateWineException` |
| `UserRepositoryInterface` | `PostgresUserRepository` (singleton `instance()`) | `users JOIN roles`; skrót hasła zwraca tylko `findByEmail()` i `create()` |
| `TastingRepositoryInterface` | `PostgresTastingRepository` | `tasting_wines JOIN wines`, terminy z widoku `tasting_session_availability` |
| `ReservationRepositoryInterface` | `PostgresReservationRepository` | `book()` i `cancel()` w transakcji z `SELECT … FOR UPDATE` |
| `ReminderRepositoryInterface` | `PostgresReminderRepository` | rezerwacje do przypomnienia z językiem konta, przejęcie przez `reminder_sent_at` |
| `CurrencyRepositoryInterface` | `PostgresCurrencyRepository` | słownik walut |
| `FailedLoginRepositoryInterface`, `RegistrationAttemptRepositoryInterface` | `PostgresFailedLoginRepository`, `PostgresRegistrationAttemptRepository` | dzienniki i liczniki dla limitów prób |
| `SiteTextRepositoryInterface` | `PostgresSiteTextRepository` | odczyt zmienionych tekstów, podmiana tekstów jednego języka w transakcji, ostatnia zmiana z autorem (`LEFT JOIN users`) |

Połączenie tworzy tylko `App\Database` (`Database::shared()`, dane z `config/database.php` i zmiennych środowiskowych). W Dockerze host bazy to usługa `db:5432`; port `5433` jest dla klientów na komputerze (psql, DBeaver). Pokazy warstwy danych: `docker compose exec php php bin/demo-repositories.php`, `bin/demo-wines-crud.php` (CRUD przez DTO, z argumentem `update` albo `cleanup`) i `bin/demo-auth.php`.

## Routing / endpointy

Router (`App\Routing`) dopasowuje metodę HTTP i wzorzec adresu. Parametr w klamrach (`/wines/{id}`) trafia do akcji jako tekst, a format sprawdza kontroler: `/wines/abc` daje 400, `/wines/999` 404. Parametr `?type=` też jest walidowany (nieznana wartość: 400). Nieznana trasa to 404. Wyjątki HTTP (`BadRequest`, `Unauthorized`, `Forbidden`, `NotFound`) zamienia na stronę błędu `ErrorController`, a pod `/api/` na JSON `{"error": {"status", "reason", "message"}}`. Każdy inny błąd kończy się ogólną stroną 500, a szczegóły trafiają tylko do logu.

| Metoda | Ścieżka | Opis |
|---|---|---|
| GET | `/` | Strona główna |
| GET | `/wines` | Katalog win; filtr `?type=red`, `white`, `rose` albo `sparkling` |
| GET | `/wines/new` | Formularz nowego wina (`CELLAR_MASTER`, `ADMIN`); zarejestrowana przed `/wines/{id}` |
| POST | `/wines` | Zapis nowego wina: błędy 422, sukces 303 na stronę wina |
| GET | `/wines/{id}` | Strona wina; zły format `id` 400, brak wina 404 |
| GET, POST | `/wines/{id}/edit` | Formularz i zapis edycji (`CELLAR_MASTER`, `ADMIN`); w wersji angielskiej edytuje tłumaczenie |
| POST | `/wines/{id}/delete` | Usunięcie wina (`ADMIN`) |
| GET | `/tastings` | Degustacje i rezerwacje |
| GET | `/about` | O winnicy |
| GET | `/language/{code}`, `/currency/{code}` | Zmiana języka (`pl`, `en`) albo waluty (`PLN`, `EUR`, `USD`), zapis w ciasteczku i 303 na lokalny adres z `?return=`; nieznany kod 404 |
| GET, POST | `/login` | Logowanie: zły token CSRF 403, błędne dane 422, za dużo prób 429, sukces 303 na `/account` |
| GET, POST | `/register` | Rejestracja: błędy 422, za dużo prób 429; nowy i zajęty adres kończą się tym samym przekierowaniem |
| POST | `/logout` | Wylogowanie (token CSRF) |
| GET | `/account` | Konto (bez logowania 401) |
| GET | `/admin/users` | Panel kont (`ADMIN`); bez logowania 401, z inną rolą 403 |
| GET | `/admin/content` | Edycja tekstów serwisu w bieżącym języku (`ADMIN`) |
| POST | `/admin/content` | Zapis tekstów: błędy 422, sukces 303 |
| POST | `/admin/content/reset` | Usunięcie zmian w bieżącym języku i powrót do tekstów domyślnych |
| GET | `/api/users` | JSON z kontami i flagami `canBlock`, `canDelete`, `canChangeRole` |
| DELETE | `/api/users/{id}` | Usunięcie konta (204); token w nagłówku `X-CSRF-Token` |
| PATCH | `/api/users/{id}/block` | Blokada lub odblokowanie, ciało `{"blocked": true}` |
| PATCH | `/api/users/{id}/role` | Zmiana roli, ciało `{"role": "ADMIN"}`; własne konto 422 |
| GET | `/api/tasting-sessions` | Najbliższe terminy z wolnymi miejscami; dla zalogowanego także `myReservation` |
| POST | `/api/reservations` | Rezerwacja `{"sessionId": 5, "seats": 2}`: 201, 400, 401, 403, 404, 409 (brak miejsc, termin minął, masz już rezerwację), 422 |
| DELETE | `/api/reservations/{id}` | Anulowanie własnej rezerwacji (200 ze stanem terminu) |

## Uruchomienie przez Docker

**Wymagania:** Docker Desktop (Windows, macOS) albo Docker Engine z Docker Compose v2 (polecenie `docker compose`), Git i wolne porty `8080`, `8443`, `5433`, `8025`, `5050` (każdy można zmienić w `.env`). PHP, Composer, PostgreSQL i PHPMailer działają w kontenerach.

```bash
git clone https://github.com/LMrosz/WdPAI.git
cd WdPAI
cp .env.example .env
docker compose up --build -d
```

| Usługa | Rola | Adres na komputerze |
|---|---|---|
| `server` | nginx z HTTPS, document root `public/` | https://localhost:8443 (http://localhost:8080 przekierowuje na HTTPS) |
| `php` | PHP-FPM 8.3 z Xdebugiem; przy starcie `composer install --no-dev` | Xdebug na porcie `9003` |
| `db` | PostgreSQL z healthcheckiem, dane w wolumenie `pg-data` | `localhost:5433` |
| `cron` | ten sam obraz co `php`, `crond` uruchamia zadanie co godzinę | brak |
| `mailpit` | podgląd wysyłanych e-maili | http://localhost:8025 |
| `pgadmin-wdpai` | panel bazy | http://localhost:5050 |

Pierwszy start z pustym wolumenem sam tworzy schemat i dane demonstracyjne (`database/01`–`13`). Kontenery komunikują się po nazwach usług (`db`, `mailpit`). Zatrzymanie: `docker compose down`; start od zera z pustą bazą: `docker compose down -v`, a potem `docker compose up -d`.

Certyfikat HTTPS jest samopodpisany (powstaje przy budowie obrazu nginx), więc przeglądarka pokaże ostrzeżenie: „Zaawansowane”, potem „Przejdź do localhost”. Z ustawieniem `FORCE_HTTPS=0` w `.env` aplikacja działa pod `http://localhost:8080`.

### Zaufany certyfikat lokalny (opcjonalnie)

Żeby przeglądarka nie pokazywała ostrzeżenia, wystaw certyfikat narzędziem [mkcert](https://github.com/FiloSottile/mkcert):

```powershell
winget install FiloSottile.mkcert
mkcert -install
mkdir docker\nginx\local-certs
mkcert -cert-file docker/nginx/local-certs/dev.crt -key-file docker/nginx/local-certs/dev.key localhost 127.0.0.1 ::1
docker compose up --build -d server
```

Kontener `server` użyje tych plików zamiast certyfikatu samopodpisanego. Katalog `docker/nginx/local-certs/` jest w `.gitignore`, bo zawiera klucz prywatny.

### Aktualizacja istniejącej bazy

Potrzebna tylko wtedy, gdy wolumen `pg-data` powstał przy starszej wersji projektu: skrypty startowe nie wykonają się drugi raz. Migracje `04`–`13` pomijają to, co już jest, więc wystarczy uruchomić wszystkie:

```bash
docker compose up --build -d
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/04-user-administration.sql -f /docker-entrypoint-initdb.d/05-tasting-availability.sql -f /docker-entrypoint-initdb.d/06-login-security.sql -f /docker-entrypoint-initdb.d/07-wine-photos.sql -f /docker-entrypoint-initdb.d/08-reservation-reminders.sql -f /docker-entrypoint-initdb.d/09-translations.sql -f /docker-entrypoint-initdb.d/10-currencies.sql -f /docker-entrypoint-initdb.d/11-registration-limit.sql -f /docker-entrypoint-initdb.d/12-merge-owner-into-admin.sql -f /docker-entrypoint-initdb.d/13-site-texts.sql
```

Ścieżki wskazują pliki wewnątrz kontenera, więc polecenie działa w PowerShell, CMD i bashu.

### Debugowanie (Xdebug)

Kontener `php` ma Xdebug 3 (`docker/php/xdebug.ini`: tryb `debug`, port `9003`, host `host.docker.internal`). W VS Code z rozszerzeniem PHP Debug wystarczy `.vscode/launch.json` (folder jest w `.gitignore`):

```json
{
  "version": "0.2.0",
  "configurations": [
    { "name": "Listen for Xdebug (Docker)", "type": "php", "request": "launch", "port": 9003, "pathMappings": { "/app": "${workspaceFolder}" } }
  ]
}
```

Ustaw punkt przerwania (np. w `WineController::show`), uruchom konfigurację (F5) i otwórz https://localhost:8443/wines/1. W PhpStorm: serwer `localhost:8443` z mapowaniem katalogu projektu na `/app`, port debuggera `9003`. Wyłączenie: `xdebug.mode = off`.

## Zmienne środowiskowe

Konfiguracja zależna od środowiska jest tylko w `.env` (wzór `.env.example`; sam `.env` jest w `.gitignore`), a `config/*.php` czyta ją przez `getenv()`. Bez `.env` Docker Compose używa tych samych wartości domyślnych.

| Zmienna | Znaczenie | Wartość lokalnie |
|---|---|---|
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | baza, użytkownik i hasło; aplikacja dostaje je jako `DB_NAME`, `DB_USER`, `DB_PASSWORD` (host `db`, port `5432`) | `app`, `app`, `app_password` |
| `POSTGRES_PORT` | port PostgreSQL na komputerze | `5433` |
| `FORCE_HTTPS` | `1`: HTTP przekierowuje na HTTPS, ciasteczko sesji `Secure`, logowanie przez HTTP daje 403; `0`: praca pod `http://localhost:8080` | `1` |
| `HTTPS_PORT` | port HTTPS na komputerze | `8443` |
| `APP_URL` | adres aplikacji: linki w e-mailach i cel przekierowania z HTTP (po zmianie `HTTPS_PORT` zmień też port tutaj) | `https://localhost:8443` |
| `MAIL_HOST`, `MAIL_PORT` | serwer SMTP | `mailpit`, `1025` |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` | logowanie do SMTP i szyfrowanie (`tls`, `ssl` albo puste) | puste |
| `MAIL_FROM`, `MAIL_FROM_NAME` | nadawca wiadomości | `noreply@corvobianco.local`, `Corvo Bianco` |
| `MAILPIT_PORT` | port panelu Mailpit | `8025` |
| `PGADMIN_PORT`, `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD` | port i konto pgAdmin | `5050`, `admin@example.com`, `admin123` |
| `PGADMIN_CONTAINER_NAME` | nazwa kontenera pgAdmin (zmień, gdy `pg-admin` jest zajęty przez inny projekt) | `pg-admin` |

Wartości lokalne służą tylko do pracy na własnym komputerze; na serwerze trzeba ustawić własne hasła, prawdziwy SMTP i `APP_URL` z domeną.

## Import bazy i dane demonstracyjne

**Konta demonstracyjne** (hasło `Winiarz-2026!`, tylko do pracy lokalnej):

| Konto | Rola | Co pokazuje |
|---|---|---|
| `gosc@corvo-bianco.example` | `GUEST` | rezerwacja i anulowanie degustacji, konto |
| `piwniczy@corvo-bianco.example` | `CELLAR_MASTER` | dodawanie i edycja win, upload zdjęcia |
| `admin@corvo-bianco.example` | `ADMIN` | usuwanie win, panel kont, edycja tekstów |
| `wlasciciel@corvo-bianco.example` | `ADMIN` | drugi administrator: można nim zarządzać z konta `admin@`, ale nie własnym kontem |

Konta z `/register` zawsze dostają rolę `GUEST`; wyższe role nadaje administrator w `/admin/users`.

**Automatycznie.** Pusty wolumen dostaje przy pierwszym starcie schemat i dane demonstracyjne: 10 win, 3 degustacje z terminami, 4 konta, 2 rezerwacje i tłumaczenia.

**Z pliku eksportu.** `database/export/vinokeep-export.sql` to pełny zrzut (`pg_dump` z PostgreSQL 16: schemat, widok, indeksy, ograniczenia i dane demonstracyjne, bez właściciela i uprawnień, z `DROP … IF EXISTS`). Importuje się do pustej bazy i do bazy ze starszym schematem, na PostgreSQL 16 i nowszych. Polecenia nie używają przekierowań, więc działają w każdej powłoce:

```powershell
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/export/vinokeep-export.sql
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/05-tasting-availability.sql
```

Drugie polecenie dopisuje terminy degustacji na najbliższe soboty (eksport ma daty z dnia zrzutu); przydaje się też przed demo na starszej bazie. Poza Dockerem: `createdb vinokeep`, potem `psql -v ON_ERROR_STOP=1 -d vinokeep -f database/export/vinokeep-export.sql`.

**Odświeżenie eksportu.** Obraz `db` używa najnowszego PostgreSQL, a jego `pg_dump` dopisuje polecenia nieznane starszym wersjom (np. `SET transaction_timeout`), natomiast `pg_dump` 16 odmawia zrzutu nowszego serwera. Eksport powstaje więc w tymczasowej bazie PostgreSQL 16 utworzonej ze skryptów `database/` (czyste dane demonstracyjne, bez lokalnych kont testowych), a `docker cp` kopiuje plik bez zmiany kodowania:

```powershell
docker run -d --name vinokeep-export -e POSTGRES_USER=app -e POSTGRES_PASSWORD=app -e POSTGRES_DB=app -v "${PWD}/database:/docker-entrypoint-initdb.d:ro" postgres:16
docker logs vinokeep-export   # poczekaj na "PostgreSQL init process complete" (ok. 20 s)
docker exec vinokeep-export pg_dump -U app --no-owner --no-privileges --clean --if-exists --inserts -f /tmp/vinokeep-export.sql app
docker cp vinokeep-export:/tmp/vinokeep-export.sql database/export/vinokeep-export.sql
docker rm -f vinokeep-export
```

Eksport z 19 grudnia 2026 (migracje 01–13) zaimportowano z `ON_ERROR_STOP` do pustej bazy PostgreSQL 16.16 i 19.0 oraz drugi raz do bazy już wypełnionej.

## Testy

Testy jednostkowe PHPUnit 11 nie potrzebują bazy, sieci ani przeglądarki: repozytoria zastępują atrapy w pamięci, kontrolery testowe udostępniają pomocniki `AppController`, a obrazy do testów uploadu powstają w teście bajt po bajcie (`tests/Support`), więc testy są izolowane i powtarzalne. Każda klasa ma przypadek poprawny i błędny.

| Plik | Co sprawdza |
|---|---|
| `Service/ValidatorTest.php` | reguły walidatora: wymagane pole, e-mail, hasło, `matches`, liczby dziesiętne, `in_list`, `max_bytes`, nieznana reguła |
| `Model/EmailTest.php` | normalizacja adresu, równość, błędne adresy |
| `Model/RoleTest.php` | uprawnienia gościa, piwniczego i administratora |
| `Service/AuthServiceTest.php` | logowanie: poprawne hasło, ten sam wynik dla złego hasła i braku konta, stały skrót dla nieistniejących kont, blokada, rejestracja gościa |
| `Service/UserAdminServiceTest.php` | panel kont: administrator zarządza innym administratorem, ale nie sobą; piwniczy nie zarządza kontami; brak konta 404 |
| `Service/LoginThrottleTest.php`, `Service/RegistrationThrottleTest.php` | limity prób logowania i rejestracji, czas do odblokowania, limit wiadomości do zajętego adresu |
| `Service/FormatterTest.php`, `Model/CurrencyTest.php`, `Service/CurrencyContextTest.php` | ceny w trzech walutach, zaokrąglenia, liczby, czas trwania i daty po polsku i angielsku, waluta z ciasteczka, awaria bazy zostawia złotego |
| `Service/LocaleTest.php`, `Service/PreferenceCookieTest.php` | język z ciasteczka, błędne wartości, bezpieczna ścieżka powrotu |
| `Service/MailServiceTest.php` | przypomnienie w języku konta gościa, kwota w walucie rezerwacji |
| `Service/SiteContentTest.php`, `Service/TranslationsTest.php` | klucze, znaczniki `{…}`, scalanie tłumaczeń, kompletność katalogów PL i EN |
| `Service/ContentEditorTest.php` | edycja tekstów: niezmieniony formularz nie zapisuje niczego, zapis tylko zmienionych pól, format „etykieta \| wartość”, limity pozycji i długości, etykiety pól w obu językach |
| `Service/SiteContentOverridesTest.php` | nakładanie tekstów z panelu: lista podmieniana w całości, zmiana polska widoczna w angielskim tylko dla nietłumaczonych kluczy, klucze spoza listy pomijane |
| `RoutingTest.php` | router: trasa stała, parametr przekazany jako tekst (także kilka parametrów), query string pominięty przy dopasowaniu, `/wines/new` przed `/wines/{id}`, ta sama ścieżka z inną metodą, 404 dla nieznanej ścieżki, metody i dłuższej ścieżki, kropka jako zwykły znak, zły format id to 400 (a nie 404), klasa spoza aplikacji odrzucona |
| `Controller/AppControllerTest.php` | wspólne zabezpieczenia kontrolerów: token CSRF w formularzu i w nagłówku `X-CSRF-Token` (brak, pusty, inny, tablica, brak tokenu w sesji: 403), token z formularza nie wystarcza dla API, pola POST (tablica jako pusty tekst, tekst spoza UTF-8: 400), id z adresu (`abc`, `0`, `-1`, `1.5`, SQL: 400), 401 bez sesji, przekierowanie tylko na adres wewnętrzny, API bez `application/json`: 400 |
| `Service/ImageUploaderTest.php` | upload zdjęcia: PNG i JPEG przyjęte, odrzucone PNG udający JPEG, `.php`, brak rozszerzenia, skrypt i GIF nazwane `.png`, pusty plik, plik ponad 2 MB, za duże wymiary i liczba pikseli, przerwany upload i plik spoza żądania; zapis pod losową nazwą bez nazwy od użytkownika, usuwanie tylko plików z katalogu zdjęć |

PHPUnit jest zależnością deweloperską, a kontener `php` przy starcie instaluje tylko produkcyjne, więc przed testami (po każdym restarcie kontenera) trzeba ją doinstalować:

```powershell
docker compose exec php composer install --no-interaction
docker compose exec php vendor/bin/phpunit
```

Wynik z 21 grudnia 2026: `OK (165 tests, 819 assertions)`, bez ostrzeżeń. Te same testy i `php -l` dla każdego pliku PHP uruchamia GitHub Actions (`.github/workflows/tests.yml`) przy każdym pushu i Pull Requeście; wynik pokazuje odznaka „Testy” na początku README i karta Actions w repozytorium.

## Raport WCAG

**Zakres.** WCAG 2.2 AA. Trzynaście widoków (strona główna, katalog, strona wina, degustacje, o winnicy, logowanie, rejestracja, 404, konto, panel kont, formularz nowego wina i edycji, teksty serwisu) w obu motywach i językach przy 1280 px, siedem widoków publicznych na telefonie (375 px) w obu motywach i językach oraz stany z otwartą listą języka i otwartym menu na telefonie: razem 88 przebiegów.

**Narzędzia i data.** 19 grudnia 2026: Lighthouse 13.9.1 (kategoria Accessibility, profil komputera i telefonu) oraz axe-core 4.14.1 (reguły `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`, `best-practice`), oba w Microsoft Edge 159. Ten sam raport daje zakładka Lighthouse w narzędziach deweloperskich Chrome i Edge.

| Narzędzie | Zakres | Wynik |
|---|---|---|
| Lighthouse, komputer | 10 widoków: strona główna, katalog, strona wina, degustacje, o winnicy, logowanie, rejestracja, konto, panel kont, teksty serwisu | 100 / 100 na każdym |
| Lighthouse, telefon | te same 10 widoków | 100 / 100 na każdym |
| axe-core | 88 przebiegów opisanych w zakresie | 0 naruszeń |
| kontrast policzony wzorem WCAG | 3492 teksty z tych samych 88 przebiegów (bez tekstów na gradiencie) | 0 poniżej progu 4,5:1 (3:1 dla dużego tekstu) |

![Wynik Lighthouse dla strony głównej z datą i wersją narzędzia](docs/screenshots/lighthouse-accessibility-home.png)

Pełne raporty Lighthouse (HTML, z listą zaliczonych audytów i zrzutem strony) są w [`docs/wcag/`](docs/wcag/): po dwa na widok, np. [strona główna, komputer](docs/wcag/lighthouse-home-desktop.html), [teksty serwisu, telefon](docs/wcag/lighthouse-admin-content-mobile.html). Raport otwiera się w przeglądarce po pobraniu pliku albo sklonowaniu repozytorium.

**Kontrole ręczne:** obsługa klawiaturą w logicznej kolejności z widocznym fokusem (obrys 3 px); brak poziomego przewijania przy 320, 375, 768 i 1280 px; kontrast tekstu na gradiencie hero zmierzony na pikselach (najgorzej 5,7:1 w motywie ciemnym i 6,7:1 w jasnym, wymóg 4,5:1); wyłączone animacje przy `prefers-reduced-motion`. Pola rozwijane języka i waluty: Enter otwiera listę, Tab przechodzi do opcji, Escape zamyka listę i wraca na przycisk; przycisk ma 44 px wysokości i nazwę „Język: Polski” z widocznym tekstem (2.5.3), odsyłacze mają `lang` i `hreflang` (3.1.2). Lista jest zbudowana na `<details>` z odsyłaczami, a nie na `<select>` przełączającym stronę przy zmianie wartości, co łamałoby 3.2.2 On Input. Audyt nie obejmował czytnika ekranu.

| Naprawiony problem | Kryterium | Naprawa |
|---|---|---|
| Brak linku pomijającego nawigację | 2.4.1 Bypass Blocks (A) | link „Przejdź do treści” jako pierwszy element strony, widoczny po fokusie, prowadzi do `<main id="main">` |
| Wiadomości e-mail miały na stałe `lang="pl"` | 3.1.1 Language of Page (A) | atrybut `lang` z katalogu tekstów wybranego języka |

## Security Bingo

25 punktów A1–E5, przy każdym dowód: gdzie jest w kodzie i jak to sprawdzić. Część z nich pokazuje na żywo `docker compose exec php php bin/demo-security.php` (singleton, prepared statements, minimalne dane konta, limit prób, dziennik; skrypt sprząta po sobie).

| Punkt | Zabezpieczenie | Gdzie | Jak sprawdzić |
|---|---|---|---|
| A1 | Tylko prepared statements, natywne (`ATTR_EMULATE_PREPARES=false`) | `Database::connect()`, każde repozytorium | hasło `' OR '1'='1` w logowaniu daje 422 bez sesji; `/wines?type=' OR 1=1 --` daje 400 |
| A2 | Logowanie i rejestracja tylko przez POST | `public/index.php` | `GET /login?email=…&password=…` pokazuje tylko formularz |
| A3 | Hasła nie trafiają do logów | `LoginThrottle::recordFailure()` nie dostaje hasła; `zend.exception_ignore_args` w `docker/php/security.ini` | po nieudanym logowaniu `docker compose logs php` ma linię `[security]` bez hasła |
| A4 | Limit prób logowania | `LoginThrottle`: 5 błędów na parę e-mail+IP albo 20 na IP w 15 minut | szóste błędne logowanie daje 429 z `Retry-After` |
| A5 | Sensowne kody HTTP | `ErrorController`, wyjątki HTTP | `/wines/abc` 400, `/account` bez logowania 401, POST bez tokenu 403, nieznany adres 404, błędny formularz 422, limit 429 |
| B1 | Nie zdradzamy, czy e-mail istnieje | `AuthService::authenticate()` (stały skrót `DUMMY_HASH` wyrównuje czas: 79 i 80 ms), `SecurityController::createAccount()` | zły adres i złe hasło dają ten sam komunikat; rejestracja zajętego adresu wygląda jak nowego |
| B2 | CSRF w logowaniu | `requireValidCsrf()`, pole `csrf_token` | POST `/login` bez tokenu 403 |
| B3 | Nowe ID sesji po logowaniu | `Session::signIn()`: `session_regenerate_id(true)`, `use_strict_mode` | `PHPSESSID` przed i po zalogowaniu jest inne |
| B4 | Złożoność hasła | `SecurityController::REGISTER_RULES`: 8–64 znaków, litera, cyfra, znak specjalny, do 72 bajtów | hasło `abc` daje 422 |
| B5 | Hasło nie wraca do widoku | do widoku trafia tylko e-mail; brak `var_dump` i `print_r` | po błędzie pole hasła jest puste |
| C1 | Walidacja e-maila na serwerze | reguła `email` w `Validator`, Value Object `Email` | `to-nie-jest-email` daje 422 także bez JavaScriptu |
| C2 | CSRF w rejestracji | `requireValidCsrf()` | POST `/register` bez tokenu 403 |
| C3 | Cookie `HttpOnly` | `Session::start()` | `document.cookie` nie pokazuje `PHPSESSID` |
| C4 | Unikalny e-mail przy rejestracji | `UNIQUE` w bazie i `EmailAlreadyUsedException` (działa też przy dwóch równoczesnych żądaniach) | druga rejestracja nie zakłada konta; właściciel adresu dostaje wiadomość „Próba rejestracji” (najwyżej jedną na godzinę) |
| C5 | Minimalny zestaw danych | skrót hasła pobierają tylko `findByEmail()` i `create()` | `bin/demo-security.php`, sekcja C5 |
| D1 | Repozytorium użytkowników jako singleton | `PostgresUserRepository::instance()`, `Database::shared()` | `bin/demo-security.php`, sekcja D1 |
| D2 | Limity długości wejścia | reguły pól (`max_length`, `max_bytes`), `VARCHAR` w bazie, `postString()` odrzuca tekst spoza UTF-8 (400) | e-mail dłuższy niż 254 znaków daje 422 |
| D3 | Cookie `Secure` | `Session::start()` | przez HTTPS ciasteczko ma `Secure`, przez HTTP nie jest wysyłane |
| D4 | Escapowanie wyjścia (XSS) | `$e()` i `$t()` w widokach, `JSON_HEX_TAG`, `textContent` w JS, nagłówek CSP bez skryptów inline | `"><img src=x onerror=alert(1)>@x.pl` w logowaniu wraca jako tekst |
| D5 | Wylogowanie niszczy sesję | `Session::destroy()`, `POST /logout` z tokenem | stare `PHPSESSID` daje 401 na `/account` |
| E1 | Logowanie tylko przez HTTPS | nginx (TLS, 301 na adres z `APP_URL`, nie z nagłówka `Host`), `AppController::requireSecureConnection()` | `http://localhost:8080/login` daje 301 na `https://localhost:8443/login`, także z `Host: evil.example` |
| E2 | Hasła jako `password_hash` | `AuthService::register()`, `User::verifyPassword()` | `SELECT password_hash FROM users LIMIT 1` zaczyna się od `$2y$` |
| E3 | Cookie `SameSite` | `Session::start()`: `Lax` | atrybut widoczny w narzędziach przeglądarki |
| E4 | Brak stack trace dla użytkownika | `display_errors=0`, `catch Throwable` w `public/index.php`, `ErrorController` | błąd serwera pokazuje ogólną stronę 500, szczegóły są w `docker compose logs php` |
| E5 | Dziennik nieudanych logowań bez haseł | tabela `failed_logins`, linia `[security]` w logu | `SELECT * FROM failed_logins ORDER BY id DESC LIMIT 5` |

### Sesja, role i uprawnienia

Ciasteczko sesji nie ma daty ważności i ma `HttpOnly`, `SameSite=Lax` oraz `Secure`. W sesji jest tylko `user` (id, e-mail, nazwa, rola) i token CSRF. Każdy formularz POST ma pole `csrf_token` (`random_bytes(32)`, porównanie `hash_equals`), a żądania API (`POST`, `PATCH`, `DELETE`) niosą ten sam token w nagłówku `X-CSRF-Token`.

| Rola | Uprawnienia (`Role::permissions()`) |
|---|---|
| `GUEST` | przeglądanie, rezerwacje (każdy zalogowany) |
| `CELLAR_MASTER` | `ManageWines`: dodawanie i edycja win |
| `ADMIN` | dodatkowo `DeleteWines`, `ManageUsers` (wszystkie konta poza własnym) i `ManageContent` (teksty serwisu) |

Akcje chronione zaczynają się od `requireLogin()`, `requireUser()` albo `requirePermission()`: brak sesji daje 401, rola bez uprawnienia 403. Uprawnienia są czytane z konta w bazie, więc zmiana roli, blokada (`users.is_blocked`) i usunięcie konta działają od razu, także na aktywną sesję. Przyciski w widokach ukrywa rola z sesji, ale to tylko wygoda: ręczne wywołanie trasy też kończy się 401 albo 403. Reguły panelu kont są w `UserAdminService`: własnego konta nie można zablokować, usunąć ani zdegradować (422), więc zawsze zostaje co najmniej jeden administrator.

**Dodatkowo:** nagłówki `Content-Security-Policy` (skrypty, style, obrazy i `fetch` tylko z tej domeny, `frame-ancestors 'none'`) i `Permissions-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`; `redirect()` przyjmuje tylko ścieżki wewnętrzne; limit rejestracji (5 prób z IP na godzinę, `RegistrationThrottle`); bezpieczny upload (sekcja „Upload zdjęcia wina”).

**Ograniczenia:** certyfikat lokalny jest samopodpisany, a HSTS jest w `docker/nginx/nginx.conf` tylko jako komentarz (dotyczyłby całej nazwy `localhost`); limity prób biorą IP z połączenia (`REMOTE_ADDR`), więc za load balancerem trzeba skonfigurować zaufany nagłówek z adresem klienta; dzienniki `failed_logins` i `registration_attempts` nie są czyszczone; sesja nie wygasa po bezczynności.

## Zadanie CRON i wysyłka e-mail

### E-mail po rejestracji (PHPMailer, Mailpit)

Po założeniu konta `SecurityController` woła `MailService::sendWelcomeEmail()` i przekierowuje na `/login?registered=1&mail=sent` albo `&mail=failed`. `MailService` wysyła przez SMTP (dane z `.env` przez `config/mail.php`) wiadomość HTML z wersją tekstową, w UTF-8, z limitem połączenia 5 s. Wartości od użytkownika są escapowane, a z imienia usuwane są znaki końca linii. Każdy błąd wysyłki to `MailException`: konto zostaje założone, szczegóły trafiają do logu, a użytkownik widzi ostrzeżenie (to samo dla nowego i zajętego adresu).

Sprawdzenie: zarejestruj konto i otwórz http://localhost:8025 (wiadomość „Witaj w Corvo Bianco”). Po `docker compose stop mailpit` rejestracja pokazuje ostrzeżenie, a konto działa; `docker compose start mailpit` przywraca pocztę.

### Zadanie CRON

**Po co.** Gość rezerwuje z wyprzedzeniem i łatwo zapomina o terminie. Zadanie wysyła przypomnienie o rezerwacji, która zaczyna się w ciągu 24 godzin.

**Harmonogram.** `docker/cron/crontab`: `0 * * * * . /etc/cron.env; cd /app && php bin/send-tasting-reminders.php >> /proc/1/fd/1 2>&1`, czyli co godzinę, w kontenerze `cron` (`crond` z busybox). `docker/cron/start.sh` instaluje harmonogram i zapisuje zmienne środowiskowe do `/etc/cron.env`, bo `crond` uruchamia zadania z pustym środowiskiem.

**Co robi.** `TastingReminderJob` pobiera potwierdzone, nieprzypomniane rezerwacje z okna czasowego, przejmuje każdą w bazie (`UPDATE … SET reminder_sent_at … WHERE reminder_sent_at IS NULL`) i wysyła e-mail w języku konta gościa (data w czasie winnicy, liczba miejsc, kwota w walucie rezerwacji). Opcje: `--within=GODZINY` (1–168, domyślnie 24) i `--dry-run`. Kod wyjścia: `0` sukces, `1` nieudana wysyłka, `2` błędne argumenty lub brak bazy.

**Log.** Każde uruchomienie pisze jedną linię, np. `[2026-11-28 13:00:01 UTC] reminders: window=24h due=3 sent=3 failed=0 skipped=0`; podgląd: `docker compose logs cron`.

**Bezpieczne ponowienie.** `reminder_sent_at` działa jak zamek: rezerwację można przejąć tylko raz, więc ręczne uruchomienie tuż po godzinnym ani dwa równoległe procesy nie wyślą drugiej wiadomości. Nieudana wysyłka cofa przejęcie, więc następne uruchomienie spróbuje ponownie.

**Test.** Dodaj termin za 3 godziny z rezerwacją konta gościa i wywołaj skrypt ręcznie:

```bash
docker compose exec db psql -U app -d app -c "WITH s AS (INSERT INTO tasting_sessions (tasting_id, starts_at, seats_total) SELECT id, now() + interval '3 hours', 10 FROM tastings ORDER BY id LIMIT 1 RETURNING id) INSERT INTO reservations (user_id, session_id, seats, price_per_person_pln) SELECT u.id, s.id, 2, (SELECT price_per_person FROM tastings ORDER BY id LIMIT 1) FROM users u, s WHERE u.email = 'gosc@corvo-bianco.example'"
docker compose exec php php bin/send-tasting-reminders.php --dry-run   # due=1 sent=0
docker compose exec php php bin/send-tasting-reminders.php             # due=1 sent=1, wiadomość w Mailpit
docker compose exec php php bin/send-tasting-reminders.php             # due=0 sent=0: powtórzenie niczego nie wysyła
```

Sprzątanie: `docker compose exec db psql -U app -d app -c "DELETE FROM reservations WHERE session_id IN (SELECT id FROM tasting_sessions WHERE seats_total = 10 AND starts_at BETWEEN now() AND now() + interval '4 hours')" -c "DELETE FROM tasting_sessions WHERE seats_total = 10 AND starts_at BETWEEN now() AND now() + interval '4 hours'"`.

### Upload zdjęcia wina

Formularz wina ma pole pliku i, przy edycji, podgląd zdjęcia z opcją „Usuń zdjęcie”. `ImageUploader` nie ufa niczemu, co przysłał klient:

| Kontrola | Jak działa |
|---|---|
| Rozmiar | najwyżej 2 MB; nginx (`client_max_body_size 3m`) i PHP (`docker/php/uploads.ini`) odcinają większe żądania wcześniej, powyżej 3 MB nginx odpowiada statyczną stroną 413 |
| Prawdziwy typ MIME | `finfo` czyta zawartość; tylko `image/jpeg` i `image/png`, nagłówek `Content-Type` jest ignorowany |
| Rozszerzenie | `jpg`, `jpeg`, `png`, zgodne z typem z zawartości (`.php.jpg` i JPEG nazwany `.png` są odrzucane) |
| Obraz | `getimagesize` musi odczytać plik jako obraz; do 6000 px na bok i 24 mln pikseli |
| Pochodzenie | `is_uploaded_file`, kod błędu PHP, odrzucenie tablicy `photo[]` |

Plik dostaje losową nazwę (`bin2hex(random_bytes(16))`) i trafia do `public/uploads/wines/`, a w bazie jest tylko ścieżka względna (`wines.image_path`). Gdy zapis wina się nie uda, plik jest kasowany; podmiana zdjęcia i usunięcie wina kasują stary plik. nginx serwuje `uploads/` wyłącznie statycznie, więc przemycony plik PHP się nie wykona. Zdjęcia nie trafiają do gita.

## Deploy

Aplikacja działa lokalnie w Dockerze; link do wersji publicznej pojawi się tutaj po wdrożeniu. Konfiguracja produkcyjna wymaga zmian tylko w `.env` i certyfikacie: własne hasła bazy i pgAdmin, prawdziwy serwer SMTP, `APP_URL` z domeną, certyfikat zaufanego urzędu (np. Let's Encrypt) z włączonym nagłówkiem HSTS (`docker/nginx/nginx.conf`) oraz, za load balancerem, zaufany nagłówek z adresem klienta dla limitów prób.

## Szczegóły implementacji

### Edycja tekstów w panelu

Administrator zmienia w `/admin/content` (link „Treści” w nagłówku) teksty, które opisują konkretną winnicę: nazwę i hasło, nadtytuł, tytuł, wstęp, przycisk i statystyki strony głównej, historię, fakty, opis i cechy posiadłości na stronie „O winnicy” oraz stopkę. Listę pól, ich typy i limity trzyma `App\Service\ContentEditor::FIELDS`, więc formularz nie przyjmie klucza spoza listy (np. komunikatów walidacji). Teksty interfejsu (przyciski, komunikaty, e-maile) zostają w plikach `config/content*.php`.

- **Rodzaje pól.** Zwykły tekst, lista (jeden wiersz to jedna pozycja) i pary „etykieta | wartość” (statystyki, fakty). Każde pole ma limit długości w regułach `Validator` (te same reguły trafiają do `data-rules`, więc działa walidacja w przeglądarce i licznik znaków), a listy także limit liczby pozycji i długości jednej pozycji. Błędy wracają z kodem 422 przy polach.
- **Języki.** Formularz edytuje język, w którym jest wyświetlana strona. Pierwszeństwo mają kolejno: zmiana w danym języku, plik tego języka, zmiana polska, plik polski. Dlatego nowa nazwa winnicy wpisana po polsku obowiązuje też po angielsku (angielski plik jej nie tłumaczy), a polski tytuł strony głównej nie zastąpi angielskiego tłumaczenia.
- **Zapis.** Do tabeli `site_texts` trafiają tylko pola różne od tekstów domyślnych, jako JSON (tekst albo lista), z autorem i czasem; zapis podmienia teksty jednego języka w transakcji. „Przywróć teksty domyślne” usuwa zmiany w bieżącym języku. Formularz pokazuje datę i autora ostatniej zmiany.
- **Znaczniki.** W tekstach działa `{site.name}` (nazwa winnicy), a w stopce `{year}`.
- **Bezpieczeństwo.** Trasy wymagają `Permission::ManageContent` (401 i 403) i tokenu CSRF; każda wartość jest escapowana w widokach, więc wpisany `<script>` pokazuje się jako tekst.
- **Odporność.** `SiteContent` wczytuje zmiany raz na żądanie; gdy baza nie odpowiada, strony działają na tekstach domyślnych.

Inna winnica bez panelu: podmiana `config/content.php` i `config/content.en.php` oraz danych w `database/03-seed.sql`.

### Wielojęzyczność i waluty

- **Język.** `GET /language/{code}` (`LanguageController`) zapisuje ciasteczko `lang` (rok, `HttpOnly`, `SameSite=Lax`, `Secure` przy HTTPS) i, u zalogowanego, `users.locale`. Ścieżka powrotu musi być lokalna (`Locale::safeReturnPath()`). Teksty są w `config/content.php` (polski) i `config/content.en.php` (tylko różnice); brakujący klucz zostaje po polsku. `TranslationsTest` pilnuje kompletności kluczy i znaczników.
- **Co się tłumaczy.** Widoki, komunikaty walidacji (serwer i JavaScript), błędy HTML i JSON, komunikaty po przekierowaniu, e-maile, atrybut `lang` oraz dane z bazy: nazwy i opisy win i degustacji w `wine_translations` i `tasting_translations` (repozytoria biorą tłumaczenie pole po polu przez `COALESCE`). Formularz wina w wersji angielskiej zapisuje tłumaczenie, a pola wspólne (cena, rocznik, zdjęcie) w `wines`.
- **Formaty.** `Formatter` bierze wzorce z katalogu: „5 grudnia 2026, 14:00” albo „December 5, 2026, 14:00”, „165 zł” albo „PLN 165”, odmiana czasu trwania.
- **Przypomnienia z CRON** są w języku konta (`users.locale`), bo zadanie nie ma ciasteczka.
- **Waluty.** W bazie jest jedna cena w PLN, inna waluta powstaje przy wyświetlaniu (kurs z `currencies`, zmiana: `UPDATE currencies SET rate_per_pln = … WHERE code = 'EUR'`). `GET /currency/{code}` zapisuje ciasteczko `currency`. Rezerwacja zapisuje migawkę ceny, waluty i kursu w tej samej transakcji, a `total_amount` liczy baza, więc późniejsza zmiana kursu nie zmienia kwoty rezerwacji. Formularz wina przyjmuje cenę w złotych; płatności online nie ma.

### JavaScript i walidacja formularzy

JavaScript dokłada wygodę do działającej strony: bez niego formularze waliduje serwer, a katalog filtrują linki. `public/js/app.js` (moduł ES) uruchamia moduły z `public/js/modules/`; każdy szuka swoich elementów i nic nie robi, gdy ich nie ma.

| Moduł | Co robi |
|---|---|
| `validation-rules.js`, `form-validation.js`, `field-feedback.js` | te same reguły co `Validator` w PHP, zdarzenia `change`, `input`, `submit` w formularzach z `data-validate`, komunikaty przy polach, `aria-invalid`, podsumowanie błędów |
| `password-toggle.js`, `char-counter.js` | „Pokaż hasło” i licznik znaków pól z limitem |
| `wine-search.js` | wyszukiwarka w katalogu bez wielkości liter i polskich znaków, liczba wyników w `role="status"` |
| `mobile-menu.js` | zwijane menu na telefonie (`aria-expanded`, Escape) |
| `switcher-menu.js` | pola rozwijane języka i waluty (`partials/switcher.html.php`, `<details>`): otwarcie jednej listy zamyka drugą, Escape i kliknięcie obok zwijają listę; bez JavaScriptu lista też się otwiera |
| `api-client.js`, `dom.js`, `messages.js` | wspólny klient Fetch (token CSRF, limit czasu, `ApiError`), budowanie elementów przez `textContent`, teksty z bloku `#js-messages` |

Reguły pól są zapisane raz, tekstem (`['required', 'max_length:254']`): serwer stosuje je przez `Validator::withRules()`, a widok wypisuje je w `data-rules`. Formularze mają `novalidate`, błędy wracają z kodem 422 i są powiązane z polami (`aria-describedby`), a sukces kończy się przekierowaniem 303 (Post/Redirect/Get). Komunikaty JavaScriptu pochodzą z katalogu tekstów, więc podążają za językiem.

**Fetch API.** Panel `/admin/users` (`public/js/users.js`) pobiera listę z `GET /api/users` i wysyła `PATCH` i `DELETE`; obsługuje wczytywanie, pustą listę, błąd sieci (limit 15 s) i błąd API z przyciskiem „Spróbuj ponownie”, a usunięcie wymaga potwierdzenia w wierszu. Rezerwacje (`public/js/reservations.js`) dokładają do terminów na `/tastings` formularz rezerwacji albo przycisk anulowania; pole liczby osób ma `max` równe limitowi grupy i wolnym miejscom, a po odpowiedzi 409 albo 404 skrypt pobiera aktualne terminy.

### Motyw i responsywność

Oba motywy opisują te same zmienne CSS w `public/css/style.css` (`:root` i `html[data-theme="dark"]`). `public/js/theme-init.js`, ładowany synchronicznie w `<head>`, ustawia `data-theme` przed renderem (bez migania strony; plik zamiast skryptu inline ze względu na CSP), a pierwszy wybór uwzględnia `prefers-color-scheme`. Przycisk w nagłówku przełącza: systemowy, jasny, ciemny; wybór jest w `localStorage` (`theme`) i przenosi się między kartami.

Układ jest mobile-first z jednym punktem przełamania `@media (min-width: 64rem)`. Tablet obsługują elastyczne układy: siatki `repeat(auto-fit, minmax(…, 1fr))` same dobierają liczbę kolumn (jedna na telefonie, dwie przy 768 px, trzy lub cztery na komputerze), a `.page` ma szerokość `min(100% - marginesy, maksimum)`, więc osobny breakpoint tabletowy nie jest potrzebny. Na telefonie nawigacja i pola rozwijane języka i waluty są schowane za przyciskiem „Menu”. Sprawdzono 13 widoków przy 320, 360, 375, 390, 414, 768 i 1280 px oraz poziomo na telefonie, w obu językach i motywach: brak poziomego przewijania, pola formularzy mają co najmniej 16 px. Widok `/admin/content` sprawdzono przy 375 i 1024 px.

## Zasady developmentu

- Osobna gałąź dla każdego większego zakresu prac, a w niej małe, logiczne commity (`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`).
- Mobile-first, jeden breakpoint desktopowy (`min-width: 64rem`).
- Bez skryptów i stylów inline (blokuje je CSP).
- Sekrety wyłącznie w `.env` (wzór: `.env.example`).
- Końce linii ustala `.gitattributes`: w repozytorium LF, a pliki czytane przez kontenery (`*.sh`, `*.conf`, `*.ini`, `Dockerfile`, `crontab`) mają LF także na dysku.
- Każdy push i Pull Request przechodzi przez GitHub Actions (`php -l` i PHPUnit); gałęzi z czerwonym wynikiem nie scalamy do `main`.
- Zasady dla asystenta AI: `AGENTS.md`.

## Autorzy i zakres odpowiedzialności

- Łukasz Mroszczak: autor całego projektu (projekt interfejsu, backend w PHP, baza PostgreSQL, Docker, testy, dokumentacja).
