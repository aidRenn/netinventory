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

$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$passwordConfirmation = $_POST['password_confirmation'] ?? '';
$role = $_POST['role'] ?? '';

function fail($message)
{
    $_SESSION['user_error'] = $message;
    header('Location: /netinventory/app/users/create.php');
    exit;
}

// Validasi input
if ($nama === '' || $username === '' || $password === '') {
    fail('Semua kolom wajib harus diisi.');
}

if (strlen($nama) > 100 || strlen($username) > 50) {
    fail('Nama atau username melebihi batas karakter.');
}

if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
    fail('Username hanya boleh menggunakan huruf, angka, titik, garis bawah, dan tanda hubung.');
}

if (strlen($password) < 8) {
    fail('Password minimal harus terdiri dari 8 karakter.');
}

if ($password !== $passwordConfirmation) {
    fail('Konfirmasi password tidak sesuai.');
}

if (!in_array($role, ['Admin', 'Petugas'], true)) {
    fail('Role pengguna tidak valid.');
}

// Periksa username
$check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$check->execute([$username]);

if ($check->fetch()) {
    fail('Username sudah digunakan. Silakan gunakan username lain.');
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO users (nama, username, password, role)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $nama,
        $username,
        $passwordHash,
        $role,
    ]);

    $log = $pdo->prepare("
        INSERT INTO activity_logs (user_id, activity, description)
        VALUES (?, ?, ?)
    ");

    $log->execute([
        $_SESSION['user']['id'],
        'Tambah Pengguna',
        'Menambahkan pengguna ' . $username . ' dengan role ' . $role,
    ]);

    $pdo->commit();

    header('Location: /netinventory/app/users/index.php?success=created');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    fail('Gagal menyimpan pengguna. Silakan periksa kembali data yang dimasukkan.');
}
