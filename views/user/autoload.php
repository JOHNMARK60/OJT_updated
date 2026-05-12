<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf_helper.php';

$database = new Database();
$pdo = $database->getConnection();
?>
