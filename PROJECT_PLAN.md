# DevLift - Plan Realizacji Projektu

## 📋 Status: ✅ UKOŃCZONY (3 lutego 2026)

---

## 1️⃣ ANALIZA WYMAGAN

### Z Opisu Projektu ✅
- [x] Rejestracja/Logowanie + sesje
- [x] Role użytkowników (admin/user)
- [x] Panel admina
- [x] CRUD trenigów i ćwiczeń
- [x] Statystyki i wykresy
- [x] Eksport danych (CSV/PDF)
- [x] Motywy (jasny/ciemny/różowy)
- [x] Responsywność

### Z Regulaminu (OBOWIĄZKOWE) ✅
- [x] **Commit Your Workout** - Historia zmian z git-like commit messages (trigger automatyczny)
- [x] **Relacje N:N** - User-Exercise (favorites), Training-Exercise
- [x] **Widoki SQL** - v_user_stats, v_exercise_progress, v_training_summary (3 widoki)
- [x] **Wyzwalacze** - trg_update_user_after_workout, trg_log_training_changes, trg_validate_workout_exercise (3 triggery)
- [x] **Funkcje** - fn_calculate_volume, fn_get_user_total_volume, fn_calculate_bmi, fn_get_exercise_max_weight, fn_get_user_workout_streak (5 funkcji)
- [x] **Transakcje** - poziom izolacji SERIALIZABLE/READ COMMITTED (transactions.sql)
- [x] **Testy** - PHPUnit (AuthServiceTest, StatsServiceTest, TrainingServiceTest) + integracyjne (integration_tests.sh)
- [x] **Error Handling** - 400/401/403/404/500 + strony błędów (ErrorHandler)
- [x] **OOP + SOLID** - Repository/Service/Controller pattern
- [x] **Git** - systematyczne commity
- [x] **Dokumentacja** - ERD w README, README.md, .env.example, TESTING.md

---

## 2️⃣ SCHEMAT BAZY DANYCH (ERD)

### Tabele Główne

#### `users`
```sql
id (PK)
username (UNIQUE)
password (hashed)
email (UNIQUE)
imie
nazwisko
waga (float)
wzrost (int)
wiek (int)
plec (enum: M/F/Other)
cel (varchar)
rola (enum: admin/user) DEFAULT 'user'
motyw (enum: light/dark/forWomen) DEFAULT 'light'
created_at
updated_at
```

#### `exercises`
```sql
id (PK)
nazwa (varchar)
opis (text)
kategoria (varchar) -- np. chest, legs, back...
typ (varchar) -- compound, isolation
created_at
```

#### `trainings`
```sql
id (PK)
user_id (FK -> users)
nazwa (varchar)
opis (text)
typ (varchar) -- custom/framework
is_template (boolean) -- czy to gotowy plan
created_at
updated_at
```

#### `training_exercises` -- N:N
```sql
id (PK)
training_id (FK -> trainings)
exercise_id (FK -> exercises)
kolejnosc (int)
series_domyslne (int)
ciezar_domyslny (float)
powtorzenia_domyslne (int)
created_at
```

#### `workout_sessions`
```sql
id (PK)
user_id (FK -> users)
training_id (FK -> trainings)
data (datetime)
czas_trwania (int) -- minuty
notatka (text)
created_at
```

#### `workout_exercises`
```sql
id (PK)
session_id (FK -> workout_sessions)
exercise_id (FK -> exercises)
serie (int)
ciezar (float)
powtorzenia (int)
notatka (text)
created_at
```

#### `user_exercises_favorites` -- N:N
```sql
id (PK)
user_id (FK -> users)
exercise_id (FK -> exercises)
created_at
```

#### `body_measurements`
```sql
id (PK)
user_id (FK -> users)
data (datetime)
waga (float)
wzrost (int)
created_at
```

#### `training_commits` -- GIT-LIKE
```sql
id (PK)
user_id (FK -> users)
training_id (FK -> trainings)
typ_zmian (varchar) -- 'added_exercise', 'removed_exercise', 'updated_exercise'
opis (text) -- commit message
stara_wartosc (text) -- JSON
nowa_wartosc (text) -- JSON
created_at
```

### Relacje
- User → many Trainings (1:N)
- User → many Workout_Sessions (1:N)
- User → many Body_Measurements (1:N)
- Training → many Training_Exercises (1:N)
- Training_Exercises ← → Exercise (N:N)
- Workout_Session → many Workout_Exercises (1:N)
- User → many User_Exercises_Favorites (N:N) + Exercise
- Training → many Training_Commits (1:N)

