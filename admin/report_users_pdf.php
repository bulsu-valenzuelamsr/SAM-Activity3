<?php
require_once __DIR__ . '/../vendor/autoload.php';
$users_xml = simplexml_load_file(__DIR__.'/../xml/users.xml');
$total_users = 0;
$new_users = 0;
$this_month = date('Y-m');
foreach ($users_xml->user as $user) {
    $total_users++;
    if (strpos((string)$user->created_at, $this_month) === 0) {
        $new_users++;
    }
}
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Cafe Joy');
$pdf->SetAuthor('Cafe Joy');
$pdf->SetTitle('User Summary Report');
$pdf->SetMargins(20, 30, 20);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();
$logo_path = __DIR__ . '/../assets/images/logo.png';
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 85, 15, 40, 40, '', '', '', false, 300, '', false, false, 0, false, false, false);
    $pdf->Ln(35);
}
$pdf->SetFont('dejavusans', 'B', 20);
$pdf->Cell(0, 15, 'Cafe Joy', 0, 1, 'C');
$pdf->SetFont('dejavusans', '', 16);
$pdf->Cell(0, 10, 'User Summary Report', 0, 1, 'L');
$pdf->Ln(10);
$pdf->SetFont('dejavusans', '', 13);
$pdf->Cell(0, 10, 'Total Users: ' . $total_users, 0, 1, 'L');
$pdf->Cell(0, 10, 'New Users This Month: ' . $new_users, 0, 1, 'L');
$pdf->Ln(10);
$pdf->SetFont('dejavusans', 'I', 10);
$pdf->Cell(0, 10, 'Generated on: ' . date('F d, Y h:i A'), 0, 1, 'L');
$pdf->Output('user_summary_report.pdf', 'I'); 