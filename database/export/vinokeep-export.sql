--
-- PostgreSQL database dump
--

\restrict QF8w5iBSMeyWfiCSWJz7TsB5zJVSXFcDiWDMDTwPlYo7FnGSgw8kWbjGDSz15yM

-- Dumped from database version 16.16 (Debian 16.16-1.pgdg13+1)
-- Dumped by pg_dump version 16.16 (Debian 16.16-1.pgdg13+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.wine_translations DROP CONSTRAINT IF EXISTS wine_translations_wine_fkey;
ALTER TABLE IF EXISTS ONLY public.wine_pairings DROP CONSTRAINT IF EXISTS wine_pairings_wine_id_fkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_role_id_fkey;
ALTER TABLE IF EXISTS ONLY public.tasting_wines DROP CONSTRAINT IF EXISTS tasting_wines_wine_id_fkey;
ALTER TABLE IF EXISTS ONLY public.tasting_wines DROP CONSTRAINT IF EXISTS tasting_wines_tasting_id_fkey;
ALTER TABLE IF EXISTS ONLY public.tasting_translations DROP CONSTRAINT IF EXISTS tasting_translations_tasting_fkey;
ALTER TABLE IF EXISTS ONLY public.tasting_sessions DROP CONSTRAINT IF EXISTS tasting_sessions_tasting_id_fkey;
ALTER TABLE IF EXISTS ONLY public.site_texts DROP CONSTRAINT IF EXISTS site_texts_updated_by_fkey;
ALTER TABLE IF EXISTS ONLY public.reservations DROP CONSTRAINT IF EXISTS reservations_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.reservations DROP CONSTRAINT IF EXISTS reservations_session_id_fkey;
ALTER TABLE IF EXISTS ONLY public.reservations DROP CONSTRAINT IF EXISTS reservations_currency_code_fkey;
CREATE OR REPLACE VIEW public.tasting_session_availability AS
SELECT
    NULL::bigint AS session_id,
    NULL::bigint AS tasting_id,
    NULL::character varying(100) AS tasting_name,
    NULL::timestamp with time zone AS starts_at,
    NULL::smallint AS seats_total,
    NULL::integer AS seats_booked,
    NULL::integer AS seats_free,
    NULL::integer AS max_seats;
DROP INDEX IF EXISTS public.wines_category_idx;
DROP INDEX IF EXISTS public.users_role_id_idx;
DROP INDEX IF EXISTS public.tasting_wines_wine_id_idx;
DROP INDEX IF EXISTS public.tasting_sessions_starts_at_idx;
DROP INDEX IF EXISTS public.reservations_user_created_idx;
DROP INDEX IF EXISTS public.reservations_session_confirmed_idx;
DROP INDEX IF EXISTS public.reservations_pending_reminder_idx;
DROP INDEX IF EXISTS public.registration_attempts_notice_idx;
DROP INDEX IF EXISTS public.registration_attempts_ip_idx;
DROP INDEX IF EXISTS public.failed_logins_ip_idx;
DROP INDEX IF EXISTS public.failed_logins_email_ip_idx;
ALTER TABLE IF EXISTS ONLY public.wines DROP CONSTRAINT IF EXISTS wines_pkey;
ALTER TABLE IF EXISTS ONLY public.wines DROP CONSTRAINT IF EXISTS wines_name_vintage_key;
ALTER TABLE IF EXISTS ONLY public.wine_translations DROP CONSTRAINT IF EXISTS wine_translations_pkey;
ALTER TABLE IF EXISTS ONLY public.wine_pairings DROP CONSTRAINT IF EXISTS wine_pairings_wine_order_key;
ALTER TABLE IF EXISTS ONLY public.wine_pairings DROP CONSTRAINT IF EXISTS wine_pairings_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_email_key;
ALTER TABLE IF EXISTS ONLY public.tastings DROP CONSTRAINT IF EXISTS tastings_pkey;
ALTER TABLE IF EXISTS ONLY public.tastings DROP CONSTRAINT IF EXISTS tastings_name_key;
ALTER TABLE IF EXISTS ONLY public.tasting_wines DROP CONSTRAINT IF EXISTS tasting_wines_pkey;
ALTER TABLE IF EXISTS ONLY public.tasting_translations DROP CONSTRAINT IF EXISTS tasting_translations_pkey;
ALTER TABLE IF EXISTS ONLY public.tasting_sessions DROP CONSTRAINT IF EXISTS tasting_sessions_term_key;
ALTER TABLE IF EXISTS ONLY public.tasting_sessions DROP CONSTRAINT IF EXISTS tasting_sessions_pkey;
ALTER TABLE IF EXISTS ONLY public.site_texts DROP CONSTRAINT IF EXISTS site_texts_pkey;
ALTER TABLE IF EXISTS ONLY public.roles DROP CONSTRAINT IF EXISTS roles_pkey;
ALTER TABLE IF EXISTS ONLY public.roles DROP CONSTRAINT IF EXISTS roles_code_key;
ALTER TABLE IF EXISTS ONLY public.reservations DROP CONSTRAINT IF EXISTS reservations_user_session_key;
ALTER TABLE IF EXISTS ONLY public.reservations DROP CONSTRAINT IF EXISTS reservations_pkey;
ALTER TABLE IF EXISTS ONLY public.registration_attempts DROP CONSTRAINT IF EXISTS registration_attempts_pkey;
ALTER TABLE IF EXISTS ONLY public.failed_logins DROP CONSTRAINT IF EXISTS failed_logins_pkey;
ALTER TABLE IF EXISTS ONLY public.currencies DROP CONSTRAINT IF EXISTS currencies_pkey;
ALTER TABLE IF EXISTS public.registration_attempts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.failed_logins ALTER COLUMN id DROP DEFAULT;
DROP TABLE IF EXISTS public.wines;
DROP TABLE IF EXISTS public.wine_translations;
DROP TABLE IF EXISTS public.wine_pairings;
DROP TABLE IF EXISTS public.users;
DROP TABLE IF EXISTS public.tastings;
DROP TABLE IF EXISTS public.tasting_wines;
DROP TABLE IF EXISTS public.tasting_translations;
DROP TABLE IF EXISTS public.tasting_sessions;
DROP VIEW IF EXISTS public.tasting_session_availability;
DROP TABLE IF EXISTS public.site_texts;
DROP TABLE IF EXISTS public.roles;
DROP TABLE IF EXISTS public.reservations;
DROP SEQUENCE IF EXISTS public.registration_attempts_id_seq;
DROP TABLE IF EXISTS public.registration_attempts;
DROP SEQUENCE IF EXISTS public.failed_logins_id_seq;
DROP TABLE IF EXISTS public.failed_logins;
DROP TABLE IF EXISTS public.currencies;
SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: currencies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.currencies (
    code character(3) NOT NULL,
    symbol character varying(8) NOT NULL,
    rate_per_pln numeric(12,6) NOT NULL,
    sort_order smallint DEFAULT 0 NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT currencies_base_check CHECK (((code <> 'PLN'::bpchar) OR (rate_per_pln = (1)::numeric))),
    CONSTRAINT currencies_code_check CHECK ((code ~ '^[A-Z]{3}$'::text)),
    CONSTRAINT currencies_rate_check CHECK ((rate_per_pln > (0)::numeric))
);


--
-- Name: failed_logins; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_logins (
    id bigint NOT NULL,
    email character varying(254) NOT NULL,
    ip_address character varying(45) NOT NULL,
    reason character varying(30) NOT NULL,
    user_agent character varying(255),
    attempted_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT failed_logins_reason_check CHECK (((reason)::text = ANY ((ARRAY['invalid_credentials'::character varying, 'account_blocked'::character varying])::text[])))
);


--
-- Name: failed_logins_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_logins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_logins_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_logins_id_seq OWNED BY public.failed_logins.id;


--
-- Name: registration_attempts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.registration_attempts (
    id bigint NOT NULL,
    email character varying(254) NOT NULL,
    ip_address character varying(45) NOT NULL,
    notice_sent boolean DEFAULT false NOT NULL,
    attempted_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: registration_attempts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.registration_attempts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: registration_attempts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.registration_attempts_id_seq OWNED BY public.registration_attempts.id;


--
-- Name: reservations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservations (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    session_id bigint NOT NULL,
    seats smallint NOT NULL,
    status character varying(20) DEFAULT 'confirmed'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    reminder_sent_at timestamp with time zone,
    price_per_person_pln numeric(10,2) NOT NULL,
    currency_code character(3) DEFAULT 'PLN'::bpchar NOT NULL,
    rate_per_pln numeric(12,6) DEFAULT 1 NOT NULL,
    total_amount numeric(12,2) GENERATED ALWAYS AS (round((((seats)::numeric * price_per_person_pln) * rate_per_pln), 2)) STORED,
    CONSTRAINT reservations_price_check CHECK ((price_per_person_pln >= (0)::numeric)),
    CONSTRAINT reservations_rate_check CHECK ((rate_per_pln > (0)::numeric)),
    CONSTRAINT reservations_seats_check CHECK (((seats >= 1) AND (seats <= 12))),
    CONSTRAINT reservations_status_check CHECK (((status)::text = ANY ((ARRAY['confirmed'::character varying, 'cancelled'::character varying])::text[])))
);


--
-- Name: reservations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.reservations ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.reservations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id smallint NOT NULL,
    code character varying(30) NOT NULL,
    name character varying(60) NOT NULL,
    CONSTRAINT roles_code_check CHECK (((code)::text ~ '^[A-Z][A-Z_]*$'::text))
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.roles ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: site_texts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.site_texts (
    text_key character varying(60) NOT NULL,
    locale character varying(5) NOT NULL,
    value jsonb NOT NULL,
    updated_by bigint,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT site_texts_key_check CHECK (((text_key)::text ~ '^[a-z]+\.[a-z_]+$'::text)),
    CONSTRAINT site_texts_locale_check CHECK (((locale)::text ~ '^[a-z]{2}$'::text))
);


--
-- Name: tasting_session_availability; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.tasting_session_availability AS
SELECT
    NULL::bigint AS session_id,
    NULL::bigint AS tasting_id,
    NULL::character varying(100) AS tasting_name,
    NULL::timestamp with time zone AS starts_at,
    NULL::smallint AS seats_total,
    NULL::integer AS seats_booked,
    NULL::integer AS seats_free,
    NULL::integer AS max_seats;


--
-- Name: tasting_sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tasting_sessions (
    id bigint NOT NULL,
    tasting_id bigint NOT NULL,
    starts_at timestamp with time zone NOT NULL,
    seats_total smallint NOT NULL,
    CONSTRAINT tasting_sessions_seats_check CHECK ((seats_total > 0))
);


--
-- Name: tasting_sessions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.tasting_sessions ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.tasting_sessions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: tasting_translations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tasting_translations (
    tasting_id bigint NOT NULL,
    locale character varying(5) NOT NULL,
    name character varying(100),
    badge character varying(40),
    description text,
    CONSTRAINT tasting_translations_locale_check CHECK (((locale)::text ~ '^[a-z]{2}$'::text))
);


--
-- Name: tasting_wines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tasting_wines (
    tasting_id bigint NOT NULL,
    wine_id bigint NOT NULL
);


--
-- Name: tastings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tastings (
    id bigint NOT NULL,
    name character varying(100) NOT NULL,
    badge character varying(40),
    description text NOT NULL,
    duration_minutes smallint NOT NULL,
    max_group_size smallint NOT NULL,
    price_per_person numeric(8,2) NOT NULL,
    CONSTRAINT tastings_duration_check CHECK ((duration_minutes > 0)),
    CONSTRAINT tastings_max_group_size_check CHECK ((max_group_size > 0)),
    CONSTRAINT tastings_price_check CHECK ((price_per_person >= (0)::numeric))
);


--
-- Name: tastings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.tastings ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.tastings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    email character varying(254) NOT NULL,
    password_hash character varying(255) NOT NULL,
    display_name character varying(100),
    role_id smallint NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    is_blocked boolean DEFAULT false NOT NULL,
    locale character varying(5) DEFAULT 'pl'::character varying NOT NULL,
    CONSTRAINT users_email_check CHECK ((((email)::text = lower((email)::text)) AND (POSITION(('@'::text) IN (email)) > 1))),
    CONSTRAINT users_locale_check CHECK (((locale)::text ~ '^[a-z]{2}$'::text))
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.users ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: wine_pairings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.wine_pairings (
    id bigint NOT NULL,
    wine_id bigint NOT NULL,
    sort_order smallint NOT NULL,
    dish character varying(150) NOT NULL,
    CONSTRAINT wine_pairings_sort_order_check CHECK ((sort_order > 0))
);


--
-- Name: wine_pairings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.wine_pairings ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.wine_pairings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: wine_translations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.wine_translations (
    wine_id bigint NOT NULL,
    locale character varying(5) NOT NULL,
    name character varying(150),
    type character varying(60),
    grape character varying(80),
    award character varying(100),
    notes text,
    story text,
    aroma text,
    palate text,
    finish text,
    serving character varying(150),
    cellaring character varying(200),
    pairings character varying(150)[],
    CONSTRAINT wine_translations_locale_check CHECK (((locale)::text ~ '^[a-z]{2}$'::text))
);


--
-- Name: wines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.wines (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    category character varying(20) NOT NULL,
    type character varying(60) NOT NULL,
    grape character varying(80),
    vintage smallint,
    abv numeric(4,1),
    award character varying(100),
    notes text NOT NULL,
    story text,
    aroma text,
    palate text,
    finish text,
    serving character varying(150),
    cellaring character varying(200),
    price numeric(8,2) NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    image_path character varying(255),
    CONSTRAINT wines_abv_check CHECK (((abv >= (0)::numeric) AND (abv <= (25)::numeric))),
    CONSTRAINT wines_category_check CHECK (((category)::text = ANY ((ARRAY['red'::character varying, 'white'::character varying, 'rose'::character varying, 'sparkling'::character varying])::text[]))),
    CONSTRAINT wines_image_path_check CHECK (((image_path IS NULL) OR ((image_path)::text ~ '^uploads/wines/[0-9a-f]{32}\.(jpg|png)$'::text))),
    CONSTRAINT wines_price_check CHECK ((price >= (0)::numeric)),
    CONSTRAINT wines_vintage_check CHECK (((vintage >= 1900) AND (vintage <= 2100)))
);


--
-- Name: wines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.wines ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.wines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: failed_logins id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_logins ALTER COLUMN id SET DEFAULT nextval('public.failed_logins_id_seq'::regclass);


--
-- Name: registration_attempts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registration_attempts ALTER COLUMN id SET DEFAULT nextval('public.registration_attempts_id_seq'::regclass);


--
-- Data for Name: currencies; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.currencies VALUES ('PLN', 'zł', 1.000000, 1, '2026-12-19 16:46:07.28232+00');
INSERT INTO public.currencies VALUES ('EUR', '€', 0.235294, 2, '2026-12-19 16:46:07.28232+00');
INSERT INTO public.currencies VALUES ('USD', '$', 0.274725, 3, '2026-12-19 16:46:07.28232+00');


--
-- Data for Name: failed_logins; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: registration_attempts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: reservations; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.reservations OVERRIDING SYSTEM VALUE VALUES (1, 1, 1, 2, 'confirmed', '2026-12-19 16:46:07.096798+00', '2026-12-19 16:46:07.096798+00', NULL, 90.00, 'PLN', 1.000000, DEFAULT);
INSERT INTO public.reservations OVERRIDING SYSTEM VALUE VALUES (2, 1, 4, 4, 'cancelled', '2026-12-19 16:46:07.096798+00', '2026-12-19 16:46:07.096798+00', NULL, 260.00, 'PLN', 1.000000, DEFAULT);


--
-- Data for Name: roles; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.roles OVERRIDING SYSTEM VALUE VALUES (1, 'GUEST', 'Gość');
INSERT INTO public.roles OVERRIDING SYSTEM VALUE VALUES (2, 'CELLAR_MASTER', 'Piwniczy');
INSERT INTO public.roles OVERRIDING SYSTEM VALUE VALUES (4, 'ADMIN', 'Administrator');


--
-- Data for Name: site_texts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: tasting_sessions; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (1, 1, '2026-12-05 13:00:00+00', 8);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (2, 1, '2026-12-12 13:00:00+00', 8);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (3, 2, '2026-12-06 10:00:00+00', 6);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (4, 3, '2026-12-13 17:30:00+00', 12);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (5, 1, '2026-12-19 13:00:00+00', 8);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (6, 2, '2026-12-19 10:00:00+00', 6);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (7, 3, '2026-12-19 17:30:00+00', 12);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (8, 1, '2026-12-26 13:00:00+00', 8);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (9, 2, '2026-12-26 10:00:00+00', 6);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (10, 3, '2026-12-26 17:30:00+00', 12);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (11, 1, '2027-01-02 13:00:00+00', 8);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (12, 2, '2027-01-02 10:00:00+00', 6);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (13, 3, '2027-01-02 17:30:00+00', 12);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (14, 1, '2027-01-09 13:00:00+00', 8);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (15, 2, '2027-01-09 10:00:00+00', 6);
INSERT INTO public.tasting_sessions OVERRIDING SYSTEM VALUE VALUES (16, 3, '2027-01-09 17:30:00+00', 12);


--
-- Data for Name: tasting_translations; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.tasting_translations VALUES (1, 'en', 'Classic tasting', 'To start', 'Three wines from the current vintages, served with bread and local cheeses.');
INSERT INTO public.tasting_translations VALUES (2, 'en', 'Sepremento tasting', 'Flagship', 'A vertical tasting of the estate''s flagship wine with a short walk among the vines.');
INSERT INTO public.tasting_translations VALUES (3, 'en', 'Dinner at the vineyard', NULL, 'Dinner at a long table, where every course is paired with a wine from our cellar.');


--
-- Data for Name: tasting_wines; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.tasting_wines VALUES (1, 5);
INSERT INTO public.tasting_wines VALUES (1, 6);
INSERT INTO public.tasting_wines VALUES (1, 8);
INSERT INTO public.tasting_wines VALUES (2, 1);
INSERT INTO public.tasting_wines VALUES (3, 1);
INSERT INTO public.tasting_wines VALUES (3, 5);
INSERT INTO public.tasting_wines VALUES (3, 7);
INSERT INTO public.tasting_wines VALUES (3, 9);


--
-- Data for Name: tastings; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.tastings OVERRIDING SYSTEM VALUE VALUES (1, 'Degustacja klasyczna', 'Na początek', 'Trzy wina z bieżących roczników, podane z pieczywem i serami z okolicy.', 90, 8, 90.00);
INSERT INTO public.tastings OVERRIDING SYSTEM VALUE VALUES (2, 'Degustacja Sepremento', 'Flagowa', 'Pionowa degustacja flagowego wina posiadłości z krótkim spacerem między krzewami.', 120, 6, 150.00);
INSERT INTO public.tastings OVERRIDING SYSTEM VALUE VALUES (3, 'Kolacja w winnicy', NULL, 'Kolacja przy długim stole, do której każde danie ma dobrane wino z naszej piwnicy.', 180, 12, 260.00);


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.users OVERRIDING SYSTEM VALUE VALUES (1, 'gosc@corvo-bianco.example', '$2y$10$EuHfB8/zDyYoEh5tTBmlVev8w8rcz9Cg3Cf.nf0ZqdUpYlASrS7Nq', 'Demo Gość', 1, '2026-12-19 16:46:07.089142+00', '2026-12-19 16:46:07.089142+00', false, 'pl');
INSERT INTO public.users OVERRIDING SYSTEM VALUE VALUES (2, 'piwniczy@corvo-bianco.example', '$2y$10$EuHfB8/zDyYoEh5tTBmlVev8w8rcz9Cg3Cf.nf0ZqdUpYlASrS7Nq', 'Demo Piwniczy', 2, '2026-12-19 16:46:07.089142+00', '2026-12-19 16:46:07.089142+00', false, 'pl');
INSERT INTO public.users OVERRIDING SYSTEM VALUE VALUES (4, 'admin@corvo-bianco.example', '$2y$10$EuHfB8/zDyYoEh5tTBmlVev8w8rcz9Cg3Cf.nf0ZqdUpYlASrS7Nq', 'Demo Administrator', 4, '2026-12-19 16:46:07.125045+00', '2026-12-19 16:46:07.125045+00', false, 'pl');
INSERT INTO public.users OVERRIDING SYSTEM VALUE VALUES (3, 'wlasciciel@corvo-bianco.example', '$2y$10$EuHfB8/zDyYoEh5tTBmlVev8w8rcz9Cg3Cf.nf0ZqdUpYlASrS7Nq', 'Demo Właściciel', 4, '2026-12-19 16:46:07.089142+00', '2026-12-19 16:46:07.34125+00', false, 'pl');


--
-- Data for Name: wine_pairings; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (1, 1, 1, 'Dziczyzna i pieczona jagnięcina');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (2, 1, 2, 'Dojrzewające sery twarde');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (3, 1, 3, 'Duszone mięsa w sosie winnym');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (4, 2, 1, 'Ryby i owoce morza');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (5, 2, 2, 'Sałatki z kozim serem');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (6, 2, 3, 'Lekkie dania z kurczaka');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (7, 3, 1, 'Grillowana wołowina');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (8, 3, 2, 'Dziczyzna');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (9, 3, 3, 'Dojrzałe sery');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (10, 4, 1, 'Pieczona wołowina');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (11, 4, 2, 'Potrawy z grzybami');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (12, 4, 3, 'Długo dojrzewające sery');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (13, 5, 1, 'Homar i przegrzebki');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (14, 5, 2, 'Kurczak w kremowym sosie');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (15, 5, 3, 'Miękkie sery typu brie');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (16, 6, 1, 'Kaczka z sosem wiśniowym');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (17, 6, 2, 'Risotto z truflami');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (18, 6, 3, 'Pieczone grzyby');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (19, 7, 1, 'Foie gras');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (20, 7, 2, 'Ciasta owocowe');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (21, 7, 3, 'Sery z niebieską pleśnią');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (22, 8, 1, 'Sałatki z owocami morza');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (23, 8, 2, 'Grillowane warzywa');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (24, 8, 3, 'Lekkie przystawki');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (25, 9, 1, 'Ostrygi i owoce morza');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (26, 9, 2, 'Przystawki na uroczystości');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (27, 9, 3, 'Smażone ryby');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (28, 10, 1, 'Pieczona wieprzowina');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (29, 10, 2, 'Makaron z sosem mięsnym');
INSERT INTO public.wine_pairings OVERRIDING SYSTEM VALUE VALUES (30, 10, 3, 'Sery półtwarde');


--
-- Data for Name: wine_translations; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.wine_translations VALUES (1, 'en', NULL, 'Dry red', NULL, 'The estate''s flagship wine', 'A traditional wine tied directly to the Corvo Bianco estate. Made from the carvanere grape, with distinct notes of blackberries, cherries, plums and cinnamon.', 'Sepremento is the wine that bears the name of the estate and reaches the cellar in small, hand-numbered batches. Carvanere, a rare grape of Toussaint, gives it depth and character, while long ageing in oak barrels lends a round, velvety structure.', 'Ripe blackberries, cherry and plum with a touch of cinnamon.', 'Juicy and full, with soft tannins and a note of warming spice.', 'Long and warm, with a taste of dark fruit.', '16–18 °C, best after half an hour in a decanter', 'Ages well for 8–10 years from the vintage.', '{"Game and roast lamb","Mature hard cheeses","Braised meats in wine sauce"}');
INSERT INTO public.wine_translations VALUES (2, 'en', 'White Wolf', 'Dry white', NULL, NULL, 'White Wolf. A fresh, crisp wine with a clean, dry finish.', 'White Wolf is a wine for any time of day: fresh, crisp and clean. It is made from fruit picked early in the morning, and fermentation at a low temperature keeps its light, fruity character.', 'Green apple, citrus and white flowers.', 'Crisp and dry, with lively acidity and a mineral backdrop.', 'Clean and refreshing, with a citrus note.', '8–10 °C', 'Best young, within 2–3 years of the vintage.', '{"Fish and seafood","Goat cheese salads","Light chicken dishes"}');
INSERT INTO public.wine_translations VALUES (3, 'en', 'Butcher of Blaviken', 'Dry red', NULL, NULL, 'Butcher of Blaviken. A strong, dark wine with a decisive, dry character.', 'Butcher of Blaviken is a dark, decisive wine for those who like a distinct character. Long maceration gives it an intense color and a powerful structure.', 'Blackcurrant, leather and smoke, with a hint of pepper.', 'Full and strong, with pronounced tannins and a dry character.', 'Long, slightly peppery.', '17–19 °C', 'Matures for 5–7 years from the vintage.', '{"Grilled beef",Game,"Mature cheeses"}');
INSERT INTO public.wine_translations VALUES (4, 'en', 'Geralt of Rivia', 'Dry red', NULL, NULL, 'Geralt of Rivia. A mature red wine with a deep flavor and a long aftertaste.', 'Geralt of Rivia is a mature red wine with a deep flavor. It ages for a long time, so it is balanced, and its aftertaste lingers long after the last sip.', 'Cherry, dried plum, vanilla and oak notes.', 'Deep and smooth, with well-integrated tannins.', 'Very long, with notes of vanilla and spice.', '16–18 °C', 'Matures for 6–8 years from the vintage.', '{"Roast beef","Mushroom dishes","Long-aged cheeses"}');
INSERT INTO public.wine_translations VALUES (5, 'en', NULL, 'Dry white', NULL, 'Gold medal', 'Warm brioche, flint and lemon zest, with the salty purity of limestone soil.', 'The grapes for Reserve Chardonnay grow on the limestone slopes of the vineyard. Part of the wine matures in barrels, which gives it a creamy texture while keeping its acidity and minerality.', 'Warm brioche, flint and lemon zest.', 'Creamy yet fresh, with a salty minerality.', 'Long, clean, citrusy.', '10–12 °C', 'Ages well for 4–6 years.', '{"Lobster and scallops","Chicken in cream sauce","Soft brie-style cheeses"}');
INSERT INTO public.wine_translations VALUES (6, 'en', NULL, 'Dry red', NULL, '97 points', 'Wild black cherry, truffle and a velvety finish after ageing in an oak barrel.', 'Grand Cru Pinot Noir is made from the best grapes from the oldest vines. It matures in an oak barrel, which gives it a velvety finish and elegant complexity.', 'Wild black cherry, truffle and forest floor.', 'Silky and elegant, with delicate tannins.', 'Long and velvety, with a touch of oak.', '15–17 °C', 'Matures for 8–12 years from the vintage.', '{"Duck with cherry sauce","Truffle risotto","Roasted mushrooms"}');
INSERT INTO public.wine_translations VALUES (7, 'en', NULL, 'Sweet white', NULL, '94 points', 'Candied bergamot, acacia honey and saffron, balanced by crystalline acidity.', 'Late Harvest Riesling is made from fruit picked late, when it is very ripe and sweet. High acidity balances the sweetness, so the wine stays light.', 'Candied bergamot, acacia honey and saffron.', 'Sweet yet crisp, with crystalline acidity.', 'Long and honeyed.', '6–8 °C', 'Can age for 10 years or more.', '{"Foie gras","Fruit tarts","Blue cheeses"}');
INSERT INTO public.wine_translations VALUES (8, 'en', NULL, 'Dry rosé', NULL, NULL, 'Strawberry, grapefruit and fresh herbs; a light wine for a warm afternoon in the garden.', 'Rosé de Toussaint is a light wine for a warm afternoon in the garden. Brief contact of the must with the skins gives it a delicate pink color and a fresh character.', 'Strawberry, grapefruit and fresh herbs.', 'Light, crisp and dry.', 'Short, fruity and clean.', '8–10 °C', 'Best within 2 years of the vintage.', '{"Seafood salads","Grilled vegetables","Light appetizers"}');
INSERT INTO public.wine_translations VALUES (9, 'en', NULL, 'Sparkling brut', NULL, 'Silver medal', 'Fine bubbles, green apple and a crisp bread crust from long ageing.', 'Cuvée Brut rests on its lees for a long time, which gives it fine, lasting bubbles and the taste of freshly baked bread. It suits festive occasions well.', 'Green apple, bread crust and notes of almond.', 'Dry, with fine bubbles and lively acidity.', 'Clean, crisp and long.', '6–8 °C, in a narrow glass', 'Ages well for 3–5 years.', '{"Oysters and seafood","Appetizers for celebrations","Fried fish"}');
INSERT INTO public.wine_translations VALUES (10, 'en', NULL, 'Dry red', NULL, NULL, 'Plum, blackcurrant and cocoa notes; soft tannins, good for longer ageing.', 'Cellar Master Merlot is the wine the cellar master chose as the best for longer ageing. It is soft and round, yet has enough structure to mature for years.', 'Plum, blackcurrant and cocoa.', 'Round and juicy, with soft tannins.', 'Medium length, chocolatey.', '16–18 °C', 'Matures for 6–8 years from the vintage.', '{"Roast pork","Pasta with meat sauce","Semi-hard cheeses"}');


--
-- Data for Name: wines; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (1, 'Sepremento', 'red', 'Czerwone wytrawne', 'Carvanere', NULL, NULL, 'Flagowe wino posiadłości', 'Tradycyjne wino przypisane bezpośrednio do posiadłości Corvo Bianco. Ze szczepu carvanere, o wyrazistych nutach jeżyn, wiśni, śliwek i cynamonu.', 'Sepremento to wino, które nosi nazwę posiadłości i trafia do piwnicy w niewielkich, ręcznie numerowanych partiach. Carvanere, rzadki szczep Toussaint, daje mu głębię i charakter, a długie dojrzewanie w dębowych beczkach nadaje okrągłą, aksamitną strukturę.', 'Dojrzałe jeżyny, wiśnia i śliwka z dodatkiem cynamonu.', 'Soczysty, pełny, z miękkimi taninami i nutą przypraw korzennych.', 'Długi, ciepły, z posmakiem czarnych owoców.', '16–18 °C, najlepiej po pół godzinie w karafce', 'Dobrze się starzeje przez 8–10 lat od rocznika.', 165.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (2, 'Biały Wilk', 'white', 'Białe wytrawne', NULL, NULL, NULL, NULL, 'White Wolf. Świeże, rześkie wino o czystym, wytrawnym finiszu.', 'Biały Wilk to wino na każdą porę dnia: świeże, rześkie i czyste. Powstaje z owoców zbieranych wcześnie rano, a fermentacja w niskiej temperaturze zachowuje jego lekki, owocowy charakter.', 'Zielone jabłko, cytrusy i białe kwiaty.', 'Rześki, wytrawny, z żywą kwasowością i mineralnym tłem.', 'Czysty, orzeźwiający, z cytrusową nutą.', '8–10 °C', 'Najlepsze młode, w ciągu 2–3 lat od rocznika.', 110.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (3, 'Rzeźnik z Blaviken', 'red', 'Czerwone wytrawne', NULL, NULL, NULL, NULL, 'Butcher of Blaviken. Mocne, ciemne wino o zdecydowanym, wytrawnym charakterze.', 'Rzeźnik z Blaviken to ciemne, zdecydowane wino dla tych, którzy lubią wyrazisty charakter. Długa maceracja nadaje mu intensywną barwę i mocną strukturę.', 'Czarna porzeczka, skóra i dym, z nutą pieprzu.', 'Pełny, mocny, z wyraźnymi taninami i wytrawnym charakterem.', 'Długi, lekko pieprzny.', '17–19 °C', 'Dojrzewa 5–7 lat od rocznika.', 105.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (4, 'Geralt z Rivii', 'red', 'Czerwone wytrawne', NULL, NULL, NULL, NULL, 'Geralt of Rivia. Dojrzałe czerwone wino o głębokim smaku i długim posmaku.', 'Geralt z Rivii to dojrzałe czerwone wino o głębokim smaku. Leżakuje długo, dzięki czemu jest zrównoważone, a jego posmak zostaje na długo po ostatnim łyku.', 'Wiśnia, suszona śliwka, wanilia i nuty dębu.', 'Głęboki, gładki, z dobrze ułożonymi taninami.', 'Bardzo długi, z nutą wanilii i przypraw.', '16–18 °C', 'Dojrzewa 6–8 lat od rocznika.', 120.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (5, 'Reserve Chardonnay', 'white', 'Białe wytrawne', NULL, 2021, 12.8, 'Złoty medal', 'Ciepła brioszka, krzemień i skórka cytryny, z solną czystością wapiennej gleby.', 'Winogrona na Reserve Chardonnay rosną na wapiennych zboczach winnicy. Część wina dojrzewa w beczkach, dzięki czemu zyskuje kremową fakturę, a kwasowość i mineralność zostają zachowane.', 'Ciepła brioszka, krzemień i skórka cytryny.', 'Kremowy, a zarazem świeży, z solną mineralnością.', 'Długi, czysty, cytrusowy.', '10–12 °C', 'Dobrze się starzeje przez 4–6 lat.', 98.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (6, 'Grand Cru Pinot Noir', 'red', 'Czerwone wytrawne', NULL, 2020, 13.5, '97 pkt', 'Dzika czarna wiśnia, trufla i aksamitny finisz po dojrzewaniu w dębowej beczce.', 'Grand Cru Pinot Noir powstaje z najlepszych winogron z najstarszych krzewów. Dojrzewa w dębowej beczce, co nadaje mu aksamitny finisz i elegancką złożoność.', 'Dzika czarna wiśnia, trufla i leśne runo.', 'Jedwabisty, elegancki, z delikatnymi taninami.', 'Długi, aksamitny, z nutą dębu.', '15–17 °C', 'Dojrzewa 8–12 lat od rocznika.', 145.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (7, 'Late Harvest Riesling', 'white', 'Białe słodkie', NULL, 2021, 8.5, '94 pkt', 'Kandyzowana bergamotka, miód akacjowy i szafran, równoważone krystaliczną kwasowością.', 'Late Harvest Riesling powstaje z owoców zbieranych późno, gdy są już bardzo dojrzałe i słodkie. Wysoka kwasowość równoważy słodycz, więc wino pozostaje lekkie.', 'Kandyzowana bergamotka, miód akacjowy i szafran.', 'Słodki, ale rześki, z krystaliczną kwasowością.', 'Długi, miodowy.', '6–8 °C', 'Może leżakować 10 lat i dłużej.', 112.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (8, 'Rosé de Toussaint', 'rose', 'Różowe wytrawne', NULL, 2023, 12.0, NULL, 'Truskawka, grejpfrut i świeże zioła; lekkie wino na ciepłe popołudnie w ogrodzie.', 'Rosé de Toussaint to lekkie wino na ciepłe popołudnie w ogrodzie. Krótki kontakt moszczu ze skórkami nadaje mu delikatną różową barwę i świeży charakter.', 'Truskawka, grejpfrut i świeże zioła.', 'Lekki, rześki, wytrawny.', 'Krótki, owocowy i czysty.', '8–10 °C', 'Najlepsze w ciągu 2 lat od rocznika.', 72.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (9, 'Cuvée Brut', 'sparkling', 'Musujące brut', NULL, 2019, 12.5, 'Srebrny medal', 'Drobna perlistość, zielone jabłko i chrupiąca skórka chleba z długiego leżakowania.', 'Cuvée Brut długo leży na osadzie, co daje mu drobną, trwałą perlistość i smak świeżo upieczonego chleba. Dobrze sprawdza się na uroczyste okazje.', 'Zielone jabłko, skórka chleba i nuty migdałów.', 'Wytrawne, z drobną perlistością i żywą kwasowością.', 'Czysty, chrupiący, długi.', '6–8 °C, w wąskim kieliszku', 'Dobrze się starzeje przez 3–5 lat.', 128.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);
INSERT INTO public.wines OVERRIDING SYSTEM VALUE VALUES (10, 'Cellar Master Merlot', 'red', 'Czerwone wytrawne', NULL, 2020, 13.8, NULL, 'Śliwka, czarna porzeczka i nuty kakao; miękkie taniny, dobre do dłuższego leżakowania.', 'Cellar Master Merlot to wino wybrane przez piwniczego jako najlepsze do dłuższego leżakowania. Jest miękkie i okrągłe, a ma dość struktury, by dojrzewać latami.', 'Śliwka, czarna porzeczka i kakao.', 'Okrągły i soczysty, z miękkimi taninami.', 'Średnio długi, czekoladowy.', '16–18 °C', 'Dojrzewa 6–8 lat od rocznika.', 89.00, '2026-12-19 16:46:07.091094+00', '2026-12-19 16:46:07.091094+00', NULL);


--
-- Name: failed_logins_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.failed_logins_id_seq', 1, false);


--
-- Name: registration_attempts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.registration_attempts_id_seq', 1, false);


--
-- Name: reservations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reservations_id_seq', 2, true);


--
-- Name: roles_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.roles_id_seq', 4, true);


--
-- Name: tasting_sessions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.tasting_sessions_id_seq', 16, true);


--
-- Name: tastings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.tastings_id_seq', 3, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 4, true);


--
-- Name: wine_pairings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.wine_pairings_id_seq', 30, true);


--
-- Name: wines_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.wines_id_seq', 10, true);


--
-- Name: currencies currencies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.currencies
    ADD CONSTRAINT currencies_pkey PRIMARY KEY (code);


--
-- Name: failed_logins failed_logins_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_logins
    ADD CONSTRAINT failed_logins_pkey PRIMARY KEY (id);


--
-- Name: registration_attempts registration_attempts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.registration_attempts
    ADD CONSTRAINT registration_attempts_pkey PRIMARY KEY (id);


--
-- Name: reservations reservations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_pkey PRIMARY KEY (id);


--
-- Name: reservations reservations_user_session_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_user_session_key UNIQUE (user_id, session_id);


--
-- Name: roles roles_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_code_key UNIQUE (code);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: site_texts site_texts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.site_texts
    ADD CONSTRAINT site_texts_pkey PRIMARY KEY (text_key, locale);


--
-- Name: tasting_sessions tasting_sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_sessions
    ADD CONSTRAINT tasting_sessions_pkey PRIMARY KEY (id);


--
-- Name: tasting_sessions tasting_sessions_term_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_sessions
    ADD CONSTRAINT tasting_sessions_term_key UNIQUE (tasting_id, starts_at);


--
-- Name: tasting_translations tasting_translations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_translations
    ADD CONSTRAINT tasting_translations_pkey PRIMARY KEY (tasting_id, locale);


--
-- Name: tasting_wines tasting_wines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_wines
    ADD CONSTRAINT tasting_wines_pkey PRIMARY KEY (tasting_id, wine_id);


--
-- Name: tastings tastings_name_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tastings
    ADD CONSTRAINT tastings_name_key UNIQUE (name);


--
-- Name: tastings tastings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tastings
    ADD CONSTRAINT tastings_pkey PRIMARY KEY (id);


--
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: wine_pairings wine_pairings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wine_pairings
    ADD CONSTRAINT wine_pairings_pkey PRIMARY KEY (id);


--
-- Name: wine_pairings wine_pairings_wine_order_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wine_pairings
    ADD CONSTRAINT wine_pairings_wine_order_key UNIQUE (wine_id, sort_order);


--
-- Name: wine_translations wine_translations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wine_translations
    ADD CONSTRAINT wine_translations_pkey PRIMARY KEY (wine_id, locale);


--
-- Name: wines wines_name_vintage_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wines
    ADD CONSTRAINT wines_name_vintage_key UNIQUE NULLS NOT DISTINCT (name, vintage);


--
-- Name: wines wines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wines
    ADD CONSTRAINT wines_pkey PRIMARY KEY (id);


--
-- Name: failed_logins_email_ip_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_logins_email_ip_idx ON public.failed_logins USING btree (email, ip_address, attempted_at DESC);


--
-- Name: failed_logins_ip_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_logins_ip_idx ON public.failed_logins USING btree (ip_address, attempted_at DESC);


--
-- Name: registration_attempts_ip_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX registration_attempts_ip_idx ON public.registration_attempts USING btree (ip_address, attempted_at DESC);


--
-- Name: registration_attempts_notice_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX registration_attempts_notice_idx ON public.registration_attempts USING btree (email, attempted_at DESC) WHERE notice_sent;


--
-- Name: reservations_pending_reminder_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_pending_reminder_idx ON public.reservations USING btree (session_id) WHERE (((status)::text = 'confirmed'::text) AND (reminder_sent_at IS NULL));


--
-- Name: reservations_session_confirmed_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_session_confirmed_idx ON public.reservations USING btree (session_id) WHERE ((status)::text = 'confirmed'::text);


--
-- Name: reservations_user_created_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_user_created_idx ON public.reservations USING btree (user_id, created_at DESC);


--
-- Name: tasting_sessions_starts_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tasting_sessions_starts_at_idx ON public.tasting_sessions USING btree (starts_at);


--
-- Name: tasting_wines_wine_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tasting_wines_wine_id_idx ON public.tasting_wines USING btree (wine_id);


--
-- Name: users_role_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_role_id_idx ON public.users USING btree (role_id);


--
-- Name: wines_category_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX wines_category_idx ON public.wines USING btree (category);


--
-- Name: tasting_session_availability _RETURN; Type: RULE; Schema: public; Owner: -
--

CREATE OR REPLACE VIEW public.tasting_session_availability AS
 SELECT s.id AS session_id,
    s.tasting_id,
    t.name AS tasting_name,
    s.starts_at,
    s.seats_total,
    (COALESCE(sum(r.seats) FILTER (WHERE ((r.status)::text = 'confirmed'::text)), (0)::bigint))::integer AS seats_booked,
    (GREATEST((s.seats_total - COALESCE(sum(r.seats) FILTER (WHERE ((r.status)::text = 'confirmed'::text)), (0)::bigint)), (0)::bigint))::integer AS seats_free,
    LEAST((t.max_group_size)::integer, 12) AS max_seats
   FROM ((public.tasting_sessions s
     JOIN public.tastings t ON ((t.id = s.tasting_id)))
     LEFT JOIN public.reservations r ON ((r.session_id = s.id)))
  GROUP BY s.id, t.id;


--
-- Name: reservations reservations_currency_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_currency_code_fkey FOREIGN KEY (currency_code) REFERENCES public.currencies(code) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: reservations reservations_session_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_session_id_fkey FOREIGN KEY (session_id) REFERENCES public.tasting_sessions(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: reservations reservations_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: site_texts site_texts_updated_by_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.site_texts
    ADD CONSTRAINT site_texts_updated_by_fkey FOREIGN KEY (updated_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: tasting_sessions tasting_sessions_tasting_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_sessions
    ADD CONSTRAINT tasting_sessions_tasting_id_fkey FOREIGN KEY (tasting_id) REFERENCES public.tastings(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: tasting_translations tasting_translations_tasting_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_translations
    ADD CONSTRAINT tasting_translations_tasting_fkey FOREIGN KEY (tasting_id) REFERENCES public.tastings(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: tasting_wines tasting_wines_tasting_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_wines
    ADD CONSTRAINT tasting_wines_tasting_id_fkey FOREIGN KEY (tasting_id) REFERENCES public.tastings(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: tasting_wines tasting_wines_wine_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tasting_wines
    ADD CONSTRAINT tasting_wines_wine_id_fkey FOREIGN KEY (wine_id) REFERENCES public.wines(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: users users_role_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_role_id_fkey FOREIGN KEY (role_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: wine_pairings wine_pairings_wine_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wine_pairings
    ADD CONSTRAINT wine_pairings_wine_id_fkey FOREIGN KEY (wine_id) REFERENCES public.wines(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: wine_translations wine_translations_wine_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.wine_translations
    ADD CONSTRAINT wine_translations_wine_fkey FOREIGN KEY (wine_id) REFERENCES public.wines(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict QF8w5iBSMeyWfiCSWJz7TsB5zJVSXFcDiWDMDTwPlYo7FnGSgw8kWbjGDSz15yM

