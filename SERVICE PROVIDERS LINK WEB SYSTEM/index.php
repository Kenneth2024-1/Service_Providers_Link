<?php
// index.php - Enhanced Home Page (Image05 background, ordered scroller)

require_once 'config.php';
include 'Includes/header.php';

// Flash messages
$success_msg = $_SESSION['success'] ?? '';
$error_msg   = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Location filter
$selected_location = isset($_GET['location']) ? trim($_GET['location']) : '';

// **Ordered hero images** - Logical sequence: Electronics → Home Repair → Skills → General
$heroImages = [
    'Electronics repair.jpg',  // Tech services first
    'Repair_skill02.jpg',      // Skilled labor
    'Image01.jpg',             // General service 1
    'Image02.jpg',             // Service 2
    'Image03.jpg',             // Service 3
    'Image04-removebg-preview.png', // Profile/service provider
    'Image06.jpg',             // Service 6
    'Image07.jpg'              // Service 7
];

// Helper functions (unchanged)
function getProvidersByCategory($pdo, $category, $limit = 4) {
    $sql = "SELECT p.*, u.full_name, u.location, u.rating 
            FROM providers p JOIN users u ON p.user_id = u.id 
            WHERE u.role = 'provider' AND p.category = ?
            ORDER BY u.rating DESC, RAND() LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$category, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategories($pdo) {
    try {
        $sql = "SELECT c.id, c.category_name AS name, c.icon, s.name AS subcategory_name 
                FROM categories c LEFT JOIN subcategories s ON c.id = s.category_id 
                ORDER BY c.category_name, s.name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $categories = [];
        foreach ($results as $row) {
            $catName = $row['name'];
            $categories[$catName]['subcategories'][] = $row['subcategory_name'] ?? $catName;
            $categories[$catName]['icon'] = $row['icon'] ?? 'fa-tools';
        }
        return $categories;
    } catch (PDOException $e) {
        if ($e->getCode() == '42S02') {
            $sql = "SELECT id, category_name AS name, icon FROM categories ORDER BY category_name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $categories[$row['name']] = ['subcategories' => [], 'icon' => $row['icon']];
            }
            return $categories;
        }
        throw $e;
    }
}

function renderStars($rating) {
    $rating = round($rating, 1);
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
    $emptyStars = 5 - $fullStars - $halfStar;
    $starsHtml = str_repeat('<i class="fas fa-star text-warning"></i>', $fullStars);
    $starsHtml .= $halfStar ? '<i class="fas fa-star-half-alt text-warning"></i>' : '';
    $starsHtml .= str_repeat('<i class="far fa-star text-warning"></i>', $emptyStars);
    return $starsHtml;
}

