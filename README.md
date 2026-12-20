# 🏐 VolleyManager — Siatkarski Manager (PlusLiga)

Aplikacja webowa w architekturze warstwowej (**MVC + Service Layer + Repository Pattern**), napisana w **PHP 8.3** z bazą **PostgreSQL 16**, uruchamiana w środowisku **Docker Compose**.

Projekt realizuje symulację tekstową meczów siatkarskich (akcja po akcji) z uwzględnieniem przepisów FIVB (m.in. sety do 25, tie-break do 15, przewaga 2 punktów, wykluczenie pozycji **Libero** z punktowania w ataku i bloku).

---

## 🛠️ Stos technologiczny

- **Backend:** PHP 8.3 (OOP, Enumy, Interfejsy, własny Router z regexem)
- **Baza danych:** PostgreSQL 16 (PDO, transakcje, widok SQL `v_league_standings`)
- **Środowisko:** Docker Compose (`app`, `web/nginx`, `db`, `mailpit`)
- **Frontend:** Vanilla JS (Fetch API / AJAX), CSS3 (zmienne CSS, Dark/Light mode anti-FOUC)
- **Narzędzia i biblioteki:** Composer, PHPUnit, PHPMailer + Mailpit, i18n (PL/EN)

---

## 🚀 Uruchomienie projektu

```bash
git clone [https://github.com/ojakubiec5/VolleyManager.git](https://github.com/ojakubiec5/VolleyManager.git)
cd VolleyManager
cp .env.example .env
docker compose up --build -d
docker compose exec app composer install
```

### Adresy i polecenia pomocnicze

| Usługa / Zadanie | Adres / Polecenie |
| :--- | :--- |
| Aplikacja webowa | `http://localhost:8080` |
| Mailpit (podgląd e-maili z CRON) | `http://localhost:8025` |
| Testy jednostkowe (PHPUnit) | `docker compose exec app ./vendor/bin/phpunit` |
| Zadanie CRON (rozliczenie pensji) | `docker compose exec app php bin/cron.php` |
| Eksport bazy danych (`.sql`) | `docker compose exec -T db pg_dump -U vball_user -d volleyball_db > database/dump.sql` |

---

## 🗄️ Schemat bazy danych (ERD)

```mermaid
erDiagram
    CLUBS ||--o{ PLAYERS : "employs"
    CLUBS ||--o{ MATCHES : "plays_home"
    CLUBS ||--o{ MATCHES : "plays_away"
    MATCHES ||--o{ MATCH_EVENTS : "logs"

    USERS {
        int id PK
        varchar email UK
        varchar password_hash
        varchar role
        varchar avatar_path
    }
    CLUBS {
        int id PK
        varchar name
        int budget
        int points
        int sets_won
        int sets_lost
    }
    PLAYERS {
        int id PK
        int club_id FK
        varchar first_name
        varchar last_name
        varchar position
        int attack_stat
        int block_stat
        int serve_stat
        int receive_stat
        int salary
    }
    MATCHES {
        int id PK
        int home_club_id FK
        int away_club_id FK
        int round
        int home_sets
        int away_sets
        boolean is_played
    }
    MATCH_EVENTS {
        int id PK
        int match_id FK
        int set_number
        int home_points
        int away_points
        text description
    }
```

> Tabela ligowa jest wyliczana z wykorzystaniem widoku SQL `v_league_standings`, a wyniki meczów zapisywane są atomowo w transakcji PostgreSQL (`BEGIN` / `COMMIT` / `ROLLBACK`).

---

## 🔒 Security Bingo

- [x] **SQL Injection:** Wszystkie zapytania parametryzowane przez PDO (`prepare` + `execute`).
- [x] **XSS:** Escape'owanie wyjścia przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- [x] **CSRF:** Ochrona formularzy `POST` tokenem z `random_bytes(32)` weryfikowanym przez `hash_equals()`.
- [x] **Hasła:** Hashowanie `password_hash(..., PASSWORD_BCRYPT)` i weryfikacja `password_verify()`.
- [x] **Sesje:** Flagi `HttpOnly` i `SameSite=Strict`, regeneracja ID po zalogowaniu (`session_regenerate_id(true)`).
- [x] **RBAC:** Kontrola ról (`USER` / `ADMIN`) po stronie backendu (`401` / `403`).
- [x] **Bezpieczny upload:** Weryfikacja rzeczywistego typu MIME (`finfo`), limit 2 MB, losowe nazwy plików.
- [x] **Sekrety:** Konfiguracja bazy i SMTP pobierana wyłącznie ze zmiennych środowiskowych (`.env` w `.gitignore`).

---

## ♿ Raport dostępności (WCAG)

- **Kontrast i motywy:** Tryb **Dark / Light mode** (`data-theme`) z zapisem w `localStorage`, respektowaniem `prefers-color-scheme` oraz skryptem anti-FOUC w `<head>`.
- **Semantyka i formularze:** Znaczniki HTML5 (`<header>`, `<nav>`, `<main>`, `<footer>`), powiązane etykiety `<label for="...">` oraz komunikaty błędów z `role="alert"`.
- **Nawigacja klawiaturą:** Wyraźny pierścień fokusu (`:focus-visible`) oraz obsługiwany z klawiatury przełącznik motywu.
- **Wielojęzyczność (i18n):** Pełna obsługa przełączania języka **PL / EN** z atrybutem `lang` na znaczniku `<html>`.
