<?php
/**
 * TEST SCRIPT: Advanced Recommendation Engine Validator
 * File: test_recommendations.php
 * Purpose: Validate and test the AI recommendation engine
 * 
 * USAGE: 
 *   1. Place in root directory
 *   2. Access via browser: http://localhost/test_recommendations.php
 *   3. Or run CLI: php test_recommendations.php
 */

require_once 'config.php';
require_once 'auth.php';

// Allow test access (normally would check session)
$test_mode = true;
$errors = [];
$warnings = [];
$successes = [];

// ============ VALIDATION TESTS ============

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║  Advanced Recommendation Engine - Validation Report            ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

// TEST 1: Database Connection
echo "[TEST 1] Database Connection\n";
try {
    $test_query = $pdo->query("SELECT 1");
    $successes[] = "✅ Database connection successful";
} catch (Exception $e) {
    $errors[] = "❌ Database connection failed: " . $e->getMessage();
}

// TEST 2: Required Tables Exist
echo "[TEST 2] Database Tables\n";
$required_tables = ['users', 'providers', 'jobs', 'bookings', 'categories', 'ratings'];
foreach ($required_tables as $table) {
    try {
        $check = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $check->fetchColumn();
        $successes[] = "✅ Table '$table' exists ($count rows)";
    } catch (Exception $e) {
        $errors[] = "❌ Table '$table' missing or error: " . $e->getMessage();
    }
}

// TEST 3: Validate API File Syntax
echo "[TEST 3] API File Syntax\n";
$api_file = 'api/get-recommendations.php';
if (file_exists($api_file)) {
    $php_output = shell_exec("php -l " . escapeshellarg($api_file) . " 2>&1");
    if (strpos($php_output, 'No syntax errors') !== false) {
        $successes[] = "✅ API file syntax is valid";
    } else {
        $errors[] = "❌ API file syntax error: $php_output";
    }
} else {
    $errors[] = "❌ API file not found: $api_file";
}

// TEST 4: Validate Frontend File Syntax
echo "[TEST 4] Frontend File Syntax\n";
$frontend_file = 'client/browser_providers.php';
if (file_exists($frontend_file)) {
    $php_output = shell_exec("php -l " . escapeshellarg($frontend_file) . " 2>&1");
    if (strpos($php_output, 'No syntax errors') !== false) {
        $successes[] = "✅ Frontend file syntax is valid";
    } else {
        $errors[] = "❌ Frontend file syntax error: $php_output";
    }
} else {
    $errors[] = "❌ Frontend file not found: $frontend_file";
}

// TEST 5: Provider Data Quality
echo "[TEST 5] Provider Data Quality\n";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'provider'");
    $provider_count = $stmt->fetchColumn();
    if ($provider_count > 0) {
        $successes[] = "✅ Found $provider_count providers in system";
        
        // Check provider completion
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN experience_years IS NULL OR experience_years = 0 THEN 1 ELSE 0 END) as missing_exp,
            SUM(CASE WHEN hourly_rate IS NULL OR hourly_rate = 0 THEN 1 ELSE 0 END) as missing_rate
            FROM providers");
        $quality = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($quality['missing_exp'] > 0 || $quality['missing_rate'] > 0) {
            $warnings[] = "⚠️  Provider data gaps: {$quality['missing_exp']} missing experience, {$quality['missing_rate']} missing rates";
        } else {
            $successes[] = "✅ All providers have complete data";
        }
    } else {
        $warnings[] = "⚠️  No providers in system (use seed data for testing)";
    }
} catch (Exception $e) {
    $errors[] = "❌ Provider verification error: " . $e->getMessage();
}

// TEST 6: Client Data
echo "[TEST 6] Client Data\n";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'");
    $client_count = $stmt->fetchColumn();
    if ($client_count > 0) {
        $successes[] = "✅ Found $client_count clients in system";
    } else {
        $warnings[] = "⚠️  No clients in system";
    }
} catch (Exception $e) {
    $errors[] = "❌ Client verification error: " . $e->getMessage();
}

