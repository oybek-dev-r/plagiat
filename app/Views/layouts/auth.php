<?php /** @var string $content */ ?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Kirish') ?> — <?= e(config('app.name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <?= $content ?>
        </div>
        <p class="text-center text-white-50 mt-3 mb-0 small">
            &copy; <?= date('Y') ?> <?= e(config('app.name')) ?>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php foreach (($_flash ?? []) as $type => $msg): if ($msg): ?>
    <script>
        Swal.fire({
            icon: '<?= $type === "error" ? "error" : ($type === "warning" ? "warning" : "success") ?>',
            title: '<?= e($msg) ?>',
            toast: true, position: 'top-end', timer: 3500,
            showConfirmButton: false, timerProgressBar: true
        });
    </script>
    <?php endif; endforeach; ?>
</body>
</html>
