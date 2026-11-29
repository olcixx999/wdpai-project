-- Full database schema: all migrations from database/migrations/ in order.
-- Generated, do not edit by hand. Regenerate after adding a migration:
--   cat database/migrations/*.sql > database/schema.sql   (then re-add this header)
-- Import into an empty database: psql -f schema.sql, then psql -f seed.sql

-- ===== 001_people.sql =====

-- 001: people, guardianship and billing profiles.
-- Guardian-centric model: every human is one `person` row; a parent is created once
-- and linked to any number of children through `guardianship`.

CREATE TABLE person (
    id            integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    first_name    varchar(100) NOT NULL CHECK (btrim(first_name) <> ''),
    last_name     varchar(100) NOT NULL CHECK (btrim(last_name) <> ''),
    -- Optional for parents; the application requires it for students.
    -- Adulthood is always derived from this date, never stored.
    date_of_birth date CHECK (date_of_birth > DATE '1900-01-01'),
    email         varchar(254),
    phone         varchar(20),
    photo_path    varchar(255),
    created_at    timestamptz NOT NULL DEFAULT now()
);

-- Case-insensitive uniqueness: "Ewa@Example.com" and "ewa@example.com" are the same person.
-- This is what makes "search for an existing parent first" reliable.
CREATE UNIQUE INDEX person_email_unique ON person (lower(email));
CREATE INDEX person_name_idx ON person (lower(last_name), lower(first_name));

-- Who pays. Separate from who the parent is: the payer can be a parent, a grandparent,
-- a company, or an adult student paying for themselves. Siblings share one profile.
CREATE TABLE billing_profile (
    id              integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name            varchar(150) NOT NULL CHECK (btrim(name) <> ''),
    -- SET NULL: if the payer's person record is removed, the profile and its payment history stay.
    payer_person_id integer REFERENCES person (id) ON DELETE SET NULL,
    company_name    varchar(200),
    email           varchar(254),
    created_at      timestamptz NOT NULL DEFAULT now()
);

-- A person who attends classes. One person can be a student and a parent at the same time.
CREATE TABLE student (
    -- CASCADE: student is only extra data about a person.
    person_id          integer PRIMARY KEY REFERENCES person (id) ON DELETE CASCADE,
    -- RESTRICT: a billing profile cannot disappear while it still pays for students.
    billing_profile_id integer NOT NULL REFERENCES billing_profile (id) ON DELETE RESTRICT,
    enrolled_at        date NOT NULL DEFAULT CURRENT_DATE
);

CREATE INDEX student_billing_profile_idx ON student (billing_profile_id);

-- Parent/guardian ↔ student, many-to-many.
CREATE TABLE guardianship (
    -- CASCADE on both sides: the row is only a link between two people.
    guardian_id       integer NOT NULL REFERENCES person (id) ON DELETE CASCADE,
    student_id        integer NOT NULL REFERENCES student (person_id) ON DELETE CASCADE,
    relation          varchar(20) NOT NULL
        CHECK (relation IN ('mother', 'father', 'legal_guardian', 'other')),
    can_view_finances boolean NOT NULL DEFAULT true,
    valid_from        date NOT NULL DEFAULT CURRENT_DATE,
    -- Access can end, e.g. when the student turns 18.
    valid_to          date,
    PRIMARY KEY (guardian_id, student_id),
    CHECK (guardian_id <> student_id),
    CHECK (valid_to IS NULL OR valid_to >= valid_from)
);

-- The PK index covers lookups by guardian; this one covers "who are this child's parents?".
CREATE INDEX guardianship_student_idx ON guardianship (student_id);

-- ===== 002_academics.sql =====

-- 002: teachers, courses, levels, groups and enrollments.

-- A person who teaches. Same pattern as `student`: one person, extra role data.
CREATE TABLE teacher (
    -- CASCADE: teacher is only extra data about a person.
    person_id integer PRIMARY KEY REFERENCES person (id) ON DELETE CASCADE,
    hired_on  date NOT NULL DEFAULT CURRENT_DATE,
    active    boolean NOT NULL DEFAULT true
);

CREATE TABLE course (
    id       integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name     varchar(150) NOT NULL UNIQUE CHECK (btrim(name) <> ''),
    language varchar(50) NOT NULL CHECK (btrim(language) <> '')
);

-- CEFR levels as a lookup table, so "B1" cannot be typed as "b-1".
CREATE TABLE level (
    id         integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code       varchar(10) NOT NULL UNIQUE CHECK (btrim(code) <> ''),
    sort_order smallint NOT NULL UNIQUE
);

-- "group" is a reserved word in SQL (GROUP BY), hence study_group.
CREATE TABLE study_group (
    id         integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- RESTRICT: a course or level cannot be deleted while groups use it.
    course_id  integer NOT NULL REFERENCES course (id) ON DELETE RESTRICT,
    level_id   integer NOT NULL REFERENCES level (id) ON DELETE RESTRICT,
    -- SET NULL: when a teacher leaves, the group keeps running until a new one is assigned.
    teacher_id integer REFERENCES teacher (person_id) ON DELETE SET NULL,
    name       varchar(150) NOT NULL CHECK (btrim(name) <> ''),
    capacity   smallint NOT NULL CHECK (capacity > 0),
    starts_on  date NOT NULL,
    ends_on    date NOT NULL,
    CHECK (ends_on >= starts_on)
);

CREATE INDEX study_group_course_idx ON study_group (course_id);
CREATE INDEX study_group_teacher_idx ON study_group (teacher_id);

-- Student ↔ group with dates, because billing prorates late joiners and early leavers.
-- "Group is full" is checked in the application: a CHECK constraint cannot count rows.
CREATE TABLE enrollment (
    id          integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- RESTRICT on both: enrollments are the basis for charges (financial history).
    -- A student who leaves gets left_on filled in instead of being deleted.
    group_id    integer NOT NULL REFERENCES study_group (id) ON DELETE RESTRICT,
    student_id  integer NOT NULL REFERENCES student (person_id) ON DELETE RESTRICT,
    enrolled_on date NOT NULL DEFAULT CURRENT_DATE,
    left_on     date,
    CHECK (left_on IS NULL OR left_on >= enrolled_on)
);

-- Partial unique index: at most one ACTIVE enrollment of a student in the same group.
-- Past enrollments (left_on set) do not count, so a student can leave and rejoin.
CREATE UNIQUE INDEX enrollment_one_active_idx ON enrollment (group_id, student_id) WHERE left_on IS NULL;
CREATE INDEX enrollment_student_idx ON enrollment (student_id);

-- ===== 003_auth.sql =====

-- 003: logins, roles and the audit log.
-- A login belongs to a PERSON, not to a role: one person may be e.g. a parent and an
-- adult student at the same time, with one account and two roles.

CREATE TABLE user_account (
    id            integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- UNIQUE: at most one login per person (1:1). The login e-mail is person.email.
    -- CASCADE: an account means nothing without its person.
    person_id     integer NOT NULL UNIQUE REFERENCES person (id) ON DELETE CASCADE,
    -- Only the hash from password_hash() is stored, never the password itself.
    password_hash varchar(255) NOT NULL,
    -- Staff can switch a login off (e.g. a minor's) without deleting anything.
    active        boolean NOT NULL DEFAULT true,
    last_login_at timestamptz,
    created_at    timestamptz NOT NULL DEFAULT now()
);

-- Roles say WHAT a user may do. Relationships (guardianship, enrollment) say WHICH
-- records they may see. A user can hold several roles.
CREATE TABLE user_role (
    -- CASCADE: a role is only extra data about an account.
    user_id integer NOT NULL REFERENCES user_account (id) ON DELETE CASCADE,
    role    varchar(20) NOT NULL
        CHECK (role IN ('ADMIN', 'SECRETARY', 'TEACHER', 'PARENT', 'STUDENT')),
    PRIMARY KEY (user_id, role)
);

-- Who did what and when: logins, logouts, changes to people and payments.
-- Rows are only ever added, never changed.
CREATE TABLE audit_log (
    id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- SET NULL: the history must survive when an account is removed.
    user_id     integer REFERENCES user_account (id) ON DELETE SET NULL,
    action      varchar(50) NOT NULL CHECK (btrim(action) <> ''),
    entity_type varchar(50),
    entity_id   integer,
    details     jsonb NOT NULL DEFAULT '{}',
    ip_address  inet,
    created_at  timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX audit_log_created_idx ON audit_log (created_at DESC);
CREATE INDEX audit_log_user_idx ON audit_log (user_id);

-- ===== 004_scheduling.sql =====

-- 004: rooms, weekly schedule rules and the lessons generated from them.
-- A rule says "group X meets every Monday 16:00–16:45 in room 1". Real lesson rows are
-- generated from it, so cancelling or moving ONE lesson never changes the rule.

-- btree_gist lets an exclusion constraint combine "=" on an id with "&&" (overlaps)
-- on a time range. It ships with PostgreSQL; this only switches it on.
CREATE EXTENSION IF NOT EXISTS btree_gist;

CREATE TABLE room (
    id       integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name     varchar(50) NOT NULL UNIQUE CHECK (btrim(name) <> ''),
    capacity smallint NOT NULL CHECK (capacity > 0)
);

CREATE TABLE schedule_rule (
    id         integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- CASCADE: a rule is only configuration of its group.
    group_id   integer NOT NULL REFERENCES study_group (id) ON DELETE CASCADE,
    -- RESTRICT: a room in use by a rule cannot disappear.
    room_id    integer NOT NULL REFERENCES room (id) ON DELETE RESTRICT,
    weekday    smallint NOT NULL CHECK (weekday BETWEEN 1 AND 7), -- ISO: 1 = Monday ... 7 = Sunday
    starts_at  time NOT NULL,
    ends_at    time NOT NULL,
    valid_from date NOT NULL,
    valid_to   date NOT NULL,
    CHECK (ends_at > starts_at),
    CHECK (valid_to >= valid_from)
);

CREATE INDEX schedule_rule_group_idx ON schedule_rule (group_id);

CREATE TABLE lesson (
    id               integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- RESTRICT: lessons are the basis for attendance, billing and teacher pay.
    group_id         integer NOT NULL REFERENCES study_group (id) ON DELETE RESTRICT,
    -- SET NULL: when a rule is removed, the lessons that already exist stay.
    schedule_rule_id integer REFERENCES schedule_rule (id) ON DELETE SET NULL,
    room_id          integer NOT NULL REFERENCES room (id) ON DELETE RESTRICT,
    -- SET NULL: if a teacher's record goes, the lesson history stays (no teacher shown).
    teacher_id       integer REFERENCES teacher (person_id) ON DELETE SET NULL,
    starts_at        timestamptz NOT NULL,
    ends_at          timestamptz NOT NULL,
    status           varchar(20) NOT NULL DEFAULT 'planned'
        CHECK (status IN ('planned', 'held', 'cancelled')),
    CHECK (ends_at > starts_at),
    -- A rule generates at most one lesson per start time: generating again adds nothing.
    UNIQUE (schedule_rule_id, starts_at),
    -- No two lessons in the same room at overlapping times, and no teacher in two places
    -- at once. Checked by the database itself, so no bug in the application can break it.
    -- Cancelled lessons do not block the slot.
    CONSTRAINT lesson_room_no_overlap EXCLUDE USING gist
        (room_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (status <> 'cancelled'),
    CONSTRAINT lesson_teacher_no_overlap EXCLUDE USING gist
        (teacher_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (status <> 'cancelled')
);

CREATE INDEX lesson_group_starts_idx ON lesson (group_id, starts_at);
CREATE INDEX lesson_starts_idx ON lesson (starts_at);

-- Generates the lessons of one rule: one row for every matching weekday between
-- valid_from and valid_to. Times are Polish local time (summer/winter time handled).
-- Safe to call again: existing lessons are skipped (UNIQUE above). Returns how many were added.
CREATE FUNCTION generate_lessons(p_rule_id integer) RETURNS integer
LANGUAGE plpgsql AS $$
DECLARE
    added integer;
BEGIN
    INSERT INTO lesson (group_id, schedule_rule_id, room_id, teacher_id, starts_at, ends_at)
    SELECT r.group_id, r.id, r.room_id, g.teacher_id,
           (d::date + r.starts_at) AT TIME ZONE 'Europe/Warsaw',
           (d::date + r.ends_at) AT TIME ZONE 'Europe/Warsaw'
    FROM schedule_rule r
    JOIN study_group g ON g.id = r.group_id
    CROSS JOIN generate_series(r.valid_from, r.valid_to, interval '1 day') AS d
    WHERE r.id = p_rule_id
      AND extract(isodow FROM d) = r.weekday
    ON CONFLICT (schedule_rule_id, starts_at) DO NOTHING;

    GET DIAGNOSTICS added = ROW_COUNT;
    RETURN added;
END;
$$;


-- ===== 005_attendance.sql =====

-- 005: attendance. One row per student per lesson, with a status from a small lookup table.
-- The status decides money: `billable` says whether this lesson is charged to the family
-- (an excused absence is free, an unexcused one still costs). Billing and teacher pay read it.

CREATE TABLE attendance_status (
    code       varchar(20) PRIMARY KEY CHECK (code ~ '^[a-z_]+$'),
    label      varchar(50) NOT NULL UNIQUE CHECK (btrim(label) <> ''),
    billable   boolean NOT NULL,
    sort_order smallint NOT NULL UNIQUE
);

-- Part of the schema (the application relies on these codes), so they live here, not in the seed.
INSERT INTO attendance_status (code, label, billable, sort_order) VALUES
    ('present',          'Obecny',                       true,  1),
    ('late',             'Spóźniony',                    true,  2),
    ('absent_excused',   'Nieobecny (usprawiedliwiony)', false, 3),
    ('absent_unexcused', 'Nieobecny',                    true,  4);

CREATE TABLE attendance (
    -- RESTRICT: attendance is the basis for charges and teacher pay, so a lesson that has
    -- attendance cannot be deleted (it can be cancelled instead).
    lesson_id   integer NOT NULL REFERENCES lesson (id) ON DELETE RESTRICT,
    -- RESTRICT: financial history of the student.
    student_id  integer NOT NULL REFERENCES student (person_id) ON DELETE RESTRICT,
    -- RESTRICT: a status in use cannot disappear (it would change what was billed).
    status_code varchar(20) NOT NULL REFERENCES attendance_status (code) ON DELETE RESTRICT,
    -- SET NULL: if the account is removed, the attendance stays (author unknown).
    marked_by   integer REFERENCES user_account (id) ON DELETE SET NULL,
    marked_at   timestamptz NOT NULL DEFAULT now(),
    -- One status per student per lesson; saving again updates the row.
    PRIMARY KEY (lesson_id, student_id)
);

CREATE INDEX attendance_student_idx ON attendance (student_id);

-- ===== 006_billing.sql =====

-- 006: prices and charges.
-- Billing is monthly and after the fact: when a month is over, every student is charged
-- for the lessons of that month that were billable for them (present, late, or absent
-- without an excuse). Late joiners and leavers pay only for the lessons while enrolled,
-- because only enrolled students are on the attendance list. Amounts are in grosze (cents).

-- A family discount, e.g. for siblings. Part of who pays, so it belongs to the billing profile.
ALTER TABLE billing_profile
    ADD COLUMN discount_percent smallint NOT NULL DEFAULT 0
        CHECK (discount_percent BETWEEN 0 AND 100);

-- Price of one lesson in a group, from a date on. A new price = a new row, so the price
-- that applied to an old month is still known.
CREATE TABLE tariff (
    id                     integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- CASCADE: a price is only configuration of its group; charges copy the price they used.
    group_id               integer NOT NULL REFERENCES study_group (id) ON DELETE CASCADE,
    price_per_lesson_cents integer NOT NULL CHECK (price_per_lesson_cents > 0),
    valid_from             date NOT NULL,
    UNIQUE (group_id, valid_from)
);

CREATE TABLE charge (
    id                 integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- Who pays, copied when the charge is made: if the student changes payer later,
    -- old charges stay with the profile that owed them.
    -- RESTRICT on all three: charges are financial history.
    billing_profile_id integer NOT NULL REFERENCES billing_profile (id) ON DELETE RESTRICT,
    student_id         integer NOT NULL REFERENCES student (person_id) ON DELETE RESTRICT,
    group_id           integer NOT NULL REFERENCES study_group (id) ON DELETE RESTRICT,
    -- First day of the billed month.
    period             date NOT NULL CHECK (extract(day FROM period) = 1),
    lessons_billed     smallint NOT NULL CHECK (lessons_billed > 0),
    unit_price_cents   integer NOT NULL CHECK (unit_price_cents > 0),
    discount_cents     integer NOT NULL DEFAULT 0 CHECK (discount_cents >= 0),
    amount_cents       integer NOT NULL CHECK (amount_cents > 0),
    due_date           date NOT NULL CHECK (due_date > period),
    -- Short code the payer writes in the transfer title; the allocator looks for it.
    reference          varchar(12) GENERATED ALWAYS AS ('LD' || lpad(id::text, 6, '0')) STORED UNIQUE,
    created_at         timestamptz NOT NULL DEFAULT now(),
    -- The amount must always match its parts, whoever writes the row.
    CHECK (amount_cents = lessons_billed * unit_price_cents - discount_cents),
    -- One charge per student, group and month: billing a month again adds nothing.
    UNIQUE (student_id, group_id, period)
);

CREATE INDEX charge_billing_profile_idx ON charge (billing_profile_id, due_date);

-- What each payer owes. A view, so the numbers are always computed from the charges
-- and never stored twice. When payments are allocated (next module) this view will
-- subtract them; status is always derived, never typed in.
CREATE VIEW v_billing_profile_balance AS
SELECT bp.id                                                         AS billing_profile_id,
       bp.name                                                       AS billing_profile_name,
       count(c.id)                                                   AS charge_count,
       coalesce(sum(c.amount_cents), 0)                              AS due_cents,
       coalesce(sum(c.amount_cents) FILTER (WHERE c.due_date < CURRENT_DATE), 0) AS overdue_cents,
       min(c.due_date) FILTER (WHERE c.due_date < CURRENT_DATE)      AS oldest_overdue_on
FROM billing_profile bp
LEFT JOIN charge c ON c.billing_profile_id = bp.id
GROUP BY bp.id, bp.name;
