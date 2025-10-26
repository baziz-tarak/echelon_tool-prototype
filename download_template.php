<?php
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="employee_template.csv"');

// Output the template headers
echo "Employee ID,Name,Last Echelon Date,Echelon,Grade,Date Grade\n";
echo "EMP001,John Doe,2022-05-15,Echelon 1,Grade A,2022-05-15\n";
echo "EMP002,Jane Smith,15/01/2023,Echelon 2,Grade B,15/01/2023\n";
echo "EMP003,Robert Johnson,01-30-2021,Echelon 3,Grade C,01-30-2021\n";
echo "EMP004,Maria Garcia,2020.12.25,Echelon 1,Grade A,2020.12.25\n";
echo "EMP005,Ahmed Khan,Mar 15 2022,Echelon 2,Grade B,Mar 15 2022\n";

// Add some instructions as comments
echo "# Instructions:\n";
echo "# 1. Fill in employee data below the examples\n";
echo "# 2. Employee ID must be unique\n";
echo "# 3. Last Echelon Date can be in any common format:\n";
echo "#    - YYYY-MM-DD (2023-12-31)\n";
echo "#    - DD/MM/YYYY (31/12/2023)\n";
echo "#    - MM/DD/YYYY (12/31/2023)\n";
echo "#    - DD-MM-YYYY (31-12-2023)\n";
echo "#    - MM-DD-YYYY (12-31-2023)\n";
echo "#    - Text formats (Dec 31 2023)\n";
echo "# 4. Echelon, Grade, and Date Grade are optional fields\n";
echo "# 5. Do not remove the header row\n";
echo "# 6. Save file as CSV or Excel format\n";

exit;
?>