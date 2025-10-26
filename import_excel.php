<?php
require_once 'config.php';

if ($_FILES['excelFile']['error'] === UPLOAD_ERR_OK) {
    $filePath = $_FILES['excelFile']['tmp_name'];
    $fileName = $_FILES['excelFile']['name'];
    $fileType = pathinfo($fileName, PATHINFO_EXTENSION);
    
    if ($fileType === 'csv') {
        $data = parseCSV($filePath);
    } else {
        $data = parseSimpleExcel($filePath);
    }
    
    if ($data) {
        $imported = 0;
        $errors = 0;
        $errorDetails = [];
        
        foreach ($data as $index => $row) {
            // Skip empty rows and comment rows (starting with #)
            if (count($row) < 3 || empty(trim($row[0])) || strpos(trim($row[0]), '#') === 0) {
                continue;
            }
            
            // Skip header row if it contains column names
            if ($index === 0 && (strtolower(trim($row[0])) === 'employee id' || 
                                 strtolower(trim($row[0])) === 'id')) {
                continue;
            }
            
            $employeeId = trim($row[0]);
            $name = trim($row[1]);
            $lastEchelonDate = trim($row[2]);
            $echelon = isset($row[3]) ? trim($row[3]) : '';
            $grade = isset($row[4]) ? trim($row[4]) : '';
            $dateGrade = isset($row[5]) ? trim($row[5]) : '';
            
            // Parse and validate dates in multiple formats
            $parsedLastEchelonDate = parseDate($lastEchelonDate);
            $parsedDateGrade = $dateGrade ? parseDate($dateGrade) : null;
            
            if ($parsedLastEchelonDate) {
                try {
                    $query = "INSERT INTO employees (employee_id, name, last_echelon_date, echelon, grade, date_grade) 
                             VALUES (?, ?, ?, ?, ?, ?) 
                             ON DUPLICATE KEY UPDATE 
                             name = VALUES(name), 
                             last_echelon_date = VALUES(last_echelon_date),
                             echelon = VALUES(echelon),
                             grade = VALUES(grade),
                             date_grade = VALUES(date_grade)";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$employeeId, $name, $parsedLastEchelonDate, $echelon, $grade, $parsedDateGrade]);
                    $imported++;
                } catch (PDOException $e) {
                    $errors++;
                    $errorDetails[] = "Row " . ($index + 1) . ": Database error - " . $e->getMessage();
                }
            } else {
                $errors++;
                $errorDetails[] = "Row " . ($index + 1) . ": Invalid date format - '" . $lastEchelonDate . "'";
            }
        }
        
        $message = "Import completed: $imported records imported, $errors errors";
        if ($errors > 0) {
            $message .= "<br>Error details:<br>" . implode("<br>", $errorDetails);
        }
        echo $message;
    } else {
        echo "Error parsing Excel file. Please ensure it's in the correct format.";
    }
} else {
    echo "Error uploading file. Please try again.";
}

function parseCSV($filePath) {
    $data = [];
    if (($handle = fopen($filePath, "r")) !== FALSE) {
        while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $data[] = $row;
        }
        fclose($handle);
    }
    return $data;
}

function parseSimpleExcel($filePath) {
    return parseCSV($filePath);
}

function parseDate($dateString) {
    // Remove any extra spaces
    $dateString = trim($dateString);
    
    // Return null if empty
    if (empty($dateString)) {
        return null;
    }
    
    // List of possible date formats to try
    $dateFormats = [
        'Y-m-d',    // 2023-12-31
        'd/m/Y',    // 31/12/2023
        'm/d/Y',    // 12/31/2023
        'd-m-Y',    // 31-12-2023
        'm-d-Y',    // 12-31-2023
        'd.m.Y',    // 31.12.2023
        'm.d.Y',    // 12.31.2023
        'Y/m/d',    // 2023/12/31
        'd M Y',    // 31 Dec 2023
        'M d Y',    // Dec 31 2023
    ];
    
    foreach ($dateFormats as $format) {
        $date = DateTime::createFromFormat($format, $dateString);
        if ($date && $date->format($format) === $dateString) {
            return $date->format('Y-m-d'); // Standardize to YYYY-MM-DD for database
        }
    }
    
    // Try strtotime as a fallback
    $timestamp = strtotime($dateString);
    if ($timestamp !== false) {
        return date('Y-m-d', $timestamp);
    }
    
    return false;
}
?>