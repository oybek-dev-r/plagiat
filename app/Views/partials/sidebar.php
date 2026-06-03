<?php
/** @var string $role */
use App\Core\Request;

$uri = (new Request())->uri();
$active = fn(string $path) => str_starts_with($uri, $path) ? 'active' : '';

$menus = [
    'admin' => [
        ['/admin/dashboard',      'bi-speedometer2', 'Dashboard'],
        ['__h', '', 'Foydalanuvchilar'],
        ['/admin/teachers',       'bi-person-video3', "O'qituvchilar"],
        ['/admin/students',       'bi-mortarboard',  'Talabalar'],
        ['/admin/roles',          'bi-shield-lock',  'Rollar & Ruxsatlar'],
        ['__h', '', 'Tashkiliy tuzilma'],
        ['/admin/universities',   'bi-bank',         'Universitetlar'],
        ['/admin/academic-years', 'bi-calendar3',    "O'quv yillari"],
        ['/admin/faculties',      'bi-building',     'Fakultetlar'],
        ['/admin/departments',    'bi-diagram-3',    'Kafedralar'],
        ['/admin/groups',         'bi-people',       'Guruhlar'],
        ['__h', '', 'Tizim'],
        ['/admin/logs',           'bi-clock-history','Audit log'],
    ],
    'teacher' => [
        ['/teacher/dashboard',    'bi-speedometer2', 'Dashboard'],
        ['/teacher/assignments',  'bi-journal-text', 'Topshiriqlar'],
        ['/teacher/submissions',  'bi-inbox',        'Kelgan ishlar'],
    ],
    'student' => [
        ['/student/dashboard',    'bi-speedometer2', 'Dashboard'],
        ['/student/assignments',  'bi-journal-text', 'Topshiriqlar'],
        ['/student/submissions',  'bi-file-earmark-check', 'Mening ishlarim'],
    ],
];
$items = $menus[$role] ?? [];
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <i class="bi bi-shield-check"></i>
        <span>Antiplagiat</span>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($items as $item): ?>
            <?php if ($item[0] === '__h'): ?>
                <div class="sidebar-heading"><?= e($item[2]) ?></div>
            <?php else: ?>
                <a href="<?= $item[0] ?>" class="sidebar-link <?= $active($item[0]) ?>">
                    <i class="bi <?= $item[1] ?>"></i>
                    <span><?= e($item[2]) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
