<?php
/**
 * Large fake dataset generator.
 *   php database/fake_data.php
 *
 * Builds a full, statistically coherent dataset:
 *   - 4 faculties, ~10 departments, 2 academic years, 24 groups
 *   - 15 teachers, 623 students (Uzbek names) spread across groups
 *   - ~70 assignments (each group has 3–5), ~1300 submissions
 *   - plagiarism_results, ai_detection_results, grades, notifications, logs
 *
 * Invariant: in every group AND overall, > 60% of submissions are
 * positively graded (status = approved).
 *
 * Login accounts preserved: admin/admin123, teacher/teacher123,
 * student/student123, student2/student123.
 */

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;

$db  = Database::instance();
$pdo = $db->pdo();

mt_srand(623); // reproducible

echo "Generating fake data...\n";
$t0 = microtime(true);

// ---------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------
$pick   = fn(array $a) => $a[array_rand($a)];
$rnd    = fn(int $a, int $b) => mt_rand($a, $b);
$frnd   = fn(float $a, float $b) => $a + mt_rand() / mt_getrandmax() * ($b - $a);
$daysAgo = fn(int $d) => date('Y-m-d H:i:s', strtotime("-{$d} days -" . mt_rand(0, 86400) . " seconds"));
$clamp  = fn(float $v) => max(0.0, min(100.0, $v));

// ---- Uzbek name pools ----
$surnameRoots = ['Karim','Ali','Rahim','Yusup','Tursun','Said','Ergash','Qodir','Mahmud','Sobir',
    'Nazar','Umar','Xolmat','Mirza','Abdulla','Rashid','Sharip','Ismoil','Bekmurod','Hamid',
    'Akbar','Olim','Davron','Sulton','Qosim','Ochil','Rustam','Toshmat','Salim','Komil',
    'Odil','Murod','Nodir','Sanjar','Bahodir','Jalol','Kamol','Mansur','Shuhrat','Zafar'];
$maleNames = ['Sardor','Jasur','Aziz','Bekzod','Diyor','Akmal','Bobur','Sherzod','Otabek','Javohir',
    'Doston','Ulug‘bek','Nodirbek','Shoxrux','Islom','Farrux','Sanjar','Temur','Mansur','Eldor',
    'Asror','Behruz','Kamron','Murodjon','Og‘abek','Rustam','Sardorbek','Umidjon','Xusan','Zafarbek',
    'Jamshid','Davron','Sirojiddin','Abror','Muhammadali','Ibrohim','Husniddin','Saidakbar','Oybek','Quvonch'];
$femaleNames = ['Nilufar','Gulnoza','Sevara','Madina','Dilnoza','Shahnoza','Malika','Zarina','Kamola','Feruza',
    'Oysha','Nigora','Dilbar','Maftuna','Sabina','Robiya','Mohira','Nasiba','Charos','Iroda',
    'Gulchehra','Yulduz','Ziyoda','Hilola','Saodat','Munisa','Lobar','Durdona','Shoira','Gulruh',
    'Maryam','Aziza','Dildora','Ezoza','Farangiz','Gavhar','Hulkar','Kumush','Laylo','Mehriniso'];

$makeSurname = function (string $root, bool $female): string {
    // male: root + ov/yev ; female: + ova/yeva
    $vowelEnd = preg_match('/[aeiou‘]$/iu', $root);
    $maleSuffix = $vowelEnd ? 'yev' : 'ov';
    if (!$female) return $root . $maleSuffix;
    return $root . ($vowelEnd ? 'yeva' : 'ova');
};

