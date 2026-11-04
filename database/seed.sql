-- Demo data. Every name, e-mail and phone number is made up (example.com, 500 000 0xx).
-- Covers the cases the system must handle:
--   * Testowa family:      one parent, two siblings sharing one billing profile
--   * Przykładowa family:  two parents, the grandmother pays (third-party payer)
--   * Fikcyjna family:     an adult student who is also the mother of a student
--   * Marek Dorosły:       adult student, no guardian, pays for himself
--   * Bartek Firmowy:      adult student whose employer pays (company payer)
-- Rows are looked up by e-mail or name instead of hard-coded ids, so the file stays readable.

BEGIN;

-- People ----------------------------------------------------------------------

INSERT INTO person (first_name, last_name, date_of_birth, email, phone) VALUES
    -- teachers
    ('Anna',      'Lektorska',     '1985-03-14', 'anna.lektorska@example.com',   '500000001'),
    ('Jan',       'Nauczycielski', '1979-11-02', 'jan.nauczycielski@example.com', '500000002'),
    ('Beata',     'Wykładowa',     '1990-07-21', 'beata.wykladowa@example.com',  '500000003'),
    -- Testowa family
    ('Ewa',       'Testowa',       NULL,         'ewa.testowa@example.com',      '500000011'),
    ('Kasia',     'Testowa',       '2014-05-01', NULL,                           NULL),
    ('Tomek',     'Testowy',       '2016-09-12', NULL,                           NULL),
    -- Przykładowa family
    ('Piotr',     'Przykładowy',   NULL,         'piotr.przykladowy@example.com', '500000021'),
    ('Maria',     'Przykładowa',   NULL,         'maria.przykladowa@example.com', '500000022'),
    ('Halina',    'Przykładowa',   NULL,         'halina.przykladowa@example.com', '500000023'),
    ('Zosia',     'Przykładowa',   '2010-02-27', NULL,                           NULL),
    -- Fikcyjna family (the mother is also a student)
    ('Agnieszka', 'Fikcyjna',      '1988-06-30', 'agnieszka.fikcyjna@example.com', '500000031'),
    ('Ola',       'Fikcyjna',      '2015-12-05', NULL,                           NULL),
    -- adult students
    ('Marek',     'Dorosły',       '1995-04-18', 'marek.dorosly@example.com',    '500000041'),
    ('Bartek',    'Firmowy',       '1990-08-09', 'bartek.firmowy@example.com',   '500000051');

INSERT INTO teacher (person_id, hired_on)
SELECT id, DATE '2024-09-01' FROM person
WHERE email IN ('anna.lektorska@example.com', 'jan.nauczycielski@example.com', 'beata.wykladowa@example.com');

-- Billing profiles ------------------------------------------------------------

INSERT INTO billing_profile (name, payer_person_id, company_name, email) VALUES
    ('Rodzina Testowa',
        (SELECT id FROM person WHERE email = 'ewa.testowa@example.com'), NULL, 'ewa.testowa@example.com'),
    ('Rodzina Przykładowa',
        (SELECT id FROM person WHERE email = 'halina.przykladowa@example.com'), NULL, 'halina.przykladowa@example.com'),
    ('Rodzina Fikcyjna',
        (SELECT id FROM person WHERE email = 'agnieszka.fikcyjna@example.com'), NULL, 'agnieszka.fikcyjna@example.com'),
    ('Marek Dorosły',
        (SELECT id FROM person WHERE email = 'marek.dorosly@example.com'), NULL, 'marek.dorosly@example.com'),
    ('Firma Testowa Sp. z o.o.',
        NULL, 'Firma Testowa Sp. z o.o.', 'faktury@firma-testowa.example.com');

-- Students --------------------------------------------------------------------

INSERT INTO student (person_id, billing_profile_id, enrolled_at)
SELECT p.id, b.id, DATE '2026-09-01'
FROM (VALUES
        ('Kasia',     'Testowa',     'Rodzina Testowa'),
        ('Tomek',     'Testowy',     'Rodzina Testowa'),
        ('Zosia',     'Przykładowa', 'Rodzina Przykładowa'),
        ('Agnieszka', 'Fikcyjna',    'Rodzina Fikcyjna'),
        ('Ola',       'Fikcyjna',    'Rodzina Fikcyjna'),
        ('Marek',     'Dorosły',     'Marek Dorosły'),
        ('Bartek',    'Firmowy',     'Firma Testowa Sp. z o.o.')
     ) AS s (first_name, last_name, profile)
