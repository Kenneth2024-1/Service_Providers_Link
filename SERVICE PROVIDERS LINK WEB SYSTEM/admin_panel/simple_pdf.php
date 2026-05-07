<?php
/**
 * Ultra-Simple PDF Generator - No external libraries
 * For Service Providers Reports - Generates basic printable PDF with data tables
 * Pure PHP, no font files needed
 */

function generateSimplePDF($title, $headers, $rows, $filename = 'report.pdf') {
    $date = date('Y-m-d H:i:s');
    
    $pdf = "%PDF-1.4\n1 0 obj\n<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj\n<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj\n<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n";
    
    // Content stream
    $content = "BT\n/F1 20 Tf\n100 750 Td\n(" . escapePDF($title) . ")Tj\nET\nBT\n/F1 12 Tf\n100 730 Td\n(Generated: " . escapePDF($date) . ")Tj\nET\n";
    $y = 700;
    
    // Headers
    $content .= "BT\n/F1 14 Tf\n50 $y Td\n";
    foreach ($headers as $h) {
        $content .= "(" . escapePDF($h) . ")Tj 40 0 0 40 0 cm ET\n";
    }
    $y -= 20;
    
    // Data
    foreach ($rows as $row) {
        $content .= "BT\n/F1 11 Tf\n50 $y Td\n";
        foreach ($row as $cell) {
            $content .= "(" . escapePDF(substr((string)$cell, 0, 25)) . ")Tj 40 0 0 40 0 cm ET\n";
        }
        $y -= 15;
        if ($y < 100) break;
    }
    
    $content .= "ET\n";
    $pdf .= "4 0 obj\n<</Length " . strlen($content) . ">>stream\n$content\nendstream\nendobj\n5 0 obj\n<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>\nendobj\nxref\n0 6\n0000000000 65535 f\n0000000010 00000 n\n0000000070 00000 n\n0000000120 00000 n\n0000000300 00000 n\n0000000500 00000 n\ntrailer\n<</Size 6/Root 1 0 R>>startxref\n" . strlen($pdf) . "\n%%EOF";
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $pdf;
    exit;
}

function escapePDF($s) {
    return str_replace(array('\\','(',')',"\r"), array('\\\\','\\(','\\)', ''), $s);
}
?>

