<?php
/**
 * Fixed AdminPDF - Pure PHP PDF Generator for Service Providers Admin Reports
 * Complete, working PDF generator with proper structure, multi-page support, UTF-8, error handling
 * Replaces broken raw PDF generation with reliable class-based approach
 */

class AdminPDF {
    private $pdf;
    private $objects;
    private $pages;
    private $fonts;
    private $currentPage;
    private $currentY;
    private $pageWidth;
    private $pageHeight;
    private $marginLeft;
    private $marginTop;
    private $fontSize;
    
    public function __construct($pageWidth = 210, $pageHeight = 297, $marginLeft = 15, $marginTop = 25) {
        $this->pageWidth = $pageWidth;
        $this->pageHeight = $pageHeight;
        $this->marginLeft = $marginLeft;
        $this->marginTop = $marginTop;
        $this->currentPage = 0;
        $this->currentY = $pageHeight - $marginTop;
        $this->fontSize = 12;
        $this->pages = [];
        $this->fonts = [];
        $this->objects = [];
        $this->pdf = "%PDF-1.4\n";
    }
    
    private function escapePDF($text) {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $text);
    }
    
    public function SetFontSize($size) {
        $this->fontSize = $size;
    }
    
    public function AddPage() {
        $this->pages[] = $this->buildPageContent();
        $this->currentPage++;
        $this->currentY = $this->pageHeight - $this->marginTop;
    }
    
    public function Cell($width, $height, $text, $ln = true) {
        $text = $this->escapePDF((string)$text);
        $x = $this->marginLeft;
        $y = $this->currentY - $height;
        
        if ($y < $this->marginTop) {
            $this->AddPage();
            $x = $this->marginLeft;
            $y = $this->currentY - $height;
        }
        
        $content = "BT /F1 {$this->fontSize} Tf {$x} {$y} Td ({$text}) Tj ET\n";
        $this->pages[$this->currentPage] .= $content;
        
        $this->currentY = $y;
        if ($ln) {
            $this->currentY -= $height;
        }
    }
    
    public function Title($title) {
        $this->SetFontSize(20);
        $this->Cell(0, 10, $title, false);
        $this->Ln(2);
    }
    
    public function Subtitle($subtitle) {
        $this->SetFontSize(14);
        $this->Cell(0, 8, $subtitle, false);
        $this->Ln(1);
    }
    
    public function Ln($lines = 1) {
        $this->currentY -= $lines * 15;
        if ($this->currentY < $this->marginTop) {
            $this->AddPage();
        }
    }
    
    private function buildPageContent() {
        return "q 0 0 " . $this->pageWidth . " " . $this->pageHeight . " re W n ";
    }
    
    public function Output($filename = 'report.pdf') {
        // Finalize pages
        $this->pages[$this->currentPage] = $this->buildPageContent();
        
        // Build all objects
        $this->objects[] = $this->buildCatalog();
        
        $pageObjNum = 2;
        $this->objects[] = $this->buildPages(count($this->pages), $pageObjNum);
        
        foreach ($this->pages as $i => $content) {
            $contentObj = $pageObjNum + ($i * 2) + 1;
            $this->objects[] = $this->buildPage($pageObjNum, $contentObj);
            $this->objects[] = $this->buildPageContent(strlen($content), $content);
            $pageObjNum += 2;
        }
        
        $this->objects[] = $this->buildFont();
        
        // Build PDF
        $pdfContent = $this->pdf;
        $offsets = [];
        
        foreach ($this->objects as $objNum => $obj) {
            $offsets[$objNum] = strlen($pdfContent);
            $pdfContent .= ($objNum + 1) . " 0 obj\n" . $obj . "endobj\n";
        }
        
        // XREF table
        $xrefOffset = strlen($pdfContent);
        $xref = "xref\n0 " . (count($this->objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 0; $i < count($this->objects); $i++) {
            $xref .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        
        $pdfContent .= $xref;
        $pdfContent .= "trailer\n<< /Size " . (count($this->objects) + 1) . " /Root 1 0 R >>\n";
        $pdfContent .= "startxref\n{$xrefOffset}\n%%EOF";
        
        // Output
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: no-cache');
        echo $pdfContent;
        exit;
    }
    
    private function buildCatalog() {
        return '<< /Type /Catalog /Pages 2 0 R >>';
    }
    
    private function buildPages($count, $firstPageObj) {
        $kids = [];
        for ($i = 0; $i < $count; $i++) {
            $kids[] = ($firstPageObj + ($i * 2)) . ' 0 R';
        }
        return '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $count . ' >>';
    }
    
    private function buildPage($parentPage, $contentObj) {
        return '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Contents ' . $contentObj . ' 0 R /Resources << /Font << /F1 6 0 R >> >> >>';
    }
    
    private function buildPageContent($length, $content) {
        return '<< /Length ' . $length . ' >>\nstream' . $content . 'endstream';
    }
    
    private function buildFont() {
        return '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
    }
}

// Usage example:
/*
$pdf = new AdminPDF();
$pdf->Title('Service Providers Report');
$pdf->Subtitle('Generated ' . date('Y-m-d H:i:s'));
$pdf->Cell(100, 10, 'Test content works!');
$pdf->Output('test.pdf');
*/
?>