---

## 3️⃣ ARCHITEKTURA

### Struktura Folderów

```
src/
├── Controllers/
│   ├── AuthController.php              (login, register, logout)
│   ├── DashboardController.php         (main view)
│   ├── TrainingController.php          (CRUD trenigów)
│   ├── ExerciseController.php          (CRUD ćwiczeń)
│   ├── WorkoutController.php           (zapis treningów + commits)
│   ├── StatsController.php             (statystyki, wykresy)
│   ├── UserController.php              (profil, ustawienia, motyw)
│   └── AdminController.php             (zarządzanie userami)
├── Models/
│   ├── User.php                        (entity)
│   ├── Training.php
│   ├── Exercise.php
│   ├── WorkoutSession.php
│   ├── BodyMeasurement.php
│   └── TrainingCommit.php
├── Repositories/
│   ├── BaseRepository.php              (abstract class)
│   ├── UserRepository.php
│   ├── TrainingRepository.php
│   ├── ExerciseRepository.php
│   ├── WorkoutRepository.php
│   ├── StatsRepository.php
│   └── CommitRepository.php
├── Services/
│   ├── AuthService.php                 (logika autentykacji)
│   ├── TrainingService.php             (logika trenigów)
│   ├── StatsService.php                (obliczenia statystyk)
│   ├── ExportService.php               (CSV/PDF)
│   ├── CommitService.php               (tracking zmian)
│   └── BaseService.php                 (abstract class)
├── Views/
│   ├── auth/
│   │   ├── register.html
│   │   └── login.html
│   ├── dashboard/
│   │   ├── dashboard.html
│   │   └── calendar.html
│   ├── training/
│   │   ├── list.html
│   │   ├── create.html
│   │   ├── edit.html
│   │   └── detail.html
│   ├── exercises/
│   │   ├── list.html
│   │   └── create.html
│   ├── admin/
│   │   ├── users.html
│   │   └── user-detail.html
│   ├── user/
│   │   ├── settings.html
│   │   ├── body-measurements.html
│   │   └── stats.html
│   └── error/
│       ├── 400.html
│       ├── 401.html
│       ├── 403.html
│       ├── 404.html
│       └── 500.html
├── Database/
│   ├── schema.sql                      (tabele)
│   ├── views.sql                       (widoki)
│   ├── triggers.sql                    (wyzwalacze)
│   ├── functions.sql                   (funkcje)
│   ├── transactions.sql                (transakcje)
│   └── seeds.sql                       (dane testowe)
├── Config/
│   ├── Database.php                    (PDO connection)
│   ├── Router.php                      (routing)
│   └── Constants.php
├── Utils/
│   ├── Logger.php
│   ├── SessionManager.php
│   ├── PasswordHash.php
│   └── JsonResponse.php
└── Middleware/
    ├── AuthMiddleware.php              (sprawdzenie sesji)
    └── RoleMiddleware.php              (sprawdzenie roli)

tests/
├── Unit/
│   ├── Services/
│   │   ├── AuthServiceTest.php
│   │   ├── StatsServiceTest.php
│   │   └── TrainingServiceTest.php
│   └── Repositories/
│       └── TrainingRepositoryTest.php
├── Integration/
│   ├── AuthEndpointTest.php            (curl)
│   ├── TrainingEndpointTest.php        (curl)
│   └── AdminEndpointTest.php           (curl)
└── Scenarios.md                        (manualne scenariusze testowe)

public/
├── api.php                             (entry point dla API)
├── index.php                           (entry point dla views)
├── styles/
│   ├── main.css
│   ├── responsive.css
│   └── themes.css
└── scripts/
    ├── main.js
    ├── api-client.js
    └── charts.js

docker/
├── php/
│   └── Dockerfile
├── db/
│   └── Dockerfile
└── nginx/
    └── nginx.conf
```

---

## 4️⃣ API ENDPOINTS

### Authentication
```
POST   /api/auth/register
POST   /api/auth/login
POST   /api/auth/logout
POST   /api/auth/change-password
```

### Trainings
```
GET    /api/trainings                   (lista moich)
POST   /api/trainings                   (utwórz trening)
GET    /api/trainings/:id               (szczegóły)
PUT    /api/trainings/:id               (edytuj)
DELETE /api/trainings/:id               (usuń)
GET    /api/trainings/templates         (gotowe plany)
```

