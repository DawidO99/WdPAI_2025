# DevLift 🏋️

**Commit Your Workout. Refactor Your Body.**

Aplikacja do planowania i śledzenia treningów siłowych. Projekt zaliczeniowy z przedmiotu Wstęp do Projektowania Aplikacji Internetowych (WdPAI).

---

## ✅ Checklista Wymagań

### Technologie
- [x] Docker + Docker Compose
- [x] GIT (systematyczne commity)
- [x] HTML5
- [x] CSS (własne style, bez frameworków)
- [x] JavaScript + Fetch API
- [x] PHP obiektowy (bez frameworka)
- [x] PostgreSQL

### Architektura
- [x] Wzorzec MVC (Controller → Service → Repository)
- [x] Bezpieczeństwo (CSRF, bcrypt, prepared statements, XSS protection)
- [x] Zasady SOLID (Single Responsibility w warstwach)

### Design
- [x] Responsywność (CSS media queries: 480px, 768px, 1024px)
- [x] Estetyka (3 motywy: Light, Dark, ForWomen)

### Funkcjonalności
- [x] Rejestracja użytkowników
- [x] Logowanie / wylogowanie
- [x] Utrzymanie sesji (idle timeout, max lifetime)
- [x] System ról (admin/user)
- [x] Zarządzanie użytkownikami (panel admina)
- [x] CRUD treningów
- [x] Zapis sesji treningowych
- [x] Statystyki i wykresy
- [x] Pomiary ciała (BMI)
- [x] Eksport danych (CSV, PDF)

### Baza Danych
- [x] Relacja 1:N (users → trainings, users → workouts)
- [x] Relacja N:M (trainings ↔ exercises przez training_exercises)
- [ ] Relacja 1:1 (opcjonalna - nie zaimplementowana)
- [x] Minimum 2 widoki SQL (v_user_stats, v_exercise_progress, v_training_summary)
- [x] Minimum 1 wyzwalacz (3 triggery)
- [x] Minimum 1 funkcja (5 funkcji)
- [x] Transakcje z poziomami izolacji
- [x] JOINy (16+ zapytań)
- [x] 3 postacie normalne
- [x] Eksport SQL z danymi

### Dokumentacja
- [x] README.md
- [x] Diagram ERD (PNG + źródło)
- [x] Screeny aplikacji
- [x] Architektura warstwowa
- [x] Instrukcja uruchomienia
- [x] .env.example
- [x] Scenariusz testowy

### Testy
- [x] PHPUnit (3 testy jednostkowe)
- [x] Testy integracyjne (curl/bash)
- [x] Strony błędów (400, 401, 403, 404, 500)

---

## 📋 Opis Projektu

DevLift to nowoczesna aplikacja webowa wspierająca użytkowników w:
- Monitorowaniu postępów treningowych
- Planowaniu indywidualnych treningów
- Śledzeniu wyników i statystyk
- Zarządzaniu danymi ciała (waga, BMI)

### Główne Funkcjonalności

| Funkcja | Opis |
|---------|------|
| 🔐 Autentykacja | Rejestracja, logowanie, sesje |
| 👥 Role | System ról (admin/user) |
| 📊 Dashboard | Panel użytkownika z podsumowaniem |
| 💪 Treningi | CRUD planów treningowych |
| 🏃 Sesje | Zapisywanie wykonanych treningów |
| 📈 Statystyki | Wykresy, progres, objętość |
| ⚖️ Pomiary | Waga, wzrost, BMI |
| 🎨 Motywy | Light, Dark, ForWomen |
| 📤 Eksport | CSV, PDF |

---

## 🛠️ Technologie

| Technologia | Wersja |
|-------------|--------|
| PHP | 8.0+ |
| PostgreSQL | 14+ |
| Docker | 20+ |
| Nginx | 1.21+ |
| JavaScript | ES6+ |
| Chart.js | 4.x |

---

