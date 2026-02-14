<?php
declare(strict_types=1);

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($action === 'status' && $id > 0) {
    $status = $_GET['status'] ?? 'pending';
    if (!in_array($status, ['pending', 'in_progress', 'completed'], true)) {
        $status = 'pending';
    }
    $stmt = $pdo->prepare('UPDATE surat_jalan SET status = :status WHERE id = :id');
    $stmt->execute(['status' => $status, 'id' => $id]);
    setFlash('success', 'Status surat jalan diperbarui.');
    redirect('index.php?page=surat-jalan');
}

if ($action === 'print' && $id > 0) {
    require_once __DIR__ . '/../../includes/pdf.php';

    $stmt = $pdo->prepare('SELECT sj.*, c.nama AS customer_nama, c.alamat AS customer_alamat FROM surat_jalan sj JOIN customers c ON c.id = sj.customer_id WHERE sj.id = :id');
    $stmt->execute(['id' => $id]);
    $header = $stmt->fetch();

    $dstmt = $pdo->prepare('SELECT d.*, b.kode, b.nama FROM surat_jalan_detail d JOIN barang b ON b.id = d.barang_id WHERE d.surat_jalan_id = :id');
    $dstmt->execute(['id' => $id]);
    $details = $dstmt->fetchAll();

    if (!$header) {
        setFlash('error', 'Data surat jalan tidak ditemukan.');
        redirect('index.php?page=surat-jalan');
    }
    ob_start();
    ?>
    <html lang="id">
    <head>
        <title>Cetak Surat Jalan</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000; padding: 6px; font-size: 12px; }
            .no-border td { border: none; padding: 2px 0; }
        </style>
    </head>
    <body onload="window.print()">
        <h2 style="text-align:center;margin:0;">SURAT JALAN</h2>
        <table class="no-border">
            <tr><td width="20%">Nomor</td><td>: <?= h($header['nomor']) ?></td></tr>
            <tr><td>Tanggal</td><td>: <?= h($header['tanggal']) ?></td></tr>
            <tr><td>Customer</td><td>: <?= h($header['customer_nama']) ?></td></tr>
            <tr><td>Alamat Kirim</td><td>: <?= h($header['alamat_kirim'] ?: $header['customer_alamat']) ?></td></tr>
            <tr><td>Tipe Pajak</td><td>: <?= h($header['tipe_pajak']) ?></td></tr>
            <tr><td>Status</td><td>: <?= h($header['status']) ?></td></tr>
        </table>
        <br>
        <table>
            <thead>
            <tr><th>No</th><th>Barang</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
            <?php $no = 1; foreach ($details as $detail): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= h($detail['kode'] . ' - ' . $detail['nama']) ?></td>
                    <td><?= (int) $detail['qty'] ?></td>
                    <td><?= rupiah((float) $detail['harga']) ?></td>
                    <td><?= rupiah((float) $detail['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    streamPdf($html, 'surat-jalan-' . $header['nomor'] . '.pdf');
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor = generateRunningNumber($pdo, 'surat_jalan', 'nomor', 'SJ');
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $customerId = (int) ($_POST['customer_id'] ?? 0);
    $alamatKirim = trim($_POST['alamat_kirim'] ?? '');
    $noPo = trim($_POST['no_po'] ?? '');
    $noPolisi = trim($_POST['no_polisi'] ?? '');
    $sopir = trim($_POST['sopir'] ?? '');
    $tipePajak = ($_POST['tipe_pajak'] ?? 'tidak_kena_pajak') === 'kena_pajak' ? 'kena_pajak' : 'tidak_kena_pajak';
    $ppnPersen = $tipePajak === 'kena_pajak' ? 11 : 0;
    $pembayaran = trim($_POST['pembayaran'] ?? 'C.O.D');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $barangIds = $_POST['barang_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $hargas = $_POST['harga'] ?? [];

    if ($customerId <= 0 || empty($barangIds)) {
        setFlash('error', 'Customer dan detail barang wajib diisi.');
        redirect('index.php?page=surat-jalan');
    }

    try {
        $pdo->beginTransaction();

        $insertSj = $pdo->prepare('INSERT INTO surat_jalan (nomor, tanggal, customer_id, alamat_kirim, no_po, no_polisi, sopir, tipe_pajak, ppn_persen, status, pembayaran, keterangan, created_by) VALUES (:nomor, :tanggal, :customer_id, :alamat_kirim, :no_po, :no_polisi, :sopir, :tipe_pajak, :ppn_persen, :status, :pembayaran, :keterangan, :created_by)');
        $insertSj->execute([
            'nomor' => $nomor,
            'tanggal' => $tanggal,
            'customer_id' => $customerId,
            'alamat_kirim' => $alamatKirim,
            'no_po' => $noPo,
            'no_polisi' => $noPolisi,
            'sopir' => $sopir,
            'tipe_pajak' => $tipePajak,
            'ppn_persen' => $ppnPersen,
            'status' => 'pending',
            'pembayaran' => $pembayaran,
            'keterangan' => $keterangan,
            'created_by' => (int) currentUser()['id'],
        ]);
        $suratJalanId = (int) $pdo->lastInsertId();

        $insertDetail = $pdo->prepare('INSERT INTO surat_jalan_detail (surat_jalan_id, barang_id, qty, harga, subtotal) VALUES (:surat_jalan_id, :barang_id, :qty, :harga, :subtotal)');
        $stokCheck = $pdo->prepare('SELECT stok FROM barang WHERE id = :id FOR UPDATE');
        $stokUpdate = $pdo->prepare('UPDATE barang SET stok = stok - :qty WHERE id = :id');

        foreach ($barangIds as $index => $barangIdRaw) {
            $barangId = (int) $barangIdRaw;
            $qty = (int) ($qtys[$index] ?? 0);
            $hargaLine = (float) ($hargas[$index] ?? 0);
            if ($barangId <= 0 || $qty <= 0) {
                continue;
            }

            $stokCheck->execute(['id' => $barangId]);
            $currentStok = (int) $stokCheck->fetchColumn();
            if ($currentStok < $qty) {
                throw new RuntimeException('Stok barang tidak cukup.');
            }

            $subtotal = $hargaLine;
            $harga = $qty > 0 ? ($hargaLine / $qty) : 0;
            $insertDetail->execute([
                'surat_jalan_id' => $suratJalanId,
                'barang_id' => $barangId,
                'qty' => $qty,
                'harga' => $harga,
                'subtotal' => $subtotal,
            ]);

            $stokUpdate->execute(['qty' => $qty, 'id' => $barangId]);
        }

        $pdo->commit();
        setFlash('success', 'Surat jalan berhasil dibuat dan stok barang berkurang.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('error', 'Gagal membuat surat jalan: ' . $e->getMessage());
    }

    redirect('index.php?page=surat-jalan');
}

$customers = $pdo->query('SELECT id, nama, alamat FROM customers ORDER BY nama')->fetchAll();
$barangs = $pdo->query('SELECT id, kode, nama, harga_jual, stok FROM barang ORDER BY nama')->fetchAll();

$rows = $pdo->query(
    'SELECT sj.*, c.nama AS customer_nama
    FROM surat_jalan sj
    JOIN customers c ON c.id = sj.customer_id
    ORDER BY sj.id DESC'
)->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formSuratJalan">+ Buat Surat Jalan</button>
</div>

<div class="collapse" id="formSuratJalan">
    <div class="card mb-3">
        <div class="card-header">Buat Surat Jalan</div>
        <div class="card-body">
        <form method="post" action="index.php?page=surat-jalan&action=create">
            <div class="row g-2 mb-2">
                <div class="col-md-2">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select" id="sj-customer" required>
                        <option value="">- Pilih -</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= (int) $customer['id'] ?>" data-alamat="<?= h($customer['alamat'] ?? '') ?>"><?= h($customer['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Alamat Kirim</label>
                    <input type="text" name="alamat_kirim" class="form-control" id="sj-alamat-kirim">
                </div>
                <div class="col-md-2">
                    <label class="form-label">No PO</label>
                    <input type="text" name="no_po" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Pembayaran</label>
                    <input type="text" name="pembayaran" class="form-control" value="C.O.D">
                </div>
                <div class="col-md-2">
                    <label class="form-label">No Polisi</label>
                    <input type="text" name="no_polisi" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sopir</label>
                    <input type="text" name="sopir" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipe Pajak</label>
                    <select name="tipe_pajak" class="form-select">
                        <option value="tidak_kena_pajak">Tidak Kena Pajak</option>
                        <option value="kena_pajak">Kena Pajak (PPN 11%)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control">
                </div>
            </div>

            <div class="table-responsive mb-2">
                <table class="table table-bordered" id="sj-detail-table">
                    <thead>
                    <tr>
                        <th style="width: 45%">Barang</th>
                        <th style="width: 15%">Stok</th>
                        <th style="width: 10%">Qty</th>
                        <th style="width: 15%">Harga</th>
                        <th style="width: 15%">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <select name="barang_id[]" class="form-select sj-barang" required>
                                <option value="">- Pilih Barang -</option>
                                <?php foreach ($barangs as $barang): ?>
                                    <option value="<?= (int) $barang['id'] ?>" data-stok="<?= (int) $barang['stok'] ?>" data-harga="<?= (float) $barang['harga_jual'] ?>">
                                        <?= h($barang['kode'] . ' - ' . $barang['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" class="form-control sj-stok" readonly></td>
                        <td><input type="number" name="qty[]" class="form-control sj-qty" min="1" value="1" required></td>
                        <td><input type="number" name="harga[]" class="form-control sj-harga" min="0" value="0" readonly required></td>
                        <td><button class="btn btn-danger btn-sm sj-remove-row" type="button">Hapus</button></td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <button class="btn btn-secondary btn-sm" type="button" id="sj-add-row">+ Tambah Baris</button>
            <button class="btn btn-primary btn-sm" type="submit">Simpan Surat Jalan</button>
        </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Surat Jalan</div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>Nomor</th>
                <th>Tanggal</th>
                <th>Customer</th>
                <th>Tipe Pajak</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row['nomor']) ?></td>
                    <td><?= h($row['tanggal']) ?></td>
                    <td><?= h($row['customer_nama']) ?></td>
                    <td><?= h($row['tipe_pajak']) ?></td>
                    <td><?= h($row['status']) ?></td>
                    <td class="d-flex gap-1">
                        <a class="btn btn-outline-secondary btn-sm" href="index.php?page=surat-jalan&action=status&id=<?= (int) $row['id'] ?>&status=pending">Pending</a>
                        <a class="btn btn-outline-primary btn-sm" href="index.php?page=surat-jalan&action=status&id=<?= (int) $row['id'] ?>&status=in_progress">In Progress</a>
                        <a class="btn btn-outline-success btn-sm" href="index.php?page=surat-jalan&action=status&id=<?= (int) $row['id'] ?>&status=completed">Completed</a>
                        <a class="btn btn-dark btn-sm" target="_blank" href="index.php?page=surat-jalan&action=print&id=<?= (int) $row['id'] ?>">Cetak</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (() => {
        const addRowBtn = document.getElementById('sj-add-row');
        const tbody = document.querySelector('#sj-detail-table tbody');
        const customerSelect = document.getElementById('sj-customer');
        const alamatInput = document.getElementById('sj-alamat-kirim');
        const optionHtml = `<?php foreach ($barangs as $barang): ?><option value="<?= (int) $barang['id'] ?>" data-stok="<?= (int) $barang['stok'] ?>" data-harga="<?= (float) $barang['harga_jual'] ?>"><?= h($barang['kode'] . ' - ' . $barang['nama']) ?></option><?php endforeach; ?>`;

        function bindRows() {
            const recalculateRow = (tr) => {
                const select = tr.querySelector('.sj-barang');
                const qtyInput = tr.querySelector('.sj-qty');
                const stokInput = tr.querySelector('.sj-stok');
                const hargaInput = tr.querySelector('.sj-harga');
                if (!select || !qtyInput || !stokInput || !hargaInput) {
                    return;
                }

                const opt = select.options[select.selectedIndex];
                const stok = Number(opt?.getAttribute('data-stok') || 0);
                const hargaSatuan = Number(opt?.getAttribute('data-harga') || 0);
                const qty = Number(qtyInput.value || 0);

                stokInput.value = stok > 0 ? stok : '';
                hargaInput.value = qty > 0 ? (hargaSatuan * qty) : 0;
            };

            document.querySelectorAll('.sj-barang').forEach((select) => {
                select.onchange = function () {
                    recalculateRow(this.closest('tr'));
                };
            });

            document.querySelectorAll('.sj-qty').forEach((qtyInput) => {
                qtyInput.oninput = function () {
                    recalculateRow(this.closest('tr'));
                };
            });

            document.querySelectorAll('.sj-remove-row').forEach((btn) => {
                btn.onclick = function () {
                    if (tbody.querySelectorAll('tr').length === 1) return;
                    this.closest('tr').remove();
                };
            });

            tbody.querySelectorAll('tr').forEach((tr) => recalculateRow(tr));
        }

        addRowBtn.addEventListener('click', () => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select name="barang_id[]" class="form-select sj-barang" required>
                        <option value="">- Pilih Barang -</option>
                        ${optionHtml}
                    </select>
                </td>
                <td><input type="text" class="form-control sj-stok" readonly></td>
                <td><input type="number" name="qty[]" class="form-control sj-qty" min="1" value="1" required></td>
                <td><input type="number" name="harga[]" class="form-control sj-harga" min="0" value="0" readonly required></td>
                <td><button class="btn btn-danger btn-sm sj-remove-row" type="button">Hapus</button></td>
            `;
            tbody.appendChild(tr);
            bindRows();
        });

        if (customerSelect && alamatInput) {
            customerSelect.addEventListener('change', () => {
                const selected = customerSelect.options[customerSelect.selectedIndex];
                alamatInput.value = selected ? (selected.getAttribute('data-alamat') || '') : '';
            });
        }

        bindRows();
    })();
</script>
