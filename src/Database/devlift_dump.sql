--
-- PostgreSQL database dump
--

\restrict 4cdyAipqlffHKhOykVGyhxoH4cHyBCBhbmeZYPyRkdpkdq8Myv2ToHDGwVgCNJn

-- Dumped from database version 18.1 (Debian 18.1-1.pgdg13+2)
-- Dumped by pg_dump version 18.1 (Debian 18.1-1.pgdg13+2)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.workout_sessions DROP CONSTRAINT IF EXISTS workout_sessions_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.workout_sessions DROP CONSTRAINT IF EXISTS workout_sessions_training_id_fkey;
ALTER TABLE IF EXISTS ONLY public.workout_exercises DROP CONSTRAINT IF EXISTS workout_exercises_session_id_fkey;
ALTER TABLE IF EXISTS ONLY public.workout_exercises DROP CONSTRAINT IF EXISTS workout_exercises_exercise_id_fkey;
ALTER TABLE IF EXISTS ONLY public.user_exercises_favorites DROP CONSTRAINT IF EXISTS user_exercises_favorites_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.user_exercises_favorites DROP CONSTRAINT IF EXISTS user_exercises_favorites_exercise_id_fkey;
ALTER TABLE IF EXISTS ONLY public.trainings DROP CONSTRAINT IF EXISTS trainings_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.training_exercises DROP CONSTRAINT IF EXISTS training_exercises_training_id_fkey;
ALTER TABLE IF EXISTS ONLY public.training_exercises DROP CONSTRAINT IF EXISTS training_exercises_exercise_id_fkey;
ALTER TABLE IF EXISTS ONLY public.training_commits DROP CONSTRAINT IF EXISTS training_commits_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.training_commits DROP CONSTRAINT IF EXISTS training_commits_training_id_fkey;
ALTER TABLE IF EXISTS ONLY public.failed_login_attempts DROP CONSTRAINT IF EXISTS failed_login_attempts_username_fkey;
ALTER TABLE IF EXISTS ONLY public.exercises DROP CONSTRAINT IF EXISTS exercises_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.body_measurements DROP CONSTRAINT IF EXISTS body_measurements_user_id_fkey;
DROP TRIGGER IF EXISTS trg_validate_workout_exercise ON public.workout_exercises;
DROP TRIGGER IF EXISTS trg_update_user_after_workout ON public.workout_sessions;
DROP TRIGGER IF EXISTS trg_log_training_changes ON public.training_exercises;
DROP TRIGGER IF EXISTS trg_create_commit_on_training_change ON public.trainings;
DROP INDEX IF EXISTS public.idx_workout_sessions_user_id;
DROP INDEX IF EXISTS public.idx_workout_sessions_training_id;
DROP INDEX IF EXISTS public.idx_workout_exercises_session_id;
DROP INDEX IF EXISTS public.idx_users_username;
DROP INDEX IF EXISTS public.idx_users_email;
DROP INDEX IF EXISTS public.idx_trainings_user_id;
DROP INDEX IF EXISTS public.idx_training_commits_user_id;
DROP INDEX IF EXISTS public.idx_failed_login_attempts_username;
DROP INDEX IF EXISTS public.idx_body_measurements_user_id;
ALTER TABLE IF EXISTS ONLY public.workout_sessions DROP CONSTRAINT IF EXISTS workout_sessions_pkey;
ALTER TABLE IF EXISTS ONLY public.workout_exercises DROP CONSTRAINT IF EXISTS workout_exercises_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_username_key;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_email_key;
ALTER TABLE IF EXISTS ONLY public.user_exercises_favorites DROP CONSTRAINT IF EXISTS user_exercises_favorites_user_id_exercise_id_key;
ALTER TABLE IF EXISTS ONLY public.user_exercises_favorites DROP CONSTRAINT IF EXISTS user_exercises_favorites_pkey;
ALTER TABLE IF EXISTS ONLY public.trainings DROP CONSTRAINT IF EXISTS trainings_pkey;
ALTER TABLE IF EXISTS ONLY public.training_exercises DROP CONSTRAINT IF EXISTS training_exercises_training_id_exercise_id_key;
ALTER TABLE IF EXISTS ONLY public.training_exercises DROP CONSTRAINT IF EXISTS training_exercises_pkey;
ALTER TABLE IF EXISTS ONLY public.training_commits DROP CONSTRAINT IF EXISTS training_commits_pkey;
ALTER TABLE IF EXISTS ONLY public.failed_login_attempts DROP CONSTRAINT IF EXISTS failed_login_attempts_pkey;
ALTER TABLE IF EXISTS ONLY public.exercises DROP CONSTRAINT IF EXISTS exercises_pkey;
ALTER TABLE IF EXISTS ONLY public.body_measurements DROP CONSTRAINT IF EXISTS body_measurements_pkey;
ALTER TABLE IF EXISTS public.workout_sessions ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.workout_exercises ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.users ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.user_exercises_favorites ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.trainings ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.training_exercises ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.training_commits ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.failed_login_attempts ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.exercises ALTER COLUMN id DROP DEFAULT;
ALTER TABLE IF EXISTS public.body_measurements ALTER COLUMN id DROP DEFAULT;
DROP SEQUENCE IF EXISTS public.workout_sessions_id_seq;
DROP SEQUENCE IF EXISTS public.workout_exercises_id_seq;
DROP VIEW IF EXISTS public.v_user_stats;
DROP VIEW IF EXISTS public.v_training_summary;
DROP VIEW IF EXISTS public.v_exercise_progress;
DROP TABLE IF EXISTS public.workout_sessions;
DROP TABLE IF EXISTS public.workout_exercises;
DROP SEQUENCE IF EXISTS public.users_id_seq;
DROP TABLE IF EXISTS public.users;
DROP SEQUENCE IF EXISTS public.user_exercises_favorites_id_seq;
DROP TABLE IF EXISTS public.user_exercises_favorites;
DROP SEQUENCE IF EXISTS public.trainings_id_seq;
DROP TABLE IF EXISTS public.trainings;
DROP SEQUENCE IF EXISTS public.training_exercises_id_seq;
DROP TABLE IF EXISTS public.training_exercises;
DROP SEQUENCE IF EXISTS public.training_commits_id_seq;
DROP TABLE IF EXISTS public.training_commits;
DROP SEQUENCE IF EXISTS public.failed_login_attempts_id_seq;
DROP TABLE IF EXISTS public.failed_login_attempts;
DROP SEQUENCE IF EXISTS public.exercises_id_seq;
DROP TABLE IF EXISTS public.exercises;
DROP SEQUENCE IF EXISTS public.body_measurements_id_seq;
DROP TABLE IF EXISTS public.body_measurements;
DROP FUNCTION IF EXISTS public.trg_update_user_after_workout();
DROP FUNCTION IF EXISTS public.trg_create_commit_on_training_change();
DROP FUNCTION IF EXISTS public.fn_validate_workout_exercise();
DROP FUNCTION IF EXISTS public.fn_update_user_after_workout();
DROP FUNCTION IF EXISTS public.fn_log_training_changes();
DROP FUNCTION IF EXISTS public.fn_get_user_workout_streak(p_user_id integer);
DROP FUNCTION IF EXISTS public.fn_get_user_total_volume(p_user_id integer);
DROP FUNCTION IF EXISTS public.fn_get_exercise_max_weight(p_user_id integer, p_exercise_id integer);
DROP FUNCTION IF EXISTS public.fn_calculate_volume(p_serie integer, p_ciezar double precision, p_powtorzenia integer);
DROP FUNCTION IF EXISTS public.fn_calculate_bmi(p_waga double precision, p_wzrost integer);
--
-- Name: fn_calculate_bmi(double precision, integer); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_calculate_bmi(p_waga double precision, p_wzrost integer) RETURNS double precision
    LANGUAGE plpgsql
    AS $$
