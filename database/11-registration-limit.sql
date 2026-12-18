-- VinoKeep: limit rejestracji.
--
-- Skrypt dodaje tabelę registration_attempts: próby rejestracji, które przeszły walidację formularza.
-- Służy do dwóch ograniczeń (App\Service\RegistrationThrottle):
--   * z jednego adresu IP można spróbować założyć konto najwyżej kilka razy na godzinę (potem 429),
--   * na adres, który już ma konto, wiadomość "ktoś próbował założyć konto" idzie najwyżej raz na godzinę,
--     więc formularza nie da się użyć do zasypywania czyjejś skrzynki (notice_sent = wiadomość wysłana).
-- Tabela nie zawiera haseł ani ich skrótów.
--
-- Przy pierwszym starcie z pustym wolumenem pg-data uruchamia się sam, po 01-10.
-- Na działającej bazie wykonaj go raz:
--   docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/11-registration-limit.sql
-- Skrypt można uruchomić ponownie bez szkody (IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS registration_attempts (
    id BIGSERIAL PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    notice_sent BOOLEAN NOT NULL DEFAULT FALSE,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- limit na IP liczy ostatnie próby z jednego adresu, a limit wiadomości szuka ostatniej wysłanej na dany e-mail
CREATE INDEX IF NOT EXISTS registration_attempts_ip_idx ON registration_attempts (ip_address, attempted_at DESC);
CREATE INDEX IF NOT EXISTS registration_attempts_notice_idx ON registration_attempts (email, attempted_at DESC) WHERE notice_sent;
