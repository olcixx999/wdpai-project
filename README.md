# Nazwa projektu

Jedno zdanie: jaki problem rozwiązujemy, dla kogo i w jaki sposób.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona startowa | Krótki opis funkcji |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.4 |
| Serwer HTTP | Nginx |
| Konteneryzacja | Docker Compose |

## Szybki start

```bash
git clone https://github.com/olcixx999/wdpai-project.git
cd wdpai-project
cp .env.example .env
docker compose up --build -d
```

Aplikacja: http://localhost:8080 · pgAdmin: http://localhost:5050 · Mailpit: http://localhost:8025

## Baza danych (ERD)

```mermaid
erDiagram
    person ||--o| student : "jest uczniem"
    person ||--o| teacher : "jest lektorem"
    person ||--o{ guardianship : "jest opiekunem"
    student ||--o{ guardianship : "ma opiekuna"
    person |o--o{ billing_profile : "płaci jako"
    billing_profile ||--o{ student : "płaci za"
    course ||--o{ study_group : "ma grupy"
    level ||--o{ study_group : "poziom"
    teacher |o--o{ study_group : "prowadzi"
    study_group ||--o{ enrollment : "zapisy"
    student ||--o{ enrollment : "zapisy"
    person ||--o| user_account : "loguje się jako"
    user_account ||--|{ user_role : "ma role"
    user_account |o--o{ audit_log : "wykonał"
    study_group ||--o{ schedule_rule : "plan tygodnia"
    room ||--o{ schedule_rule : "sala"
    study_group ||--o{ lesson : "zajęcia"
    schedule_rule |o--o{ lesson : "wygenerowane z"
    room ||--o{ lesson : "odbywa się w"
    teacher |o--o{ lesson : "prowadzi"
    lesson ||--o{ attendance : "obecność"
    student ||--o{ attendance : "obecność"
    attendance_status ||--o{ attendance : "status"
    user_account |o--o{ attendance : "zaznaczył"

    person {
        integer id PK
        varchar first_name
        varchar last_name
        date date_of_birth "opcjonalna; pełnoletność liczona z daty"
        varchar email UK "unikalny bez względu na wielkość liter"
        varchar phone
        varchar photo_path
        timestamptz created_at
    }
    student {
        integer person_id PK, FK
        integer billing_profile_id FK
        date enrolled_at
    }
    teacher {
        integer person_id PK, FK
        date hired_on
        boolean active
    }
    guardianship {
        integer guardian_id PK, FK
        integer student_id PK, FK
        varchar relation "mother | father | legal_guardian | other"
        boolean can_view_finances
        date valid_from
        date valid_to
    }
    billing_profile {
        integer id PK
        varchar name
        integer payer_person_id FK "NULL = firma lub brak osoby"
        varchar company_name
        varchar email
        timestamptz created_at
    }
    course {
        integer id PK
        varchar name UK
        varchar language
    }
    level {
        integer id PK
        varchar code UK "A1 ... C2"
        smallint sort_order UK
    }
    study_group {
        integer id PK
        integer course_id FK
        integer level_id FK
        integer teacher_id FK
        varchar name
        smallint capacity "większa od 0"
        date starts_on
        date ends_on
    }
    enrollment {
        integer id PK
        integer group_id FK
        integer student_id FK
        date enrolled_on
        date left_on "NULL = zapis aktywny"
    }
    user_account {
        integer id PK
        integer person_id FK, UK "jedno konto na osobę"
        varchar password_hash "tylko hash z password_hash()"
        boolean active
        timestamptz last_login_at
        timestamptz created_at
    }
    user_role {
        integer user_id PK, FK
        varchar role PK "ADMIN | SECRETARY | TEACHER | PARENT | STUDENT"
    }
    audit_log {
        bigint id PK
        integer user_id FK "NULL = konto usunięte"
        varchar action
        varchar entity_type
        integer entity_id
        jsonb details
        inet ip_address
        timestamptz created_at
    }
    room {
        integer id PK
        varchar name UK
        smallint capacity
    }
    schedule_rule {
        integer id PK
        integer group_id FK
        integer room_id FK
        smallint weekday "1 = poniedziałek ... 7 = niedziela"
        time starts_at
        time ends_at
        date valid_from
        date valid_to
    }
    lesson {
        integer id PK
        integer group_id FK
        integer schedule_rule_id FK "NULL = zajęcia dodane ręcznie"
        integer room_id FK
        integer teacher_id FK
        timestamptz starts_at
        timestamptz ends_at
        varchar status "planned | held | cancelled"
    }
    attendance_status {
        varchar code PK "present | late | absent_excused | absent_unexcused"
        varchar label UK
        boolean billable "czy zajęcia są płatne mimo statusu"
        smallint sort_order UK
    }
    attendance {
        integer lesson_id PK,FK
        integer student_id PK,FK
        varchar status_code FK
        integer marked_by FK
        timestamptz marked_at
    }
```

