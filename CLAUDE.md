# CLAUDE.md — Language School Management System

Guidance for Claude (and any AI assistant) working in this repository.
Read this fully before writing code. When this file and a request conflict, say so and ask.

## 1. What this project is

A web system for running a language school, inspired by LangLion but built from scratch.
It is a university project graded against **36 criteria** (see section 15), so every
feature must be **runnable, visible in the code, and documented in the repo**.

Two problems are the thesis core. Everything else supports them.

1. **Guardian-centric people model.** Parents are first-class records, created once and
   linked to many children. No retyping parent data for every child.
2. **Payment allocation engine.** A bank CSV import where one transfer from a parent with
   several children is split across the children's open charges automatically when
   confident, and otherwise goes to a review queue with a pre-filled suggestion.

Supporting modules: academics (courses, groups, enrollments), scheduling (rooms, rules,
lessons), attendance, billing (charges, ledger), teacher pay, platform (auth, audit).

## 2. Hard rules (non-negotiable)

1. **The backend must be genuinely object-oriented.** A procedural backend gets grade 2.0
   and no other criterion is scored. Procedural code is allowed only in `public/index.php`
   (entry point) and configuration bootstrap. Do not scatter functions inside random
   classes: use real objects with clear responsibilities, interfaces, and injected dependencies.
2. **No secrets in the repo.** Config comes from `.env`; commit only `.env.example`.
3. **All SQL is parameterised** (PDO prepared statements). No string-built queries, ever.
4. **Authorization is enforced on the server** for every protected route. Hiding a button
   is not security.
5. **Money is integer cents** everywhere (PHP `int`, Postgres `bigint`/`integer`). Never float.
6. **Synthetic data only.** No real names, PESEL, IBANs, or student records in seeds, tests,
   screenshots, or commits.
7. **Everything must run on a clean machine** via `docker compose up --build`.
8. The student must be able to **explain any code at the demo** (request flow, SQL, PHP).
   Prefer simple, readable code over clever code.

## 3. Stack and decisions

| Concern | Choice |
|---|---|
| Language | PHP 8.4, `declare(strict_types=1)` in every file, full type declarations |
| Framework | **None.** Own small MVC + router (the router is graded) |
| Autoload | Composer, PSR-4, namespace `App\` mapped to `src/` |
| Database | PostgreSQL 16, access via PDO (`pgsql`), repositories per aggregate |
| Mail | PHPMailer over SMTP; Mailpit in local dev |
| Frontend | Server-rendered PHP templates, vanilla JS (ES modules), one CSS design system |
| Tests | PHPUnit |
| Runtime | Docker Compose: `server` (nginx), `php` (php-fpm), `db` (Postgres), `mailpit`, `ollama`, `pgadmin`, `scheduler` (cron, lab 13) |
| Config | `vlucas/phpdotenv` or plain `getenv()` through one `Config` class |

## 4. Commands

```bash
cp .env.example .env
docker compose up --build              # start everything
docker compose exec php composer install
docker compose exec php composer test  # PHPUnit
docker compose exec php composer lint  # style check (phpcs or php-cs-fixer --dry-run)
docker compose exec db psql -U $DB_USER -d $DB_NAME
docker compose down -v                 # full reset (drops DB volume)
```

Mailpit UI: http://localhost:8025 (dev only). App: http://localhost:8080.
Keep these commands accurate; update this section and the README when they change.

## 5. Architecture and layout

Layered, dependencies point **downward only**:

```
Router → Middleware → Controller → Service → Repository → PDO/Postgres
                          ↓
                        View (templates)
```

- **Controller:** read request, call a service, return a Response. No SQL, no business rules, no HTML strings.
- **Service:** business logic (allocation, billing, scheduling rules). Depends on repository *interfaces*.
- **Repository:** all SQL for one aggregate. Returns domain objects/DTOs, not raw rows.
- **Domain:** entities and value objects (`Money`, `Email`, `DateRange`). Enforce invariants in constructors.
- **View:** PHP templates with shared layout and partials. Output is escaped by default.

```
public/            index.php (only entry point), assets/ (css, js, img)
src/
  Core/            Router, Request, Response, Container, Config, Session, Translator, View, Validator
  Http/
    Controller/    thin controllers
    Middleware/    Auth, Role, Csrf, Locale
  Domain/          People/, Academics/, Scheduling/, Attendance/, Billing/, Payments/, TeacherPay/
  Service/         application services per module
  Repository/      interfaces + Pdo* implementations
  Infrastructure/  Mailer, FileStorage, Clock, Database
  Console/         CLI commands run by cron (e.g. SendOverdueReminders)
