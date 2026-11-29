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