// TEST 7: Booking History
echo "[TEST 7] Booking History\n";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    $booking_count = $stmt->fetchColumn();
    if ($booking_count > 0) {
        $successes[] = "✅ Found $booking_count bookings for scoring";
        
        // Check booking distribution
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
        $statuses = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $status_str = implode(", ", array_map(fn($s, $c) => "$s: $c", array_keys($statuses), array_values($statuses)));
        $successes[] = "✅ Booking status distribution: $status_str";
    } else {
        $warnings[] = "⚠️  No bookings found (testing will use default recommendations)";
    }
} catch (Exception $e) {
    $errors[] = "❌ Booking verification error: " . $e->getMessage();
}

// TEST 8: Ratings Data
echo "[TEST 8] Ratings Data\n";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM ratings");
    $rating_count = $stmt->fetchColumn();
    if ($rating_count > 0) {
        $successes[] = "✅ Found $rating_count ratings for scoring";
        
        // Check rating statistics
        $stmt = $pdo->query("SELECT AVG(rating) as avg_rating, MIN(rating) as min, MAX(rating) as max FROM ratings");
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        $successes[] = "✅ Rating stats: Avg {$stats['avg_rating']}/5, Range {$stats['min']}-{$stats['max']}";
    } else {
        $warnings[] = "⚠️  No ratings found (scoring will use default values)";
    }
} catch (Exception $e) {
    $errors[] = "❌ Ratings verification error: " . $e->getMessage();
}

// TEST 9: API Response Format
echo "[TEST 9] API Response Format\n";
if (file_exists($api_file)) {
    try {
        // Simulate a client session for testing
        $_SESSION['user_id'] = 1;
        $_SESSION['role'] = 'client';
        
        ob_start();
        include $api_file;
        $response_text = ob_get_clean();
        
        $response = json_decode($response_text, true);
        
        if (json_last_error() === JSON_ERROR_NONE) {
            $successes[] = "✅ API returns valid JSON";
            
            // Check required fields
            $required_fields = ['success', 'recommendations', 'recommendation_type', 'message', 'filters_applied', 'timestamp'];
            $missing = [];
            foreach ($required_fields as $field) {
                if (!isset($response[$field])) {
                    $missing[] = $field;
                }
            }
            
            if (empty($missing)) {
                $successes[] = "✅ All required response fields present";
            } else {
                $errors[] = "❌ Missing fields: " . implode(", ", $missing);
            }
            
            // Check recommendation structure
            if (isset($response['recommendations']) && is_array($response['recommendations']) && count($response['recommendations']) > 0) {
                $first_rec = $response['recommendations'][0];
                $rec_fields = ['id', 'full_name', 'profession', 'hourly_rate', 'avg_rating', 'acceptance_rate', 'completion_rate', 'reasoning', 'recommendation_strength'];
                $rec_missing = [];
                foreach ($rec_fields as $field) {
                    if (!isset($first_rec[$field])) {
                        $rec_missing[] = $field;
                    }
                }
                
                if (empty($rec_missing)) {
                    $successes[] = "✅ Recommendation objects have all required fields";
                } else {
                    $errors[] = "❌ Missing recommendation fields: " . implode(", ", $rec_missing);
                }
            }
        } else {
            $errors[] = "❌ API returns invalid JSON: " . json_last_error_msg();
        }
    } catch (Exception $e) {
        $errors[] = "❌ API test error: " . $e->getMessage();
    }
}

// TEST 10: CSS Styling
echo "[TEST 10] CSS Styling\n";
if (file_exists('css/style.css')) {
    $css_content = file_get_contents('css/style.css');
    $css_checks = [
        '.recommendation-card' => 'Recommendation card styling',
        '.badge-acceptance' => 'Acceptance rate badge',
        '.badge-completion' => 'Completion rate badge',
        '.badge-satisfaction' => 'Satisfaction badge',
    ];
    
    foreach ($css_checks as $selector => $description) {
        if (strpos($css_content, $selector) !== false) {
            $successes[] = "✅ CSS selector '$selector' found ($description)";
        } else {
            $warnings[] = "⚠️  CSS selector '$selector' not found ($description)";
        }
    }
} else {
    $errors[] = "❌ CSS file not found";
}

// ============ REPORT SUMMARY ============

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║                      VALIDATION REPORT                          ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

echo "📊 TEST RESULTS:\n";
echo "─────────────────────────────────────────────────────────────────\n";

if (count($successes) > 0) {
    echo "✅ SUCCESSES (" . count($successes) . "):\n";
    foreach ($successes as $msg) {
        echo "   $msg\n";
    }
    echo "\n";
}

