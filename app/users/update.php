<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user']['role'] !== 'Admin') {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /netinventory/app/users/index.php');
    exit;
}

// Validasi CSRF
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

// Mengambil data
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');

$password = $_POST['password'] ?? '';
$passwordConfirmation = $_POST['password_confirmation'] ?? '';

$role = $_POST['role'] ?? '';

// Fungsi pesan error
function fail($message, $id)
{
    $_SESSION['user_error'] = $message;
    header('Location: /netinventory/app/users/edit.php?id=' . (int) $id);
    exit;
}

// Validasi ID
if (!$id || $id < 1) {
    header('Location: /netinventory/app/users/index.php');
    exit;
}

// Validasi input
if ($nama === '' || $username === '') {
    fail('Nama dan username wajib diisi.', $id);
}

if (strlen($nama) > 100 || strlen($username) > 50) {
    fail('Nama atau username melebihi batas karakter.', $id);
}

if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
    fail('Username hanya boleh menggunakan huruf, angka, titik, garis bawah, dan tanda hubung.', $id);
}

if (!in_array($role, ['Admin', 'Petugas'], true)) {
    fail('Role pengguna tidak valid.', $id);
}

// Memastikan pengguna tersedia
$checkUser = $pdo->prepare("
    SELECT id
    FROM users
    WHERE id = ?
");

$checkUser->execute([$id]);

if (!$checkUser->fetch()) {
    header('Location: /netinventory/app/users/index.php');
    exit;
}

// Memastikan username belum digunakan
$checkUsername = $pdo->prepare("
    SELECT id
    FROM users
    WHERE username = ? AND id != ?
");

$checkUsername->execute([$username, $id]);

if ($checkUsername->fetch()) {
    fail('Username sudah digunakan oleh pengguna lain.', $id);
}

// Validasi password
if ($password !== '') {
    if (strlen($password) < 8) {
        fail('Password baru minimal harus terdiri dari 8 karakter.', $id);
    }

    if ($password !== $passwordConfirmation) {
        fail('Konfirmasi password baru tidak sesuai.', $id);
    }
} elseif ($passwordConfirmation !== '') {
    fail('Isi password baru terlebih dahulu.', $id);
}

// Proses update
try {
    $pdo->beginTransaction();

    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users
            SET nama = ?, username = ?, password = ?, role = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $nama,
            $username,
            $passwordHash,
            $role,
            $id,
        ]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE users
            SET nama = ?, username = ?, role = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $nama,
            $username,
            $role,
            $id,
        ]);
    }

    // Catat aktivitas
    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Edit Pengguna',
        'Memperbarui data pengguna ' . $username . ' dengan role ' . $role,
    ]);

    $pdo->commit();

    // Memperbarui session jika akun sendiri diedit
    if ((int) $id === (int) $_SESSION['user']['id']) {
        $_SESSION['user']['nama'] = $nama;
        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['role'] = $role;
    }

    header('Location: /netinventory/app/users/index.php?success=updated');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    fail('Gagal memperbarui data pengguna.', $id);
}