JOIN person p ON p.first_name = s.first_name AND p.last_name = s.last_name
JOIN billing_profile b ON b.name = s.profile;

-- Guardianships (adult students Agnieszka, Marek and Bartek have none) ---------

INSERT INTO guardianship (guardian_id, student_id, relation, valid_from)
SELECT g.id, c.id, x.relation, DATE '2026-09-01'
FROM (VALUES
        ('ewa.testowa@example.com',        'Kasia', 'Testowa',     'mother'),
        ('ewa.testowa@example.com',        'Tomek', 'Testowy',     'mother'),
        ('piotr.przykladowy@example.com',  'Zosia', 'Przykładowa', 'father'),
        ('maria.przykladowa@example.com',  'Zosia', 'Przykładowa', 'mother'),
        ('agnieszka.fikcyjna@example.com', 'Ola',   'Fikcyjna',    'mother')
     ) AS x (guardian_email, child_first, child_last, relation)
JOIN person g ON g.email = x.guardian_email
JOIN person c ON c.first_name = x.child_first AND c.last_name = x.child_last;

-- Courses, levels, groups -----------------------------------------------------

INSERT INTO course (name, language) VALUES
    ('Angielski dla dzieci',     'angielski'),
    ('Angielski dla młodzieży',  'angielski'),
    ('Niemiecki dla dorosłych',  'niemiecki'),
    ('Hiszpański dla dorosłych', 'hiszpański');

INSERT INTO level (code, sort_order) VALUES
    ('A1', 1), ('A2', 2), ('B1', 3), ('B2', 4), ('C1', 5), ('C2', 6);

INSERT INTO study_group (course_id, level_id, teacher_id, name, capacity, starts_on, ends_on)
SELECT c.id, l.id, t.id, x.name, x.capacity, DATE '2026-09-01', DATE '2027-06-30'
FROM (VALUES
        ('Angielski A1 – dzieci',   'Angielski dla dzieci',     'A1', 'anna.lektorska@example.com',    10),
        ('Angielski B1 – młodzież', 'Angielski dla młodzieży',  'B1', 'jan.nauczycielski@example.com', 12),
        ('Niemiecki A2 – dorośli',  'Niemiecki dla dorosłych',  'A2', 'beata.wykladowa@example.com',   10),
        ('Hiszpański A1 – dorośli', 'Hiszpański dla dorosłych', 'A1', 'anna.lektorska@example.com',    10)
     ) AS x (name, course, level, teacher_email, capacity)
JOIN course c ON c.name = x.course
JOIN level l ON l.code = x.level
JOIN person t ON t.email = x.teacher_email;

-- Enrollments (Marek left the Spanish group: shows a finished enrollment) -------

INSERT INTO enrollment (group_id, student_id, enrolled_on, left_on)
SELECT g.id, p.id, x.enrolled_on, x.left_on
FROM (VALUES
        ('Angielski A1 – dzieci',   'Kasia',     'Testowa',     DATE '2026-09-01', NULL::date),
        ('Angielski A1 – dzieci',   'Tomek',     'Testowy',     DATE '2026-09-01', NULL),
        ('Angielski A1 – dzieci',   'Ola',       'Fikcyjna',    DATE '2026-09-15', NULL),
        ('Angielski B1 – młodzież', 'Zosia',     'Przykładowa', DATE '2026-09-01', NULL),
        ('Niemiecki A2 – dorośli',  'Agnieszka', 'Fikcyjna',    DATE '2026-09-01', NULL),
        ('Niemiecki A2 – dorośli',  'Marek',     'Dorosły',     DATE '2026-10-01', NULL),
        ('Hiszpański A1 – dorośli', 'Marek',     'Dorosły',     DATE '2026-09-01', DATE '2026-10-31'),
        ('Hiszpański A1 – dorośli', 'Bartek',    'Firmowy',     DATE '2026-09-01', NULL)
     ) AS x (group_name, first_name, last_name, enrolled_on, left_on)
JOIN study_group g ON g.name = x.group_name
JOIN person p ON p.first_name = x.first_name AND p.last_name = x.last_name;

COMMIT;
