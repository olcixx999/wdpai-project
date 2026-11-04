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