### Exercises
```
GET    /api/exercises                   (lista dostępnych)
POST   /api/exercises                   (dodaj własne ćwiczenie)
GET    /api/exercises/favorites         (moje ulubione)
POST   /api/exercises/:id/favorite      (dodaj do ulubionych)
DELETE /api/exercises/:id/favorite      (usuń z ulubionych)
GET    /api/exercises/categories        (lista kategorii)
```

### Workouts (Sessions)
```
POST   /api/workouts                    (zapisz wykonany trening)
GET    /api/workouts                    (historia treningów)
GET    /api/workouts/:id                (szczegóły sesji)
PUT    /api/workouts/:id                (edytuj sesję)
DELETE /api/workouts/:id                (usuń sesję)
```

### Statistics
```
GET    /api/stats                       (wszystkie statystyki usera)
GET    /api/stats/progress/:exercise    (wykres ćwiczenia)
GET    /api/stats/volume                (całkowita objętość)
GET    /api/stats/summary               (podsumowanie)
```

### Body Measurements
```
POST   /api/measurements                (dodaj pomiar)
GET    /api/measurements                (historia pomiarów)
PUT    /api/measurements/:id            (edytuj pomiar)
```

### Admin
```
GET    /api/admin/users                 (lista userów)
PUT    /api/admin/users/:id             (zmień rolę/status)
DELETE /api/admin/users/:id             (usuń usera)
GET    /api/admin/stats                 (statystyki systemu)
```

### User Profile
```
GET    /api/user/profile                (moje dane)
PUT    /api/user/profile                (edytuj profil)
PUT    /api/user/theme                  (zmień motyw)
GET    /api/user/theme                  (pobierz aktualny motyw)
```

### Export
```
GET    /api/export/pdf                  (export PDF)
GET    /api/export/csv                  (export CSV)
```

---

## 5️⃣ WYMOGI BAZY DANYCH

### Widoki (minimum 2)

#### `v_user_stats`
```sql
SELECT 
    u.id, 
    u.username,
    COUNT(DISTINCT ws.id) as liczba_treningow,
    MAX(bm.waga) as aktualna_waga,
    MAX(ws.created_at) as ostatni_trening,
    AVG(ws.czas_trwania) as sredni_czas
FROM users u
LEFT JOIN workout_sessions ws ON u.id = ws.user_id
LEFT JOIN body_measurements bm ON u.id = bm.user_id
GROUP BY u.id, u.username;
```

#### `v_exercise_progress`
```sql
SELECT 
    u.id,
    u.username,
    e.nazwa as cwiczenie,
    MAX(we.ciezar) as max_ciezar,
    COUNT(DISTINCT ws.id) as ile_razy_wykonano,
    MAX(we.created_at) as ostatnie_wykonanie
FROM users u
JOIN workout_sessions ws ON u.id = ws.user_id
JOIN workout_exercises we ON ws.id = we.session_id
JOIN exercises e ON we.exercise_id = e.id
GROUP BY u.id, u.username, e.nazwa, e.id;
```

### Wyzwalacze (minimum 1)

#### `trg_update_stats_after_workout`
```sql
CREATE TRIGGER trg_update_stats_after_workout
AFTER INSERT ON workout_sessions
FOR EACH ROW
BEGIN
    -- Logika: aktualizacja ostatniego treningu usera
    UPDATE users SET updated_at = NOW() WHERE id = NEW.user_id;
END;
```

### Funkcje (minimum 1)

#### `fn_calculate_volume`
```sql
CREATE FUNCTION fn_calculate_volume(p_serie INT, p_ciezar FLOAT, p_powtorzenia INT)
RETURNS FLOAT AS $$
BEGIN
    RETURN p_serie * p_ciezar * p_powtorzenia;
END;
$$ LANGUAGE plpgsql;
```

### Transakcje
```sql
-- Przy zapisywaniu treningu (atomowo)
BEGIN TRANSACTION;
    INSERT INTO workout_sessions (...) VALUES (...);
    INSERT INTO workout_exercises (...) VALUES (...);
    INSERT INTO training_commits (...) VALUES (...);
COMMIT;
```

---

## 6️⃣ TESTOWANIE

### Unit Tests (PHPUnit)
- [ ] AuthService::login() - poprawne dane
- [ ] AuthService::login() - błędne dane
- [ ] TrainingService::create() - walidacja
- [ ] StatsService::calculateVolume() - logika
- [ ] ExerciseRepository::findByCategory() - query

