-- Demo data. Every name, e-mail and phone number is made up (example.com, 500 000 0xx).
-- Covers the cases the system must handle:
--   * Testowa family:      one parent, two siblings sharing one billing profile
--   * Przykładowa family:  two parents, the grandmother pays (third-party payer)
--   * Fikcyjna family:     an adult student who is also the mother of a student
--   * Marek Dorosły:       adult student, no guardian, pays for himself
--   * Bartek Firmowy:      adult student whose employer pays (company payer)
-- Demo logins (one per role) are at the bottom; every demo password is "Demo123!".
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
    ('Bartek',    'Firmowy',       '1990-08-09', 'bartek.firmowy@example.com',   '500000051'),
    -- school staff (logins only)
    ('Adam',      'Administracyjny', '1980-01-15', 'adam.admin@example.com',     '500000061'),
    ('Sylwia',    'Sekretarska',   '1987-10-03', 'sylwia.sekretarska@example.com', '500000062');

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

-- Logins and roles -------------------------------------------------------------
-- Password for every demo account: Demo123!  (bcrypt hashes from password_hash()).
-- Agnieszka has two roles: she is an adult student AND the mother of Ola.

INSERT INTO user_account (person_id, password_hash)
SELECT p.id, x.hash
FROM (VALUES
        ('adam.admin@example.com',         '$2y$12$qNSbwElxPlwe0x2NP0tlAOYh.wcyDi2CHLeUal6egz.4hui2Nhdcu'),
        ('sylwia.sekretarska@example.com', '$2y$12$83xnriqhTSZkoohmA7EA6uBl9Urgr6OdcF0LcXVbJcKpti3VN0Woa'),
        ('anna.lektorska@example.com',     '$2y$12$hprc5vCn2.zTRpwkaET7cuMtK2EKqTZ37uyUooEfRLGPDTIY4dOO.'),
        ('ewa.testowa@example.com',        '$2y$12$bqAfjpTH.qMNW36qp5H.NeCSFfJZXmJd6mnOqj34lzjtBeCliMAZi'),
        ('marek.dorosly@example.com',      '$2y$12$igjgNaNZkdAgAkifYuSrQ.bbLVIH9qNm.Wv.FD4SZz07LBO2bkoPu'),
        ('agnieszka.fikcyjna@example.com', '$2y$12$l2MtDNvN1B.6i/AR.x1U/uIkFvIZOo5btODvbrTxlvejf1dA2HGUe')
     ) AS x (email, hash)
JOIN person p ON p.email = x.email;

INSERT INTO user_role (user_id, role)
SELECT u.id, x.role
FROM (VALUES
        ('adam.admin@example.com',         'ADMIN'),
        ('sylwia.sekretarska@example.com', 'SECRETARY'),
        ('anna.lektorska@example.com',     'TEACHER'),
        ('ewa.testowa@example.com',        'PARENT'),
        ('marek.dorosly@example.com',      'STUDENT'),
        ('agnieszka.fikcyjna@example.com', 'STUDENT'),
        ('agnieszka.fikcyjna@example.com', 'PARENT')
     ) AS x (email, role)
JOIN person p ON p.email = x.email
JOIN user_account u ON u.person_id = p.id;

-- Rooms, schedule rules and lessons ---------------------------------------------
-- Lessons are not typed in: the generate_lessons() function creates them from the rules.

INSERT INTO room (name, capacity) VALUES
    ('Sala 1', 12),
    ('Sala 2', 14),
    ('Sala 3', 10);

INSERT INTO schedule_rule (group_id, room_id, weekday, starts_at, ends_at, valid_from, valid_to)
SELECT g.id, r.id, x.weekday, x.starts_at, x.ends_at, g.starts_on, g.ends_on
FROM (VALUES
        ('Angielski A1 – dzieci',   'Sala 1', 1, TIME '16:00', TIME '16:45'),
        ('Angielski A1 – dzieci',   'Sala 1', 3, TIME '16:00', TIME '16:45'),
        ('Angielski B1 – młodzież', 'Sala 2', 2, TIME '17:00', TIME '18:30'),
        ('Angielski B1 – młodzież', 'Sala 2', 4, TIME '17:00', TIME '18:30'),
        ('Niemiecki A2 – dorośli',  'Sala 3', 5, TIME '18:00', TIME '19:30'),
        ('Hiszpański A1 – dorośli', 'Sala 1', 6, TIME '10:00', TIME '11:30')
     ) AS x (group_name, room_name, weekday, starts_at, ends_at)
