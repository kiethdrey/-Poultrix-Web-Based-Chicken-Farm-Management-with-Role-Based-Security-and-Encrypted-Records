<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../config.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

$reportType = $_GET['report'] ?? 'General';
$format = $_GET['format'] ?? 'csv';

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Fetch data based on report type
switch ($reportType) {
    case 'Financial':
        $sheet->setTitle('Sales Report');
        // Fetch sales data
        $salesResult = $conn->query("SELECT SaleID, SaleDate, CustomerName, ProductType, Quantity, Amount, PaymentMethod FROM SALES WHERE IsDeleted = FALSE");
        $sheet->fromArray(['Sale ID', 'Date', 'Customer', 'Product', 'Quantity', 'Amount', 'Payment Method'], NULL, 'A1');
        $row = 2;
        while ($sale = $salesResult->fetch_assoc()) {
            $sheet->fromArray([$sale['SaleID'], $sale['SaleDate'], $sale['CustomerName'], $sale['ProductType'], $sale['Quantity'], $sale['Amount'], $sale['PaymentMethod']], NULL, 'A' . $row++);
        }

        // Fetch expenses data
        $spreadsheet->createSheet();
        $expenseSheet = $spreadsheet->getSheet(1);
        $expenseSheet->setTitle('Expenses Report');
        $expensesResult = $conn->query("SELECT ExpenseID, Date, Category, Amount, Description FROM EXPENSE WHERE IsDeleted = FALSE");
        $expenseSheet->fromArray(['Expense ID', 'Date', 'Category', 'Amount', 'Description'], NULL, 'A1');
        $row = 2;
        while ($expense = $expensesResult->fetch_assoc()) {
            $expenseSheet->fromArray([$expense['ExpenseID'], $expense['Date'], $expense['Category'], $expense['Amount'], $expense['Description']], NULL, 'A' . $row++);
        }
        break;
    case 'Sales':
        $sheet->setTitle('Sales Report');
        // Fetch sales data
        $salesResult = $conn->query("SELECT SaleID, SaleDate, CustomerName, ProductType, Quantity, Amount, PaymentMethod FROM SALES WHERE IsDeleted = FALSE");
        $sheet->fromArray(['Sale ID', 'Date', 'Customer', 'Product', 'Quantity', 'Amount', 'Payment Method'], NULL, 'A1');
        $row = 2;
        while ($sale = $salesResult->fetch_assoc()) {
            $sheet->fromArray([$sale['SaleID'], $sale['SaleDate'], $sale['CustomerName'], $sale['ProductType'], $sale['Quantity'], $sale['Amount'], $sale['PaymentMethod']], NULL, 'A' . $row++);
        }
        break;
    case 'Expenses':
        $sheet->setTitle('Expenses Report');
        $expensesResult = $conn->query("SELECT ExpenseID, Date, Category, Amount, Description FROM EXPENSE WHERE IsDeleted = FALSE");
        $sheet->fromArray(['Expense ID', 'Date', 'Category', 'Amount', 'Description'], NULL, 'A1');
        $row = 2;
        while ($expense = $expensesResult->fetch_assoc()) {
            $sheet->fromArray([$expense['ExpenseID'], $expense['Date'], $expense['Category'], $expense['Amount'], $expense['Description']], NULL, 'A' . $row++);
        }
        break;
    case 'Production':
        $sheet->setTitle('Production Report');
        $sheet->fromArray(['Date', 'Eggs Laid', 'Mortality'], NULL, 'A1');

        // Query from production_record table
        $result = $conn->query("
            SELECT CreatedAt, EggCount, MortalityCount
            FROM PRODUCTION_RECORD
            ORDER BY CreatedAt DESC
            LIMIT 30
        ");

        $row = 2;
        while ($data = $result->fetch_assoc()) {
            $sheet->fromArray([
                date('Y-m-d', strtotime($data['CreatedAt'])),
                $data['EggCount'],
                $data['MortalityCount']
            ], NULL, 'A' . $row++);
    }
        break;
    case 'Health':
        $sheet->setTitle('Health Report');
        $sheet->fromArray(['Created At', 'Flock Name', 'Health Issue (Condition)', 'Treatment (Medication)', 'Notes'], NULL, 'A1');

        // Query all flock records with health-related info, joined with flock table
        $result = $conn->query("
            SELECT fr.CreatedAt, f.FlockName, fr.Condition, fr.Medication, fr.Notes
            FROM FLOCK_RECORD fr
            JOIN FLOCK f ON fr.FlockID = f.FlockID
            WHERE (fr.Condition IS NOT NULL OR fr.Medication IS NOT NULL)
            AND fr.IsDeleted = 0
            ORDER BY fr.CreatedAt DESC
            LIMIT 30
        ");

        $row = 2;
        while ($data = $result->fetch_assoc()) {
            $sheet->fromArray([
                date('Y-m-d H:i:s', strtotime($data['CreatedAt'])),
                $data['FlockName'],
                $data['Condition'] ?? 'N/A',
                $data['Medication'] ?? 'N/A',
                $data['Notes'] ?? 'N/A'
            ], NULL, 'A' . $row++);
        }
        break;
    default:
        $sheet->setTitle('General Report');
        $sheet->setCellValue('A1', 'This is a general report.');
        break;
}

$filename = strtolower($reportType) . '_report.' . $format;

switch ($format) {
    case 'excel':
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        break;
    case 'csv':
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer = new Csv($spreadsheet);
        $writer->save('php://output');
        break;
    case 'pdf':
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Poultrix');
        $pdf->SetTitle($reportType . ' Report');
        $pdf->SetSubject($reportType . ' Report');
        $pdf->AddPage();
        $html = '<style> table { border-collapse: collapse; } th, td { border: 1px solid #ccc; padding: 5px; } th { background-color: #f2f2f2; } </style>';
        $html .= '<h1>' . $reportType . ' Report</h1>';
        
        for ($i=0; $i < $spreadsheet->getSheetCount(); $i++) {
            $sheet = $spreadsheet->getSheet($i);
            $html .= '<h3>' . $sheet->getTitle() . '</h3>';
            $html .= '<table>';
            $data = $sheet->toArray();
            foreach ($data as $row) {
                $html .= '<tr>';
                foreach ($row as $cell) {
                    $html .= '<td>' . htmlspecialchars($cell) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</table><br><br>';
        }

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output($filename, 'D');
        break;
}

$conn->close();
exit;
?>
