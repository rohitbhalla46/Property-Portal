<?php

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/seller-dashboard.php', 'Invalid property.', 'danger');

$stmt = $conn->prepare("SELECT seller_id FROM properties WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) redirect(SITE_URL . '/seller-dashboard.php', 'Property not found.', 'danger');
if ($p['seller_id'] != $_SESSION['user_id'] && !hasRole('admin')) {
    redirect(SITE_URL . '/seller-dashboard.php', 'Access denied.', 'danger');
}


$conn->query("DELETE FROM property_images WHERE property_id = $id");
$conn->query("DELETE FROM amenities WHERE property_id = $id");
$conn->query("DELETE FROM favourites WHERE property_id = $id");
$conn->query("DELETE FROM enquiries WHERE property_id = $id");
$conn->query("DELETE FROM reviews WHERE property_id = $id");
$conn->query("DELETE FROM properties WHERE id = $id");

redirect(SITE_URL . '/seller-dashboard.php', 'Property deleted successfully.');
