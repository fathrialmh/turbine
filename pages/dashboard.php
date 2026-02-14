<?php
declare(strict_types=1);

/* ─── Summary Cards ─── */
$totalBarang    = (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();
$stokRendah     = (int) $pdo->query('SELECT COUNT(*) FROM barang WHERE stok <= 10')->fetchColumn();
$sjPending      = (int) $pdo->query('SELECT COUNT(*) FROM surat_jalan WHERE status = "pending"')->fetchColumn();
$totalCustomer  = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalSupplier  = (int) $pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn();
$totalInvoice   = (int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn();

/* ─── Monthly Surat Jalan Trend (last 6 months) ─── */
$sjMonthly = $pdo->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
           COUNT(*) AS total
    FROM surat_jalan
    WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY bulan
    ORDER BY bulan ASC
")->fetchAll();

/* ─── Monthly Barang Masuk Trend (last 6 months) ─── */
$bmMonthly = $pdo->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
           COUNT(*) AS total
    FROM barang_masuk
    WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY bulan
    ORDER BY bulan ASC
")->fetchAll();

/* ─── Monthly Revenue from Invoices (last 6 months) ─── */
$revenueMonthly = $pdo->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
           SUM(total) AS revenue
    FROM invoices
    WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY bulan
    ORDER BY bulan ASC
")->fetchAll();

/* ─── Surat Jalan Status Distribution ─── */
$sjStatus = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM surat_jalan
    GROUP BY status
")->fetchAll();

/* ─── Top 5 Barang Terlaris (by qty sold) ─── */
$topBarang = $pdo->query("
    SELECT b.nama, SUM(sjd.qty) AS total_qty
    FROM surat_jalan_detail sjd
    JOIN barang b ON b.id = sjd.barang_id
    GROUP BY sjd.barang_id
    ORDER BY total_qty DESC
    LIMIT 5
")->fetchAll();

/* ─── Barang Stok Rendah List ─── */
$stokRendahList = $pdo->query("
    SELECT kode, nama, stok, satuan
    FROM barang
    WHERE stok <= 10
    ORDER BY stok ASC
    LIMIT 5
")->fetchAll();

/* ─── Latest Transactions ─── */
$latestTransactions = $pdo->query(
    'SELECT sj.nomor, sj.tanggal, c.nama AS customer_nama, sj.status, sj.tipe_pajak
    FROM surat_jalan sj
    JOIN customers c ON c.id = sj.customer_id
    ORDER BY sj.id DESC
    LIMIT 8'
)->fetchAll();

/* ─── Prepare chart data ─── */
// Build unified month labels for last 6 months
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $months[] = date('Y-m', strtotime("-{$i} months"));
}

$monthLabels = array_map(function ($m) {
    $dt = DateTime::createFromFormat('Y-m', $m);
    return $dt ? $dt->format('M Y') : $m;
}, $months);

// Map data to months
$sjMap = array_column($sjMonthly, 'total', 'bulan');
$bmMap = array_column($bmMonthly, 'total', 'bulan');
$revMap = array_column($revenueMonthly, 'revenue', 'bulan');

$sjData = array_map(fn($m) => (int) ($sjMap[$m] ?? 0), $months);
$bmData = array_map(fn($m) => (int) ($bmMap[$m] ?? 0), $months);
$revData = array_map(fn($m) => (float) ($revMap[$m] ?? 0), $months);

// Status chart
$statusLabels = array_map(fn($s) => ucfirst($s['status']), $sjStatus);
$statusData = array_map(fn($s) => (int) $s['total'], $sjStatus);
$statusColors = [];
foreach ($sjStatus as $s) {
    $statusColors[] = match ($s['status']) {
        'pending'     => '#f59e0b',
        'in_progress' => '#3b82f6',
        'completed'   => '#10b981',
        default       => '#6b7280',
    };
}

// Top barang chart
$topBarangLabels = array_map(fn($b) => mb_strimwidth($b['nama'], 0, 25, '…'), $topBarang);
$topBarangData = array_map(fn($b) => (int) $b['total_qty'], $topBarang);
?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="dash-card dash-card-primary">
            <div class="dash-card-icon"><i class="bi bi-box-seam"></i></div>
            <div class="dash-card-body">
                <span class="dash-card-value"><?= $totalBarang ?></span>
                <span class="dash-card-label">Total Barang</span>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="dash-card dash-card-danger">
            <div class="dash-card-icon"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="dash-card-body">
                <span class="dash-card-value"><?= $stokRendah ?></span>
                <span class="dash-card-label">Stok Rendah</span>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="dash-card dash-card-warning">
            <div class="dash-card-icon"><i class="bi bi-clock-history"></i></div>
            <div class="dash-card-body">
                <span class="dash-card-value"><?= $sjPending ?></span>
                <span class="dash-card-label">SJ Pending</span>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="dash-card dash-card-success">
            <div class="dash-card-icon"><i class="bi bi-people"></i></div>
            <div class="dash-card-body">
                <span class="dash-card-value"><?= $totalCustomer ?></span>
                <span class="dash-card-label">Customer</span>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="dash-card dash-card-cyan">
            <div class="dash-card-icon"><i class="bi bi-truck"></i></div>
            <div class="dash-card-body">
                <span class="dash-card-value"><?= $totalSupplier ?></span>
                <span class="dash-card-label">Supplier</span>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="dash-card dash-card-purple">
            <div class="dash-card-icon"><i class="bi bi-receipt"></i></div>
            <div class="dash-card-body">
                <span class="dash-card-value"><?= $totalInvoice ?></span>
                <span class="dash-card-label">Invoice</span>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 1: Trend + Revenue -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="fw-semibold mb-0"><i class="bi bi-graph-up me-2 text-primary"></i>Tren Transaksi (6 Bulan Terakhir)</h6>
            </div>
            <div class="card-body">
                <canvas id="chartTrend" height="280"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="fw-semibold mb-0"><i class="bi bi-pie-chart me-2 text-warning"></i>Status Surat Jalan</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="chartStatus" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2: Revenue + Top Barang -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="fw-semibold mb-0"><i class="bi bi-cash-stack me-2 text-success"></i>Revenue Bulanan (6 Bulan Terakhir)</h6>
            </div>
            <div class="card-body">
                <canvas id="chartRevenue" height="260"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="fw-semibold mb-0"><i class="bi bi-trophy me-2 text-primary"></i>Top 5 Barang Terlaris</h6>
            </div>
            <div class="card-body">
                <?php if (empty($topBarang)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        Belum ada data penjualan.
                    </div>
                <?php else: ?>
                    <canvas id="chartTopBarang" height="260"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Stok Rendah + Latest Transactions -->
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="fw-semibold mb-0"><i class="bi bi-exclamation-octagon me-2 text-danger"></i>Stok Rendah</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($stokRendahList)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                        Semua stok aman.
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($stokRendahList as $item): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-3">
                                <div>
                                    <div class="fw-medium"><?= h($item['nama']) ?></div>
                                    <small class="text-muted"><?= h($item['kode']) ?></small>
                                </div>
                                <span class="badge <?= $item['stok'] <= 5 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill">
                                    <?= $item['stok'] ?> <?= h($item['satuan']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="fw-semibold mb-0"><i class="bi bi-list-check me-2 text-info"></i>Transaksi Surat Jalan Terbaru</h6>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Nomor SJ</th>
                        <th>Tanggal</th>
                        <th>Customer</th>
                        <th>Pajak</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$latestTransactions): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($latestTransactions as $trx): ?>
                        <tr>
                            <td><span class="fw-medium"><?= h($trx['nomor']) ?></span></td>
                            <td><?= date('d M Y', strtotime($trx['tanggal'])) ?></td>
                            <td><?= h($trx['customer_nama']) ?></td>
                            <td>
                                <?php if ($trx['tipe_pajak'] === 'kena_pajak'): ?>
                                    <span class="badge bg-primary-subtle text-primary">Kena Pajak</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Non Pajak</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $statusBadge = match ($trx['status']) {
                                    'pending'     => 'bg-warning text-dark',
                                    'in_progress' => 'bg-info text-white',
                                    'completed'   => 'bg-success',
                                    default       => 'bg-secondary',
                                };
                                ?>
                                <span class="badge <?= $statusBadge ?>"><?= ucfirst(str_replace('_', ' ', $trx['status'])) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fontFamily = "'Segoe UI', system-ui, -apple-system, sans-serif";
    Chart.defaults.font.family = fontFamily;
    Chart.defaults.font.size = 12;

    // ─── Trend Chart (Surat Jalan + Barang Masuk) ───
    new Chart(document.getElementById('chartTrend'), {
        type: 'line',
        data: {
            labels: <?= json_encode($monthLabels) ?>,
            datasets: [
                {
                    label: 'Surat Jalan',
                    data: <?= json_encode($sjData) ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.08)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#3b82f6',
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'Barang Masuk',
                    data: <?= json_encode($bmData) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#10b981',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { usePointStyle: true, padding: 20 } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, precision: 0 },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // ─── Status Doughnut Chart ───
    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($statusLabels) ?>,
            datasets: [{
                data: <?= json_encode($statusData) ?>,
                backgroundColor: <?= json_encode($statusColors) ?>,
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 16, font: { size: 12 } }
                }
            }
        }
    });

    // ─── Revenue Bar Chart ───
    new Chart(document.getElementById('chartRevenue'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthLabels) ?>,
            datasets: [{
                label: 'Revenue (Rp)',
                data: <?= json_encode($revData) ?>,
                backgroundColor: 'rgba(16, 185, 129, 0.7)',
                borderColor: '#10b981',
                borderWidth: 1,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(ctx.raw);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (v) {
                            if (v >= 1000000) return 'Rp ' + (v / 1000000).toFixed(1) + 'jt';
                            if (v >= 1000) return 'Rp ' + (v / 1000).toFixed(0) + 'rb';
                            return 'Rp ' + v;
                        }
                    },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // ─── Top Barang Horizontal Bar ───
    var topBarangEl = document.getElementById('chartTopBarang');
    if (topBarangEl) {
        new Chart(topBarangEl, {
            type: 'bar',
            data: {
                labels: <?= json_encode($topBarangLabels) ?>,
                datasets: [{
                    label: 'Qty Terjual',
                    data: <?= json_encode($topBarangData) ?>,
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.75)',
                        'rgba(99, 102, 241, 0.75)',
                        'rgba(139, 92, 246, 0.75)',
                        'rgba(168, 85, 247, 0.75)',
                        'rgba(192, 132, 252, 0.75)'
                    ],
                    borderWidth: 0,
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, precision: 0 },
                        grid: { color: 'rgba(0,0,0,0.04)' }
                    },
                    y: { grid: { display: false } }
                }
            }
        });
    }
});
</script>
