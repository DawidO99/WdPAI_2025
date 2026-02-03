# DevLift - Scenariusze Testowe

## 📋 Scenariusze Manualne

---

### Scenariusz 1: Rejestracja i Logowanie

**Cel:** Sprawdzenie procesu rejestracji i logowania użytkownika.

**Kroki:**
1. Otwórz stronę `/register`
2. Wypełnij formularz rejestracji:
   - Username: `testuser123`
   - Email: `test@example.com`
   - Password: `password123`
   - Imię: `Jan`
   - Nazwisko: `Kowalski`
3. Kliknij "Zarejestruj"
4. Sprawdź czy przekierowano na `/login`
5. Zaloguj się podając dane z rejestracji
6. Sprawdź czy przekierowano na dashboard

**Oczekiwany rezultat:**
- ✅ Użytkownik zarejestrowany w bazie danych
- ✅ Sesja utworzona po logowaniu
- ✅ Dashboard wyświetla imię użytkownika

**Przypadki negatywne:**
- ❌ Rejestracja z istniejącym username → błąd "Username already exists"
- ❌ Rejestracja z istniejącym email → błąd "Email already exists"
- ❌ Logowanie z błędnym hasłem → błąd "Invalid username or password"

---

### Scenariusz 2: CRUD Treningów

**Cel:** Sprawdzenie operacji Create, Read, Update, Delete dla treningów.

**Prekondycje:** Użytkownik zalogowany

**Kroki - Create:**
1. Na dashboardzie kliknij "➕ Nowy Trening"
2. Wprowadź nazwę: "Push Day"
3. Dodaj ćwiczenia z listy (np. Bench Press, Shoulder Press)
4. Kliknij "Zapisz"
5. Sprawdź czy trening pojawił się na liście

**Kroki - Read:**
1. Kliknij na trening z listy
2. Sprawdź czy wyświetlają się szczegóły (nazwa, ćwiczenia)

**Kroki - Update:**
1. Kliknij "Edytuj" przy treningu
2. Zmień nazwę na "Push Day - Heavy"
3. Dodaj/usuń ćwiczenie
4. Zapisz zmiany
5. Sprawdź czy zmiany zostały zapisane

**Kroki - Delete:**
1. Kliknij "Usuń" przy treningu
2. Potwierdź usunięcie
3. Sprawdź czy trening zniknął z listy

**Oczekiwany rezultat:**
- ✅ Wszystkie operacje CRUD działają poprawnie
- ✅ Lista treningów aktualizuje się w czasie rzeczywistym

---

### Scenariusz 3: Zapis Treningu (Workout Session)

**Cel:** Sprawdzenie zapisu wykonanego treningu z wynikami.

**Prekondycje:** Użytkownik zalogowany, istnieje minimum 1 trening

**Kroki:**
1. Na dashboardzie kliknij "🏋️ Zapisz Trening"
2. Wybierz trening z listy (lub "Quick Workout")
3. Dla każdego ćwiczenia wprowadź:
   - Serie: 3
   - Ciężar: 100 kg
   - Powtórzenia: 10
4. Dodaj notatkę: "Świetny trening!"
5. Ustaw czas trwania: 60 min
6. Kliknij "Zapisz"
7. Sprawdź czy trening pojawił się w historii

**Oczekiwany rezultat:**
- ✅ Sesja zapisana w bazie danych
- ✅ Objętość obliczona (3 × 100 × 10 = 3000 kg)
- ✅ Trening widoczny w historii
- ✅ Statystyki zaktualizowane

---

### Scenariusz 4: Role i Uprawnienia

**Cel:** Sprawdzenie uprawnień admina i zwykłego użytkownika.

**Kroki - Admin:**
1. Zaloguj jako admin (admin/admin123)
2. Sprawdź czy widoczny jest przycisk "Panel Admina"
3. Przejdź do panelu admina
4. Sprawdź czy widoczna jest lista użytkowników
5. Zmień rolę użytkownika
6. Usuń testowego użytkownika

**Kroki - User:**
1. Zaloguj jako zwykły user
2. Sprawdź czy NIE widoczny jest przycisk "Panel Admina"
3. Spróbuj wejść na `/api/admin/users` (przez URL)

**Oczekiwany rezultat:**
- ✅ Admin widzi panel admina
- ✅ Admin może zarządzać użytkownikami
- ✅ User NIE widzi panelu admina
- ✅ User otrzymuje 403 przy próbie dostępu do endpointów admina

---

### Scenariusz 5: Błędy HTTP

**Cel:** Sprawdzenie obsługi błędów.

**Kroki:**
1. **404:** Wejdź na nieistniejący URL `/nonexistent`
2. **401:** Wyloguj się, spróbuj wejść na `/api/trainings`
3. **403:** Jako user spróbuj wejść na `/api/admin/users`
4. **400:** Wyślij niepoprawny JSON do API

