<?php
declare(strict_types=1);

requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($action === 'delete' && $id > 0) {
    if ((int) currentUser()['id'] === $id) {
        setFlash('error', 'Akun yang sedang login tidak bisa dihapus.');
        redirect('index.php?page=user-management');
    }

    $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);
    setFlash('success', 'User berhasil dihapus.');
    redirect('index.php?page=user-management');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $nama === '') {
        setFlash('error', 'Username dan nama wajib diisi.');
        redirect('index.php?page=user-management');
    }

    if ($id > 0) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id <> :id LIMIT 1');
        $check->execute(['username' => $username, 'id' => $id]);
        if ($check->fetch()) {
            setFlash('error', 'Username sudah digunakan.');
            redirect('index.php?page=user-management&action=edit&id=' . $id);
        }

        if ($password !== '') {
            $stmt = $pdo->prepare('UPDATE users SET username = :username, nama = :nama, role = :role, password = :password WHERE id = :id');
            $stmt->execute([
                'username' => $username,
                'nama' => $nama,
                'role' => $role,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $id,
            ]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username = :username, nama = :nama, role = :role WHERE id = :id');
            $stmt->execute([
                'username' => $username,
                'nama' => $nama,
                'role' => $role,
                'id' => $id,
            ]);
        }

        setFlash('success', 'User berhasil diperbarui.');
    } else {
        if ($password === '') {
            setFlash('error', 'Password wajib diisi untuk user baru.');
            redirect('index.php?page=user-management');
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $check->execute(['username' => $username]);
        if ($check->fetch()) {
            setFlash('error', 'Username sudah digunakan.');
            redirect('index.php?page=user-management');
        }

        $stmt = $pdo->prepare('INSERT INTO users (username, password, nama, role) VALUES (:username, :password, :nama, :role)');
        $stmt->execute([
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'nama' => $nama,
            'role' => $role,
        ]);
        setFlash('success', 'User berhasil ditambahkan.');
    }

    redirect('index.php?page=user-management');
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT id, username, nama, role FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $editData = $stmt->fetch();
}

$rows = $pdo->query('SELECT id, username, nama, role, created_at FROM users ORDER BY id DESC')->fetchAll();
?>
<div class="d-flex justify-content-end mb-2">
    <?php if (!$editData): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formUser">+ Tambah User</button>
    <?php endif; ?>
</div>

<div class="collapse <?= $editData ? 'show' : '' ?>" id="formUser">
    <div class="card mb-3">
        <div class="card-header"><?= $editData ? 'Edit User' : 'Tambah User' ?></div>
        <div class="card-body">
            <form method="post" action="index.php?page=user-management<?= $editData ? '&action=edit&id=' . (int) $editData['id'] : '' ?>">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" value="<?= h($editData['username'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nama</label>
                        <input type="text" class="form-control" name="nama" value="<?= h($editData['nama'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Role</label>
                        <select class="form-select" name="role">
                            <option value="user" <?= ($editData['role'] ?? '') === 'user' ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= ($editData['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Password <?= $editData ? '(kosongkan jika tidak diubah)' : '' ?></label>
                        <input type="password" class="form-control" name="password" <?= $editData ? '' : 'required' ?>>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button class="btn btn-primary" type="submit"><?= $editData ? 'Update' : 'Simpan' ?></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar User</div>
    <div class="card-body table-responsive">
        <table class="table table-striped datatable">
            <thead>
            <tr>
                <th>Username</th>
                <th>Nama</th>
                <th>Role</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h($row['username']) ?></td>
                    <td><?= h($row['nama']) ?></td>
                    <td><?= h($row['role']) ?></td>
                    <td><?= h($row['created_at']) ?></td>
                    <td>
                        <a href="index.php?page=user-management&action=edit&id=<?= (int) $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <?php if ((int) currentUser()['id'] !== (int) $row['id']): ?>
                            <a href="index.php?page=user-management&action=delete&id=<?= (int) $row['id'] ?>" class="btn btn-danger btn-sm btn-delete">Hapus</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
