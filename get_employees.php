<?php
require_once 'config.php';

// Get calculation date from request or use today's date
$calculationDate = isset($_GET['calculation_date']) ? $_GET['calculation_date'] : date('Y-m-d');

$query = "SELECT * FROM employees ORDER BY name";
$stmt = $pdo->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = new DateTime($calculationDate);
// Define threshold: 2 years, 6 months, 0 days AND 914 days
$thresholdInterval = new DateInterval('P2Y6M0D');
$thresholdDays = 914;

// Count overdue employees for notification
$overdueCount = 0;

foreach ($employees as $employee) {
    $lastEchelon = new DateTime($employee['last_echelon_date']);
    $interval = $lastEchelon->diff($today);
    
    $durationDays = $interval->days;
    $durationFormatted = $interval->y . " years, " . $interval->m . " months, " . $interval->d . " days";
    
    // Format the display dates for better readability
    $displayLastEchelonDate = date('M j, Y', strtotime($employee['last_echelon_date']));
    $displayDateGrade = $employee['date_grade'] ? date('M j, Y', strtotime($employee['date_grade'])) : 'N/A';
    
    // Determine status based on dual threshold comparison
    list($status, $method) = calculateDualStatus($interval, $durationDays, $thresholdInterval, $thresholdDays);
    
    // Count overdue employees
    if (strpos($status, 'bg-danger') !== false) {
        $overdueCount++;
    }
    
    // Format grade with badge
    $gradeDisplay = $employee['grade'] ? 
        '<span class="badge bg-primary grade-badge">' . htmlspecialchars($employee['grade']) . '</span>' : 
        'N/A';
    
    // Format echelon
    $echelonDisplay = $employee['echelon'] ? htmlspecialchars($employee['echelon']) : 'N/A';
    
    echo "<tr>
            <td>{$employee['employee_id']}</td>
            <td>{$employee['name']}</td>
            <td>{$echelonDisplay}</td>
            <td>{$gradeDisplay}</td>
            <td>{$displayDateGrade}</td>
            <td>{$displayLastEchelonDate}</td>
            <td>{$durationDays}</td>
            <td>{$durationFormatted}</td>
            <td>{$status}</td>
            <td><small class='comparison-method'>{$method}</small></td>
            <td>
                <button class='btn btn-sm btn-outline-primary edit-btn' data-id='{$employee['employee_id']}'>
                    <i class='bi bi-pencil'></i> Edit
                </button>
            </td>
          </tr>";
}

// Add JavaScript to update overdue count
echo "<script>document.getElementById('overdueCount').textContent = {$overdueCount};</script>";

function calculateDualStatus($interval, $durationDays, $thresholdInterval, $thresholdDays) {
    // Method 1: Compare using years/months/days interval
    $isOverdueByInterval = isIntervalGreater($interval, $thresholdInterval);
    
    // Method 2: Compare using total days
    $isOverdueByDays = $durationDays > $thresholdDays;
    $isAtThresholdDays = $durationDays == $thresholdDays;
    
    // Determine final status
    if ($isOverdueByInterval || $isOverdueByDays) {
        $status = '<span class="badge bg-danger status-badge">Overdue</span>';
        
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
        $status = '<span class="badge bg-warning status-badge">At Threshold</span>';
        $method = 'Both methods';
    }
    else {
        // Check if methods disagree
        if ($isOverdueByInterval !== $isOverdueByDays) {
            $status = '<span class="badge bg-info status-badge">Mixed Status</span>';
            $method = 'Methods disagree';
        } else {
            $status = '<span class="badge bg-success status-badge">Underdue</span>';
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
?>