### Integration Tests (curl/bash)
- [ ] POST /api/auth/register - rejestracja
- [ ] POST /api/auth/login - logowanie
- [ ] GET /api/trainings - bez uprawnień (401)
- [ ] POST /api/trainings - tworzenie
- [ ] GET /api/admin/users - admin check (403 dla user)
- [ ] DELETE /api/trainings/:id - brak dostępu (403)

### Scenariusze Testowe
1. **Rejestracja i logowanie** - user register → login → dashboard
2. **CRUD Trenigów** - create → read → update → delete
3. **Zapis treningu** - wybranie treningu → dodanie wyników → zapis (commit)
4. **Role i uprawnienia** - admin może edytować users, user nie
5. **Error handling** - 401 (logout), 403 (brak uprawnień), 404 (not found)
6. **Statystyki** - wykresy loading, dane poprawne
7. **Export** - CSV/PDF generowanie

---

## 7️⃣ ERROR HANDLING

### HTTP Codes
- **400 Bad Request** - validation errors
- **401 Unauthorized** - nie zalogowany / invalid token
- **403 Forbidden** - brak uprawnień
- **404 Not Found** - resource not found
- **500 Internal Server Error** - server error

### Error Response Format
```json
{
    "status": "error",
    "code": 400,
    "message": "Validation failed",
    "errors": {
        "email": "Email is invalid"
    }
}
```

### Error Pages
- `/public/views/error/400.html`
- `/public/views/error/401.html`
- `/public/views/error/403.html`
- `/public/views/error/404.html`
- `/public/views/error/500.html`

---

## 8️⃣ DOKUMENTACJA (obowiązkowa)

- [ ] **ERD** - diagram bazy danych (PNG/SVG + .drawio)
- [ ] **README.md** - ogółem projekt
- [ ] **.env.example** - zmienne środowiskowe
- [ ] **ARCHITECTURE.md** - diagram warstwowy
- [ ] **API.md** - dokumentacja endpointów
- [ ] **TESTING.md** - scenariusze testowe + kroki
- [ ] **CHECKLIST.md** - co udało się zrobić
- [ ] **SETUP.md** - instrukcja docker-compose up
- [ ] **DB_SCHEMA.sql** - pełny schemat bazy

---

## 9️⃣ KOLEJNOŚĆ IMPLEMENTACJI

### FAZA 1: Fundacja (tygodzie 1)
- [ ] Setup Docker (PHP, PostgreSQL, Nginx)
- [ ] Konfiguracja bazy danych
  - [ ] SQL Schema (wszystkie tabele)
  - [ ] Widoki (2x)
  - [ ] Wyzwalacze (1x)
  - [ ] Funkcje (1x)
- [ ] Struktura folderów
- [ ] Klasy bazowe (BaseController, BaseRepository, BaseService)
- [ ] Router i SessionManager

### FAZA 2: Autentykacja (tygodnie 2-3)
- [ ] Rejestracja
- [ ] Logowanie + sesje
- [ ] Middleware do sprawdzania autentykacji
- [ ] Wylogowanie
- [ ] Change password

### FAZA 3: Core Features (tygodnie 4-5)
- [ ] Dashboard
- [ ] CRUD Exercises
- [ ] CRUD Trainings
- [ ] Zapis treningów (WorkoutSessions + Commits)
- [ ] Ćwiczenia ulubione (N:N)

### FAZA 4: Statystyki i Wykresy (tydzień 6)
- [ ] Pobieranie danych z widoków
- [ ] Obliczenia (volume, max, average)
- [ ] Wykresy (Chart.js?)
- [ ] Body Measurements

### FAZA 5: Admin i Extra Features (tydzień 7)
- [ ] Admin Panel - zarządzanie userami
- [ ] Role-based access control
- [ ] Motywy (light/dark/forWomen)
- [ ] Export (CSV/PDF)

### FAZA 6: Testing i Dokumentacja (tydzień 8)
- [ ] Unit Tests (PHPUnit)
- [ ] Integration Tests (curl)
- [ ] Error Handling (400/403/404/500)
- [ ] ERD diagram
- [ ] Wszystkie dokumenty (.md)

### FAZA 7: Responsywność i Polish (tydzień 9)
- [ ] CSS Media Queries
- [ ] Mobile-first design
- [ ] UI/UX refinement
- [ ] Git commits clean

---

## 🔟 NOTATKI

### Zasady SOLID
- **S** - Single Responsibility: każda klasa ma jedną odpowiedzialność
- **O** - Open/Closed: otwarta na rozszerzenie, zamknięta na modyfikację
- **L** - Liskov Substitution: subklasy mogą zastępować klasy bazowe
- **I** - Interface Segregation: wiele małych interfejsów zamiast jednego dużego
- **D** - Dependency Inversion: zależy od abstrakcji, nie od implementacji

