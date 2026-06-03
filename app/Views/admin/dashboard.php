<?php /** @var array $stats */ ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Universitetlar', $stats['universities'], 'bi-bank', 'info'],
        ['Talabalar', $stats['students'], 'bi-mortarboard', 'primary'],
        ["O'qituvchilar", $stats['teachers'], 'bi-person-video3', 'info'],
        ['Guruhlar', $stats['groups'], 'bi-people', 'secondary'],
        ['Topshiriqlar', $stats['assignments'], 'bi-journal-text', 'dark'],
        ['Yuklangan ishlar', $stats['submissions'], 'bi-cloud-upload', 'purple'],
        ['Tasdiqlangan', $stats['approved'], 'bi-check-circle', 'success'],
        ['Rad etilgan', $stats['rejected'], 'bi-x-circle', 'danger'],
        ['Baholash kutilmoqda', $stats['pending'], 'bi-hourglass-split', 'warning'],
    ];
    foreach ($cards as [$label, $value, $icon, $color]):
        $bg = $color === 'purple' ? 'background:#ede9fe;color:#7c3aed' : '';
        $textClass = $color === 'purple' ? '' : "text-{$color}";
        $iconBg = $color === 'purple' ? '' : "bg-{$color} bg-opacity-10 {$textClass}";
    ?>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon <?= $iconBg ?>" style="<?= $bg ?>">
                    <i class="bi <?= $icon ?>"></i>
                </div>
                <div>
                    <div class="stat-value"><?= number_format($value) ?></div>
                    <div class="stat-label"><?= e($label) ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up me-2"></i>Oylar kesimida topshirilgan ishlar</div>
            <div class="card-body"><canvas id="monthlyChart" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-2"></i>Ishlar holati</div>
            <div class="card-body"><canvas id="statusChart" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-building me-2"></i>Fakultetlar kesimida topshiriqlar</div>
            <div class="card-body"><canvas id="facultyChart" height="150"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bank me-2"></i>Universitetlar kesimida ishlar (jami / tasdiqlangan)</div>
            <div class="card-body"><canvas id="universityChart" height="150"></canvas></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    const { data } = await App.request('/admin/dashboard/charts');

    const months = (data.monthly || []).map(r => r.ym);
    const monthVals = (data.monthly || []).map(r => +r.cnt);
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: { labels: months, datasets: [{ label: 'Ishlar', data: monthVals,
            borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.1)', fill: true, tension: .35 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    const statusLabels = { pending:'Kutilmoqda', processing:'Tekshirilmoqda', waiting_review:'Tekshiruv kutilmoqda',
        under_review:'Ko\'rilmoqda', approved:'Tasdiqlangan', rejected:'Rad etilgan', rejected_auto:'Avto rad' };
    const st = data.byStatus || [];
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: { labels: st.map(r => statusLabels[r.status] || r.status),
            datasets: [{ data: st.map(r => +r.cnt),
                backgroundColor: ['#94a3b8','#0dcaf0','#ffc107','#4f46e5','#198754','#dc3545','#b91c1c'] }] },
        options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
    });

    const fac = data.byFaculty || [];
    new Chart(document.getElementById('facultyChart'), {
        type: 'bar',
        data: { labels: fac.map(r => r.faculty || 'Aniqlanmagan'),
            datasets: [{ label: 'Topshiriqlar', data: fac.map(r => +r.cnt), backgroundColor: '#7c3aed', borderRadius: 6 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    const uni = data.byUniversity || [];
    new Chart(document.getElementById('universityChart'), {
        type: 'bar',
        data: { labels: uni.map(r => r.university),
            datasets: [
                { label: 'Jami ishlar', data: uni.map(r => +r.total), backgroundColor: '#94a3b8', borderRadius: 6 },
                { label: 'Tasdiqlangan', data: uni.map(r => +(r.approved || 0)), backgroundColor: '#198754', borderRadius: 6 }
            ] },
        options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
