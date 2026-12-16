<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');
header("Location: student_list.php");
exit();
