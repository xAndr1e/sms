<?php
include_once __DIR__ . '/../../../database/db.php';

class Approval {
    // PALITAN DITO kung iba ang pangalan ng table sa database mo
    private const TABLE_APPROVALS  = 'sd_approvals';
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

    public function getApprovals($filter = 'all', $departmentId = null) {
        $sql = "SELECT
                    a.approval_id,
                    a.title,
                    CONCAT(e1.first_name, ' ', e1.last_name) AS submit_by,
                    CONCAT(e2.first_name, ' ', e2.last_name) AS approver_id,
                    a.submitted_on,
                    a.description,
                    a.remarks,
                    a.approved_at,
                    a.decision,
                    d.department_name,
                    a.file_path
                FROM `" . self::TABLE_APPROVALS . "` a
                LEFT JOIN `" . self::TABLE_EMPLOYEE . "` e1 ON a.submit_by = e1.employee_id
                LEFT JOIN `" . self::TABLE_EMPLOYEE . "` e2 ON a.approver_id = e2.employee_id
                LEFT JOIN `" . self::TABLE_DEPARTMENT . "` d ON e1.department = d.department_id
                WHERE 1=1";

        $params = [];

        // Always filter by the logged-in user's department
        if ($departmentId !== null) {
            $sql .= " AND e1.department = :department_id";
            $params[':department_id'] = $departmentId;
        }

        if (in_array($filter, ['pending', 'approved', 'rejected'], true)) {
            $sql .= " AND a.decision = :decision";
            $params[':decision'] = $filter;
        }

        $sql .= " ORDER BY a.submitted_on DESC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getApprovals error: ' . $e->getMessage());
            return [];
        }
    }

    public function submitApproval($title, $submitBy, $description, $filePath = null) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO `" . self::TABLE_APPROVALS . "` (title, submit_by, description, file_path)
                 VALUES (:title, :submit_by, :description, :file_path)"
            );
            return $stmt->execute([
                ':title'       => $title,
                ':submit_by'   => $submitBy,
                ':description' => $description,
                ':file_path'   => $filePath,
            ]);
        } catch (PDOException $e) {
            error_log('submitApproval error: ' . $e->getMessage());
            return false;
        }
    }

    public function updateDecision($approvalId, $decision, $approverId, $remarks = null) {
        $allowed = ['pending', 'approved', 'rejected'];
        if (!in_array($decision, $allowed, true)) {
            return false;
        }

        try {
            $stmt = $this->conn->prepare(
                "UPDATE `" . self::TABLE_APPROVALS . "`
                 SET decision    = :decision,
                     approver_id = :approver_id,
                     remarks     = :remarks,
                     approved_at = NOW()
                 WHERE approval_id = :approval_id"
            );
            return $stmt->execute([
                ':decision'    => $decision,
                ':approver_id' => $approverId,
                ':remarks'     => $remarks,
                ':approval_id' => $approvalId,
            ]);
        } catch (PDOException $e) {
            error_log('updateDecision error: ' . $e->getMessage());
            return false;
        }
    }
}