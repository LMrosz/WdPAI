# VinoKeep

VinoKeep to aplikacja webowa dla winnic: prezentuje ofertę (wina, degustacje, historię posiadłości) i będzie służyć do zarządzania winnicą. Projekt na kurs „Wstęp do Projektowania Aplikacji Internetowych” (WdPAI), budowany w PHP w architekturze MVC. Domyślna treść jest przygotowana dla winnicy Corvo Bianco, ale wszystkie napisy są wydzielone do konfiguracji, żeby platforma działała dla dowolnej winnicy.

## Autorzy i zakres odpowiedzialności

- Łukasz Mroszczak: autor całego projektu (projekt interfejsu, backend w PHP, baza PostgreSQL, Docker, testy, dokumentacja).

## Opis problemu i główne funkcje

**Problem.** Mała winnica przyjmuje gości na degustacje, ale ofertę win i wolne terminy zwykle trzyma w arkuszach, a rezerwacje zbiera telefonicznie lub mailowo. Łatwo wtedy o podwójną rezerwację tego samego miejsca, nieaktualny katalog i gości, którzy zapomnieli o terminie. Zespół winnicy (piwniczy, administratorzy, właściciel) potrzebuje też prostego sposobu na prowadzenie katalogu i kont bez dostępu do bazy.

**Rozwiązanie.** VinoKeep łączy w jednym miejscu katalog win z opisami i zdjęciami, ofertę degustacji z aktualną liczbą wolnych miejsc, rezerwacje online, w których baza nie pozwala sprzedać więcej miejsc, niż jest, oraz przypomnienia e-mailem dzień przed terminem. Uprawnienia zależą od roli: gość rezerwuje, piwniczy prowadzi katalog, administrator (może być ich wielu) dodatkowo usuwa wina i zarządza wszystkimi kontami, także innych administratorów.

**Główny przepływ (do demo):** gość zakłada konto (e-mail powitalny w Mailpit) → loguje się → wybiera degustację na `/tastings` i rezerwuje miejsca bez przeładowania strony → dzień przed terminem zadanie CRON wysyła przypomnienie. Równolegle piwniczy dodaje wino ze zdjęciem, a administrator blokuje lub usuwa konta w panelu `/admin/users`.

