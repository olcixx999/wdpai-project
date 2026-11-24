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
