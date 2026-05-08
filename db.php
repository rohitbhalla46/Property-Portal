<?php


define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'property_portal');
define('SITE_NAME', 'GharDhundo');


define('SITE_URL', 'http://localhost:8080/property-portal');

define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');


$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;padding:20px;color:red;'>
        <h2>Database Connection Failed</h2>
        <p>" . $conn->connect_error . "</p>
        <p>Please open <b>db.php</b> and update your DB_USER and DB_PASS.</p>
    </div>");
}


$conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db(DB_NAME);




$conn->query("CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(100) NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL,
    `phone`      VARCHAR(20),
    `role`       ENUM('buyer','seller','admin') DEFAULT 'buyer',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");


$conn->query("CREATE TABLE IF NOT EXISTS `properties` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `seller_id`   INT NOT NULL,
    `title`       VARCHAR(200) NOT NULL,
    `description` TEXT,
    `type`        ENUM('rent','sale') NOT NULL,
    `category`    ENUM('apartment','house','villa','plot','commercial') NOT NULL,
    `price`       DECIMAL(12,2) NOT NULL,
    `city`        VARCHAR(100) NOT NULL,
    `address`     TEXT,
    `area_sqft`   INT DEFAULT 0,
    `bedrooms`    INT DEFAULT 0,
    `bathrooms`   INT DEFAULT 0,
    `status`      ENUM('pending','approved','rejected') DEFAULT 'pending',
    `views`       INT DEFAULT 0,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");


$conn->query("CREATE TABLE IF NOT EXISTS `property_images` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `image_path`  VARCHAR(255) NOT NULL,
    `is_primary`  TINYINT(1) DEFAULT 0
)");

$conn->query("CREATE TABLE IF NOT EXISTS `amenities` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `property_id`  INT NOT NULL UNIQUE,
    `has_parking`  TINYINT(1) DEFAULT 0,
    `has_wifi`     TINYINT(1) DEFAULT 0,
    `has_gym`      TINYINT(1) DEFAULT 0,
    `has_pool`     TINYINT(1) DEFAULT 0,
    `is_furnished` TINYINT(1) DEFAULT 0,
    `has_security` TINYINT(1) DEFAULT 0
)");


$conn->query("CREATE TABLE IF NOT EXISTS `favourites` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT NOT NULL,
    `property_id` INT NOT NULL,
    `saved_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_fav` (`user_id`, `property_id`)
)");


$conn->query("CREATE TABLE IF NOT EXISTS `enquiries` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `buyer_id`    INT NOT NULL,
    `seller_id`   INT NOT NULL,
    `message`     TEXT NOT NULL,
    `reply`       TEXT,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");


$conn->query("CREATE TABLE IF NOT EXISTS `reviews` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `user_id`     INT NOT NULL,
    `rating`      INT NOT NULL,
    `comment`     TEXT,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_review` (`property_id`, `user_id`)
)");

// Notifications table
$conn->query("CREATE TABLE IF NOT EXISTS `notifications` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT NOT NULL,
    `title`       VARCHAR(200) NOT NULL,
    `message`     TEXT NOT NULL,
    `link`        VARCHAR(300) DEFAULT '',
    `is_read`     TINYINT(1) DEFAULT 0,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");




$adminCheck = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
if ($adminCheck->num_rows === 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (name, email, password, role)
                  VALUES ('Admin', 'admin@ghardhundo.com', '$hash', 'admin')");
}


function formatPrice($amount, $type = '') {
    $suffix = $type === 'rent' ? '/mo' : '';
    if ($amount >= 10000000) {
        return '₹' . number_format($amount / 10000000, 2) . ' Cr' . $suffix;
    } elseif ($amount >= 100000) {
        return '₹' . number_format($amount / 100000, 1) . 'L' . $suffix;
    } else {
        return '₹' . number_format($amount) . $suffix;
    }
}


function redirect($url, $msg = '', $type = 'success') {
    if ($msg) {
        $_SESSION['flash_msg'] = $msg;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit();
}


function isLoggedIn() {
    return isset($_SESSION['user_id']);
}


function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}


function requireLogin() {
    if (!isLoggedIn()) {
        redirect(SITE_URL . '/login.php', 'Please login to continue.', 'warning');
    }
}


function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}


function getPrimaryImage($conn, $property_id) {
    $res = $conn->query("SELECT image_path FROM property_images
                         WHERE property_id=$property_id AND is_primary=1 LIMIT 1");
    if ($res->num_rows > 0) {
        return UPLOAD_URL . $res->fetch_assoc()['image_path'];
    }
    // Return a placeholder if no image
    return SITE_URL . '/assets/no-image.svg';
}
