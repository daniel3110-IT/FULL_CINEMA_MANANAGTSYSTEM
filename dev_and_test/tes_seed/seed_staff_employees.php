<?php

/**
 * CLI: staff & employee master data seeding (Rev. 108).
 *
 * Call:  php dev_and_test/tes_seed/seed_staff_employees.php
 *
 * Creates (IDEMPOTENT — fixed ID range 50001–50025, cleanup → re-insert):
 *   50001–50025  25 local staff accounts with full employment master data
 *                (employees: department, position DE/EN, employment type, hire
 *                date, salary band, tax/payroll/social-security IDs, supervisor)
 *   + employee_availability rows (weekly shift availability preferences)
 *   + emergency_contacts rows (2 per staff member)
 *   + upcoming shifts for the next 14 days (realistic rota)
 *
 * Dev/Test note (Rev. 87): production staff authenticate exclusively via LDAP.
 * This seeder is the local Dev/Test bypass so member/employee master data and
 * shift planning can be exercised without a live LDAP stack.
 *
 * Password of ALL accounts: Kunde#2026x (fictional demo data, Rev. 30.3 policy).
 * Deterministic via mt_srand(); native PDO via pdo(); English output only.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_staff_employees.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';   // passwort_hashen()

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

const STAFF_PW = 'Kunde#2026x';
mt_srand(20261228);
$pdo = pdo();
$heute = new DateTimeImmutable('today');

// --- 1) Cleanup of own ID range (FK-safe order) ------------------------------
$cleanup = [
    'DELETE FROM emergency_contacts WHERE member_id BETWEEN 50001 AND 50025',
    'DELETE FROM employee_availability WHERE member_id BETWEEN 50001 AND 50025',
    'DELETE FROM employees WHERE member_id BETWEEN 50001 AND 50025',
    'DELETE FROM shifts WHERE member_id BETWEEN 50001 AND 50025',
    "DELETE FROM login_attempts WHERE email LIKE '%@cinehaus.example'",
    'DELETE FROM audit_log WHERE member_id BETWEEN 50001 AND 50025',
    'DELETE FROM members WHERE member_id BETWEEN 50001 AND 50025',
];
$pdo->beginTransaction();
try {
    foreach ($cleanup as $sql) {
        $pdo->exec($sql);
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_staff_employees: cleanup failed: ' . $e->getMessage() . "\n");
    exit(1);
}
$pdo->commit();                       // close cleanup transaction before the main block

// --- 2) Staff master data ----------------------------------------------------
// [ID, full name, email local part, dept, position DE, position EN, type,
//  hire date, salary band, weekly hours, supervisor ID, birth date, PLZ, city]
$staff = [
    [50001, 'Markus Hartmann', 'm.hartmann', 1, 'Kinoleiter', 'Cinema Director', 'full_time',
        '2022-03-01', 'E5', 40.0, null, '1978-04-12', '60311', 'Frankfurt am Main'],
    [50002, 'Sabine Kessler', 's.kessler', 1, 'Stellv. Kinoleiterin', 'Deputy Manager', 'full_time',
        '2022-09-15', 'E4', 40.0, 50001, '1983-08-23', '61348', 'Bad Homburg'],
    [50003, 'Thomas Wagner', 't.wagner', 1, 'Finanzleiter', 'Finance Lead', 'full_time',
        '2023-01-10', 'E4', 40.0, 50001, '1975-11-05', '60316', 'Frankfurt am Main'],
    [50004, 'Julia Neumann', 'j.neumann', 1, 'Personalleiterin', 'HR Manager', 'part_time',
        '2023-06-01', 'E3', 30.0, 50001, '1988-02-17', '61440', 'Oberursel'],
    [50005, 'Katrin Schulz', 'k.schulz', 2, 'Marketingleiterin', 'Marketing Lead', 'full_time',
        '2022-11-01', 'E3', 40.0, 50001, '1986-06-30', '60385', 'Frankfurt am Main'],
    [50006, 'Leon Becker', 'l.becker', 2, 'Eventmanager', 'Event Manager', 'part_time',
        '2024-02-15', 'E2', 30.0, 50005, '1992-09-14', '63065', 'Offenbach am Main'],
    [50007, 'Petra Lang', 'p.lang', 3, 'Kassenleiterin', 'Head Cashier', 'full_time',
        '2022-05-01', 'E2', 40.0, 50001, '1980-12-08', '60311', 'Frankfurt am Main'],
    [50008, 'Jan Müller', 'j.mueller', 3, 'Kassierer', 'Cashier', 'part_time',
        '2023-03-01', 'E1', 25.0, 50007, '1995-03-21', '60318', 'Frankfurt am Main'],
    [50009, 'Lisa Hoffmann', 'l.hoffmann', 3, 'Kassiererin', 'Cashier', 'part_time',
        '2023-09-01', 'E1', 20.0, 50007, '1997-07-09', '63450', 'Hanau'],
    [50010, 'Daniel Krüger', 'd.krueger', 3, 'Kassierer', 'Cashier', 'mini_job',
        '2024-06-01', 'E1', 15.0, 50007, '2001-01-26', '60386', 'Frankfurt am Main'],
    [50011, 'Anna Weber', 'a.weber', 3, 'Platzanweiserin', 'Usher', 'part_time',
        '2024-01-15', 'E1', 20.0, 50013, '1998-05-03', '61169', 'Friedberg'],
    [50012, 'Felix Richter', 'f.richter', 3, 'Platzanweiser', 'Usher', 'mini_job',
        '2024-08-01', 'E1', 12.0, 50013, '2002-10-19', '60385', 'Frankfurt am Main'],
    [50013, 'Hannah Klein', 'h.klein', 3, 'Serviceleiterin', 'Service Supervisor', 'full_time',
        '2023-05-01', 'E2', 40.0, 50007, '1987-04-27', '60316', 'Frankfurt am Main'],
    [50014, 'Paul Zimmermann', 'p.zimmermann', 3, 'Platzanweiser', 'Usher', 'mini_job',
        '2025-01-10', 'E1', 12.0, 50013, '2003-08-11', '63477', 'Maintal'],
    [50015, 'Clara Braun', 'c.braun', 4, 'Barleiterin', 'Bar Manager', 'full_time',
        '2022-10-01', 'E2', 40.0, 50001, '1984-09-06', '60313', 'Frankfurt am Main'],
    [50016, 'Max Wolf', 'm.wolf', 4, 'Barkeeper', 'Bartender', 'part_time',
        '2023-07-01', 'E1', 25.0, 50015, '1994-12-02', '60311', 'Frankfurt am Main'],
    [50017, 'Lea Schäfer', 'l.schaefer', 4, 'Barkeeperin', 'Bartender', 'part_time',
        '2024-04-01', 'E1', 20.0, 50015, '1999-06-15', '60594', 'Frankfurt am Main'],
    [50018, 'Finn Bauer', 'f.bauer', 4, 'Küchenhilfe', 'Kitchen Helper', 'mini_job',
        '2024-10-01', 'E1', 15.0, 50015, '2000-11-28', '60385', 'Frankfurt am Main'],
    [50019, 'Mia Sommer', 'm.sommer', 5, 'Kinderprogramm-Leiterin', 'Kids Program Lead', 'part_time',
        '2023-08-01', 'E2', 30.0, 50001, '1990-03-08', '60320', 'Frankfurt am Main'],
    [50020, 'Erik Hoffmann', 'e.hoffmann', 6, 'Chefsprojektionist', 'Chief Projectionist', 'full_time',
        '2022-04-01', 'E3', 40.0, 50001, '1979-07-14', '60487', 'Frankfurt am Main'],
    [50021, 'Nina Koch', 'n.koch', 6, 'Projektionistin', 'Projectionist', 'full_time',
        '2023-02-01', 'E2', 40.0, 50020, '1991-10-21', '60322', 'Frankfurt am Main'],
    [50022, 'Tim Schulte', 't.schulte', 6, 'Projektionist', 'Projectionist', 'part_time',
        '2024-01-01', 'E2', 30.0, 50020, '1996-02-05', '61184', 'Karben'],
    [50023, 'Laura Fischer', 'l.fischer', 6, 'IT-Support', 'IT Support', 'full_time',
        '2023-11-01', 'E2', 40.0, 50020, '1993-05-30', '60314', 'Frankfurt am Main'],
    [50024, 'David Klein', 'd.klein', 6, 'Haustechniker', 'Facility Technician', 'full_time',
        '2022-07-01', 'E2', 40.0, 50020, '1982-01-17', '65929', 'Frankfurt am Main'],
    [50025, 'Sophie Wagner', 's.wagner', 6, 'Sicherheitsbeauftragte', 'Safety Officer', 'part_time',
        '2024-03-01', 'E2', 25.0, 50020, '1989-08-25', '60599', 'Frankfurt am Main'],
];

$strassen = ['Kaiserstraße', 'Berger Straße', 'Eschersheimer Landstraße', 'Leipziger Straße',
    'Schweizer Straße', 'Oeder Weg', 'Königstraße', 'Zeil', 'Taunusanlage', 'Textorstraße'];

$hash = passwort_hashen(STAFF_PW);
$insMember = $pdo->prepare(
    'INSERT INTO members (member_id, email, name, password_hash, role, is_active,
                          customer_number, date_of_birth, phone, street, postal_code,
                          city, country)
     VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, \'DE\')'
);
$insEmp = $pdo->prepare(
    'INSERT INTO employees (member_id, employee_number, department_id, position_de, position_en,
                            employment_type, hire_date, salary_band, weekly_hours,
                            tax_id, payroll_id, social_security_nr, supervisor_member_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insAvail = $pdo->prepare(
    'INSERT INTO employee_availability (member_id, day_of_week, available_from, available_until,
                                        preference, note)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$insEmerg = $pdo->prepare(
    'INSERT INTO emergency_contacts (member_id, full_name, relationship, phone, email, is_primary)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$insShift = $pdo->prepare(
    'INSERT INTO shifts (member_id, start_time, end_time, note, status)
     VALUES (?, ?, ?, ?, ?)'
);

$availCount = 0;
$emergCount = 0;
$shiftCount = 0;
$pdo->beginTransaction();
try {
    // Pass 1: all member accounts first — supervisor_member_id FKs resolve in pass 2.
    foreach ($staff as $i => $s) {
        [$id, $name, $local] = [$s[0], $s[1], $s[2]];
        $street = $strassen[$i % count($strassen)] . ' ' . (5 + ($i * 7) % 90);
        $memberRole = $id === 50001 ? 'mgmt' : 'mitarbeiter';
        $insMember->execute([
            $id, $local . '@cinehaus.example', $name, $hash, $memberRole,
            sprintf('K-%06d', $id), $s[11],
            sprintf('069 %08d', 10000000 + $i * 731),
            $street, $s[12], $s[13],
        ]);
    }

    // Pass 2: employee records, availability, emergency contacts, shifts.
    foreach ($staff as $i => $s) {
        [$id, $name, $local, $dept, $posDe, $posEn, $type, $hire, $band, $hours,
            $supervisor, $dob, $plz, $city] = $s;

        $insEmp->execute([
            $id, sprintf('EMP-%s-%03d', substr($hire, 0, 4), $id - 50000),
            $dept, $posDe, $posEn, $type, $hire, $band, $hours,
            sprintf('8615%07d', $id),                  // fictional tax ID (11 digits)
            sprintf('PAY-%s-%04d', substr($hire, 0, 4), $id - 50000),
            sprintf('19%s K %03d', date('dmY', strtotime($dob)), $id - 50000),
            $supervisor,
        ]);

        // Weekly availability: full_time = 6 days, part_time = 4 days, mini_job = 2 days
        $days = match ($type) {
            'full_time' => [1, 2, 3, 4, 5, 6],
            'part_time' => [2, 3, 5, 6],
            default     => [4, 6],
        };
        $from = $type === 'mini_job' ? '16:00:00' : '09:00:00';
        $until = $type === 'mini_job' ? '23:00:00' : '20:00:00';
        foreach ($days as $k => $day) {
            $insAvail->execute([
                $id, $day, $from, $until,
                $k < 2 ? 'preferred' : 'neutral',
                $k === 0 ? 'Preferred slot (seeded)' : null,
            ]);
            $availCount++;
        }

        // Two emergency contacts per staff member
        $nachname = explode(' ', $name)[1];
        $insEmerg->execute([
            $id, $nachname . ' ' . ['Anke', 'Bernd', 'Carla', 'Dieter'][$i % 4],
            $i % 2 === 0 ? 'Ehepartner/in' : 'Elternteil',
            sprintf('0170 %07d', 1000000 + $i * 913),
            'emergency' . ($id - 50000) . '@example.org', 1,
        ]);
        $insEmerg->execute([
            $id, 'Notfallkontakt ' . ($id - 50000),
            'Geschwister', sprintf('0151 %07d', 2000000 + $i * 577), null, 0,
        ]);
        $emergCount += 2;

        // Upcoming shifts: 3 per staff member in the next 14 days
        for ($d = 0; $d < 3; $d++) {
            $tag = $heute->modify('+' . (($i + $d * 3) % 14 + 1) . ' days');
            $start = sprintf('%s %02d:00:00', $tag->format('Y-m-d'), 10 + ($d % 2) * 6);
            $end = sprintf('%s %02d:00:00', $tag->format('Y-m-d'), 16 + ($d % 2) * 6);
            $insShift->execute([
                $id, $start, $end,
                $d === 0 ? 'Seed rota (Rev. 108)' : null,
                $d === 0 ? 'bestaetigt' : 'geplant',
            ]);
            $shiftCount++;
        }
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_staff_employees: insert failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo '25 staff accounts seeded (IDs 50001-50025). Demo login pass ' . STAFF_PW . "\n";
echo "employee_availability rows: {$availCount}\n";
echo "emergency_contacts rows:    {$emergCount}\n";
echo "upcoming shifts:            {$shiftCount}\n";
echo "\n--- seed_staff_employees completed ---\n";
echo "Departments covered: 1 (Executive), 2 (Marketing), 3 (Front of House),\n";
echo "                     4 (Gastronomy), 5 (Entertainment), 6 (Tech & Facility)\n";
echo "Logins: m.hartmann@cinehaus.example ... s.wagner@cinehaus.example\n";
