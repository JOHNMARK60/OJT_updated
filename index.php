<?php
session_start();

// 1. Kung naka-login na, ipadala sila sa saktong dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: views/admin/admin_dashboard.php");
    } else {
        header("Location: views/user/dashboard.php");
    }
    exit();
}

// 2. MAO NI IMONG GUSTO: 
// Kung bag-o pa gi-abli ang localhost:8000, diretso sa Login Portal.
header("Location: views/user/login.php");
exit();
?>
