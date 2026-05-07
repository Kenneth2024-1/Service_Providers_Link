<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

if ($_SESSION['role'] != 'client') {
    echo json_encode(['success' => false, 'error' => 'Only clients can rate']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$review = isset($_POST['review']) ? trim($_POST['review']) : '';

// Validate rating
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'error' => 'Rating must be between 1 and 5']);
    exit;
}

// Verify booking belongs to client and is completed
$stmt = $pdo->prepare("SELECT b.id, b.provider_id FROM bookings b JOIN jobs j ON b.job_id = j.id WHERE b.id = ? AND j.client_id = ? AND b.status = 'completed'");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking']);
    exit;
}

try {
    // Insert rating
    $stmt = $pdo->prepare("INSERT INTO ratings (booking_id, rating, review) VALUES (?, ?, ?)");
    $stmt->execute([$booking_id, $rating, $review]);
    
    // Update provider's overall rating
    $stmt = $pdo->prepare("
        UPDATE users u 
        SET u.rating = (
            SELECT AVG(r.rating) FROM ratings r 
            JOIN bookings b ON r.booking_id = b.id 
            WHERE b.provider_id = u.id
        )
        WHERE u.id = ?
    ");
    $stmt->execute([$booking['provider_id']]);
    
    echo json_encode(['success' => true, 'message' => 'Rating submitted successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to submit rating']);
}
?>
