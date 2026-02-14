<?php
declare(strict_types=1);

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($action === 'print' && $id > 0) {
    require_once __DIR__ . '/../../includes/pdf.php';

    $stmt = $pdo->prepare(
        'SELECT i.*, c.nama AS customer_nama, c.alamat AS customer_alamat, sj.nomor AS no_sj
        FROM invoices i
        JOIN customers c ON c.id = i.customer_id
        JOIN surat_jalan sj ON sj.id = i.surat_jalan_id
        WHERE i.id = :id'
    );
    $stmt->execute(['id' => $id]);
    $header = $stmt->fetch();
    if (!$header) {
        setFlash('error', 'Invoice tidak ditemukan.');
        redirect('index.php?page=invoice');
    }

    $dstmt = $pdo->prepare(
        'SELECT d.*, b.kode, b.nama
        FROM surat_jalan_detail d
        JOIN barang b ON b.id = d.barang_id
        WHERE d.surat_jalan_id = :id'
    );
    $dstmt->execute(['id' => $header['surat_jalan_id']]);
    $details = $dstmt->fetchAll();
    ob_start();
    ?>
    <html lang="id">
    <head>
        <title>Cetak Invoice</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000; padding: 6px; font-size: 12px; }
            .no-border td { border: none; padding: 2px 0; }
        </style>
    </head>
    <body onload="window.print()">
        <h2 style="text-align:center;margin:0;">INVOICE</h2>
        <table class="no-border">
            <tr><td width="20%">No Invoice</td><td>: <?= h($header['nomor']) ?></td></tr>
            <tr><td>Tanggal</td><td>: <?= h($header['tanggal']) ?></td></tr>
            <tr><td>No Surat Jalan</td><td>: <?= h($header['no_sj']) ?></td></tr>
            <tr><td>Customer</td><td>: <?= h($header['customer_nama']) ?></td></tr>
            <tr><td>Alamat</td><td>: <?= h($header['customer_alamat']) ?></td></tr>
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
        <br>
        <table>
            <tr><td width="70%">Subtotal</td><td><?= rupiah((float) $header['subtotal']) ?></td></tr>
            <tr><td>Diskon</td><td><?= rupiah((float) $header['diskon_nilai']) ?></td></tr>
            <tr><td>PPN</td><td><?= rupiah((float) $header['ppn']) ?></td></tr>
            <tr><td>Ongkos Kirim</td><td><?= rupiah((float) $header['ongkos_kirim']) ?></td></tr>
            <tr><td>Total</td><td><?= rupiah((float) $header['total']) ?></td></tr>
            <tr><td>DP</td><td><?= rupiah((float) $header['dp']) ?></td></tr>
            <tr><td>Sisa</td><td><?= rupiah((float) $header['sisa']) ?></td></tr>
        </table>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    streamPdf($html, 'invoice-' . $header['nomor'] . '.pdf');
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $suratJalanId = (int) ($_POST['surat_jalan_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $diskonPersen = (float) ($_POST['diskon_persen'] ?? 0);
    $ongkosKirim = (float) ($_POST['ongkos_kirim'] ?? 0);
    $dp = (float) ($_POST['dp'] ?? 0);
    $pembayaran = trim($_POST['pembayaran'] ?? 'Transfer');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($suratJalanId <= 0) {
        setFlash('error', 'Pilih surat jalan completed.');
        redirect('index.php?page=invoice');
    }

    $checkStmt = $pdo->prepare(
        'SELECT sj.*, c.id AS customer_id
        FROM surat_jalan sj
        JOIN customers c ON c.id = sj.customer_id
        LEFT JOIN invoices i ON i.surat_jalan_id = sj.id
        WHERE sj.id = :id AND sj.status = "completed" AND i.id IS NULL'
    );
    $checkStmt->execute(['id' => $suratJalanId]);
    $sj = $checkStmt->fetch();

    if (!$sj) {
        setFlash('error', 'Surat jalan tidak valid atau invoice sudah dibuat.');
        redirect('index.php?page=invoice');
    }

    $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM surat_jalan_detail WHERE surat_jalan_id = :id');
    $sumStmt->execute(['id' => $suratJalanId]);
    $subtotal = (float) $sumStmt->fetchColumn();
    $diskonNilai = $subtotal * ($diskonPersen / 100);
    $afterDiskon = $subtotal - $diskonNilai;
    $ppn = $sj['tipe_pajak'] === 'kena_pajak' ? $afterDiskon * ((float) $sj['ppn_persen'] / 100) : 0;
    $total = $afterDiskon + $ppn + $ongkosKirim;
    $sisa = max($total - $dp, 0);

    $nomor = generateRunningNumber($pdo, 'invoices', 'nomor', 'INV');

    $insert = $pdo->prepare(
        'INSERT INTO invoices (nomor, tanggal, surat_jalan_id, customer_id, subtotal, diskon_persen, diskon_nilai, ppn, ongkos_kirim, total, dp, sisa, pembayaran, keterangan, created_by)
        VALUES (:nomor, :tanggal, :surat_jalan_id, :customer_id, :subtotal, :diskon_persen, :diskon_nilai, :ppn, :ongkos_kirim, :total, :dp, :sisa, :pembayaran, :keterangan, :created_by)'
    );
    $insert->execute([
        'nomor' => $nomor,
        'tanggal' => $tanggal,
        'surat_jalan_id' => $suratJalanId,
        'customer_id' => (int) $sj['customer_id'],
        'subtotal' => $subtotal,
        'diskon_persen' => $diskonPersen,
        'diskon_nilai' => $diskonNilai,
        'ppn' => $ppn,
        'ongkos_kirim' => $ongkosKirim,
        'total' => $total,
        'dp' => $dp,
        'sisa' => $sisa,
        'pembayaran' => $pembayaran,
        'keterangan' => $keterangan,
        'created_by' => (int) currentUser()['id'],
    ]);

    setFlash('success', 'Invoice berhasil dibuat.');
    redirect('index.php?page=invoice');
}

$eligibleSuratJalan = $pdo->query(
    'SELECT sj.id, sj.nomor, sj.tanggal, c.nama AS customer_nama
    FROM surat_jalan sj
    JOIN customers c ON c.id = sj.customer_id
    LEFT JOIN invoices i ON i.surat_jalan_id = sj.id
    WHERE sj.status = "completed" AND i.id IS NULL
    ORDER BY sj.id DESC'
)->fetchAll();

$rows = $pdo->query(
    'SELECT i.*, sj.nomor AS no_sj, c.nama AS customer_nama
    FROM invoices i
    JOIN surat_jalan sj ON sj.id = i.surat_jalan_id
    JOIN customers c ON c.id = i.customer_id
    ORDER BY i.id DESC'
)->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formInvoice">+ Generate Invoice</button>
</div>

<div class="collapse" id="formInvoice">
    <div class="card mb-3">
        <div class="card-header">Generate Invoice (Status Surat Jalan: Completed)</div>
        <div class="card-body">
        <form method="post" action="index.php?page=invoice&action=create">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Surat Jalan Completed</label>
                    <select name="surat_jalan_id" class="form-select" required>
                        <option value="">- Pilih -</option>
                        <?php foreach ($eligibleSuratJalan as $sj): ?>
                            <option value="<?= (int) $sj['id'] ?>">
                                <?= h($sj['nomor'] . ' | ' . $sj['tanggal'] . ' | ' . $sj['customer_nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Diskon %</label>
                    <input type="number" name="diskon_persen" class="form-control" min="0" max="100" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ongkos Kirim</label>
                    <input type="number" name="ongkos_kirim" class="form-control" min="0" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label">DP</label>
                    <input type="number" name="dp" class="form-control" min="0" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Pembayaran</label>
                    <input type="text" name="pembayaran" class="form-control" value="Transfer">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" value="BCA / Rekening perusahaan">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary" type="submit">Generate</button>
                </div>
            </div>
        </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Invoice</div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>No Invoice</th>
                <th>Tanggal</th>
                <th>No SJ</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Sisa</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row['nomor']) ?></td>
                    <td><?= h($row['tanggal']) ?></td>
                    <td><?= h($row['no_sj']) ?></td>
                    <td><?= h($row['customer_nama']) ?></td>
                    <td><?= rupiah((float) $row['total']) ?></td>
                    <td><?= rupiah((float) $row['sisa']) ?></td>
                    <td>
                        <a class="btn btn-dark btn-sm" target="_blank" href="index.php?page=invoice&action=print&id=<?= (int) $row['id'] ?>">Cetak</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
