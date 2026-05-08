<?php
// mark-read.php — Mark notifications as read
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

if (!isLoggedIn()) { exit(); }

$uid = (int)$_SESSION['user_id'];

if (isset($_GET['id'])) {
    // Mark single notification as read
    $nid = (int)$_GET['id'];
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nid AND user_id=$uid");
} else {
    // Mark ALL as read
    $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");
    redirect(SITE_URL . '/index.php', 'All notifications marked as read.');
}

// Return empty response for fetch calls
echo json_encode(['success' => true]);
