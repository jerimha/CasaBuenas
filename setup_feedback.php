<?php
/**
 * Setup Script - Add sample feedback data
 */

require_once 'config/database.php';

echo "<h1>Setting up Sample Feedback Data</h1>";

// Check current feedback count
$stmt = $pdo->query("SELECT COUNT(*) as count FROM guest_feedback");
$result = $stmt->fetch();
echo "<p>Current feedback count: " . $result['count'] . "</p>";

if ($result['count'] == 0) {
    echo "<p>Adding sample feedback data...</p>";
    
    // Get a valid guest ID
    $stmt = $pdo->query("SELECT guest_id FROM guests ORDER BY guest_id DESC LIMIT 1");
    $guest = $stmt->fetch();
    
    if (!$guest) {
        echo "<p style='color:red'>No guests found. Please add guests first.</p>";
    } else {
        $guestId = $guest['guest_id'];
        echo "<p>Using guest_id: $guestId</p>";
        
        // Insert sample feedbacks using the valid guest ID
        $feedbacks = [
            [5, 'general', 'Excellent service and luxurious rooms! The staff was very helpful and accommodating. Will definitely come back!', 'new', 'positive'],
            [4, 'room_quality', 'Great room with beautiful ocean view. The bed was very comfortable. Could improve breakfast timing slightly.', 'new', 'positive'],
            [5, 'service', 'Outstanding experience! The suite was luxurious and the staff exceeded all expectations. Highly recommend!', 'new', 'positive'],
            [3, 'cleanliness', 'Room was decent but noticed some dust in corners. Otherwise good stay.', 'in_review', 'neutral'],
            [4, 'value', 'Good value for money. The amenities were great and the location is perfect for business travel.', 'responded', 'positive'],
            [2, 'amenities', 'The WiFi was very slow and the pool area was crowded. Expected better amenities for the price.', 'new', 'negative'],
            [5, 'general', 'Perfect stay! Everything was clean, comfortable, and the staff went above and beyond.', 'resolved', 'positive']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO guest_feedback (guest_id, rating, category, feedback_text, status, sentiment, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        
        foreach ($feedbacks as $fb) {
            $stmt->execute([$guestId, $fb[0], $fb[1], $fb[2], $fb[3], $fb[4]]);
            echo "<p>Added: " . substr($fb[2], 0, 40) . "...</p>";
        }
        
        echo "<p style='color:green'>Successfully added " . count($feedbacks) . " sample feedbacks!</p>";
    }
} else {
    echo "<p style='color:blue'>Feedback data already exists.</p>";
}

// Show all feedback
echo "<h2>Current Feedback:</h2>";
$stmt = $pdo->query("SELECT f.*, g.first_name, g.last_name FROM guest_feedback f LEFT JOIN guests g ON f.guest_id = g.guest_id ORDER BY f.feedback_id DESC");
$allFeedback = $stmt->fetchAll();

echo "<table border='1' cellpadding='5' style='border-collapse:collapse;width:100%'>";
echo "<tr><th>ID</th><th>Guest</th><th>Rating</th><th>Category</th><th>Status</th><th>Sentiment</th></tr>";
foreach ($allFeedback as $fb) {
    $name = $fb['first_name'] ? $fb['first_name'] . ' ' . $fb['last_name'] : 'Unknown';
    echo "<tr><td>{$fb['feedback_id']}</td><td>{$name}</td><td>{$fb['rating']} ★</td><td>{$fb['category']}</td><td>{$fb['status']}</td><td>{$fb['sentiment']}</td></tr>";
}
echo "</table>";
echo "<p><a href='index.php'>Back to Dashboard</a></p>";
?>
