<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');

$total_students = 0;
$active_accounts = 0;
$teachers = 0;

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM user_info WHERE role = 'student'");
if ($result) {
    $total_students = (int) mysqli_fetch_assoc($result)['total'];
}

$active = mysqli_query($conn, "SELECT COUNT(*) AS total FROM students WHERE LOWER(account_status) = 'active'");
if ($active) {
    $active_accounts = (int) mysqli_fetch_assoc($active)['total'];
}

$teacherRes = mysqli_query($conn, "SELECT COUNT(*) AS total FROM user_info WHERE role = 'teacher'");
if ($teacherRes) {
    $teachers = (int) mysqli_fetch_assoc($teacherRes)['total'];
}
?>
<!DOCTYPE html
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <main class="main-content">
        <header class="top-header">
            <div>
                <h1>Hi, Admin</h1>
                <p>Welcome to your campus control panel</p>
            </div>
            <div class="header-right">
                <a href="<?php echo BASE_URL; ?>/collage/dashboard.php" class="header-link">Campus site</a>
                <a href="<?php echo BASE_URL; ?>/logout.php" class="header-link">Logout</a>
            </div>
        </header>

        <section class="statistics">
            <div class="stat-card">
                <div class="stat-icon">S</div>
                <div class="stat-info">
                    <h2><?php echo $total_students; ?></h2>
                    <p>Students in records</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">A</div>
                <div class="stat-info">
                    <h2><?php echo $active_accounts; ?></h2>
                    <p>Active logins</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">T</div>
                <div class="stat-info">
                    <h2><?php echo $teachers; ?></h2>
                    <p>Teachers</p>
                </div>
            </div>
        </section>

        <section class="dashboard-left">
            <h3 style="margin-bottom:14px;">Quick access</h3>
            <div class="quick-cards">
                <a href="<?php echo BASE_URL; ?>/Admin/student_list.php" class="quick-card blue">
                    <div class="quick-icon">Students</div>
                    <h4>Manage students</h4>
                </a>
                <a href="<?php echo BASE_URL; ?>/Admin/account.php" class="quick-card red">
                    <div class="quick-icon">Accounts</div>
                    <h4>Manage accounts</h4>
                </a>
                <a href="<?php echo BASE_URL; ?>/students/form.php" class="quick-card">
                    <div class="quick-icon">Add</div>
                    <h4>Add student or teacher</h4>
                </a>
            </div>
        </section>
    </main>
</div>
</body>
</html>