if (count($warnings) > 0) {
    echo "⚠️  WARNINGS (" . count($warnings) . "):\n";
    foreach ($warnings as $msg) {
        echo "   $msg\n";
    }
    echo "\n";
}

if (count($errors) > 0) {
    echo "❌ ERRORS (" . count($errors) . "):\n";
    foreach ($errors as $msg) {
        echo "   $msg\n";
    }
    echo "\n";
}

// Final Status
echo "─────────────────────────────────────────────────────────────────\n";
$total_tests = count($successes) + count($warnings) + count($errors);
$success_rate = round((count($successes) / $total_tests) * 100, 1);

if (count($errors) === 0) {
    echo "🎉 SYSTEM STATUS: READY FOR PRODUCTION\n";
    echo "   Success Rate: $success_rate%\n";
    echo "   Status: All critical tests passed ✅\n";
} else {
    echo "⚠️  SYSTEM STATUS: NEEDS ATTENTION\n";
    echo "   Success Rate: $success_rate%\n";
    echo "   Critical Errors: " . count($errors) . "\n";
    echo "   Action: Fix errors above before deploying\n";
}

echo "\n═══════════════════════════════════════════════════════════════════\n";
echo "Test Date: " . date('Y-m-d H:i:s') . "\n";
echo "═══════════════════════════════════════════════════════════════════\n";

// Additional debugging info
if (isset($_GET['debug'])) {
    echo "\n📋 DEBUG INFORMATION:\n";
    echo "─────────────────────────────────────────────────────────────────\n";
    echo "PHP Version: " . phpversion() . "\n";
    echo "PDO Support: " . (extension_loaded('pdo') ? 'Yes ✅' : 'No ❌') . "\n";
    echo "PDO MySQL: " . (extension_loaded('pdo_mysql') ? 'Yes ✅' : 'No ❌') . "\n";
    echo "JSON Support: " . (extension_loaded('json') ? 'Yes ✅' : 'No ❌') . "\n";
    echo "Session Support: " . (extension_loaded('session') ? 'Yes ✅' : 'No ❌') . "\n";
    echo "\nDatabase Connection:\n";
    echo "  Host: " . (defined('DB_HOST') ? DB_HOST : 'Not configured') . "\n";
    echo "  Database: " . (defined('DB_NAME') ? DB_NAME : 'Not configured') . "\n";
    echo "  Status: " . (isset($pdo) ? 'Connected ✅' : 'Not connected ❌') . "\n";
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Recommendation Engine Test Report</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .success { color: #28a745; }
        .warning { color: #ffc107; }
        .error { color: #dc3545; }
        .info { color: #0d6efd; }
        .test-section {
            margin: 20px 0;
            padding: 15px;
            background: #f9f9f9;
            border-left: 4px solid #0d6efd;
            border-radius: 4px;
        }
        h1 { color: #333; text-align: center; }
        .summary {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }
        .stat {
            padding: 15px;
            border-radius: 4px;
            text-align: center;
            color: white;
            font-weight: bold;
        }
        .stat > div:first-child { font-size: 24px; }
        .stat > div:last-child { font-size: 12px; opacity: 0.9; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 Advanced Recommendation Engine - Test Report</h1>
        
        <div class="summary">
            <div class="stat" style="background: #28a745;">
                <div><?= count($successes) ?></div>
                <div>Tests Passed</div>
            </div>
            <div class="stat" style="background: #ffc107;">
                <div><?= count($warnings) ?></div>
                <div>Warnings</div>
            </div>
            <div class="stat" style="background: #dc3545;">
                <div><?= count($errors) ?></div>
                <div>Errors</div>
            </div>
        </div>

        <p style="text-align: center; font-size: 18px;">
            <strong>Overall Status:</strong>
            <?php if (count($errors) === 0): ?>
                <span class="success">✅ READY FOR PRODUCTION</span>
            <?php else: ?>
                <span class="error">❌ NEEDS ATTENTION</span>
            <?php endif; ?>
        </p>

        <p style="text-align: center; color: #666;">
            Generated: <?= date('Y-m-d H:i:s') ?> | 
            <a href="?debug=1" style="color: #0d6efd; text-decoration: none;">View Debug Info</a>
        </p>
    </div>
</body>
</html>
