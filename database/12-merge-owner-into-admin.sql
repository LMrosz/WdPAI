-- VinoKeep: połączenie roli właściciela winnicy z rolą administratora.
--
-- Właściciel (WINERY_OWNER) różnił się od administratora tylko tym, że zarządzał innymi administratorami.
-- Od tej wersji to uprawnienie ma każdy administrator (Role::permissions()), więc osobna rola nie jest potrzebna:
--   * konta z rolą WINERY_OWNER dostają rolę ADMIN (konto demonstracyjne wlasciciel@ zostaje drugim administratorem),
--   * znika indeks, który pozwalał na jednego właściciela (users_single_owner_idx),
--   * znika sama rola WINERY_OWNER z tabeli roles.
-- Administrator nie może zablokować, usunąć ani zdegradować własnego konta (UserAdminService), więc w systemie
-- zawsze zostaje co najmniej jeden administrator.
--
-- Przy pierwszym starcie z pustym wolumenem pg-data uruchamia się sam, po 01-11.
-- Na działającej bazie wykonaj go raz:
--   docker compose exec db psql -U app -d app -v ON_ERROR_STOP=1 -f /docker-entrypoint-initdb.d/12-merge-owner-into-admin.sql
-- Skrypt można uruchomić ponownie bez szkody (gdy roli już nie ma, nic nie zmienia).

BEGIN;

UPDATE users
SET role_id = (SELECT id FROM roles WHERE code = 'ADMIN'), updated_at = CURRENT_TIMESTAMP
WHERE role_id = (SELECT id FROM roles WHERE code = 'WINERY_OWNER');

DROP INDEX IF EXISTS users_single_owner_idx;

DELETE FROM roles WHERE code = 'WINERY_OWNER';

COMMIT;
