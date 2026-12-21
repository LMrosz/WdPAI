-- VinoKeep: teksty serwisu edytowane w panelu administratora (/admin/content).
--
-- Domyślne teksty są w plikach config/content.php (polski) i config/content.en.php (angielski). Tabela site_texts
-- przechowuje tylko to, co administrator zmienił: jeden wiersz to jeden tekst (np. "home.title") w jednym języku.
-- Wartość jest w JSONB, bo część tekstów to listy (akapity historii, statystyki strony głównej, fakty o posiadłości).
-- Aplikacja nakłada te wiersze na teksty z plików (App\Service\SiteContent), a edytować pozwala tylko na klucze
-- z listy App\Service\ContentEditor::FIELDS. Usunięcie wierszy przywraca teksty domyślne.
--
-- updated_by wskazuje administratora, który zapisał zmianę; usunięcie jego konta nie usuwa tekstów (SET NULL).
--
-- Przy pierwszym starcie z pustym wolumenem pg-data uruchamia się sam, po 01-12.
-- Na działającej bazie wykonaj go raz:
--   docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/13-site-texts.sql
-- Skrypt można uruchomić ponownie bez szkody (IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS site_texts (
    text_key   VARCHAR(60) NOT NULL,
    locale     VARCHAR(5)  NOT NULL,
    value      JSONB       NOT NULL,
    updated_by BIGINT      NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT site_texts_pkey             PRIMARY KEY (text_key, locale),
    CONSTRAINT site_texts_key_check        CHECK (text_key ~ '^[a-z]+\.[a-z_]+$'),
    CONSTRAINT site_texts_locale_check     CHECK (locale ~ '^[a-z]{2}$'),
    CONSTRAINT site_texts_updated_by_fkey  FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
);
