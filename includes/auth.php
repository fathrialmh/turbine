<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

function requireAdmin(): void
{
    requireLogin();

    $user = currentUser();
    if (($user['role'] ?? '') !== 'admin') {
        setFlash('error', 'Akses ditolak.');
        redirect('index.php');
    }
}
