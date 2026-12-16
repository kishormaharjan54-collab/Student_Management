<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');
require_csrf();

$id = filter_var($_GET['user_id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    die("Invalid student ID.");
}

$lookup = mysqli_prepare($conn, "SELECT email FROM user_info WHERE user_id = ?");
mysqli_stmt_bind_param($lookup, "i", $id);
mysqli_stmt_execute($lookup);
$person = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));

if (!$person) {
    header("Location: student_list.php?message=" . urlencode("Record not found."));
    exit();
}

$stmt = mysqli_prepare($conn, "DELETE FROM user_info WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
$deleted = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;

// students is keyed by email, not by user_info.user_id, so the login row has to be removed separately.
if (!empty($person['email'])) {
    $loginStmt = mysqli_prepare($conn, "DELETE FROM students WHERE email = ?");
    mysqli_stmt_bind_param($loginStmt, "s", $person['email']);
    mysqli_stmt_execute($loginStmt);
}

$message = $deleted ? "Record deleted." : "Record could not be deleted.";
header("Location: student_list.php?message=" . urlencode($message));
exit();