DECLARE
    wzrost_m FLOAT;
BEGIN
    IF p_wzrost IS NULL OR p_wzrost <= 0 OR p_waga IS NULL OR p_waga <= 0 THEN
        RETURN NULL;
    END IF;
    
    wzrost_m := p_wzrost / 100.0;
    RETURN ROUND((p_waga / (wzrost_m * wzrost_m))::numeric, 2);
END;
$$;


--
-- Name: fn_calculate_volume(integer, double precision, integer); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_calculate_volume(p_serie integer, p_ciezar double precision, p_powtorzenia integer) RETURNS double precision
    LANGUAGE plpgsql
    AS $$
BEGIN
    RETURN p_serie * p_ciezar * p_powtorzenia;
END;
$$;


--
-- Name: fn_get_exercise_max_weight(integer, integer); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_get_exercise_max_weight(p_user_id integer, p_exercise_id integer) RETURNS double precision
    LANGUAGE plpgsql
    AS $$
DECLARE
    max_weight FLOAT;
BEGIN
    SELECT COALESCE(MAX(we.ciezar), 0)
    INTO max_weight
    FROM workout_exercises we
    JOIN workout_sessions ws ON we.session_id = ws.id
    WHERE ws.user_id = p_user_id 
      AND we.exercise_id = p_exercise_id;
    
    RETURN max_weight;
END;
$$;


--
-- Name: fn_get_user_total_volume(integer); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_get_user_total_volume(p_user_id integer) RETURNS double precision
    LANGUAGE plpgsql
    AS $$
DECLARE
    total_volume FLOAT;
BEGIN
    SELECT COALESCE(SUM(fn_calculate_volume(we.serie, we.ciezar, we.powtorzenia)), 0)
    INTO total_volume
    FROM workout_exercises we
    JOIN workout_sessions ws ON we.session_id = ws.id
    WHERE ws.user_id = p_user_id;
    
    RETURN total_volume;
END;
$$;


--
-- Name: fn_get_user_workout_streak(integer); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_get_user_workout_streak(p_user_id integer) RETURNS integer
    LANGUAGE plpgsql
    AS $$
DECLARE
    streak INT := 0;
    prev_date DATE;
    curr_date DATE;
    workout_cursor CURSOR FOR
        SELECT DISTINCT DATE(data) as workout_date
        FROM workout_sessions
        WHERE user_id = p_user_id
        ORDER BY workout_date DESC;
BEGIN
    prev_date := CURRENT_DATE;
    
    FOR rec IN workout_cursor LOOP
        curr_date := rec.workout_date;
        
        -- Sprawdź czy to dzisiejszy trening lub wczorajszy (start passy)
        IF streak = 0 AND (curr_date = CURRENT_DATE OR curr_date = CURRENT_DATE - 1) THEN
            streak := 1;
            prev_date := curr_date;
        ELSIF streak > 0 AND curr_date = prev_date - 1 THEN
            streak := streak + 1;
            prev_date := curr_date;
        ELSE
            EXIT; -- Przerwa w passie
        END IF;
    END LOOP;
    
    RETURN streak;
END;
$$;


