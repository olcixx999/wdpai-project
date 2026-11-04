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
