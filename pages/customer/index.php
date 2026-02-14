<?php
declare(strict_types=1);

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare('DELETE FROM customers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    setFlash('success', 'Customer berhasil dihapus.');
    redirect('index.php?page=customer');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'kode' => '',
        'nama' => trim($_POST['nama'] ?? ''),
        'alamat' => trim($_POST['alamat'] ?? ''),
        'telepon' => trim($_POST['telepon'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'npwp' => trim($_POST['npwp'] ?? ''),
    ];

    if ($payload['nama'] === '') {
        setFlash('error', 'Nama customer wajib diisi.');
        redirect('index.php?page=customer');
    }

    if ($id > 0) {
        $currentStmt = $pdo->prepare('SELECT kode FROM customers WHERE id = :id');
        $currentStmt->execute(['id' => $id]);
        $payload['kode'] = (string) $currentStmt->fetchColumn();
        $stmt = $pdo->prepare('UPDATE customers SET kode=:kode, nama=:nama, alamat=:alamat, telepon=:telepon, email=:email, npwp=:npwp WHERE id=:id');
        $stmt->execute($payload + ['id' => $id]);
        setFlash('success', 'Customer berhasil diperbarui.');
    } else {
        $payload['kode'] = generateMasterCode($pdo, 'customers', 'kode', 'CUS');
        $stmt = $pdo->prepare('INSERT INTO customers (kode, nama, alamat, telepon, email, npwp) VALUES (:kode, :nama, :alamat, :telepon, :email, :npwp)');
        $stmt->execute($payload);
        setFlash('success', 'Customer berhasil ditambahkan.');
    }

    redirect('index.php?page=customer');
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editData = $stmt->fetch();
}

$rows = $pdo->query('SELECT * FROM customers ORDER BY id DESC')->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <?php if (!$editData): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formCustomer">+ Tambah Customer</button>
    <?php endif; ?>
</div>

<div class="collapse <?= $editData ? 'show' : '' ?>" id="formCustomer">
    <div class="card mb-3">
        <div class="card-header"><?= $editData ? 'Edit Customer' : 'Tambah Customer' ?></div>
        <div class="card-body">
        <form method="post" action="index.php?page=customer<?= $editData ? '&action=edit&id=' . (int) $editData['id'] : '' ?>">
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label">Kode</label>
                    <input type="text" class="form-control" value="<?= h($editData['kode'] ?? '(auto)') ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama</label>
                    <input type="text" class="form-control" name="nama" value="<?= h($editData['nama'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat"><?= h($editData['alamat'] ?? '') ?></textarea>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Telepon</label>
                    <input type="text" class="form-control" name="telepon" value="<?= h($editData['telepon'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= h($editData['email'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">NPWP</label>
                    <input type="text" class="form-control" name="npwp" value="<?= h($editData['npwp'] ?? '') ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit"><?= $editData ? 'Update' : 'Simpan' ?></button>
                    <?php if ($editData): ?>
                        <a href="index.php?page=customer" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Customer</div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Alamat</th>
                <th>Telepon</th>
                <th>Email</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row['kode']) ?></td>
                    <td><?= h($row['nama']) ?></td>
                    <td><?= h($row['alamat'] ?: '-') ?></td>
                    <td><?= h($row['telepon'] ?: '-') ?></td>
                    <td><?= h($row['email'] ?: '-') ?></td>
                    <td>
                        <a href="index.php?page=customer&action=edit&id=<?= (int) $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="index.php?page=customer&action=delete&id=<?= (int) $row['id'] ?>" class="btn btn-danger btn-sm btn-delete">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
