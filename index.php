<?php
session_start();

if (!empty($_SESSION['id'])) {
    header('Location: dashboard/index.php');
    exit;
}

header('Location: auth/login.php');
exit;
