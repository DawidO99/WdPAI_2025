-- ====================================
-- WYZWALACZE SQL - DevLift
-- Wymagane przez regulamin (min. 1)
-- ====================================

-- ====================================
-- WYZWALACZ 1: trg_update_user_after_workout
-- Po dodaniu treningu - aktualizuje updated_at użytkownika
-- ====================================
DROP TRIGGER IF EXISTS trg_update_user_after_workout ON workout_sessions;
DROP FUNCTION IF EXISTS fn_update_user_after_workout();

CREATE OR REPLACE FUNCTION fn_update_user_after_workout()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE users 
    SET updated_at = CURRENT_TIMESTAMP 
    WHERE id = NEW.user_id;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_update_user_after_workout
AFTER INSERT ON workout_sessions
FOR EACH ROW
EXECUTE FUNCTION fn_update_user_after_workout();

-- ====================================
-- WYZWALACZ 2: trg_log_training_changes (bonus)
-- Automatyczne logowanie zmian w treningach do training_commits
-- ====================================
DROP TRIGGER IF EXISTS trg_log_training_changes ON training_exercises;
DROP FUNCTION IF EXISTS fn_log_training_changes();

CREATE OR REPLACE FUNCTION fn_log_training_changes()
RETURNS TRIGGER AS $$
DECLARE
    v_user_id INT;
    v_exercise_name VARCHAR(100);
BEGIN
    -- Pobierz user_id z treningu (może być NULL jeśli trening usunięty przez CASCADE)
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
    
    -- Pobierz nazwę ćwiczenia (może być NULL jeśli ćwiczenie zostało usunięte przez CASCADE)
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
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_log_training_changes
AFTER INSERT OR UPDATE OR DELETE ON training_exercises
FOR EACH ROW
EXECUTE FUNCTION fn_log_training_changes();

-- ====================================
-- WYZWALACZ 3: trg_validate_workout_exercise (bonus)
-- Walidacja danych przed wstawieniem ćwiczenia do treningu
-- ====================================
DROP TRIGGER IF EXISTS trg_validate_workout_exercise ON workout_exercises;
DROP FUNCTION IF EXISTS fn_validate_workout_exercise();

CREATE OR REPLACE FUNCTION fn_validate_workout_exercise()
RETURNS TRIGGER AS $$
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
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_validate_workout_exercise
BEFORE INSERT OR UPDATE ON workout_exercises
FOR EACH ROW
EXECUTE FUNCTION fn_validate_workout_exercise();
