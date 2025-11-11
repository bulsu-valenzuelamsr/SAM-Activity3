<?php
require_once __DIR__ . '/../vendor/autoload.php';

// Load payments data
$payments_xml = simplexml_load_file(__DIR__.'/../xml/payments.xml');
$total_sales = 0;
$total_transactions = 0;
foreach ($payments_xml->payment as $payment) {
    if ((string)$payment->status === 'success') {
        $total_sales += (float)$payment->amount;
        $total_transactions++;
    }
}

// Create new PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Cafe Joy');
$pdf->SetAuthor('Cafe Joy');
$pdf->SetTitle('Sales Summary Report');
$pdf->SetMargins(20, 30, 20);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Logo
$logo_path = __DIR__ . '/../assets/images/logo.png';
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 85, 15, 40, 40, '', '', '', false, 300, '', false, false, 0, false, false, false);
    $pdf->Ln(35);
}

// Cafe Joy name (center)
$pdf->SetFont('dejavusans', 'B', 20);
$pdf->Cell(0, 15, 'Cafe Joy', 0, 1, 'C');

// Report title (left)
$pdf->SetFont('dejavusans', '', 16);
$pdf->Cell(0, 10, 'Sales Summary Report', 0, 1, 'L');

$pdf->Ln(10);

// Summary (left)
$pdf->SetFont('dejavusans', '', 13);
$pdf->Cell(0, 10, 'Total Sales: ₱' . number_format($total_sales, 2), 0, 1, 'L');
$pdf->Cell(0, 10, 'Number of Transactions: ' . $total_transactions, 0, 1, 'L');
$pdf->Ln(10);

// Generated date (left, italic)
$pdf->SetFont('dejavusans', 'I', 10);
$pdf->Cell(0, 10, 'Generated on: ' . date('F d, Y h:i A'), 0, 1, 'L');

$pdf->Output('sales_summary_report.pdf', 'I'); 