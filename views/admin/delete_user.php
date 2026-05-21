<?php
session_start();
require_once "../../helpers/auth_helper.php";

require_role('admin');

$_SESSION['error_msg'] = "Permanent user deletion is disabled. Use Delete from User Management to soft-delete accounts into Archive Users.";
header("Location: user_management.php");
exit();
?>
