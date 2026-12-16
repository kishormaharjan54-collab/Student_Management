<?php

session_start();
$_SESSION = [];
session_destroy();

require_once __DIR__ . '/config/db.php';

header('Location: ' . BASE_URL . '/singup/login.php');
exit();
