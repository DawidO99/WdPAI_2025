-- ====================================
-- SEED DATA FOR DEVLIFT
-- IT-themed exercises and training plans
-- ====================================
-- Password for admin: admin123

-- Insert admin user (bcrypt hash for 'admin123')
INSERT INTO users (username, password, email, imie, nazwisko, waga, wzrost, wiek, plec, cel, rola, motyw, created_at, updated_at)
VALUES
    ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@devlift.local', 'Admin', 'System', 80.5, 180, 30, 'M', 'administration', 'admin', 'dark', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- ====================================
-- IT-THEMED EXERCISES (31 exercises)
-- ====================================

-- CHEST (klatka)
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('git push-ups', 'Pompki klasyczne', 'chest', 'compound'),
('git push --bench', 'Wyciskanie sztangi na ławce płaskiej', 'chest', 'compound'),
('git push --incline', 'Wyciskanie na ławce skośnej', 'chest', 'compound'),
('merge(chest, fly)', 'Rozpiętki ze sztangielkami', 'chest', 'isolation');

-- BACK (plecy)
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('git pull-ups', 'Podciąganie na drążku', 'back', 'compound'),
('git pull --lat', 'Ściąganie drążka wyciągu górnego', 'back', 'compound'),
('SELECT * FROM rows', 'Wiosłowanie sztangą', 'back', 'compound'),
('Ctrl+Z Deadlift', 'Martwy ciąg klasyczny', 'back', 'compound'),
('npm install rows', 'Wiosłowanie na wyciągu', 'back', 'compound');

-- LEGS (nogi)
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('while(squat)', 'Przysiady ze sztangą', 'legs', 'compound'),
('for(leg) lunges', 'Wykroki', 'legs', 'compound'),
('compile LegPress', 'Prasa do nóg', 'legs', 'compound'),
('DROP TABLE deadlift', 'Martwy ciąg rumuński', 'legs', 'compound'),
('leg.forEach(curl)', 'Uginanie nóg leżąc', 'legs', 'isolation'),
('leg.map(extension)', 'Prostowanie nóg', 'legs', 'isolation');

-- SHOULDERS (barki)
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('deploy(shoulderPress)', 'Wyciskanie sztangi nad głowę', 'shoulders', 'compound'),
('new LateralRaise()', 'Unoszenie sztangielek bokiem', 'shoulders', 'isolation'),
('git rebase facePull', 'Ściąganie liny do twarzy', 'shoulders', 'isolation'),
('404 Shrugs Not Found', 'Wznosy barków (trapeze)', 'shoulders', 'isolation');

-- BICEPS
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('curl -X Barbell', 'Uginanie sztangi na biceps', 'biceps', 'isolation'),
('curl -X Dumbbell', 'Uginanie sztangielek', 'biceps', 'isolation'),
('curl --hammer', 'Uginanie młotkowe', 'biceps', 'isolation'),
('async curl()', 'Uginanie na modlitewniku', 'biceps', 'isolation');

-- TRICEPS
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('console.log(pushdown)', 'Prostowanie na wyciągu', 'triceps', 'isolation'),
('try { dips }', 'Pompki na poręczach', 'triceps', 'compound'),
('throw Extension()', 'Prostowanie zza głowy', 'triceps', 'isolation'),
('debug.skullCrusher()', 'French press - łamacze czaszek', 'triceps', 'isolation');

-- CORE (brzuch)
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('import abs', 'Spięcia brzucha (crunches)', 'core', 'isolation'),
('Promise.plank()', 'Deska (plank)', 'core', 'isolation'),
('await twist', 'Skręty rosyjskie', 'core', 'isolation'),
('catch(legRaise)', 'Unoszenie nóg w zwisie', 'core', 'isolation');

-- CARDIO
INSERT INTO exercises (nazwa, opis, kategoria, typ) VALUES
('while(true) { run }', 'Bieganie na bieżni', 'cardio', 'compound'),
('async sprint()', 'Interwały sprintowe', 'cardio', 'compound'),
('npm run bike', 'Rower stacjonarny', 'cardio', 'compound'),
('setInterval(jump)', 'Skakanka', 'cardio', 'compound'),
('forEach(burpee)', 'Burpees', 'cardio', 'compound');

