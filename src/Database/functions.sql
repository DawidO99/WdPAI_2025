-- ====================================
-- FUNKCJE SQL - DevLift
-- Wymagane przez regulamin (min. 1)
-- ====================================

-- ====================================
-- FUNKCJA 1: fn_calculate_volume
-- Oblicza objętość treningową (serie * ciężar * powtórzenia)
-- ====================================
DROP FUNCTION IF EXISTS fn_calculate_volume(INT, FLOAT, INT);

CREATE OR REPLACE FUNCTION fn_calculate_volume(
    p_serie INT,
    p_ciezar FLOAT,
    p_powtorzenia INT
)
RETURNS FLOAT AS $$
BEGIN
    RETURN p_serie * p_ciezar * p_powtorzenia;
END;
$$ LANGUAGE plpgsql;

-- Przykład użycia:
-- SELECT fn_calculate_volume(3, 100.0, 10); -- Zwróci 3000.0

-- ====================================
-- FUNKCJA 2: fn_get_user_total_volume
-- Oblicza całkowitą objętość treningową użytkownika
-- ====================================
DROP FUNCTION IF EXISTS fn_get_user_total_volume(INT);

CREATE OR REPLACE FUNCTION fn_get_user_total_volume(p_user_id INT)
RETURNS FLOAT AS $$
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
$$ LANGUAGE plpgsql;

-- Przykład użycia:
-- SELECT fn_get_user_total_volume(1); -- Zwróci całkowitą objętość użytkownika o id=1

-- ====================================
-- FUNKCJA 3: fn_get_exercise_max_weight
-- Pobiera maksymalny ciężar dla danego ćwiczenia użytkownika
-- ====================================
DROP FUNCTION IF EXISTS fn_get_exercise_max_weight(INT, INT);

CREATE OR REPLACE FUNCTION fn_get_exercise_max_weight(
    p_user_id INT,
    p_exercise_id INT
)
RETURNS FLOAT AS $$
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
$$ LANGUAGE plpgsql;

-- Przykład użycia:
-- SELECT fn_get_exercise_max_weight(1, 5); -- Max ciężar użytkownika 1 w ćwiczeniu 5

-- ====================================
-- FUNKCJA 4: fn_calculate_bmi
-- Oblicza BMI na podstawie wagi i wzrostu
-- ====================================
DROP FUNCTION IF EXISTS fn_calculate_bmi(FLOAT, INT);

CREATE OR REPLACE FUNCTION fn_calculate_bmi(
    p_waga FLOAT,
    p_wzrost INT
)
RETURNS FLOAT AS $$
DECLARE
    wzrost_m FLOAT;
BEGIN
    IF p_wzrost IS NULL OR p_wzrost <= 0 OR p_waga IS NULL OR p_waga <= 0 THEN
        RETURN NULL;
    END IF;
    
    wzrost_m := p_wzrost / 100.0;
    RETURN ROUND((p_waga / (wzrost_m * wzrost_m))::numeric, 2);
END;
$$ LANGUAGE plpgsql;

-- Przykład użycia:
-- SELECT fn_calculate_bmi(80.0, 180); -- Zwróci ~24.69

-- ====================================
-- FUNKCJA 5: fn_get_user_workout_streak
-- Oblicza aktualną passę treningową użytkownika (dni z rzędu)
-- ====================================
DROP FUNCTION IF EXISTS fn_get_user_workout_streak(INT);

CREATE OR REPLACE FUNCTION fn_get_user_workout_streak(p_user_id INT)
RETURNS INT AS $$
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
$$ LANGUAGE plpgsql;

-- Przykład użycia:
-- SELECT fn_get_user_workout_streak(1); -- Zwróci ilość dni z rzędu
