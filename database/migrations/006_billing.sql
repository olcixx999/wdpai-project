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