JOIN study_group g ON g.name = x.group_name
JOIN room r ON r.name = x.room_name;

SELECT generate_lessons(id) FROM schedule_rule ORDER BY id;

-- Attendance for lessons before the current week ---------------------------------
-- (The current week is left open, so there is always something to mark at the demo.)
-- Every student enrolled on the lesson day gets a status; most are present, a fixed
-- pattern of ids gives a few late arrivals and absences. Marked by the lesson's teacher
-- if they have a login, otherwise by the secretary. Those lessons become "held".

INSERT INTO attendance (lesson_id, student_id, status_code, marked_by, marked_at)
SELECT l.id, e.student_id,
       CASE
           WHEN (l.id + e.student_id) % 11 = 0 THEN 'absent_excused'
           WHEN (l.id + e.student_id) % 13 = 0 THEN 'absent_unexcused'
           WHEN (l.id + e.student_id) % 7 = 0 THEN 'late'
           ELSE 'present'
       END,
       coalesce(t.id, s.id),
       l.ends_at
FROM lesson l
JOIN enrollment e ON e.group_id = l.group_id
     AND e.enrolled_on <= (l.starts_at AT TIME ZONE 'Europe/Warsaw')::date
     AND (e.left_on IS NULL OR e.left_on >= (l.starts_at AT TIME ZONE 'Europe/Warsaw')::date)
LEFT JOIN user_account t ON t.person_id = l.teacher_id
JOIN person sp ON sp.email = 'sylwia.sekretarska@example.com'
JOIN user_account s ON s.person_id = sp.id
WHERE (l.starts_at AT TIME ZONE 'Europe/Warsaw')::date < date_trunc('week', now() AT TIME ZONE 'Europe/Warsaw')::date
  AND l.status <> 'cancelled';

UPDATE lesson SET status = 'held'
WHERE id IN (SELECT lesson_id FROM attendance);

-- Prices and family discounts ---------------------------------------------------
-- Price per lesson in grosze. Siblings Kasia and Tomek: 10% family discount.

INSERT INTO tariff (group_id, price_per_lesson_cents, valid_from)
SELECT g.id, x.cents, g.starts_on
FROM (VALUES
        ('Angielski A1 – dzieci',   6000),
        ('Angielski B1 – młodzież', 8000),
        ('Niemiecki A2 – dorośli',  9000),
        ('Hiszpański A1 – dorośli', 9000)
     ) AS x (group_name, cents)
JOIN study_group g ON g.name = x.group_name;

UPDATE billing_profile SET discount_percent = 10 WHERE name = 'Rodzina Testowa';

-- Charges for September 2026 ------------------------------------------------------
-- What the "Rozliczenia" page produces for September from the attendance above
-- (numbers of billable lessons, price, 10% family discount for Kasia and Tomek).
-- October is left unbilled, so it can be billed live at the demo.

INSERT INTO charge (billing_profile_id, student_id, group_id, period, lessons_billed,
                    unit_price_cents, discount_cents, amount_cents, due_date)
SELECT s.billing_profile_id, s.person_id, g.id, DATE '2026-09-01', x.lessons, x.price, x.discount,
       x.lessons * x.price - x.discount, DATE '2026-10-10'
FROM (VALUES
        ('Marek Dorosły',      'Hiszpański A1 – dorośli', 4, 9000, 0),
        ('Agnieszka Fikcyjna', 'Niemiecki A2 – dorośli',  3, 9000, 0),
        ('Ola Fikcyjna',       'Angielski A1 – dzieci',   5, 6000, 0),
        ('Bartek Firmowy',     'Hiszpański A1 – dorośli', 4, 9000, 0),
        ('Zosia Przykładowa',  'Angielski B1 – młodzież', 7, 8000, 0),
        ('Kasia Testowa',      'Angielski A1 – dzieci',   9, 6000, 5400),
        ('Tomek Testowy',      'Angielski A1 – dzieci',   9, 6000, 5400)
     ) AS x (student_name, group_name, lessons, price, discount)
JOIN person p ON p.first_name || ' ' || p.last_name = x.student_name
JOIN student s ON s.person_id = p.id
JOIN study_group g ON g.name = x.group_name;

COMMIT;
