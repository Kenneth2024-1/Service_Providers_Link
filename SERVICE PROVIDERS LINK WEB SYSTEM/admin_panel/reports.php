<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

// Ensure only admin can access this page (auth.php should handle this, but double-check)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

/**
 * Export data as CSV and exit.
 *
 * @param array $data       Array of associative arrays to export.
 * @param array $headers    CSV column headers.
 * @param string $filename  Output file name.
 */
function exportToCSV($data, $headers, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}



function exportToPDF($title, $headers, $rows, $filename) {
    $date = date('Y-m-d');
    $textLines = [];
    $textLines[] = "$title";
    $textLines[] = "Generated: $date";
    $textLines[] = str_repeat('-', 90);
    $textLines[] = implode(' | ', $headers);
    $textLines[] = str_repeat('-', 90);

    foreach ($rows as $row) {
        $textLines[] = implode(' | ', array_map('strval', $row));
    }

    $stream = "BT\n/F1 18 Tf\n40 760 Td\n(" . pdfEscape($title) . ") Tj\nET\n";
    $stream .= "BT\n/F1 10 Tf\n40 740 Td\n(" . pdfEscape("Generated: $date") . ") Tj\nET\n";
    $y = 720;

    foreach ($textLines as $index => $line) {
        if ($index < 2) {
            continue;
        }
        if ($y < 60) {
            break;
        }
        $stream .= "BT\n/F1 10 Tf\n40 $y Td\n(" . pdfEscape($line) . ") Tj\nET\n";
        $y -= 14;
    }

    $pdf = "%PDF-1.4\n";
    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
    $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

    $offsets = [];
    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object;
    }

    $xref = "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $xref .= sprintf('%010d 00000 n \n', $offset);
    }

    $pdf .= $xref;
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . strlen($pdf) . "\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $pdf;
    exit;
}

// Handle CSV and PDF exports
if (isset($_GET['export']) || isset($_GET['pdf'])) {
    $type = isset($_GET['export']) ? $_GET['export'] : $_GET['pdf'];
    $allowedTypes = ['categories', 'bookings', 'providers', 'users', 'services'];

    if (!in_array($type, $allowedTypes)) {
        die('Invalid export type');
    }

    $isPDF = isset($_GET['pdf']);

    try {
        switch ($type) {
            case 'categories':
                $stmt = $pdo->query("
                    SELECT c.category_name, COUNT(j.id) AS job_count
                    FROM categories c
                    LEFT JOIN jobs j ON c.id = j.category_id
                    GROUP BY c.id
                ");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($isPDF) {
                    require_once 'export_fpdf.php';
                    exportWithFPDF('Jobs per Category Report', ['Category', 'Job Count'], $data, 'jobs_per_category.pdf');
                }
                exportToCSV($data, ['Category', 'Job Count'], 'jobs_per_category.csv');
                break;

            case 'bookings':
                $stmt = $pdo->query("
                    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
                    FROM bookings
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY month
                    ORDER BY month
                ");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($isPDF) {
                    require_once 'export_fpdf.php';
                    exportWithFPDF('Monthly Bookings Report', ['Month', 'Total Bookings'], $data, 'monthly_bookings.pdf');
                }
                exportToCSV($data, ['Month', 'Total Bookings'], 'monthly_bookings.csv');
                break;

            case 'providers':
                $stmt = $pdo->query("
                    SELECT u.full_name, COUNT(b.id) AS booking_count
                    FROM users u
                    JOIN providers p ON u.id = p.user_id
                    LEFT JOIN bookings b ON p.user_id = b.provider_id
                    GROUP BY u.id
                    ORDER BY booking_count DESC
                    LIMIT 10
                ");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($isPDF) {
                    require_once 'export_fpdf.php';
                    exportWithFPDF('Top Providers Report', ['Provider Name', 'Booking Count'], $data, 'top_providers.pdf');
                }
                exportToCSV($data, ['Provider Name', 'Booking Count'], 'top_providers.csv');
                break;

            case 'services':
                $stmt = $pdo->query("
                    SELECT p.profession AS service, u.full_name AS provider_name, COUNT(b.id) AS booking_count
                    FROM providers p
                    JOIN users u ON p.user_id = u.id
                    LEFT JOIN bookings b ON p.user_id = b.provider_id AND b.status = 'completed'
                    GROUP BY p.user_id, p.profession, u.full_name
                    ORDER BY booking_count DESC
                ");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($isPDF) {
                    require_once 'export_fpdf.php';
                    exportWithFPDF('Service Booking Performance', ['Service', 'Provider Name', 'Completed Bookings'], $data, 'service_report.pdf');
                }
                exportToCSV($data, ['Service', 'Provider Name', 'Completed Bookings'], 'service_report.csv');
                break;

            case 'users':
                $stmt = $pdo->query("
                    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
                    FROM users
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY month
                    ORDER BY month
                ");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($isPDF) {
                    require_once 'export_fpdf.php';
                    exportWithFPDF('User Registrations', ['Month', 'Total Registrations'], $data, 'user_registrations.pdf');
                }
                exportToCSV($data, ['Month', 'Total Registrations'], 'user_registrations.csv');
                break;
        }
    } catch (PDOException $e) {
        // Log error and show generic message
        error_log("Export error: " . $e->getMessage());
        die('An error occurred while exporting data.');
    }
}