--
-- Name: fn_log_training_changes(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_log_training_changes() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
    v_user_id INT;
    v_exercise_name VARCHAR(100);
BEGIN
    -- Pobierz user_id z treningu (może być NULL jeśli trening już usunięty)
    SELECT user_id INTO v_user_id
    FROM trainings
    WHERE id = COALESCE(NEW.training_id, OLD.training_id);

    -- Jeśli brak user_id (trening usunięty przez CASCADE), pomiń logowanie
    IF v_user_id IS NULL THEN
        IF TG_OP = 'DELETE' THEN
            RETURN OLD;
        ELSE
            RETURN NEW;
        END IF;
    END IF;

    -- Pobierz nazwę ćwiczenia (może być NULL jeśli ćwiczenie zostało usunięte)
    SELECT nazwa INTO v_exercise_name
    FROM exercises
    WHERE id = COALESCE(NEW.exercise_id, OLD.exercise_id);

    -- Jeśli brak nazwy ćwiczenia (usunięte), użyj ID
    v_exercise_name := COALESCE(v_exercise_name, 'ID: ' || COALESCE(NEW.exercise_id, OLD.exercise_id)::text);

    IF TG_OP = 'INSERT' THEN
        INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, nowa_wartosc)
        VALUES (
            v_user_id,
            NEW.training_id,
            'added_exercise',
            'Dodano ćwiczenie: ' || v_exercise_name,
            json_build_object(
                'exercise_id', NEW.exercise_id,
                'series', NEW.series_domyslne,
                'ciezar', NEW.ciezar_domyslny,
                'powtorzenia', NEW.powtorzenia_domyslne
            )::text
        );
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, stara_wartosc, nowa_wartosc)
        VALUES (
            v_user_id,
            NEW.training_id,
            'updated_exercise',
            'Zaktualizowano ćwiczenie: ' || v_exercise_name,
            json_build_object(
                'series', OLD.series_domyslne,
                'ciezar', OLD.ciezar_domyslny,
                'powtorzenia', OLD.powtorzenia_domyslne
            )::text,
            json_build_object(
                'series', NEW.series_domyslne,
                'ciezar', NEW.ciezar_domyslny,
                'powtorzenia', NEW.powtorzenia_domyslne
            )::text
        );
    ELSIF TG_OP = 'DELETE' THEN
        INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, stara_wartosc)
        VALUES (
            v_user_id,
            OLD.training_id,
            'removed_exercise',
            'Usunięto ćwiczenie: ' || v_exercise_name,
            json_build_object(
                'exercise_id', OLD.exercise_id,
                'series', OLD.series_domyslne,
                'ciezar', OLD.ciezar_domyslny,
                'powtorzenia', OLD.powtorzenia_domyslne
            )::text
        );
        RETURN OLD;
    END IF;

    RETURN NEW;
END;
$$;


