-- DevLift Database Schema
-- PostgreSQL 12+

-- ====================================
-- 1. USERS TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    imie VARCHAR(100) NOT NULL,
    nazwisko VARCHAR(100) NOT NULL,
    waga FLOAT,
    wzrost INT,
    wiek INT,
    plec CHAR(1),
    cel VARCHAR(255),
    rola VARCHAR(20) DEFAULT 'user' CHECK (rola IN ('admin', 'user')),
    motyw VARCHAR(20) DEFAULT 'light' CHECK (motyw IN ('light', 'dark', 'forWomen')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 2. EXERCISES TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS exercises (
    id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users(id) ON DELETE CASCADE,
    nazwa VARCHAR(100) NOT NULL,
    opis TEXT,
    kategoria VARCHAR(50) NOT NULL,
    typ VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 3. TRAININGS TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS trainings (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    nazwa VARCHAR(100) NOT NULL,
    opis TEXT,
    typ VARCHAR(50) NOT NULL DEFAULT 'custom',
    is_template BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 4. TRAINING_EXERCISES TABLE (N:N)
-- ====================================
CREATE TABLE IF NOT EXISTS training_exercises (
    id SERIAL PRIMARY KEY,
    training_id INT NOT NULL REFERENCES trainings(id) ON DELETE CASCADE,
    exercise_id INT NOT NULL REFERENCES exercises(id) ON DELETE CASCADE,
    kolejnosc INT NOT NULL DEFAULT 0,
    series_domyslne INT DEFAULT 3,
    ciezar_domyslny FLOAT DEFAULT 0,
    powtorzenia_domyslne INT DEFAULT 8,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(training_id, exercise_id)
);

-- ====================================
-- 5. WORKOUT_SESSIONS TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS workout_sessions (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    training_id INT REFERENCES trainings(id) ON DELETE SET NULL,
    data TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    czas_trwania INT,
    notatka TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 6. WORKOUT_EXERCISES TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS workout_exercises (
    id SERIAL PRIMARY KEY,
    session_id INT NOT NULL REFERENCES workout_sessions(id) ON DELETE CASCADE,
    exercise_id INT NOT NULL REFERENCES exercises(id) ON DELETE CASCADE,
    serie INT NOT NULL,
    ciezar FLOAT NOT NULL,
    powtorzenia INT NOT NULL,
    kolejnosc INT DEFAULT 0,
    notatka TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 7. USER_EXERCISES_FAVORITES TABLE (N:N)
-- ====================================
CREATE TABLE IF NOT EXISTS user_exercises_favorites (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    exercise_id INT NOT NULL REFERENCES exercises(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id, exercise_id)
);

-- ====================================
-- 8. BODY_MEASUREMENTS TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS body_measurements (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    data TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    waga FLOAT NOT NULL,
    wzrost INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 9. TRAINING_COMMITS TABLE (GIT-LIKE)
-- ====================================
CREATE TABLE IF NOT EXISTS training_commits (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    training_id INT NOT NULL REFERENCES trainings(id) ON DELETE CASCADE,
    typ_zmian VARCHAR(100) NOT NULL,
    opis TEXT NOT NULL,
    stara_wartosc TEXT,
    nowa_wartosc TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ====================================
-- 10. FAILED_LOGIN_ATTEMPTS TABLE
-- ====================================
CREATE TABLE IF NOT EXISTS failed_login_attempts (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (username) REFERENCES users(username) ON DELETE CASCADE
);

-- ====================================
-- INDEXES
-- ====================================
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_trainings_user_id ON trainings(user_id);
CREATE INDEX idx_workout_sessions_user_id ON workout_sessions(user_id);
CREATE INDEX idx_workout_sessions_training_id ON workout_sessions(training_id);
CREATE INDEX idx_workout_exercises_session_id ON workout_exercises(session_id);
CREATE INDEX idx_body_measurements_user_id ON body_measurements(user_id);
CREATE INDEX idx_training_commits_user_id ON training_commits(user_id);
CREATE INDEX idx_failed_login_attempts_username ON failed_login_attempts(username);

-- ====================================
-- VIEWS
-- ====================================

-- View 1: User Statistics
CREATE OR REPLACE VIEW v_user_stats AS
SELECT 
    u.id,
    u.username,
    u.imie,
    u.nazwisko,
    COUNT(DISTINCT ws.id) as liczba_treningow,
    MAX(bm.waga) as aktualna_waga,
    MIN(bm.waga) as minimalna_waga,
    MAX(ws.created_at) as ostatni_trening,
    AVG(ws.czas_trwania) as sredni_czas_treningu,
    COUNT(DISTINCT bm.id) as liczba_pomiarow
FROM users u
LEFT JOIN workout_sessions ws ON u.id = ws.user_id
LEFT JOIN body_measurements bm ON u.id = bm.user_id
GROUP BY u.id, u.username, u.imie, u.nazwisko;

-- View 2: Exercise Progress per User
CREATE OR REPLACE VIEW v_exercise_progress AS
SELECT 
    u.id,
    u.username,
    e.id as exercise_id,
    e.nazwa as cwiczenie,
    e.kategoria,
    MAX(we.ciezar) as max_ciezar,
    AVG(we.ciezar) as sredni_ciezar,
    COUNT(DISTINCT ws.id) as ile_razy_wykonano,
    MAX(we.created_at) as ostatnie_wykonanie,
    SUM(we.serie * we.ciezar * we.powtorzenia) as calkowita_objetosc
FROM users u
JOIN workout_sessions ws ON u.id = ws.user_id
JOIN workout_exercises we ON ws.id = we.session_id
JOIN exercises e ON we.exercise_id = e.id
GROUP BY u.id, u.username, e.id, e.nazwa, e.kategoria;

-- ====================================
-- FUNCTIONS
-- ====================================

-- Function: Calculate volume (series * weight * reps)
CREATE OR REPLACE FUNCTION fn_calculate_volume(
    p_series INT,
    p_weight FLOAT,
    p_reps INT
)
RETURNS FLOAT AS $$
BEGIN
    RETURN p_series * p_weight * p_reps;
END;
$$ LANGUAGE plpgsql IMMUTABLE;

-- Function: Get user total progress for exercise
CREATE OR REPLACE FUNCTION fn_get_exercise_max_weight(
    p_user_id INT,
    p_exercise_id INT
)
RETURNS FLOAT AS $$
DECLARE
    max_weight FLOAT;
BEGIN
    SELECT MAX(we.ciezar) INTO max_weight
    FROM workout_exercises we
    JOIN workout_sessions ws ON we.session_id = ws.id
    WHERE ws.user_id = p_user_id AND we.exercise_id = p_exercise_id;
    
    RETURN COALESCE(max_weight, 0);
END;
$$ LANGUAGE plpgsql;

-- ====================================
-- TRIGGERS
-- ====================================

-- Trigger: Update users.updated_at on workout_sessions insert
CREATE OR REPLACE FUNCTION trg_update_user_after_workout()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.user_id;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_update_user_after_workout
AFTER INSERT ON workout_sessions
FOR EACH ROW
EXECUTE FUNCTION trg_update_user_after_workout();

-- Trigger: Create commit after training update
CREATE OR REPLACE FUNCTION trg_create_commit_on_training_change()
RETURNS TRIGGER AS $$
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
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_create_commit_on_training_change
AFTER INSERT OR UPDATE ON trainings
FOR EACH ROW
EXECUTE FUNCTION trg_create_commit_on_training_change();
