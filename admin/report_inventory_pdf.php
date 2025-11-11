<?php
require_once __DIR__ . '/../vendor/autoload.php';
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
$total_products = 0;
$low_stock = 0;
$out_stock = 0;
foreach ($products_xml->product as $product) {
    $total_products++;
    $stock = (int)$product->stock;
    if ($stock == 0) $out_stock++;
    elseif ($stock > 0 && $stock <= 10) $low_stock++;
}
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Cafe Joy');
$pdf->SetAuthor('Cafe Joy');
$pdf->SetTitle('Inventory Summary Report');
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
$pdf->Cell(0, 10, 'Inventory Summary Report', 0, 1, 'L');
$pdf->Ln(10);
$pdf->SetFont('dejavusans', '', 13);
$pdf->Cell(0, 10, 'Total Products: ' . $total_products, 0, 1, 'L');
$pdf->Cell(0, 10, 'Low Stock (≤10): ' . $low_stock, 0, 1, 'L');
$pdf->Cell(0, 10, 'Out of Stock: ' . $out_stock, 0, 1, 'L');
$pdf->Ln(10);
$pdf->SetFont('dejavusans', 'I', 10);
$pdf->Cell(0, 10, 'Generated on: ' . date('F d, Y h:i A'), 0, 1, 'L');
$pdf->Output('inventory_summary_report.pdf', 'I'); 