### Najważniejsze decyzje

- **Każdy człowiek to jeden wiersz `person`.** Rola (uczeń, lektor) to osobna tabela 1:1, więc jedna osoba może być jednocześnie np. dorosłym uczniem i rodzicem.
- **Opiekun ↔ uczeń to wiele-do-wielu (`guardianship`).** Rodzic jest zapisany raz i połączony z rodzeństwem.
- **Płatnik jest oddzielony od rodzica (`billing_profile`).** Płacić może rodzic, dziadek, firma albo dorosły uczeń. Rodzeństwo ma wspólny profil.
- **Pełnoletność nie jest zapisywana**, tylko liczona z `date_of_birth`.
- **Jeden aktywny zapis** ucznia w grupie: częściowy indeks unikalny `WHERE left_on IS NULL`.
- Tabela grup nazywa się `study_group`, bo `group` jest słowem zastrzeżonym w SQL.
- **Konto należy do osoby, nie do roli** (`user_account` 1:1 z `person`, e-mail logowania to `person.email`). Role (`user_role`) mówią, *co* wolno; relacje (opiekun, zapis do grupy) mówią, *czyje* dane widać. Jedna osoba może mieć kilka ról.
- **`audit_log`** zapisuje logowania, wylogowania i zmiany danych; wiersze tylko się dopisuje.
- **Reguła planu generuje prawdziwe zajęcia.** Funkcja SQL `generate_lessons(rule_id)` tworzy wiersz `lesson` dla każdego pasującego dnia tygodnia (czas lokalny Europe/Warsaw, także po zmianie czasu). Odwołanie lub przeniesienie jednych zajęć nie zmienia reguły. Ponowne wywołanie nic nie dubluje (`UNIQUE (schedule_rule_id, starts_at)`).
- **Brak nakładania się zajęć** pilnuje sama baza: ograniczenia `EXCLUDE USING gist` (rozszerzenie `btree_gist`) dla sali i dla lektora na zakresie czasu `tstzrange`. Odwołane zajęcia nie blokują terminu.
- **Obecność decyduje o pieniądzach.** `attendance_status.billable` mówi, czy zajęcia są płatne (nieobecność usprawiedliwiona nie, nieusprawiedliwiona tak); z tego korzystają opłaty i wypłaty lektorów. Jeden wiersz na ucznia i zajęcia (klucz `lesson_id + student_id`), ponowny zapis aktualizuje wiersz. Lista uczniów zajęć to zapisy aktywne w dniu zajęć, więc osoba dołączająca w trakcie roku nie widnieje na wcześniejszych zajęciach. Zapisanie obecności oznacza zajęcia jako `held`.

### Akcje `ON DELETE`

