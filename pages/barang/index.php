<?php
declare(strict_types=1);

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$filterTipe = $_GET['tipe'] ?? '';

if ($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare('DELETE FROM barang WHERE id = :id');
    $stmt->execute(['id' => $id]);
    setFlash('success', 'Data barang berhasil dihapus.');
    redirect('index.php?page=barang');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'kode' => '',
        'nama' => trim($_POST['nama'] ?? ''),
        'satuan' => trim($_POST['satuan'] ?? 'PCS'),
        'harga_beli' => (float) ($_POST['harga_beli'] ?? 0),
        'harga_jual' => (float) ($_POST['harga_jual'] ?? 0),
        'stok' => (int) ($_POST['stok'] ?? 0),
        'tipe' => ($_POST['tipe'] ?? 'lokal') === 'impor' ? 'impor' : 'lokal',
        'supplier_id' => !empty($_POST['supplier_id']) ? (int) $_POST['supplier_id'] : null,
    ];

    if ($payload['nama'] === '') {
        setFlash('error', 'Nama barang wajib diisi.');
        redirect('index.php?page=barang');
    }

    if ($id > 0) {
        $currentStmt = $pdo->prepare('SELECT kode FROM barang WHERE id = :id');
        $currentStmt->execute(['id' => $id]);
        $payload['kode'] = (string) $currentStmt->fetchColumn();
        $sql = 'UPDATE barang SET kode = :kode, nama = :nama, satuan = :satuan, harga_beli = :harga_beli, harga_jual = :harga_jual, stok = :stok, tipe = :tipe, supplier_id = :supplier_id WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($payload + ['id' => $id]);
        setFlash('success', 'Data barang berhasil diperbarui.');
    } else {
        $payload['kode'] = generateMasterCode($pdo, 'barang', 'kode', 'BRG');
        $sql = 'INSERT INTO barang (kode, nama, satuan, harga_beli, harga_jual, stok, tipe, supplier_id) VALUES (:kode, :nama, :satuan, :harga_beli, :harga_jual, :stok, :tipe, :supplier_id)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($payload);
        setFlash('success', 'Data barang berhasil ditambahkan.');
    }
    redirect('index.php?page=barang');
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM barang WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editData = $stmt->fetch();
}

$supplierRows = $pdo->query('SELECT id, nama FROM suppliers ORDER BY nama')->fetchAll();

$query = 'SELECT b.*, s.nama AS supplier_nama FROM barang b LEFT JOIN suppliers s ON s.id = b.supplier_id';
$params = [];
if ($filterTipe === 'lokal' || $filterTipe === 'impor') {
    $query .= ' WHERE b.tipe = :tipe';
    $params['tipe'] = $filterTipe;
}
$query .= ' ORDER BY b.id DESC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <?php if (!$editData): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formBarang">+ Tambah Barang</button>
    <?php endif; ?>
</div>

<div class="collapse <?= $editData ? 'show' : '' ?>" id="formBarang">
    <div class="card mb-3">
        <div class="card-header"><?= $editData ? 'Edit Barang' : 'Tambah Barang' ?></div>
        <div class="card-body">
        <form method="post" action="index.php?page=barang<?= $editData ? '&action=edit&id=' . (int) $editData['id'] : '' ?>">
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
                    <label class="form-label">Satuan</label>
                    <input type="text" class="form-control" name="satuan" value="<?= h($editData['satuan'] ?? 'PCS') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipe</label>
                    <select name="tipe" class="form-select">
                        <option value="lokal" <?= ($editData['tipe'] ?? '') === 'lokal' ? 'selected' : '' ?>>Lokal</option>
                        <option value="impor" <?= ($editData['tipe'] ?? '') === 'impor' ? 'selected' : '' ?>>Impor</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Stok</label>
                    <input type="number" class="form-control" name="stok" value="<?= h((string) ($editData['stok'] ?? 0)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Harga Beli</label>
                    <input type="number" class="form-control" name="harga_beli" value="<?= h((string) ($editData['harga_beli'] ?? 0)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Harga Jual</label>
                    <input type="number" class="form-control" name="harga_jual" value="<?= h((string) ($editData['harga_jual'] ?? 0)) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">- Pilih -</option>
                        <?php foreach ($supplierRows as $sup): ?>
                            <option value="<?= (int) $sup['id'] ?>" <?= (int) ($editData['supplier_id'] ?? 0) === (int) $sup['id'] ? 'selected' : '' ?>>
                                <?= h($sup['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit"><?= $editData ? 'Update' : 'Simpan' ?></button>
                    <?php if ($editData): ?>
                        <a href="index.php?page=barang" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Daftar Barang</span>
        <form class="d-flex gap-2" method="get">
            <input type="hidden" name="page" value="barang">
            <select class="form-select form-select-sm" name="tipe" onchange="this.form.submit()">
                <option value="">Semua Tipe</option>
                <option value="lokal" <?= $filterTipe === 'lokal' ? 'selected' : '' ?>>Lokal</option>
                <option value="impor" <?= $filterTipe === 'impor' ? 'selected' : '' ?>>Impor</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Tipe</th>
                <th>Stok</th>
                <th>Harga Beli</th>
                <th>Harga Jual</th>
                <th>Supplier</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row['kode']) ?></td>
                    <td><?= h($row['nama']) ?></td>
                    <td><?= h($row['tipe']) ?></td>
                    <td><?= (int) $row['stok'] ?></td>
                    <td><?= rupiah((float) $row['harga_beli']) ?></td>
                    <td><?= rupiah((float) $row['harga_jual']) ?></td>
                    <td><?= h($row['supplier_nama'] ?? '-') ?></td>
                    <td>
                        <a href="index.php?page=barang&action=edit&id=<?= (int) $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="index.php?page=barang&action=delete&id=<?= (int) $row['id'] ?>" class="btn btn-danger btn-sm btn-delete">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
