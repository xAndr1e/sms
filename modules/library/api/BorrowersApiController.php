<?php
class BorrowersApiController
{
    private Borrower    $borrower;
    private Transaction $transaction;
    private ActivityLog $log;

    public function __construct()
    {
        $this->borrower    = new Borrower();
        $this->transaction = new Transaction();
        $this->log         = new ActivityLog();
    }

    public function handle(string $action, array $input): never
    {
        match ($action) {
            'get_borrowers'    => $this->getBorrowers(),
            'get_borrower'     => $this->getBorrower(),
            'add_borrower'     => $this->addBorrower($input),
            'update_borrower'  => $this->updateBorrower($input),
            'delete_borrower'  => $this->deleteBorrower($input),
            'search_students'  => $this->searchStudents(),
            'import_student'   => $this->importStudent($input),
            'search_employees' => $this->searchEmployees(),
            'import_employee'  => $this->importEmployee($input),
            default            => Response::error("Unknown borrowers action: {$action}"),
        };
    }

    private function getBorrowers(): never
    {
        $search = $_GET['search'] ?? '';
        $type   = $_GET['type']   ?? '';
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = (int)($_GET['limit'] ?? 10);
        Response::json($this->borrower->list($search, $type, $page, $limit));
    }

    private function getBorrower(): never
    {
        $id       = (int)($_GET['id'] ?? 0);
        $borrower = $this->borrower->find($id);
        if (!$borrower) Response::error('Member not found.', 404);
        $borrower['history'] = $this->transaction->historyForBorrower($id);
        Response::json($borrower);
    }

    private function addBorrower(array $input): never
    {
        $name       = trim($input['name']        ?? '');
        $borrowerId = trim($input['borrower_id'] ?? '');
        if (!$name || !$borrowerId) Response::error('Name and Member ID are required.');
        if ($this->borrower->idExists($borrowerId)) Response::error('Member ID already exists.');

        $id = $this->borrower->create(
            name: $name, borrowerId: $borrowerId,
            email: trim($input['email'] ?? '') ?: null,
            phone: trim($input['phone'] ?? '') ?: null,
            type: trim($input['type'] ?? 'Student'),
            grade: trim($input['grade'] ?? '') ?: null,
            address: trim($input['address'] ?? '') ?: null,
        );
        $this->log->log('Member Added', "Added member \"{$name}\" ({$borrowerId})");
        Response::success("Member \"{$name}\" added successfully!", ['id' => $id]);
    }

    private function updateBorrower(array $input): never
    {
        $id   = (int)($input['id']   ?? 0);
        $name = trim($input['name'] ?? '');
        if (!$id || !$name) Response::error('ID and Name required.');

        $this->borrower->update(
            id: $id, name: $name,
            email: trim($input['email'] ?? '') ?: null,
            phone: trim($input['phone'] ?? '') ?: null,
            type: trim($input['type'] ?? 'Student'),
            grade: trim($input['grade'] ?? '') ?: null,
            address: trim($input['address'] ?? '') ?: null,
        );
        $this->log->log('Member Updated', "Updated member \"{$name}\"");
        Response::success('Member updated successfully!');
    }

    private function deleteBorrower(array $input): never
    {
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
        if (!$id) Response::error('Borrower ID required.');
        if ($this->transaction->activeLoanCount($id) > 0) Response::error('Cannot delete a member with active or overdue books.');

        $borrower = $this->borrower->find($id);
        if (!$borrower) Response::error('Member not found.', 404);

        $this->borrower->delete($id);
        $this->log->log('Member Deleted', "Deleted member \"{$borrower['name']}\"");
        Response::success('Member deleted successfully!');
    }

    private function searchStudents(): never
    {
        $search = trim($_GET['search'] ?? '');
        $limit  = (int)($_GET['limit'] ?? 20);
        if (strlen($search) < 2) Response::json(['students' => [], 'message' => 'Type at least 2 characters to search.']);
        $students = $this->borrower->searchStudents($search, $limit);
        Response::json(['students' => $students, 'total' => count($students)]);
    }

    private function importStudent(array $input): never
    {
        // FIX: enr_students.student_number is VARCHAR(20). Do not cast to int.
        $studentNumber = trim((string)($input['student_number'] ?? ''));
        if ($studentNumber === '') Response::error('Student number is required.');
        
        $result = $this->borrower->importFromStudent($studentNumber);
        if (!$result) Response::error('Student not found, inactive, or already registered.');

        $this->log->log('Student Imported', "Imported student \"{$result['name']}\" (#{$result['borrower_id']}) from ENR module");
        Response::success("Student \"{$result['name']}\" imported successfully!", ['id' => $result['id'], 'borrower_id' => $result['borrower_id']]);
    }

    private function searchEmployees(): never
    {
        $search = trim($_GET['search'] ?? '');
        $limit  = (int)($_GET['limit'] ?? 20);
        if (strlen($search) < 2) Response::json(['employees' => [], 'message' => 'Type at least 2 characters to search.']);
        $employees = $this->borrower->searchEmployees($search, $limit);
        Response::json(['employees' => $employees, 'total' => count($employees)]);
    }

    private function importEmployee(array $input): never
    {
        $employeeId = (int)($input['employee_id'] ?? 0);
        $memberType = trim($input['member_type'] ?? 'Teacher');
        if (!$employeeId) Response::error('Employee ID is required.');
        if (!in_array($memberType, ['Teacher', 'Staff'], true)) Response::error('Member type must be Teacher or Staff.');

        $result = $this->borrower->importFromEmployee($employeeId, $memberType);
        if (!$result) Response::error('Employee not found, inactive, or already registered.');

        $this->log->log('Employee Imported', "Imported {$memberType} \"{$result['name']}\" ({$result['borrower_id']}) from HR module");
        Response::success("{$memberType} \"{$result['name']}\" imported successfully!", ['id' => $result['id'], 'borrower_id' => $result['borrower_id']]);
    }
}