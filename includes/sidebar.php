<?php
declare(strict_types=1);

$currentPage = $_GET['page'] ?? 'dashboard';
$role = currentUser()['role'] ?? 'user';
?>
<aside class="sidebar">
    <div class="sidebar-brand">Sistem turbine</div>
    <nav class="nav flex-column">
        <?php if ($role === 'admin'): ?>
        <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard">Dashboard</a>
        <a class="nav-link <?= $currentPage === 'barang' ? 'active' : '' ?>" href="index.php?page=barang">Master Barang</a>
        <a class="nav-link <?= $currentPage === 'barang-masuk' ? 'active' : '' ?>" href="index.php?page=barang-masuk">Barang Masuk</a>
        <a class="nav-link <?= $currentPage === 'supplier' ? 'active' : '' ?>" href="index.php?page=supplier">Supplier</a>
        <a class="nav-link <?= $currentPage === 'customer' ? 'active' : '' ?>" href="index.php?page=customer">Customer</a>
        <a class="nav-link <?= $currentPage === 'surat-jalan' ? 'active' : '' ?>" href="index.php?page=surat-jalan">Surat Jalan</a>
        <a class="nav-link <?= $currentPage === 'invoice' ? 'active' : '' ?>" href="index.php?page=invoice">Invoice</a>
        <a class="nav-link <?= $currentPage === 'user-management' ? 'active' : '' ?>" href="index.php?page=user-management">User Management</a>
        <?php else: ?>
        <a class="nav-link <?= $currentPage === 'surat-jalan' ? 'active' : '' ?>" href="index.php?page=surat-jalan">Surat Jalan</a>
        <?php endif; ?>
    </nav>
</aside>
