<?php
declare(strict_types=1);

$action = $_GET['action'] ?? 'list';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor = generateRunningNumber($pdo, 'barang_masuk', 'nomor', 'BM');
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $supplierId = (int) ($_POST['supplier_id'] ?? 0);
    $tipe = ($_POST['tipe'] ?? 'lokal') === 'impor' ? 'impor' : 'lokal';
    $nomorBc = trim($_POST['nomor_bc'] ?? '');
    $tanggalBc = $_POST['tanggal_bc'] ?? null;
    $pelabuhan = trim($_POST['pelabuhan'] ?? '');
    $negaraAsal = trim($_POST['negara_asal'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $barangIds = $_POST['barang_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $hargaBelis = $_POST['harga_beli'] ?? [];

    if ($supplierId <= 0 || empty($barangIds)) {
        setFlash('error', 'Supplier dan detail barang wajib diisi.');
        redirect('index.php?page=barang-masuk');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('INSERT INTO barang_masuk (nomor, tanggal, supplier_id, tipe, nomor_bc, tanggal_bc, pelabuhan, negara_asal, total_nilai, keterangan, created_by) VALUES (:nomor, :tanggal, :supplier_id, :tipe, :nomor_bc, :tanggal_bc, :pelabuhan, :negara_asal, :total_nilai, :keterangan, :created_by)');
        $stmt->execute([
            'nomor' => $nomor,
            'tanggal' => $tanggal,
            'supplier_id' => $supplierId,
            'tipe' => $tipe,
            'nomor_bc' => $tipe === 'impor' ? $nomorBc : null,
            'tanggal_bc' => $tipe === 'impor' ? ($tanggalBc ?: null) : null,
            'pelabuhan' => $tipe === 'impor' ? $pelabuhan : null,
            'negara_asal' => $tipe === 'impor' ? $negaraAsal : null,
            'total_nilai' => 0,
            'keterangan' => $keterangan,
            'created_by' => (int) currentUser()['id'],
        ]);
        $barangMasukId = (int) $pdo->lastInsertId();

        $totalNilai = 0.0;
        $detailStmt = $pdo->prepare('INSERT INTO barang_masuk_detail (barang_masuk_id, barang_id, qty, harga_beli, subtotal) VALUES (:barang_masuk_id, :barang_id, :qty, :harga_beli, :subtotal)');
        $updateStokStmt = $pdo->prepare('UPDATE barang SET stok = stok + :qty, harga_beli = :harga_beli WHERE id = :barang_id');

        foreach ($barangIds as $index => $barangIdRaw) {
            $barangId = (int) $barangIdRaw;
            $qty = (int) ($qtys[$index] ?? 0);
            $hargaBeli = (float) ($hargaBelis[$index] ?? 0);
            if ($barangId <= 0 || $qty <= 0) {
                continue;
            }

            $subtotal = $qty * $hargaBeli;
            $totalNilai += $subtotal;

            $detailStmt->execute([
                'barang_masuk_id' => $barangMasukId,
                'barang_id' => $barangId,
                'qty' => $qty,
                'harga_beli' => $hargaBeli,
                'subtotal' => $subtotal,
            ]);

            $updateStokStmt->execute([
                'qty' => $qty,
                'harga_beli' => $hargaBeli,
                'barang_id' => $barangId,
            ]);
        }

        $upTotal = $pdo->prepare('UPDATE barang_masuk SET total_nilai = :total WHERE id = :id');
        $upTotal->execute(['total' => $totalNilai, 'id' => $barangMasukId]);

        $pdo->commit();
        setFlash('success', 'Transaksi barang masuk berhasil disimpan.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('error', 'Gagal simpan barang masuk: ' . $e->getMessage());
    }

    redirect('index.php?page=barang-masuk');
}

$suppliers = $pdo->query('SELECT id, nama, tipe FROM suppliers ORDER BY nama')->fetchAll();
$barangs = $pdo->query('SELECT id, kode, nama, harga_beli FROM barang ORDER BY nama')->fetchAll();

$rows = $pdo->query(
    'SELECT bm.*, s.nama AS supplier_nama, u.nama AS dibuat_oleh
    FROM barang_masuk bm
    JOIN suppliers s ON s.id = bm.supplier_id
    JOIN users u ON u.id = bm.created_by
    ORDER BY bm.id DESC'
)->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formBarangMasuk">+ Input Barang Masuk</button>
</div>

<div class="collapse" id="formBarangMasuk">
    <div class="card mb-3">
        <div class="card-header">Input Barang Masuk</div>
        <div class="card-body">
        <form method="post" action="index.php?page=barang-masuk&action=create">
            <div class="row g-2 mb-2">
                <div class="col-md-2">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">- Pilih -</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= (int) $supplier['id'] ?>"><?= h($supplier['nama']) ?> (<?= h($supplier['tipe']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipe</label>
                    <select name="tipe" class="form-select bm-tipe">
                        <option value="lokal">Lokal</option>
                        <option value="impor">Impor</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control">
                </div>
            </div>

            <div class="row g-2 mb-2 bm-impor-fields" style="display:none;">
                <div class="col-md-3">
                    <label class="form-label">Nomor BC</label>
                    <input type="text" name="nomor_bc" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal BC</label>
                    <input type="date" name="tanggal_bc" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Pelabuhan</label>
                    <input type="text" name="pelabuhan" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Negara Asal</label>
                    <input type="text" name="negara_asal" class="form-control">
                </div>
            </div>

            <div class="table-responsive mb-2">
                <table class="table table-bordered" id="bm-detail-table">
                    <thead>
                    <tr>
                        <th style="width: 45%">Barang</th>
                        <th style="width: 15%">Qty</th>
                        <th style="width: 20%">Harga Beli</th>
                        <th style="width: 20%">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <select name="barang_id[]" class="form-select" required>
                                <option value="">- Pilih Barang -</option>
                                <?php foreach ($barangs as $barang): ?>
                                    <option value="<?= (int) $barang['id'] ?>"><?= h($barang['kode'] . ' - ' . $barang['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="number" name="qty[]" class="form-control" min="1" value="1" required></td>
                        <td><input type="number" name="harga_beli[]" class="form-control" min="0" value="0" required></td>
                        <td><button class="btn btn-danger btn-sm remove-row" type="button">Hapus</button></td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <button class="btn btn-secondary btn-sm" type="button" id="bm-add-row">+ Tambah Baris</button>
            <button class="btn btn-primary btn-sm" type="submit">Simpan Barang Masuk</button>
        </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Riwayat Barang Masuk</div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>Nomor</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>Tipe</th>
                <th>Total</th>
                <th>Dibuat Oleh</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row['nomor']) ?></td>
                    <td><?= h($row['tanggal']) ?></td>
                    <td><?= h($row['supplier_nama']) ?></td>
                    <td><?= h($row['tipe']) ?></td>
                    <td><?= rupiah((float) $row['total_nilai']) ?></td>
                    <td><?= h($row['dibuat_oleh']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (() => {
        const tipeSelect = document.querySelector('.bm-tipe');
        const imporFields = document.querySelector('.bm-impor-fields');
        const addRowBtn = document.getElementById('bm-add-row');
        const tbody = document.querySelector('#bm-detail-table tbody');
        const optionHtml = `<?php foreach ($barangs as $barang): ?><option value="<?= (int) $barang['id'] ?>"><?= h($barang['kode'] . ' - ' . $barang['nama']) ?></option><?php endforeach; ?>`;

        function toggleImporFields() {
            imporFields.style.display = tipeSelect.value === 'impor' ? 'flex' : 'none';
        }

        function bindRemoveButtons() {
            document.querySelectorAll('.remove-row').forEach((btn) => {
                btn.onclick = function () {
                    if (tbody.querySelectorAll('tr').length === 1) return;
                    this.closest('tr').remove();
                };
            });
        }

        addRowBtn.addEventListener('click', () => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select name="barang_id[]" class="form-select" required>
                        <option value="">- Pilih Barang -</option>
                        ${optionHtml}
                    </select>
                </td>
                <td><input type="number" name="qty[]" class="form-control" min="1" value="1" required></td>
                <td><input type="number" name="harga_beli[]" class="form-control" min="0" value="0" required></td>
                <td><button class="btn btn-danger btn-sm remove-row" type="button">Hapus</button></td>
            `;
            tbody.appendChild(tr);
            bindRemoveButtons();
        });

        tipeSelect.addEventListener('change', toggleImporFields);
        toggleImporFields();
        bindRemoveButtons();
    })();
</script>
