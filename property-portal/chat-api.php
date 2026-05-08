<?php
// chat-api.php — Real 2-way Chat using MySQL database

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$action   = $_POST['action'] ?? $_GET['action'] ?? '';
$toUserId = (int)($_POST['to_user_id'] ?? $_GET['to_user_id'] ?? 0);
$fromId   = (int)$_SESSION['user_id'];

// ---- SEND Message ----
if ($action === 'send') {
    $message = trim($_POST['message'] ?? '');
    if (!$message || !$toUserId) {
        echo json_encode(['error' => 'Invalid']);
        exit();
    }
    $stmt = $conn->prepare("INSERT INTO messages (from_user_id, to_user_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $fromId, $toUserId, $message);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => $conn->error]);
    }
    exit();
}

// ---- FETCH Messages between two users ----
if ($action === 'fetch') {
    if (!$toUserId) { echo json_encode(['messages' => []]); exit(); }

    // Mark other user's messages to me as read
    $markStmt = $conn->prepare("UPDATE messages SET is_read=1 WHERE from_user_id=? AND to_user_id=?");
    $markStmt->bind_param('ii', $toUserId, $fromId);
    $markStmt->execute();

    // Get all messages between both users
    $stmt = $conn->prepare("
        SELECT m.id, m.from_user_id, m.message, m.is_read,
               DATE_FORMAT(m.created_at, '%h:%i %p') as time,
               u.name as from_name
        FROM messages m
        JOIN users u ON m.from_user_id = u.id
        WHERE (m.from_user_id=? AND m.to_user_id=?)
           OR (m.from_user_id=? AND m.to_user_id=?)
        ORDER BY m.created_at ASC
        LIMIT 100
    ");
    $stmt->bind_param('iiii', $fromId, $toUserId, $toUserId, $fromId);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            'from_id'   => (int)$row['from_user_id'],
            'from_name' => $row['from_name'],
            'message'   => htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8'),
            'time'      => $row['time'],
        ];
    }
    echo json_encode(['messages' => $messages]);
    exit();
}

// ---- UNREAD count (for badge) ----
if ($action === 'unread_count') {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE to_user_id=? AND is_read=0");
    $stmt->bind_param('i', $fromId);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['cnt'];
    echo json_encode(['count' => (int)$count]);
    exit();
}

// ---- GET USERS list ----
if ($action === 'get_users') {
    $myRole = $_SESSION['user_role'];

    if ($myRole === 'buyer') {
        $result = $conn->query("SELECT id, name, role FROM users WHERE role='seller' AND id != $fromId ORDER BY name");
    } else {
        $result = $conn->query("SELECT id, name, role FROM users WHERE id != $fromId ORDER BY role, name");
    }

    $users = [];
    while ($u = $result->fetch_assoc()) {
        // Unread count from this user
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE from_user_id=? AND to_user_id=? AND is_read=0");
        $stmt->bind_param('ii', $u['id'], $fromId);
        $stmt->execute();
        $unread = (int)$stmt->get_result()->fetch_assoc()['cnt'];

        // Last message preview
        $stmt2 = $conn->prepare("SELECT message FROM messages
            WHERE (from_user_id=? AND to_user_id=?) OR (from_user_id=? AND to_user_id=?)
            ORDER BY created_at DESC LIMIT 1");
        $stmt2->bind_param('iiii', $fromId, $u['id'], $u['id'], $fromId);
        $stmt2->execute();
        $lastMsg = $stmt2->get_result()->fetch_assoc();

        $users[] = [
            'id'       => (int)$u['id'],
            'name'     => $u['name'],
            'role'     => $u['role'],
            'initial'  => strtoupper(substr($u['name'], 0, 1)),
            'unread'   => $unread,
            'last_msg' => $lastMsg ? (strlen($lastMsg['message']) > 28 ? substr($lastMsg['message'], 0, 28) . '...' : $lastMsg['message']) : '',
        ];
    }

    // Users with unread messages come first
    usort($users, fn($a,$b) => $b['unread'] - $a['unread']);

    echo json_encode(['users' => $users]);
    exit();
}

echo json_encode(['error' => 'Invalid action']);