| Obszar | Co robi | Status |
|---|---|---|
| Strona startowa (`/`) | Hero, statystyki winnicy, przyciski do głównych sekcji | gotowe |
| Nasze wina (`/wines`) | Katalog win w siatce kart, filtr rodzaju (`?type=`) i rozbudowana strona szczegółów wina (`/wines/{id}`: opis, notatki degustacyjne, potrawy, temperatura podawania, leżakowanie, karta z ceną i sekcja „Zobacz także”) | gotowe (dane z PostgreSQL) |
| Degustacje (`/tastings`) | Oferty degustacji z winami i najbliższymi terminami (wolne miejsca z widoku bazy), kroki rezerwacji oraz formularze rezerwacji i anulowania dla zalogowanych | gotowe, dane z bazy, rezerwacje przez Fetch API (wymagają JavaScriptu) |
| O winnicy (`/about`) | Historia, fakty i cechy posiadłości | gotowe |
| Logowanie (`/login`) | Uwierzytelnianie hasłem (`password_verify`), sesja z nowym id po zalogowaniu, jeden ogólny komunikat przy złym adresie lub haśle, token CSRF | gotowe |
| Rejestracja (`/register`) | Walidacja e-maila i hasła (długość, litera, cyfra, znak specjalny, powtórzenie), zapis konta gościa ze skrótem hasła (`password_hash`), jednakowa odpowiedź dla nowego i zajętego adresu (formularz nie zdradza, kto ma konto), wiadomość powitalna e-mailem | gotowe |
| Wylogowanie (`POST /logout`) | Czyści sesję, wygasza ciasteczko i niszczy sesję; wymaga tokenu CSRF | gotowe |
| Konto (`/account`) | Dane zalogowanego użytkownika, jego rola i uprawnienia; bez logowania 401 | gotowe |
| Zarządzanie winami (`/wines/new`, `/wines/{id}/edit`) | Formularze dodawania i edycji z walidacją, usuwanie z potwierdzeniem; piwniczy i administrator dodają i edytują, a usuwa administrator; formularz w wersji angielskiej edytuje angielskie tłumaczenie | gotowe |
| Panel użytkowników (`/admin/users`) | Lista kont pobierana przez Fetch API (`GET /api/users`), blokowanie i odblokowywanie (`PATCH`), usuwanie (`DELETE`) oraz nadawanie ról, także roli administratora (poza własnym kontem); stany wczytywania, pustej listy i błędów | gotowe |
| Teksty serwisu | Wszystkie napisy i nazwa marki w katalogach `config/content.php` (polski) i `config/content.en.php` (angielski) | gotowe |
| Ceny w kilku walutach | Przełącznik PLN / EUR / USD w nagłówku (`/currency/{code}`), ceny win i degustacji przeliczane z PLN po kursie z tabeli `currencies`; rezerwacja zapisuje cenę, walutę, kurs i łączną kwotę z chwili rezerwacji (widać je w panelu rezerwacji i w mailu z przypomnieniem) | gotowe |
| Dwa języki | Przełącznik PL/EN w nagłówku (`/language/{code}`), wybór zapamiętany w ciasteczku i w koncie; tłumaczone są teksty widoków, komunikaty walidacji, błędy API, e-maile (przypomnienia z CRON w języku konta), nazwy i opisy win oraz degustacji z bazy, daty, ceny i liczby; test pilnuje, żeby żaden klucz nie zniknął z angielskiego | gotowe |
| Motyw jasny/ciemny | Przełącznik w nagłówku: tryb systemowy, jasny lub ciemny, wybór zapamiętany w przeglądarce | gotowe |
| Dostępność (WCAG) | Pełny audyt WCAG 2.2 AA (axe-core i Lighthouse, oba motywy i języki, ręczne sprawdzenie klawiatury i ekranu telefonu), raport w sekcji „Audyt WCAG” | gotowe |
| Testy jednostkowe | PHPUnit: walidator, adres e-mail, role i uprawnienia, logowanie, panel kont, limity logowania i rejestracji, formatowanie, język i spójność tłumaczeń; polecenie w sekcji „Testy jednostkowe” | gotowe |
| Eksport bazy | Pełny plik `database/export/vinokeep-export.sql` (schemat i dane demonstracyjne), sprawdzony importem do pustej bazy | gotowe |
| Wdrożenie na serwer | Publiczny adres aplikacji | planowane, jeszcze niewykonane |
| Baza PostgreSQL | Schemat z 12 tabelami i jednym widokiem (użytkownicy, role, wina, degustacje, rezerwacje, tłumaczenia, waluty, dziennik nieudanych logowań), indeksy, dane demonstracyjne i warstwa danych przez PDO (encje, repozytoria, DTO, Value Object) | gotowe, aplikacja czyta z bazy wina, degustacje i konta, a zapisuje konta oraz wina |
| Role użytkowników | `GUEST`, `CELLAR_MASTER` i `ADMIN` (może być ich wielu; dawna rola właściciela została połączona z administratorem) z uprawnieniami sprawdzanymi po stronie serwera (401 bez logowania, 403 przy niewłaściwej roli) | gotowe |
| Bezpieczeństwo | HTTPS z przekierowaniem z HTTP, limit prób logowania (429 i `Retry-After`), dziennik nieudanych logowań bez haseł, singleton repozytorium użytkowników, błędy tylko w logu serwera; tabela dowodów dla wszystkich punktów A1–E5 w sekcji „Bezpieczeństwo — Security Bingo” | gotowe |
| Rezerwacje degustacji | Zalogowany użytkownik rezerwuje i anuluje miejsca na `/tastings` bez przeładowania strony (`POST /api/reservations`, `DELETE /api/reservations/{id}`); liczbę wolnych miejsc zwraca widok bazy, a zapis działa w transakcji z blokadą terminu, więc nie da się sprzedać więcej miejsc, niż jest | gotowe |
| E-mail po rejestracji | Po założeniu konta aplikacja wysyła wiadomość powitalną przez SMTP (PHPMailer); lokalnie ląduje w Mailpit (http://localhost:8025). Awaria poczty nie cofa konta, użytkownik widzi tylko ostrzeżenie | gotowe |
| Zdjęcia win | Piwniczy dodaje, podmienia i usuwa zdjęcie butelki w formularzu wina; plik jest sprawdzany (rozmiar, prawdziwy typ MIME, rozszerzenie) i zapisywany pod losową nazwą, a w bazie jest tylko ścieżka | gotowe |
| Zadanie CRON | Co godzinę kontener `cron` wysyła gościom przypomnienie o degustacji, która zaczyna się w ciągu 24 godzin; zadanie zapisuje wynik w logu i jest bezpieczne przy powtórzeniu | gotowe |
| Edycja treści | Edycja treści w panelu | planowane w przyszłości |

## Zrzuty ekranu

Zrzuty pochodzą z działającej aplikacji (1280 px, o ile nie podano inaczej); kolejne wersje językowe i motywy pokazują, że przełączniki działają.

| Widok | Zrzut |
|---|---|
| Strona główna, polski, motyw jasny | ![Strona główna](docs/screenshots/home-pl-light.png) |
| Katalog win, polski, motyw jasny | ![Katalog win](docs/screenshots/wines-pl-light.png) |
| Strona wina, polski, motyw ciemny (cała strona) | ![Strona wina](docs/screenshots/wine-detail-pl-dark.png) |
| Degustacje, angielski, motyw jasny (cała strona) | ![Degustacje po angielsku](docs/screenshots/tastings-en-light.png) |
| Logowanie, polski | ![Logowanie](docs/screenshots/login-pl-light.png) |
| Panel użytkowników, angielski, motyw ciemny | ![Panel użytkowników](docs/screenshots/admin-users-en-dark.png) |
| Katalog win, angielski, ceny w euro (z objaśnieniem kursu) | ![Katalog win w euro](docs/screenshots/wines-en-eur-light.png) |
| Strona główna na telefonie (375 px) | ![Strona główna na telefonie](docs/screenshots/home-pl-mobile.png) |
| Katalog win na telefonie (375 px) | ![Katalog win na telefonie](docs/screenshots/wines-pl-mobile.png) |
| Strona wina na telefonie, motyw ciemny (375 px) | ![Strona wina na telefonie](docs/screenshots/wine-detail-pl-mobile.png) |
| Degustacje na telefonie, angielski (375 px) | ![Degustacje na telefonie](docs/screenshots/tastings-en-mobile.png) |
| Logowanie na telefonie, motyw ciemny (375 px) | ![Logowanie na telefonie](docs/screenshots/login-pl-mobile.png) |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (własny MVC, autoloading PSR-4 przez Composer) |
| Serwer HTTP | Nginx + PHP-FPM |
| Baza danych | PostgreSQL (kontener `db`), dostęp z PHP przez PDO i sterownik `pdo_pgsql` |
| Frontend | HTML (widoki PHP), jeden plik CSS (zmienne CSS, Flexbox, Grid, mobile-first), JavaScript bez bibliotek (przełącznik motywu, walidacja formularzy, wyszukiwarka win, Fetch API w panelu użytkowników i w rezerwacjach degustacji) |
| Konteneryzacja | Docker Compose |
| Poczta | PHPMailer (SMTP), lokalnie Mailpit do podglądu wiadomości |
| Zadania cykliczne | `crond` (busybox) w osobnym kontenerze `cron`, skrypt `bin/send-tasting-reminders.php` |
| Narzędzia | Mailpit (podgląd maili), pgAdmin (zarządzanie bazą) |

## Architektura

Aplikacja ma własną, lekką architekturę MVC bez frameworka. Żądanie przechodzi przez warstwy w jednym kierunku, a każda warstwa korzysta tylko z tych, które leżą pod nią:

```mermaid
flowchart TD
    Browser[Przeglądarka] -->|HTTPS| Nginx[nginx]
    Nginx -->|FastCGI| Index["public/index.php (punkt wejścia)"]
    Index --> Routing["Routing: metoda + wzorzec adresu"]
    Routing --> Controller["Kontrolery (AppController i potomkowie): żądanie, status HTTP, odpowiedź"]
    Controller --> View["Widoki public/views + partiale: HTML, escapowanie"]
    Controller --> Service["Serwisy: AuthService, UserAdminService, LoginThrottle, MailService, ImageUploader, Validator"]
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
| Serwisy | `src/Service/` | reguły aplikacji: logowanie, limit prób, blokady i role, e-maile, upload zdjęć, język i waluta, zadanie CRON | nie renderuje widoków i nie zwraca odpowiedzi HTTP (to robi kontroler) |
| Repozytoria | `src/Repository/` | interfejsy i implementacje dla PostgreSQL; jedyne miejsce z SQL, transakcje (`RunsInTransaction`) | nie decyduje o uprawnieniach |
| Model, DTO, wyjątki | `src/Model/`, `src/Dto/`, `src/Exception/` | typowane obiekty (`User`, `Wine`, `Reservation`, `Email`, `Role`, `Permission`) i wyjątki z kodem HTTP | nie sięga do bazy |
| Widoki i frontend | `public/views/`, `public/js/`, `public/css/` | HTML (layout i partiale), walidacja po stronie przeglądarki, Fetch API, style | nie zna bazy; dane dostaje od kontrolera |

Zależności prowadzą w dół: kontroler zależy od serwisów i od **interfejsów** repozytoriów (np. `WineRepositoryInterface`), a konkretną implementację PostgreSQL tworzy tylko konstruktor kontrolera (`$wines ?? new PostgresWineRepository(...)`), więc testy i przyszłe źródła danych mogą podać własną. Jedyne odstępstwo: modele `Tasting` i `TastingSession` używają pomocniczego `Formatter` do napisów ceny i daty.

## Uruchomienie przez Docker (szybki start)

### Wymagania

- Docker Desktop (Windows, macOS) albo Docker Engine z wtyczką Docker Compose v2 (Linux); polecenie `docker compose`, nie starsze `docker-compose`,
- Git,
- wolne porty na komputerze: `8080` i `8443` (aplikacja), `5433` (PostgreSQL dla klientów na hoście), `8025` (Mailpit) i `5050` (pgAdmin); każdy można zmienić w `.env` (sekcja „Zmienne środowiskowe”),
- nic więcej: PHP, Composer, PostgreSQL i PHPMailer działają w kontenerach.

### Uruchomienie

```bash
git clone https://github.com/LMrosz/WdPAI.git
cd WdPAI
cp .env.example .env
docker compose up --build -d
```

| Usługa | Adres |
|---|---|
| Aplikacja | https://localhost:8443 (http://localhost:8080 przekierowuje na HTTPS) |
| Mailpit | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |

Konta demonstracyjne (hasło `Winiarz-2026!`, tylko do pracy lokalnej): `gosc@corvo-bianco.example` (gość), `piwniczy@corvo-bianco.example` (piwniczy), `admin@corvo-bianco.example` i `wlasciciel@corvo-bianco.example` (obaj administratorzy). Pierwszy start z pustym wolumenem sam tworzy schemat i dane demonstracyjne (skrypty `database/01`–`12`), nic nie trzeba importować ręcznie.

Aplikacja działa przez HTTPS z certyfikatem samopodpisanym, który powstaje przy budowie obrazu nginx (tylko do pracy lokalnej), więc przeglądarka pokaże ostrzeżenie: wybierz „Zaawansowane”, a potem „Przejdź do localhost”. Ostrzeżenie znika, gdy zaufasz certyfikatowi lokalnemu z `mkcert` (opcjonalnie, patrz „Zaufany certyfikat lokalny” niżej). Jeśli wolisz zwykłe HTTP, ustaw w `.env` `FORCE_HTTPS=0` i uruchom `docker compose up -d`; wtedy aplikacja działa pod `http://localhost:8080` (szczegóły w „Bezpieczeństwo — Security Bingo”).

### Zaufany certyfikat lokalny (opcjonalnie)

Bez tego kroku aplikacja działa z certyfikatem samopodpisanym z obrazu nginx. Żeby przeglądarka nie pokazywała ostrzeżenia, wystaw certyfikat narzędziem [mkcert](https://github.com/FiloSottile/mkcert). Jego własny urząd certyfikacji trafia do magazynu zaufanych certyfikatów na Twoim komputerze (system poprosi o potwierdzenie).

```powershell
winget install FiloSottile.mkcert
mkcert -install
mkdir docker\nginx\local-certs
mkcert -cert-file docker/nginx/local-certs/dev.crt -key-file docker/nginx/local-certs/dev.key localhost 127.0.0.1 ::1
docker compose up --build -d server
```

Przy starcie kontener `server` kopiuje te pliki zamiast certyfikatu samopodpisanego (w logu: `local-cert: używam certyfikatu z docker/nginx/local-certs`). Katalog `docker/nginx/local-certs/` jest w `.gitignore`, bo zawiera klucz prywatny. Po odnowieniu certyfikatu wystarczy `docker compose restart server`. Firefox ma własny magazyn zaufanych certyfikatów; `mkcert -install` obsługuje go, jeśli jest zainstalowany w momencie instalacji.

Porty i dane dostępowe są w pliku `.env`, który powstaje z wzoru `.env.example` (pełna lista w sekcji „Zmienne środowiskowe”). Zatrzymanie: `docker compose down`.

### Aktualizacja istniejącej bazy (tylko gdy masz wolumen z wcześniejszej wersji)

Świeża instalacja tego nie potrzebuje. Jeśli wolumen `pg-data` istnieje już z wcześniejszej wersji projektu, skrypty startowe nie uruchomią się drugi raz i nowe migracje trzeba wykonać ręcznie (patrz też „Baza danych”). Po aktualizacji ze starszej wersji projektu trzeba dopisać do działającej bazy migrację `04` (rola administratora i blokowanie kont):

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/04-user-administration.sql
```

Rezerwacje degustacji (widok bazy i terminy demonstracyjne) dopisuje do działającej bazy migracja `05`; aplikacja czyta z tego widoku, więc **bez niej `/tastings` przestaje działać**. Dziennik nieudanych logowań dopisuje migracja `06`; **bez niej logowanie przestaje działać**, bo każde sprawdzenie limitu prób czyta tę tabelę:

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/05-tasting-availability.sql
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/06-login-security.sql
```

Zabezpieczenia (HTTPS, limit prób logowania) zmieniają też obrazy (nginx z TLS i ustawienia PHP), więc po pobraniu kodu uruchom `docker compose up --build -d`.

Poczta, upload zdjęć i zadanie CRON dopisują do działającej bazy dwie migracje: `07` (kolumna `wines.image_path` na zdjęcia) i `08` (kolumna `reservations.reminder_sent_at` dla zadania CRON). **Bez nich nie działa formularz wina, katalog win ani rezerwacje**, bo zapytania czytają te kolumny:

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/07-wine-photos.sql
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/08-reservation-reminders.sql
```

Po pobraniu kodu z pocztą, uploadem i CRON-em uruchom `docker compose up --build -d`: obraz nginx ma nowe limity wysyłania plików, kontener `php` instaluje PHPMailera poleceniem `composer install`, a nowy kontener `cron` zaczyna wykonywać harmonogram.

Wielojęzyczność i waluty dopisują migracje `09` (tłumaczenia win i degustacji oraz kolumna `users.locale`) i `10` (waluty cen oraz migawka ceny w rezerwacjach). **Bez nich katalog win, degustacje, rejestracja i rezerwacje nie działają**, bo zapytania czytają nowe tabele i kolumny. Skrypty można uruchomić ponownie bez szkody:

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/09-translations.sql
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/10-currencies.sql
```

Kolejne dwie migracje to `11` (tabela `registration_attempts` do limitu rejestracji; **bez niej rejestracja kończy się błędem 500**) i `12` (połączenie roli właściciela winnicy z administratorem: konto właściciela dostaje rolę `ADMIN`, a rola `WINERY_OWNER` znika). Obie można uruchomić ponownie bez szkody:

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/11-registration-limit.sql
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/12-merge-owner-into-admin.sql
```

Zmiany w nginx (przekierowanie z `APP_URL`, nagłówki `Content-Security-Policy` i `Permissions-Policy`) wymagają przebudowania obrazu: `docker compose up --build -d server`.

## Zmienne środowiskowe

Konfiguracja zależna od środowiska jest wyłącznie w pliku `.env` (wzór: `.env.example`, sam `.env` jest w `.gitignore`); w kodzie nie ma haseł ani adresów serwerów. Bez pliku `.env` Docker Compose używa tych samych wartości domyślnych co `.env.example`. Na produkcji wartości ustawia się w `.env` na serwerze albo w menedżerze sekretów, a kod się nie zmienia.

| Zmienna | Znaczenie | Wartość lokalnie |
|---|---|---|
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | baza, użytkownik i hasło PostgreSQL; `docker-compose.yaml` przekazuje je aplikacji jako `DB_NAME`, `DB_USER`, `DB_PASSWORD` (host `db`, port `5432` w sieci Dockera) | `app`, `app`, `app_password` |
| `POSTGRES_PORT` | port PostgreSQL na komputerze (dla `psql`, DBeaver, pgAdmin poza Dockerem) | `5433` |
| `FORCE_HTTPS` | `1`: port 8080 przekierowuje na HTTPS, ciasteczko sesji jest `Secure`, logowanie przez HTTP daje 403; `0`: praca przez `http://localhost:8080` | `1` |
| `HTTPS_PORT` | port HTTPS na komputerze | `8443` |
| `APP_URL` | adres aplikacji (bez końcowego `/`): linki w e-mailach i cel przekierowania z http na https; po zmianie `HTTPS_PORT` zmień też port w tym adresie | `https://localhost:8443` |
| `MAIL_HOST`, `MAIL_PORT` | serwer SMTP | `mailpit`, `1025` |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` | logowanie do SMTP i szyfrowanie (`tls`, `ssl` albo puste) | puste |
| `MAIL_FROM`, `MAIL_FROM_NAME` | nadawca wiadomości | `noreply@corvobianco.local`, `Corvo Bianco` |
| `MAILPIT_PORT` | port panelu Mailpit | `8025` |
| `PGADMIN_PORT`, `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD` | port i konto panelu pgAdmin | `5050`, `admin@example.com`, `admin123` |
| `PGADMIN_CONTAINER_NAME` | nazwa kontenera pgAdmin; zmień ją, gdy na komputerze jest już kontener `pg-admin` z innego projektu | `pg-admin` |

Wartości lokalne służą tylko do pracy na własnym komputerze. Na serwerze trzeba ustawić własne hasła (`POSTGRES_PASSWORD`, `PGADMIN_DEFAULT_PASSWORD`), prawdziwy serwer SMTP i `APP_URL` z domeną.

## Import bazy i dane demonstracyjne

**Automatycznie przy pierwszym starcie.** Gdy wolumen `pg-data` jest pusty, kontener `db` wykonuje po kolei skrypty `database/01`–`12`: schemat, indeksy, dane demonstracyjne (10 win, 3 degustacje, 4 konta), widok wolnych miejsc, tłumaczenia, waluty, limit rejestracji i połączenie roli właściciela z administratorem. Nic nie trzeba importować ręcznie.

**Konta demonstracyjne** (hasło `Winiarz-2026!`, tylko do pracy lokalnej):

| Konto | Rola | Co pokazuje |
|---|---|---|
| `gosc@corvo-bianco.example` | `GUEST` | rezerwacja i anulowanie degustacji, konto |
| `piwniczy@corvo-bianco.example` | `CELLAR_MASTER` | dodawanie i edycja win, upload zdjęcia |
| `admin@corvo-bianco.example` | `ADMIN` | usuwanie win, blokowanie i usuwanie kont gości |
| `wlasciciel@corvo-bianco.example` | `ADMIN` | drugi administrator: pokazuje, że administrator zarządza innym administratorem, ale nie własnym kontem |

**Terminy degustacji przed prezentacją.** Skrypt `05-tasting-availability.sql` dodaje terminy na sobotę bieżącego tygodnia i trzy kolejne, liczone od dnia, w którym uruchomiono bazę. Na świeżej instalacji terminy są więc zawsze aktualne. Jeśli wolumen bazy powstał kilka tygodni wcześniej albo baza pochodzi z importu pliku eksportu, przed demo dopisz nowe terminy (skrypt pomija już istniejące, więc można go uruchamiać wielokrotnie):

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/05-tasting-availability.sql
```

**Import z pliku.** Pełny eksport (schemat i dane demonstracyjne) jest w `database/export/vinokeep-export.sql`; polecenia importu i odświeżania eksportu są w sekcji „Eksport bazy danych”.

## Baza danych (PostgreSQL)

Wina są przechowywane w PostgreSQL. Połączenie PDO tworzy w jednym miejscu klasa `App\Database` (konfiguracja ze zmiennych środowiskowych w `config/database.php`), a cały SQL jest w repozytoriach z `App\Repository` (osobno wina, degustacje i użytkownicy). Dane opuszczają repozytorium jako obiekty z `App\Model`, opisane w sekcji „Warstwa danych”.

### Model relacyjny

```mermaid
erDiagram
    roles ||--o{ users : "ma rolę"
    users ||--o{ reservations : "składa"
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

`tasting_session_availability` to widok (nie tabela): łączy terminy z rezerwacjami i liczy wolne miejsca. `failed_logins` i `registration_attempts` to dzienniki bez kluczy obcych, bo wpis powstaje też dla adresów, których nie ma w `users`.

| Tabela | Do czego służy | Najważniejsze reguły |
|---|---|---|
| `roles` | Role użytkowników (`GUEST`, `CELLAR_MASTER`, `ADMIN`) | unikalny `code` |
| `users` | Konta; hasło tylko jako skrót z `password_hash()`, `is_blocked` zamyka logowanie, `locale` to język konta | unikalny e-mail zapisany małymi literami, rola wymagana, tylko jedno konto z rolą `WINERY_OWNER` (częściowy indeks `users_single_owner_idx`) |
| `wines` | Katalog win; cena to kwota w PLN, a napis „165 zł” składa aplikacja | `category` tylko `red`, `white`, `rose`, `sparkling`; cena od 0; moc alkoholu w zakresie 0–25; to samo wino i rocznik nie mogą się powtórzyć |
| `wine_pairings` | Potrawy pasujące do wina (relacja 1:N) | kolejność w `sort_order`, usunięcie wina usuwa jego potrawy |
| `wine_translations` | Wersje językowe nazwy, opisu, aromatu, smaku i potraw wina, klucz `(wine_id, locale)` | pole `NULL` oznacza „użyj wersji podstawowej (polskiej)”, usunięcie wina usuwa tłumaczenia |
| `tasting_translations` | Wersje językowe nazwy, plakietki i opisu degustacji, klucz `(tasting_id, locale)` | jak wyżej |
| `tastings` | Rodzaje degustacji z oferty | unikalna nazwa, czas, liczba osób i cena dodatnie |
| `tasting_wines` | Wina podawane na degustacji (relacja M:N) | klucz główny złożony z obu kluczy obcych |
| `tasting_sessions` | Terminy degustacji z liczbą miejsc | jeden termin na degustację i godzinę |
| `reservations` | Rezerwacje gości na terminy z migawką ceny: cena za osobę w PLN, waluta, kurs i `total_amount` (kolumna generowana: miejsca × cena × kurs, zaokrąglone do 2 miejsc) | 1–12 miejsc, status `confirmed` lub `cancelled`, jedna rezerwacja użytkownika na termin, waluta z tabeli `currencies` (`RESTRICT`), kurs dodatni |
| `failed_logins` | Dziennik nieudanych prób logowania: adres e-mail małymi literami, IP, powód, przeglądarka i czas; bez haseł | powód tylko `invalid_credentials` albo `account_blocked`, indeks `(email, ip_address, attempted_at)` do limitu prób |
| `registration_attempts` | Próby rejestracji, które przeszły walidację: adres e-mail małymi literami, IP, czy do właściciela adresu poszła wiadomość, czas; bez haseł | indeksy `(ip_address, attempted_at)` do limitu z IP i częściowy `(email, attempted_at) WHERE notice_sent` do limitu wiadomości |
| `currencies` | Słownik walut cen: kod ISO, symbol i kurs względem PLN (ile jednostek waluty przypada na 1 zł), kolejność w przełączniku | kod trzy wielkie litery, kurs dodatni, złoty zawsze 1; kursy wpisuje się ręcznie (`UPDATE currencies SET rate_per_pln = … WHERE code = 'EUR'`) |

Aplikacja czyta `wines`, `wine_pairings`, `tastings`, `tasting_wines` i `tasting_sessions`, a `users` i `roles` ma w repozytorium użytkowników. `reservations` zapisuje transakcja rezerwacji (patrz „Rezerwacje degustacji”), a wolne miejsca w terminach liczy widok `tasting_session_availability`. Każdy klucz obcy ma jawną akcję `ON DELETE` i `ON UPDATE`: potrawy i powiązania degustacji znikają razem z rodzicem (`CASCADE`), a rola i termin z rezerwacjami nie mogą zostać usunięte (`RESTRICT`). Limit miejsc w terminie nie da się zapisać w `CHECK` (zależy od innych wierszy), więc pilnuje go transakcja w aplikacji z blokadą wiersza terminu.

Indeksy poza kluczami głównymi i ograniczeniami `UNIQUE` (PostgreSQL nie tworzy ich dla kluczy obcych sam): `wines (category)` dla filtra `?type=`, `users (role_id)`, `tasting_wines (wine_id)`, `tasting_sessions (starts_at)`, `reservations (user_id, created_at DESC)` oraz indeks częściowy `reservations (session_id) WHERE status = 'confirmed'`.

### Skrypty SQL

| Plik | Zawartość |
|---|---|
| `database/01-schema.sql` | tabele, klucze i ograniczenia |
| `database/02-indexes.sql` | indeksy |
| `database/03-seed.sql` | dane demonstracyjne: 3 role, 3 konta, 10 win z potrawami, 3 degustacje z terminami i 2 rezerwacje |
| `database/04-user-administration.sql` | rola `ADMIN`, kolumna `users.is_blocked`, indeks jednego właściciela (usunięty w `12`) i konto demonstracyjne administratora; można go uruchomić ponownie bez szkody |
| `database/05-tasting-availability.sql` | widok `tasting_session_availability` (zajęte i wolne miejsca w terminie) oraz terminy demonstracyjne na najbliższe cztery soboty (liczone od bieżącego tygodnia); można go uruchomić ponownie bez szkody |
| `database/06-login-security.sql` | tabela `failed_logins` (dziennik nieudanych logowań: adres e-mail, IP, powód, przeglądarka, czas; bez haseł) z indeksami pod limit prób; można go uruchomić ponownie bez szkody |
| `database/07-wine-photos.sql` | kolumna `wines.image_path` (ścieżka zdjęcia względem `public/`, `NULL` = brak zdjęcia) z ograniczeniem CHECK dopuszczającym tylko ścieżki w kształcie `uploads/wines/<32 znaki hex>.jpg|png`; można go uruchomić ponownie bez szkody |
| `database/08-reservation-reminders.sql` | kolumna `reservations.reminder_sent_at` (kiedy przejęto rezerwację do przypomnienia) i częściowy indeks rezerwacji czekających na przypomnienie; można go uruchomić ponownie bez szkody |
| `database/09-translations.sql` | kolumna `users.locale` (język konta), tabele `wine_translations` i `tasting_translations` oraz angielskie wersje 10 win i 3 degustacji demonstracyjnych; można go uruchomić ponownie bez szkody |
| `database/10-currencies.sql` | funkcja dodatkowa: tabela `currencies` (PLN, EUR, USD z kursami demonstracyjnymi) oraz migawka ceny w `reservations` (`price_per_person_pln`, `currency_code`, `rate_per_pln`, generowane `total_amount`); istniejące rezerwacje dostają cenę z degustacji, walutę PLN i kurs 1; można go uruchomić ponownie bez szkody |
| `database/11-registration-limit.sql` | tabela `registration_attempts` (limit rejestracji z jednego IP i wiadomości do właściciela zajętego adresu); można go uruchomić ponownie bez szkody |
| `database/12-merge-owner-into-admin.sql` | połączenie roli właściciela winnicy z administratorem: konta `WINERY_OWNER` dostają rolę `ADMIN`, znika indeks „jeden właściciel” i sama rola; można go uruchomić ponownie bez szkody |

Katalog `database/` jest zamontowany w kontenerze `db` jako `/docker-entrypoint-initdb.d`. PostgreSQL wykonuje te pliki **tylko raz, przy pierwszym starcie z pustym wolumenem** `pg-data`, w kolejności nazw. Jeśli wolumen już istnieje (baza była uruchomiona wcześniej), załaduj schemat ręcznie. Ścieżki wskazują plik wewnątrz kontenera, więc polecenia działają w każdej powłoce:

```bash
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 \
  -f /docker-entrypoint-initdb.d/01-schema.sql \
  -f /docker-entrypoint-initdb.d/02-indexes.sql \
  -f /docker-entrypoint-initdb.d/03-seed.sql
```

Skrypty 01–03 nie są powtarzalne (tworzą tabele), a `04`–`09` są. Aby zacząć od zera i skasować dane bazy: `docker compose down -v`, a potem `docker compose up -d`.

### Warstwa danych

Wynik zapytania (tablica z `FETCH_ASSOC`) zamieniamy ręcznie na obiekt w repozytorium, więc widoki i kontrolery nie znają nazw kolumn. Mapowanie jest ręczne, a nie przez `FETCH_CLASS`, bo `FETCH_CLASS` omija konstruktor i wymaga publicznych, modyfikowalnych pól, a nasze obiekty są niezmienne (`readonly`) i mają typy w konstruktorze.

| Rodzaj | Klasy | Rola |
|--------|-------|------|
| Entity (ma tożsamość: `id`) | `Wine`, `User`, `Tasting`, `TastingSession`, `Reservation` | wiersz z bazy jako obiekt z typami i drobną logiką (`Tasting::durationLabel()`, `TastingSession::seatsFree()`, `User::verifyPassword()`) |
| DTO (pojemnik bez logiki) | `App\Dto\WineData`, `TastedWine` | `WineData` niesie dane wina do zapisu (nowe wino nie ma jeszcze `id`), `TastedWine` to skrót wina na liście degustacji |
| Value Object (liczy się wartość) | `App\Model\Email`, `Role` (enum) | `Email` jest niezmienny, normalizuje adres do małych liter i waliduje się w konstruktorze, więc każdy obiekt jest poprawny |

Repozytoria (interfejs plus implementacja dla PostgreSQL):

| Interfejs | Implementacja | Zapytania |
|-----------|---------------|-----------|
| `WineRepositoryInterface` | `PostgresWineRepository` | odczyt win (`findAll`, `findById`, `findRelated`) |
| `WineWriterInterface` | `PostgresWineRepository` | `create(WineData)`, `update(id, WineData)` i `delete(id)` w transakcjach, `findDataById` do formularza edycji; duplikat nazwy i rocznika rzuca `DuplicateWineException` |
| `UserRepositoryInterface` | `PostgresUserRepository` (singleton: `PostgresUserRepository::instance()`) | `users JOIN roles`, `create` (duplikat adresu rzuca `EmailAlreadyUsedException`), `delete`; skrót hasła zwraca tylko `findByEmail` (logowanie) i `create`, a `findById` i `findAll` go nie pobierają |
| `FailedLoginRepositoryInterface` | `PostgresFailedLoginRepository` | dziennik `failed_logins`: `record`, `recentForAccount`, `recentForIp` (dla limitu prób) |
| `TastingRepositoryInterface` | `PostgresTastingRepository` | `tasting_wines JOIN wines` oraz widok `tasting_session_availability` (terminy z wolnymi miejscami: `findUpcomingSessions`, `findSession`) |
| `ReservationRepositoryInterface` | `PostgresReservationRepository` | `book()` i `cancel()` w transakcji z `SELECT ... FOR UPDATE`, `findConfirmedByUser()`; błędy biznesowe jako `ReservationException` z powodem |

Kontrolery dostają repozytorium przez konstruktor (domyślnie wersję dla PostgreSQL), więc w testach i przy innym źródle danych można je podmienić. Formatowanie cen, liczb, czasu trwania i dat w jednym miejscu robi `App\Service\Formatter` (według języka interfejsu).

Skrypty pokazowe uruchamiane w kontenerze `php`:

```bash
docker compose exec php php bin/demo-repositories.php   # Email, użytkownicy z rolą, degustacje z terminami (konto demo jest od razu usuwane)
docker compose exec php php bin/demo-auth.php           # rejestracja ze skrótem hasła, logowanie, uprawnienia ról (konto demo jest od razu usuwane)
docker compose exec php php bin/demo-security.php       # singleton, prepared statements, minimalne dane konta, limit prób i dziennik (konto demo jest od razu usuwane)
```

### Sprawdzenie połączenia i bazy

```bash
docker compose exec php php -m | grep -E 'PDO|pdo_pgsql'      # sterownik jest załadowany
docker compose exec db psql -U app -d app -c "\dt"            # lista tabel
docker compose exec db psql -U app -d app -c "\d wines"       # struktura tabeli, indeksy, ograniczenia
```

Baza odrzuca niedozwoloną kategorię, niezależnie od kodu PHP:

```bash
docker compose exec db psql -U app -d app -c "INSERT INTO wines (name, category, type, notes, price) VALUES ('Test', 'orange', 'x', 'x', 1)"
# ERROR:  new row for relation "wines" violates check constraint "wines_category_check"
```

Operacje CRUD na repozytorium pokazuje skrypt `bin/demo-wines-crud.php` (dane wina przekazuje przez DTO `WineData`). Dodane wina od razu widać na `/wines`, a odświeżenie strony ich nie usuwa, bo leżą w bazie:

```bash
docker compose exec php php bin/demo-wines-crud.php           # dodaje 3 wina w różnych kategoriach
docker compose exec php php bin/demo-wines-crud.php update    # zmienia cenę pierwszego wina demo
docker compose exec php php bin/demo-wines-crud.php cleanup   # usuwa wina demo
```

### Konfiguracja połączenia

`docker-compose.yaml` przekazuje kontenerowi `php` zmienne `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` i `DB_PASSWORD` (wartości pochodzą z `POSTGRES_*` w pliku `.env`). W Dockerze host bazy to nazwa usługi `db` i port wewnętrzny `5432`; `localhost` w kontenerze oznaczałby sam kontener `php`. Port `5433` z `docker-compose.yaml` jest tylko dla klientów uruchomionych na komputerze, np. `psql` albo DBeaver. Szczegóły błędu połączenia trafiają do logu serwera, a użytkownik widzi ogólną stronę 500.

### Konta demonstracyjne

Skrypty `03-seed.sql` i `04-user-administration.sql` tworzą cztery konta (`gosc@corvo-bianco.example`, `piwniczy@corvo-bianco.example`, `admin@corvo-bianco.example`, `wlasciciel@corvo-bianco.example`) z hasłem `Winiarz-2026!`. To dane wyłącznie do lokalnego rozwoju. Można nimi zalogować się na `/login`: `gosc@` ma rolę `GUEST`, `piwniczy@` rolę `CELLAR_MASTER`, a `admin@` i `wlasciciel@` rolę `ADMIN`. Konta zakładane przez `/register` zawsze mają rolę `GUEST`; wyższe role nadaje administrator w panelu `/admin/users` albo polecenie w bazie, np. `UPDATE users SET role_id = (SELECT id FROM roles WHERE code = 'CELLAR_MASTER') WHERE email = '...'`.

## Debugowanie (Xdebug)

Kontener `php` ma zainstalowany Xdebug 3 (konfiguracja w `docker/php/xdebug.ini`: tryb `debug`, port `9003`, host `host.docker.internal`). Po zmianie Dockerfile'a trzeba przebudować obraz: `docker compose up --build -d`.

Sprawdzenie, że rozszerzenie działa:

```bash
docker compose exec php php -v        # w wersji powinno być "with Xdebug v3..."
docker compose exec php php -i | grep xdebug.mode
```

Konfiguracja w VS Code (rozszerzenie **PHP Debug**, autor Xdebug). Folder `.vscode/` jest w `.gitignore`, więc plik `.vscode/launch.json` każdy tworzy u siebie:

```json
{
  "version": "0.2.0",
  "configurations": [
    {
      "name": "Listen for Xdebug (Docker)",
      "type": "php",
      "request": "launch",
      "port": 9003,
      "pathMappings": { "/app": "${workspaceFolder}" }
    }
  ]
}
```

Użycie:

1. Ustaw punkt przerwania, np. w `WineController::show` w `src/controllers/WineController.php`.
2. Uruchom konfigurację „Listen for Xdebug (Docker)” (F5).
3. Otwórz https://localhost:8443/wines/1 (albo http://localhost:8080/wines/1 przy `FORCE_HTTPS=0`). Wykonanie zatrzyma się na punkcie przerwania i będzie można oglądać zmienne oraz wykonywać kod krok po kroku.

W PhpStorm wystarczy w ustawieniach PHP dodać serwer `localhost:8443` (lub `localhost:8080` przy `FORCE_HTTPS=0`) z mapowaniem ścieżek katalogu projektu na `/app`, a port debuggera ustawić na `9003`. Na Linuxie `host.docker.internal` działa dzięki wpisowi `extra_hosts` w `docker-compose.yaml`. Gdy debugowanie nie jest potrzebne, w `docker/php/xdebug.ini` można ustawić `xdebug.mode = off`.

## Struktura projektu

```text
my-app/
├── bin/
│   ├── demo-auth.php        # pokaz uwierzytelniania: rejestracja, logowanie, uprawnienia ról
│   ├── demo-security.php    # pokaz zabezpieczeń: singleton, limit prób, dziennik nieudanych logowań
│   ├── demo-repositories.php # pokaz warstwy danych: użytkownicy, Value Object Email, degustacje
│   ├── demo-wines-crud.php  # pokaz operacji CRUD na repozytorium win (DTO WineData)
│   └── send-tasting-reminders.php # zadanie CRON: przypomnienia o degustacjach (--within, --dry-run)
├── config/
│   ├── content.php          # wszystkie teksty i dane marki po polsku (język domyślny), także treść e-maili (klucze mail.*)
│   ├── content.en.php       # tłumaczenie angielskie, nakładane na polski katalog (brakujący klucz zostaje po polsku)
│   ├── database.php         # dane połączenia z bazą (ze zmiennych środowiskowych)
│   └── mail.php             # ustawienia SMTP i nadawcy (ze zmiennych środowiskowych MAIL_*, APP_URL)
├── database/                # skrypty SQL: schemat, indeksy, dane demonstracyjne, administracja użytkownikami (04), widok wolnych miejsc (05)
│   └── export/vinokeep-export.sql # pełny eksport bazy (schemat + dane) do importu na pustą bazę
├── docs/screenshots/        # zrzuty ekranu aplikacji i raportu Lighthouse (używane w README)
├── tests/                   # testy PHPUnit (Service/, Model/, Support/), uruchamiane z phpunit.xml
├── docker/                  # Dockerfile'e i konfiguracja: nginx (szablon z HTTPS, wspólne nagłówki, limit i zasady dla uploads/), php (security.ini, uploads.ini, xdebug.ini), cron (crontab, start.sh), db
├── public/
│   ├── index.php            # front controller, definicje tras
│   ├── errors/413.html      # statyczna strona „plik za duży”, serwowana przez nginx (error_page 413)
│   ├── uploads/wines/       # zdjęcia win wgrane z formularza (poza gitem; w repozytorium tylko .gitkeep)
│   ├── css/style.css        # design system „Terroir & Heritage Luxe”, tokeny obu motywów
│   ├── js/theme-init.js     # motyw przed pierwszym renderem (ładowany synchronicznie w <head>, plik zamiast skryptu inline ze względu na CSP)
│   ├── js/theme.js          # przełącznik motywu jasny/ciemny/systemowy
│   ├── js/app.js            # punkt wejścia JavaScriptu (moduł ES), uruchamia moduły z js/modules/
│   ├── js/modules/          # walidacja formularzy, pokaż hasło, licznik znaków, wyszukiwarka win, zwijane menu na telefonie, wspólny klient API i helper DOM
│   ├── js/users.js          # panel użytkowników (Fetch API), ładowany tylko na /admin/users
│   ├── js/reservations.js   # rezerwacje terminów (Fetch API), ładowany tylko na /tastings
│   └── views/               # widoki *.html.php (sam element <main>)
│       ├── layout.html.php  # wspólny szkielet strony, składa head, nagłówek, treść i stopkę
│       ├── error.html.php   # wspólny widok błędów 400, 401, 403, 404 i 500 (400 po złym filtrze win ma dodatkowy link do katalogu)
│       ├── account.html.php # konto zalogowanego użytkownika
│       ├── admin-users.html.php # panel użytkowników (szkielet, listę rysuje js/users.js)
│       ├── wine-form.html.php # formularz dodawania i edycji wina
│       └── partials/        # wspólne head, header, footer, pola formularzy, pole tokenu CSRF, przełączniki języka i waluty, lista definicji
├── src/
│   ├── Database.php         # tworzy połączenie PDO z PostgreSQL
│   ├── Routing.php          # router
│   ├── Exception/           # HttpException i wyjątki 400, 401, 403, 404, ApiException (błędy JSON) oraz wyjątki domenowe (zajęty e-mail, duplikat wina, zablokowane konto, ReservationException)
│   ├── Dto/WineData.php     # DTO z danymi wina do zapisu
│   ├── Model/               # encje (Wine, User, Tasting, TastingSession, Reservation, Currency), Value Object Email, enum Role i Permission, TastedWine
│   ├── Repository/          # interfejsy i implementacje dla PostgreSQL (wina, użytkownicy, degustacje) 
│   ├── Service/
│   │   ├── AuthService.php  # rejestracja i weryfikacja hasła
│   │   ├── ImageUploader.php # bezpieczny upload zdjęcia: rozmiar, prawdziwy MIME, rozszerzenie, losowa nazwa
│   │   ├── MailConfig.php   # ustawienia SMTP z config/mail.php
│   │   ├── MailService.php  # wysyłka e-maili przez PHPMailer (powitanie, przypomnienie o degustacji)
│   │   ├── Formatter.php    # ceny, liczby, czas trwania i daty według języka („165 zł”, „PLN 165”)
│   │   ├── CurrencyContext.php # waluta cen żądania (ciasteczko `currency`), lista walut do wyboru, awaria bazy zostawia złotego
│   │   ├── Locale.php       # język żądania (ciasteczko `lang`), bezpieczna ścieżka powrotu po zmianie języka
│   │   ├── PreferenceCookie.php # wspólny odczyt i zapis ciasteczek `lang` i `currency` (rok, HttpOnly, SameSite=Lax, Secure przy HTTPS)
│   │   ├── Session.php      # konfiguracja i uruchomienie sesji, logowanie i niszczenie sesji
│   │   ├── SiteContent.php  # odczyt tekstów z katalogów config/content*.php (polski + nałożone tłumaczenie)
│   │   ├── TastingReminderJob.php # logika zadania CRON: przejęcie rezerwacji, wysyłka, ponawianie po błędzie
│   │   ├── UserAdminService.php # reguły panelu: kto kogo może blokować, usuwać i awansować
│   │   └── Validator.php    # walidacja danych z formularzy po stronie serwera
│   └── controllers/         # kontrolery (AppController jako baza z pomocnikami sesji i CSRF, SecurityController, AccountController, AdminController, UserApiController, ReservationApiController, WineManagementController, ErrorController)
├── docker-compose.yaml
├── composer.json            # zależność phpmailer/phpmailer i autoloading PSR-4
├── composer.lock            # dokładne wersje zależności (powstaje przy pierwszym composer install w Dockerze)
├── .env.example             # wzór konfiguracji; własny .env jest poza gitem
└── AGENTS.md                # zasady pracy z asystentem AI
```

Przepływ żądania: nginx → `public/index.php` → `Routing` → kontroler → widok. Kontroler przekazuje do widoku dane, a teksty pobiera przez `$t('klucz')` z `config/content.php`. Widok zwraca tylko `<main>`, a resztę strony dokłada `layout.html.php`.

## Motyw jasny i ciemny

Wygląd obu motywów opisują zmienne CSS w `public/css/style.css`: motyw jasny to `:root`, a ciemny `html[data-theme="dark"]` z tymi samymi nazwami zmiennych. Komponenty korzystają wyłącznie ze zmiennych, więc nie ma osobnego arkusza dla ciemnego motywu.

- Mały skrypt w `partials/head.html.php` ustawia motyw przed załadowaniem CSS, żeby strona nie migała.
- Przycisk w nagłówku przełącza kolejno: systemowy (ikona monitora), jasny (słońce), ciemny (księżyc).
- Wybór jasny/ciemny jest zapisany w `localStorage` pod kluczem `theme`. W trybie systemowym nie ma zapisu i strona podąża za ustawieniem systemu.
- Zmiana motywu w jednej karcie przeglądarki od razu przenosi się do pozostałych.

## Responsywność

Układ jest mobile-first: bazowe style dotyczą telefonu, a jedna reguła `@media (min-width: 64rem)` dokłada układ komputerowy (nagłówek w jednym wierszu, szersze kolumny). Na telefonie nawigacja i przełączniki języka, waluty i motywu są schowane za przyciskiem „Menu” (`public/js/modules/mobile-menu.js`, `aria-expanded`, zamykanie klawiszem Escape), więc nagłówek ma ok. 100 px zamiast niemal 300 px; bez JavaScriptu menu jest zawsze rozwinięte, a na komputerze przycisku nie ma. Pośrednie szerokości, w tym tablet, obsługują elastyczne układy: siatki `repeat(auto-fit, minmax(…, 1fr))` same dobierają liczbę kolumn kart (jedna na telefonie, dwie na tablecie 768 px, trzy lub cztery na komputerze), a kontener `.page` ma szerokość `min(100% - marginesy, maksimum)`. Dlatego osobny punkt przełamania dla tabletu nie jest potrzebny.

Sprawdzono 13 widoków (strony publiczne, logowanie, rejestracja, konto, panel użytkowników, formularze win, strona 404) przy szerokościach 320, 360, 375, 390, 414, 768 i 1280 px oraz poziomo na telefonie (667×375), w obu językach i motywach: brak poziomego przewijania i elementów wystających poza ekran, a pola formularzy mają co najmniej 16 px (przeglądarki mobilne nie powiększają strony po kliknięciu). Zrzuty telefonu i komputera są w sekcji „Zrzuty ekranu”.

## Trasy

| Metoda | Ścieżka | Opis |
|---|---|---|
| GET | `/` | Strona główna |
| GET | `/wines` | Katalog win; opcjonalny filtr `?type=red`, `white`, `rose` albo `sparkling` (inna wartość daje 400; strona błędu ma link „Zobacz wszystkie wina”) |
| GET | `/wines/new` | Formularz nowego wina (`CELLAR_MASTER`, `ADMIN`); musi być zarejestrowana przed `/wines/{id}` |
| POST | `/wines` | Zapis nowego wina: błędy wracają do formularza (422), sukces przekierowuje na stronę wina |
| GET | `/wines/{id}` | Strona wina z opisem, notatkami degustacyjnymi i propozycjami potraw; `id` niebędące dodatnią liczbą daje 400, a nieistniejące wino 404 |
| GET | `/wines/{id}/edit` | Formularz edycji wina (`CELLAR_MASTER`, `ADMIN`); w wersji angielskiej edytuje tłumaczenie |
| POST | `/wines/{id}/edit` | Zapis zmian w winie |
| POST | `/wines/{id}/delete` | Usunięcie wina (`ADMIN`) |
| GET | `/currency/{code}` | Zmiana waluty cen (`PLN`, `EUR`, `USD`, wielkość liter bez znaczenia): zapisuje ciasteczko `currency` i przekierowuje (303) na adres z `?return=`, o ile jest lokalny; nieznany kod daje 404 |
| GET | `/language/{code}` | Zmiana języka (`pl` albo `en`): zapisuje ciasteczko `lang` i przekierowuje (303) na adres z `?return=`, o ile jest lokalny; nieznany kod daje 404 |
| GET | `/tastings` | Degustacje |
| GET | `/about` | O winnicy |
| GET | `/login` | Formularz logowania |
| POST | `/login` | Logowanie: zły token CSRF to 403, błędne pola 422, zły adres lub hasło 422 z ogólnym komunikatem, sukces przekierowuje na `/account` |
| GET | `/register` | Formularz rejestracji |
| POST | `/register` | Rejestracja: błędy formatu wracają do formularza (422); nowy i już zajęty adres kończą się tym samym przekierowaniem na `/login?registered=1&mail=sent` (albo `failed`) i tymi samymi komunikatami |
| POST | `/logout` | Wylogowanie (token CSRF), przekierowanie na `/login?logged_out=1` |
| GET | `/account` | Konto zalogowanego użytkownika (bez logowania 401) |
| GET | `/admin/users` | Panel użytkowników (`ADMIN`); bez logowania 401, z inną rolą 403 |
| GET | `/api/users` | JSON z listą kont i flagami `canBlock`, `canDelete`, `canChangeRole` |
| DELETE | `/api/users/{id}` | Usunięcie konta (204); token w nagłówku `X-CSRF-Token` |
| PATCH | `/api/users/{id}/block` | Blokada albo odblokowanie konta, ciało `{"blocked": true}` |
| PATCH | `/api/users/{id}/role` | Zmiana roli (`GUEST`, `CELLAR_MASTER`, `ADMIN`), ciało `{"role": "ADMIN"}`; `ADMIN`, nie dla własnego konta (422) |
| GET | `/api/tasting-sessions` | JSON z najbliższymi terminami i wolnymi miejscami; dla zalogowanego także jego rezerwacja (`myReservation`) |
| POST | `/api/reservations` | Rezerwacja miejsc, ciało `{"sessionId": 5, "seats": 2}` (201); wymaga logowania i nagłówka `X-CSRF-Token` |
| DELETE | `/api/reservations/{id}` | Anulowanie własnej rezerwacji (200 ze stanem terminu) |

## Parametry w adresie

Trasa może mieć parametr w klamrach, np. `/wines/{id}`. Router przekazuje go do akcji kontrolera jako tekst, a format sprawdza kontroler. Dzięki temu `/wines/abc` daje 400 (zły format), a `/wines/999` 404 (poprawny format, ale nie ma takiego wina). Parametry z query string (`?type=`) kontroler też waliduje i przy nieznanej wartości rzuca `BadRequestException`.

Kontroler korzysta z `WineRepositoryInterface` (a `TastingController` z `TastingRepositoryInterface`), więc źródło win można podmienić bez zmian w jego logice. Domyślnie działa `PostgresWineRepository`, a identyfikator wina to `id` z tabeli `wines`.

## Obsługa błędów

Router rzuca `NotFoundException`, gdy żadna trasa nie pasuje, a kontroler może rzucić `BadRequestException` (np. zły format identyfikatora), `UnauthorizedException` (akcja wymaga logowania) albo `ForbiddenException` (rola bez uprawnienia albo zły token CSRF). Front controller łapie `HttpException` i pokazuje stronę błędu z odpowiednim kodem (400, 401, 403 albo 404) przez `ErrorController`; strona 401 prowadzi do logowania. Dla adresów zaczynających się od `/api/` te same wyjątki kończą się odpowiedzią JSON `{"error": {"status", "reason", "message"}}` (`ErrorController::showJson()`), bo skrypt nie wyświetli strony HTML. Każdy inny nieoczekiwany błąd kończy się ogólną stroną 500, a szczegóły trafiają tylko do logu serwera, bez stack trace dla użytkownika. Teksty błędów są w `config/content.php` (`errors.*` dla stron, `api_errors.*` dla JSON).

## Walidacja formularzy

`App\Service\Validator` sprawdza dane po stronie serwera łańcuchem reguł (`required`, `email`, `minLength`, `maxLength`, `maxBytes`, `matches`, `letterAndDigit`, `specialCharacter`, `inList`, `integerBetween`, `decimalBetween`) i dla każdego pola zapamiętuje pierwszy błąd. Komunikaty są w `config/content.php` (`validation.*`), więc walidator nie zawiera napisów.

Formularze logowania, rejestracji i wina działają tak samo:

- `POST` jest obsługiwany w `SecurityController` (logowanie, rejestracja) i `WineManagementController` (wina), a wartości z `$_POST` czyta `AppController::postString()` (pole z tablicą, np. `email[]=x`, traktowane jest jak puste),
- przy błędzie kontroler odsyła formularz z kodem **422**, komunikatami przy polach i wpisanym e-mailem; haseł nigdy nie odsyła,
- komunikaty są powiązane z polami przez `aria-describedby` i `aria-invalid`, a nad formularzem jest podsumowanie błędów z linkami do pól,
- formularze mają `novalidate`, żeby przeglądarka nie pokazywała własnych dymków; komunikaty pochodzą z serwera, a przy włączonym JavaScripcie pokazuje je wcześniej `public/js` (sekcja „JavaScript”),
- przy poprawnych danych kontroler odpowiada przekierowaniem **303** (wzorzec Post/Redirect/Get), więc odświeżenie strony nie wysyła formularza drugi raz.

Reguły pól są zapisane raz, tekstem, np. `['required', 'max_length:254']`, w stałych kontrolera (`SecurityController::REGISTER_RULES`, `WineManagementController::fieldRules()`). Serwer stosuje je przez `Validator::withRules()`, a widok wypisuje ten sam zapis w atrybucie `data-rules` pola, z którego korzysta JavaScript. Dzięki temu serwer i przeglądarka sprawdzają te same reguły i nie trzeba ich utrzymywać w dwóch miejscach.

Limity pól: e-mail do 254 znaków, hasło od 8 do 64 znaków (i najwyżej 72 bajty, bo tyle uwzględnia bcrypt), z literą, cyfrą i znakiem specjalnym. W formularzu wina liczby przyjmują przecinek lub kropkę (cena do 2 miejsc po przecinku, moc alkoholu do 1), rocznik to 1900–2100, a potrawy wpisuje się po jednej w wierszu (najwyżej 10).

## JavaScript

JavaScript jest dodatkiem do działającej strony (progressive enhancement): bez niego formularze waliduje serwer, a katalog win filtrują linki rodzajów. Layout ładuje `public/js/app.js` jako moduł ES (`<script type="module">`), który wykonuje się po zbudowaniu dokumentu, tak jak skrypt z atrybutem `defer`. `app.js` tylko wywołuje moduły z `public/js/modules/`, a każdy z nich szuka własnych elementów i nic nie robi, gdy ich nie ma.

| Moduł | Co robi |
|---|---|
| `validation-rules.js` | reguły walidacji o tych samych nazwach co w `Validator` (PHP): `required`, `email`, `min_length`, `max_length`, `max_bytes`, `matches`, `letter_and_digit`, `special_character`, `in_list`, `integer_between`, `decimal_between` |
| `form-validation.js` | obsługa zdarzeń `change`, `input` i `submit` w formularzach z `data-validate`, blokada przycisku po wysłaniu |
| `field-feedback.js` | manipulacja DOM: komunikat przy polu, `aria-invalid`, `aria-describedby`, podsumowanie błędów nad formularzem |
| `password-toggle.js` | przycisk „Pokaż hasło” (`aria-pressed`) pod polami hasła |
| `char-counter.js` | licznik znaków pod polami wieloliniowymi z limitem |
| `wine-search.js` | wyszukiwarka w katalogu win: filtruje karty na bieżąco, bez wielkości liter i polskich znaków |
| `messages.js` | odczyt tekstów interfejsu przekazanych przez layout |
| `api-client.js` | wspólne żądania Fetch API do JSON-a (nagłówki, token CSRF, limit czasu, `ApiError`), używane przez panel użytkowników i rezerwacje |
| `dom.js` | `element()`: budowanie elementu z klasą i tekstem przez `textContent` (bez `innerHTML`) |

Jak działa walidacja w przeglądarce:

- pole jest sprawdzane po opuszczeniu zmienionego pola (`change`); gdy ma już błąd, komunikat poprawia się przy każdym znaku (`input`), a potwierdzenie hasła jest sprawdzane ponownie po zmianie hasła,
- przy wysyłaniu (`submit`) sprawdzane są wszystkie pola; przy błędach formularz nie jest wysyłany, nad nim pojawia się podsumowanie z linkami do pól, a fokus trafia na pierwsze błędne pole,
- komunikaty pochodzą z `config/content.php` (sekcje `validation`, `forms`, `js`, a w panelu użytkowników także `admin` i `roles`, na stronie degustacji `tastings` i `reservations`): layout wypisuje je jako JSON w `<script type="application/json" id="js-messages">`, więc kod JavaScript nie zawiera żadnych napisów i podąży za tłumaczeniem,
- tekst błędów trafia do strony przez `textContent`, nigdy przez `innerHTML`,
- to tylko wygoda użytkownika: serwer waliduje te same dane jeszcze raz, bo żądanie można wysłać z pominięciem JavaScriptu.

Wyszukiwarka w `/wines` jest ukryta (`hidden`), dopóki skrypt jej nie pokaże, a liczba wyników trafia do regionu `role="status"`; szuka w nazwie, rodzaju, szczepie i opisie karty, w obrębie kategorii wybranej linkiem filtra.

## Fetch API i panel użytkowników

Panel `/admin/users` (`AdminController::index`) zwraca tylko szkielet strony. `public/js/users.js` (moduł ładowany tylko na tej stronie, wykonuje się po zbudowaniu dokumentu jak `defer`) pobiera listę przez `fetch('/api/users')`, rysuje wiersze i wysyła zmiany bez przeładowania strony.

- **API** (`UserApiController`): `GET /api/users`, `DELETE /api/users/{id}`, `PATCH /api/users/{id}/block`, `PATCH /api/users/{id}/role`. Router dostał metody `patch()` i `delete()`, a `AppController` pomocniki `json()`, `noContent()` (204), `jsonBody()` i `requireValidCsrfHeader()`.
- **Kody odpowiedzi:** 200 z JSON, 204 po usunięciu, 400 (zły identyfikator lub treść), 401 (brak sesji albo konto zablokowane), 403 (rola, token CSRF), 404 (brak konta), 422 (własne konto, nieprawidłowe dane).
- **Stany interfejsu:** wczytywanie, lista, pusta lista, błąd sieci (z limitem czasu 15 s) i błąd odpowiedzi API, oba z przyciskiem „Spróbuj ponownie”. Kontrolki wiersza są wyłączone na czas żądania, a po akcji fokus wraca na przycisk. Usuwanie wymaga potwierdzenia w wierszu (przycisk zamienia się w pytanie), wynik akcji czyta region `role="status"`.
- **Bezpieczeństwo:** każda akcja zaczyna się od `requirePermission()` (401 i 403), potem sprawdzany jest token z nagłówka `X-CSRF-Token`. Flagi `canBlock`, `canDelete` i `canChangeRole` w odpowiedzi tylko ukrywają przyciski, a reguły i tak sprawdza `UserAdminService` przy każdej akcji. Odpowiedzi mają `Cache-Control: no-store` i nie zawierają skrótów haseł.
- **Teksty:** wszystkie napisy panelu są w `config/content.php` (`admin`, `roles`, `api_errors`); sekcje `admin` i `roles` layout przekazuje do JS w bloku `#js-messages`.

## Rezerwacje degustacji

Strona `/tastings` nadal jest renderowana po stronie serwera (lista ofert i terminów działa bez JavaScriptu). Zalogowany użytkownik dostaje dodatkowo token CSRF w atrybucie `data-csrf-token`, a moduł `public/js/reservations.js` dokłada do każdego terminu formularz rezerwacji albo przycisk anulowania. Rezerwacja wymaga JavaScriptu: formularza bez skryptu nie ma.

- **Widok w bazie** (`database/05-tasting-availability.sql`): `tasting_session_availability` zwraca dla terminu `seats_total`, `seats_booked` (suma miejsc w rezerwacjach `confirmed`), `seats_free` i `max_seats` (mniejsze z limitu degustacji i 12). Repozytorium nie liczy miejsc samo, tylko czyta widok, więc strona i API zawsze widzą tę samą liczbę.
- **Transakcja** (`PostgresReservationRepository::book`): `BEGIN`, blokada wiersza terminu przez `SELECT ... FOR UPDATE`, sprawdzenie (termin istnieje, jest w przyszłości, grupa mieści się w limicie, użytkownik nie ma już potwierdzonej rezerwacji, wystarczy miejsc), zapis i `COMMIT`; każdy błąd kończy się `ROLLBACK`. Blokada ustawia równoległe rezerwacje tego samego terminu w kolejkę. Test: 12 osób po 1 miejscu na 8 wolnych daje 8 rezerwacji i 4 odmowy, a bez blokady zapisałoby się wszystkie 12. Anulowana rezerwacja zostaje w tabeli (`UNIQUE (user_id, session_id)`), a ponowna rezerwacja zmienia jej status z powrotem na `confirmed`.
- **API** (`ReservationApiController`): `GET /api/tasting-sessions` (publiczne, dla zalogowanego z `myReservation`), `POST /api/reservations` z ciałem JSON `{"sessionId": 5, "seats": 2}` i `DELETE /api/reservations/{id}`. Każda zmiana wymaga logowania (401) i tokenu w nagłówku `X-CSRF-Token` (403).
- **Kody odpowiedzi POST:** 201, 400 (ciało nie jest JSON), 401, 403, 404 (brak terminu), 409 (termin minął, brak miejsc, masz już rezerwację), 422 (zła liczba osób lub grupa większa niż limit). Odpowiedź błędu ma ten sam kształt co w panelu: `{"error": {"status", "reason", "message"}}`, a teksty są w `config/content.php` (`api_errors`).
- **Interfejs:** pole liczby osób ma `max` równe mniejszej z wartości: limit grupy i wolne miejsca, formularz jest też sprawdzany po stronie serwera. Na czas żądania kontrolki są wyłączone, a fokus zostaje na nowym przycisku. Po odpowiedzi 409 lub 404 skrypt sam pobiera aktualne terminy, żeby pokazać prawdziwą liczbę miejsc; odświeża je też, gdy karta przeglądarki znów staje się widoczna.
- **Dane demonstracyjne:** terminy z `03-seed.sql` kończą się 13.12.2026, więc `05` dodaje cztery najbliższe soboty (dla każdej degustacji, bez duplikatów).

## Uwierzytelnianie i sesje

**Sesja.** `App\Service\Session::start()` konfiguruje ciasteczko sesji raz, w `public/index.php`, zanim ruszy routing: bez daty ważności (znika z zamknięciem przeglądarki), `HttpOnly` (niedostępne dla JavaScriptu), `SameSite=Lax` i `Secure` (przeglądarka nie wyśle ciasteczka przez HTTP); `use_strict_mode` odrzuca identyfikator sesji wymyślony przez klienta. W sesji jest tylko `user` (id, e-mail, nazwa, rola, czas logowania) i token CSRF, nigdy hasło ani jego skrót.

**Rejestracja i logowanie** (`SecurityController`, logika w `AuthService`):

- hasło zapisujemy jako `password_hash(PASSWORD_DEFAULT)`, a sprawdzamy przez `password_verify`; jawnego hasła nie ma nigdzie w bazie ani w logach,
- nowe konto zawsze dostaje rolę `GUEST`; roli nie da się podać w formularzu,
- zajęty adres nie dostaje osobnego komunikatu: formularz odpowiada tak samo dla nowego i zajętego adresu (to samo przekierowanie, te same teksty `login.registered`, `login.mail_sent`, `login.mail_failed`), więc nie da się nim sprawdzać, kto ma konto. Właściciel zajętego adresu dostaje zamiast wiadomości powitalnej wiadomość „Próba rejestracji” (`MailService::sendAccountExistsNotice()`), z informacją, że konto już istnieje, i z prośbą o zignorowanie, jeśli to nie on. Konto nie jest zakładane ponownie ani zmieniane, a hasło z drugiej rejestracji jest odrzucane. Ostateczną decyzję, że adres jest zajęty, podejmuje `UNIQUE` w bazie (`EmailAlreadyUsedException`), więc ochrona działa także przy dwóch równoczesnych rejestracjach. Skrót hasła powstaje przed zapisem w obu przypadkach, więc czas odpowiedzi nie zdradza wyniku,
- zły adres i złe hasło dają ten sam komunikat „Nieprawidłowy e-mail lub hasło.”, a przy nieistniejącym koncie i tak liczony jest skrót, żeby czas odpowiedzi nie zdradzał, czy konto istnieje,
- po zalogowaniu `session_regenerate_id(true)` wymienia id sesji (ochrona przed session fixation), a stare id przestaje działać.

**Wylogowanie** to `POST /logout` z tokenem CSRF: czyści `$_SESSION`, wygasza ciasteczko i wywołuje `session_destroy()`. Zwykły link GET dałoby się wywołać z obcej strony i wylogować użytkownika bez jego wiedzy. Nagłówek pokazuje „Zaloguj się” albo „Moje konto” i „Wyloguj się”.

**CSRF.** Każdy formularz POST (logowanie, rejestracja, wylogowanie, wina) ma ukryte pole `csrf_token` z `bin2hex(random_bytes(32))` zapisanym w sesji. Akcja zaczyna się od `requireValidCsrf()`, które porównuje token przez `hash_equals` i przy niezgodności rzuca `ForbiddenException` (403). Po zalogowaniu token jest generowany od nowa.

**Role i uprawnienia.** Enum `Role` wie, jakie `Permission` ma każda rola:

| Rola | Uprawnienia |
|------|-------------|
| `GUEST` | przeglądanie win i degustacji |
| `CELLAR_MASTER` | dodatkowo `ManageWines`: dodawanie i edycja win |
| `ADMIN` | dodatkowo `DeleteWines` i `ManageUsers`: usuwanie win oraz panel kont (blokowanie, usuwanie i nadawanie ról wszystkim kontom poza własnym, także innym administratorom) |

Akcje chronione zaczynają się od `requireLogin()`, `requireUser()` albo `requirePermission()` z `AppController`: brak sesji daje **401**, a rola bez uprawnienia **403**. `requirePermission()` czyta użytkownika z bazy, więc zmiana roli albo usunięcie konta działa od razu, bez czekania na wygaśnięcie sesji. Widoki ukrywają przyciski (Dodaj, Edytuj, Usuń) na podstawie roli z sesji, ale to tylko wygoda: o dostępie decyduje serwer, więc ręczne wpisanie adresu też kończy się 401 albo 403.

**Administratorzy.** Dawna rola właściciela winnicy (`WINERY_OWNER`) różniła się od administratora tylko zarządzaniem innymi administratorami, więc została z nim połączona (`database/12-merge-owner-into-admin.sql`: konto właściciela dostało rolę `ADMIN`, zniknął indeks „jeden właściciel” i sama rola). Administratorów może być wielu i każdy zarządza wszystkimi kontami w panelu (`PATCH /api/users/{id}/role`, `/block`, `DELETE`). Reguły są w jednym miejscu, `UserAdminService`: kontami zarządza tylko `ADMIN` (403), a własnego konta nie można zablokować, usunąć ani zdegradować (422). Dzięki temu w systemie zawsze zostaje co najmniej jeden administrator.

**Blokada konta.** `users.is_blocked` zamyka logowanie: po poprawnym haśle użytkownik dostaje 403 z osobnym komunikatem (przy złym haśle nadal ogólny, więc nie ujawnia, że konto istnieje). Blokada działa od razu także na aktywną sesję, bo `requireUser()` czyta konto z bazy i przy zablokowanym kończy sesję (401).

**Lista kontrolna bezpieczeństwa:**

| Zagrożenie | Zabezpieczenie |
|------------|----------------|
| SQL injection | prepared statements z parametrami w każdym repozytorium |
| XSS | `htmlspecialchars` w każdym widoku (`$e`, `$t`) |
| Kradzież hasła z bazy | tylko skróty `password_hash`, nigdy jawne hasło |
| Session fixation | `session_regenerate_id(true)` po zalogowaniu |
| Kradzież ciasteczka | `HttpOnly`, `SameSite=Lax`, `Secure` (aplikacja działa przez HTTPS) |
| CSRF | token w każdym POST, `hash_equals`, wylogowanie przez POST |
| Enumeracja kont | jeden komunikat i stały czas przy logowaniu |
| Podniesienie uprawnień | rola nigdy z formularza, uprawnienia sprawdzane po stronie serwera (401/403) |
| CSRF w API (Fetch) | token sesji w nagłówku `X-CSRF-Token` dla `PATCH` i `DELETE` (`requireValidCsrfHeader()`), cookie `SameSite=Lax` |
| XSS w panelu | dane z API trafiają do DOM przez `textContent`, nigdy `innerHTML`; JSON z `JSON_HEX_TAG` |
| Open redirect | `redirect()` przyjmuje tylko ścieżki wewnętrzne (zaczynające się od jednego `/`) |
| Wycieki informacji | błędy techniczne tylko w logu, użytkownik widzi ogólną stronę 500 |

Limit prób logowania i HTTPS opisuje sekcja „Bezpieczeństwo — Security Bingo”. Nie ma jeszcze limitu czasu bezczynności sesji; to możliwe usprawnienie na później.

## Bezpieczeństwo — Security Bingo

„Security Bingo” to 25 punktów (A1–E5), a przy każdym ma być dowód, że zabezpieczenie istnieje. Poniżej jest tabela dowodów: co robi kod, gdzie to jest i jak to sprawdzić. Poleceniem `docker compose exec php php bin/demo-security.php` można obejrzeć na żywo singleton, prepared statements, minimalny zestaw danych konta, skrót hasła, limit prób i dziennik (skrypt sprząta po sobie).

### Nowe elementy

- **HTTPS (E1).** Nginx ma drugi serwer na porcie 443 z certyfikatem samopodpisanym (tworzy go `docker/nginx/Dockerfile`, tylko do pracy lokalnej), a port 80 przy `FORCE_HTTPS=1` odpowiada `301` na `https://localhost:8443`. Zmienne `FORCE_HTTPS` i `HTTPS_PORT` ustawia `docker-compose.yaml` (wartości z `.env`). Aplikacja ma drugą linię obrony: przy `FORCE_HTTPS=1` logowanie, rejestracja i wylogowanie przez zwykłe HTTP kończą się 403 (`AppController::requireSecureConnection()`), a ciasteczko sesji jest zawsze `Secure`. Adres przekierowania pochodzi z `APP_URL`, a nie z nagłówka `Host` żądania, więc podrobiony `Host: evil.example` nie przekieruje nikogo na obcą domenę. Nagłówek HSTS jest w konfiguracji tylko jako komentarz do odkomentowania na produkcji, bo HSTS dotyczy całej nazwy `localhost` (także innych lokalnych projektów).
- **Content-Security-Policy i Permissions-Policy.** Nginx wysyła CSP: skrypty, style, obrazy i żądania `fetch` tylko z tej domeny, czcionki z Google Fonts, `frame-ancestors 'none'`, `form-action 'self'`, `object-src 'none'`. Strona nie ma skryptów inline (motyw przed renderem ustawia `js/theme-init.js`), więc wstrzyknięty `<script>` albo atrybut `onerror` nie wykona się nawet tam, gdzie zabrakłoby escapowania. `Permissions-Policy` wyłącza kamerę, mikrofon, lokalizację, płatności i USB.
- **Limit rejestracji.** `RegistrationThrottle` (tabela `registration_attempts`): z jednego IP najwyżej 5 prób rejestracji na godzinę (potem `429` z `Retry-After` i komunikatem w formularzu), a właściciel zajętego adresu dostaje najwyżej jedną wiadomość „Próba rejestracji” na godzinę, więc formularza nie da się użyć do zasypywania czyjejś skrzynki. Odpowiedź dla zajętego i nowego adresu pozostaje ta sama.
- **Kodowanie znaków.** `AppController::postString()` odrzuca tekst, który nie jest poprawnym UTF-8 (np. wysłany w Windows-1250), kodem 400; wcześniej trafiał do bazy i kończył się błędem 500.
- **Limit prób logowania (A4).** `LoginThrottle` liczy nieudane próby z ostatnich 15 minut: 5 błędów dla pary „ten sam adres e-mail z tego samego IP” albo 20 błędów z jednego IP (zgadywanie wielu kont) wstrzymuje logowanie. Odpowiedź to `429` z nagłówkiem `Retry-After` (sekundy) i komunikatem „Zbyt wiele nieudanych prób… za N min.”. Blokada jest sprawdzana przed weryfikacją hasła, więc w jej trakcie nawet poprawne hasło nie otwiera konta, a zablokowane próby nie przedłużają blokady. Blokada dotyczy pary, a nie samego konta, żeby obcy człowiek nie mógł zablokować cudzego konta jego właścicielowi, który loguje się z innego miejsca. Adres IP pochodzi z `REMOTE_ADDR`, a nie z nagłówka `X-Forwarded-For` (klient może go podrobić); za zaufanym load balancerem trzeba by go skonfigurować osobno.
- **Dziennik nieudanych prób (E5).** Każda nieudana próba (zły e-mail lub hasło, konto zablokowane) trafia do tabeli `failed_logins`: adres e-mail małymi literami, IP, powód (`invalid_credentials` albo `account_blocked`), przeglądarka i czas. Tabela nie ma kolumny na hasło, a `LoginThrottle::recordFailure()` w ogóle go nie dostaje. Ta sama informacja trafia jako jedna linia `[security] failed login: email=… ip=… reason=…` do logu kontenera. Ostatnie próby: `docker compose exec db psql -U app -d app -c "SELECT email, ip_address, reason, attempted_at FROM failed_logins ORDER BY id DESC LIMIT 10"`, a log: `docker compose logs php | grep "\[security\]"`.
- **Singleton (D1).** `Database::shared()` otwiera jedno połączenie z bazą na żądanie, a `PostgresUserRepository::instance()` zwraca jedną instancję repozytorium użytkowników na tym połączeniu. Kontrolery korzystają z nich zamiast tworzyć własne połączenia. Konstruktor zostaje publiczny, żeby skrypty i testy mogły podać własne `PDO`.
- **Minimalny zestaw danych (C5).** Tylko `findByEmail()` (logowanie) i `create()` pobierają skrót hasła. `findById()` (sprawdzanie sesji przy każdym żądaniu) i `findAll()` (panel kont) zwracają obiekt z pustym skrótem, więc skrót nie krąży po aplikacji bez potrzeby.
- **Błędy i logi (A3, E4).** `docker/php/security.ini` (oraz te same ustawienia w `public/index.php`) wyłącza `display_errors` i ustawia `zend.exception_ignore_args`. Ten drugi parametr ma znaczenie: bez niego ślad wyjątku w logu zawiera argumenty funkcji, więc awaria przy rejestracji zapisuje w logu jawne hasło z formularza (sprawdzone: z domyślnymi ustawieniami PHP w Dockerze hasło trafiało do logu, po zmianie już nie). Nginx dodaje nagłówki `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` i ukrywa wersję serwera.

### Tabela dowodów

| Punkt | Zabezpieczenie | Gdzie | Jak sprawdzić |
|---|---|---|---|
| A1 | Ochrona przed SQL injection: tylko prepared statements, natywne (`ATTR_EMULATE_PREPARES=false`), bez sklejania SQL z danymi | `Database::connect()`, `prepare()` z parametrami w każdym repozytorium (`src/Repository`) | W logowaniu wpisz hasło `' OR '1'='1` albo adres `' OR 1=1 --`: 422, brak sesji; `/wines?type=' OR 1=1 --` daje 400; `bin/demo-security.php`, sekcja A1 |
| A2 | Login i rejestracja przyjmują dane tylko przez POST | `public/index.php`: `post('/login')`, `post('/register')`, `post('/logout')` | `GET /login?email=…&password=…` pokazuje tylko formularz i nie loguje; `PUT /login` daje 404 |
| A3 | Hasła nie trafiają do logów ani komunikatów błędów | `LoginThrottle::recordFailure()` nie przyjmuje hasła; `zend.exception_ignore_args` w `docker/php/security.ini` i `public/index.php` | Po nieudanym logowaniu `docker compose logs php` zawiera linię `[security]` bez hasła; strony błędów nie wypisują danych z formularza |
| A4 | Limit prób logowania i blokada czasowa | `LoginThrottle`, `SecurityController::authenticate()` | 6 błędnych logowań na to samo konto daje 429 i `Retry-After`; `bin/demo-security.php`, sekcja A4 |
| A5 | Sensowne kody HTTP | `ErrorController`, wyjątki `BadRequestException`, `UnauthorizedException`, `ForbiddenException` | `/wines/abc` to 400, `/account` bez logowania 401, POST bez tokenu CSRF 403, nieznany adres 404, błędne dane formularza 422, zbyt wiele prób 429 |
| B1 | Nie zdradzam, czy e-mail istnieje w bazie | `AuthService::authenticate()`: jeden wynik `null` dla złego adresu i hasła, `password_verify` na stałym skrócie zapasowym (`AuthService::DUMMY_HASH`, koszt 10 jak skróty kont) wyrównuje czas: zmierzone 79 ms dla istniejącego i 80 ms dla nieistniejącego konta (wcześniej skrót liczony przy każdym żądaniu dokładał ok. 40 ms); `SecurityController::createAccount()`: ta sama odpowiedź dla nowego i zajętego adresu | Nieistniejący adres i złe hasło dają ten sam komunikat „Nieprawidłowy e-mail lub hasło.”; rejestracja zajętego adresu daje to samo przekierowanie i te same teksty co nowego (różnica jest tylko w skrzynce właściciela adresu) |
| B2 | Token CSRF w formularzu logowania | `SecurityController::authenticate()` zaczyna od `requireValidCsrf()`; ukryte pole `csrf_token` w widoku | POST `/login` bez tokenu albo z błędnym to 403 |
| B3 | Regeneracja ID sesji po poprawnym logowaniu | `Session::signIn()`: `session_regenerate_id(true)`; `session.use_strict_mode` odrzuca id wymyślone przez klienta | Wartość `PHPSESSID` przed i po zalogowaniu jest inna, stare id przestaje działać |
| B4 | Walidacja złożoności hasła | `SecurityController::REGISTER_RULES` (8–64 znaków, litera i cyfra, znak specjalny, do 72 bajtów) w `Validator` | Rejestracja z hasłem `abc` kończy się 422 z komunikatami przy polu |
| B5 | Hasło nie trafia do widoków ani do `echo` i `var_dump` | `renderLogin()` i `renderRegister()` przekazują do widoku tylko e-mail (`old`); w kodzie nie ma `var_dump`, `print_r` ani `echo` z danymi | Po błędzie formularza pole hasła jest puste; `grep -rn -e var_dump -e print_r src public` nic nie zwraca |
| C1 | Walidacja formatu e-mail po stronie serwera | reguła `email` w `Validator` oraz Value Object `Email` | Adres `to-nie-jest-email` daje 422 także po wyłączeniu JavaScriptu |
| C2 | Token CSRF w formularzu rejestracji | `SecurityController::createAccount()`, `requireValidCsrf()` | POST `/register` bez tokenu to 403 |
| C3 | Cookie sesyjne z flagą HttpOnly | `Session::start()`: `'httponly' => true` | W narzędziach przeglądarki (Application → Cookies) `PHPSESSID` ma `HttpOnly`; `document.cookie` go nie pokazuje |
| C4 | Sprawdzenie, czy e-mail jest już w bazie przy rejestracji | `PostgresUserRepository::create()`: `UNIQUE` w bazie i `EmailAlreadyUsedException`, komunikat przy polu e-mail | Druga rejestracja tego samego adresu nie zakłada drugiego konta (jedno konto w `users`), kończy się tym samym przekierowaniem co pierwsza, a w Mailpit pojawia się wiadomość „Próba rejestracji w Corvo Bianco” do właściciela adresu (najwyżej jedna na godzinę, `RegistrationThrottle`); sprawdzenie w bazie (a nie `SELECT` przed `INSERT`) działa też przy dwóch równoległych żądaniach |
| C5 | Pobieranie z bazy minimalnego zestawu danych o użytkowniku | `PostgresUserRepository::SELECT` (bez `password_hash`) i `SELECT_WITH_HASH` tylko dla `findByEmail()` i `create()` | `bin/demo-security.php`, sekcja C5: `findById` zwraca pusty skrót |
| D1 | UserRepository jako singleton | `PostgresUserRepository::instance()`, `Database::shared()`, `AppController::users()` | `bin/demo-security.php`, sekcja D1: ten sam obiekt i zero nowych połączeń |
| D2 | Ograniczona długość danych wejściowych | `EMAIL_MAX_LENGTH` (254), `PASSWORD_MAX_LENGTH` (64) i `PASSWORD_MAX_BYTES` (72) w `SecurityController`; `VARCHAR` w bazie | E-mail dłuższy niż 254 znaków albo hasło dłuższe niż 64 daje 422 |
| D3 | Cookie sesyjne z flagą Secure | `Session::start()`: `'secure' => isHttps() \|\| httpsRequired()` | Przez `https://localhost:8443` ciasteczko ma `Secure`; przez HTTP nie jest w ogóle wysyłane |
| D4 | Escapowanie danych w widokach, ochrona przed XSS | `$e()` i `$t()` (`htmlspecialchars` z `ENT_QUOTES`) w każdym widoku, `JSON_HEX_TAG` w JSON-ie dla skryptów, `textContent` w JavaScripcie | Adres `"><img src=x onerror=alert(1)>@x.pl` w logowaniu wraca w formularzu jako tekst, bez uruchomienia skryptu |
| D5 | Poprawne wylogowanie ze zniszczeniem sesji | `Session::destroy()`, `POST /logout` z tokenem CSRF | Po wylogowaniu stare `PHPSESSID` daje 401 na `/account`; `GET /logout` nie istnieje |
| E1 | Logowanie i rejestracja tylko przez HTTPS | `docker/nginx/nginx.conf` (TLS i przekierowanie 301), `FORCE_HTTPS`, `AppController::requireSecureConnection()` | wejście na `http://localhost:8080/login` przenosi na `https://localhost:8443/login` (kod 301, widać w zakładce Network narzędzi przeglądarki); strona pod HTTPS odpowiada 200; `curl -H "Host: evil.example" http://localhost:8080/login` nadal przekierowuje na `https://localhost:8443/login` |
| E2 | Hasła zapisane jako hash przez `password_hash` | `AuthService::register()`: `password_hash(PASSWORD_DEFAULT)`, `User::verifyPassword()`: `password_verify` | `SELECT password_hash FROM users LIMIT 1` zwraca skrót zaczynający się od `$2y$` |
| E3 | Cookie sesyjne z atrybutem SameSite | `Session::start()`: `'samesite' => 'Lax'` | Cookie `PHPSESSID` ma `SameSite=Lax` |
| E4 | Brak stack trace i surowych błędów w produkcji | `public/index.php` (`catch Throwable`, `display_errors=0`), `ErrorController`, `docker/php/security.ini` | Strona błędu 500 (np. po `ALTER VIEW tasting_session_availability RENAME TO x` i wejściu na `/tastings`) pokazuje tylko ogólny komunikat, szczegóły są w `docker compose logs php` |
| E5 | Logowanie nieudanych prób logowania, bez haseł, do audytu | tabela `failed_logins` (`database/06-login-security.sql`), `PostgresFailedLoginRepository`, linia `[security]` w logu | `SELECT * FROM failed_logins ORDER BY id DESC LIMIT 5` po kilku błędnych logowaniach |

### Ograniczenia

- Domyślnie certyfikat jest samopodpisany, więc przeglądarka pokazuje ostrzeżenie (znika po kroku „Zaufany certyfikat lokalny”); na produkcji trzeba podmienić go na prawdziwy (np. Let's Encrypt) i odkomentować HSTS.
- Limit prób opiera się na adresie IP z połączenia. Za load balancerem wszystkie żądania mogą mieć jego adres, więc trzeba wtedy zaufać jego nagłówkowi (np. `X-Forwarded-For`) i skonfigurować to osobno.
- Dzienniki `failed_logins` i `registration_attempts` rosną bez końca; porządkowanie starych wpisów (np. po 90 dniach) to możliwe usprawnienie.
- Logowanie nie ma jeszcze wygasania sesji po bezczynności ani uwierzytelniania dwuskładnikowego.

## Poczta, upload i CRON

Ta część aplikacji obejmuje trzy rzeczy: wysyłkę e-maili (PHPMailer i Mailpit), bezpieczny upload zdjęć win oraz zadanie cykliczne (CRON) z przypomnieniami o degustacjach. Cała konfiguracja jest w zmiennych środowiskowych z pliku `.env` (wzór: `.env.example`), a w kodzie nie ma żadnych haseł ani adresów serwerów.

### Konfiguracja w .env

| Zmienna | Znaczenie | Wartość lokalnie |
|---|---|---|
| `MAIL_HOST`, `MAIL_PORT` | serwer SMTP | `mailpit`, `1025` |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | logowanie do SMTP (puste = bez logowania) | puste |
| `MAIL_ENCRYPTION` | `tls` (STARTTLS), `ssl` (SMTPS) albo puste | puste |
| `MAIL_FROM`, `MAIL_FROM_NAME` | nadawca wiadomości | `noreply@corvobianco.local`, `Corvo Bianco` |
| `APP_URL` | adres aplikacji w linkach z e-maili (i cel przekierowania z http na https) | `https://localhost:8443` |
| `MAILPIT_PORT` | port panelu Mailpit | `8025` |

`docker-compose.yaml` przekazuje te zmienne kontenerom `php` i `cron` (wspólny blok `x-app-environment`), a `config/mail.php` czyta je przez `getenv()`. `.env` jest w `.gitignore`, w repozytorium jest tylko `.env.example`. Na prawdziwym serwerze SMTP wystarczy zmienić wartości w `.env`, kod się nie zmienia.

### E-mail po rejestracji (PHPMailer, Mailpit)

Po założeniu konta `SecurityController` woła `MailService::sendWelcomeEmail()` i przekierowuje na `/login?registered=1&mail=sent` albo `&mail=failed`. `MailService` używa PHPMailera przez SMTP (`isSMTP()`), wysyła wiadomość w HTML z wersją tekstową (`AltBody`), w UTF-8, z limitem czasu połączenia 5 sekund, żeby niedostępny serwer nie wieszał żądania. Teksty e-maili są w `config/content.php` (klucze `mail.*`), a wartości z zewnątrz (imię, adres) są escapowane w HTML, a z imienia usuwane są znaki końca linii (wstrzykiwanie nagłówków).

Obsługa błędów: każdy błąd wysyłki (serwer niedostępny, zły adres odbiorcy, brak biblioteki) kończy się wyjątkiem `MailException`, który kontroler łapie. Konto zostaje założone, szczegóły błędu trafiają tylko do logu (`docker compose logs php`), a użytkownik widzi ostrzeżenie „Nie udało się wysłać wiadomości na podany adres. Jeśli to nowy adres, konto mimo to działa i możesz się zalogować.” (to samo ostrzeżenie dostaje właściciel zajętego adresu, więc ostrzeżenie też niczego nie zdradza). Surowy komunikat SMTP nigdy nie trafia na stronę, a wartość `mail=` z adresu jest przyjmowana tylko z listy `sent` i `failed`.

Jak sprawdzić:

1. Zarejestruj konto na https://localhost:8443/register i otwórz http://localhost:8025: wiadomość „Witaj w Corvo Bianco” jest w skrzynce.
2. `docker compose stop mailpit`, zarejestruj kolejne konto: po przekierowaniu widać ostrzeżenie, a konto da się zalogować. `docker compose start mailpit` przywraca pocztę.

### Upload zdjęcia wina

Formularz wina (`/wines/new`, `/wines/{id}/edit`) ma pole pliku (`enctype="multipart/form-data"`, `accept="image/jpeg,image/png"`) i, przy edycji, podgląd aktualnego zdjęcia z polem „Usuń zdjęcie”. Zdjęcie widać na karcie wina i na stronie szczegółów (z `alt` równym nazwie wina); wina bez zdjęcia nadal pokazują ilustrację butelki. Serwer nie ufa niczemu, co przysłał klient. `ImageUploader` sprawdza po kolei:

| Kontrola | Jak działa |
|---|---|
| Rozmiar | najwyżej 2 MB (`filesize` na pliku tymczasowym); nginx (`client_max_body_size 3m`) i PHP (`docker/php/uploads.ini`: `upload_max_filesize=3M`, `post_max_size=4M`) odcinają większe żądania jeszcze wcześniej. Plik 2–3 MB dociera do aplikacji i dostaje komunikat przy polu (422), a powyżej 3 MB nginx odpowiada 413 zanim uruchomi się PHP, więc stronę błędu serwuje sam nginx (`error_page 413`, statyczny `public/errors/413.html` w wyglądzie aplikacji; bezpośrednie wejście na ten adres daje 404 dzięki `internal`) |
| Prawdziwy typ MIME | `finfo` czyta zawartość pliku; dozwolone tylko `image/jpeg` i `image/png`, nagłówek `Content-Type` z żądania jest ignorowany |
| Rozszerzenie | z nazwy od użytkownika; dozwolone `jpg`, `jpeg`, `png` i zgodne z typem z zawartości (plik JPEG nazwany `.png` jest odrzucany, tak samo `.php.jpg` i plik bez rozszerzenia) |
| Plik jest obrazem | `getimagesize` musi odczytać plik jako obraz tego samego typu; wymiary do 6000 px na bok i 24 mln pikseli (ochrona przed „bombą dekompresyjną”) |
| Plik z tego żądania | `is_uploaded_file`, kod błędu PHP; pole `photo[]` zamiast pliku jest odrzucane |

Zapisany plik dostaje losową nazwę (`bin2hex(random_bytes(16))` i rozszerzenie z typu z zawartości, np. `uploads/wines/3f9a….jpg`), prawa `0644` i trafia do `public/uploads/wines/`. Nazwa od użytkownika nigdy nie trafia na dysk. W bazie jest tylko ścieżka względna (kolumna `wines.image_path`, ograniczenie CHECK przyjmuje wyłącznie ten kształt). Błąd pliku wraca do formularza razem z błędami pól (422), z komunikatem po polsku przy polu i wpisanymi wartościami. Plik jest zapisywany przed wpisem do bazy, a gdy zapis się nie uda (np. duplikat nazwy), plik jest kasowany, więc nie zostają osierocone pliki. Podmiana, usunięcie zdjęcia i usunięcie wina kasują stary plik z dysku.

Pliki z `uploads/` serwuje wyłącznie nginx jako statyczne (`location ^~ /uploads/ { try_files $uri =404; }` ma pierwszeństwo przed regułą `\.php$`), więc nawet plik z kodem PHP przemycony do tego katalogu nie zostałby wykonany, a nagłówek `X-Content-Type-Options: nosniff` blokuje zgadywanie typu przez przeglądarkę. Zdjęcia nie trafiają do gita (`.gitignore`, w repozytorium jest `.gitkeep`). Kontener `php` przy starcie nadaje `www-data` prawa do zapisu w `public/uploads`.

### Zadanie CRON i wysyłka e-mail

**Po co.** Gość rezerwuje degustację z wyprzedzeniem, więc łatwo zapomnieć o terminie. Zadanie przypomina e-mailem o rezerwacji, która zaczyna się w ciągu najbliższych 24 godzin. To zadanie cykliczne z natury: musi sprawdzać nadchodzące terminy regularnie, a nie w reakcji na żądanie użytkownika.

**Harmonogram.** `docker/cron/crontab`: `0 * * * * . /etc/cron.env; cd /app && php bin/send-tasting-reminders.php >> /proc/1/fd/1 2>&1`, czyli co godzinę, o pełnej godzinie. Okno 24 godzin i godzinowy rytm sprawiają, że każda rezerwacja dostaje przypomnienie najwyżej raz, między 24 a 23 godzinami przed terminem. Zadanie uruchamia osobny kontener `cron` (ten sam obraz PHP, `crond` z busybox). Plik `docker/cron/start.sh` instaluje harmonogram (po usunięciu znaków CR z Windows) i zapisuje zmienne środowiskowe do `/etc/cron.env`, bo `crond` uruchamia zadania z pustym środowiskiem i bez tego skrypt nie znałby ustawień bazy ani poczty.

**Co robi skrypt.** `bin/send-tasting-reminders.php` składa `TastingReminderJob`: pobiera potwierdzone, jeszcze nieprzypomniane rezerwacje terminów z okna czasowego, **przejmuje** każdą w bazie (`UPDATE … SET reminder_sent_at … WHERE reminder_sent_at IS NULL`), wysyła e-mail przez `MailService` (data w czasie lokalnym winnicy, liczba miejsc, link do aplikacji) i wypisuje jedną linię podsumowania. Opcje: `--within=GODZINY` (domyślnie 24, od 1 do 168) i `--dry-run` (tylko liczy, niczego nie wysyła ani nie zmienia). Kod wyjścia: `0` wykonano, `1` któraś wiadomość się nie wysłała, `2` błędne argumenty lub brak bazy.

**Wynik i log.** Każde uruchomienie pisze do logu kontenera jedną linię, np. `[2026-11-28 13:00:01 UTC] reminders: window=24h due=3 sent=3 failed=0 skipped=0` (`due` znalezione, `sent` wysłane, `failed` błąd wysyłki, `skipped` przejęte przez inny proces lub anulowane w międzyczasie). Podgląd: `docker compose logs cron`; wiadomości widać w Mailpit.

**Bezpieczne przy powtórzeniu.** Kolumna `reservations.reminder_sent_at` działa jak zamek: rezerwację można przejąć tylko raz, a `UPDATE` w jednym zapytaniu sprawdza i zapisuje, więc drugie uruchomienie (np. ręczne tuż po godzinnym) oraz dwa równoległe procesy nie wyślą drugiej wiadomości o tej samej rezerwacji. Gdy wysyłka się nie uda (np. chwilowa awaria SMTP), przejęcie jest cofane i następne uruchomienie spróbuje ponownie, a jedna zepsuta wiadomość nie blokuje pozostałych. Ponowne zarezerwowanie anulowanego terminu zeruje kolumnę, więc nowa rezerwacja też dostaje przypomnienie.

**Jak przetestować.** Wygodnie jest wywołać skrypt ręcznie, zamiast czekać do pełnej godziny. Najpierw dodaj degustację zaczynającą się za 3 godziny wraz z rezerwacją konta demonstracyjnego:

```bash
docker compose exec db psql -U app -d app -c "WITH s AS (INSERT INTO tasting_sessions (tasting_id, starts_at, seats_total) SELECT id, now() + interval '3 hours', 10 FROM tastings ORDER BY id LIMIT 1 RETURNING id) INSERT INTO reservations (user_id, session_id, seats, price_per_person_pln) SELECT u.id, s.id, 2, (SELECT price_per_person FROM tastings ORDER BY id LIMIT 1) FROM users u, s WHERE u.email = 'gosc@corvo-bianco.example'"
docker compose exec php php bin/send-tasting-reminders.php --dry-run   # due=1 sent=0
docker compose exec php php bin/send-tasting-reminders.php             # due=1 sent=1, wiadomość w Mailpit
docker compose exec php php bin/send-tasting-reminders.php             # due=0 sent=0: powtórzenie niczego nie wysyła
docker compose logs --tail 5 cron                                       # wpisy kolejnych godzin
```

Sprzątanie po teście: `docker compose exec db psql -U app -d app -c "DELETE FROM reservations WHERE session_id IN (SELECT id FROM tasting_sessions WHERE seats_total = 10 AND starts_at < now() + interval '4 hours' AND starts_at > now())" -c "DELETE FROM tasting_sessions WHERE seats_total = 10 AND starts_at < now() + interval '4 hours' AND starts_at > now()"`. Że kontener `cron` działa i ma harmonogram: `docker compose exec cron crontab -l`.

### Dowody do kryteriów

| Kryterium | Dowód |
|---|---|
| CRON | uzasadnione zadanie cykliczne, harmonogram w `docker/cron/crontab`, polecenie `bin/send-tasting-reminders.php`, sposób testowania i log wykonania (`docker compose logs cron`), bezpieczne powtórzenie (`reminder_sent_at`) |
| PHP Mailer | PHPMailer przez SMTP w `MailService`, konfiguracja ze zmiennych środowiskowych (`config/mail.php`), błędy obsłużone (`MailException`, ostrzeżenie zamiast awarii), lokalnie Mailpit |
| Upload | limit 2 MB, prawdziwy MIME, dozwolone rozszerzenia, losowa nazwa, zapis w `public/uploads/wines/`, w bazie tylko ścieżka (`ImageUploader`, `database/07-wine-photos.sql`) |
| .env | `.env.example` w repozytorium, `.env` w `.gitignore`, hasła i adresy serwerów tylko w zmiennych środowiskowych |

## Wielojęzyczność

Interfejs jest dostępny po polsku (język domyślny) i angielsku. Teksty nie są wpisane w kod widoków, tylko trzymane w katalogach `config/content.php` (PL) i `config/content.en.php` (EN).

- **Wybór języka.** Przełącznik w nagłówku prowadzi do `GET /language/{code}?return=/ścieżka`. Kontroler (`LanguageController`) zapisuje wybór w ciasteczku `lang` (rok, `HttpOnly`, `SameSite=Lax`, `Secure` przy HTTPS) i przekierowuje z powrotem. Ścieżka powrotu musi być adresem lokalnym (`Locale::safeReturnPath()`: jeden `/` na początku, bez `//`, `\` i znaków sterujących), inaczej trafiamy na stronę główną, więc nie da się przekierować użytkownika na obcą stronę. Nieznany kod języka to 404, a nieznana wartość w ciasteczku jest ignorowana (język polski).
- **Katalog tekstów.** `SiteContent::forLocale()` wczytuje polski katalog i nakłada na niego tłumaczenie (`SiteContent::merge()`): klucze z tablicami nazwanymi łączą się rekurencyjnie, a listy (np. statystyki, kroki) są podmieniane w całości. Brakujący klucz zostaje po polsku, a nie jako goły klucz. Test `TranslationsTest` pilnuje, żeby angielski miał każdy klucz polskiego, nie miał obcych kluczy i zachował te same znaczniki `{…}`.
- **Co się tłumaczy.** Wszystkie teksty widoków i nagłówka, etykiety i podpowiedzi formularzy, komunikaty walidacji (serwer i JavaScript: layout przekazuje je w bloku `#js-messages`), komunikaty błędów HTML i JSON (`errors.*`, `api_errors.*`), komunikaty po przekierowaniu, wiadomości e-mail oraz atrybut `lang` strony. Tłumaczone są także dane z bazy: nazwy, opisy, notatki degustacyjne i potrawy win oraz nazwy, plakietki i opisy degustacji (patrz niżej). Strona 413 serwowana przez nginx jest statyczna, więc pokazuje oba języki.
- **Formaty zależne od języka.** `App\Service\Formatter` bierze wzorce z sekcji `format` katalogu: data i godzina („5 grudnia 2026, 14:00” albo „December 5, 2026, 14:00”), kwota („165 zł”, „38,82 €” albo „PLN 165”, „€38.82”), separator dziesiętny („13,5%” albo „13.5%”) i czas trwania z odmianą („1,5 godziny”, „2 godziny”, „5 godzin” albo „1.5 hours”).
- **Treści z bazy.** Wiersze `wines` i `tastings` są wersją podstawową (polską), a tłumaczenia leżą w tabelach `wine_translations` i `tasting_translations` (klucz: id + kod języka; skrypt `database/09-translations.sql` zawiera wersję angielską wszystkich win i degustacji demonstracyjnych). Repozytoria łączą je `LEFT JOIN` i biorą tłumaczenie pole po polu (`COALESCE`), więc brakujące pole, a nawet cały brakujący język, zostawia tekst polski i strona nigdy nie pokazuje pustego miejsca. Potrawy wina w języku obcym są w kolumnie tablicowej `wine_translations.pairings`. Formularz dodawania i edycji wina zapisuje wersję podstawową (polską); tłumaczenie dopisuje się w tabeli `wine_translations`, a wino bez tłumaczenia jest w wersji angielskiej wyświetlane po polsku.
- **Język konta i przypomnienia z CRON.** Konto zapamiętuje język w kolumnie `users.locale`: ustawia ją rejestracja (język, w którym była wyświetlana strona) oraz przełącznik języka u zalogowanego użytkownika. Zadanie CRON nie ma żądania ani ciasteczka, więc `PostgresReminderRepository` czyta `users.locale` razem z rezerwacją, tłumaczy nazwę degustacji na ten język, a `MailService::sendTastingReminder()` składa wiadomość (temat, treść, data, atrybut `lang`) w języku gościa. Nieznany kod języka w koncie wraca do polskiego.
- **Dodanie języka.** Wystarczy plik `config/content.<kod>.php` i kod na liście `Locale::SUPPORTED`.

## Ceny w kilku walutach (funkcja dodatkowa)

Ceny win i degustacji można pokazać w złotych, euro i dolarach. W bazie zostaje jedna cena w PLN (`wines.price`, `tastings.price_per_person`), a inna waluta powstaje przy wyświetlaniu: kwota w PLN × kurs.

- **Waluty i kursy.** Tabela `currencies` (`database/10-currencies.sql`) trzyma kod ISO, symbol i kurs względem PLN (ile jednostek waluty przypada na 1 zł); złoty ma zawsze kurs 1 (ograniczenie `CHECK`). Kursy są stałe i demonstracyjne (1 EUR ≈ 4,25 zł, 1 USD ≈ 3,64 zł), a zmienia się je poleceniem `UPDATE currencies SET rate_per_pln = 0.24 WHERE code = 'EUR'`. Nowa waluta to nowy wiersz w tabeli (wzór zapisu kwoty ma wtedy domyślny układ z katalogu tekstów).
- **Wybór waluty.** Przełącznik w nagłówku prowadzi do `GET /currency/{code}?return=/ścieżka` (`CurrencyController`). Wybór trafia do ciasteczka `currency` (rok, `HttpOnly`, `SameSite=Lax`, `Secure` przy HTTPS), a ścieżka powrotu jest sprawdzana tak samo jak przy zmianie języka. Nieznany kod to 404, a nieznana wartość w ciasteczku jest ignorowana (złoty). `CurrencyContext` czyta słownik walut raz na żądanie, a gdy baza nie odpowiada, strona nadal działa w złotych (bez przełącznika).
- **Formatowanie.** `Formatter::price()` przelicza kwotę z PLN na wybraną walutę i zaokrągla do dwóch miejsc, a `Formatter::money()` zapisuje kwotę, która już jest w danej walucie. Układ bierze z katalogu tekstów (`format.money`: wzór dla waluty albo `default`), więc po polsku jest „165 zł” i „38,82 €”, a po angielsku „PLN 165” i „€38.82”. Pod listą win, stroną wina i listą degustacji pojawia się objaśnienie kursu, gdy waluta nie jest złotym.
- **Waluta w rezerwacji.** `POST /api/reservations` zapisuje w tej samej transakcji, która pilnuje limitu miejsc, migawkę: cenę degustacji za osobę w PLN, wybraną walutę i jej kurs z tabeli `currencies`. Kolumna `reservations.total_amount` jest generowana przez bazę (miejsca × cena × kurs, zaokrąglone do 2 miejsc), więc kwota rezerwacji nie zależy od zaokrągleń w PHP. Późniejsza zmiana kursu albo ceny nie zmienia kwoty, którą gość zobaczył przy rezerwacji. Kwota (w walucie i po kursie z chwili rezerwacji) jest w panelu „Twoja rezerwacja”, w odpowiedzi API (`reservation.total`) i w mailu z przypomnieniem z CRON, zapisana według języka konta.
- **Granice.** Waluta zmienia tylko wyświetlanie; formularz dodawania i edycji wina nadal przyjmuje cenę w złotych, a rezerwacja nie obejmuje płatności online.

## Testy jednostkowe

Testy działają na PHPUnit 11 i nie potrzebują bazy, sieci ani przeglądarki. Każda klasa ma przypadek poprawny i niepoprawny, a zależności (np. repozytorium nieudanych logowań) są podmieniane atrapą, więc testy są odizolowane od siebie.

| Plik | Co sprawdza |
|---|---|
| `tests/Service/ValidatorTest.php` | reguły walidatora: poprawne dane, puste pole wymagane, zły e-mail, hasło, `matches`, liczby dziesiętne (przecinek i kropka, zakres, liczba miejsc), `in_list`, `max_bytes`, nieznana reguła |
| `tests/Model/EmailTest.php` | normalizacja adresu, równość, odrzucanie błędnych adresów |
| `tests/Model/RoleTest.php` | uprawnienia ról (gość, piwniczy, administrator); dawnej roli właściciela już nie ma |
| `tests/Service/UserAdminServiceTest.php` | panel kont: administrator zarządza innym administratorem, nie zablokuje, nie usunie ani nie zdegraduje siebie, piwniczy nie zarządza kontami, brak konta to 404 |
| `tests/Service/AuthServiceTest.php` | logowanie: poprawne hasło, ten sam wynik dla złego hasła i nieistniejącego konta, stały skrót bcrypt dla nieistniejących kont (jedno `password_verify`), zablokowane konto, rejestracja gościa ze skrótem hasła |
| `tests/Service/RegistrationThrottleTest.php` | limit rejestracji: próby z jednego IP, czas do odblokowania, najwyżej jedna wiadomość na zajęty adres na godzinę, adres małymi literami |
| `tests/Service/LoginThrottleTest.php` | limit prób logowania: brak blokady, piąty błąd, czas oczekiwania, limit na IP, wielkość liter w adresie |
| `tests/Service/FormatterTest.php` | ceny (złoty, euro, dolar, waluta bez własnego wzoru), kwoty już w walucie, liczby, czas trwania (odmiana) i daty po polsku i angielsku, czas letni i zimowy |
| `tests/Model/CurrencyTest.php` | przeliczenie z PLN po kursie, zaokrąglenie do dwóch miejsc, kurs odwrotny |
| `tests/Service/CurrencyContextTest.php` | waluta z ciasteczka, wartości błędne wracają do złotego, wielkość liter w kodzie, awaria bazy zostawia samego złotego |
| `tests/Service/LocaleTest.php` | wybór języka z ciasteczka, wartości błędne, bezpieczna ścieżka powrotu |
| `tests/Service/PreferenceCookieTest.php` | odczyt ciasteczka ustawień: brak, tekst, wartość nietekstowa |
| `tests/Service/MailServiceTest.php` | przypomnienie o degustacji w języku konta gościa (angielskim i polskim) niezależnie od języka procesu, kwota rezerwacji w jej walucie zapisana według języka wiadomości, nieznany język wraca do polskiego |
| `tests/Service/SiteContentTest.php` | klucze z kropką, znaczniki, scalanie tłumaczenia, listy |
| `tests/Service/TranslationsTest.php` | kompletność i spójność katalogów PL i EN |

**Uruchomienie.** PHPUnit jest zależnością deweloperską (`require-dev` w `composer.json`, wersja zapisana w `composer.lock`). Kontener `php` przy starcie instaluje tylko zależności produkcyjne (`composer install --no-dev`), więc przed testami trzeba doinstalować deweloperskie. W działających kontenerach:

```powershell
docker compose exec php composer install --no-interaction
docker compose exec php vendor/bin/phpunit
```

Pierwsze polecenie jest potrzebne po każdym ponownym starcie kontenera `php`, bo wtedy PHPUnit znika z `vendor/`; potem wystarczy samo drugie. Oczekiwany wynik (sprawdzony 17 grudnia 2026): `OK (92 tests, 595 assertions)`, bez ostrzeżeń.

## Audyt WCAG

**Zakres.** Poziom WCAG 2.2 AA. Dwanaście widoków (strona główna, katalog win, strona wina, degustacje, o winnicy, logowanie, rejestracja, strona błędu 404, konto, panel użytkowników, formularz nowego wina i edycji), każdy w motywie jasnym i ciemnym oraz po polsku i po angielsku (48 przebiegów), a dodatkowo siedem widoków publicznych na ekranie telefonu (375 px).

**Narzędzia i data.** 7 grudnia 2026: axe-core 4.14.1 (zestawy reguł `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa` i `best-practice`) uruchamiany w Chrome oraz Lighthouse 13.7.0 (kategoria Accessibility). Obie kontrole wykonano na aktualnej wersji aplikacji.

| Narzędzie | Zakres | Wynik |
|---|---|---|
| axe-core | 48 przebiegów (12 widoków × 2 motywy × 2 języki) | 0 naruszeń |
| axe-core | 7 widoków publicznych na 375 px × 2 języki | 0 naruszeń |
| Lighthouse (Accessibility) | strona główna, katalog win, strona wina, degustacje, o winnicy, logowanie, rejestracja | 100 / 100 na każdej stronie |

![Wynik Lighthouse dla strony głównej](docs/screenshots/lighthouse-accessibility-home.png)

**Kontrole ręczne** (narzędzia automatyczne wykrywają tylko część problemów):

- klawiatura: wszystkie elementy interaktywne dostępne klawiszem Tab w logicznej kolejności, każdy ma widoczny fokus (obrys 3 px),
- ekran 320, 375, 768 i 1280 px: brak przewijania poziomego na siedmiu widokach publicznych w obu językach,
- kontrast tekstu w hero na gradiencie (axe nie potrafi go ocenić): zmierzony na pikselach, najgorszy stosunek 5,7:1 (motyw ciemny) i 6,7:1 (jasny), wymóg 4,5:1,
- `prefers-reduced-motion`: animacje wyłączone przy tym ustawieniu systemu,
- brak testu czytnikiem ekranu (NVDA, VoiceOver): to ograniczenie audytu.

**Wykryte i naprawione.** Audyt automatyczny nie zgłosił naruszeń, ale przegląd ręczny wykazał jeden brak.

| Problem | Kryterium | Naprawa |
|---|---|---|
| Brak linku pomijającego nawigację: użytkownik klawiatury musiał na każdej stronie przejść przez cały nagłówek | 2.4.1 Bypass Blocks (A) | link „Przejdź do treści” jako pierwszy element strony, widoczny po fokusie, prowadzi do `<main id="main">` (klasa `.skip-link`); sprawdzone klawiaturą: Tab pokazuje link, Enter przenosi fokus na treść |
| Wiadomości e-mail miały na stałe `lang="pl"` | 3.1.1 Language of Page (A) | atrybut `lang` pochodzi z katalogu tekstów wybranego języka |

**Wymagania spełnione w elementach dodanych na końcu (język, błędy API, strona 413).**

| Element | Kryterium | Rozwiązanie |
|---|---|---|
| Przełącznik języka | 3.1.2 Language of Parts (AA), 2.5.8 Target Size (AA), 1.4.1 Use of Color (A) | `lang` i `hreflang` na odnośnikach (nazwy języków w ich własnym języku), aktualny język oznaczony `aria-current="true"` i obramowaniem, cele co najmniej 44 × 24 px |
| Komunikaty walidacji i błędów API | 3.3.1 Error Identification (A) | te same komunikaty w obu językach, także w JavaScript |
| Strona 413 serwowana przez nginx | 3.1.2 Language of Parts (AA) | treść po polsku i po angielsku, angielska część w `lang="en"` |

Wcześniej projekt otrzymał m.in. etykiety i `aria-describedby` pól formularzy, `role="alert"` w podsumowaniu błędów i `role="status"` w komunikatach, motyw ciemny z kontrastem sprawdzonym w obu trybach oraz cele dotykowe co najmniej 24 px.

## Eksport bazy danych

Plik `database/export/vinokeep-export.sql` to pełny eksport (`pg_dump`, PostgreSQL 16): schemat (tabele, widok wolnych miejsc, indeksy, ograniczenia) oraz dane demonstracyjne z tłumaczeniami (4 konta, 10 win, 3 degustacje, 16 terminów, 2 rezerwacje; role `GUEST`, `CELLAR_MASTER` i `ADMIN`). Eksport odświeżono 17 grudnia 2026, po migracjach `11` i `12`, i sprawdzono importem do pustej bazy. Plik zawiera polecenia `DROP … IF EXISTS`, więc można go zaimportować zarówno do pustej bazy, jak i do bazy z poprzednią wersją schematu. Nie ma w nim właściciela ani uprawnień (`--no-owner --no-privileges`), więc importuje go dowolny użytkownik.

Katalog `database/` jest zamontowany w kontenerze `db` jako `/docker-entrypoint-initdb.d`, więc `psql` czyta plik eksportu bezpośrednio z kontenera. Polecenia nie używają przekierowań `<` i `>`, dlatego działają tak samo w PowerShell, CMD i bashu (nazwa użytkownika i bazy z pliku `.env`):

```powershell
# import do działającego kontenera db
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/export/vinokeep-export.sql

# terminy degustacji w eksporcie mają daty z dnia eksportu: dopisz terminy na najbliższe soboty
docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/05-tasting-availability.sql
```

Do pustej bazy poza Dockerem: `createdb vinokeep`, a potem `psql -v ON_ERROR_STOP=1 -d vinokeep -f database/export/vinokeep-export.sql`.

Import sprawdzono 7 grudnia 2026 na świeżo utworzonej, pustej bazie (bez błędów), po czym uruchomiono na niej aplikację: logowanie, katalog win (10 pozycji) i terminy degustacji działają. 17 grudnia 2026 sprawdzono też polecenia z tej sekcji na tymczasowej bazie: import, dopisanie terminów skryptem `05` i odświeżenie eksportu. Katalog `database/export/` jest podkatalogiem `database/`, więc kontener `db` nie wykonuje go przy pierwszym starcie (wykonuje tylko pliki `01`–`10` z głównego katalogu); eksport służy do ręcznego odtworzenia bazy.

Odświeżenie eksportu: zrzut powstaje w kontenerze, a `docker compose cp` kopiuje go do repozytorium bez zmiany kodowania (przekierowanie `>` w Windows PowerShell 5.1 zapisałoby plik w UTF-16, którego `psql` nie wczyta):

```powershell
docker compose exec db pg_dump -U app --no-owner --no-privileges --clean --if-exists --inserts -f /tmp/vinokeep-export.sql app
docker compose cp db:/tmp/vinokeep-export.sql database/export/vinokeep-export.sql
```

## Deploy — wdrożenie na serwer (planowane)

Publiczne wdrożenie nie zostało jeszcze wykonane, więc aplikacja działa lokalnie w Dockerze (sekcja „Uruchomienie przez Docker”). Adres wdrożenia i krótki opis konfiguracji produkcyjnej pojawią się tutaj po publikacji.

## Zmiana tekstów i marki

Nazwa winnicy, hasło, nazwa platformy, nawigacja i teksty interfejsu są w `config/content.php` (polski) i `config/content.en.php` (angielski, tylko to, co się różni). W tekstach można używać znaczników w stylu `{site.name}`, które są podstawiane z konfiguracji. Wina i degustacje (nazwy, opisy, ceny, terminy) pochodzą z bazy, czyli z `database/03-seed.sql`. Aby przygotować serwis dla innej winnicy, trzeba podmienić oba pliki; docelowo edycję przejmie panel administratora.

## Zasady developmentu

- Osobny branch dla każdego większego zakresu prac / nowej funkcjonalności, a w nim małe, logiczne commity.
- Małe, logiczne commity (format `feat:`, `fix:`, `docs:`, `chore:`).
- Mobile-first, jeden breakpoint desktopowy (`min-width: 64rem`).
- Sekrety wyłącznie w `.env` (wzór: `.env.example`).
- Szczegółowe zasady dla asystenta AI: `AGENTS.md`.
