<?php
require_once 'config.php';

// Get calculation date from request or use today's date
$calculationDate = isset($_GET['calculation_date']) ? $_GET['calculation_date'] : date('Y-m-d');

$format = isset($_GET['format']) ? $_GET['format'] : 'csv';
$filterType = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$durationFilter = isset($_GET['duration']) ? $_GET['duration'] : 'all';
$gradeFilter = isset($_GET['grade']) ? $_GET['grade'] : 'all';

// Build query based on filters
$query = "SELECT * FROM employees WHERE 1=1";
$params = [];

if ($filterType === 'custom') {
    // Apply status filter
    if ($statusFilter !== 'all') {
        // We need to calculate status for each row, so we'll filter after fetching
        // This is handled in the PHP logic below
    }
    
    // Apply duration filter - we can do this in SQL
    if ($durationFilter !== 'all') {
        $calculationDateObj = new DateTime($calculationDate);
        $calculationDateStr = $calculationDateObj->format('Y-m-d');
        
        switch($durationFilter) {
            case 'over_914':
                $query .= " AND DATEDIFF(?, last_echelon_date) > 914";
                $params[] = $calculationDateStr;
                break;
            case 'under_914':
                $query .= " AND DATEDIFF(?, last_echelon_date) < 914";
                $params[] = $calculationDateStr;
                break;
            case 'exactly_914':
                $query .= " AND DATEDIFF(?, last_echelon_date) = 914";
                $params[] = $calculationDateStr;
                break;
        }
    }
    
    // Apply grade filter
    if ($gradeFilter !== 'all') {
        $query .= " AND grade = ?";
        $params[] = $gradeFilter;
    }
}

$query .= " ORDER BY name";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = new DateTime($calculationDate);
// Define threshold: 2 years, 6 months, 0 days AND 914 days
$thresholdInterval = new DateInterval('P2Y6M0D');
$thresholdDays = 914;

// Filter employees by status in PHP if needed
if ($filterType === 'custom' && $statusFilter !== 'all') {
    $employees = array_filter($employees, function($employee) use ($today, $thresholdInterval, $thresholdDays, $statusFilter) {
        $lastEchelon = new DateTime($employee['last_echelon_date']);
        $interval = $lastEchelon->diff($today);
        $durationDays = $interval->days;
        
        list($status, $method) = calculateDualExportStatus($interval, $durationDays, $thresholdInterval, $thresholdDays);
        
        return $status === $statusFilter;
    });
}

function calculateDualExportStatus($interval, $durationDays, $thresholdInterval, $thresholdDays) {
    // Method 1: Compare using years/months/days interval
    $isOverdueByInterval = isIntervalGreater($interval, $thresholdInterval);
    
    // Method 2: Compare using total days
    $isOverdueByDays = $durationDays > $thresholdDays;
    $isAtThresholdDays = $durationDays == $thresholdDays;
    
    // Determine final status
    if ($isOverdueByInterval || $isOverdueByDays) {
        $status = 'Overdue';
        
        // Determine which method triggered the overdue status
        if ($isOverdueByInterval && $isOverdueByDays) {
            $method = 'Both methods';
        } elseif ($isOverdueByInterval) {
            $method = 'Interval method';
        } else {
            $method = 'Days method';
        }
    } 
    elseif ($isAtThresholdDays || isIntervalEqual($interval, $thresholdInterval)) {
        $status = 'At Threshold';
        $method = 'Both methods';
    }
    else {
        // Check if methods disagree
        if ($isOverdueByInterval !== $isOverdueByDays) {
            $status = 'Mixed Status';
            $method = 'Methods disagree';
        } else {
            $status = 'Underdue';
            $method = 'Both methods';
        }
    }
    
    return [$status, $method];
}

function isIntervalGreater($interval1, $interval2) {
    // Compare intervals: year first, then month, then day
    if ($interval1->y > $interval2->y) return true;
    if ($interval1->y < $interval2->y) return false;
    
    if ($interval1->m > $interval2->m) return true;
    if ($interval1->m < $interval2->m) return false;
    
    return $interval1->d > $interval2->d;
}

function isIntervalEqual($interval1, $interval2) {
    return $interval1->y == $interval2->y && 
           $interval1->m == $interval2->m && 
           $interval1->d == $interval2->d;
}

