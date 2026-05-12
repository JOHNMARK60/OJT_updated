<?php
session_start();
$query = $_SERVER['QUERY_STRING'] ?? '';
header("Location: dtr.php" . ($query ? "?" . $query : ""));
exit();