// Fetch data
$categories = getCategories($pdo);
$top_sql = "SELECT p.*, u.full_name, u.location, u.rating FROM providers p JOIN users u ON p.user_id = u.id WHERE u.role = 'provider' ORDER BY RAND() LIMIT 4";
$top_stmt = $pdo->prepare($top_sql);
$top_stmt->execute();
$top_providers = $top_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ServiceHub - Trusted Professionals Near You</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --accent-gold: #f59e0b;
            --text-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; line-height: 1.6; color: #333; overflow-x: hidden; }
        
        /* Hero Section with Image05 Background */
        .hero-section {
            min-height: 100vh;
            background: 
                linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.4)),
                url('Images/Image05.jpg') center/cover no-repeat fixed;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .hero-content {
            z-index: 2;
            text-align: center;
            color: white;
            max-width: 900px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        .hero-title {
            font-size: clamp(2.5rem, 5vw, 4.5rem);
            font-weight: 800;
            margin-bottom: 1.5rem;
            text-shadow: var(--text-shadow);
            background: linear-gradient(45deg, white, rgba(255,255,255,0.9));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero-subtitle {
            font-size: clamp(1.2rem, 3vw, 1.5rem);
            margin-bottom: 2.5rem;
            opacity: 0.95;
            text-shadow: var(--text-shadow);
        }
        .hero-buttons { gap: 1rem; }
        .btn-hero { 
            padding: 1rem 2.5rem; 
            font-size: 1.1rem; 
            font-weight: 600; 
            border-radius: 50px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-primary-hero {
            background: var(--accent-gold);
            color: white;
            box-shadow: 0 10px 30px rgba(245,158,11,0.4);
        }
        .btn-primary-hero:hover { transform: translateY(-3px); box-shadow: 0 15px 40px rgba(245,158,11,0.6); }
        .btn-secondary-hero { border: 2px solid white; color: white; }
        .btn-secondary-hero:hover { background: white; color: #333; transform: translateY(-3px); }
        
        /* Enhanced Search Bar */
        .hero-search {
            max-width: 700px;
            margin: 3rem auto 0;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(20px);
            border-radius: 50px;
            padding: 1px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .hero-search form { background: rgba(255,255,255,0.95); border-radius: 50px; overflow: hidden; }
        .hero-search input { border: none; padding: 1.2rem 1.5rem; font-size: 1.1rem; }
        .hero-search input::placeholder { color: #666; }
        .hero-search button { 
            background: var(--accent-gold); 
            border: none; 
            padding: 1.2rem 2rem; 
            font-weight: 600; 
            color: white;
            transition: all 0.3s;
        }
        .hero-search button:hover { background: #d97706; transform: scale(1.05); }
        
        /* Improved Image Scroller */
        .images-scroller {
            margin-top: 4rem;
            padding: 2rem 0;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 30px;
        }
        .scroller-container {
            max-width: 1000px;
            margin: 0 auto;
            position: relative;
        }
        .scroller {
            display: flex;
            gap: 1.5rem;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scrollbar-width: thin;
            padding: 1rem 0;
            scroll-behavior: smooth;
        }
        .scroller::-webkit-scrollbar { height: 6px; }
        .scroller::-webkit-scrollbar-track { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .scroller::-webkit-scrollbar-thumb { background: var(--accent-gold); border-radius: 10px; }
        .scroller-item {
            flex: 0 0 280px;
            scroll-snap-align: center;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            transition: all 0.4s ease;
            cursor: pointer;
        }
        .scroller-item:hover { transform: translateY(-10px) scale(1.02); }
        .scroller-item img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .scroller-item:hover img { transform: scale(1.05); }
        .scroller-nav {
            position: absolute;
            top: 50%;
            width: 100%;
            display: flex;
            justify-content: space-between;
            pointer-events: none;
        }
        .scroller-btn {
            background: rgba(255,255,255,0.9);
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            font-size: 1.2rem;
            color: #333;
            transition: all 0.3s;
            pointer-events: all;
            backdrop-filter: blur(10px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .scroller-btn:hover { background: white; transform: scale(1.1); }
        
        /* Stats Section */
        .stats-section {
            padding: 5rem 0;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem 1.5rem;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
        }
        .stat-card:hover { transform: translateY(-10px); box-shadow: 0 25px 50px rgba(0,0,0,0.15); }
        .stat-number { font-size: clamp(2.5rem, 6vw, 4rem); font-weight: 800; background: linear-gradient(var(--primary-gradient)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .stat-label { font-size: 1.1rem; color: #64748b; margin-top: 0.5rem; font-weight: 500; }
        .stat-icon { font-size: 3.5rem !important; opacity: 0.85; transition: all 0.3s ease; }
        .stat-card:hover .stat-icon { opacity: 1; transform: scale(1.15) rotate(10deg); }
        
        /* Features */
        .features-section { padding: 5rem 0; }
        .feature-card {
            border-radius: 20px;
            padding: 3rem 2rem;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
            background: white;
        }
        .feature-card:hover { transform: translateY(-15px); box-shadow: 0 30px 60px rgba(0,0,0,0.15); }
        .feature-icon {
            width: 90px;
            height: 90px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: white;
            transition: all 0.3s;
        }
        .feature-card:hover .feature-icon { transform: rotate(360deg) scale(1.1); }
        
        /* Providers */
        .providers-section { padding: 5rem 0; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); }
        .provider-card {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
        }
        .provider-card:hover { transform: translateY(-10px); box-shadow: 0 30px 60px rgba(0,0,0,0.15); }

        .provider-avatar {
            width: 100px;
            height: 100px;
            object-fit: cover;
            transition: transform 0.4s ease;
            border-radius: 50%;
            margin: 1.5rem auto 1rem;
            align-self: center;
            max-width: 100%;
        }
        .stars-container { gap: 0.2rem; }
        
        /* Categories */
        .categories-section { padding: 5rem 0; }
        .category-card {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
        }
        .category-card:hover { transform: translateY(-10px); box-shadow: 0 25px 50px rgba(0,0,0,0.15); }
        .category-header {
            background: linear-gradient(135deg, var(--primary-gradient));
            color: blue;
            padding: 1.5rem;
        }
        .category-subitem a { color: inherit; text-decoration: none; }
        .category-subitem a:hover { color: var(--accent-gold); }
        
        /* CTA */
        .cta-section {
            padding: 5rem 0;
            background: var(--primary-gradient);
            color: white;
            border-radius: 30px;
            margin: 3rem 0;
            text-align: center;
        }
        .cta-title { font-size: clamp(2rem, 4vw, 3rem); font-weight: 800; }
        
        /* Responsive */
        @media (max-width: 575.98px) {
            .hero-section { min-height: 85vh; padding: 1.5rem 0; }
            .hero-content { padding: 0 1rem; }
            .hero-title { font-size: clamp(1.75rem, 8vw, 2.5rem); }
            .hero-subtitle { font-size: clamp(1rem, 4vw, 1.2rem); margin-bottom: 1.5rem; }
            .hero-buttons { flex-direction: column !important; align-items: stretch !important; gap: 0.75rem !important; }
            .btn-hero { width: 100%; justify-content: center; padding: 0.875rem 1.5rem; font-size: 1rem; }
            .hero-search { margin-top: 2rem; border-radius: 20px; }
            .hero-search form { border-radius: 20px; flex-direction: column !important; }
            .hero-search input { border-radius: 20px 20px 0 0 !important; padding: 1rem; font-size: 1rem; }
            .hero-search button { border-radius: 0 0 20px 20px !important; width: 100%; padding: 1rem; }
            .scroller-item { flex: 0 0 85vw; }
            .scroller-item img { height: 160px; }
            .stats-section, .features-section, .providers-section, .categories-section { padding: 3rem 0; }
            .stat-card { padding: 1.5rem 1rem; }
            .feature-card { padding: 2rem 1.25rem; }
            .category-header { flex-wrap: wrap; text-align: center; justify-content: center; }
            .category-header .category-icon-circle { margin-right: 0 !important; margin-bottom: 0.75rem; }
            .category-header > div:last-child { width: 100%; }
            .how-step .d-flex { flex-wrap: wrap; justify-content: center; text-align: center; }
            .how-step .step-number { margin-right: 0 !important; margin-bottom: 0.75rem; }
            .cta-section { padding: 3rem 1rem; margin: 1.5rem 0; border-radius: 20px; }
            .cta-section .btn { width: 100%; padding: 0.875rem 1.5rem !important; }
        }

        @media (min-width: 576px) and (max-width: 767.98px) {
            .hero-section { min-height: 90vh; }
            .scroller-item { flex: 0 0 220px; }
            .scroller-item img { height: 180px; }
            .btn-hero { padding: 0.875rem 2rem; font-size: 1rem; }
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            .hero-section { min-height: 90vh; }
            .scroller-item { flex: 0 0 260px; }
            .scroller-item img { height: 200px; }
        }
        .fade-in-up { opacity: 0; transform: translateY(30px); transition: all 0.6s ease; }
        .fade-in-up.visible { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>
    
    <!-- Hero with Image05 Background -->
    <section class="hero-section">
        <div class="hero-content fade-in-up">
            <h1 class="hero-title">Find Trusted Service Professionals <br><strong>Fast & Easy</strong></h1>
            <p class="hero-subtitle">Expert Caterers , Event Planners, cleaners, plumbers and more – verified, rated, ready to serve your area</p>
            <div class="d-flex flex-wrap justify-content-center hero-buttons gap-3">
                <a href="<?= BASE_URL ?>register.php" class="btn-hero btn-primary-hero">
                    <i class="fas fa-rocket"></i> Get Started Free
                </a>
                <a href="#how-it-works" class="btn-hero btn-secondary-hero">
                    <i class="fas fa-play-circle"></i> How It Works
                </a>
            </div>
            
            <!-- Enhanced Search -->
            <div class="hero-search fade-in-up" style="animation-delay: 0.3s;">
                <form action="<?= BASE_URL ?>client/search.php" method="GET" class="row g-0">
                    <div class="col">
                        <input type="text" name="search" class="form-control form-control-lg" placeholder="🔍 Search Caterers, cleaners, Plumbers near you..." required>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-lg px-4">
                            <i class="fas fa-search"></i> Find
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="stats-section">
        <div class="container">
    <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-check-circle fa-3x text-success"></i>
                        </div>
                        <div class="stat-number">500+</div>
                        <div class="stat-label">Verified Providers</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-users fa-3x text-primary"></i>
                        </div>
                        <div class="stat-number">1,200+</div>
                        <div class="stat-label">Happy Clients</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-star fa-3x text-warning"></i>
                        </div>
                        <div class="stat-number">98%</div>
                        <div class="stat-label">Success Rate</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card fade-in-up">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-headset fa-3x text-info"></i>
                        </div>
                        <div class="stat-number">24/7</div>
                        <div class="stat-label">Support</div>
                    </div>
                </div>
            </div>
            <style>
                .stat-icon { color: inherit; opacity: 0.8; transition: opacity 0.3s; }
                .stat-card:hover .stat-icon { opacity: 1; transform: scale(1.1); }
            </style>
        </div>
    </section>

    <!-- Features -->
    <section class="features-section">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold display-5" style="color: #1e293b;">Why Clients & Providers Love Us</h2>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in-up">
                        <div class="feature-icon"><i class="fas fa-check-double"></i></div>
                        <h4>Verified Experts</h4>
                        <p>Every provider is background checked and rated by real customers for your peace of mind.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in-up">
                        <div class="feature-icon"><i class="fas fa-bolt-lightning"></i></div>
                        <h4>Instant Matching</h4>
                        <p>Get personalized recommendations based on your past services and location instantly.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in-up">
                        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                        <h4>Safe & Secure</h4>
                        <p>Payments held until job completion + money-back guarantee if not satisfied.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Top Providers -->
    <section class="providers-section">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold display-5" style="color: #1e293b;">Top Rated Professionals</h2>
            <?php if (count($top_providers)): ?>
                <div class="row g-4">
                    <?php foreach ($top_providers as $prov): ?>
                        <div class="col-lg-3 col-md-6">
                            <div class="provider-card fade-in-up">
                                <img src="Images/Image04-removebg-preview.png" alt="<?= htmlspecialchars($prov['full_name']) ?>" class="provider-avatar">
                                <div class="card-body p-4">
                                    <h5 class="mb-2"><?= htmlspecialchars($prov['full_name']) ?></h5>
                                    <p class="text-muted mb-2"><?= htmlspecialchars($prov['profession'] ?? $prov['skills'] ?? 'Expert Professional') ?></p>
                                    <div class="stars-container mb-3">
                                        <?= renderStars($prov['rating'] ?? 4.5) ?>
                                    </div>
                                    <p class="text-muted small mb-3">
                                        <i class="fas fa-map-marker-alt text-muted me-1"></i>
                                        <?= htmlspecialchars($prov['location'] ?? 'Your Area') ?>
                                    </p>
                                    <a href="<?= BASE_URL ?>provider/profile.php?id=<?= $prov['user_id'] ?>" class="btn btn-primary w-100">
                                        View Profile & Book
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No Providers Yet</h4>
                    <p class="lead text-muted">Be the first service provider to join!</p>
                    <a href="<?= BASE_URL ?>register.php?role=provider" class="btn btn-primary btn-lg">Become a Provider</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Categories -->
    <section class="categories-section">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold display-5" style="color: #1e293b;">Explore Service Categories</h2>
    <div class="row g-4">
                <?php foreach ($categories as $catName => $cat): ?>
                    <div class="col-xl-4 col-lg-6">
                        <div class="category-card fade-in-up">
                <div class="category-header d-flex align-items-center p-4">
                                <div class="category-icon-circle me-4 position-relative">
<?php 
$catIcon = $cat['icon'] ?? 'fa-cogs';
$serviceIcons = [
    'Borehole Drilling' => 'fa-water',
    'CCTV Installation' => 'fa-video',
    'Plumbing' => 'fa-tint',
    'Roofing Services' => 'fa-hard-hat',
    'Catering Services' => 'fa-utensils',
    'Event Planning' => 'fa-calendar-check',
    'Makeup Artist' => 'fa-magic',
    'DJ Services' => 'fa-music',
    'Moving Services' => 'fa-truck-moving',
    'Computer Repair' => 'fa-desktop',
    'Network Installation' => 'fa-network-wired',
    'Car Repair' => 'fa-wrench',
    'Welding Services' => 'fa-burn',
    'Furniture Making' => 'fa-hammer',
    'default' => $catIcon
];
$relatedIcon = $serviceIcons['default'];
foreach (array_slice($cat['subcategories'], 0, 1) as $sub) {
    $subKey = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($sub));
    $relatedIcon = $serviceIcons[$subKey] ?? $serviceIcons['default'];
    break;
}
?>
<i class="<?= $relatedIcon ?> fa-4x position-relative" style="z-index: 2;"></i>
                                    <?php if (count($cat['subcategories']) > 0): ?>
                                        <span class="badge bg-success position-absolute top-0 end-0 rounded-pill" style="font-size: 0.65rem; padding: 0.3rem 0.6rem;"><?= count($cat['subcategories']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?= htmlspecialchars($catName) ?></h4>
                                    <small class="opacity-75">Popular services</small>
                                </div>
                            </div>
                            <div class="p-4 border-top">
                                <ul class="list-unstyled mb-4">
                                    <?php foreach (array_slice($cat['subcategories'], 0, 5) as $sub): ?>
                                        <li class="category-subitem mb-2 d-flex align-items-center">
                                            <i class="fas fa-check-circle text-success me-2 small"></i>
                                            <a href="<?= BASE_URL ?>client/search.php?category=<?= urlencode($sub) ?>" class="small"><?= htmlspecialchars($sub) ?></a>
                                        </li>
                                    <?php endforeach; ?>
                                    <?php if (count($cat['subcategories']) > 5): ?>
                                        <li class="text-muted small">+<?= count($cat['subcategories']) - 5 ?> more</li>
                                    <?php endif; ?>
                                </ul>
                                <a href="<?= BASE_URL ?>client/search.php?category=<?= urlencode($catName) ?>" class="btn btn-primary w-100 rounded-pill">
                                    Explore <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <style>
                .category-icon-circle {
                    width: 70px; 
                    height: 70px; 
                    background: rgba(255,255,255,0.2); 
                    border-radius: 50%; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center; 
                    color: white;
                }
            </style>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="py-5 bg-gradient-light">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold display-5" style="color: #1e293b;">Simple 3-Step Process</h2>
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <img src="Images/Repair_skill02.jpg" alt="How it works illustration" class="img-fluid rounded-4 shadow-lg" style="max-height: 450px; width: 100%; object-fit: cover;">
                </div>
                <div class="col-lg-6">
                    <div class="how-step fade-in-up">
                        <div class="d-flex mb-4 g-3">
                            <div class="step-number bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">
                                1
                            </div>
                            <div>
                                <h4>Create Free Account</h4>
                                <p>Sign up as client or provider in under 2 minutes – no credit card needed.</p>
                            </div>
                        </div>
                    </div>
                    <div class="how-step fade-in-up">
                        <div class="d-flex mb-4 g-3">
                            <div class="step-number bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">
                                2
                            </div>
                            <div>
                                <h4>Post Job or Browse Services</h4>
                                <p>Clients post needs, providers showcase skills – instant matching begins.</p>
                            </div>
                        </div>
                    </div>
                    <div class="how-step fade-in-up">
                        <div class="d-flex g-3">
                            <div class="step-number bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 60px; height: 60px; font-size: 1.5rem; font-weight: 700;">
                                3
                            </div>
                            <div>
                                <h4>Book & Complete</h4>
                                <p>Review profiles, book with one click, secure payment, rate after completion.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta-section">
        <div class="container fade-in-up">
            <h2 class="cta-title">Ready to Transform Your Service Experience?</h2>
            <p class="lead mb-4 opacity-95">Join 1,200+ happy clients and 500+ verified providers today</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= BASE_URL ?>register.php" class="btn btn-light btn-lg px-5 py-3 fw-bold rounded-pill shadow-lg">
                    <i class="fas fa-user-plus me-2"></i>Create Account Free
                </a>
                <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-light btn-lg px-5 py-3 fw-bold rounded-pill shadow-lg">
                    <i class="fas fa-sign-in-alt me-2"></i>Client Login
                </a>
            </div>
        </div>
    </section>

    <script>
        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth', 
                    block: 'start'
                });
            });
        });

        // Image scroller
        const scroller = document.getElementById('imageScroller');
        const prevBtn = document.querySelector('.scroller-prev');
        const nextBtn = document.querySelector('.scroller-next');
        
        function scrollImages(dir) {
            const cardWidth = 300;
            scroller.scrollBy({ left: dir * cardWidth, behavior: 'smooth' });
        }
        
        prevBtn?.addEventListener('click', () => scrollImages(-1));
        nextBtn?.addEventListener('click', () => scrollImages(1));
        scroller?.addEventListener('scroll', () => {
            // Auto-loop to start if scrolled past
            if (scroller.scrollLeft >= scroller.scrollWidth - scroller.clientWidth) {
                setTimeout(() => scroller.scrollTo({left: 0, behavior: 'smooth'}), 500);
            }
        });

        // Intersection Observer for animations
        const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in-up').forEach(el => observer.observe(el));

        // Parallax hero background on scroll
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.hero-section');
            if (hero) hero.style.transform = `translateY(${scrolled * 0.5}px)`;
        });
    </script>

<?php include 'Includes/footer.php'; ?>
</body>
</html>