## 🚀 Instalacja

### Wymagania
- Docker + Docker Compose
- Git

### Krok po kroku

```bash
# 1. Klonuj repozytorium
git clone https://github.com/your-username/devlift.git
cd devlift

# 2. Skopiuj plik konfiguracyjny
cp .env.example .env

# 3. Uruchom kontenery
docker compose up -d

# 4. Zainicjalizuj bazę danych
docker compose exec db psql -U docker -d devlift -f /docker-entrypoint-initdb.d/init.sql

# 5. Otwórz w przeglądarce
open http://localhost:8080
```

### Domyślne konta

| Rola | Username | Hasło |
|------|----------|-------|
| Admin | admin | admin123 |
| User | user | user123 |

---

## 📁 Struktura Projektu

```
WdPAI_2025/
├── docker/                     # Konfiguracja Docker
│   ├── php/Dockerfile
│   ├── db/Dockerfile
│   └── nginx/Dockerfile
├── docs/                       # Dokumentacja
│   └── screenshots/           # Screeny + ERD
│       └── ERD.png            # Diagram ERD
├── public/                     # Pliki publiczne
│   ├── views/                 # HTML
│   ├── styles/                # CSS
│   └── scripts/               # JavaScript
├── src/                        # Kod PHP
│   ├── Config/                # Konfiguracja
│   ├── Controller/            # Kontrolery (8)
│   ├── Service/               # Serwisy (8)
│   ├── Repository/            # Repozytoria (5)
│   ├── Middleware/            # Auth, Role
│   ├── Model/                 # Encje (6)
│   ├── Exception/             # Wyjątki (5)
│   ├── Utils/                 # Narzędzia
│   └── Database/              # SQL (schema, views, triggers, functions)
├── tests/                      # Testy
│   ├── Unit/                  # PHPUnit
│   └── integration_tests.sh   # Bash/curl
├── scripts/                    # Skrypty pomocnicze
├── docker-compose.yaml
├── .env.example
└── README.md
```

---

## 🏗️ Architektura Aplikacji

```
┌─────────────────────────────────────────────────────────────┐
│                      FRONTEND (Browser)                      │
│  ┌─────────┐  ┌─────────┐  ┌─────────┐  ┌─────────────────┐ │
│  │  HTML5  │  │   CSS   │  │   JS    │  │   Fetch API     │ │
│  └─────────┘  └─────────┘  └─────────┘  └─────────────────┘ │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼ HTTP/JSON
┌─────────────────────────────────────────────────────────────┐
│                         NGINX                                │
│                    (Reverse Proxy)                           │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                      BACKEND (PHP-FPM)                       │
│  ┌──────────────────────────────────────────────────────┐   │
│  │                    ROUTING LAYER                      │   │
│  │                     (routing.php)                     │   │
│  └──────────────────────────────────────────────────────┘   │
│                              │                               │
│  ┌──────────────────────────────────────────────────────┐   │
│  │                   MIDDLEWARE LAYER                    │   │
│  │         AuthMiddleware  │  RoleMiddleware             │   │
│  └──────────────────────────────────────────────────────┘   │
│                              │                               │
│  ┌──────────────────────────────────────────────────────┐   │
│  │                   CONTROLLER LAYER                    │   │
│  │   Auth │ Training │ Workout │ Stats │ Admin │ Export  │   │
│  └──────────────────────────────────────────────────────┘   │
│                              │                               │
│  ┌──────────────────────────────────────────────────────┐   │
│  │                    SERVICE LAYER                      │   │
│  │   AuthService │ TrainingService │ WorkoutService      │   │
│  └──────────────────────────────────────────────────────┘   │
│                              │                               │
│  ┌──────────────────────────────────────────────────────┐   │
│  │                   REPOSITORY LAYER                    │   │
│  │  UserRepo │ TrainingRepo │ WorkoutRepo │ ExerciseRepo │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼ SQL/PDO
┌─────────────────────────────────────────────────────────────┐
│                      PostgreSQL                              │
│  ┌─────────┐  ┌─────────┐  ┌─────────┐  ┌─────────────────┐ │
│  │ Tables  │  │  Views  │  │Triggers │  │   Functions     │ │
│  └─────────┘  └─────────┘  └─────────┘  └─────────────────┘ │
└─────────────────────────────────────────────────────────────┘
```

