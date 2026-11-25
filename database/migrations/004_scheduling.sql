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
