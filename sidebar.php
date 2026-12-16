<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');

$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-mark">SMS</div>
        <div>
            <h2>Campus Admin</h2>
            <p>Student Management</p>
        </div>
    </div>
    <nav class="sidebar-menu">
        <a href="<?php echo BASE_URL; ?>/Admin/dashboard.php" class="<?php echo $current === 'dashboard.php' ? 'active' : ''; ?>">
            <span>Dashboard</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/Admin/student_list.php" class="<?php echo $current === 'student_list.php' ? 'active' : ''; ?>">
            <span>Students</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/Admin/account.php" class="<?php echo $current === 'account.php' ? 'active' : ''; ?>">
            <span>Accounts</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/Admin/Marks/marksView.php" class="<?php echo $current === 'marksView.php' ? 'active' : ''; ?>">
            <span>Marks</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/Admin/Subjects/view.php" class="<?php echo $current === 'view.php' ? 'active' : ''; ?>">
            <span>Subjects</span>
        </a>
         <a href="<?php echo BASE_URL; ?>/Admin/courses/dashboard.php" class="<?php echo $current === 'dashboard.php' ? 'active' : ''; ?>">
            <span>Courses</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/students/form.php">
            <span>Add person</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/logout.php">
            <span>Logout</span>
        </a>
    </nav>
    <div class="sidebar-bottom">
        <p><?php echo htmlspecialchars(current_email()); ?></p>
        <span>Jana Bhawana Campus</span>
    </div>
</aside>
