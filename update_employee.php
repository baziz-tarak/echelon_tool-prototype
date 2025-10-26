<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = $_POST['employee_id'];
    $name = $_POST['name'];
    $echelon = $_POST['echelon'];
    $grade = $_POST['grade'];
    $dateGrade = $_POST['date_grade'];
    $lastEchelonDate = $_POST['last_echelon_date'];
    
    // Parse date fields
    $parsedDateGrade = parseDate($dateGrade);
    $parsedLastEchelonDate = parseDate($lastEchelonDate);
    
    if (!$parsedLastEchelonDate) {
        echo json_encode(['success' => false, 'message' => 'Invalid Last Echelon Date format: ' . $lastEchelonDate]);
        exit;
    }
    
    try {
        $query = "UPDATE employees SET name = ?, echelon = ?, grade = ?, date_grade = ?, last_echelon_date = ? WHERE employee_id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$name, $echelon, $grade, $parsedDateGrade, $parsedLastEchelonDate, $employeeId]);
        
        echo json_encode(['success' => true, 'message' => 'Employee updated successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

function parseDate($dateString) {
    if (empty($dateString)) {
        return null;
    }
    
    $dateFormats = [
        'Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'm-d-Y', 
        'd.m.Y', 'm.d.Y', 'Y/m/d', 'd M Y', 'M d Y'
    ];
    
    foreach ($dateFormats as $format) {
        $date = DateTime::createFromFormat($format, $dateString);
        if ($date && $date->format($format) === $dateString) {
            return $date->format('Y-m-d');
        }
    }
    
    $timestamp = strtotime($dateString);
    if ($timestamp !== false) {
        return date('Y-m-d', $timestamp);
    }
    
    return false;
}
?>