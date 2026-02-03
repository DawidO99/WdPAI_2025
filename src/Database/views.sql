-- ====================================
-- WIDOKI SQL - DevLift
-- Wymagane przez regulamin (min. 2)
-- ====================================

-- ====================================
-- WIDOK 1: v_user_stats
-- Statystyki użytkownika: liczba treningów, 
-- aktualna waga, ostatni trening, średni czas
-- ====================================
DROP VIEW IF EXISTS v_user_stats;

CREATE VIEW v_user_stats AS
SELECT 
    u.id,
    u.username,
    u.imie,
    u.nazwisko,
    COUNT(DISTINCT ws.id) AS liczba_treningow,
    (
        SELECT bm.waga 
        FROM body_measurements bm 
        WHERE bm.user_id = u.id 
        ORDER BY bm.data DESC 
        LIMIT 1
    ) AS aktualna_waga,
    MAX(ws.data) AS ostatni_trening,
    ROUND(AVG(ws.czas_trwania)::numeric, 1) AS sredni_czas_treningu,
    COALESCE(SUM(
        (SELECT SUM(we.serie * we.ciezar * we.powtorzenia) 
         FROM workout_exercises we 
         WHERE we.session_id = ws.id)
    ), 0) AS calkowita_objetosc,
    u.created_at AS data_rejestracji
FROM users u
LEFT JOIN workout_sessions ws ON u.id = ws.user_id
GROUP BY u.id, u.username, u.imie, u.nazwisko, u.created_at;

-- ====================================
-- WIDOK 2: v_exercise_progress
-- Progres ćwiczeń: max ciężar, ile razy wykonano,
-- ostatnie wykonanie, średni ciężar
-- ====================================
DROP VIEW IF EXISTS v_exercise_progress;

CREATE VIEW v_exercise_progress AS
SELECT 
    u.id AS user_id,
    u.username,
    e.id AS exercise_id,
    e.nazwa AS cwiczenie,
    e.kategoria,
    MAX(we.ciezar) AS max_ciezar,
    ROUND(AVG(we.ciezar)::numeric, 2) AS sredni_ciezar,
    SUM(we.serie * we.ciezar * we.powtorzenia) AS calkowita_objetosc,
    COUNT(DISTINCT ws.id) AS ile_razy_wykonano,
    MAX(ws.data) AS ostatnie_wykonanie
FROM users u
JOIN workout_sessions ws ON u.id = ws.user_id
JOIN workout_exercises we ON ws.id = we.session_id
JOIN exercises e ON we.exercise_id = e.id
GROUP BY u.id, u.username, e.id, e.nazwa, e.kategoria;

-- ====================================
-- WIDOK 3: v_training_summary (bonus)
-- Podsumowanie treningów z liczbą ćwiczeń
-- ====================================
DROP VIEW IF EXISTS v_training_summary;

CREATE VIEW v_training_summary AS
SELECT 
    t.id,
    t.user_id,
    u.username,
    t.nazwa,
    t.typ,
    t.is_template,
    COUNT(DISTINCT te.exercise_id) AS liczba_cwiczen,
    (
        SELECT COUNT(*) 
        FROM workout_sessions ws 
        WHERE ws.training_id = t.id
    ) AS ile_razy_wykonano,
    t.created_at
FROM trainings t
JOIN users u ON t.user_id = u.id
LEFT JOIN training_exercises te ON t.id = te.training_id
GROUP BY t.id, t.user_id, u.username, t.nazwa, t.typ, t.is_template, t.created_at;