### Warstwy aplikacji:
1. **Routing** - mapowanie URL → Controller
2. **Middleware** - autentykacja, autoryzacja
3. **Controller** - obsługa HTTP, walidacja
4. **Service** - logika biznesowa
5. **Repository** - dostęp do bazy danych
6. **Model** - encje danych

---

## 🗄️ Baza Danych

### Diagram ERD

![Diagram ERD](docs/screenshots/ERD.png)

### Tabele

| Tabela | Opis | Relacje |
|--------|------|---------|
| `users` | Użytkownicy | 1:N → workout_sessions, body_measurements |
| `trainings` | Szablony treningów | N:N → exercises (przez training_exercises) |
| `exercises` | Ćwiczenia | N:N → trainings, workout_sessions |
| `workout_sessions` | Sesje treningowe | N:1 → users, N:N → exercises |
| `workout_exercises` | Ćwiczenia w sesji | N:1 → workout_sessions, exercises |
| `training_exercises` | Ćwiczenia w szablonie | N:1 → trainings, exercises |
| `body_measurements` | Pomiary ciała | N:1 → users |
| `training_commits` | Historia zmian | Audit log |

### Widoki SQL

| Widok | Opis |
|-------|------|
| `v_user_stats` | Statystyki użytkownika (treningi, waga, objętość) |
| `v_exercise_progress` | Progres ćwiczeń (max ciężar, wykonania) |
| `v_training_summary` | Podsumowanie treningów |

### Wyzwalacze

| Trigger | Tabela | Opis |
|---------|--------|------|
| `trg_update_user_after_workout` | workout_sessions | Aktualizuje updated_at użytkownika |
| `trg_log_training_changes` | training_exercises | Loguje zmiany do training_commits |
| `trg_validate_workout_exercise` | workout_exercises | Waliduje dane (serie > 0, itp.) |

### Funkcje

| Funkcja | Opis |
|---------|------|
| `fn_calculate_volume(serie, ciężar, powtórzenia)` | Oblicza objętość |
| `fn_get_user_total_volume(user_id)` | Całkowita objętość użytkownika |
| `fn_calculate_bmi(waga, wzrost)` | Oblicza BMI |
| `fn_get_user_workout_streak(user_id)` | Liczba dni treningów z rzędu |

---

## 📸 Zrzuty Ekranu

Screenshots znajdują się w folderze [docs/screenshots/](docs/screenshots/):

### Autoryzacja
- **Logowanie** - `login.png`
- **Rejestracja** - `register.png`

### Dashboard użytkownika
- **Dashboard główny** - `dashboard.png`, `dashboard2.png`
- **Dodawanie treningu** - `AddTraining.png`
- **Dodawanie wagi** - `AddWeight.png`
- **Lista ćwiczeń** - `Exercices.png`
- **Statystyki** - `Stats.png`
- **Eksport danych** - `Export.png`
- **Raport** - `Raport.png`, `RaportPrint.png`

### Motywy
- **Motyw kobiecy** - `ForWomen.png`
- **Motyw jasny** - `White.png`

### Panel administratora
- **Dashboard admina** - `AdminDashboard.png`
- **Zarządzanie użytkownikami** - `AdminPanelUsers.png`
- **Zarządzanie ćwiczeniami** - `AdminPanelExercices.png`
- **Statystyki systemowe** - `AdminPanelStats.png`

### Baza danych
- **Diagram ERD** - `ERD.png`

---

## 🧪 Testowanie

