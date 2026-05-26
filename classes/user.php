<?php

class User {

    private $conn;
    private $table = "users";

    public $id;
    public $name;
    public $email;
    public $password;
    public $role;
    public $student_id;
    public $contact;
    public $gender;
    public $dob;
    public $age;
    public $course;
    public $major;
    public $student_id_image;
    public $status;
    public $approved_at;
    public $approved_by;
    public $archived_by;
    public $archive_reason;

    public function __construct($db) {
        $this->conn = $db;
    }

    # CREATE (With Password Hashing)
    public function create() {
        try {
            $query = "INSERT INTO " . $this->table . " 
                    (name, email, password, role, student_id, contact, gender, dob, age, course, major, student_id_image, status, approved_at, approved_by)
                    VALUES (:name, :email, :password, :role, :student_id, :contact, :gender, :dob, :age, :course, :major, :student_id_image, :status, :approved_at, :approved_by)";

            $stmt = $this->conn->prepare($query);

            $password = password_get_info($this->password)['algo'] ? $this->password : password_hash($this->password, PASSWORD_DEFAULT);

            return $stmt->execute([
                ":name"     => $this->name,
                ":email"    => $this->email,
                ":password" => $password,
                ":role"     => $this->role ?? 'student',
                ":student_id" => $this->student_id ?? null,
                ":contact" => $this->contact ?? null,
                ":gender" => $this->gender ?? null,
                ":dob" => $this->dob ?? null,
                ":age" => $this->age ?? null,
                ":course" => $this->course ?? null,
                ":major" => $this->major ?? null,
                ":student_id_image" => $this->student_id_image ?? null,
                ":status" => $this->status ?? 'pending',
                ":approved_at" => $this->approved_at ?? null,
                ":approved_by" => $this->approved_by ?? null,
            ]);
        } catch(Throwable $e){
           return false;
        }
    }

    # LOGIN METHOD (New)
    public function login($email, $password) {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE email = :email AND deleted_at IS NULL AND COALESCE(status, 'active') IN ('active', 'approved') LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                return $user;
            }
            return false;
        } catch(Throwable $e){
            return false;
        }
    }

    # READ ALL (Active Users Only)
    public function read() {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE deleted_at IS NULL ORDER BY id DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt; // Mo-return og Statement Object para sa fetchAll sa index.php
        } catch(Throwable $e){
           return false;
        }
    }

    # READ ONE
    public function readOne() {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            
            // Auto-check kung decrypted na o kinahanglan pa i-decrypt
            $decrypted_id = (is_numeric($this->id)) ? $this->id : (function_exists('decryptId') ? decryptId($this->id) : $this->id);
            
            $stmt->bindParam(":id", $decrypted_id);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(Throwable $e){
            return $e->getMessage();
        }
    }

    # UPDATE
    public function update() {
        try {
            $query0 = "SELECT COUNT(*) FROM " . $this->table . " WHERE email = :email AND id != :id";
            $stmt0 = $this->conn->prepare($query0);
            $stmt0->execute([":email" => $this->email, ":id" => $this->id]);
            
            if($stmt0->fetchColumn() > 0){
                return ["status" => false, "message" => "Email already exists!"];
            }

            $query = "UPDATE " . $this->table . " SET name = :name, email = :email, role = :role, status = :status, updated_at = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            
            $result = $stmt->execute([
                ":name"  => $this->name,
                ":email" => $this->email,
                ":role"  => $this->role,
                ":status" => $this->status ?? 'active',
                ":id"    => $this->id
            ]);
            
            return ["status" => $result, "message" => $result ? "Updated successfully!" : "Update failed!"];

        } catch(Throwable $e){
            return ["status" => false, "message" => $e->getMessage()];
        }
    }

    # DELETE (Soft Delete)
    public function delete() {
        try {
            $query = "UPDATE " . $this->table . "
                SET deleted_at = NOW(),
                    archived_at = NOW(),
                    archived_by = :archived_by,
                    archive_reason = :archive_reason,
                    status = 'archived',
                    updated_at = NOW()
                WHERE id = :id AND deleted_at IS NULL";
            $stmt = $this->conn->prepare($query);
            
            $decrypted_id = (is_numeric($this->id)) ? $this->id : (function_exists('decryptId') ? decryptId($this->id) : $this->id);
            
            $stmt->execute([
                ':id' => $decrypted_id,
                ':archived_by' => $this->archived_by ?: null,
                ':archive_reason' => $this->archive_reason ?: null,
            ]);

            return [
                "status" => $stmt->rowCount() > 0,
                "message" => $stmt->rowCount() > 0 ? "User deleted successfully!" : "No active user found!"
            ];
        } catch (Throwable $th) {
            return ["status" => false, "message" => $th->getMessage()];
        }
    }

    public function restore() {
        try {
            $query = "UPDATE " . $this->table . "
                SET deleted_at = NULL,
                    archived_at = NULL,
                    archived_by = NULL,
                    archive_reason = NULL,
                    status = 'active',
                    updated_at = NOW()
                WHERE id = :id AND deleted_at IS NOT NULL";
            $stmt = $this->conn->prepare($query);

            $decrypted_id = (is_numeric($this->id)) ? $this->id : (function_exists('decryptId') ? decryptId($this->id) : $this->id);
            $stmt->execute([':id' => $decrypted_id]);

            return [
                "status" => $stmt->rowCount() > 0,
                "message" => $stmt->rowCount() > 0 ? "User restored successfully!" : "No archived user found!"
            ];
        } catch (Throwable $th) {
            return ["status" => false, "message" => $th->getMessage()];
        }
    }
}