-- ====================================
-- TRAINING TEMPLATES (Gotowe plany)
-- ====================================

INSERT INTO trainings (user_id, nazwa, opis, typ, is_template) VALUES
(1, 'Merge Day', 'Push day - klatka, barki, triceps. Mergujemy wszystkie pushe!', 'framework', TRUE),
(1, 'Pull Request', 'Pull day - plecy i biceps. Wyciągamy z repo maksimum!', 'framework', TRUE),
(1, 'Leg-acy Code', 'Leg day - nogi pełny pakiet. Stary kod ale wciąż działa!', 'framework', TRUE),
(1, 'Full Stack Developer', 'Full Body - wszystko po trochu. Pełny stack mięśni!', 'framework', TRUE),
(1, 'Sprint Review', 'Core + kondycja. Kończymy sprint z formą!', 'framework', TRUE);

-- ====================================
-- TRAINING EXERCISES (ćwiczenia w planach)
-- Note: Exercise IDs depend on insertion order
-- ====================================

-- MERGE DAY (Push) - training 1
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne) VALUES
(1, 2, 1, 4, 60, 8),   -- git push --bench
(1, 3, 2, 3, 50, 10),  -- git push --incline
(1, 4, 3, 3, 15, 12),  -- merge(chest, fly)
(1, 16, 4, 4, 40, 8),  -- deploy(shoulderPress)
(1, 17, 5, 3, 10, 12), -- new LateralRaise()
(1, 25, 6, 3, 0, 12),  -- try { dips }
(1, 24, 7, 3, 30, 12); -- console.log(pushdown)

-- PULL REQUEST (Pull) - training 2
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne) VALUES
(2, 5, 1, 4, 0, 8),    -- git pull-ups
(2, 6, 2, 4, 50, 10),  -- git pull --lat
(2, 7, 3, 4, 70, 8),   -- SELECT * FROM rows
(2, 9, 4, 3, 40, 12),  -- npm install rows
(2, 20, 5, 3, 30, 10), -- curl -X Barbell
(2, 22, 6, 3, 12, 12), -- curl --hammer
(2, 18, 7, 3, 15, 15); -- git rebase facePull

-- LEG-ACY CODE (Legs) - training 3
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne) VALUES
(3, 10, 1, 4, 80, 8),  -- while(squat)
(3, 12, 2, 4, 150, 10),-- compile LegPress
(3, 13, 3, 3, 60, 10), -- DROP TABLE deadlift
(3, 11, 4, 3, 20, 12), -- for(leg) lunges
(3, 14, 5, 3, 40, 12), -- leg.forEach(curl)
(3, 15, 6, 3, 50, 12); -- leg.map(extension)

-- FULL STACK DEVELOPER (Full Body) - training 4
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne) VALUES
(4, 10, 1, 3, 70, 8),  -- while(squat)
(4, 2, 2, 3, 50, 8),   -- git push --bench
(4, 5, 3, 3, 0, 8),    -- git pull-ups
(4, 16, 4, 3, 35, 10), -- deploy(shoulderPress)
(4, 8, 5, 3, 100, 5),  -- Ctrl+Z Deadlift
(4, 28, 6, 3, 0, 15);  -- import abs

-- SPRINT REVIEW (Core) - training 5
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne) VALUES
(5, 28, 1, 4, 0, 20),  -- import abs
(5, 29, 2, 3, 0, 60),  -- Promise.plank() (sekundy)
(5, 30, 3, 3, 5, 20),  -- await twist
(5, 31, 4, 3, 0, 15),  -- catch(legRaise)
(5, 1, 5, 3, 0, 15),   -- git push-ups
(5, 10, 6, 2, 40, 15); -- while(squat)

-- ====================================
-- GRANT PERMISSIONS TO devlift_user
-- Must be at the end after all tables are created
-- ====================================
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO devlift_user;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO devlift_user;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO devlift_user;
