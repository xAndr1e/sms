<?php
class Borrower
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function list(
        string $search = '',
        string $type   = '',
        int    $page   = 1,
        int    $limit  = 10
    ): array {
        $where  = ['1=1'];
        $params = [];

        if ($search) {
            $where[] = '(br.name LIKE ? OR br.borrower_id LIKE ? OR br.email LIKE ?)';
            $s       = "%{$search}%";
            $params  = array_merge($params, [$s, $s, $s]);
        }
        if ($type) { $where[] = 'br.type = ?'; $params[] = $type; }

        $whereStr = implode(' AND ', $where);
        $offset   = ($page - 1) * $limit;

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM lbr_borrowers br WHERE {$whereStr}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT
                br.*,
                COUNT(t.id)                                              AS total_borrowed,
                SUM(CASE WHEN t.status = 'active'  THEN 1 ELSE 0 END)  AS currently_borrowed,
                SUM(CASE WHEN t.status = 'overdue' THEN 1 ELSE 0 END)  AS overdue_count
            FROM lbr_borrowers br
            LEFT JOIN lbr_transactions t ON t.borrower_id = br.id
            WHERE {$whereStr}
            GROUP BY br.id
            ORDER BY br.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute($params);

        return [
            'borrowers' => $stmt->fetchAll(),
            'total'     => $total,
            'pages'     => (int)ceil($total / $limit),
            'page'      => $page,
        ];
    }

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM lbr_borrowers WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function idExists(string $borrowerId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM lbr_borrowers WHERE borrower_id = ?');
        $stmt->execute([$borrowerId]);
        return (bool)$stmt->fetch();
    }

    public function searchStudents(string $search = '', int $limit = 20): array
    {
        $params = [];
        $where  = ['1=1'];

        if ($search) {
            $where[] = "(
                CONCAT(a.first_name,' ',a.last_name) LIKE ?
                OR CONCAT(a.first_name,' ',a.middle_name,' ',a.last_name) LIKE ?
                OR s.student_number LIKE ?
                OR a.email LIKE ?
                OR c.code LIKE ?
            )";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s]);
        }

        $where[] = "s.student_number NOT IN (
            SELECT br.borrower_id FROM lbr_borrowers br
            WHERE br.borrower_id IS NOT NULL
        )";

        $where[] = "s.status = 'active'";

        $whereStr = implode(' AND ', $where);
        $params[] = $limit;

        $stmt = $this->db->prepare("
            SELECT
                s.student_id,
                s.student_number,
                s.course_id,
                s.section_id,
                s.year_level,
                c.code  AS course_code,
                sec.section_code,
                a.first_name,
                a.middle_name,
                a.last_name,
                a.email,
                a.contact_number AS phone,
                CONCAT(a.first_name, ' ',
                    CASE WHEN a.middle_name IS NOT NULL AND a.middle_name != ''
                         THEN CONCAT(a.middle_name, ' ') ELSE '' END,
                    a.last_name) AS full_name
            FROM enr_students s
            JOIN enr_applicants a  ON a.applicant_id = s.applicant_id
            LEFT JOIN rgr_courses c ON c.id = s.course_id
            LEFT JOIN cc_sections sec ON sec.id = s.section_id
            WHERE {$whereStr}
            ORDER BY a.last_name, a.first_name
            LIMIT ?
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function importFromStudent(int $studentNumber): array|false
    {
        $stmt = $this->db->prepare("
            SELECT
                s.student_number,
                s.status AS student_status,
                c.code  AS course_code,
                a.first_name,
                a.middle_name,
                a.last_name,
                a.email,
                a.contact_number,
                a.address_complete,
                a.address_barangay,
                a.address_city,
                a.address_province
            FROM enr_students s
            JOIN enr_applicants a  ON a.applicant_id = s.applicant_id
            LEFT JOIN rgr_courses c ON c.id = s.course_id
            WHERE s.student_number = ?
            LIMIT 1
        ");
        $stmt->execute([(string)$studentNumber]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student || $student['student_status'] !== 'active') return false;

        $check = $this->db->prepare("SELECT id FROM lbr_borrowers WHERE borrower_id = ?");
        $check->execute([(string)$studentNumber]);
        if ($check->fetch()) return false;

        $fullName = trim($student['first_name'] . ($student['middle_name'] ? ' ' . $student['middle_name'] : '') . ' ' . $student['last_name']);
        $grade = $student['course_code'] ? $student['course_code'] : null;
        $address = $student['address_complete'] ?: trim(implode(', ', array_filter([$student['address_barangay'], $student['address_city'], $student['address_province']])));

        $insert = $this->db->prepare("
            INSERT INTO lbr_borrowers (name, borrower_id, email, phone, type, grade, address, active)
            VALUES (?, ?, ?, ?, 'Student', ?, ?, 1)
        ");
        $insert->execute([$fullName, (string)$studentNumber, $student['email'] ?: null, $student['contact_number'] ?: null, $grade, $address ?: null]);

        return ['id' => (int)$this->db->lastInsertId(), 'name' => $fullName, 'borrower_id' => (string)$studentNumber];
    }

    public function searchEmployees(string $search = '', int $limit = 20): array
    {
        $params = [];
        $where  = ['e.is_archived = 0', "e.employment_status = 'Active'"];

        if ($search) {
            $where[] = "(
                CONCAT(e.first_name,' ',e.last_name) LIKE ?
                OR CONCAT(e.first_name,' ',e.middle_name,' ',e.last_name) LIKE ?
                OR e.employee_code LIKE ?
                OR e.email LIKE ?
                OR d.department_name LIKE ?
                OR p.position_name LIKE ?
            )";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s]);
        }

        $where[] = "NOT EXISTS (
            SELECT 1 FROM lbr_borrowers br
            WHERE (e.employee_code IS NOT NULL AND br.borrower_id = e.employee_code)
               OR br.borrower_id = CAST(e.employee_id AS CHAR)
        )";

        $whereStr = implode(' AND ', $where);
        $params[] = $limit;

        $stmt = $this->db->prepare("
            SELECT
                e.employee_id, e.employee_code, e.first_name, e.middle_name, e.last_name,
                e.email, e.mobile_no, e.current_address, d.department_name, p.position_name,
                CONCAT(e.first_name, ' ', CASE WHEN e.middle_name IS NOT NULL AND e.middle_name != '' THEN CONCAT(e.middle_name, ' ') ELSE '' END, e.last_name) AS full_name
            FROM em_employees e
            LEFT JOIN em_departments d ON d.department_id = e.department_id
            LEFT JOIN em_positions   p ON p.position_id   = e.position_id
            WHERE {$whereStr}
            ORDER BY e.last_name, e.first_name
            LIMIT ?
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function importFromEmployee(int $employeeId, string $memberType = 'Teacher'): array|false
    {
        $memberType = in_array($memberType, ['Teacher', 'Staff'], true) ? $memberType : 'Teacher';

        $stmt = $this->db->prepare("
            SELECT e.employee_id, e.employee_code, e.first_name, e.middle_name, e.last_name,
                   e.email, e.mobile_no, e.current_address, d.department_name, p.position_name
            FROM em_employees e
            LEFT JOIN em_departments d ON d.department_id = e.department_id
            LEFT JOIN em_positions   p ON p.position_id   = e.position_id
            WHERE e.employee_id = ? AND e.is_archived = 0 AND e.employment_status = 'Active'
            LIMIT 1
        ");
        $stmt->execute([$employeeId]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$emp) return false;

        $borrowerId = trim((string)($emp['employee_code'] ?? '')) ?: (string)$emp['employee_id'];

        $check = $this->db->prepare("SELECT id FROM lbr_borrowers WHERE borrower_id = ? OR borrower_id = ? LIMIT 1");
        $check->execute([(string)$emp['employee_code'], (string)$emp['employee_id']]);
        if ($check->fetch()) return false;

        $fullName = trim($emp['first_name'] . ($emp['middle_name'] ? ' ' . $emp['middle_name'] : '') . ' ' . $emp['last_name']);
        $grade = $emp['department_name'] ? ($emp['department_name'] . ($emp['position_name'] ? ' - ' . $emp['position_name'] : '')) : null;

        $insert = $this->db->prepare("
            INSERT INTO lbr_borrowers (name, borrower_id, email, phone, type, grade, address, active)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $insert->execute([$fullName, $borrowerId, $emp['email'] ?: null, $emp['mobile_no'] ?: null, $memberType, $grade, $emp['current_address'] ?: null]);

        return ['id' => (int)$this->db->lastInsertId(), 'name' => $fullName, 'borrower_id' => $borrowerId];
    }

    public function create(string $name, string $borrowerId, ?string $email = null, ?string $phone = null, string $type = 'Student', ?string $grade = null, ?string $address = null): int
    {
        $stmt = $this->db->prepare('INSERT INTO lbr_borrowers (name, borrower_id, email, phone, type, grade, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $borrowerId, $email, $phone, $type, $grade, $address]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, string $name, ?string $email = null, ?string $phone = null, string $type = 'Student', ?string $grade = null, ?string $address = null): void
    {
        $this->db->prepare('UPDATE lbr_borrowers SET name=?, email=?, phone=?, type=?, grade=?, address=? WHERE id=?')
                 ->execute([$name, $email, $phone, $type, $grade, $address, $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM lbr_borrowers WHERE id = ?')->execute([$id]);
    }
}