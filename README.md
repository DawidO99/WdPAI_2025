# DevLift 🏋️

**Commit Your Workout. Refactor Your Body.**

Aplikacja do planowania i śledzenia treningów siłowych. Projekt zaliczeniowy z przedmiotu Wstęp do Projektowania Aplikacji Internetowych (WdPAI).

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
devlift/
├── docker/                 # Konfiguracja Docker
│   ├── php/               # PHP-FPM
│   ├── db/                # PostgreSQL
│   └── nginx/             # Nginx
├── public/                 # Pliki publiczne
│   ├── views/             # Szablony HTML
│   ├── styles/            # CSS
│   └── scripts/           # JavaScript
├── src/                    # Kod źródłowy PHP
│   ├── Config/            # Konfiguracja
│   ├── Controller/        # Kontrolery
│   ├── Model/             # Modele
│   ├── Repository/        # Repozytoria (SQL)
│   ├── Service/           # Logika biznesowa
│   ├── Middleware/        # Middleware
│   ├── Exception/         # Wyjątki
│   ├── Utils/             # Narzędzia
│   └── Database/          # Skrypty SQL
├── tests/                  # Testy
│   ├── Unit/              # Testy jednostkowe
│   └── Integration/       # Testy integracyjne
├── logs/                   # Logi aplikacji
├── docker-compose.yaml
├── composer.json
├── phpunit.xml
└── README.md
```

---

## 🗄️ Baza Danych

### Diagram ERD

```
┌─────────────┐     ┌──────────────────┐     ┌─────────────┐
│   users     │────<│ workout_sessions │>────│  trainings  │
└─────────────┘     └──────────────────┘     └─────────────┘
       │                    │                      │
       │                    │                      │
       ▼                    ▼                      ▼
┌─────────────┐     ┌──────────────────┐     ┌─────────────┐
│body_measure │     │workout_exercises │     │training_exer│
└─────────────┘     └──────────────────┘     └─────────────┘
                           │                      │
                           │                      │
                           ▼                      ▼
                    ┌─────────────┐         ┌─────────────┐
                    │  exercises  │<────────│  (N:N)      │
                    └─────────────┘         └─────────────┘
```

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