**Oczekiwany rezultat:**
- ✅ Strona 404 z ładnym wyglądem i linkiem powrotu
- ✅ Strona 401 z linkiem do logowania
- ✅ Strona 403 z informacją o braku uprawnień
- ✅ Strona 400 z informacją o błędzie walidacji

---

### Scenariusz 6: Statystyki i Wykresy

**Cel:** Sprawdzenie czy statystyki i wykresy działają poprawnie.

**Prekondycje:** Użytkownik ma minimum 3 zapisane treningi

**Kroki:**
1. Na dashboardzie sprawdź sekcję statystyk
2. Sprawdź czy wyświetla się:
   - Liczba treningów
   - Całkowita objętość
   - Ostatni trening
3. Otwórz modal ze statystykami ćwiczenia
4. Sprawdź czy wykres progresu się ładuje

**Oczekiwany rezultat:**
- ✅ Wszystkie statystyki poprawnie obliczone
- ✅ Wykres wyświetla dane historyczne
- ✅ Dane aktualizują się po nowym treningu

---

### Scenariusz 7: Dane Ciała i BMI

**Cel:** Sprawdzenie funkcji pomiarów ciała.

**Kroki:**
1. Kliknij "⚖️ Dane Ciała"
2. Dodaj pomiar:
   - Waga: 80 kg
   - Wzrost: 180 cm
3. Sprawdź obliczone BMI (powinno być ~24.7)
4. Sprawdź kategorię BMI (norma)
5. Dodaj kolejny pomiar z inną wagą
6. Sprawdź wykres wagi

**Oczekiwany rezultat:**
- ✅ BMI obliczone poprawnie
- ✅ Wskaźnik BMI pokazuje właściwą pozycję
- ✅ Wykres wagi pokazuje trend
- ✅ Statystyki (min, max, średnia) poprawne

---

### Scenariusz 8: Motywy (Themes)

**Cel:** Sprawdzenie przełączania motywów.

**Kroki:**
1. Sprawdź aktualny motyw
2. Kliknij ikonę słońca/księżyca
3. Przełącz na motyw ciemny
4. Sprawdź czy wszystkie elementy zmieniły kolor
5. Przełącz na motyw "ForWomen" (różowy)
6. Odśwież stronę - sprawdź czy motyw się zapisał

**Oczekiwany rezultat:**
- ✅ Motyw zmienia się natychmiast
- ✅ Wszystkie komponenty reagują na zmianę
- ✅ Motyw zapisuje się w sesji/bazie
- ✅ Motyw utrzymuje się po odświeżeniu

---

### Scenariusz 9: Eksport Danych

**Cel:** Sprawdzenie eksportu do CSV i PDF.

**Prekondycje:** Użytkownik ma zapisane treningi

**Kroki - CSV:**
1. Przejdź do sekcji eksportu
2. Kliknij "Eksport CSV"
3. Sprawdź pobrany plik
4. Otwórz w arkuszu kalkulacyjnym

**Kroki - PDF:**
1. Kliknij "Eksport PDF"
2. Sprawdź pobrany plik
3. Otwórz w czytniku PDF

**Oczekiwany rezultat:**
- ✅ CSV zawiera wszystkie dane treningów
- ✅ CSV poprawnie formatuje polskie znaki
- ✅ PDF generuje się poprawnie
- ✅ PDF zawiera tabelę z danymi

---

### Scenariusz 10: Responsywność

**Cel:** Sprawdzenie RWD na różnych urządzeniach.

**Kroki:**
1. Otwórz stronę w przeglądarce
2. Użyj DevTools → Toggle Device Toolbar
3. Sprawdź na szerokościach:
   - Mobile: 375px (iPhone)
   - Tablet: 768px (iPad)
   - Desktop: 1920px

**Elementy do sprawdzenia:**
- [ ] Nawigacja (hamburger menu na mobile)
- [ ] Karty treningów (układ kolumnowy)
- [ ] Modale (pełna szerokość na mobile)
- [ ] Formularze (czytelność inputów)
- [ ] Przyciski (wielkość dotykowa)

**Oczekiwany rezultat:**
- ✅ Wszystkie elementy czytelne na każdym rozmiarze
- ✅ Brak poziomego scrollowania
- ✅ Przyciski dotykowe min. 44x44px na mobile

---

## 🔧 Automatyczne Testy

### Unit Tests (PHPUnit)
```bash
docker compose exec php vendor/bin/phpunit --testsuite Unit
```

### Integration Tests (Bash/Curl)
```bash
chmod +x tests/integration_tests.sh
./tests/integration_tests.sh
```

---

## 📊 Metryki Jakości

| Metryka | Cel | Status |
|---------|-----|--------|
| Unit Test Coverage | > 60% | ⏳ |
| Integration Tests Pass Rate | 100% | ⏳ |
| Manual Scenarios Pass Rate | 100% | ⏳ |
| Error Pages | 5/5 | ✅ |
| WCAG Accessibility | A | ⏳ |