// Fetch data for charts
try {
    // Jobs per category
    $stmt = $pdo->query("
        SELECT c.category_name, COUNT(j.id) AS job_count
        FROM categories c
        LEFT JOIN jobs j ON c.id = j.category_id
        GROUP BY c.id
    ");
    $categoryData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly bookings
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
        FROM bookings
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month
    ");
    $monthlyBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Top providers by bookings
    $stmt = $pdo->query("
        SELECT u.full_name, COUNT(b.id) AS booking_count
        FROM users u
        JOIN providers p ON u.id = p.user_id
        LEFT JOIN bookings b ON p.user_id = b.provider_id
        GROUP BY u.id
        ORDER BY booking_count DESC
        LIMIT 10
    ");
    $topProviders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // User registrations by month
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
        FROM users
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month
    ");
    $userRegistrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Report data fetch error: " . $e->getMessage());
    die('Unable to load reports. Please try again later.');
}

include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
/* Main content adjustment for admin panel */
.main-content {
    margin-left: 280px;
    padding-top: 2rem;
}

@media (max-width: 991.98px) {
    .main-content {
        margin-left: 0 !important;
        padding-top: 1rem;
    }
}
</style>

<div class="main-content">
    <div class="container-fluid">
        <h2>Admin Reports</h2>

            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="card shadow-sm p-3">
                        <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                            <div>
                                <h5 class="mb-2">Export Reports</h5>
                                <p class="text-muted mb-0">Download your selected report in CSV or PDF format.</p>
                            </div>
                            <div class="d-flex flex-wrap gap-2 reports-buttons">
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?export=categories" class="btn btn-outline-primary btn-sm w-100 w-md-auto">Jobs per Category (CSV)</a>
                                <a href="<?= BASE_URL ?>admin_panel/print-report.php?type=categories" class="btn btn-primary btn-sm w-100 w-md-auto">Print PDF</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?export=bookings" class="btn btn-outline-primary btn-sm w-100 w-md-auto">Monthly Bookings (CSV)</a>
                                <a href="<?= BASE_URL ?>admin_panel/print-report.php?type=bookings" class="btn btn-primary btn-sm w-100 w-md-auto">Print PDF</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?export=providers" class="btn btn-outline-primary btn-sm w-100 w-md-auto">Top Providers (CSV)</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?pdf=providers" class="btn btn-primary btn-sm w-100 w-md-auto">Download PDF</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?export=services" class="btn btn-outline-primary btn-sm w-100 w-md-auto">Service Report (CSV)</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?pdf=services" class="btn btn-primary btn-sm w-100 w-md-auto">Download PDF</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?export=users" class="btn btn-outline-primary btn-sm w-100 w-md-auto">User Reg. (CSV)</a>
                                <a href="<?= BASE_URL ?>admin_panel/reports.php?pdf=users" class="btn btn-primary btn-sm w-100 w-md-auto">Download PDF</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                        <div>
                            <h5 class="mb-2">View Options</h5>
                            <p class="text-muted mb-0">Switch between chart and table report views.</p>
                        </div>
                        <div class="btn-group" role="group" aria-label="Report view toggle">
                            <button type="button" id="showChartsBtn" class="btn btn-outline-primary active">Charts</button>
                            <button type="button" id="showTablesBtn" class="btn btn-outline-secondary">Tables</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-uppercase text-muted">Category Reports</h6>
                            <h3 class="mt-3 mb-0"><?= count($categoryData) ?></h3>
                            <p class="mb-0 small text-muted">categories included</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-uppercase text-muted">Booking Months</h6>
                            <h3 class="mt-3 mb-0"><?= count($monthlyBookings) ?></h3>
                            <p class="mb-0 small text-muted">months included</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-uppercase text-muted">Top Providers</h6>
                            <h3 class="mt-3 mb-0"><?= count($topProviders) ?></h3>
                            <p class="mb-0 small text-muted">providers listed</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-uppercase text-muted">User Trends</h6>
                            <h3 class="mt-3 mb-0"><?= count($userRegistrations) ?></h3>
                            <p class="mb-0 small text-muted">registration months</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row d-none" id="charts-container">
                <div class="col-md-6">
                    <h5>Jobs per Category</h5>
                    <canvas id="categoryChart"></canvas>
                </div>

                <div class="col-md-6">
                    <h5>Monthly Bookings</h5>
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>

            <div class="row mt-4 d-none" id="charts-container-2">
                <div class="col-md-6">
                    <h5>Top Providers by Bookings</h5>
                    <canvas id="providersChart"></canvas>
                </div>

                <div class="col-md-6">
                    <h5>User Registrations</h5>
                    <canvas id="usersChart"></canvas>
                </div>
            </div>

            <div class="row d-none" id="tables-container">
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5>Jobs per Category</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Jobs</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categoryData as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['category_name']) ?></td>
                                                <td><?= (int) $row['job_count'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5>Monthly Bookings</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($monthlyBookings as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['month']) ?></td>
                                                <td><?= (int) $row['total'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5>Top Providers</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Provider</th>
                                            <th>Bookings</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($topProviders as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                                                <td><?= (int) $row['booking_count'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5>User Registrations</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Registrations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($userRegistrations as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['month']) ?></td>
                                                <td><?= (int) $row['total'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Chart data passed from PHP
    const categoryLabels = <?= json_encode(array_column($categoryData, 'category_name')) ?>;
    const categoryCounts = <?= json_encode(array_column($categoryData, 'job_count')) ?>;
    const monthlyLabels = <?= json_encode(array_column($monthlyBookings, 'month')) ?>;
    const monthlyCounts = <?= json_encode(array_column($monthlyBookings, 'total')) ?>;
    const providerLabels = <?= json_encode(array_column($topProviders, 'full_name')) ?>;
    const providerCounts = <?= json_encode(array_column($topProviders, 'booking_count')) ?>;
    const userLabels = <?= json_encode(array_column($userRegistrations, 'month')) ?>;
    const userCounts = <?= json_encode(array_column($userRegistrations, 'total')) ?>;

    // Create charts
    new Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: categoryLabels,
            datasets: [{
                label: 'Jobs',
                data: categoryCounts,
                backgroundColor: 'rgba(54,162,235,0.5)'
            }]
        }
    });

    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'Bookings',
                data: monthlyCounts,
                borderColor: 'rgba(255,99,132,1)',
                fill: false
            }]
        }
    });

    new Chart(document.getElementById('providersChart'), {
        type: 'bar',
        data: {
            labels: providerLabels,
            datasets: [{
                label: 'Bookings',
                data: providerCounts,
                backgroundColor: 'rgba(75,192,192,0.5)'
            }]
        }
    });

    new Chart(document.getElementById('usersChart'), {
        type: 'line',
        data: {
            labels: userLabels,
            datasets: [{
                label: 'Registrations',
                data: userCounts,
                borderColor: 'rgba(153,102,255,1)',
                fill: false
            }]
        }
    });

    const showChartsBtn = document.getElementById('showChartsBtn');
    const showTablesBtn = document.getElementById('showTablesBtn');
    const chartsContainer = document.getElementById('charts-container');
    const chartsContainer2 = document.getElementById('charts-container-2');
    const tablesContainer = document.getElementById('tables-container');

    function showCharts() {
        chartsContainer.classList.remove('d-none');
        chartsContainer2.classList.remove('d-none');
        tablesContainer.classList.add('d-none');
        showChartsBtn.classList.add('active', 'btn-outline-primary');
        showChartsBtn.classList.remove('btn-outline-secondary');
        showTablesBtn.classList.remove('active', 'btn-primary');
        showTablesBtn.classList.add('btn-outline-secondary');
    }

    function showTables() {
        chartsContainer.classList.add('d-none');
        chartsContainer2.classList.add('d-none');
        tablesContainer.classList.remove('d-none');
        showTablesBtn.classList.add('active', 'btn-primary');
        showTablesBtn.classList.remove('btn-outline-secondary');
        showChartsBtn.classList.remove('active', 'btn-outline-primary');
        showChartsBtn.classList.add('btn-outline-secondary');
    }

    // Default: Show charts
    showCharts();

    showChartsBtn.addEventListener('click', showCharts);
    showTablesBtn.addEventListener('click', showTables);
</script>

<?php include '../Includes/footer.php'; ?>