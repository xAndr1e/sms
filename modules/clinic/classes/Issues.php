<?php
include_once __DIR__ . '/../../../database/db.php';

class Issues {
    // PALITAN DITO kung iba ang pangalan ng table sa database mo
    private const TABLE_ISSUES     = 'sd_issues';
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

    public function getDepartments() {
        try {
            $stmt = $this->conn->prepare(
                "SELECT department_id, department_name
                 FROM `" . self::TABLE_DEPARTMENT . "`
                 ORDER BY department_name"
            );
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getDepartments error: ' . $e->getMessage());
            return [];
        }
    }

    // $file_path is optional — pass null if no attachment
    public function submitIssue($title, $description, $department_id, $submitted_by, $file_path = null) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO `" . self::TABLE_ISSUES . "`
                    (title, description, department, submitted_by, file_path)
                 VALUES (:title, :description, :department, :submitted_by, :file_path)"
            );
            $stmt->execute([
                ':title'        => $title,
                ':description'  => $description,
                ':department'   => $department_id,
                ':submitted_by' => $submitted_by,
                ':file_path'    => $file_path,
            ]);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('submitIssue error: ' . $e->getMessage());
            return false;
        }
    }

    public function getIssues($status = 'all', $search = '') {
        $sql = "
            SELECT
                i.issue_id,
                i.title,
                i.file_path,
                d.department_name,
                CONCAT(e.first_name, ' ', e.last_name) AS submitted_by,
                i.submitted_on,
                i.status
            FROM `" . self::TABLE_ISSUES . "` i
            JOIN `" . self::TABLE_DEPARTMENT . "` d ON i.department = d.department_id
            JOIN `" . self::TABLE_EMPLOYEE . "` e ON i.submitted_by = e.employee_id
            WHERE 1=1
        ";
        $params = [];

        if ($status !== 'all') {
            $sql .= " AND i.status = :status";
            $params[':status'] = $status;
        }

        if (!empty($search)) {
            // Magkaibang placeholder ang gamit para hindi mag-error kapag naka-off ang emulated prepares
            $sql .= " AND (i.title LIKE :search1
                      OR CONCAT(e.first_name, ' ', e.last_name) LIKE :search2)";
            $params[':search1'] = '%' . $search . '%';
            $params[':search2'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY i.submitted_on DESC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getIssues error: ' . $e->getMessage());
            return [];
        }
    }

    public function getIssue($issue_id) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT
                    i.*,
                    d.department_name,
                    CONCAT(e.first_name, ' ', e.last_name) AS submitted_by_name
                 FROM `" . self::TABLE_ISSUES . "` i
                 JOIN `" . self::TABLE_DEPARTMENT . "` d ON i.department = d.department_id
                 JOIN `" . self::TABLE_EMPLOYEE . "` e ON i.submitted_by = e.employee_id
                 WHERE i.issue_id = :issue_id"
            );
            $stmt->execute([':issue_id' => $issue_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('getIssue error: ' . $e->getMessage());
            return null;
        }
    }

    public function updateStatus($issue_id, $status) {
        $allowed = ['open', 'resolved'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }

        try {
            $stmt = $this->conn->prepare(
                "UPDATE `" . self::TABLE_ISSUES . "`
                 SET status = :status
                 WHERE issue_id = :issue_id"
            );
            return $stmt->execute([':status' => $status, ':issue_id' => $issue_id]);
        } catch (PDOException $e) {
            error_log('updateStatus error: ' . $e->getMessage());
            return false;
        }
    }
}