
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user'])) {
    header('Location: /netinventory/app/dashboard.php');
    exit;
}

header('Location: /netinventory/app/auth/login.php');
exit;
