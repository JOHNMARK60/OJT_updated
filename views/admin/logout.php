<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";

$db = (new Database())->getConnection();
if (!empty($_SESSION['user_id'])) {
    close_activity_session($db, 'logout');
    audit_log($db, $_SESSION['user_id'], 'logout');
}
session_unset();
echo "
<script>
    localStorage.removeItem('loginTime');
</script>
";
session_destroy();

// I-redirect sa login page sa user folder
header("Location: ../user/login.php");
exit();
?>
