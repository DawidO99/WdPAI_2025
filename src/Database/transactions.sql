-- ====================================
-- TRANSAKCJE SQL - DevLift
-- Wymagane przez regulamin
-- ====================================

-- ====================================
-- TRANSAKCJA 1: Zapis pełnej sesji treningowej
-- Atomowy zapis sesji + ćwiczenia + commit
-- Poziom izolacji: SERIALIZABLE
-- ====================================

-- Przykład użycia w PHP:
-- $pdo->beginTransaction();
-- try {
--     // INSERT workout_session
--     // INSERT workout_exercises (loop)
--     // INSERT training_commit (optional)
--     $pdo->commit();
-- } catch (Exception $e) {
--     $pdo->rollBack();
--     throw $e;
-- }

-- SQL Example:
BEGIN TRANSACTION ISOLATION LEVEL SERIALIZABLE;

-- 1. Wstaw sesję treningową
INSERT INTO workout_sessions (user_id, training_id, data, czas_trwania, notatka)
VALUES (1, 1, NOW(), 60, 'Trening testowy')
RETURNING id;

-- Załóżmy że zwróciło id = 100

-- 2. Wstaw ćwiczenia do sesji
INSERT INTO workout_exercises (session_id, exercise_id, serie, ciezar, powtorzenia, notatka)
VALUES 
    (100, 1, 3, 100.0, 10, NULL),
    (100, 2, 4, 80.0, 12, 'Łatwe'),
    (100, 3, 3, 60.0, 15, NULL);

-- 3. Opcjonalnie: commit do historii
INSERT INTO training_commits (user_id, training_id, typ_zmian, opis)
VALUES (1, 1, 'workout_completed', 'Ukończono trening');

COMMIT;

-- ====================================
-- TRANSAKCJA 2: Aktualizacja treningu z walidacją
-- Atomowa aktualizacja + logowanie zmian
-- Poziom izolacji: READ COMMITTED
-- ====================================

BEGIN TRANSACTION ISOLATION LEVEL READ COMMITTED;

-- 1. Sprawdź czy trening należy do użytkownika
DO $$
DECLARE
    v_owner_id INT;
BEGIN
    SELECT user_id INTO v_owner_id 
    FROM trainings 
    WHERE id = 1;
    
    IF v_owner_id != 1 THEN
        RAISE EXCEPTION 'Brak uprawnień do edycji treningu';
    END IF;
END $$;

-- 2. Aktualizuj trening
UPDATE trainings 
SET nazwa = 'Push Day - Updated', 
    updated_at = NOW()
WHERE id = 1;

-- 3. Log zmian (automatycznie przez trigger)
-- Trigger trg_log_training_changes zapisze zmiany

COMMIT;

-- ====================================
-- TRANSAKCJA 3: Usunięcie użytkownika (kaskadowe)
-- Atomowe usunięcie wszystkich danych użytkownika
-- Poziom izolacji: SERIALIZABLE
-- ====================================

BEGIN TRANSACTION ISOLATION LEVEL SERIALIZABLE;

-- CASCADE jest ustawione w schema, więc wystarczy:
DELETE FROM users WHERE id = 999;

-- Automatycznie usunie:
-- - trainings (ON DELETE CASCADE)
-- - workout_sessions (ON DELETE CASCADE)
-- - body_measurements (ON DELETE CASCADE)
-- - user_exercises_favorites (ON DELETE CASCADE)
-- - training_commits (ON DELETE CASCADE)

COMMIT;

-- ====================================
-- TRANSAKCJA 4: Transfer treningu między użytkownikami
-- Poziom izolacji: REPEATABLE READ
-- ====================================

BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ;

-- 1. Sprawdź czy trening istnieje i jest szablonem
DO $$
DECLARE
    v_is_template BOOLEAN;
BEGIN
    SELECT is_template INTO v_is_template 
    FROM trainings 
    WHERE id = 5;
    
    IF NOT v_is_template THEN
        RAISE EXCEPTION 'Tylko szablony można kopiować';
    END IF;
END $$;

-- 2. Skopiuj trening dla nowego użytkownika
INSERT INTO trainings (user_id, nazwa, opis, typ, is_template)
SELECT 
    2, -- nowy user_id
    nazwa || ' (kopia)',
    opis,
    typ,
    FALSE -- kopia nie jest szablonem
FROM trainings 
WHERE id = 5
RETURNING id;

-- Załóżmy że nowy id = 50

-- 3. Skopiuj ćwiczenia treningu
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne)
SELECT 
    50, -- nowy training_id
    exercise_id,
    kolejnosc,
    series_domyslne,
    ciezar_domyslny,
    powtorzenia_domyslne
FROM training_exercises 
WHERE training_id = 5;

COMMIT;

-- ====================================
-- POZIOMY IZOLACJI - Kiedy używać
-- ====================================

-- READ UNCOMMITTED - NIE UŻYWAĆ (dirty reads)
-- READ COMMITTED   - Domyślny PostgreSQL, bezpieczny dla większości operacji
-- REPEATABLE READ  - Gdy potrzebujemy spójnych odczytów w transakcji
-- SERIALIZABLE     - Najwyższy poziom, gdy wymagana pełna izolacja

-- W DevLift używamy:
-- - SERIALIZABLE dla zapisu sesji treningowej (atomowość)
-- - READ COMMITTED dla zwykłych operacji CRUD
-- - REPEATABLE READ dla operacji kopiowania/transferu