--
-- Name: fn_update_user_after_workout(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_update_user_after_workout() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    UPDATE users 
    SET updated_at = CURRENT_TIMESTAMP 
    WHERE id = NEW.user_id;
    
    RETURN NEW;
END;
$$;


--
-- Name: fn_validate_workout_exercise(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_validate_workout_exercise() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    -- Sprawdź czy serie > 0
    IF NEW.serie <= 0 THEN
        RAISE EXCEPTION 'Liczba serii musi być większa od 0';
    END IF;
    
    -- Sprawdź czy powtórzenia > 0
    IF NEW.powtorzenia <= 0 THEN
        RAISE EXCEPTION 'Liczba powtórzeń musi być większa od 0';
    END IF;
    
    -- Sprawdź czy ciężar >= 0
    IF NEW.ciezar < 0 THEN
        RAISE EXCEPTION 'Ciężar nie może być ujemny';
    END IF;
    
    RETURN NEW;
END;
$$;


--
-- Name: trg_create_commit_on_training_change(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.trg_create_commit_on_training_change() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, nowa_wartosc)
        VALUES (NEW.user_id, NEW.id, 'training_created', 'Stworzony nowy trening: ' || NEW.nazwa, NEW.nazwa);
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, stara_wartosc, nowa_wartosc)
        VALUES (NEW.user_id, NEW.id, 'training_updated', 'Zaktualizowany trening: ' || NEW.nazwa, OLD.nazwa, NEW.nazwa);
    END IF;
    RETURN NEW;
END;
$$;


--
-- Name: trg_update_user_after_workout(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.trg_update_user_after_workout() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.user_id;
    RETURN NEW;
END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: body_measurements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.body_measurements (
    id integer NOT NULL,
    user_id integer NOT NULL,
    data timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    waga double precision NOT NULL,
    wzrost integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: body_measurements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.body_measurements_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: body_measurements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.body_measurements_id_seq OWNED BY public.body_measurements.id;


--
-- Name: exercises; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exercises (
    id integer NOT NULL,
    nazwa character varying(100) NOT NULL,
    opis text,
    kategoria character varying(50) NOT NULL,
    typ character varying(50) NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    user_id integer
);


--
-- Name: exercises_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exercises_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exercises_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exercises_id_seq OWNED BY public.exercises.id;


--
-- Name: failed_login_attempts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_login_attempts (
    id integer NOT NULL,
    username character varying(50) NOT NULL,
    ip_address character varying(45) NOT NULL,
    attempted_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: failed_login_attempts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_login_attempts_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_login_attempts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_login_attempts_id_seq OWNED BY public.failed_login_attempts.id;


--
-- Name: training_commits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_commits (
    id integer NOT NULL,
    user_id integer NOT NULL,
    training_id integer NOT NULL,
    typ_zmian character varying(100) NOT NULL,
    opis text NOT NULL,
    stara_wartosc text,
    nowa_wartosc text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: training_commits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_commits_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_commits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_commits_id_seq OWNED BY public.training_commits.id;


--
-- Name: training_exercises; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_exercises (
    id integer NOT NULL,
    training_id integer NOT NULL,
    exercise_id integer NOT NULL,
    kolejnosc integer DEFAULT 0 NOT NULL,
    series_domyslne integer DEFAULT 3,
    ciezar_domyslny double precision DEFAULT 0,
    powtorzenia_domyslne integer DEFAULT 8,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: training_exercises_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_exercises_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_exercises_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_exercises_id_seq OWNED BY public.training_exercises.id;


--
-- Name: trainings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.trainings (
    id integer NOT NULL,
    user_id integer NOT NULL,
    nazwa character varying(100) NOT NULL,
    opis text,
    typ character varying(50) DEFAULT 'custom'::character varying NOT NULL,
    is_template boolean DEFAULT false,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: trainings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.trainings_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: trainings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.trainings_id_seq OWNED BY public.trainings.id;


--
-- Name: user_exercises_favorites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_exercises_favorites (
    id integer NOT NULL,
    user_id integer NOT NULL,
    exercise_id integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: user_exercises_favorites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_exercises_favorites_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_exercises_favorites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_exercises_favorites_id_seq OWNED BY public.user_exercises_favorites.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id integer NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    email character varying(100) NOT NULL,
    imie character varying(100) NOT NULL,
    nazwisko character varying(100) NOT NULL,
    waga double precision,
    wzrost integer,
    wiek integer,
    plec character(1),
    cel character varying(255),
    rola character varying(20) DEFAULT 'user'::character varying,
    motyw character varying(20) DEFAULT 'light'::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_motyw_check CHECK (((motyw)::text = ANY ((ARRAY['light'::character varying, 'dark'::character varying, 'forWomen'::character varying])::text[]))),
    CONSTRAINT users_rola_check CHECK (((rola)::text = ANY ((ARRAY['admin'::character varying, 'user'::character varying])::text[])))
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: workout_exercises; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.workout_exercises (
    id integer NOT NULL,
    session_id integer NOT NULL,
    exercise_id integer NOT NULL,
    serie integer NOT NULL,
    ciezar double precision NOT NULL,
    powtorzenia integer NOT NULL,
    notatka text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: workout_sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.workout_sessions (
    id integer NOT NULL,
    user_id integer NOT NULL,
    training_id integer,
    data timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    czas_trwania integer,
    notatka text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: v_exercise_progress; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_exercise_progress AS
 SELECT u.id AS user_id,
    u.username,
    e.id AS exercise_id,
    e.nazwa AS cwiczenie,
    e.kategoria,
    max(we.ciezar) AS max_ciezar,
    round((avg(we.ciezar))::numeric, 2) AS sredni_ciezar,
    sum((((we.serie)::double precision * we.ciezar) * (we.powtorzenia)::double precision)) AS calkowita_objetosc,
    count(DISTINCT ws.id) AS ile_razy_wykonano,
    max(ws.data) AS ostatnie_wykonanie
   FROM (((public.users u
     JOIN public.workout_sessions ws ON ((u.id = ws.user_id)))
     JOIN public.workout_exercises we ON ((ws.id = we.session_id)))
     JOIN public.exercises e ON ((we.exercise_id = e.id)))
  GROUP BY u.id, u.username, e.id, e.nazwa, e.kategoria;


--
-- Name: v_training_summary; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_training_summary AS
 SELECT t.id,
    t.user_id,
    u.username,
    t.nazwa,
    t.typ,
    t.is_template,
    count(DISTINCT te.exercise_id) AS liczba_cwiczen,
    ( SELECT count(*) AS count
           FROM public.workout_sessions ws
          WHERE (ws.training_id = t.id)) AS ile_razy_wykonano,
    t.created_at
   FROM ((public.trainings t
     JOIN public.users u ON ((t.user_id = u.id)))
     LEFT JOIN public.training_exercises te ON ((t.id = te.training_id)))
  GROUP BY t.id, t.user_id, u.username, t.nazwa, t.typ, t.is_template, t.created_at;


--
-- Name: v_user_stats; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_user_stats AS
 SELECT u.id,
    u.username,
    u.imie,
    u.nazwisko,
    count(DISTINCT ws.id) AS liczba_treningow,
    ( SELECT bm.waga
           FROM public.body_measurements bm
          WHERE (bm.user_id = u.id)
          ORDER BY bm.data DESC
         LIMIT 1) AS aktualna_waga,
    max(ws.data) AS ostatni_trening,
    round(avg(ws.czas_trwania), 1) AS sredni_czas_treningu,
    COALESCE(sum(( SELECT sum((((we.serie)::double precision * we.ciezar) * (we.powtorzenia)::double precision)) AS sum
           FROM public.workout_exercises we
          WHERE (we.session_id = ws.id))), (0)::double precision) AS calkowita_objetosc,
    u.created_at AS data_rejestracji
   FROM (public.users u
     LEFT JOIN public.workout_sessions ws ON ((u.id = ws.user_id)))
  GROUP BY u.id, u.username, u.imie, u.nazwisko, u.created_at;


--
-- Name: workout_exercises_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.workout_exercises_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: workout_exercises_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.workout_exercises_id_seq OWNED BY public.workout_exercises.id;


--
-- Name: workout_sessions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.workout_sessions_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: workout_sessions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.workout_sessions_id_seq OWNED BY public.workout_sessions.id;


--
-- Name: body_measurements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.body_measurements ALTER COLUMN id SET DEFAULT nextval('public.body_measurements_id_seq'::regclass);


--
-- Name: exercises id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exercises ALTER COLUMN id SET DEFAULT nextval('public.exercises_id_seq'::regclass);


--
-- Name: failed_login_attempts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_login_attempts ALTER COLUMN id SET DEFAULT nextval('public.failed_login_attempts_id_seq'::regclass);


--
-- Name: training_commits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_commits ALTER COLUMN id SET DEFAULT nextval('public.training_commits_id_seq'::regclass);


--
-- Name: training_exercises id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_exercises ALTER COLUMN id SET DEFAULT nextval('public.training_exercises_id_seq'::regclass);


--
-- Name: trainings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.trainings ALTER COLUMN id SET DEFAULT nextval('public.trainings_id_seq'::regclass);


--
-- Name: user_exercises_favorites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_exercises_favorites ALTER COLUMN id SET DEFAULT nextval('public.user_exercises_favorites_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: workout_exercises id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_exercises ALTER COLUMN id SET DEFAULT nextval('public.workout_exercises_id_seq'::regclass);


--
-- Name: workout_sessions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_sessions ALTER COLUMN id SET DEFAULT nextval('public.workout_sessions_id_seq'::regclass);


--
-- Data for Name: body_measurements; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.body_measurements (id, user_id, data, waga, wzrost, created_at) FROM stdin;
\.


--
-- Data for Name: exercises; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.exercises (id, nazwa, opis, kategoria, typ, created_at, user_id) FROM stdin;
25	git push-ups	Pompki klasyczne	chest	compound	2026-02-04 18:59:45.093514	\N
26	git push --bench	Wyciskanie sztangi na ławce płaskiej	chest	compound	2026-02-04 18:59:45.093514	\N
27	git push --incline	Wyciskanie na ławce skośnej	chest	compound	2026-02-04 18:59:45.093514	\N
28	merge(chest, fly)	Rozpiętki ze sztangielkami	chest	isolation	2026-02-04 18:59:45.093514	\N
29	git pull-ups	Podciąganie na drążku	back	compound	2026-02-04 18:59:45.094913	\N
30	git pull --lat	Ściąganie drążka wyciągu górnego	back	compound	2026-02-04 18:59:45.094913	\N
31	SELECT * FROM rows	Wiosłowanie sztangą	back	compound	2026-02-04 18:59:45.094913	\N
32	Ctrl+Z Deadlift	Martwy ciąg klasyczny	back	compound	2026-02-04 18:59:45.094913	\N
33	npm install rows	Wiosłowanie na wyciągu	back	compound	2026-02-04 18:59:45.094913	\N
35	for(leg) lunges	Wykroki	legs	compound	2026-02-04 18:59:45.095646	\N
36	compile LegPress	Prasa do nóg	legs	compound	2026-02-04 18:59:45.095646	\N
37	DROP TABLE deadlift	Martwy ciąg rumuński	legs	compound	2026-02-04 18:59:45.095646	\N
38	leg.forEach(curl)	Uginanie nóg leżąc	legs	isolation	2026-02-04 18:59:45.095646	\N
39	leg.map(extension)	Prostowanie nóg	legs	isolation	2026-02-04 18:59:45.095646	\N
40	deploy(shoulderPress)	Wyciskanie sztangi nad głowę	shoulders	compound	2026-02-04 18:59:45.096101	\N
41	new LateralRaise()	Unoszenie sztangielek bokiem	shoulders	isolation	2026-02-04 18:59:45.096101	\N
42	git rebase facePull	Ściąganie liny do twarzy	shoulders	isolation	2026-02-04 18:59:45.096101	\N
44	curl -X Barbell	Uginanie sztangi na biceps	biceps	isolation	2026-02-04 18:59:45.096635	\N
45	curl -X Dumbbell	Uginanie sztangielek	biceps	isolation	2026-02-04 18:59:45.096635	\N
46	curl --hammer	Uginanie młotkowe	biceps	isolation	2026-02-04 18:59:45.096635	\N
47	async curl()	Uginanie na modlitewniku	biceps	isolation	2026-02-04 18:59:45.096635	\N
48	console.log(pushdown)	Prostowanie na wyciągu	triceps	isolation	2026-02-04 18:59:45.097242	\N
49	try { dips }	Pompki na poręczach	triceps	compound	2026-02-04 18:59:45.097242	\N
50	throw Extension()	Prostowanie zza głowy	triceps	isolation	2026-02-04 18:59:45.097242	\N
51	debug.skullCrusher()	French press - łamacze czaszek	triceps	isolation	2026-02-04 18:59:45.097242	\N
52	import abs	Spięcia brzucha (crunches)	core	isolation	2026-02-04 18:59:45.098064	\N
53	Promise.plank()	Deska (plank)	core	isolation	2026-02-04 18:59:45.098064	\N
54	await twist	Skręty rosyjskie	core	isolation	2026-02-04 18:59:45.098064	\N
55	catch(legRaise)	Unoszenie nóg w zwisie	core	isolation	2026-02-04 18:59:45.098064	\N
34	while(squat)	Przysiady ze sztangą	legs	compound	2026-02-04 18:59:45.095646	\N
43	404 Shrugs Not Found	Wznosy barków (trapeze)	shoulders	isolation	2026-02-04 18:59:45.096101	\N
\.


--
-- Data for Name: failed_login_attempts; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.failed_login_attempts (id, username, ip_address, attempted_at) FROM stdin;
\.


--
-- Data for Name: training_commits; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.training_commits (id, user_id, training_id, typ_zmian, opis, stara_wartosc, nowa_wartosc, created_at) FROM stdin;
77	4	23	training_created	Stworzony nowy trening: Merge Day	\N	Merge Day	2026-02-04 19:01:05.038103
78	4	24	training_created	Stworzony nowy trening: Pull Request	\N	Pull Request	2026-02-04 19:01:05.038103
79	4	25	training_created	Stworzony nowy trening: Leg-acy Code	\N	Leg-acy Code	2026-02-04 19:01:05.038103
80	4	26	training_created	Stworzony nowy trening: Full Stack Developer	\N	Full Stack Developer	2026-02-04 19:01:05.038103
81	4	27	training_created	Stworzony nowy trening: Sprint Review	\N	Sprint Review	2026-02-04 19:01:05.038103
82	4	23	added_exercise	Dodano ćwiczenie: git push --bench	\N	{"exercise_id" : 26, "series" : 4, "ciezar" : 60, "powtorzenia" : 8}	2026-02-04 19:01:28.471526
83	4	23	added_exercise	Dodano ćwiczenie: git push --incline	\N	{"exercise_id" : 27, "series" : 3, "ciezar" : 50, "powtorzenia" : 10}	2026-02-04 19:01:28.471526
84	4	23	added_exercise	Dodano ćwiczenie: merge(chest, fly)	\N	{"exercise_id" : 28, "series" : 3, "ciezar" : 15, "powtorzenia" : 12}	2026-02-04 19:01:28.471526
85	4	23	added_exercise	Dodano ćwiczenie: deploy(shoulderPress)	\N	{"exercise_id" : 40, "series" : 4, "ciezar" : 40, "powtorzenia" : 8}	2026-02-04 19:01:28.471526
86	4	23	added_exercise	Dodano ćwiczenie: new LateralRaise()	\N	{"exercise_id" : 41, "series" : 3, "ciezar" : 10, "powtorzenia" : 12}	2026-02-04 19:01:28.471526
87	4	23	added_exercise	Dodano ćwiczenie: try { dips }	\N	{"exercise_id" : 49, "series" : 3, "ciezar" : 0, "powtorzenia" : 12}	2026-02-04 19:01:28.471526
88	4	23	added_exercise	Dodano ćwiczenie: console.log(pushdown)	\N	{"exercise_id" : 48, "series" : 3, "ciezar" : 30, "powtorzenia" : 12}	2026-02-04 19:01:28.471526
89	4	24	added_exercise	Dodano ćwiczenie: git pull-ups	\N	{"exercise_id" : 29, "series" : 4, "ciezar" : 0, "powtorzenia" : 8}	2026-02-04 19:01:28.477744
90	4	24	added_exercise	Dodano ćwiczenie: git pull --lat	\N	{"exercise_id" : 30, "series" : 4, "ciezar" : 50, "powtorzenia" : 10}	2026-02-04 19:01:28.477744
91	4	24	added_exercise	Dodano ćwiczenie: SELECT * FROM rows	\N	{"exercise_id" : 31, "series" : 4, "ciezar" : 70, "powtorzenia" : 8}	2026-02-04 19:01:28.477744
92	4	24	added_exercise	Dodano ćwiczenie: npm install rows	\N	{"exercise_id" : 33, "series" : 3, "ciezar" : 40, "powtorzenia" : 12}	2026-02-04 19:01:28.477744
93	4	24	added_exercise	Dodano ćwiczenie: curl -X Barbell	\N	{"exercise_id" : 44, "series" : 3, "ciezar" : 30, "powtorzenia" : 10}	2026-02-04 19:01:28.477744
94	4	24	added_exercise	Dodano ćwiczenie: curl --hammer	\N	{"exercise_id" : 46, "series" : 3, "ciezar" : 12, "powtorzenia" : 12}	2026-02-04 19:01:28.477744
95	4	24	added_exercise	Dodano ćwiczenie: git rebase facePull	\N	{"exercise_id" : 42, "series" : 3, "ciezar" : 15, "powtorzenia" : 15}	2026-02-04 19:01:28.477744
96	4	25	added_exercise	Dodano ćwiczenie: while(squat)	\N	{"exercise_id" : 34, "series" : 4, "ciezar" : 80, "powtorzenia" : 8}	2026-02-04 19:01:28.478606
97	4	25	added_exercise	Dodano ćwiczenie: compile LegPress	\N	{"exercise_id" : 36, "series" : 4, "ciezar" : 150, "powtorzenia" : 10}	2026-02-04 19:01:28.478606
98	4	25	added_exercise	Dodano ćwiczenie: DROP TABLE deadlift	\N	{"exercise_id" : 37, "series" : 3, "ciezar" : 60, "powtorzenia" : 10}	2026-02-04 19:01:28.478606
99	4	25	added_exercise	Dodano ćwiczenie: for(leg) lunges	\N	{"exercise_id" : 35, "series" : 3, "ciezar" : 20, "powtorzenia" : 12}	2026-02-04 19:01:28.478606
100	4	25	added_exercise	Dodano ćwiczenie: leg.forEach(curl)	\N	{"exercise_id" : 38, "series" : 3, "ciezar" : 40, "powtorzenia" : 12}	2026-02-04 19:01:28.478606
101	4	25	added_exercise	Dodano ćwiczenie: leg.map(extension)	\N	{"exercise_id" : 39, "series" : 3, "ciezar" : 50, "powtorzenia" : 12}	2026-02-04 19:01:28.478606
102	4	26	added_exercise	Dodano ćwiczenie: while(squat)	\N	{"exercise_id" : 34, "series" : 3, "ciezar" : 70, "powtorzenia" : 8}	2026-02-04 19:01:28.479505
103	4	26	added_exercise	Dodano ćwiczenie: git push --bench	\N	{"exercise_id" : 26, "series" : 3, "ciezar" : 50, "powtorzenia" : 8}	2026-02-04 19:01:28.479505
104	4	26	added_exercise	Dodano ćwiczenie: git pull-ups	\N	{"exercise_id" : 29, "series" : 3, "ciezar" : 0, "powtorzenia" : 8}	2026-02-04 19:01:28.479505
105	4	26	added_exercise	Dodano ćwiczenie: deploy(shoulderPress)	\N	{"exercise_id" : 40, "series" : 3, "ciezar" : 35, "powtorzenia" : 10}	2026-02-04 19:01:28.479505
106	4	26	added_exercise	Dodano ćwiczenie: Ctrl+Z Deadlift	\N	{"exercise_id" : 32, "series" : 3, "ciezar" : 100, "powtorzenia" : 5}	2026-02-04 19:01:28.479505
107	4	26	added_exercise	Dodano ćwiczenie: import abs	\N	{"exercise_id" : 52, "series" : 3, "ciezar" : 0, "powtorzenia" : 15}	2026-02-04 19:01:28.479505
108	4	27	added_exercise	Dodano ćwiczenie: import abs	\N	{"exercise_id" : 52, "series" : 4, "ciezar" : 0, "powtorzenia" : 20}	2026-02-04 19:01:28.480271
109	4	27	added_exercise	Dodano ćwiczenie: Promise.plank()	\N	{"exercise_id" : 53, "series" : 3, "ciezar" : 0, "powtorzenia" : 60}	2026-02-04 19:01:28.480271
110	4	27	added_exercise	Dodano ćwiczenie: await twist	\N	{"exercise_id" : 54, "series" : 3, "ciezar" : 5, "powtorzenia" : 20}	2026-02-04 19:01:28.480271
111	4	27	added_exercise	Dodano ćwiczenie: catch(legRaise)	\N	{"exercise_id" : 55, "series" : 3, "ciezar" : 0, "powtorzenia" : 15}	2026-02-04 19:01:28.480271
112	4	27	added_exercise	Dodano ćwiczenie: git push-ups	\N	{"exercise_id" : 25, "series" : 3, "ciezar" : 0, "powtorzenia" : 15}	2026-02-04 19:01:28.480271
113	4	27	added_exercise	Dodano ćwiczenie: while(squat)	\N	{"exercise_id" : 34, "series" : 2, "ciezar" : 40, "powtorzenia" : 15}	2026-02-04 19:01:28.480271
\.


--
-- Data for Name: training_exercises; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.training_exercises (id, training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne, created_at) FROM stdin;
48	23	26	1	4	60	8	2026-02-04 19:01:28.471526
49	23	27	2	3	50	10	2026-02-04 19:01:28.471526
50	23	28	3	3	15	12	2026-02-04 19:01:28.471526
51	23	40	4	4	40	8	2026-02-04 19:01:28.471526
52	23	41	5	3	10	12	2026-02-04 19:01:28.471526
53	23	49	6	3	0	12	2026-02-04 19:01:28.471526
54	23	48	7	3	30	12	2026-02-04 19:01:28.471526
55	24	29	1	4	0	8	2026-02-04 19:01:28.477744
56	24	30	2	4	50	10	2026-02-04 19:01:28.477744
57	24	31	3	4	70	8	2026-02-04 19:01:28.477744
58	24	33	4	3	40	12	2026-02-04 19:01:28.477744
59	24	44	5	3	30	10	2026-02-04 19:01:28.477744
60	24	46	6	3	12	12	2026-02-04 19:01:28.477744
61	24	42	7	3	15	15	2026-02-04 19:01:28.477744
62	25	34	1	4	80	8	2026-02-04 19:01:28.478606
63	25	36	2	4	150	10	2026-02-04 19:01:28.478606
64	25	37	3	3	60	10	2026-02-04 19:01:28.478606
65	25	35	4	3	20	12	2026-02-04 19:01:28.478606
66	25	38	5	3	40	12	2026-02-04 19:01:28.478606
67	25	39	6	3	50	12	2026-02-04 19:01:28.478606
68	26	34	1	3	70	8	2026-02-04 19:01:28.479505
69	26	26	2	3	50	8	2026-02-04 19:01:28.479505
70	26	29	3	3	0	8	2026-02-04 19:01:28.479505
71	26	40	4	3	35	10	2026-02-04 19:01:28.479505
72	26	32	5	3	100	5	2026-02-04 19:01:28.479505
73	26	52	6	3	0	15	2026-02-04 19:01:28.479505
74	27	52	1	4	0	20	2026-02-04 19:01:28.480271
75	27	53	2	3	0	60	2026-02-04 19:01:28.480271
76	27	54	3	3	5	20	2026-02-04 19:01:28.480271
77	27	55	4	3	0	15	2026-02-04 19:01:28.480271
78	27	25	5	3	0	15	2026-02-04 19:01:28.480271
79	27	34	6	2	40	15	2026-02-04 19:01:28.480271
\.


--
-- Data for Name: trainings; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.trainings (id, user_id, nazwa, opis, typ, is_template, created_at, updated_at) FROM stdin;
23	4	Merge Day	Push day - klatka, barki, triceps. Mergujemy wszystkie pushe!	framework	t	2026-02-04 19:01:05.038103	2026-02-04 19:01:05.038103
24	4	Pull Request	Pull day - plecy i biceps. Wyciągamy z repo maksimum!	framework	t	2026-02-04 19:01:05.038103	2026-02-04 19:01:05.038103
25	4	Leg-acy Code	Leg day - nogi pełny pakiet. Stary kod ale wciąż działa!	framework	t	2026-02-04 19:01:05.038103	2026-02-04 19:01:05.038103
26	4	Full Stack Developer	Full Body - wszystko po trochu. Pełny stack mięśni!	framework	t	2026-02-04 19:01:05.038103	2026-02-04 19:01:05.038103
27	4	Sprint Review	Core + kondycja. Kończymy sprint z formą!	framework	t	2026-02-04 19:01:05.038103	2026-02-04 19:01:05.038103
\.


--
-- Data for Name: user_exercises_favorites; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.user_exercises_favorites (id, user_id, exercise_id, created_at) FROM stdin;
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, username, password, email, imie, nazwisko, waga, wzrost, wiek, plec, cel, rola, motyw, created_at, updated_at) FROM stdin;
50	test	$2y$10$gENSMiIoTGOK4ei7RuooWu1GR3SWaqorkw0MOihgQNiO7i503wAji	test@test.pl			\N	\N	\N	\N		user	light	2026-02-04 19:14:59.120242	2026-02-04 19:14:59.120242
51	telefon	$2y$10$IljZyKjYC6NUBHWCUF81..2LUyIClKJiM/zuP3B1tAWhloAOiCKVS	tel@fon.pl			\N	\N	\N	\N		user	light	2026-02-04 19:49:01.779124	2026-02-04 19:49:01.779124
4	admin	$2y$10$zsHvTrKNCo0LOU41pO8zlecL6qdjvQdo22VY96q6ph3iP7ewhx2E.	admin@devlift.local	Admin	User	80.5	180	30	M	muscle	admin	dark	2026-02-01 10:01:44.371459	2026-02-05 17:32:39.423981
\.


--
-- Data for Name: workout_exercises; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.workout_exercises (id, session_id, exercise_id, serie, ciezar, powtorzenia, notatka, created_at) FROM stdin;
73	37	26	4	60	8	\N	2026-02-05 17:32:39.465496
74	37	27	3	50	10	\N	2026-02-05 17:32:39.498829
75	37	28	3	15	12	\N	2026-02-05 17:32:39.531324
76	37	40	4	40	8	\N	2026-02-05 17:32:39.561952
77	37	41	3	10	12	\N	2026-02-05 17:32:39.593904
78	37	49	3	0	12	\N	2026-02-05 17:32:39.627785
79	37	47	3	10	10	\N	2026-02-05 17:32:39.658703
80	37	48	3	30	12	\N	2026-02-05 17:32:39.692414
\.


--
-- Data for Name: workout_sessions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.workout_sessions (id, user_id, training_id, data, czas_trwania, notatka, created_at) FROM stdin;
37	4	23	2026-02-05 00:00:00	60		2026-02-05 17:32:39.423981
\.


--
-- Name: body_measurements_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.body_measurements_id_seq', 33, true);


--
-- Name: exercises_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.exercises_id_seq', 57, true);


--
-- Name: failed_login_attempts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.failed_login_attempts_id_seq', 21, true);


--
-- Name: training_commits_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.training_commits_id_seq', 113, true);


--
-- Name: training_exercises_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.training_exercises_id_seq', 79, true);


--
-- Name: trainings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.trainings_id_seq', 27, true);


--
-- Name: user_exercises_favorites_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.user_exercises_favorites_id_seq', 10, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 51, true);


--
-- Name: workout_exercises_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.workout_exercises_id_seq', 80, true);


--
-- Name: workout_sessions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.workout_sessions_id_seq', 37, true);


--
-- Name: body_measurements body_measurements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.body_measurements
    ADD CONSTRAINT body_measurements_pkey PRIMARY KEY (id);


--
-- Name: exercises exercises_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exercises
    ADD CONSTRAINT exercises_pkey PRIMARY KEY (id);


--
-- Name: failed_login_attempts failed_login_attempts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_login_attempts
    ADD CONSTRAINT failed_login_attempts_pkey PRIMARY KEY (id);


--
-- Name: training_commits training_commits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_commits
    ADD CONSTRAINT training_commits_pkey PRIMARY KEY (id);


--
-- Name: training_exercises training_exercises_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_exercises
    ADD CONSTRAINT training_exercises_pkey PRIMARY KEY (id);


--
-- Name: training_exercises training_exercises_training_id_exercise_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_exercises
    ADD CONSTRAINT training_exercises_training_id_exercise_id_key UNIQUE (training_id, exercise_id);


--
-- Name: trainings trainings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.trainings
    ADD CONSTRAINT trainings_pkey PRIMARY KEY (id);


--
-- Name: user_exercises_favorites user_exercises_favorites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_exercises_favorites
    ADD CONSTRAINT user_exercises_favorites_pkey PRIMARY KEY (id);


--
-- Name: user_exercises_favorites user_exercises_favorites_user_id_exercise_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_exercises_favorites
    ADD CONSTRAINT user_exercises_favorites_user_id_exercise_id_key UNIQUE (user_id, exercise_id);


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
-- Name: users users_username_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_key UNIQUE (username);


--
-- Name: workout_exercises workout_exercises_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_exercises
    ADD CONSTRAINT workout_exercises_pkey PRIMARY KEY (id);


--
-- Name: workout_sessions workout_sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_sessions
    ADD CONSTRAINT workout_sessions_pkey PRIMARY KEY (id);


--
-- Name: idx_body_measurements_user_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_body_measurements_user_id ON public.body_measurements USING btree (user_id);


--
-- Name: idx_failed_login_attempts_username; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_failed_login_attempts_username ON public.failed_login_attempts USING btree (username);


--
-- Name: idx_training_commits_user_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_training_commits_user_id ON public.training_commits USING btree (user_id);


--
-- Name: idx_trainings_user_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_trainings_user_id ON public.trainings USING btree (user_id);


--
-- Name: idx_users_email; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_users_email ON public.users USING btree (email);


--
-- Name: idx_users_username; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_users_username ON public.users USING btree (username);


--
-- Name: idx_workout_exercises_session_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_workout_exercises_session_id ON public.workout_exercises USING btree (session_id);


--
-- Name: idx_workout_sessions_training_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_workout_sessions_training_id ON public.workout_sessions USING btree (training_id);


--
-- Name: idx_workout_sessions_user_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_workout_sessions_user_id ON public.workout_sessions USING btree (user_id);


--
-- Name: trainings trg_create_commit_on_training_change; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_create_commit_on_training_change AFTER INSERT OR UPDATE ON public.trainings FOR EACH ROW EXECUTE FUNCTION public.trg_create_commit_on_training_change();


--
-- Name: training_exercises trg_log_training_changes; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_log_training_changes AFTER INSERT OR DELETE OR UPDATE ON public.training_exercises FOR EACH ROW EXECUTE FUNCTION public.fn_log_training_changes();


--
-- Name: workout_sessions trg_update_user_after_workout; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_update_user_after_workout AFTER INSERT ON public.workout_sessions FOR EACH ROW EXECUTE FUNCTION public.fn_update_user_after_workout();


--
-- Name: workout_exercises trg_validate_workout_exercise; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_validate_workout_exercise BEFORE INSERT OR UPDATE ON public.workout_exercises FOR EACH ROW EXECUTE FUNCTION public.fn_validate_workout_exercise();


--
-- Name: body_measurements body_measurements_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.body_measurements
    ADD CONSTRAINT body_measurements_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: exercises exercises_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exercises
    ADD CONSTRAINT exercises_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: failed_login_attempts failed_login_attempts_username_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_login_attempts
    ADD CONSTRAINT failed_login_attempts_username_fkey FOREIGN KEY (username) REFERENCES public.users(username) ON DELETE CASCADE;


--
-- Name: training_commits training_commits_training_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_commits
    ADD CONSTRAINT training_commits_training_id_fkey FOREIGN KEY (training_id) REFERENCES public.trainings(id) ON DELETE CASCADE;


--
-- Name: training_commits training_commits_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_commits
    ADD CONSTRAINT training_commits_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: training_exercises training_exercises_exercise_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_exercises
    ADD CONSTRAINT training_exercises_exercise_id_fkey FOREIGN KEY (exercise_id) REFERENCES public.exercises(id) ON DELETE CASCADE;


--
-- Name: training_exercises training_exercises_training_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_exercises
    ADD CONSTRAINT training_exercises_training_id_fkey FOREIGN KEY (training_id) REFERENCES public.trainings(id) ON DELETE CASCADE;


--
-- Name: trainings trainings_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.trainings
    ADD CONSTRAINT trainings_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_exercises_favorites user_exercises_favorites_exercise_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_exercises_favorites
    ADD CONSTRAINT user_exercises_favorites_exercise_id_fkey FOREIGN KEY (exercise_id) REFERENCES public.exercises(id) ON DELETE CASCADE;


--
-- Name: user_exercises_favorites user_exercises_favorites_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_exercises_favorites
    ADD CONSTRAINT user_exercises_favorites_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: workout_exercises workout_exercises_exercise_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_exercises
    ADD CONSTRAINT workout_exercises_exercise_id_fkey FOREIGN KEY (exercise_id) REFERENCES public.exercises(id) ON DELETE CASCADE;


--
-- Name: workout_exercises workout_exercises_session_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_exercises
    ADD CONSTRAINT workout_exercises_session_id_fkey FOREIGN KEY (session_id) REFERENCES public.workout_sessions(id) ON DELETE CASCADE;


--
-- Name: workout_sessions workout_sessions_training_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_sessions
    ADD CONSTRAINT workout_sessions_training_id_fkey FOREIGN KEY (training_id) REFERENCES public.trainings(id) ON DELETE CASCADE;


--
-- Name: workout_sessions workout_sessions_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workout_sessions
    ADD CONSTRAINT workout_sessions_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict 4cdyAipqlffHKhOykVGyhxoH4cHyBCBhbmeZYPyRkdpkdq8Myv2ToHDGwVgCNJn

