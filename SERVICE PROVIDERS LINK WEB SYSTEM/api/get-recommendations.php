<?php
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$client_id = $_SESSION['user_id'];
$min_rating = $_GET['min_rating'] ?? 3.5;
$max_price = $_GET['max_price'] ?? null;
$limit = $_GET['limit'] ?? 8;

try {
    // STEP 1: GET CLIENT'S PAST CATEGORIES
    $stmt = $pdo->prepare("SELECT DISTINCT c.id, c.category_name
        FROM categories c
        JOIN jobs j ON c.id = j.category_id
        JOIN bookings b ON j.id = b.job_id
        WHERE j.client_id = ? AND b.status = 'completed'
        ORDER BY COUNT(j.id) DESC");
    $stmt->execute([$client_id]);
    $past_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $past_category_names = array_column($past_categories, 'category_name');

    // STEP 2: GET CLIENT'S BUDGET RANGE FOR PRICE FILTERING
    $stmt = $pdo->prepare("SELECT 
        MIN(budget) as min_budget, 
        MAX(budget) as max_budget, 
        AVG(budget) as avg_budget
        FROM jobs WHERE client_id = ? AND status IN ('completed', 'assigned')");
    $stmt->execute([$client_id]);
    $budget_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$max_price && $budget_stats['avg_budget']) {
        $max_price = $budget_stats['avg_budget'] * 1.5;
    }

    // STEP 3: ADVANCED PROVIDER SCORING SYSTEM
    $scoring_formula = "
        (
            -- Category Match Score (0-50)
            CASE WHEN c.category_name IN ('" . implode("','", array_map(function($v) use ($pdo) {
                return $pdo->quote($v);
            }, $past_category_names)) . "')
            THEN 50
            ELSE 0 END
            
            -- Rating Score (0-30)
            + (COALESCE(AVG(r.rating), u.rating, 4.0) * 6)
            
            -- Experience Score (0-15)
            + LEAST(p.experience_years, 20) / 20.0 * 15
            
            -- Response Rate Score (0-5)
            + (
                CASE WHEN provider_acceptance_rate IS NOT NULL
                THEN provider_acceptance_rate / 100 * 5
                ELSE 5 END
            )
            
            -- Completion Rate Score (0-5)
            + (
                CASE WHEN provider_completion_rate IS NOT NULL
                THEN provider_completion_rate / 100 * 5
                ELSE 5 END
            )
            
            -- Recent Activity Bonus (0-10)
            + (
                CASE WHEN last_booking_date > DATE_SUB(NOW(), INTERVAL 7 DAY)
                THEN 10
                WHEN last_booking_date > DATE_SUB(NOW(), INTERVAL 30 DAY)
                THEN 5
                WHEN last_booking_date > DATE_SUB(NOW(), INTERVAL 90 DAY)
                THEN 2
                ELSE 0 END
            )
            
            -- Client Satisfaction Bonus (0-5)
            + LEAST(COALESCE(satisfaction_score, 0), 5)
        ) as final_score
    ";

    $advanced_sql = "
        SELECT 
            u.id, 
            u.full_name, 
            p.profession, 
            p.hourly_rate, 
            p.experience_years,
            p.bio,
            COALESCE(AVG(r.rating), u.rating, 4.0) AS avg_rating,
            COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) as completed_jobs,
            COUNT(DISTINCT CASE WHEN b.status = 'accepted' THEN b.id END) as active_jobs,
            COALESCE(AVG(CASE WHEN c.category_name IN ('" . implode("','", array_map(function($v) use ($pdo) {
                return $pdo->quote($v);
            }, $past_category_names)) . "') THEN r.rating END), 0) AS matched_category_rating,
            COALESCE(
                ROUND(COUNT(DISTINCT CASE WHEN b.status = 'accepted' OR b.status = 'completed' THEN b.id END) * 100.0 / 
                GREATEST(COUNT(DISTINCT b.id), 1), 1), 100
            ) as acceptance_rate,
            COALESCE(
                ROUND(COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) * 100.0 / 
                GREATEST(COUNT(DISTINCT CASE WHEN b.status IN ('accepted', 'completed') THEN b.id END), 1), 1), 100
            ) as completion_rate,
            MAX(b.created_at) as last_booking_date,
            CASE 
                WHEN COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) > 0
                THEN ROUND(AVG(CASE WHEN r.rating >= 4 THEN 1 ELSE 0 END) * 100, 0)
                ELSE NULL
            END as satisfaction_score,
            $scoring_formula
        FROM users u
        JOIN providers p ON u.id = p.user_id
        LEFT JOIN bookings b ON b.provider_id = u.id
        LEFT JOIN jobs j ON b.job_id = j.id
        LEFT JOIN categories c ON j.category_id = c.id
        LEFT JOIN ratings r ON b.id = r.booking_id
        WHERE u.role = 'provider'
        " . ($min_rating ? "AND COALESCE(AVG(r.rating), u.rating, 4.0) >= $min_rating" : "") . "
        " . ($max_price ? "AND p.hourly_rate <= $max_price" : "") . "
        GROUP BY u.id, u.full_name, p.profession, p.hourly_rate, p.experience_years, p.bio, u.rating
        ORDER BY final_score DESC, avg_rating DESC, p.experience_years DESC
        LIMIT $limit
    ";

    $stmt = $pdo->query($advanced_sql);
    $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // STEP 4: IF NO PERSONALIZED MATCHES, USE FALLBACK
    if (empty($recommendations)) {
        $fallback_sql = "SELECT 
            u.id, 
            u.full_name, 
            p.profession, 
            p.hourly_rate, 
            p.experience_years,
            p.bio,
            COALESCE(AVG(r.rating), u.rating, 4.0) AS avg_rating,
            COUNT(DISTINCT b.id) as completed_jobs,
            0 as active_jobs,
            4.0 as matched_category_rating,
            100 as acceptance_rate,
            100 as completion_rate,
            MAX(b.created_at) as last_booking_date,
            NULL as satisfaction_score
        FROM users u
        JOIN providers p ON u.id = p.user_id
        LEFT JOIN bookings b ON b.provider_id = u.id AND b.status = 'completed'
        LEFT JOIN ratings r ON b.id = r.booking_id
        WHERE u.role = 'provider'
        " . ($min_rating ? "AND COALESCE(AVG(r.rating), u.rating, 4.0) >= $min_rating" : "") . "
        " . ($max_price ? "AND p.hourly_rate <= $max_price" : "") . "
        GROUP BY u.id, u.full_name, p.profession, p.hourly_rate, p.experience_years, p.bio, u.rating
        ORDER BY avg_rating DESC, p.experience_years DESC, completed_jobs DESC
        LIMIT $limit";

        $stmt = $pdo->query($fallback_sql);
        $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $recommendation_type = 'top_rated_fallback';
        $message = count($past_category_names) > 0 
            ? 'No providers available in your category. Showing top-rated providers.'
            : 'New client - showing top-rated providers';
    } else {
        $recommendation_type = count($past_category_names) > 0 ? 'personalized' : 'category_based';
        $message = count($past_category_names) > 0 
            ? 'Personalized recommendations based on your service history'
            : 'Recommendations based on popular services';
    }

    // STEP 5: ADD RECOMMENDATION REASONING FOR EACH PROVIDER
    $enriched_recommendations = array_map(function($provider) use ($past_category_names) {
        $reasoning = [];
        
        if ($provider['matched_category_rating'] > 0) {
            $reasoning[] = "Expert in your requested service category";
        }
        
        if ($provider['avg_rating'] >= 4.5) {
            $reasoning[] = "Excellent ratings (" . number_format($provider['avg_rating'], 1) . "/5)";
        } else if ($provider['avg_rating'] >= 4.0) {
            $reasoning[] = "Good ratings (" . number_format($provider['avg_rating'], 1) . "/5)";
        }
        
        if ($provider['experience_years'] >= 10) {
            $reasoning[] = "Highly experienced (" . $provider['experience_years'] . "+ years)";
        } else if ($provider['experience_years'] >= 5) {
            $reasoning[] = "Experienced (" . $provider['experience_years'] . " years)";
        }
        
        if ($provider['acceptance_rate'] >= 90) {
            $reasoning[] = "Highly responsive to clients";
        }
        
        if ($provider['completion_rate'] >= 95) {
            $reasoning[] = "Reliable job completion";
        }
        
        if ($provider['completed_jobs'] >= 50) {
            $reasoning[] = "Proven track record (" . $provider['completed_jobs'] . "+ completed jobs)";
        } else if ($provider['completed_jobs'] >= 20) {
            $reasoning[] = "Established professional (" . $provider['completed_jobs'] . " completed jobs)";
        }
        
        if ($provider['satisfaction_score'] >= 80) {
            $reasoning[] = "High client satisfaction (" . $provider['satisfaction_score'] . "%)";
        }
        
        $provider['reasoning'] = $reasoning;
        $provider['recommendation_strength'] = count($reasoning);
        
        return $provider;
    }, $recommendations);

    // STEP 6: RETURN COMPREHENSIVE RESPONSE
    echo json_encode([
        'success' => true,
        'recommendations' => $enriched_recommendations,
        'recommendation_type' => $recommendation_type,
        'message' => $message,
        'filters_applied' => [
            'min_rating' => (float)$min_rating,
            'max_price' => $max_price ? (float)$max_price : null,
            'limit' => (int)$limit
        ],
        'client_history' => [
            'past_categories' => $past_category_names,
            'category_count' => count($past_category_names),
            'avg_budget' => $budget_stats['avg_budget'] ? (float)$budget_stats['avg_budget'] : null
        ],
        'total_returned' => count($enriched_recommendations),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    error_log('Recommendation error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Recommendation service temporarily unavailable',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