// Generate filename based on filters
$filename = "employee_data_" . date('Y-m-d');
if ($filterType === 'custom') {
    if ($statusFilter !== 'all') {
        $filename .= "_" . str_replace(' ', '_', strtolower($statusFilter));
    }
    if ($durationFilter !== 'all') {
        $filename .= "_" . $durationFilter;
    }
    if ($gradeFilter !== 'all') {
        $filename .= "_" . str_replace(' ', '_', strtolower($gradeFilter));
    }
}
// Add calculation date to filename if not today
if ($calculationDate != date('Y-m-d')) {
    $filename .= "_as_of_" . $calculationDate;
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add CSV headers
    fputcsv($output, [
        'Employee ID', 
        'Name', 
        'Echelon',
        'Grade',
        'Date Grade',
        'Last Echelon Date', 
        'Duration (Days)', 
        'Duration (Years)',
        'Duration (Months)',
        'Duration (Days)',
        'Duration (Formatted)',
        'Status',
        'Comparison Method',
        'Threshold Days',
        'Threshold Interval'
    ]);
    
    // Add data rows
    foreach ($employees as $employee) {
        $lastEchelon = new DateTime($employee['last_echelon_date']);
        $interval = $lastEchelon->diff($today);
        
        $durationDays = $interval->days;
        $durationFormatted = $interval->y . " years, " . $interval->m . " months, " . $interval->d . " days";
        
        list($status, $method) = calculateDualExportStatus($interval, $durationDays, $thresholdInterval, $thresholdDays);
        
        fputcsv($output, [
            $employee['employee_id'],
            $employee['name'],
            $employee['echelon'],
            $employee['grade'],
            $employee['date_grade'],
            $employee['last_echelon_date'],
            $durationDays,
            $interval->y,
            $interval->m,
            $interval->d,
            $durationFormatted,
            $status,
            $method,
            $thresholdDays,
            '2Y6M0D'
        ]);
    }
    
    fclose($output);
} else {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    echo "<html>";
    echo "<head>";
    echo "<meta charset='UTF-8'>";
    echo "<style>
            td { border: 1px solid #ddd; padding: 5px; } 
            th { background-color: #f2f2f2; font-weight: bold; }
            .overdue { background-color: #f8d7da; }
            .underdue { background-color: #d1edff; }
            .threshold { background-color: #fff3cd; }
            .mixed { background-color: #e2e3e5; }
          </style>";
    echo "</head>";
    echo "<body>";
    
    // Add filter information to export
    echo "<h3>Employee Duration Data</h3>";
    echo "<p><strong>Calculation Date:</strong> " . $today->format('Y-m-d') . "</p>";
    if ($filterType === 'custom') {
        echo "<p><strong>Filters Applied:</strong><br>";
        if ($statusFilter !== 'all') echo "Status: " . htmlspecialchars($statusFilter) . "<br>";
        if ($durationFilter !== 'all') {
            $durationText = [
                'over_914' => 'Duration > 914 days',
                'under_914' => 'Duration < 914 days',
                'exactly_914' => 'Duration = 914 days'
            ][$durationFilter];
            echo $durationText . "<br>";
        }
        if ($gradeFilter !== 'all') echo "Grade: " . htmlspecialchars($gradeFilter) . "<br>";
        echo "</p>";
    }
    echo "<p><strong>Threshold:</strong> 2Y6M0D OR 914 days</p>";
    echo "<table>";
    
    // Table headers
    echo "<tr>";
    echo "<th>Employee ID</th>";
    echo "<th>Name</th>";
    echo "<th>Echelon</th>";
    echo "<th>Grade</th>";
    echo "<th>Date Grade</th>";
    echo "<th>Last Echelon Date</th>";
    echo "<th>Duration (Days)</th>";
    echo "<th>Duration (Years)</th>";
    echo "<th>Duration (Months)</th>";
    echo "<th>Duration (Days)</th>";
    echo "<th>Duration (Formatted)</th>";
    echo "<th>Status</th>";
    echo "<th>Comparison Method</th>";
    echo "</tr>";
    
    // Table data
    foreach ($employees as $employee) {
        $lastEchelon = new DateTime($employee['last_echelon_date']);
        $interval = $lastEchelon->diff($today);
        
        $durationDays = $interval->days;
        $durationFormatted = $interval->y . " years, " . $interval->m . " months, " . $interval->d . " days";
        
        list($status, $method) = calculateDualExportStatus($interval, $durationDays, $thresholdInterval, $thresholdDays);
        
        // Determine row class for styling
        $rowClass = '';
        if ($status === 'Overdue') $rowClass = 'overdue';
        elseif ($status === 'Underdue') $rowClass = 'underdue';
        elseif ($status === 'At Threshold') $rowClass = 'threshold';
        elseif ($status === 'Mixed Status') $rowClass = 'mixed';
        
        echo "<tr class='{$rowClass}'>";
        echo "<td>{$employee['employee_id']}</td>";
        echo "<td>{$employee['name']}</td>";
        echo "<td>{$employee['echelon']}</td>";
        echo "<td>{$employee['grade']}</td>";
        echo "<td>{$employee['date_grade']}</td>";
        echo "<td>{$employee['last_echelon_date']}</td>";
        echo "<td>{$durationDays}</td>";
        echo "<td>{$interval->y}</td>";
        echo "<td>{$interval->m}</td>";
        echo "<td>{$interval->d}</td>";
        echo "<td>{$durationFormatted}</td>";
        echo "<td>{$status}</td>";
        echo "<td>{$method}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    echo "<p><em>Exported on: " . date('Y-m-d H:i:s') . " | Calculation Date: " . $today->format('Y-m-d') . "</em></p>";
    echo "</body>";
    echo "</html>";
}

exit;
?>