### OOP Pattern
- Repository Pattern - abstrakacja dostępu do danych
- Service Pattern - logika biznesowa
- MVC Pattern - separacja concerns

### Git Commits
- `feat: add training CRUD`
- `fix: validation in register form`
- `docs: update README`
- `test: add unit tests for AuthService`
- `refactor: extract common logic to BaseService`

### Bezpieczeństwo - PHP SECURITY BINGO ✅

#### A. SQL Injection & Input Validation
- [ ] **SQL Injection** - Prepared statements / brak konkatenacji SQL
- [ ] **Input Length** - Ograniczam długość wejścia (email, hasło, imię...)
- [ ] **Email Format** - Walidacja formatu email po stronie serwera
- [ ] **Duplikat Email** - Przy rejestracji sprawdzam, czy email jest już w bazie

#### B. Autentykacja - Hasła & Sesje
- [ ] **Password Hash** - Hasła przechowywane jako bcrypt/Argon2 (password_hash)
- [ ] **Password Logging** - Hasła nigdy nie są logowane w logach / errorach
- [ ] **Password in Views** - Hasło nie jest przekazywane do widoków ani echo/var_dump
- [ ] **POST-only Auth** - Metoda login/register przyjmuje dane tylko na POST, GET tylko renderuje widok

#### C. CSRF Protection
- [ ] **CSRF Login** - CSRF token w formularzu logowania
- [ ] **CSRF Register** - CSRF token w formularzu rejestracji
- [ ] **Session Regen** - Po poprawnym logowaniu regeneruję ID sesji
- [ ] **Logout** - Mam poprawne wylogowanie – niszczę sesję użytkownika

#### D. Cookie Security
- [ ] **HttpOnly Flag** - Cookie sesyjne ma flagę HttpOnly
- [ ] **Secure Flag** - Cookie sesyjne ma flagę Secure
- [ ] **SameSite** - Cookie ma ustawione SameSite (np. Lax/Strict)
- [ ] **HTTPS Only** - Logowanie i rejestracja dostępne tylko przez HTTPS

#### E. XSS Protection & Error Handling
- [ ] **Output Escaping** - Dane wyświetlane w widokach są escapowane (ochrona przed XSS)
- [ ] **Stack Trace** - W produkcji nie pokazuję stack trace / surowych błędów użytkownikowi
- [ ] **HTTP Codes** - Zwracam sensowne kody HTTP (np. 400/401/403 przy błędach)
- [ ] **Minimal Data** - Z bazy pobieram tylko minimalny zestaw danych o użytkownika

#### F. Account Security & Logging
- [ ] **Brute Force** - Limit prób logowania / blokada czasowa / CAPTCHA po wielu nieudanych próbach
- [ ] **Password Strength** - Waliduję złożoność hasła (min. długość itd.)
- [ ] **Email Masking** - Nie zdradzam, czy email istnieje – komunikat typu „Email lub hasło niepoprawne"
- [ ] **Audit Logging** - Loguję nieudane próby logowania (bez haseł) do audytu
- [ ] **Singleton Pattern** - UserRepository zarządzany jako singleton

---

## ✅ CHECKLIST - Status Realizacji

### Wymagania Obowiązkowe
- [ ] Docker setup
- [ ] PostgreSQL schema + relacje
- [ ] 2x Widoki SQL
- [ ] 1x Wyzwalacz
- [ ] 1x Funkcja
- [ ] Transakcje
- [ ] OOP + SOLID
- [ ] Testy (PHPUnit + integracyjne)
- [ ] Error Handling 400/403/404/500
- [ ] Responsywność (Media Queries)
- [ ] Git systematyczne commity
- [ ] Dokumentacja kompletna

### Features z Opisu
- [ ] Rejestracja/Logowanie
- [ ] Role (admin/user)
- [ ] Panel Admina
- [ ] CRUD Trenigów
- [ ] CRUD Ćwiczeń
- [ ] Zapis treningów (sessji)
- [ ] Statystyki i wykresy
- [ ] Body Measurements
- [ ] Ulubione ćwiczenia
- [ ] Eksport CSV/PDF
- [ ] Motywy (3x)
- [ ] Responsywność

---

**Last Updated:** 4 stycznia 2026
**Status:** W przygotowaniu → Faza 1 (Setup)
