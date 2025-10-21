<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$report = $_GET['report'] ?? 'sales';
$format = $_GET['format'] ?? 'csv';

if ($report == 'sales') {
    $query = "SELECT * FROM SALES WHERE IsDeleted = 0";
    $filename = 'sales_report';
} else {
    $query = "SELECT * FROM EXPENSE WHERE IsDeleted = 0";
    $filename = 'expenses_report';
}

$result = $conn->query($query);
$data = [];
while($row = $result->fetch_assoc()) {
    $data[] = $row;
}

if ($format == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

    $output = fopen('php://output', 'w');

    if (count($data) > 0) {
        fputcsv($output, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }

    fclose($output);
    exit();
} elseif ($format == 'pdf') {
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Poultrix');
    $pdf->SetTitle($filename);
    $pdf->SetSubject($filename);
    $pdf->SetKeywords('TCPDF, PDF, report, sales, expenses');

    $pdf->AddPage();

    $html = '<h1>' . ucwords(str_replace('_', ' ', $filename)) . '</h1>';
    $html .= '<table border="1" cellpadding="4">';
    // header
    $html .= '<thead><tr>';
    if (count($data) > 0) {
        foreach(array_keys($data[0]) as $header) {
            $html .= '<th>' . $header . '</th>';
        }
    }
    $html .= '</tr></thead>';
    // data
    $html .= '<tbody>';
    foreach($data as $row) {
        $html .= '<tr>';
        foreach($row as $cell) {
            $html .= '<td>' . $cell . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody>';
    $html .= '</table>';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output($filename . '.pdf', 'D');
    exit();

} elseif ($format == 'excel') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    if (count($data) > 0) {
        $headers = array_keys($data[0]);
        $sheet->fromArray($headers, NULL, 'A1');
        $sheet->fromArray($data, NULL, 'A2');
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}