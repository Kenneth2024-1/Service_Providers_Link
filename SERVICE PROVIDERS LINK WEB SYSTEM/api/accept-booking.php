<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$booking_id = (int)$_POST['booking_id'];
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch booking details for verification
$stmt = $pdo->prepare("
    SELECT b.status, b.provider_id, j.client_id, j.status as job_status
    FROM bookings b 
    JOIN jobs j ON b.job_id = j.id 
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Booking not found']);
    exit;
}

if ($role === 'provider' && $booking['provider_id'] == $user_id) {
    // Provider can only accept their own PENDING booking for OPEN job
    if ($booking['status'] !== 'pending') {
        echo json_encode(['success' => false, 'error' => 'Can only accept pending bookings']);
        exit;
    }
    if ($booking['job_status'] !== 'open') {
        echo json_encode(['success' => false, 'error' => 'Job no longer available']);
        exit;
    }
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'accepted' WHERE id = ?");
        $stmt->execute([$booking_id]);
        $stmt = $pdo->prepare("UPDATE jobs SET status = 'assigned' WHERE id = (SELECT job_id FROM bookings WHERE id = ?)");
        $stmt->execute([$booking_id]);
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Booking accepted successfully! Job assigned to you.']);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Accept booking error [booking_id=$booking_id]: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Database error. Please try again.']);
    }
} elseif ($role === 'client' && $booking['client_id'] == $user_id) {
    // Client accepts pending booking
    if ($booking['status'] !== 'pending') {
        echo json_encode(['success' => false, 'error' => 'Can only accept pending applications']);
        exit;
    }
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'accepted' WHERE id = ?");
        $stmt->execute([$booking_id]);
        $stmt = $pdo->prepare("UPDATE jobs SET status = 'assigned' WHERE id = (SELECT job_id FROM bookings WHERE id = ?)");
        $stmt->execute([$booking_id]);
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Booking confirmed!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
}
?>