### Unit Tests (PHPUnit)

```bash
# Wszystkie testy
docker compose exec php vendor/bin/phpunit

# Tylko unit testy
docker compose exec php vendor/bin/phpunit --testsuite Unit
```

### Integration Tests (Curl)

```bash
chmod +x tests/integration_tests.sh
./tests/integration_tests.sh
```

### Scenariusze manualne

Zobacz [tests/TESTING.md](tests/TESTING.md)

### Scenariusze testowe SQL

#### Widoki
```sql
-- v_user_stats: statystyki użytkownika
SELECT * FROM v_user_stats WHERE user_id = 1;

-- v_exercise_progress: progres ćwiczeń
SELECT * FROM v_exercise_progress WHERE user_id = 1 ORDER BY max_weight DESC;

-- v_training_summary: podsumowanie treningów
SELECT * FROM v_training_summary;
```

#### Triggery
```sql
-- trg_update_user_after_workout: aktualizacja timestamps
INSERT INTO workout_sessions (user_id, date, notes) VALUES (1, NOW(), 'Test');
SELECT updated_at FROM users WHERE id = 1; -- zmienione

-- trg_validate_workout_exercise: walidacja
INSERT INTO workout_exercises (workout_session_id, exercise_id, sets, reps, weight)
VALUES (1, 1, -1, 10, 50); -- BŁĄD: sets musi być > 0
```

#### Funkcje
```sql
-- fn_calculate_volume: oblicz objętość
SELECT fn_calculate_volume(4, 100.0, 8); -- = 3200

-- fn_get_user_total_volume: całkowita objętość
SELECT fn_get_user_total_volume(1);

-- fn_calculate_bmi: oblicz BMI
SELECT fn_calculate_bmi(80.0, 180); -- = 24.69

-- fn_get_user_workout_streak: streak dni
SELECT fn_get_user_workout_streak(1);
```

#### Transakcje
```sql
-- Przykład transakcji z izolacją
BEGIN;
SET TRANSACTION ISOLATION LEVEL SERIALIZABLE;
-- operacje...
COMMIT;
```

---

## 📚 API Endpoints

### Autentykacja
```
POST   /api/auth/register      # Rejestracja
POST   /api/auth/login         # Logowanie
POST   /api/auth/logout        # Wylogowanie
GET    /api/auth/me            # Aktualny użytkownik
```

### Treningi
```
GET    /api/trainings          # Lista treningów
POST   /api/trainings          # Utwórz trening
GET    /api/trainings/:id      # Szczegóły treningu
PUT    /api/trainings/:id      # Aktualizuj trening
DELETE /api/trainings/:id      # Usuń trening
```

### Ćwiczenia
```
GET    /api/exercises          # Lista ćwiczeń
GET    /api/exercises/categories
POST   /api/exercises          # Dodaj ćwiczenie
```

### Sesje treningowe
```
GET    /api/workouts           # Historia treningów
POST   /api/workouts           # Zapisz trening
GET    /api/workouts/:id       # Szczegóły sesji
```

### Statystyki
```
GET    /api/stats              # Statystyki użytkownika
GET    /api/stats/exercises    # Progres ćwiczeń
```

### Pomiary ciała
```
GET    /api/measurements       # Lista pomiarów
POST   /api/measurements       # Dodaj pomiar
GET    /api/measurements/stats # Statystyki pomiarów
GET    /api/measurements/chart # Dane do wykresu
```

---

## 🔒 Bezpieczeństwo

- ✅ Password hashing (bcrypt)
- ✅ CSRF protection
- ✅ SQL Injection prevention (PDO prepared statements)
- ✅ XSS protection (htmlspecialchars)
- ✅ Session regeneration
- ✅ Brute force protection
- ✅ Role-based access control

---

## 👨‍💻 Autorzy

- Dawid - Projekt WdPAI 2025

---

## 📄 Licencja

MIT License