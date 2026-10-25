<?php

include_once __DIR__ . '/../../../database/db.php';

class Department {
    // PALITAN DITO kung iba ang pangalan ng table sa database mo
    private const TABLE_DEPARTMENT = 'sd_department';
    private const TABLE_EMPLOYEE   = 'sms_employee';

    private $conn;

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->conn = $pdo;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function getAllDepartments() {
        try {
            $stmt = $this->conn->prepare(
                "SELECT department_id, department_name
                 FROM `" . self::TABLE_DEPARTMENT . "`"
            );
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllDepartments error: ' . $e->getMessage());
            return [];
        }
    }

    public function countDepartmentEmployees($department_id) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM `" . self::TABLE_EMPLOYEE . "`
                 WHERE department = :department_id"
            );
            $stmt->execute([':department_id' => $department_id]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('countDepartmentEmployees error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getDepartmentsWithDetails() {
        $sql = "SELECT
                    d.department_id,
                    d.department_name,
                    CONCAT(e.first_name, ' ', e.last_name) AS department_head_name,
                    COUNT(emp.employee_id) AS employee_count
                FROM `" . self::TABLE_DEPARTMENT . "` d
                LEFT JOIN `" . self::TABLE_EMPLOYEE . "` e
                    ON d.department_head = e.employee_id
                LEFT JOIN `" . self::TABLE_EMPLOYEE . "` emp
                    ON emp.department = d.department_id
                GROUP BY d.department_id, d.department_name, e.first_name, e.last_name";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getDepartmentsWithDetails error: ' . $e->getMessage());
            return [];
        }
    }

    public function addDepartment($department_name) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO `" . self::TABLE_DEPARTMENT . "` (department_name)
                 VALUES (:department_name)"
            );
            return $stmt->execute([':department_name' => $department_name]);
        } catch (PDOException $e) {
            error_log('addDepartment error: ' . $e->getMessage());
            return false;
        }
    }
}