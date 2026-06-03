<?php
/** @var string $content */
use App\Core\Auth;
use App\Core\View;
$user = Auth::user();
$role = Auth::role();
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($title ?? 'Dashboard') ?> — <?= e(config('app.name')) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="app-layout">
    <!-- Sidebar -->
    <?= View::renderPartial('partials.sidebar', ['role' => $role, 'user' => $user]) ?>

    <!-- Main -->
    <div class="app-main">
        <!-- Topbar -->
        <nav class="topbar">
            <button class="btn btn-link text-dark sidebar-toggle d-lg-none" id="sidebarToggle">
                <i class="bi bi-list fs-4"></i>
            </button>
            <h5 class="topbar-title mb-0"><?= e($title ?? 'Dashboard') ?></h5>

            <div class="topbar-right ms-auto d-flex align-items-center gap-3">
                <!-- Notifications -->
                <div class="dropdown">
                    <button class="btn position-relative notif-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="badge bg-danger rounded-pill notif-count d-none">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Bildirishnomalar</strong>
                            <a href="#" class="small notif-readall">Hammasini o'qildi</a>
                        </div>
                        <div class="notif-list" style="max-height:340px;overflow-y:auto">
                            <div class="text-center text-muted py-4 small">Yuklanmoqda...</div>
                        </div>
                    </div>
                </div>

                <!-- User menu -->
                <div class="dropdown">
                    <button class="btn user-btn d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <span class="avatar"><?= e(mb_substr($user['full_name'] ?? 'U', 0, 1)) ?></span>
                        <span class="d-none d-md-inline">
                            <span class="d-block fw-semibold small text-start"><?= e($user['full_name'] ?? '') ?></span>
                            <span class="d-block text-muted" style="font-size:.72rem"><?= e($user['role_name'] ?? '') ?></span>
                        </span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted"><?= e($user['email'] ?? '') ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="/logout">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Chiqish
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Content -->
        <main class="app-content">
            <?= $content ?>
        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>

<?php foreach (($_flash ?? []) as $type => $msg): if ($msg): ?>
<script>
    App.toast('<?= $type === "error" ? "error" : ($type === "warning" ? "warning" : "success") ?>', '<?= e($msg) ?>');
</script>
<?php endif; endforeach; ?>

<?= $scripts ?? '' ?>
</body>
</html>
