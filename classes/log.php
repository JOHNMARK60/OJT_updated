<?php
class Log {
    private $conn;
    private $table_name = "daily_logs"; // Siguroha nga mao ni ang ngalan sa imong table

    public $student_id;
    public $log_date;
    public $task_done;
    public $hours_rendered;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                (student_id, log_date, task_done, hours_rendered, status) 
                VALUES (:student_id, :log_date, :task_done, :hours_rendered, 'Approved')";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":student_id", $this->student_id);
        $stmt->bindParam(":log_date", $this->log_date);
        $stmt->bindParam(":task_done", $this->task_done);
        $stmt->bindParam(":hours_rendered", $this->hours_rendered);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>