// ---------------------------------------------------------------------
// Wipe
// ---------------------------------------------------------------------
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'activity_logs','grades','notifications','ai_detection_results','plagiarism_results',
    'submissions','assignment_groups','assignments','students','teachers','groups',
    'departments','faculties','universities','academic_years','role_permissions','permissions','users','roles'
] as $tbl) {
    $pdo->exec("TRUNCATE TABLE `$tbl`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$pdo->beginTransaction();
try {
    // ---- Roles ----
    $roleIds = [];
    $st = $pdo->prepare('INSERT INTO roles (name, slug, description, is_system) VALUES (?,?,?,?)');
    foreach ([['Administrator','admin','Tizim boshqaruvi',1],['O‘qituvchi','teacher','Topshiriq va baholash',1],['Talaba','student','Ish topshirish',1]] as $r) {
        $st->execute($r);
        $roleIds[$r[1]] = (int) $pdo->lastInsertId();
    }

    // ---- Permissions + mapping ----
    $permDefs = [
        'users' => [['Ko‘rish','users.view'],['Yaratish','users.create'],['Tahrirlash','users.update'],['O‘chirish','users.delete']],
        'structure' => [['Ko‘rish','structure.view'],['Boshqarish','structure.manage']],
        'roles' => [['Ko‘rish','roles.view'],['Boshqarish','roles.manage']],
        'assignments' => [['Ko‘rish','assignments.view'],['Yaratish','assignments.create'],['Tahrirlash','assignments.update'],['O‘chirish','assignments.delete']],
        'submissions' => [['Ko‘rish','submissions.view'],['Topshirish','submissions.create'],['Baholash','submissions.grade']],
        'reports' => [['Ko‘rish','reports.view']],
    ];
    $permIds = [];
    $st = $pdo->prepare('INSERT INTO permissions (name, slug, module) VALUES (?,?,?)');
    foreach ($permDefs as $module => $perms) {
        foreach ($perms as $p) { $st->execute([$p[0],$p[1],$module]); $permIds[$p[1]] = (int)$pdo->lastInsertId(); }
    }
    $map = [
        'admin' => array_keys($permIds),
        'teacher' => ['assignments.view','assignments.create','assignments.update','assignments.delete','submissions.view','submissions.grade','reports.view'],
        'student' => ['assignments.view','submissions.view','submissions.create'],
    ];
    $st = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?,?)');
    foreach ($map as $rs => $slugs) foreach ($slugs as $sl) $st->execute([$roleIds[$rs],$permIds[$sl]]);

    // ---- Pre-hashed passwords (hash once, reuse) ----
    $pwAdmin   = password_hash('admin123', PASSWORD_BCRYPT);
    $pwTeacher = password_hash('teacher123', PASSWORD_BCRYPT);
    $pwStudent = password_hash('student123', PASSWORD_BCRYPT);

    $userStmt = $pdo->prepare(
        'INSERT INTO users (role_id, full_name, username, email, phone, password, status, created_at)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $phone = fn() => '+99890' . mt_rand(1000000, 9999999);

    // ---- Admin ----
    $userStmt->execute([$roleIds['admin'],'Tizim Administratori','admin','admin@plagiat.test',$phone(),$pwAdmin,'active',$daysAgo(400)]);

    // ---- Academic years ----
    $ayStmt = $pdo->prepare('INSERT INTO academic_years (name, start_date, end_date, is_active) VALUES (?,?,?,?)');
    $ayStmt->execute(['2024-2025','2024-09-01','2025-06-30',0]);
    $ayStmt->execute(['2025-2026','2025-09-01','2026-06-30',1]);
    $activeAyId = (int) $pdo->lastInsertId();

    // ---- Universities (3) ----
    $universities = [
        ['Toshkent davlat pedagogika universiteti', 'TDPU', 'Toshkent sh., Bunyodkor ko‘chasi'],
        ['Samarqand davlat universiteti', 'SamDU', 'Samarqand sh., Universitet xiyoboni'],
        ['Buxoro davlat pedagogika instituti', 'BuxDPI', 'Buxoro sh., Muhammad Iqbol ko‘chasi'],
    ];
    $uniIds = [];
    $st = $pdo->prepare('INSERT INTO universities (name, code, address) VALUES (?,?,?)');
    foreach ($universities as $u) { $st->execute($u); $uniIds[] = (int)$pdo->lastInsertId(); }

    // ---- Faculties ----
    $faculties = [
        ['Axborot texnologiyalari fakulteti','ATF'],
        ['Iqtisodiyot fakulteti','IQT'],
        ['Filologiya fakulteti','FIL'],
        ['Texnika fakulteti','TEX'],
    ];
    $facIds = [];
    $st = $pdo->prepare('INSERT INTO faculties (name, code) VALUES (?,?)');
    foreach ($faculties as $f) { $st->execute($f); $facIds[] = (int)$pdo->lastInsertId(); }

    // ---- Departments (per faculty) ----
    $deptDefs = [
        $facIds[0] => [['Dasturiy injiniring','DI'],['Kompyuter tizimlari','KT'],['Sun‘iy intellekt','SI']],
        $facIds[1] => [['Moliya','MOL'],['Buxgalteriya','BUX']],
        $facIds[2] => [['O‘zbek tili','OZT'],['Xorijiy tillar','XT']],
        $facIds[3] => [['Mexanika','MEX'],['Energetika','ENG'],['Qurilish','QUR']],
    ];
    $departments = []; // id => [faculty_id, code]
    $st = $pdo->prepare('INSERT INTO departments (faculty_id, name, code) VALUES (?,?,?)');
    foreach ($deptDefs as $facId => $list) {
        foreach ($list as $d) {
            $st->execute([$facId, $d[0] . ' kafedrasi', $d[1]]);
            $departments[(int)$pdo->lastInsertId()] = ['faculty_id' => $facId, 'code' => $d[1]];
        }
    }

    // ---- Groups (24) distributed across departments ----
    $NUM_GROUPS = 24;
    $deptIdList = array_keys($departments);
    $groups = []; // id => [faculty_id, department_id, university_id]
    $st = $pdo->prepare('INSERT INTO `groups` (name, university_id, faculty_id, department_id, academic_year_id) VALUES (?,?,?,?,?)');
    for ($i = 0; $i < $NUM_GROUPS; $i++) {
        $deptId = $deptIdList[$i % count($deptIdList)];
        $dept = $departments[$deptId];
        $uniId = $uniIds[$i % count($uniIds)]; // groups spread evenly across universities
        $name = sprintf('%s-%02d-%02d', $dept['code'], 22 + ($i % 4), ($i % 3) + 1);
        $st->execute([$name, $uniId, $dept['faculty_id'], $deptId, $activeAyId]);
        $groups[(int)$pdo->lastInsertId()] = ['faculty_id' => $dept['faculty_id'], 'department_id' => $deptId, 'university_id' => $uniId];
    }
    $groupIds = array_keys($groups);

    // ---- Teachers (15) ----
    $NUM_TEACHERS = 15;
    $teacherIds = [];
    $tStmt = $pdo->prepare('INSERT INTO teachers (user_id, department_id) VALUES (?,?)');
    for ($i = 0; $i < $NUM_TEACHERS; $i++) {
        $female = mt_rand(0, 1) === 1;
        $root = $pick($surnameRoots);
        $name = $makeSurname($root, $female) . ' ' . $pick($female ? $femaleNames : $maleNames) . ' ' . $pick($maleNames) . ($female ? ' qizi' : ' o‘g‘li');
        $username = $i === 0 ? 'teacher' : sprintf('t%02d', $i);
        $deptId = $deptIdList[$i % count($deptIdList)];
        $userStmt->execute([$roleIds['teacher'], $name, $username, $username . '@uni.test', $phone(), $pwTeacher, 'active', $daysAgo(mt_rand(200, 380))]);
        $uid = (int)$pdo->lastInsertId();
        $tStmt->execute([$uid, $deptId]);
        $teacherIds[] = (int)$pdo->lastInsertId();
    }

    // ---- Students (623) ----
    $NUM_STUDENTS = 623;
    $sStmt = $pdo->prepare('INSERT INTO students (user_id, group_id, student_no) VALUES (?,?,?)');
    $studentsByGroup = array_fill_keys($groupIds, []);
    $allStudentIds = [];
    for ($i = 1; $i <= $NUM_STUDENTS; $i++) {
        $female = mt_rand(0, 1) === 1;
        $root = $pick($surnameRoots);
        $first = $pick($female ? $femaleNames : $maleNames);
        $father = $pick($maleNames);
        $name = $makeSurname($root, $female) . ' ' . $first . ' ' . $father . ($female ? ' qizi' : ' o‘g‘li');

        if ($i === 1)      $username = 'student';
        elseif ($i === 2)  $username = 'student2';
        else               $username = sprintf('s%04d', $i);

        $groupId = $groupIds[($i - 1) % $NUM_GROUPS]; // even round-robin spread
        $userStmt->execute([$roleIds['student'], $name, $username, $username . '@uni.test', $phone(), $pwStudent, 'active', $daysAgo(mt_rand(60, 360))]);
        $uid = (int)$pdo->lastInsertId();
        $sStmt->execute([$uid, $groupId, sprintf('STU-2025-%04d', $i)]);
        $sid = (int)$pdo->lastInsertId();
        $studentsByGroup[$groupId][] = $sid;
        $allStudentIds[] = $sid;
    }

    // ---- Assignments (3–5 per group) ----
    $subjects = ['Umumiy pedagogika', 'Psixologiya'];
    $titleTpls = ['%s bo‘yicha mustaqil ish','Kurs ishi: %s','Laboratoriya ishi: %s','%s — referat','%s amaliy topshiriq'];

    $aStmt = $pdo->prepare(
        'INSERT INTO assignments (teacher_id, academic_year_id, title, description, subject, deadline, max_score, status, created_at)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $agStmt = $pdo->prepare('INSERT INTO assignment_groups (assignment_id, group_id) VALUES (?,?)');
    $groupAssignments = array_fill_keys($groupIds, []);
    foreach ($groupIds as $gid) {
        $n = mt_rand(3, 5);
        for ($k = 0; $k < $n; $k++) {
            $subject = $pick($subjects);
            $title = sprintf($pick($titleTpls), $subject);
            $teacherId = $pick($teacherIds);
            $created = $daysAgo(mt_rand(40, 330));
            $deadline = date('Y-m-d H:i:s', strtotime($created . ' +' . mt_rand(14, 60) . ' days'));
            $aStmt->execute([$teacherId, $activeAyId, $title, 'Topshiriq tavsifi: ' . $subject . ' fani bo‘yicha.', $subject, $deadline, $pick([50,100,100,100,20]), 'active', $created]);
            $aid = (int)$pdo->lastInsertId();
            $agStmt->execute([$aid, $gid]);
            $groupAssignments[$gid][] = ['id' => $aid, 'teacher_id' => $teacherId, 'created' => $created];
        }
    }

    // ---- Submissions + results + grades ----
    $subStmt = $pdo->prepare(
        'INSERT INTO submissions (assignment_id, student_id, file_path, file_name, file_type, file_size, word_count, plagiarism_percent, ai_usage_percent, status, submitted_at, created_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $plagStmt = $pdo->prepare(
        'INSERT INTO plagiarism_results (submission_id, overall_percent, cosine_similarity, tfidf_score, ngram_score, fingerprint_score, details, created_at)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $aiStmt = $pdo->prepare(
        'INSERT INTO ai_detection_results (submission_id, overall_percent, perplexity_score, burstiness_score, sentence_pattern_score, statistical_score, details, created_at)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $gradeStmt = $pdo->prepare(
        'INSERT INTO grades (submission_id, teacher_id, score, max_score, comment, status, graded_at, created_at) VALUES (?,?,?,?,?,?,?,?)'
    );

    $fileTypes = ['pdf','docx','doc','txt'];
    $comments = ['Yaxshi bajarilgan ish.','Talablarga javob beradi.','Mustaqil yondashuv kuzatildi.','Manbalar to‘g‘ri keltirilgan.',
        'Ba‘zi qismlar takomillashtirilishi kerak.','Plagiat darajasi yuqori — qayta ishlang.','Tahlil yetarli emas.','Mavzu to‘liq yoritilgan.'];

    $totalSub = 0; $totalApproved = 0;
    $perGroupStat = []; // gid => [total, approved]

    // For each group, build the raw submission list, then assign statuses to hit > 60% approved.
    foreach ($groupIds as $gid) {
        $assigns = $groupAssignments[$gid];
        $students = $studentsByGroup[$gid];
        if (empty($assigns) || empty($students)) continue;

        $rawSubs = []; // [student_id, assignment]
        foreach ($students as $sid) {
            foreach ($assigns as $asg) {
                if (mt_rand(1, 100) <= 72) { // ~72% submission rate
                    $rawSubs[] = ['student_id' => $sid, 'asg' => $asg];
                }
            }
            // Guarantee each student has at least one submission
            if (!array_filter($rawSubs, fn($r) => $r['student_id'] === $sid)) {
                $rawSubs[] = ['student_id' => $sid, 'asg' => $pick($assigns)];
            }
        }

        $n = count($rawSubs);
        shuffle($rawSubs);

        // Status quotas (per group): approved > 60%
        $nApproved = (int) ceil($n * 0.66);
        $nAutoRej  = (int) floor($n * 0.15);
        $nRejected = (int) floor($n * 0.07);
        $nWaiting  = (int) floor($n * 0.07);
        $nUnder    = max(0, $n - $nApproved - $nAutoRej - $nRejected - $nWaiting);

        $statuses = array_merge(
            array_fill(0, $nApproved, 'approved'),
            array_fill(0, $nAutoRej, 'rejected_auto'),
            array_fill(0, $nRejected, 'rejected'),
            array_fill(0, $nWaiting, 'waiting_review'),
            array_fill(0, $nUnder, 'under_review')
        );

        $perGroupStat[$gid] = ['total' => $n, 'approved' => $nApproved];
        $totalSub += $n; $totalApproved += $nApproved;

        foreach ($rawSubs as $idx => $r) {
            $status = $statuses[$idx] ?? 'approved';
            $asg = $r['asg'];

            // Percentages consistent with the literal decision logic
            if ($status === 'rejected_auto') {
                $plag = $frnd(2, 48); $ai = $frnd(5, 57);
            } else {
                // reviewed bucket: plag>=60 OR ai>=60
                if (mt_rand(0, 1)) { $plag = $frnd(60, 94); $ai = $frnd(8, 55); }
                else               { $ai = $frnd(60, 86);  $plag = $frnd(18, 58); }
            }
            $plag = round($clamp($plag), 2); $ai = round($clamp($ai), 2);

            $submittedAt = date('Y-m-d H:i:s', strtotime($asg['created'] . ' +' . mt_rand(1, 40) . ' days'));
            if (strtotime($submittedAt) > time()) $submittedAt = $daysAgo(mt_rand(1, 30));
            $ftype = $pick($fileTypes);
            $words = mt_rand(350, 2600);

            $subStmt->execute([
                $asg['id'], $r['student_id'],
                'storage/uploads/submissions/sample_' . $asg['id'] . '_' . $r['student_id'] . '.' . $ftype,
                'ish_' . $r['student_id'] . '.' . $ftype, $ftype, mt_rand(20000, 900000), $words,
                $plag, $ai, $status, $submittedAt, $submittedAt
            ]);
            $subId = (int)$pdo->lastInsertId();

            // plagiarism_results
            $plagStmt->execute([$subId, $plag,
                round($clamp($plag + $frnd(-12, 12)), 2), round($clamp($plag + $frnd(-12, 12)), 2),
                round($clamp($plag + $frnd(-15, 10)), 2), round($clamp($plag + $frnd(-15, 10)), 2),
                json_encode(['matches' => []], JSON_UNESCAPED_UNICODE), $submittedAt]);

            // ai_detection_results
            $aiStmt->execute([$subId, $ai,
                round($clamp($ai + $frnd(-15, 15)), 2), round($clamp($ai + $frnd(-15, 15)), 2),
                round($clamp($ai + $frnd(-15, 15)), 2), round($clamp($ai + $frnd(-15, 15)), 2),
                json_encode(['note' => 'Generated sample'], JSON_UNESCAPED_UNICODE), $submittedAt]);

            // grades for approved/rejected
            if ($status === 'approved' || $status === 'rejected') {
                $maxScore = 100;
                $score = $status === 'approved' ? $frnd(60, 100) : $frnd(0, 54);
                $gradedAt = date('Y-m-d H:i:s', strtotime($submittedAt . ' +' . mt_rand(1, 10) . ' days'));
                if (strtotime($gradedAt) > time()) $gradedAt = $daysAgo(mt_rand(0, 10));
                $gradeStmt->execute([$subId, $asg['teacher_id'], round($score, 1), $maxScore,
                    $pick($comments), $status, $gradedAt, $gradedAt]);
            }
        }
    }

    $pdo->commit();
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo 'FAILED: ' . $e->getMessage() . "\n  at " . $e->getFile() . ':' . $e->getLine() . "\n";
    exit(1);
}

// ---------------------------------------------------------------------
// Notifications + activity logs (outside main txn for clarity)
// ---------------------------------------------------------------------
$pdo->beginTransaction();
try {
    // Notify teachers for the most recent waiting/under_review submissions
    $recent = $db->fetchAll(
        "SELECT s.id, s.status, s.submitted_at, a.title, u.full_name AS student_name, tu.id AS teacher_user_id
         FROM submissions s
         JOIN assignments a ON a.id = s.assignment_id
         JOIN teachers t ON t.id = a.teacher_id
         JOIN users tu ON tu.id = t.user_id
         JOIN students st ON st.id = s.student_id
         JOIN users u ON u.id = st.user_id
         WHERE s.status IN ('waiting_review','under_review')
         ORDER BY s.submitted_at DESC LIMIT 40"
    );
    $nStmt = $pdo->prepare('INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at) VALUES (?,?,?,?,?,?,?)');
    foreach ($recent as $i => $r) {
        $nStmt->execute([(int)$r['teacher_user_id'], 'warning', 'Baholash uchun yangi ish keldi',
            $r['student_name'] . ' — "' . $r['title'] . '"', '/teacher/submissions/' . $r['id'],
            $i < 25 ? 0 : 1, $r['submitted_at']]);
    }

    // Notify students for some recent graded submissions
    $graded = $db->fetchAll(
        "SELECT s.id, s.status, g.score, g.graded_at, a.title, su.id AS student_user_id
         FROM submissions s
         JOIN grades g ON g.submission_id = s.id
         JOIN students st ON st.id = s.student_id
         JOIN users su ON su.id = st.user_id
         JOIN assignments a ON a.id = s.assignment_id
         ORDER BY g.graded_at DESC LIMIT 60"
    );
    foreach ($graded as $i => $r) {
        $approved = $r['status'] === 'approved';
        $nStmt->execute([(int)$r['student_user_id'], $approved ? 'success' : 'danger',
            $approved ? 'Ishingiz tasdiqlandi' : 'Ishingiz rad etildi',
            $r['title'] . ' — ball: ' . number_format((float)$r['score'], 1),
            '/student/submissions/' . $r['id'], $i < 15 ? 0 : 1, $r['graded_at']]);
    }

    // Activity logs sample
    $logStmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, module, description, ip_address, user_agent, created_at) VALUES (?,?,?,?,?,?,?)');
    $adminId = (int) $db->fetchColumn("SELECT id FROM users WHERE username='admin'");
    $actions = [['login','auth','Tizimga kirdi'],['create','assignments','Topshiriq yaratildi'],
        ['grade','submissions','Ish baholandi'],['submit','submissions','Ish topshirildi'],
        ['create','students','Talaba qo‘shildi'],['update','groups','Guruh tahrirlandi']];
    for ($i = 0; $i < 200; $i++) {
        $a = $pick($actions);
        $logStmt->execute([$adminId, $a[0], $a[1], $a[2], '127.0.0.1', 'Mozilla/5.0', $daysAgo(mt_rand(0, 200))]);
    }

    $pdo->commit();
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo 'NOTIF/LOG step failed: ' . $e->getMessage() . "\n";
}

// ---------------------------------------------------------------------
// Verification report
// ---------------------------------------------------------------------
$studentsTotal = (int) $db->fetchColumn("SELECT COUNT(*) FROM students");
$subsTotal     = (int) $db->fetchColumn("SELECT COUNT(*) FROM submissions");
$apprTotal     = (int) $db->fetchColumn("SELECT COUNT(*) FROM submissions WHERE status='approved'");
$overallPct    = $subsTotal ? round($apprTotal / $subsTotal * 100, 1) : 0;

echo "\nDone in " . round(microtime(true) - $t0, 1) . "s\n";
echo "----------------------------------------\n";
echo "Students        : {$studentsTotal}\n";
echo "Teachers        : " . (int)$db->fetchColumn("SELECT COUNT(*) FROM teachers") . "\n";
echo "Groups          : " . (int)$db->fetchColumn("SELECT COUNT(*) FROM `groups`") . "\n";
echo "Assignments     : " . (int)$db->fetchColumn("SELECT COUNT(*) FROM assignments") . "\n";
echo "Submissions     : {$subsTotal}\n";
echo "Approved        : {$apprTotal} ({$overallPct}%)\n";

// Per-group approved %
$rows = $db->fetchAll(
    "SELECT g.name,
            COUNT(s.id) AS total,
            SUM(s.status='approved') AS approved
     FROM `groups` g
     JOIN students st ON st.group_id = g.id
     JOIN submissions s ON s.student_id = st.id
     GROUP BY g.id, g.name
     ORDER BY g.name"
);
$minPct = 100.0; $below = 0;
foreach ($rows as $r) {
    $pct = $r['total'] ? $r['approved'] / $r['total'] * 100 : 0;
    if ($pct < $minPct) $minPct = $pct;
    if ($pct < 60) $below++;
}
echo "Groups checked  : " . count($rows) . " | min approved%: " . round($minPct, 1) . "% | <60%: {$below}\n";
echo (($overallPct > 60 && $below === 0) ? "INVARIANT OK: har bir guruh va umumiy > 60% approved.\n" : "WARNING: invariant buzildi!\n");

// Per-university breakdown
echo "----------------------------------------\n";
echo "Universitetlar kesimi:\n";
$uniRows = $db->fetchAll(
    "SELECT un.name,
            COUNT(DISTINCT st.id) AS students,
            COUNT(DISTINCT g.id) AS groups_cnt,
            COUNT(s.id) AS total,
            SUM(s.status='approved') AS approved
     FROM universities un
     LEFT JOIN `groups` g ON g.university_id = un.id
     LEFT JOIN students st ON st.group_id = g.id
     LEFT JOIN submissions s ON s.student_id = st.id
     GROUP BY un.id, un.name ORDER BY un.name"
);
foreach ($uniRows as $r) {
    $pct = $r['total'] ? round($r['approved'] / $r['total'] * 100, 1) : 0;
    echo sprintf("  - %-45s talaba: %3d | guruh: %2d | ishlar: %4d | approved: %s%%\n",
        $r['name'], $r['students'], $r['groups_cnt'], $r['total'], $pct);
}
echo "----------------------------------------\n";
echo "Logins: admin/admin123, teacher/teacher123, student/student123, student2/student123\n";
