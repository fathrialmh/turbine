<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$page = $_GET['page'] ?? 'dashboard';
$allowedPages = [
    'dashboard' => __DIR__ . '/pages/dashboard.php',
    'barang' => __DIR__ . '/pages/barang/index.php',
    'supplier' => __DIR__ . '/pages/supplier/index.php',
    'customer' => __DIR__ . '/pages/customer/index.php',
    'barang-masuk' => __DIR__ . '/pages/barang-masuk/index.php',
    'surat-jalan' => __DIR__ . '/pages/surat-jalan/index.php',
    'invoice' => __DIR__ . '/pages/invoice/index.php',
    'user-management' => __DIR__ . '/pages/user/index.php',
];

$role = currentUser()['role'] ?? 'user';
$rolePages = $role === 'admin'
    ? array_keys($allowedPages)
    : ['surat-jalan'];

if (!isset($allowedPages[$page])) {
    $page = $role === 'admin' ? 'dashboard' : 'surat-jalan';
}

if (!in_array($page, $rolePages, true)) {
    setFlash('error', 'Anda tidak memiliki akses ke menu tersebut.');
    redirect('index.php?page=' . ($role === 'admin' ? 'dashboard' : 'surat-jalan'));
}

$pageTitle = ucfirst(str_replace('-', ' ', $page)) . ' - Sistem Turbine';
$flash = getFlash();

// Jalur khusus print harus dieksekusi sebelum layout mengirim output HTML.
$action = $_GET['action'] ?? '';
if (
    $action === 'print' &&
    in_array($page, ['surat-jalan', 'invoice'], true)
) {
    require $allowedPages[$page];
    exit;
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <div class="topbar">
        <div>
            <h5 class="mb-0"><?= h(ucfirst(str_replace('-', ' ', $page))) ?></h5>
            <small class="text-muted">Selamat datang, <?= h(currentUser()['nama'] ?? '-') ?></small>
        </div>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type'] === 'error' ? 'danger' : 'success') ?>">
            <?= h($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php require $allowedPages[$page]; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

