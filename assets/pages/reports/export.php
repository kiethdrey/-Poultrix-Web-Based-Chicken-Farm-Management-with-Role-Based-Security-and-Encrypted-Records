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
        $result = $conn->query("SELECT log_date, eggs_laid, mortality_count FROM daily_logs ORDER BY log_date DESC LIMIT 30");
        $row = 2;
        while($data = $result->fetch_assoc()){
            $sheet->fromArray([$data['log_date'], $data['eggs_laid'], $data['mortality_count']], NULL, 'A' . $row++);
        }
        break;
    case 'Health':
        $sheet->setTitle('Health Report');
        $sheet->fromArray(['Date', 'Flock', 'Health Issue', 'Treatment'], NULL, 'A1');
        $result = $conn->query("SELECT hr.record_date, f.flock_name, hr.health_issue, hr.treatment FROM health_records hr JOIN flocks f ON hr.flock_id = f.flock_id ORDER BY hr.record_date DESC LIMIT 30");
        $row = 2;
        while($data = $result->fetch_assoc()){
            $sheet->fromArray([$data['record_date'], $data['flock_name'], $data['health_issue'], $data['treatment']], NULL, 'A' . $row++);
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
