-- Seed data for DevLift
-- Insert test data
-- Passwords: admin123@A (admin), Test123@A (john_fitness), Jane123@A (jane_gains)

-- Insert users
-- Passwords hashed with Argon2ID (generated with PHP: password_hash('password', PASSWORD_ARGON2ID))
INSERT INTO users (username, password, email, imie, nazwisko, waga, wzrost, wiek, plec, cel, rola, motyw, created_at, updated_at)
VALUES
    ('admin', '$argon2id$v=19$m=19456,t=2,p=1$WkN4dWZoRVlEWnJ5TTg3OA$PzKXJz6FkI+E7hOlNpnfuXYEGa8J3jVTIVz2oW2ZPFM', 'admin@devlift.local', 'Admin', 'System', 80.5, 180, 30, 'M', 'administration', 'admin', 'dark', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('john_fitness', '$argon2id$v=19$m=19456,t=2,p=1$dXJ6UjJxcU5LMERMNWhOdw$Kev2lYKBcX0jKiHZv6SyL2u1Ym8gRYBKxJw9pNTCbOk', 'john@devlift.local', 'John', 'Doe', 75.0, 175, 25, 'M', 'strength', 'user', 'light', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('jane_gains', '$argon2id$v=19$m=19456,t=2,p=1$Y29KdXozczRsVDZKSzFLUg$nVZSFtNWWvGQ7wHw6uBz5gqaLRh5qlKH8sZM3K8PU8U', 'jane@devlift.local', 'Jane', 'Smith', 65.0, 168, 28, 'F', 'muscle', 'user', 'forWomen', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- Insert exercises
INSERT INTO exercises (nazwa, opis, kategoria, typ)
VALUES
    ('Bench Press', 'Barbell chest exercise', 'chest', 'compound'),
    ('Squats', 'Barbell leg exercise', 'legs', 'compound'),
    ('Deadlift', 'Full body exercise', 'back', 'compound'),
    ('Pull-ups', 'Upper body exercise', 'back', 'compound'),
    ('Dumbbell Curl', 'Arm isolation exercise', 'biceps', 'isolation'),
    ('Tricep Dips', 'Arm isolation exercise', 'triceps', 'isolation'),
    ('Leg Press', 'Lower body compound', 'legs', 'compound'),
    ('Shoulder Press', 'Upper body compound', 'shoulders', 'compound'),
    ('Lateral Raise', 'Shoulder isolation', 'shoulders', 'isolation'),
    ('Barbell Row', 'Back compound exercise', 'back', 'compound');

-- Insert trainings
INSERT INTO trainings (user_id, nazwa, opis, typ, is_template)
VALUES
    (2, 'Push Day', 'Chest, shoulders, triceps', 'custom', FALSE),
    (2, 'Pull Day', 'Back and biceps', 'custom', FALSE),
    (3, 'Leg Day', 'Full leg workout', 'custom', FALSE);

-- Insert training_exercises
INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne)
VALUES
    (1, 1, 1, 4, 100.0, 6),    -- Bench Press to Push Day
    (1, 8, 2, 3, 50.0, 8),     -- Shoulder Press to Push Day
    (1, 6, 3, 3, 30.0, 10),    -- Tricep Dips to Push Day
    (2, 10, 1, 4, 120.0, 5),   -- Barbell Row to Pull Day
    (2, 4, 2, 3, 60.0, 8),     -- Pull-ups to Pull Day
    (2, 5, 3, 3, 20.0, 10),    -- Dumbbell Curl to Pull Day
    (3, 2, 1, 4, 150.0, 5),    -- Squats to Leg Day
    (3, 7, 2, 4, 300.0, 6),    -- Leg Press to Leg Day
    (3, 9, 3, 3, 15.0, 12);    -- Lateral Raise to Leg Day

-- Insert workout_sessions (past trainings)
INSERT INTO workout_sessions (user_id, training_id, data, czas_trwania, notatka)
VALUES
    (2, 1, NOW() - INTERVAL '7 days', 60, 'Great session, felt strong'),
    (2, 2, NOW() - INTERVAL '5 days', 55, 'Good pump'),
    (3, 3, NOW() - INTERVAL '3 days', 65, 'Legs felt heavy today'),
    (2, 1, NOW() - INTERVAL '2 days', 58, 'Normal session');

-- Insert workout_exercises
INSERT INTO workout_exercises (session_id, exercise_id, serie, ciezar, powtorzenia, notatka)
VALUES
    (1, 1, 4, 100.0, 6, 'All reps solid'),
    (1, 8, 3, 50.0, 8, 'Felt good'),
    (1, 6, 3, 30.0, 10, 'Slight struggle on last set'),
    (2, 10, 4, 120.0, 5, 'Perfect form'),
    (2, 4, 3, 60.0, 8, 'Good control'),
    (2, 5, 3, 20.0, 10, 'Easy'),
    (3, 2, 4, 150.0, 5, 'Heavy day'),
    (3, 7, 4, 300.0, 6, 'Felt strong'),
    (3, 9, 3, 15.0, 12, 'Good pump'),
    (4, 1, 4, 100.0, 6, 'Standard');

-- Insert body measurements
INSERT INTO body_measurements (user_id, data, waga, wzrost)
VALUES
    (2, NOW() - INTERVAL '30 days', 72.0, 175),
    (2, NOW() - INTERVAL '15 days', 73.5, 175),
    (2, NOW() - INTERVAL '7 days', 74.0, 175),
    (2, NOW(), 75.0, 175),
    (3, NOW() - INTERVAL '30 days', 64.0, 168),
    (3, NOW() - INTERVAL '15 days', 64.5, 168),
    (3, NOW(), 65.0, 168);

-- Insert user_exercises_favorites
INSERT INTO user_exercises_favorites (user_id, exercise_id)
VALUES
    (2, 1),  -- John likes Bench Press
    (2, 2),  -- John likes Squats
    (2, 3),  -- John likes Deadlift
    (3, 2),  -- Jane likes Squats
    (3, 7);  -- Jane likes Leg Press

-- Insert training_commits
INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, nowa_wartosc)
VALUES
    (2, 1, 'training_created', 'Created new training: Push Day', 'Push Day'),
    (2, 2, 'training_created', 'Created new training: Pull Day', 'Pull Day'),
    (3, 3, 'training_created', 'Created new training: Leg Day', 'Leg Day');
