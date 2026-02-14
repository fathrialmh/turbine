<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function rupiah(float $value): string
{
    return 'Rp ' . number_format($value, 0, ',', '.');
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function generateRunningNumber(PDO $pdo, string $table, string $column, string $prefix): string
{
    $ym = date('Ym');
    $start = $prefix . '-' . $ym . '-';

    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE :prefix ORDER BY id DESC LIMIT 1");
    $stmt->execute(['prefix' => $start . '%']);
    $lastNumber = $stmt->fetchColumn();

    if (!$lastNumber) {
        return $start . '0001';
    }

    $lastSeq = (int) substr((string) $lastNumber, -4);
    $newSeq = str_pad((string) ($lastSeq + 1), 4, '0', STR_PAD_LEFT);

    return $start . $newSeq;
}

function generateMasterCode(PDO $pdo, string $table, string $column, string $prefix, int $pad = 4): string
{
    $stmt = $pdo->query("SELECT {$column} FROM {$table} ORDER BY id DESC LIMIT 1");
    $lastCode = (string) ($stmt->fetchColumn() ?: '');

    if ($lastCode === '' || strpos($lastCode, $prefix . '-') !== 0) {
        return $prefix . '-' . str_pad('1', $pad, '0', STR_PAD_LEFT);
    }

    $lastSeq = (int) substr($lastCode, -$pad);
    $newSeq = str_pad((string) ($lastSeq + 1), $pad, '0', STR_PAD_LEFT);

    return $prefix . '-' . $newSeq;
}
