<?php
/**
 * FPDF Export Helper for Reports - Standalone
 * Handles all PDF exports with real data tables
 */
function exportWithFPDF($title, $headers, $rows, $filename) {
    require_once 'simple_pdf.php';
    generateSimplePDF($title, $headers, $rows, $filename);
}
?>

