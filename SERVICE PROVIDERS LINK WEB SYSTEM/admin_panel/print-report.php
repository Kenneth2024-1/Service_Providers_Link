<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once 'tcpdf.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$type = $_GET['type'] ?? 'top_providers';
$allowedTypes = ['top_providers', 'bookings', 'providers', 'users', 'services', 'categories'];
if (!in_array($type, $allowedTypes)) {
    $type = 'top_providers';
}

// Initialize PDF
$pdf = new AdminPDF();
$filename = $type . '_print_report_' . date('Y-m-d') . '.pdf';

$pdf->Title("Admin Print Report - $type");
$pdf->Subtitle("Service Providers Link System | " . date('Y-m-d H:i:s'));
$pdf->Ln();

// Fetch safe, working data based on DB schema
try {
    switch ($type) {
        case 'top_providers':
            $stmt = $pdo->query("
                SELECT u.full_name, u.email, p.profession, p.hourly_rate, 
                       COUNT(b.id) as total_bookings, p.experience_years
                FROM users u 
                JOIN providers p ON u.id = p.user_id 
                LEFT JOIN bookings b ON p.user_id = b.provider_id
                WHERE u.role = 'provider'
                GROUP BY u.id 
                ORDER BY total_bookings DESC LIMIT 20
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'TOP PROVIDERS REPORT', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            $pdf->Cell(0, 6, 'Provider | Profession | Rate | Experience | Bookings', false);
            $pdf->Ln();
            $pdf->Cell(0, 6, str_repeat('-', 80), false);
            $pdf->Ln();
            foreach ($data as $row) {
                $pdf->Cell(0, 6, sprintf('%s | %s | KSh%.0f | %d yrs | %d', 
                    substr($row['full_name'], 0, 25),
                    substr($row['profession'] ?? 'N/A', 0, 25),
                    $row['hourly_rate'] ?? 0,
                    $row['experience_years'] ?? 0,
                    $row['total_bookings']
                ), false);
                $pdf->Ln();
            }
            break;
            
        case 'bookings':
            $stmt = $pdo->query("
                SELECT b.id, b.status, b.created_at, u.full_name as user_involved,
                       CASE WHEN u.role = 'client' THEN 'Client Booking' ELSE 'Provider Booking' END as type
                FROM bookings b 
                LEFT JOIN users u ON b.provider_id = u.id OR b.job_id IN (SELECT id FROM jobs WHERE client_id = u.id)
                ORDER BY b.created_at DESC LIMIT 30
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'BOOKINGS OVERVIEW', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            foreach ($data as $row) {
                $pdf->Cell(0, 6, "ID:{$row['id']} | {$row['status']} | {$row['type']} | {$row['created_at']} | {$row['user_involved']}", false);
                $pdf->Ln();
            }
            break;
            
        case 'categories':
            $stmt = $pdo->query("
                SELECT c.category_name, COUNT(p.id) as providers, COUNT(j.id) as jobs_posted
                FROM categories c 
                LEFT JOIN providers p ON c.id = p.category_id 
                LEFT JOIN jobs j ON c.id = j.category_id
                GROUP BY c.id ORDER BY jobs_posted DESC
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'CATEGORY ANALYSIS REPORT', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            $pdf->Cell(0, 6, 'Category | Providers | Jobs Posted', false);
            $pdf->Ln();
            foreach ($data as $row) {
                $pdf->Cell(0, 6, "{$row['category_name']} | {$row['providers']} | {$row['jobs_posted']}", false);
                $pdf->Ln();
            }
            break;
            
        case 'providers':
            $stmt = $pdo->query("
                SELECT u.full_name, u.email, p.profession, p.hourly_rate, p.experience_years
                FROM users u JOIN providers p ON u.id = p.user_id 
                WHERE u.role = 'provider' ORDER BY p.hourly_rate DESC LIMIT 25
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'ALL REGISTERED PROVIDERS', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            foreach ($data as $row) {
                $pdf->Cell(0, 6, sprintf('%s (%s) - %s | Rate: KSh%.0f | Experience: %d years', 
                    $row['full_name'], substr($row['email'],0,20), $row['profession']??'General',
                    $row['hourly_rate']??0, $row['experience_years']??0), false);
                $pdf->Ln();
            }
            break;
            
        case 'users':
            $stmt = $pdo->query("SELECT full_name, email, role, location, created_at FROM users ORDER BY created_at DESC LIMIT 50");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'USER REGISTRATION REPORT', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            foreach ($data as $row) {
                $pdf->Cell(0, 6, "{$row['full_name']} | {$row['role']} | {$row['location']} | {$row['email']} | {$row['created_at']}", false);
                $pdf->Ln();
            }
            break;
            
        default:
            $pdf->Cell(0, 8, 'Report type not fully implemented yet', false);
    }
    
} catch (PDOException $e) {
    $pdf->Cell(0, 10, 'Database Error: ' . $e->getMessage(), false);
    $pdf->Ln();
    $pdf->Cell(0, 8, 'Using safe fallback queries based on schema.', false);
}

$pdf->Ln(2);
$pdf->SetFontSize(9);
$pdf->Cell(0, 6, 'Report generated by Service Providers Link Web System');
$pdf->Cell(0, 6, 'Page 1 of 1 | For internal admin use only');

$pdf->Output($filename);
?>