| Klucz obcy | Akcja | Uzasadnienie |
|---|---|---|
| `student.person_id` → `person` | `CASCADE` | dane ucznia to tylko rozszerzenie osoby |
| `teacher.person_id` → `person` | `CASCADE` | j.w. |
| `guardianship` → `person` / `student` | `CASCADE` | to tylko powiązanie dwóch osób |
| `student.billing_profile_id` → `billing_profile` | `RESTRICT` | nie można usunąć profilu, który za kogoś płaci |
| `billing_profile.payer_person_id` → `person` | `SET NULL` | profil i historia płatności zostają |
| `study_group.course_id` / `level_id` | `RESTRICT` | kurs lub poziom w użyciu nie może zniknąć |
| `study_group.teacher_id` → `teacher` | `SET NULL` | grupa działa dalej do przypisania nowego lektora |
| `enrollment` → `study_group` / `student` | `RESTRICT` | zapisy są podstawą opłat (historia finansowa); odejście = `left_on` |
| `user_account.person_id` → `person` | `CASCADE` | konto bez osoby nie ma sensu |
| `user_role.user_id` → `user_account` | `CASCADE` | rola to tylko dodatek do konta |
| `audit_log.user_id` → `user_account` | `SET NULL` | historia zostaje po usunięciu konta |
| `schedule_rule.group_id` → `study_group` | `CASCADE` | reguła to tylko konfiguracja grupy |
| `schedule_rule.room_id`, `lesson.room_id` → `room` | `RESTRICT` | sala w użyciu nie może zniknąć |
| `lesson.group_id` → `study_group` | `RESTRICT` | zajęcia są podstawą obecności, opłat i wypłat |
| `lesson.schedule_rule_id` → `schedule_rule` | `SET NULL` | po usunięciu reguły istniejące zajęcia zostają |
| `lesson.teacher_id` → `teacher` | `SET NULL` | historia zajęć zostaje bez lektora |
| `attendance.lesson_id` → `lesson`, `attendance.student_id` → `student` | `RESTRICT` | obecność jest podstawą opłat i wypłat; zajęcia można odwołać, nie usunąć |
| `attendance.status_code` → `attendance_status` | `RESTRICT` | status w użyciu nie może zniknąć (zmieniłby, co naliczono) |
| `attendance.marked_by` → `user_account` | `SET NULL` | obecność zostaje po usunięciu konta |

## Import bazy i dane demo

Przy **pierwszym** uruchomieniu (pusty wolumen) kontener `db` sam wykonuje `docker/db/init.sh`:
wszystkie pliki `database/migrations/*.sql` po kolei, a potem `database/seed.sql`.

| Plik | Zawartość |
|---|---|
| `database/migrations/` | zmiany schematu w kolejności (`001_people.sql`, `002_academics.sql`, `003_auth.sql`, `004_scheduling.sql`, `005_attendance.sql`) |
| `database/schema.sql` | pełny schemat (wszystkie migracje w jednym pliku) |
| `database/seed.sql` | fikcyjne dane demo |

Ponowne wczytanie bazy od zera (usuwa dane bazy, ale nie modele Ollamy):

```bash
docker compose rm -sf db
docker volume rm my-app_pg-data
docker compose up -d
```

Ręczny import do pustej bazy:

```bash
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /database/schema.sql'
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /database/seed.sql'
```

Dane demo (wszystkie fikcyjne):

| Profil rozliczeniowy | Płatnik | Uczniowie | Przypadek |
|---|---|---|---|
| Rodzina Testowa | Ewa Testowa (matka) | Kasia, Tomek | rodzeństwo, wspólny profil |
| Rodzina Przykładowa | Halina Przykładowa (babcia) | Zosia | płaci osoba trzecia |
| Rodzina Fikcyjna | Agnieszka Fikcyjna | Agnieszka, Ola | dorosła uczennica i matka ucznia |
| Marek Dorosły | Marek Dorosły | Marek | dorosły uczeń bez opiekuna |
| Firma Testowa Sp. z o.o. | firma | Bartek | płatnik firmowy |

Lektorzy: Anna Lektorska, Jan Nauczycielski, Beata Wykładowa. Grupy: 4, zapisy: 8 (w tym jeden zakończony).
Sale: 3, reguły planu: 6, zajęcia: 260 (wygenerowane funkcją `generate_lessons` na rok szkolny 2026/2027).
Obecność jest wpisana dla zajęć sprzed bieżącego tygodnia (te zajęcia mają status `held`); bieżący tydzień zostaje do zaznaczenia na demo.

### Konta demo

Hasło do **każdego** konta demo: `Demo123!` (dane fikcyjne, tylko do lokalnego uruchomienia).

| Rola | E-mail | Osoba |
|---|---|---|
| ADMIN | `adam.admin@example.com` | Adam Administracyjny |
| SECRETARY | `sylwia.sekretarska@example.com` | Sylwia Sekretarska |
| TEACHER | `anna.lektorska@example.com` | Anna Lektorska |
| PARENT | `ewa.testowa@example.com` | Ewa Testowa (mama Kasi i Tomka) |
| STUDENT (dorosły) | `marek.dorosly@example.com` | Marek Dorosły |
| STUDENT + PARENT | `agnieszka.fikcyjna@example.com` | Agnieszka Fikcyjna (uczennica i mama Oli) |

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Imię i nazwisko — zakres odpowiedzialności