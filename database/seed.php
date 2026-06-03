<?php
/**
 * Database seeder — run from CLI:  php database/seed.php
 * Populates roles, permissions, RBAC links and demo accounts/data.
 */

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;

$db = Database::instance();
$pdo = $db->pdo();

echo "Seeding database...\n";

// Clear existing data (respecting FK order).
// NOTE: TRUNCATE triggers an implicit COMMIT, so it must run BEFORE beginTransaction().
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'activity_logs','grades','notifications','ai_detection_results','plagiarism_results',
    'submissions','assignment_groups','assignments','students','teachers','groups',
    'departments','faculties','universities','academic_years','role_permissions','permissions','users','roles'
] as $t) {
    $pdo->exec("TRUNCATE TABLE `$t`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$pdo->beginTransaction();
try {
    // ---- Roles ----
    $roles = [
        ['Administrator', 'admin',   'Tizimning to\'liq boshqaruvi', 1],
        ['O\'qituvchi',   'teacher', 'Topshiriqlar va baholash',     1],
        ['Talaba',        'student', 'Topshiriqlarni topshirish',    1],
    ];
    $roleIds = [];
    $stmt = $pdo->prepare('INSERT INTO roles (name, slug, description, is_system) VALUES (?,?,?,?)');
    foreach ($roles as $r) {
        $stmt->execute($r);
        $roleIds[$r[1]] = (int) $pdo->lastInsertId();
    }
    echo "  - roles\n";

    // ---- Permissions ----
    $permissions = [
        // module => [ [name, slug], ... ]
        'users'       => [['Foydalanuvchilarni ko\'rish','users.view'],['Foydalanuvchi yaratish','users.create'],['Foydalanuvchini tahrirlash','users.update'],['Foydalanuvchini o\'chirish','users.delete']],
        'structure'   => [['Tashkiliy tuzilma ko\'rish','structure.view'],['Tuzilmani boshqarish','structure.manage']],
        'roles'       => [['Rollarni ko\'rish','roles.view'],['Rollarni boshqarish','roles.manage']],
        'assignments' => [['Topshiriqlarni ko\'rish','assignments.view'],['Topshiriq yaratish','assignments.create'],['Topshiriqni tahrirlash','assignments.update'],['Topshiriqni o\'chirish','assignments.delete']],
        'submissions' => [['Ishlarni ko\'rish','submissions.view'],['Ish topshirish','submissions.create'],['Ishni baholash','submissions.grade']],
        'reports'     => [['Hisobotlarni ko\'rish','reports.view']],
    ];
    $permIds = [];
    $stmt = $pdo->prepare('INSERT INTO permissions (name, slug, module) VALUES (?,?,?)');
    foreach ($permissions as $module => $perms) {
        foreach ($perms as $p) {
            $stmt->execute([$p[0], $p[1], $module]);
            $permIds[$p[1]] = (int) $pdo->lastInsertId();
        }
    }
    echo "  - permissions\n";

    // ---- Role-Permission mapping ----
    $map = [
        'admin'   => array_keys($permIds), // all
        'teacher' => ['assignments.view','assignments.create','assignments.update','assignments.delete','submissions.view','submissions.grade','reports.view'],
        'student' => ['assignments.view','submissions.view','submissions.create'],
    ];
    $stmt = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?,?)');
    foreach ($map as $roleSlug => $slugs) {
        foreach ($slugs as $slug) {
            $stmt->execute([$roleIds[$roleSlug], $permIds[$slug]]);
        }
    }
    echo "  - role_permissions\n";

    // ---- Helper to create a user ----
    $userStmt = $pdo->prepare(
        'INSERT INTO users (role_id, full_name, username, email, phone, password, status)
         VALUES (?,?,?,?,?,?,?)'
    );
    $makeUser = function (string $roleSlug, string $name, string $username, string $email, string $phone, string $pass) use ($userStmt, $pdo, $roleIds) {
        $userStmt->execute([
            $roleIds[$roleSlug], $name, $username, $email, $phone,
            password_hash($pass, PASSWORD_BCRYPT), 'active'
        ]);
        return (int) $pdo->lastInsertId();
    };

    // ---- Admin ----
    $makeUser('admin', 'Tizim Administratori', 'admin', 'admin@plagiat.test', '+998901112233', 'admin123');
    echo "  - admin user (admin / admin123)\n";

    // ---- Academic years ----
    $ayStmt = $pdo->prepare('INSERT INTO academic_years (name, start_date, end_date, is_active) VALUES (?,?,?,?)');
    $ayStmt->execute(['2025-2026', '2025-09-01', '2026-06-30', 1]);
    $ayId = (int) $pdo->lastInsertId();
    $ayStmt->execute(['2026-2027', '2026-09-01', '2027-06-30', 0]);
    echo "  - academic_years\n";

    // ---- University ----
    $uniStmt = $pdo->prepare('INSERT INTO universities (name, code, address) VALUES (?,?,?)');
    $uniStmt->execute(['Toshkent davlat pedagogika universiteti', 'TDPU', 'Toshkent sh.']);
    $uniId = (int) $pdo->lastInsertId();
    echo "  - university\n";

    // ---- Faculties ----
    $facStmt = $pdo->prepare('INSERT INTO faculties (name, code) VALUES (?,?)');
    $facStmt->execute(['Axborot texnologiyalari fakulteti', 'ATF']);
    $facId = (int) $pdo->lastInsertId();
    $facStmt->execute(['Iqtisodiyot fakulteti', 'IQT']);

    // ---- Departments ----
    $depStmt = $pdo->prepare('INSERT INTO departments (faculty_id, name, code) VALUES (?,?,?)');
    $depStmt->execute([$facId, 'Dasturiy injiniring kafedrasi', 'DI']);
    $depId = (int) $pdo->lastInsertId();
    $depStmt->execute([$facId, 'Kompyuter tizimlari kafedrasi', 'KT']);
    echo "  - faculties + departments\n";

    // ---- Groups ----
    $grpStmt = $pdo->prepare('INSERT INTO `groups` (name, university_id, faculty_id, department_id, academic_year_id) VALUES (?,?,?,?,?)');
    $grpStmt->execute(['DI-21-01', $uniId, $facId, $depId, $ayId]);
    $grpId = (int) $pdo->lastInsertId();
    $grpStmt->execute(['DI-21-02', $uniId, $facId, $depId, $ayId]);
    echo "  - groups\n";

    // ---- Teacher ----
    $teacherUserId = $makeUser('teacher', 'Aliyev Valijon Akramovich', 'teacher', 'teacher@plagiat.test', '+998901234567', 'teacher123');
    $tStmt = $pdo->prepare('INSERT INTO teachers (user_id, department_id) VALUES (?,?)');
    $tStmt->execute([$teacherUserId, $depId]);
    echo "  - teacher user (teacher / teacher123)\n";

    // ---- Students ----
    $sStmt = $pdo->prepare('INSERT INTO students (user_id, group_id, student_no) VALUES (?,?,?)');
    $studentUserId = $makeUser('student', 'Karimov Sardor Bahodirovich', 'student', 'student@plagiat.test', '+998935556677', 'student123');
    $sStmt->execute([$studentUserId, $grpId, 'STU-2025-001']);

    $s2 = $makeUser('student', 'Yusupova Nilufar Anvarovna', 'student2', 'student2@plagiat.test', '+998937778899', 'student123');
    $sStmt->execute([$s2, $grpId, 'STU-2025-002']);
    echo "  - students (student / student123, student2 / student123)\n";

    $pdo->commit();
    echo "\nDone. Seed completed successfully.\n";
    echo "----------------------------------------\n";
    echo "Login accounts:\n";
    echo "  Admin   : admin   / admin123\n";
    echo "  Teacher : teacher / teacher123\n";
    echo "  Student : student / student123\n";
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "SEED FAILED: " . $e->getMessage() . "\n";
    echo "  at " . $e->getFile() . ':' . $e->getLine() . "\n";
    exit(1);
}
