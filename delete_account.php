<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');
require_csrf();

$email = trim($_GET['email'] ?? '');
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: account.php");
    exit();
}

$stmt = mysqli_prepare($conn, "DELETE FROM students WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

header("Location: account.php");
exit();