templates/         layout.php, partials/ (header, nav, footer, flash, form fields), pages/
lang/              pl.php, en.php
database/          migrations/, schema.sql, seed.sql
tests/             Unit/ (and Integration/ if time)
storage/           uploads/ (volume), logs/
docker/            Dockerfile, apache/nginx conf, crontab
tools/             synthetic bank CSV generator
```

Modules talk through services/interfaces, never through each other's tables.
`People` must not know about `Billing`; `Payments` may depend on `Billing`.

## 6. Request flow (be ready to walk through this at the demo)

`Browser → public/index.php → Router (method + pattern) → Middleware chain
(Locale → Session → Csrf → Auth → Role) → Controller → Service → Repository → SQL →
Response (View or JSON)`.

Keep this diagram in the README as well.

## 7. Domain model and business rules

Core tables (names indicative, keep ERD in sync): `person`, `student`, `guardianship`
(many-to-many guardian↔student), `billing_profile`, `payer_account`, `course`, `level`,
`group`, `enrollment`, `room`, `schedule_rule`, `lesson`, `attendance`, `attendance_status`,
`tariff`, `charge`, `bank_import`, `bank_transaction`, `allocation`, `teacher_rate`,
`teacher_settlement`, `audit_log`, `user_account` (login, 1:1 with a person), `user_role`.

Rules:

- **Guardianship is many-to-many.** Siblings share one parent record. Creation flow:
  search parent (email/phone) first, create only if not found, then add the child.
- **Billing profile is separate from the person** (payer may be a company, a grandparent, or
  the student themselves). Bank accounts attach to the billing profile.
- **Guardianship is optional.** An adult student has no guardian; their billing profile
  points to themselves. The allocator needs no special case: payer → billing profile → students → charges.
- **Adulthood is derived** from `person.date_of_birth`, never stored as a boolean. A person can
  hold several relationships at once (adult student, parent of another student, teacher).
- **Login belongs to a person, not to a role.** `user_account` links 1:1 to `person`.
  Roles say *what you may do*; relationships say *which records you may see*.
- **Portal access is relationship-scoped and read-only for learners:** a student sees their own
  groups, lessons and attendance; a parent sees the lessons, attendance and payments of their
  children (one combined calendar per family). Minors have no login by default. **Only staff
  (ADMIN, SECRETARY) can enable, disable, or reset a minor's login**; parents cannot. A minor's
  login never exposes finances. Log every such change in `audit_log`.
- Guardianship carries `valid_to` and `can_view_finances` so access ends or narrows when a
  minor turns 18, while a parent may remain the payer through the billing profile.
- **Charge status is derived** from the sum of its non-reversed allocations. Never store it by hand.
- **Allocations are reversible** (`reversed_at`), never deleted. An allocation with no charge is credit.
- **Rules generate real lesson rows.** Edits (cancel, move, substitute) change one lesson, not the rule.
- **No overlapping lessons** for the same teacher or room. Enforce in the DB
  (exclusion constraint on a time range, needs `btree_gist`) and validate in the service.
- **Attendance drives billing and teacher pay:** `attendance_status.billable` decides if an
  absence still costs; settlements count lessons actually held.
- Document proration for late joiners/leavers and cover it with tests.

### Allocation engine (the thesis core)

A **pure function**: `(bank transaction, payer's open charges, payer history) → proposed
allocations + confidence + rule used`. No DB access inside. Layers, most to least certain:

1. Payer resolution: known IBAN → name similarity → human choice remembered.
2. Hints in the transfer title: child name, group, month, charge reference.
3. Exact subset-sum over open charges (work in cents). Auto-apply only if the combination is **unique**.
4. Tie-break: oldest due date, then the family's past behaviour.
5. Otherwise: oldest-first partial or credit, flagged for **review**.

Auto-apply only above a confidence threshold. A wrong auto-allocation is worse than a case
sent to review, so favour **precision over coverage**. Each decision stores its rule and
confidence in `allocation` and is written to `audit_log`.

### CSV import

- Detect encoding and delimiter (Polish exports are often Windows-1250, `;`, decimal comma).
- Column mapping, saved per bank. Preview before commit.
- **Idempotent:** `bank_transaction.row_hash` is `UNIQUE`; re-uploading never duplicates.
- Allocation execution runs in **one DB transaction**.

## 8. Coding conventions

- PSR-12 formatting, PSR-4 autoload. One class per file. Short methods, descriptive names.
- Constructor injection; a small `Container` wires dependencies in the bootstrap.
- Depend on interfaces (`StudentRepositoryInterface`), not concrete classes.
- Value objects for `Money`, `Email`, `Iban`. Enums for statuses and roles.
- Throw domain/HTTP exceptions; one error handler turns them into responses (400/401/403/404/422/500). No `die()`, no `var_dump`, no `@` suppression.
- **No duplication.** Shared logic goes to a base class, service, trait, partial, or helper.
  A query or validation rule must exist in exactly one place.
- Comments explain *why*, not *what*. Remove dead code and debug output before committing.

## 9. Security rules (feeds Security Bingo, criterion 27)

- Passwords: `password_hash()` / `password_verify()`; never store or compare plaintext.
- Login errors are generic ("invalid email or password").
- Sessions: `session_regenerate_id(true)` after login; cookies `HttpOnly`, `SameSite=Lax`,
  `Secure` in production; destroy session and expire cookie on logout; protected pages send
  `Cache-Control: no-store` so Back does not restore access.
- Roles and permissions come from the DB/session identity, never from client input.
  Every portal query is also scoped by relationship (own person, own children via guardianship,
  own groups); never trust an id from the URL without an ownership check.
- CSRF token on every state-changing form and fetch POST.
- Validate input on the server (type, length, format, allowed values); escape all output
  (`htmlspecialchars` in the view helper; JSON via `json_encode`).
- Upload: check size, real MIME with `finfo`, extension allowlist (jpg/png/webp), random
  filename, store outside code (volume), store only the relative path in the DB.
- Do not leak stack traces or SQL errors to the user; log them.
- Maintain the Security Bingo table in the README with **proof (file/line or demo step)**
  for every ticked field.

## 10. Frontend rules

- **HTML:** semantic elements, shared `layout.php` + partials (header, nav, footer, flash,
  form field). Every input has a `<label>`, correct `type`, and an accessible error message.
- **CSS:** one stylesheet set with CSS custom properties (tokens for colour, type, spacing).
  No inline styles. Mobile-first with justified media queries; no horizontal scroll.
- **Responsive:** at least 5 key views verified on phone, tablet, desktop.
- **Theme:** `data-theme` on `<html>`; choice saved in `localStorage`; first visit follows
  `prefers-color-scheme`; a tiny inline script in `<head>` sets it before render (no FOUC).
- **WCAG:** keyboard operable, visible focus, alt text, sufficient contrast, labelled forms.
  Run Lighthouse/axe, store the report (date, score, screenshot, fixes) in the README.
- **JavaScript:** ES modules split by feature; client-side validation, event handling,
  deliberate DOM updates. No giant copy-pasted script.
- **Fetch API:** at least one GET and one POST without page reload, handling JSON, HTTP
  status, loading state, success and error. Planned uses: live family/parent search (GET),
  confirm an allocation in the review queue (POST).
- **i18n (PL + EN):** all text comes from `lang/*.php` through `Translator`; validation and
  error messages are translated too. No literal UI strings in controllers or templates.

## 11. Database rules

- Schema changes go in `database/migrations/` (ordered SQL files). Keep `database/schema.sql`
  and `database/seed.sql` up to date and importable into an empty DB.
- Normalised schema, proper PK/FK/UNIQUE/CHECK constraints, correct column types
  (`bigint` for cents, `date`/`timestamptz` for dates).
- Choose and justify `ON DELETE` per FK (`RESTRICT` for financial history, `CASCADE` for
  pure child data, `SET NULL` where history must survive). Record the reasoning in the ERD notes.
- Use at least one of: **transaction** (allocation execution), **view** (family balance /
  open charges), **trigger** (audit log) or **function**. Show it in the demo.
- Keep the **Mermaid `erDiagram` in README.md** identical to the real schema.

## 12. Testing

- PHPUnit, `composer test`. Tests are isolated, deterministic, and need no network.
- Priority: the allocator (happy path, ambiguous amounts, overpay, underpay, third-party
  payer, duplicate transfer), `Money`, the CSV parser, billing proration, the router
  (400/404 handling), and the validator. Always include valid and invalid cases.
- A synthetic generator in `tools/` produces families (1–4 children, discounts) and
  realistic bank rows (typos, missing names, "for both kids", multi-month, duplicates).
  Use it to measure auto-match rate, precision, and review-queue size vs. a single-child baseline.

## 13. Cron and mail

- **Cron job:** daily overdue-payment reminders (`App\Console\SendOverdueReminders`).
  Schedule lives in `docker/crontab`, runs in the `scheduler` container, writes a row to a
  `job_run` table and a log file, and is **safe to re-run** (no duplicate reminders for the
  same charge and day). Document the schedule, command, and how to test it manually.
- **Mail:** PHPMailer via env-configured SMTP (`MAIL_HOST`, `MAIL_PORT`, ...). Handle
  failures without crashing the request. Useful messages: parent welcome, payment reminder.

## 14. Git workflow

- Work on short-lived feature branches, merge to `main` through PRs. `main` is always runnable
  and equals the deployed version.
- Small, logical commits with clear messages (imperative, e.g. `Add guardianship repository`).
  Never one giant commit.
- Never commit `.env`, uploads, vendor, or logs. Maintain `.gitignore`.

## 15. Criteria traceability (36 criteria → where it lives)

Max 36 points; 1 = works and verifiable, 0.5 = partial, 0 = missing. Update this table
as features land.

| # | Criterion | Where / how |
|---|---|---|
| 1 | README | Full structure in section 18, real screenshots (≥5 mobile, ≥5 desktop) |
| 2 | Docker | `docker-compose.yml`, DB volume, service-name networking, tested clean |
| 3 | Architecture | Layers in section 5, diagram in README |
| 4 | Routing | `Core/Router`: static, regex, `{id}` validated (400/404), query param (`?search=`) |
| 5 | OOP backend | Classes, interfaces, DI (gate criterion) |
| 6 | ERD in Mermaid | README `erDiagram`, in sync with schema |
| 7 | Git | Small commits, all members merged to `main` |
| 8 | Topic realised | End-to-end: parent+child → groups/lessons → charges → CSV → allocation |
| 9 | HTML | Semantic, shared layout/partials, labelled forms |
| 10 | PostgreSQL | PDO, env config, parameterised queries |
| 11 | DB complexity | Normalised multi-entity schema, constraints |
| 12 | `.sql` export | `database/schema.sql` + `seed.sql` |
| 13 | PHP | 8.4, strict types, proper error handling |
| 14 | JavaScript | Validation, events, DOM, modules |
| 15 | Fetch API | GET + POST with loading/error states |
| 16 | Design | Token-based CSS system, no inline styles |
| 17 | Responsive | ≥5 views on 3 viewport classes |
| 18 | Dark/light | `data-theme`, localStorage, `prefers-color-scheme`, head script |
| 19 | WCAG | Keyboard, focus, contrast, report in README |
| 20 | Login | DB users, `password_verify`, generic errors |
| 21 | Session | Regenerate id, cookie flags |
| 22 | Permissions | Middleware + policies, 401/403 on forbidden routes |
| 23 | Roles | ADMIN, SECRETARY, TEACHER, PARENT, STUDENT; demo accounts incl. an adult student |
| 24 | Logout | Destroy session, expire cookie, no-store |
| 25 | View/trigger/function/transaction | Allocation in a transaction; balance view; audit trigger |
| 26 | Reference actions | JOINs + reasoned `ON DELETE` |
| 27 | Security Bingo | README table with proof per field |
| 28 | No duplication | Shared base classes/partials/services |
| 29 | Clean code | Naming, short methods, no dead code |
| 30 | Translations | `lang/pl.php`, `lang/en.php`, `Translator` |
| 31 | Unit tests | PHPUnit, valid + invalid cases |
| 32 | CRON | Overdue reminders, logged, idempotent |
| 33 | PHPMailer | SMTP from env, Mailpit locally |
| 34 | Photo upload | Student/teacher photo, MIME+size+ext checks, safe name |
| 35 | `.env` | `.env.example` committed, secrets out of code |
| 36 | Deploy | Public URL, main branch, DB + uploads + env, described in README |

## 16. Build order (follows the WDPAI lab schedule; each step ends with something demo-able)

| Lab | Topic | What lands in the project |
|---|---|---|
| 1 | Git, Docker, IDE | Compose stack, `.env.example`, `.gitignore` |
| 2 | MVC: routing, regex, path params, namespaces, Composer | `Core/` Router, Request, Response, Container, View, `templates/` layout + partials |
| 3 | CSS: variables → responsive | Token-based design system, mobile-first layout (topic due 03.XI) |
| 4 | AI, Ollama | Optional helper: Ollama suggests hints from a transfer title for the review queue (never auto-applies) |
| 5 | Theme, dark/light, WCAG | `data-theme`, head script, focus styles, contrast |
| 6 | Forms, HTTP, validation, redirects, errors | `Validator`, POST/redirect/GET, flash messages, error handler 400/404/422/500 |
| 7 | PostgreSQL, ERD, PDO | Migrations, `schema.sql`, Mermaid ERD, `Database` (PDO) |
| 8 | OOP data layer, repositories, CRUD | People + Academics: repositories, guardianship, groups, enrollments |
| 9 | Auth, roles, permissions, logout | `user_account`, login/logout, Auth + Role middleware, audit log |
| 10 | JavaScript: DOM, events, validation | ES modules, client-side validation |
| 11 | Fetch API | Live parent search (GET), confirm allocation (POST) |
| 12 | Security | CSRF, XSS, SQLi, secure sessions, Security Bingo table |
| 13 | Upload, Mailpit, CRON, `.env` | Photo upload, PHPMailer, overdue-reminder cron |
| 14 | Tests, WCAG audit, translations, docs, DB export, deploy | PHPUnit, Lighthouse report, PL/EN, `seed.sql`, deploy |

Domain work (scheduling, attendance, billing, payments/allocator, teacher pay) is built
between labs on top of whatever infrastructure exists at that point. The payment allocator
is a pure class and can be written and unit-tested at any time.

If time runs short, cut teacher pay, then parts of scheduling/attendance; never the
allocator, auth, or the lab-14 deliverables.
Out of scope (mention as future work): invoicing/tax documents, online payments, grades,
messaging, mobile app.

## 17. How Claude should work in this repo

- Before coding a feature, state which criteria it serves and which layer each piece belongs to.
- Keep changes small and commit-sized. Do not create sweeping multi-module diffs.
- Write or update tests with the code, especially for the allocator and money logic.
- Update the README, ERD, `schema.sql`, `seed.sql`, and the section 15 table in the same change
  that alters behaviour or schema.
- Do not add libraries without a stated reason; prefer the standard library and the chosen stack.
- Explain non-obvious code briefly so the student can defend it at the demo.
- Never invent real personal data. Use obviously fake seed data.
- If a requirement is ambiguous, ask one focused question instead of guessing.

## 18. README.md must contain (required structure)

```
# Project name
## Authors and responsibilities
## Problem description and main features
## Screenshots (at least 5 mobile, 5 desktop)
## Architecture
## Database ERD (Mermaid)
## Routing / endpoints
## Running with Docker
## Environment variables
## Database import and demo data (incl. demo accounts per role)
## Tests
## WCAG report
## Security Bingo
## CRON job and e-mail
## Deploy (public URL, short description)
```

Before handing in: verify a clean clone → `.env` from `.env.example` → `docker compose up --build`
works; `main` is final; no secrets in history; tests, WCAG report, and all materials are in the repo.

## 19. Open decisions (fill in, then delete this section)

- Project name and the exact topic wording submitted to the lecturer
- Team members and who owns which module
- Hosting provider for deploy
- Language of the README (Polish or English)
- Which bank CSV layout the importer targets first
