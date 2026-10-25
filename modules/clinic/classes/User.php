<?php

include_once __DIR__ . '/../../../database/db.php';

class User {
    // PALITAN DITO kung iba ang pangalan ng table sa database mo (payr_bcp)
    private const TABLE_EMPLOYEE = 'sms_employee';
    private const TABLE_ROLES    = 'sd_roles';
    private const TABLE_ACCOUNT  = 'user_account';

    private $conn;

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->conn = $pdo;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function userSession() {
        if (!isset($_SESSION['employee_id'])) {
            return null; // Walang user session
        }

        $sql = "SELECT
                    e.employee_id,
                    e.first_name,
                    e.last_name,
                    e.middle_name,
                    r.role_name AS role,
                    e.status
                FROM `" . self::TABLE_EMPLOYEE . "` e
                LEFT JOIN `" . self::TABLE_ROLES . "` r ON e.role = r.role_id
                WHERE e.employee_id = :employee_id";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':employee_id' => $_SESSION['employee_id']]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('userSession error: ' . $e->getMessage());
            return null;
        }
    }

    public function registerEmployee($employee_id, $department_id, $position_id, $password) {
        try {
            // 1. Check kung may account na ang employee
            $checkStmt = $this->conn->prepare(
                "SELECT user_id FROM `" . self::TABLE_ACCOUNT . "` WHERE employee_id = :employee_id"
            );
            $checkStmt->execute([':employee_id' => $employee_id]);
            if ($checkStmt->fetchColumn()) {
                return ['success' => false, 'message' => 'Employee already has a user account.'];
            }

            // 2. Kunin ang role ng department
            $roleStmt = $this->conn->prepare(
                "SELECT role_id FROM `" . self::TABLE_ROLES . "` WHERE department = :dept_id LIMIT 1"
            );
            $roleStmt->execute([':dept_id' => $department_id]);
            $role_id = $roleStmt->fetchColumn();

            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            $this->conn->beginTransaction();

            // 3. INSERT sa user_account
            $insertStmt = $this->conn->prepare(
                "INSERT INTO `" . self::TABLE_ACCOUNT . "` (password, employee_id, created_at)
                 VALUES (:password, :employee_id, NOW())"
            );
            $insertStmt->execute([
                ':password'    => $hashed_password,
                ':employee_id' => $employee_id,
            ]);

            $user_id = $this->conn->lastInsertId();

            // 4. UPDATE sa employee table
            $updateStmt = $this->conn->prepare(
                "UPDATE `" . self::TABLE_EMPLOYEE . "`
                 SET department = :department_id,
                     position   = :position_id,
                     role       = :role_id,
                     user_id    = :user_id,
                     status     = 'active'
                 WHERE employee_id = :employee_id"
            );
            $updateStmt->execute([
                ':department_id' => $department_id,
                ':position_id'   => $position_id,
                ':role_id'       => $role_id ?: null,
                ':user_id'       => $user_id,
                ':employee_id'   => $employee_id,
            ]);

            $this->conn->commit();
            return ['success' => true, 'message' => 'Employee registered successfully.'];

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('registerEmployee error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}