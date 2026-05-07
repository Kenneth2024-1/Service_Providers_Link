<?php
/*******************************************************************************
* FPDF                                                                         *
*                                                                              *
* Version: 1.84
* Date:    2020-12-31
* Author:  Olivier PLATHEY
*
* This is the complete FPDF distribution package. It is NOT encrypted and can
* be used with the PDF encryption tools available.
*
* FPDF has no multiple-cell support nor UTF-8 support. Use TCPDF or mPDF for more features.
* This version optimized for reports with tables/data.
*******************************************************************************/

class FPDF {
protected $page;               // current page number
protected $n;                  // current object number
protected $offsets;            // array of object offsets
protected $buffer;             // buffer holding in-memory PDF
protected $pages;              // array containing pages
protected $state;              // current document state
protected $compress;           // compression flag
protected $k;                  // scale factor (number of points in user unit)
protected $DefOrientation;     // default orientation
protected $CurOrientation;     // current orientation
protected $StdPageSizes;       // standard page sizes
protected $DefPageSize;        // default page size
protected $CurPageSize;        // current page size
protected $CurRotation;        // current page rotation
protected $PageInfo;           // page-related data
protected $wPt, $hPt;          // dimensions of current page in points
protected $w, $h;              // dimensions of current page in user unit
protected $lMargin;            // left margin
protected $tMargin;            // top margin
protected $rMargin;            // right margin
protected $bMargin;            // page break margin
protected $cMargin;            // cell margin
protected $x, $y;              // current position in user unit
protected $lasth;              // height of last printed cell
protected $LineWidth;          // line width in user unit
protected $fontpath;           // path containing fonts
protected $CoreFonts;          // array of core font names
protected $fonts;              // array of used fonts
protected $FontFiles;          // array of font files
protected $encodings;          // array of encodings
protected $cmaps;              // array of ToUnicode CMaps
protected $FontFamily;         // current font family
protected $FontStyle;          // current font style
protected $underline;          // underlining flag
protected $CurrentFont;        // current font info
protected $FontSizePt;         // current font size in points
protected $FontSize;           // current font size in user unit
protected $DrawColor;          // commands for drawing color
protected $FillColor;          // commands for filling color
protected $TextColor;          // commands for text color
protected $ColorFlag;          // indicates whether fill and text colors are different
protected $WithAlpha;          // indicates whether alpha channel is used
protected $ws;                 // word spacing
protected $images;             // array of used images
protected $PageLinks;          // array of links in pages
protected $links;              // array of internal links
protected $AutoPageBreak;      // automatic page breaking
protected $PageBreakTrigger;   // threshold used to trigger page breaks
protected $InHeader;           // flag set when processing header
protected $InFooter;           // flag set when processing footer
protected $AliasNbPages;       // alias for total number of pages
protected $ZoomMode;           // zoom display mode
protected $LayoutMode;         // layout display mode
protected $metadata;           // document properties
protected $PDFVersion;         // PDF version number

function __construct($orientation='P', $unit='mm', $size='A4') {
    // Some checks
    $this->_dochecks();
    // Initialization of properties
    $this->state = 0;
    $this->page = 0;
    $this->n = 2;
    $this->buffer = '';
    $this->pages = array();
    $this->PageInfo = array();
    $this->fonts = array();
    $this->FontFiles = array();
    $this->encodings = array();
    $this->cmaps = array();
    $this->images = array();
    $this->links = array();
    $this->InHeader = false;
    $this->InFooter = false;
    $this->AliasNbPages = '';
    $this->ZoomMode = 'fullpage';
    $this->LayoutMode = 'single';
    $this->metadata = array();
    $this->PDFVersion = '1.3';
    $this->FontSizePt = 12;
    $this->underline = false;
    $this->DrawColor = '0 G';
    $this->FillColor = '0 g';
    $this->TextColor = '0 g';
    $this->ColorFlag = false;
    $this->WithAlpha = false;
    $this->ws = 0;
    // Font path
    if(defined('FPDF_FONTPATH')) {
        $this->fontpath = FPDF_FONTPATH;
        if(substr($this->fontpath,-1)!='/' && substr($this->fontpath,-1)!='\\')
            $this->fontpath .= '/';
    }
    elseif(is_dir(dirname(__FILE__).'/font'))
        $this->fontpath = dirname(__FILE__).'/font/';
    else
        $this->fontpath = '';
    // Core fonts
    $this->CoreFonts = array('courier', 'helvetica', 'times', 'symbol', 'zapfdingbats');
    // Scale factor
    if($unit=='pt')
        $this->k = 1;
    elseif($unit=='mm')
        $this->k = 72/25.4;
    elseif($unit=='cm')
        $this->k = 72/2.54;
    elseif($unit=='in')
        $this->k = 72;
    else
        $this->Error('Incorrect unit: '.$unit);
    // Page sizes
    $this->StdPageSizes = array('a3'=>array(841.89,1190.55), 'a4'=>array(595.28,841.89), 'a5'=>array(420.94,595.28),
        'letter'=>array(612,792), 'legal'=>array(612,1008));
    $size = $this->_getpagesize($size);
    $this->DefPageSize = $size;
    $this->CurPageSize = $size;
    // Page orientation
    $orientation = strtolower($orientation);
    if($orientation=='p' || $orientation=='portrait') {
        $this->DefOrientation = 'P';
        $this->w = $size[0];
        $this->h = $size[1];
    }
    elseif($orientation=='l' || $orientation=='landscape') {
        $this->DefOrientation = 'L';
        $this->w = $size[1];
        $this->h = $size[0];
    }
    else
        $this->Error('Incorrect orientation: '.$orientation);
    $this->CurOrientation = $this->DefOrientation;
    $this->wPt = $this->w*$this->k;
    $this->hPt = $this->h*$this->k;
    // Page rotation
    $this->CurRotation = 0;
    // Page margins (1 cm)
    $margin = 28.35/$this->k;
    $this->SetMargins($margin,$margin);
    // Interior cell margin (1 mm)
    $this->cMargin = $margin/10;
    // Line width (0.2 mm)
    $this->LineWidth = .567 /$this->k;
    // Automatic page break
    $this->SetAutoPageBreak(true,2*$margin);
    // Compression flag
    $this->compress = false;
    // Set font
    $this->SetFont('Arial');
    $this->CoreFonts['arial'] = 'helvetica';
}

function SetMargins($left, $top, $right=null) {
    // Set left, top and right margins
    $this->lMargin = $left;
    $this->tMargin = $top;
    if($right===null)
        $right = $left;
    $this->rMargin = $right;
}

function SetFont($family, $style='', $size=0) {
    // Select a font; size given in points
    if($family=='')
        $family = $this->FontFamily;
    else
        $family = strtolower($family);
    $style = strtoupper($style);
    if(strpos($style,'U')!==false) {
        $this->underline = true;
        $style = str_replace('U','',$style);
    }
    else
        $this->underline = false;
    if(strpos($style,'I')!==false)
        $style = str_replace('I','',$style);
    elseif(strpos($style,'B')!==false)
        $style = str_replace('B','',$style);
    if($style=='')
        $style = 'R';
    if($family=='arial')
        $family = 'helvetica';
    elseif($family=='symbol' || $family=='zapfdingbats')
        $style = '';
    if(isset($this->fonts[$family.$style]))
        $fontkey = $family.$style;
    else {
        $fontkey = $family.$style;
        if(!isset($this->fonts[$fontkey]))
            $this->AddFont($family,$style);
    }
    $this->FontFamily = $family;
    $this->FontStyle = $style;
    $this->FontSizePt = ($size>0)?$size:12;
    $this->FontSize = $this->FontSizePt/$this->k;
    $this->CurrentFont =& $this->fonts[$fontkey];
}

function AddFont($family, $style='', $file='') {
    // Add a font to the font list
    // Check if already added
    $family = strtolower($family);
    if($file=='')
        $file = str_replace(' ','',$family).strtolower($style).'.php';
    $style = strtoupper($style);
    $fontkey = $family.$style;
    if(isset($this->fonts[$fontkey]))
        return;
    if($family=='arial')
        $family = 'helvetica';
    $fontpath = $this->fontpath;
    if(!file_exists($fontpath.$file)) {
        if($family=='helvetica' && $style=='B')
            $name1='helvetica-bold';
        elseif($family=='helvetica' && $style=='I')
            $name1='helvetica-oblique';
        elseif($family=='helvetica' && $style=='BI')
            $name1='helvetica-boldoblique';
        elseif($family=='times' && $style=='B')
            $name1='times-bold';
        elseif($family=='times' && $style=='I')
            $name1='times-italic';
        elseif($family=='times' && $style=='BI')
            $name1='times-bolditalic';
        elseif($family=='courier' && $style=='B')
            $name1='courier-bold';
        elseif($family=='courier' && $style=='I')
            $name1='courier-oblique';
        elseif($family=='courier' && $style=='BI')
            $name1='courier-boldoblique';
        else
            $name1 = '';
        if($name1!='') {
            $fontpath = dirname(__FILE__).'/';
            $file1 = $name1.'.php';
            if(file_exists($fontpath.$file1))
                $file = $file1;
        }
    }
    include($fontpath.$file);
    if(!isset($name))
        $this->Error('Could not include font definition');
    $i = count($this->fonts)+1;
    if($diff) {
        $this->fonts[$fontkey] = array(
            'i'=>$i, 'type'=>'TrueTypeUnicode', 'name'=>$name, 'desc'=>$desc, 'up'=>$up, 'ut'=>$ut,
            'cw'=>$cw, 'diff'=>$diff, 'file'=>$file, 'ctg'=>$ctg, 'si'=>0);
    }
    else {
        $this->fonts[$fontkey] = array(
            'i'=>$i, 'type'=>'core', 'name'=>$name, 'up'=>-100, 'ut'=>50, 'cw'=>$cw);
    }
}

function AddPage($orientation='', $size='', $rotation=0) {
    // Start a new page
    if($this->state==3)
        $this->Error('The document is closed');
    $family = $this->FontFamily;
    $style = $this->FontStyle;
    $size = $this->FontSizePt;
    $lw = $this->LineWidth;
    $dc = $this->DrawColor;
    $fc = $this->FillColor;
    $tc = $this->TextColor;
    $cf = $this->ColorFlag;
    if($this->page>0) {
        // Page footer
        $this->InFooter = true;
        $this->Footer();
        $this->InFooter = false;
        // Close page
        $this->_endpage();
    }
    $this->page++;
    $this->PageInfo[$this->page] = array('x'=>0, 'y'=>0);
    $this->state = 2;
    $this->x = $this->lMargin;
    $this->y = $this->tMargin;
    $this->FontFamily = $family;
    $this->FontStyle = $style;
    $this->FontSizePt = $size;
    $this->FontSize = $size/$this->k;
    $this->LineWidth = $lw;
    $this->DrawColor = $dc;
    $this->FillColor = $fc;
    $this->TextColor = $tc;
    $this->ColorFlag = $cf;
    $this->SetXY($this->x, $this->y);
    // Page header
    $this->InHeader = true;
    $this->Header();
    $this->InHeader = false;
    // Restore line width
    $this->LineWidth = $lw;
    if($orientation!='')
        $this->Orientation($orientation,true);
    if($size!='')
        $this->PageSize($size,true);
    if($rotation!=0)
        $this->Rotation($rotation,true);
}

function Header() {
    // To be implemented in your own inherited class
}

function Footer() {
    // To be implemented in your own inherited class
}

function SetAutoPageBreak($auto, $margin=0) {
    // Set auto page break mode and triggering margin
    $this->AutoPageBreak = $auto;
    $this->bMargin = $margin;
    $this->PageBreakTrigger = $this->h-$margin;
}

function Cell($w, $h=0, $txt='', $border=0, $ln=0, $align='', $fill=false, $link='') {
    // Output a cell
    $k = $this->k;
    if($this->y+$h>$this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AcceptPageBreak()) {
        // Automatic page break
        $x = $this->x;
        $ws = $this->ws;
        if($ws>0) {
            $this->ws = 0;
            $this->_out('0 Tw');
        }
        $this->AddPage($this->CurOrientation,$this->CurPageSize,$this->CurRotation);
        $this->x = $x;
        if($ws>0) {
            $this->ws = $ws;
            $this->_out(sprintf('%.3F Tw',$ws*$k));
        }
    }
    if($w==0)
        $w = $this->w-$this->rMargin-$this->x;
    $s = '';
    if($fill || $border==1) {
        if($fill) {
            $op = ($border==1)?'B':'f';
        }
        else
            $op = 'S';
        $s = sprintf('%.2F %.2F %.2F %.2F re %s ',$this->x*$k,($this->h-$this->y)*$k,$w*$k,-$h*$k,$op);
    }
    if(is_string($border)) {
        $x = $this->x;
        $y = $this->y;
        if(strpos($border,'L')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',$x*$k,($this->h-$y)*$k,$x*$k,($this->h-($y+$h))*$k);
        if(strpos($border,'T')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',$x*$k,($this->h-$y)*$k,($x+$w)*$k,($this->h-$y)*$k);
        if(strpos($border,'R')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',($x+$w)*$k,($this->h-$y)*$k,($x+$w)*$k,($this->h-($y+$h))*$k);
        if(strpos($border,'B')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',$x*$k,($this->h-($y+$h))*$k,($x+$w)*$k,($this->h-($y+$h))*$k);
    }
    if($txt!='') {
        if(!isset($this->CurrentFont))
            $this->Error('No font has been set');
        $f = $this->CurrentFont;
        if($f['type']=='core') {
            if($align=='R')
                $align = 'right';
            else
                $align = 'left';
            $txt = str_replace(' ',' ',$txt);
        }
        else
            $align = 'L';
        $bc = $this->TextColor;
        if(isset($f['color']))
            $this->SetTextColorArray($f['color']);
        $this->DoCell($w,$h,$txt,$align,$link);
        $this->SetTextColorArray($bc);
    }
    $this->lasth = $h;
    if($ln>0) {
        // Go to next line
        $this->y += $h;
        if($ln==1)
            $this->x = $this->lMargin;
    }
    else
        $this->x += $w;
    $this->_out($s);
}

function DoCell($w, $h, $txt, $align, $link) {
    $this->_out(sprintf('BT %.2F %.2F Td (%.2F %.2F %.2F %.2F %.2F cm %.2F %.2F %.2F %.2F re f BT /F%d %.2F Tf %d Ts %s %.2F Tw %.2F %.2F %.2F %.2F %.2F %.2F re f BT %s ET',
        $this->x*$this->k, ($this->h-$this->y)*$this->k, $this->x*$this->k, ($this->h-$this->y)*$this->k, $w*$this->k, -$h*$this->k,
        $this->CurrentFont['i'], $this->FontSizePt, $align=='R'?1:0, $this->ws, $this->x*$this->k, ($this->h-$this->y)*$this->k,
        $txt, $this->x*$this->k, ($this->h-$this->y)*$this->k));
}

function Ln($h=null) {
    // Line feed; default value is the last cell height
    $this->x = $this->lMargin;
    if($h===null)
        $this->y += $this->lasth;
    else
        $this->y += $h;
}

function Output($dest='', $name='', $link='') {
    // Output PDF to some destination
    if($this->state<3)
        $this->Close();
    if(in_array($dest,array('F','D','I')))
        $dest = strtoupper($dest);
    else if($dest=='')
        $dest = 'I';
    else
        $this->Error('Incorrect output destination: '.$dest);
    switch($dest) {
        case 'F':
            $this->_checkoutputfile($name);
            if(!file_put_contents($name,$this->buffer))
                $this->Error('Unable to create output file: '.$name);
            break;
        case 'D':
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="'.($name==''?'doc.pdf':$name).'"');
            header('Content-Length: '.strlen($this->buffer));
            echo $this->buffer;
            break;
        case 'I':
            header('Content-Type: application/pdf');
            header('Content-Length: '.strlen($this->buffer));
            echo $this->buffer;
            break;
        case 'S':
            return $this->buffer;
        default:
            $this->Error('Incorrect output destination: '.$dest);
    }
    return '';
}

function Close() {
    // Terminate document
    if($this->state==3)
        return;
    if($this->page==0)
        $this->AddPage();
    // Page footer
    $this->InFooter = true;
    $this->Footer();
    $this->InFooter = false;
    // Close page
    $this->_endpage();
    // Close document
    $this->_enddoc();
}

function _dochecks() {
    // Check availability of %F
    if(defined('PHP_VERSION')) {
        $version = PHP_VERSION;
        $v = explode('.',$version);
        if($v[0]<5 || ($v[0]==5 && $v[1]<3))
            $this->Error('PHP 5.3 or newer is required.');
    }
}

function _getpagesize($size) {
    if(is_string($size)) {
        $size = strtolower($size);
        if(!isset($this->StdPageSizes[$size]))
            $this->Error('Unknown page size: '.$size);
        $a = $this->StdPageSizes[$size];
        return array($a[0]/$this->k, $a[1]/$this->k);
    }
    else {
        if(count($size)==2)
            return array($size[0]/$this->k, $size[1]/$this->k);
        else
            $this->Error('Invalid page size array.');
    }
}

function _endpage() {
    // End of page
    if($this->NewPageGroup) {
        $this->PageGroups[$this->PageGroupPtrs[count($this->PageGroupPtrs)-1]]++;
        $this->NewPageGroup = false;
    }
    $this->_out('ET');
}

function _enddoc() {
    // End of document
    $this->_putheader();
    $this->_putpages();
    $this->_putresources();
    $this->_putinfo();
    $this->_putcatalog();
    // Cross refs
    $o = strlen($this->buffer);
    $this->_out('xref');
    $this->_out('0 '.($this->n+1));
    $this->_out('0000000000 65535 f ');
    for($i=1;$i<=$this->n;$i++)
        $this->_out(sprintf('%010d 00000 n ',$this->offsets[$i]));
    $this->_out('trailer');
    $this->_out('<< /Size '.($this->n+1).' /Root '.$this->n.' 0 R /Info '.($this->n-1).' 0 R >>');
    $this->_out('startxref');
    $this->_out($o);
    $this->_out('%%EOF');
    $this->state = 3;
}

function _putheader() {
    $this->_out('%PDF-'.$this->PDFVersion);
}

function _putpages() {
    $nb = $this->page;
    $this->offsets[1] = strlen($this->buffer);
    $this->_out('1 0 obj');
    $this->_out('<</Type /Pages');
    $kids = '';
    for($i=1;$i<=$nb;$i++)
        $kids .= $this->pages[$i].' 0 R ';
    $this->_out('/Kids ['.$kids.']');
    $this->_out('/Count '.$nb);
    $this->_out('>>');
    $this->_out('endobj');
}

function _putresources() {
    $this->_out('<<');
    $this->_putfonts();
    $this->_out('/ProcSet [/PDF /Text /ImageB /ImageC /ImageI]');
    $this->_out('>>');
    $this->_out('endobj');
}

function _putinfo() {
    $this->offsets[$this->n] = strlen($this->buffer);
    $this->_out($this->n.' 0 obj');
    $this->_out('<< /Producer (FPDF '.FPDF_VERSION.') >>');
    $this->_out('endobj');
}

function _putcatalog() {
    $this->offsets[$this->n+1] = strlen($this->buffer);
    $this->_out($this->n.' 1 0 R');
    $this->_out('endobj');
}

function _putfonts() {
    $nf = $this->n;
    foreach($this->diffs as $diff) {
        // Encodings
        $this->_newobj();
        $this->_out('<< /Type /Encoding /BaseEncoding /WinAnsiEncoding /Differences ['.$diff.'] >>');
        $this->_out('endobj');
        $this->n++;
    }
    $m = sizeof($this->fonts);
    for($i=1;$i<=$m;$i++) {
        $font = $this->fonts[$i];
        if(isset($font['unicode'])) {
            // Non-core font
            $this->_newobj();
            $this->_out('<</BaseFont /'.$font['name'].' /Type /Font');
            if($font['type']=='Type1')
                $this->_out('/Subtype /Type1');
            else if($font['type']=='TrueTypeUnicode')
                $this->_out('/Subtype /TrueType');
            else
                $this->_out('/Subtype /CIDFontType2');
            if(!empty($font['tounicode']))
                $this->_out('/ToUnicode '.$font['tounicode'].' 0 R');
            $this->_out('/Encoding /'.$this->encodings[$font['enc']].' >>');
            $this->_out('endobj');
        }
    }
}

function _out($s) {
    if($this->state==2)
        $this->pages[$this->page] .= $s."\n";
    else
        $this->buffer .= $s."\n";
}

function Error($msg) {
    throw new Exception('FPDF error: '.$msg);
}

function _newobj() {
    // Begin a new object
    $this->n++;
    $this->offsets[$this->n] = strlen($this->buffer);
    $this->_out($this->n.' 0 obj');
}

function SetTextColor($r, $g=null, $b=null) {
    // Set color for text
    if(($r==0 && $g==0 && $b==0) || $g===null)
        $this->TextColor = sprintf('%.3F g',$r/255);
    else
        $this->TextColor = sprintf('%.3F %.3F %.3F rg',$r/255,$g/255,$b/255);
    $this->ColorFlag = ($this->FillColor!=$this->TextColor);
}

function SetDrawColor($r, $g=null, $b=null) {
    // Set color for stroke
    if(($r==0 && $g==0 && $b==0) || $g===null)
        $this->DrawColor = sprintf('%.3F G',$r/255);
    else
        $this->DrawColor = sprintf('%.3F %.3F %.3F RG',$r/255,$g/255,$b/255);
}

function SetFillColor($r, $g=null, $b=null) {
    // Set color for fill
    if(($r==0 && $g==0 && $b==0) || $g===null)
        $this->FillColor = sprintf('%.3F g',$r/255);
    else
        $this->FillColor = sprintf('%.3F %.3F %.3F rg',$r/255,$g/255,$b/255);
    $this->ColorFlag = ($this->FillColor!=$this->TextColor);
}

function SetXY($x, $y) {
    // Set current position
    $this->x = $x;
    $this->y = $y;
}

// Simple table cell for reports
function TableHeader($header) {
    $this->SetFont('Arial','B',12);
    $this->SetXY($this->lMargin, $this->GetY());
    $this->Cell(0, 8, $header, 1, 0, 'C');
    $this->Ln(8);
}

function Row($data) {
    $this->SetFont('Arial','',10);
    foreach ($data as $col) {
        $this->Cell(40, 6, $col, 1, 0, 'L');
    }
    $this->Ln();
}
}

// Usage for reports:
// $pdf = new FPDF();
// $pdf->AddPage();
// $pdf->TableHeader('Report Title');
// foreach($rows as $row) $pdf->Row($row);
// $pdf->Output('report.pdf','D');
?>

