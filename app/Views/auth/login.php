<div class="auth-header text-center">
    <div class="auth-logo"><i class="bi bi-shield-check"></i></div>
    <h4 class="mb-1"><?= e(config('app.name')) ?></h4>
    <p class="text-muted small mb-0">Talabalar ishlarini plagiat va AI tekshiruvi</p>
</div>

<form method="POST" action="/login" class="auth-form" autocomplete="off">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">Login</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control" placeholder="Login" required autofocus>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label">Parol</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="password" class="form-control" placeholder="Parol" required>
            <span class="input-group-text toggle-password" style="cursor:pointer"><i class="bi bi-eye"></i></span>
        </div>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">
        <i class="bi bi-box-arrow-in-right me-1"></i> Kirish
    </button>
</form>

<div class="auth-demo mt-4">
    <p class="text-muted small text-center mb-2">Demo akkauntlar:</p>
    <div class="row g-2 small text-center">
        <div class="col-4"><div class="demo-chip">admin<br><span>admin123</span></div></div>
        <div class="col-4"><div class="demo-chip">teacher<br><span>teacher123</span></div></div>
        <div class="col-4"><div class="demo-chip">student<br><span>student123</span></div></div>
    </div>
</div>

<script>
document.querySelector('.toggle-password')?.addEventListener('click', function () {
    const inp = document.getElementById('password');
    const icon = this.querySelector('i');
    if (inp.type === 'password') { inp.type = 'text'; icon.className = 'bi bi-eye-slash'; }
    else { inp.type = 'password'; icon.className = 'bi bi-eye'; }
});
document.querySelectorAll('.demo-chip').forEach(chip => {
    chip.style.cursor = 'pointer';
    chip.addEventListener('click', () => {
        const [u, p] = chip.innerText.split('\n');
        document.querySelector('[name=username]').value = u.trim();
        document.querySelector('[name=password]').value = p.trim();
    });
});
</script>
