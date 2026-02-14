<?php
declare(strict_types=1);

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare('DELETE FROM suppliers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    setFlash('success', 'Supplier berhasil dihapus.');
    redirect('index.php?page=supplier');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'kode' => '',
        'nama' => trim($_POST['nama'] ?? ''),
        'alamat' => trim($_POST['alamat'] ?? ''),
        'telepon' => trim($_POST['telepon'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'npwp' => trim($_POST['npwp'] ?? ''),
        'tipe' => ($_POST['tipe'] ?? 'lokal') === 'impor' ? 'impor' : 'lokal',
        'negara_asal' => trim($_POST['negara_asal'] ?? ''),
    ];

    if ($payload['nama'] === '') {
        setFlash('error', 'Nama supplier wajib diisi.');
        redirect('index.php?page=supplier');
    }

    if ($payload['tipe'] === 'lokal') {
        $payload['negara_asal'] = '';
    }

    if ($id > 0) {
        $currentStmt = $pdo->prepare('SELECT kode FROM suppliers WHERE id = :id');
        $currentStmt->execute(['id' => $id]);
        $payload['kode'] = (string) $currentStmt->fetchColumn();
        $stmt = $pdo->prepare('UPDATE suppliers SET kode=:kode, nama=:nama, alamat=:alamat, telepon=:telepon, email=:email, npwp=:npwp, tipe=:tipe, negara_asal=:negara_asal WHERE id=:id');
        $stmt->execute($payload + ['id' => $id]);
        setFlash('success', 'Supplier berhasil diperbarui.');
    } else {
        $payload['kode'] = generateMasterCode($pdo, 'suppliers', 'kode', 'SUP');
        $stmt = $pdo->prepare('INSERT INTO suppliers (kode, nama, alamat, telepon, email, npwp, tipe, negara_asal) VALUES (:kode, :nama, :alamat, :telepon, :email, :npwp, :tipe, :negara_asal)');
        $stmt->execute($payload);
        setFlash('success', 'Supplier berhasil ditambahkan.');
    }

    redirect('index.php?page=supplier');
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editData = $stmt->fetch();
}

$rows = $pdo->query('SELECT * FROM suppliers ORDER BY id DESC')->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <?php if (!$editData): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formSupplier">+ Tambah Supplier</button>
    <?php endif; ?>
</div>

<div class="collapse <?= $editData ? 'show' : '' ?>" id="formSupplier">
    <div class="card mb-3">
        <div class="card-header"><?= $editData ? 'Edit Supplier' : 'Tambah Supplier' ?></div>
        <div class="card-body">
        <form method="post" action="index.php?page=supplier<?= $editData ? '&action=edit&id=' . (int) $editData['id'] : '' ?>">
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label">Kode</label>
                    <input type="text" class="form-control" value="<?= h($editData['kode'] ?? '(auto)') ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama</label>
                    <input type="text" class="form-control" name="nama" value="<?= h($editData['nama'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipe</label>
                    <select class="form-select supplier-tipe" name="tipe">
                        <option value="lokal" <?= ($editData['tipe'] ?? '') === 'lokal' ? 'selected' : '' ?>>Lokal</option>
                        <option value="impor" <?= ($editData['tipe'] ?? '') === 'impor' ? 'selected' : '' ?>>Impor</option>
                    </select>
                </div>
                <div class="col-md-4 supplier-negara-wrap">
                    <label class="form-label">Negara Asal (Impor)</label>
                    <input type="text" class="form-control" name="negara_asal" value="<?= h($editData['negara_asal'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat"><?= h($editData['alamat'] ?? '') ?></textarea>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Telepon</label>
                    <input type="text" class="form-control" name="telepon" value="<?= h($editData['telepon'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= h($editData['email'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">NPWP</label>
                    <input type="text" class="form-control" name="npwp" value="<?= h($editData['npwp'] ?? '') ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit"><?= $editData ? 'Update' : 'Simpan' ?></button>
                    <?php if ($editData): ?>
                        <a href="index.php?page=supplier" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Supplier</div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Tipe</th>
                <th>Negara Asal</th>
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
                    <td><?= h($row['tipe']) ?></td>
                    <td><?= h($row['negara_asal'] ?: '-') ?></td>
                    <td><?= h($row['telepon'] ?: '-') ?></td>
                    <td><?= h($row['email'] ?: '-') ?></td>
                    <td>
                        <a href="index.php?page=supplier&action=edit&id=<?= (int) $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="index.php?page=supplier&action=delete&id=<?= (int) $row['id'] ?>" class="btn btn-danger btn-sm btn-delete">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (() => {
        const tipe = document.querySelector('.supplier-tipe');
        const negaraWrap = document.querySelector('.supplier-negara-wrap');

        function toggleNegara() {
            negaraWrap.style.display = tipe.value === 'impor' ? 'block' : 'none';
        }

        if (tipe && negaraWrap) {
            toggleNegara();
            tipe.addEventListener('change', toggleNegara);
        }
    })();
</script>
