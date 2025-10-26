<?php
require_once 'config.php';

if (isset($_GET['employee_id'])) {
    $employeeId = $_GET['employee_id'];
    
    try {
        $query = "SELECT * FROM employees WHERE employee_id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$employeeId]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($employee) {
            echo json_encode(['success' => true, 'employee' => $employee]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Employee not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Employee ID not provided']);
}
?>