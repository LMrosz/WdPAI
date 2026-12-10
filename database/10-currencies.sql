-- VinoKeep: ceny w kilku walutach (Lab 14, funkcja dodatkowa).
--
-- Cena wina i degustacji nadal jest zapisana jednym polem w złotych (wines.price, tastings.price_per_person),
-- a inne waluty powstają przy wyświetlaniu: kwota w PLN * kurs. Skrypt dodaje:
--  * tabelę currencies: kod ISO, symbol i kurs względem PLN (ile jednostek waluty przypada na 1 zł);
--    kursy wpisuje się ręcznie (UPDATE currencies SET rate_per_pln = ... WHERE code = 'EUR'),
--    a wartości początkowe są demonstracyjne;
--  * w tabeli reservations migawkę z chwili rezerwacji: cenę za osobę w PLN, wybraną walutę i użyty kurs
--    oraz kolumnę total_amount (kwota w wybranej walucie, liczona przez bazę z tych trzech wartości).
--    Dzięki migawce późniejsza zmiana kursu albo ceny nie zmienia kwoty, którą gość zobaczył przy rezerwacji.
--
-- Przy pierwszym starcie z pustym wolumenem pg-data uruchamia się sam, po 01-09.
-- Na działającej bazie wykonaj go raz:
--   docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/10-currencies.sql
-- Skrypt można uruchomić ponownie bez szkody (IF NOT EXISTS, ON CONFLICT DO NOTHING).

CREATE TABLE IF NOT EXISTS currencies (
    code         CHAR(3)       PRIMARY KEY,
    symbol       VARCHAR(8)    NOT NULL,
    rate_per_pln NUMERIC(12, 6) NOT NULL,
    sort_order   SMALLINT      NOT NULL DEFAULT 0,
    updated_at   TIMESTAMPTZ   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT currencies_code_check CHECK (code ~ '^[A-Z]{3}$'),
    CONSTRAINT currencies_rate_check CHECK (rate_per_pln > 0),
    -- złoty jest walutą bazową: wszystkie ceny w bazie są w PLN, więc jego kurs to zawsze 1
    CONSTRAINT currencies_base_check CHECK (code <> 'PLN' OR rate_per_pln = 1)
);

-- kursy demonstracyjne (1 EUR ≈ 4,25 zł, 1 USD ≈ 3,64 zł); zmienia się je poleceniem UPDATE
INSERT INTO currencies (code, symbol, rate_per_pln, sort_order) VALUES
    ('PLN', 'zł', 1.000000, 1),
    ('EUR', '€',  0.235294, 2),
    ('USD', '$',  0.274725, 3)
ON CONFLICT (code) DO NOTHING;

-- migawka ceny w rezerwacji; kolumny są najpierw puste albo mają wartość domyślną, żeby dało się
-- uzupełnić istniejące rezerwacje (cena z degustacji, waluta PLN, kurs 1), a dopiero potem wymagać wartości
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS price_per_person_pln NUMERIC(10, 2);
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS currency_code CHAR(3) NOT NULL DEFAULT 'PLN';
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS rate_per_pln NUMERIC(12, 6) NOT NULL DEFAULT 1;

UPDATE reservations r
SET price_per_person_pln = t.price_per_person
FROM tasting_sessions s
JOIN tastings t ON t.id = s.tasting_id
WHERE s.id = r.session_id AND r.price_per_person_pln IS NULL;

ALTER TABLE reservations ALTER COLUMN price_per_person_pln SET NOT NULL;

-- waluta rezerwacji musi istnieć w słowniku; usunięcie waluty z rezerwacjami jest zablokowane (RESTRICT)
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'reservations_currency_code_fkey') THEN
        ALTER TABLE reservations
            ADD CONSTRAINT reservations_currency_code_fkey FOREIGN KEY (currency_code) REFERENCES currencies (code)
            ON DELETE RESTRICT ON UPDATE CASCADE;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'reservations_rate_check') THEN
        ALTER TABLE reservations ADD CONSTRAINT reservations_rate_check CHECK (rate_per_pln > 0);
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'reservations_price_check') THEN
        ALTER TABLE reservations ADD CONSTRAINT reservations_price_check CHECK (price_per_person_pln >= 0);
    END IF;
END
$$;

-- kwota w walucie rezerwacji: liczba miejsc * cena za osobę w PLN * kurs, zaokrąglona do groszy/centów
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS total_amount NUMERIC(12, 2)
    GENERATED ALWAYS AS (ROUND(seats * price_per_person_pln * rate_per_pln, 2)) STORED;
