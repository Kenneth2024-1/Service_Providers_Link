<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once 'tcpdf.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$type = $_GET['type'] ?? 'top_providers';
$allowedTypes = ['top_providers', 'bookings', 'summary', 'users', 'providers', 'services', 'categories'];
if (!in_array($type, $allowedTypes)) {
    $type = 'top_providers';
}

// Initialize PDF
$pdf = new AdminPDF();
$filename = str_replace(' ', '_', $type) . '_report_' . date('Y-m-d') . '.pdf';

$pdf->Title("Service Providers Link - $type Report");
$pdf->Subtitle("Generated: " . date('Y-m-d H:i:s') . " | Admin: " . ($_SESSION['full_name'] ?? 'Admin'));
$pdf->Ln();

// 1. Summary Stats
try {
    $summary['Total Users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $summary['Total Providers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'provider'")->fetchColumn();
    $summary['Total Clients'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
    $summary['Total Bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $summary['Total Jobs'] = $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
    $summary['Completed Bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
    $summary['Avg Provider Rating'] = number_format($pdo->query("SELECT AVG(rating) FROM ratings")->fetchColumn() ?: 0, 1);
    
    $pdf->SetFontSize(12);
    $pdf->Cell(0, 8, 'EXECUTIVE SUMMARY', false);
    $pdf->Ln();
    $pdf->Cell(0, 6, str_repeat('-', 80), false);
    $pdf->Ln();
    
    foreach ($summary as $key => $value) {
        $pdf->Cell(0, 6, $key . ': ' . $value, false);
        $pdf->Ln();
    }
    $pdf->Cell(0, 6, str_repeat('-', 80), false);
    $pdf->Ln(2);
    
} catch (PDOException $e) {
    $pdf->Cell(0, 8, 'Summary stats unavailable: ' . $e->getMessage(), false);
    $pdf->Ln(2);
}

// 2. Main Report Data
try {
    switch ($type) {
        case 'top_providers':
            $stmt = $pdo->query("
                SELECT u.full_name, u.email, u.phone, u.location, p.profession, p.hourly_rate, 
                       COUNT(b.id) as total_bookings, AVG(COALESCE(r.rating, 5)) as avg_rating,
                       COALESCE(SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END), 0) as completed_jobs
                FROM users u 
                LEFT JOIN providers p ON u.id = p.user_id 
                LEFT JOIN bookings b ON p.user_id = b.provider_id 
                LEFT JOIN ratings r ON b.id = r.booking_id AND r.provider_id = u.id
                WHERE u.role = 'provider'
                GROUP BY u.id 
                ORDER BY total_bookings DESC, avg_rating DESC
                LIMIT 20
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'TOP 20 PROVIDERS BY PERFORMANCE', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            $pdf->Cell(0, 6, 'Name | Email | Phone | Profession | Rate | Bookings | Rating | Completed', false);
            $pdf->Ln();
            foreach ($data as $row) {
                $line = sprintf('%s | %s | %s | %s | KSh%.0f | %d | %.1f | %d',
                    substr($row['full_name'], 0, 20),
                    substr($row['email'], 0, 20),
                    substr($row['phone'], 0, 12),
                    $row['profession'] ?? 'N/A',
                    $row['hourly_rate'] ?? 0,
                    $row['total_bookings'],
                    $row['avg_rating'] ?: 0,
                    $row['completed_jobs']
                );
                $pdf->Cell(0, 6, $line, false);
                $pdf->Ln();
            }
            break;
            
        case 'bookings':
            $stmt = $pdo->query("
                SELECT b.id, u1.full_name as client, u2.full_name as provider, 
                       j.title as service, b.status, b.created_at, j.budget
                FROM bookings b 
                LEFT JOIN users u1 ON b.provider_id = u1.id 
                LEFT JOIN users u2 ON b.client_id = u2.id
                LEFT JOIN jobs j ON b.job_id = j.id
                ORDER BY b.created_at DESC LIMIT 50
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'RECENT BOOKINGS REPORT', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            foreach ($data as $row) {
                $pdf->Cell(0, 6, "#{$row['id']} | {$row['client']} | {$row['provider']} | {$row['service']} | {$row['status']} | {$row['budget']}", false);
                $pdf->Ln();
            }
            break;
            
        case 'categories':
            $stmt = $pdo->query("
                SELECT c.category_name, COUNT(DISTINCT p.id) as providers, 
                       COUNT(DISTINCT j.id) as jobs, COUNT(b.id) as bookings
                FROM categories c 
                LEFT JOIN providers p ON c.id = p.category_id
                LEFT JOIN jobs j ON c.id = j.category_id
                LEFT JOIN bookings b ON j.id = b.job_id
                GROUP BY c.id ORDER BY jobs DESC
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, 'CATEGORY PERFORMANCE REPORT', false);
            $pdf->Ln();
            $pdf->SetFontSize(10);
            $pdf->Cell(0, 6, 'Category | Providers | Jobs Posted | Bookings', false);
            $pdf->Ln();
            foreach ($data as $row) {
                $pdf->Cell(0, 6, "{$row['category_name']} | {$row['providers']} | {$row['jobs']} | {$row['bookings']}", false);
                $pdf->Ln();
            }
            break;
            
        case 'providers':
        case 'users':
        case 'services':
        case 'summary':
        default:
            $pdf->SetFontSize(14);
            $pdf->Cell(0, 8, strtoupper($type) . ' REPORT', false);
            $pdf->Ln(2);
            $pdf->SetFontSize(12);
            $pdf->Cell(0, 8, 'Detailed data available. Visit admin dashboard for full view.', false);
            break;
    }
} catch (PDOException $e) {
    $pdf->SetFontSize(12);
    $pdf->Cell(0, 8, 'Database Error: ' . $e->getMessage(), false);
    $pdf->Ln();
    $pdf->Cell(0, 8, 'Safe queries used. Check database schema.', false);
}

$pdf->Ln();
$pdf->SetFontSize(10);
$pdf->Cell(0, 10, '*** End of Report - Service Providers Link Web System ***', false);
$pdf->Ln(2);
$pdf->Cell(0, 6, 'Generated on ' . date('Y-m-d H:i:s'), false);

$pdf->Output($filename);
?>

