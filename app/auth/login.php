<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user'])) {
    header('Location: ../dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id, nama, username, password, role
                FROM users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                'username' => $username
            ]);

            $user = $stmt->fetch();

            $passwordValid = false;
            if ($user) {
                $info = password_get_info($user['password']);
                if (!empty($info['algo'])) {
                    $passwordValid = password_verify($password, $user['password']);
                } else {
                    $passwordValid = hash_equals($user['password'], $password);
                }
            }

            if ($user && $passwordValid) {
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'nama' => $user['nama'],
                    'username' => $user['username'],
                    'role' => $user['role']
                ];

                $log = $pdo->prepare("
                    INSERT INTO activity_logs
                    (user_id, activity, description)
                    VALUES (?, ?, ?)
                ");

                $log->execute([
                    $user['id'],
                    'Login',
                    $user['nama'] . ' berhasil login ke sistem.'
                ]);

                header('Location: ../dashboard.php');
                exit;
            } else {
                $error = 'Username atau password salah.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Terjadi kesalahan saat login.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - NetInventory</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="login-page">

    <div class="login-container">

        <div class="login-card">

            <div class="login-header">
                <div class="login-logo">NI</div>
                <h1>NetInventory</h1>
                <p>Sistem Inventory Provider Jaringan Internet</p>
            </div>

            <div class="login-form-container">

                <h2>Selamat Datang</h2>
                <p class="login-description">
                    Silakan masuk menggunakan akun Anda.
                </p>

                <?php if ($error !== ''): ?>
                    <div class="alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <div class="form-group">
                        <label for="username">Username</label>

                        <input
                            type="text"
                            name="username"
                            id="username"
                            placeholder="Masukkan username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Masukkan password"
                            required>
                    </div>

                    <button type="submit" class="btn-login">
                        Masuk ke Sistem
                    </button>

                </form>

            </div>

            <div class="login-footer">
                &copy; <?= date('Y') ?> NetInventory
            </div>

        </div>

    </div>

</body>

</html>