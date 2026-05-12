<?php
class Database {
    private $host = "localhost";
    private $db_name = "ojt_final";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $server = new PDO("mysql:host=" . $this->host, $this->username, $this->password);
            $server->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $server->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace("`", "``", $this->db_name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>
