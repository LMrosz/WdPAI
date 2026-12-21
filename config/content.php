<?php

declare(strict_types=1);

/*
 * Wszystkie teksty interfejsu i dane marki winnicy w jednym miejscu.
 * Plik zwraca dane domyślne (winnica Corvo Bianco). Część z nich (ContentEditor::FIELDS: nazwa winnicy,
 * strona główna, „O winnicy”, stopka) administrator zmienia w panelu /admin/content; zmiany leżą w tabeli
 * site_texts, a SiteContent nakłada je na te wartości, bez zmian w widokach.
 *
 * Wartości mogą zawierać znaczniki {klucz} — np. {site.name} — podstawiane
 * z innych wpisów, dzięki czemu zmiana nazwy winnicy zmienia wszystkie napisy.
 * Dane przykładowe (statystyki, opisy) są fikcyjne.
 */
return [
    'site' => [
        'locale' => 'pl',
        'name' => 'Corvo Bianco',
        'tagline' => 'Winnica w Księstwie Toussaint',
        'platform' => 'VinoKeep',
    ],

    'nav' => [
        'label' => 'Nawigacja główna',
        'menu' => 'Menu',
        'skip' => 'Przejdź do treści',
        'home' => 'Strona główna',
        'wines' => 'Nasze wina',
        'tastings' => 'Degustacje',
        'about' => 'O winnicy',
        'login' => 'Zaloguj się',
        'account' => 'Moje konto',
        'admin' => 'Użytkownicy',
        'content' => 'Treści',
        'logout' => 'Wyloguj się',
    ],

    'theme' => [
        'toggle' => 'Motyw',
        'mode_system' => 'systemowy',
        'mode_light' => 'jasny',
        'mode_dark' => 'ciemny',
        'switch_to' => 'Zmień motyw na',
    ],

    'home' => [
        'page_title' => '{site.name} — strona główna',
        'eyebrow' => 'Toussaint • posiadłość winiarska',
        'title' => 'Witamy w {site.name} — dobre wino bez pośpiechu',
        'intro' => 'Posiadłość wśród winnic Toussaint z własną piwnicą, degustacjami przy kominku '
            . 'i widokiem na dolinę, w której nawet wiedźmin odkłada miecz. '
            . 'Zarezerwuj wizytę i spróbuj win z naszych roczników.',
        'cta' => 'Zaloguj się, aby zarezerwować degustację',
        'stats' => [
            ['value' => '12 ha', 'label' => 'Winnice posiadłości'],
            ['value' => '3 odmiany', 'label' => 'Szczepy w uprawie'],
            ['value' => '6 roczników', 'label' => 'Aktualnie w piwnicy'],
            ['value' => '4,8 / 5', 'label' => 'Ocena gości'],
        ],
    ],

    'wines' => [
        'page_title' => 'Nasze wina — {site.name}',
        'eyebrow' => 'Limitowane alokacje piwnicy',
        'title' => 'Nasze wina',
        'intro' => 'Butelki powstają w niewielkich partiach, numerowane ręcznie i przydzielane gościom '
            . 'posiadłości. Poniżej aktualne roczniki z piwnicy {site.name}.',
        'price_label' => 'Cena za butelkę',
        'empty' => 'Aktualnie nie ma win w ofercie.',
        'empty_filtered' => 'W tej kategorii nie ma teraz żadnych win.',
        'filter_label' => 'Filtruj wina według rodzaju',
        'search_label' => 'Szukaj w katalogu',
        'search_placeholder' => 'Nazwa, szczep lub rodzaj wina',
        'filters' => [
            'all' => 'Wszystkie',
            'red' => 'Czerwone',
            'white' => 'Białe',
            'rose' => 'Różowe',
            'sparkling' => 'Musujące',
        ],
        'form' => [
            'create_page_title' => 'Nowe wino — {site.name}',
            'edit_page_title' => 'Edycja wina — {site.name}',
            'create_title' => 'Dodaj wino do katalogu',
            'edit_title' => 'Edytuj wino',
            'required_note' => 'Pola oznaczone gwiazdką (*) są wymagane.',
            'language_note' => 'Edytujesz polską wersję nazwy, opisów i potraw. Angielską zmienisz po przełączeniu języka na English. Rodzaj, rocznik, alkohol, cena i zdjęcie są wspólne dla obu wersji.',
            'add_link' => 'Dodaj wino',
            'edit_link' => 'Edytuj wino',
            'delete' => 'Usuń wino',
            'delete_warning' => 'Wino zniknie z katalogu razem z listą potraw. Tej operacji nie można cofnąć.',
            'delete_confirm' => 'Tak, usuń wino',
            'create' => 'Dodaj wino',
            'save' => 'Zapisz zmiany',
            'cancel' => 'Anuluj i wróć',
            'group_basics' => 'Podstawowe dane',
            'group_description' => 'Opis',
            'group_tasting' => 'Degustacja i podawanie',
            'group_pairings' => 'Do potraw',
            'group_photo' => 'Zdjęcie',
            'name' => 'Nazwa wina',
            'category' => 'Kategoria',
            'type' => 'Rodzaj',
            'type_hint' => 'Np. Czerwone wytrawne.',
            'grape' => 'Szczep',
            'vintage' => 'Rocznik',
            'vintage_hint' => 'Rok od 1900 do 2100; zostaw puste, jeśli wino nie ma rocznika.',
            'abv' => 'Zawartość alkoholu (%)',
            'abv_hint' => 'Od 0 do 25, np. 13,5.',
            'price' => 'Cena za butelkę (zł)',
            'price_hint' => 'Np. 165 albo 72,50.',
            'award' => 'Wyróżnienie',
            'notes' => 'Krótki opis',
            'story' => 'O winie',
            'aroma' => 'Aromat',
            'palate' => 'Smak',
            'finish' => 'Finisz',
            'serving' => 'Temperatura podawania',
            'cellaring' => 'Leżakowanie',
            'pairings' => 'Do czego podać',
            'pairings_hint' => 'Jedna potrawa w wierszu.',
            'pairings_error' => 'Podaj najwyżej {max} potraw, każda do {length} znaków.',
            'duplicate' => 'Wino o tej nazwie i roczniku już jest w katalogu.',
            'photo' => 'Zdjęcie butelki',
            'photo_hint' => 'Plik JPG lub PNG, do {max} MB. Bez zdjęcia pokażemy ilustrację butelki.',
            'photo_current' => 'Aktualne zdjęcie',
            'photo_remove' => 'Usuń zdjęcie (wróci ilustracja butelki)',
            'photo_errors' => [
                'too_large' => 'Zdjęcie jest za duże. Wybierz plik do {max} MB.',
                'invalid_type' => 'To nie jest zdjęcie JPG ani PNG. Wybierz inny plik.',
                'invalid_extension' => 'Nazwa pliku musi kończyć się na .jpg, .jpeg lub .png i zgadzać się z jego zawartością.',
                'invalid_image' => 'Nie udało się odczytać zdjęcia albo ma zbyt duże wymiary. Wybierz inny plik.',
                'upload_failed' => 'Nie udało się wysłać zdjęcia. Spróbuj ponownie.',
            ],
        ],
        'detail' => [
            'page_title' => '{wine} — {site.name}',
            'breadcrumb_label' => 'Ścieżka nawigacji',
            'story_title' => 'O winie',
            'tasting_title' => 'Notatki degustacyjne',
            'aroma' => 'Aromat',
            'palate' => 'Smak',
            'finish' => 'Finisz',
            'pairings_title' => 'Do czego podać',
            'facts_title' => 'Karta wina',
            'type' => 'Rodzaj',
            'grape' => 'Szczep',
            'vintage' => 'Rocznik',
            'abv' => 'Alkohol',
            'serving' => 'Temperatura podawania',
            'cellaring' => 'Leżakowanie',
            'related_title' => 'Zobacz także',
        ],
    ],

    'tastings' => [
        'page_title' => 'Degustacje — {site.name}',
        'eyebrow' => 'Wizyta w posiadłości',
        'title' => 'Degustacje',
        'intro' => 'Spróbuj win prosto z piwnicy {site.name}. Każda wizyta odbywa się w niewielkiej grupie, '
            . 'z kieliszkiem w ręku i opowieścią o winnicy.',
        'steps_title' => 'Jak to działa',
        'steps' => [
            'Wybierz rodzaj degustacji i dogodny termin.',
            'Zaloguj się i zarezerwuj miejsca dla swojej grupy.',
            'Przyjdź do posiadłości — resztą zajmie się piwniczy.',
        ],
        'duration_label' => 'Czas',
        'group_label' => 'do {count} osób',
        'price_per_person' => '{price} / osoba',
        'wines_label' => 'W degustacji',
        'sessions_label' => 'Najbliższe terminy',
        'sessions_empty' => 'Nowe terminy pojawią się wkrótce.',
        'seats_free' => 'Wolne miejsca: {free} z {total}',
        'seats_none' => 'Brak wolnych miejsc',
        'cta_title' => 'Zarezerwuj wizytę',
        'cta_text' => 'Rezerwacja wymaga konta gościa. Zaloguj się, aby wybrać termin i liczbę osób.',
        'cta' => 'Zaloguj się, aby zarezerwować degustację',
    ],

    'about' => [
        'page_title' => 'O winnicy — {site.name}',
        'eyebrow' => 'O posiadłości',
        'title' => 'O winnicy {site.name}',
        'intro' => '{site.name} to posiadłość winiarska w zachodniej części Toussaint — '
            . 'miejsce, w którym spokój winnicy spotyka się z historią i dobrym stołem.',
        'history_title' => 'Historia',
        'history' => [
            'Posiadłość przez lata niszczała, aż trafiła w ręce Geralta z Rivii, który otrzymał ją '
            . 'w darze od księżnej Anny Henrietty razem z kluczem i aktem własności.',
            'Dwór, ogród i piwnice zostały krok po kroku odnowione. Dziś {site.name} łączy '
            . 'tradycyjne winiarstwo Toussaint z gościnnością: degustacjami, kolacjami przy długim stole '
            . 'i opowieściami o ludziach, którzy tu mieszkali.',
        ],
        'facts_title' => 'W skrócie',
        'facts' => [
            ['label' => 'Położenie', 'value' => 'Zachodnie Toussaint'],
            ['label' => 'Właściciel', 'value' => 'Geralt z Rivii'],
            ['label' => 'Zarządca', 'value' => 'Barnabas-Basil Foulty, majordomus'],
            ['label' => 'Flagowe wino', 'value' => 'Sepremento (szczep Carvanere)'],
        ],
        'estate_title' => 'Posiadłość dzisiaj',
        'estate_intro' => 'Odnowiona posiadłość ma wszystko, czego potrzeba na wizytę i na codzienną pracę:',
        'features' => [
            'Odnowiony dwór z pokojem gościnnym na wieczorne kolacje',
            'Warsztat z kowadłem i szlifierką oraz stojaki na broń i zbroje',
            'Ogród, w którym rosną rzadkie zioła',
            'Stajnia dla koni gości i gospodarzy',
            'Piwnice i ukryta pracownia pod dworem',
        ],
        'cta_title' => 'Odwiedź nas',
        'cta_wines' => 'Zobacz nasze wina',
        'cta_tastings' => 'Zobacz degustacje',
    ],

    'login' => [
        'page_title' => 'Logowanie — {site.name}',
        'title' => 'Logowanie do {site.name}',
        'intro' => 'Zaloguj się jako gość, piwniczy lub administrator.',
        'legend' => 'Dane logowania',
        'email' => 'Adres e-mail',
        'password' => 'Hasło',
        'submit' => 'Zaloguj się',
        // Te trzy komunikaty są wspólne dla nowego i już zajętego adresu: strona nie zdradza, czy konto istniało.
        'registered' => 'Rejestracja przyjęta. Jeśli to nowy adres, konto jest gotowe i możesz się zalogować.',
        'mail_sent' => 'Wysłaliśmy wiadomość na podany adres e-mail.',
        'mail_failed' => 'Nie udało się wysłać wiadomości na podany adres. Jeśli to nowy adres, konto mimo to działa i możesz się zalogować.',
        'logged_out' => 'Wylogowano. Do zobaczenia w winnicy!',
        'invalid_credentials' => 'Nieprawidłowy e-mail lub hasło.',
        'account_blocked' => 'To konto zostało zablokowane przez administratora. Skontaktuj się z winnicą.',
        'too_many_attempts' => 'Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za {minutes} min.',
        'no_account' => 'Nie masz konta?',
        'register_link' => 'Zarejestruj się',
        'back' => 'Wróć na stronę główną',
    ],

    'register' => [
        'page_title' => 'Rejestracja — {site.name}',
        'title' => 'Załóż konto w {site.name}',
        'intro' => 'Konto gościa pozwoli rezerwować degustacje i wracać do ulubionych win.',
        'legend' => 'Dane konta',
        'email' => 'Adres e-mail',
        'password' => 'Hasło',
        'password_hint' => 'Co najmniej {min} znaków, w tym litera, cyfra i znak specjalny.',
        'password_confirmation' => 'Powtórz hasło',
        'submit' => 'Utwórz konto',
        'too_many_attempts' => 'Zbyt wiele prób rejestracji z tego adresu. Spróbuj ponownie za {minutes} min.',
        'have_account' => 'Masz już konto?',
        'login_link' => 'Zaloguj się',
        'back' => 'Wróć na stronę główną',
    ],

    'mail' => [
        'signature' => 'Do zobaczenia w winnicy, zespół {site.name}',
        'welcome' => [
            'subject' => 'Witaj w {site.name}',
            'greeting' => 'Witaj, {name}!',
            'text' => 'Twoje konto zostało założone. Możesz teraz rezerwować degustacje i wracać do ulubionych win.',
            'button' => 'Zobacz degustacje',
        ],
        // Wysyłana na adres, który już ma konto, gdy ktoś próbuje zarejestrować go ponownie.
        'account_exists' => [
            'subject' => 'Próba rejestracji w {site.name}',
            'greeting' => 'Dzień dobry,',
            'text' => 'Ktoś próbował założyć konto w {site.name} na ten adres e-mail, ale konto już istnieje. Jeśli to Ty, po prostu zaloguj się na swoje konto.',
            'ignore_hint' => 'Jeśli to nie Ty, zignoruj tę wiadomość: nic się nie zmieniło, a Twoje hasło pozostaje bez zmian.',
            'button' => 'Zaloguj się',
        ],
        'reminder' => [
            'subject' => 'Przypomnienie: {tasting}, {date}',
            'greeting' => 'Cześć, {name}!',
            'text' => 'Przypominamy o degustacji „{tasting}”, która odbędzie się {date}. Zarezerwowane miejsca: {seats}, łączna kwota rezerwacji: {total}.',
            'cancel_hint' => 'Jeśli plany się zmieniły, anuluj rezerwację na swoim koncie, żeby miejsce mogli zająć inni.',
            'button' => 'Moje rezerwacje',
        ],
    ],

    'account' => [
        'page_title' => 'Moje konto — {site.name}',
        'title' => 'Moje konto',
        'intro' => 'Dane zalogowanego konta i uprawnienia, które daje Twoja rola.',
        'data_title' => 'Dane konta',
        'email' => 'Adres e-mail',
        'name' => 'Nazwa',
        'role' => 'Rola',
        'since' => 'Konto od',
        'permissions_title' => 'Co możesz robić',
        'add_wine' => 'Dodaj wino',
        'admin_panel' => 'Zarządzaj użytkownikami',
    ],

    'roles' => [
        'GUEST' => 'Gość',
        'CELLAR_MASTER' => 'Piwniczy',
        'ADMIN' => 'Administrator',
    ],

    'permissions' => [
        'base' => 'Przeglądanie win i degustacji',
        'manage_wines' => 'Dodawanie i edycja win',
        'delete_wines' => 'Usuwanie win z katalogu',
        'manage_users' => 'Blokowanie, usuwanie i nadawanie ról kontom użytkowników',
        'manage_content' => 'Edycja tekstów serwisu: nazwa winnicy, strona główna, „O winnicy” i stopka',
    ],

    // Panel /admin/users. Wiersze listy buduje public/js/users.js, więc cała sekcja trafia do
    // przeglądarki w bloku #js-messages (layout) i nie ma w kodzie JavaScriptu żadnych napisów.
    'admin' => [
        'page_title' => 'Użytkownicy — {site.name}',
        'title' => 'Użytkownicy',
        'intro' => 'Zablokuj konto, żeby użytkownik nie mógł się zalogować, usuń je na stałe albo zmień jego rolę. Własnego konta nie zablokujesz, nie usuniesz ani nie zdegradujesz.',
        'list_label' => 'Lista kont',
        'loading' => 'Wczytywanie użytkowników…',
        'no_javascript' => 'Panel użytkowników wymaga włączonego JavaScriptu.',
        'empty' => 'Nie ma jeszcze żadnych kont.',
        'summary' => 'Liczba kont: {count}.',
        'error_load' => 'Nie udało się wczytać listy użytkowników.',
        'error_network' => 'Brak połączenia z serwerem. Sprawdź internet i spróbuj ponownie.',
        'error_unknown' => 'Coś poszło nie tak. Spróbuj ponownie za chwilę.',
        'retry' => 'Spróbuj ponownie',
        'since' => 'Konto od {date}',
        'you' => 'To Ty',
        'blocked' => 'Zablokowane',
        'role_label' => 'Rola konta {email}',
        'block' => 'Zablokuj',
        'unblock' => 'Odblokuj',
        'delete' => 'Usuń',
        'block_label' => 'Zablokuj konto {email}',
        'unblock_label' => 'Odblokuj konto {email}',
        'delete_label' => 'Usuń konto {email}',
        'delete_question' => 'Usunąć konto {email} na stałe? Razem z nim znikną jego rezerwacje.',
        'delete_confirm' => 'Tak, usuń',
        'delete_cancel' => 'Anuluj',
        'done_blocked' => 'Konto {email} zostało zablokowane.',
        'done_unblocked' => 'Konto {email} zostało odblokowane.',
        'done_deleted' => 'Konto {email} zostało usunięte.',
        'done_role' => 'Konto {email} ma teraz rolę: {role}.',
    ],

    // Rezerwacje na /tastings (public/js/reservations.js); sekcja trafia do przeglądarki w #js-messages.
    'admin_content' => [
        'page_title' => 'Teksty serwisu — {site.name}',
        'title' => 'Teksty serwisu',
        'intro' => 'Zmień nazwę winnicy, teksty strony głównej, strony „O winnicy” i stopki. Zmiany widać od razu po zapisaniu.',
        'language_note' => 'Edytujesz polską wersję tekstów. Angielską zmienisz po przełączeniu języka na English. Pole, którego nie zmienisz, zostaje przy tekście domyślnym.',
        'placeholders' => 'W tekstach możesz użyć znacznika {site.name} (nazwa winnicy), a w stopce {year} (bieżący rok).',
        'last_change' => 'Ostatnia zmiana w tej wersji językowej: {date}, {author}.',
        'unknown_author' => 'konto już usunięte',
        'defaults_only' => 'Ta wersja językowa używa tekstów domyślnych.',
        'section_brand' => 'Marka',
        'section_home' => 'Strona główna',
        'section_about' => 'O winnicy',
        'section_footer' => 'Stopka',
        'fields' => [
            'site_name' => 'Nazwa winnicy',
            'site_tagline' => 'Hasło pod nazwą',
            'home_eyebrow' => 'Nadtytuł',
            'home_title' => 'Tytuł',
            'home_intro' => 'Wstęp',
            'home_cta' => 'Tekst przycisku',
            'home_stats' => 'Statystyki',
            'about_eyebrow' => 'Nadtytuł',
            'about_title' => 'Tytuł',
            'about_intro' => 'Wstęp',
            'about_history' => 'Historia',
            'about_facts' => 'W skrócie',
            'about_estate_intro' => 'Wstęp do opisu posiadłości',
            'about_features' => 'Cechy posiadłości',
            'footer_rights' => 'Prawa autorskie',
            'footer_powered' => 'Platforma',
        ],
        'hint_lines' => 'Każdy wiersz to osobna pozycja (najwyżej {max}).',
        'hint_pairs' => 'W każdym wierszu: etykieta | wartość (najwyżej {max} wierszy).',
        'save' => 'Zapisz teksty',
        'reset' => 'Przywróć teksty domyślne',
        'reset_warning' => 'Wszystkie zmiany w tej wersji językowej zostaną usunięte i wrócą teksty z konfiguracji.',
        'reset_confirm' => 'Tak, przywróć domyślne',
        'errors' => [
            'pair_format' => 'Wiersz {line} musi mieć postać: etykieta | wartość.',
            'too_many_items' => 'Wpisz najwyżej {max} pozycji.',
            'item_too_long' => 'Jedna pozycja może mieć najwyżej {max} znaków.',
        ],
    ],


    'reservations' => [
        'seats_label' => 'Liczba osób',
        'book' => 'Zarezerwuj',
        'book_label' => 'Zarezerwuj termin {date}',
        'mine' => 'Twoja rezerwacja: {seats} os., razem {total}',
        'cancel' => 'Anuluj rezerwację',
        'cancel_label' => 'Anuluj rezerwację na {date}',
        'cancel_question' => 'Anulować rezerwację na {date}? Zwolnione miejsca może od razu zająć ktoś inny.',
        'cancel_confirm' => 'Tak, anuluj',
        'cancel_keep' => 'Nie, zostaw',
        'invalid_seats' => 'Podaj liczbę osób od 1 do {max}.',
        'done_booked' => 'Rezerwacja potwierdzona: {date}, liczba osób: {seats}, razem {total}.',
        'done_cancelled' => 'Rezerwacja na {date} została anulowana.',
        'error_load' => 'Nie udało się odświeżyć terminów.',
        'error_network' => 'Brak połączenia z serwerem. Sprawdź internet i spróbuj ponownie.',
        'error_unknown' => 'Coś poszło nie tak. Spróbuj ponownie za chwilę.',
    ],

    // Komunikaty błędów API (JSON): klucz to "reason" z odpowiedzi {"error": {...}}.
    'api_errors' => [
        'bad_request' => 'Żądanie jest nieprawidłowe.',
        'unauthorized' => 'Sesja wygasła albo konto jest zablokowane. Zaloguj się ponownie.',
        'forbidden' => 'Twoja rola nie pozwala na tę czynność albo strona wygasła. Odśwież ją i spróbuj ponownie.',
        'not_found' => 'Nie ma takiego adresu.',
        'user_not_found' => 'Takie konto już nie istnieje. Odśwież listę.',
        'invalid_body' => 'Nieprawidłowe dane w żądaniu.',
        'self_action' => 'Nie możesz zrobić tego ze swoim własnym kontem.',
        'role_not_assignable' => 'Tej roli nie można nadać.',
        'conflict' => 'To żądanie koliduje z aktualnym stanem. Odśwież stronę i spróbuj ponownie.',
        'invalid_seats' => 'Podaj liczbę osób od 1 do 12.',
        'session_not_found' => 'Nie ma takiego terminu.',
        'session_past' => 'Ten termin już się odbył.',
        'group_too_large' => 'Liczba osób przekracza limit grupy dla tej degustacji.',
        'not_enough_seats' => 'W tym terminie nie ma już tylu wolnych miejsc. Terminy zostały odświeżone.',
        'already_booked' => 'Masz już rezerwację na ten termin.',
        'reservation_not_found' => 'Nie ma takiej rezerwacji.',
        'server_error' => 'Wystąpił błąd po naszej stronie. Spróbuj ponownie za chwilę.',
    ],

    // Przełącznik języka w nagłówku (Locale, LanguageController); nazwy języków są zapisane w nich samych.
    'lang' => [
        'label' => 'Język',
        'pl' => 'Polski',
        'en' => 'English',
    ],

    // Formaty zależne od języka (daty, czas trwania, liczby); używają ich TastingSession i Tasting.
    'format' => [
        'date_time' => '{day} {month} {year}, {time}',
        'months' => [
            1 => 'stycznia', 2 => 'lutego', 3 => 'marca', 4 => 'kwietnia', 5 => 'maja', 6 => 'czerwca',
            7 => 'lipca', 8 => 'sierpnia', 9 => 'września', 10 => 'października', 11 => 'listopada', 12 => 'grudnia',
        ],
        'decimal_separator' => ',',
        'thousands_separator' => ' ',
        // układ kwoty: {amount} liczba, {symbol} znak waluty z bazy, {code} kod ISO; wzór dla konkretnej waluty ma pierwszeństwo
        'money' => [
            'default' => '{amount} {symbol}',
            'PLN' => '{amount} {symbol}',
        ],
        'minutes' => '{count} min',
        // liczba godzin: 1 godzina, 2–4 godziny, 5 i więcej godzin; ułamek (1,5) ma formę "godziny"
        'hours_one' => '{count} godzina',
        'hours_few' => '{count} godziny',
        'hours_many' => '{count} godzin',
        'hours_fraction' => '{count} godziny',
    ],

    // Wybór waluty cen (nagłówek) i objaśnienie przeliczenia; kursy są w tabeli currencies.
    'currency' => [
        'label' => 'Waluta',
        'note' => 'Kwoty w {code} są przeliczone ze złotych po kursie demonstracyjnym: 1 {code} = {rate} zł. Rezerwacja zapisuje kurs z chwili zapisu.',
    ],

    'forms' => [
        'error_summary' => 'Popraw zaznaczone pola:',
        'show_password' => 'Pokaż hasło',
    ],

    // Teksty dla JavaScriptu (public/js): layout przekazuje je w <script type="application/json">,
    // razem z sekcjami "forms" i "validation", więc kod JS nie zawiera żadnych napisów.
    'js' => [
        'counter' => '{count} / {max} znaków',
        'saving' => 'Zapisywanie…',
        'search_status' => 'Pokazano {shown} z {total} win.',
        'search_empty' => 'Żadne wino nie pasuje do wyszukiwania „{query}”.',
    ],

    'flash' => [
        'wine_created' => 'Wino zostało dodane do katalogu.',
        'wine_updated' => 'Zmiany w winie zostały zapisane.',
        'wine_deleted' => 'Wino zostało usunięte z katalogu.',
        'content_saved' => 'Teksty zostały zapisane.',
        'content_reset' => 'Przywrócono teksty domyślne.',
    ],

    'footer' => [
        'rights' => '© {year} {site.name}. Wszelkie prawa zastrzeżone.',
        'powered' => 'Platforma {site.platform}.',
    ],

    'validation' => [
        'required' => 'To pole jest wymagane.',
        'email' => 'Podaj poprawny adres e-mail.',
        'min_length' => 'Wpisz co najmniej {min} znaków.',
        'max_length' => 'Wpisz najwyżej {max} znaków.',
        'matches' => 'Wartości w obu polach muszą być takie same.',
        'letter_and_digit' => 'Użyj co najmniej jednej litery i jednej cyfry.',
        'special_character' => 'Dodaj co najmniej jeden znak specjalny, np. ! # ? lub @.',
        'in_list' => 'Wybierz jedną z dostępnych opcji.',
        'integer_between' => 'Podaj liczbę całkowitą od {min} do {max}.',
        'decimal_between' => 'Podaj liczbę od {min} do {max}; część ułamkową oddziel przecinkiem.',
        'max_bytes' => 'Tekst jest za długi (limit to {max} bajtów; znaki z ogonkami zajmują po 2).',
    ],

    'errors' => [
        'bad_request' => [
            'page_title' => 'Nieprawidłowe żądanie — {site.name}',
            'title' => '400',
            'text' => 'Nie rozumiemy tego żądania. Sprawdź adres i spróbuj ponownie.',
            'back' => 'Wróć na stronę główną',
            // dodatkowy, pierwszy link, gdy wiemy, dokąd użytkownik wróci do poprawnej wersji strony (klucz = ścieżka)
            'return' => [
                '/wines' => 'Zobacz wszystkie wina',
            ],
        ],
        'unauthorized' => [
            'page_title' => 'Wymagane logowanie — {site.name}',
            'title' => '401',
            'text' => 'Ta strona jest dostępna tylko po zalogowaniu.',
            'back' => 'Zaloguj się',
        ],
        'forbidden' => [
            'page_title' => 'Brak dostępu — {site.name}',
            'title' => '403',
            'text' => 'Twoja rola nie pozwala na tę czynność albo formularz wygasł. Wróć na stronę główną i spróbuj ponownie.',
            'back' => 'Wróć na stronę główną',
        ],
        'not_found' => [
            'page_title' => 'Nie znaleziono strony — {site.name}',
            'title' => '404',
            'text' => 'Taka strona nie istnieje.',
            'back' => 'Wróć na stronę główną',
        ],
        'server_error' => [
            'page_title' => 'Coś poszło nie tak — {site.name}',
            'title' => '500',
            'text' => 'Wystąpił błąd po naszej stronie. Spróbuj ponownie za chwilę.',
            'back' => 'Wróć na stronę główną',
        ],
    ],
];
