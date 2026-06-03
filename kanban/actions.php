<?php
session_start();
require 'db.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

if ($action === 'register' || $action === 'login') {
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields required.']);
        exit;
    }

    if ($action === 'register') {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
            $stmt->execute([$email, password_hash($password, PASSWORD_BCRYPT)]);
            echo json_encode(['success' => true, 'message' => 'Account ready. Log in!']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Email already registered.']);
        }
        exit;
    } 
    
    if ($action === 'login') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            echo json_encode(['success' => true, 'user' => ['email' => $user['email']]]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid credentials.']);
        }
        exit;
    }
}

// SECURE SESSION WALL
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
$user_id = $_SESSION['user_id'];

if ($action === 'get_tasks') {
    $stmt = $pdo->prepare("SELECT * FROM kanban_tasks WHERE user_id = ? ORDER BY position ASC, created_at DESC");
    $stmt->execute([$user_id]);
    echo json_encode(['success' => true, 'tasks' => $stmt->fetchAll()]);
    exit;
}

if ($action === 'add_task') {
    $title = trim($data['title'] ?? '');
    $desc = trim($data['description'] ?? '');
    
    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Title is required.']);
        exit;
    }

    // Get position index count for 'todo' column
    $pStmt = $pdo->prepare("SELECT COUNT(*) FROM kanban_tasks WHERE user_id = ? AND board_status = 'todo'");
    $pStmt->execute([$user_id]);
    $nextPos = $pStmt->fetchColumn();

    $stmt = $pdo->prepare("INSERT INTO kanban_tasks (user_id, title, description, board_status, position) VALUES (?, ?, ?, 'todo', ?)");
    $stmt->execute([$user_id, $title, $desc, $nextPos]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'update_position') {
    $taskId = intval($data['task_id'] ?? 0);
    $targetStatus = $data['target_status'] ?? '';
    $newIndex = intval($data['new_index'] ?? 0);

    // 1. Pull details of the moving card
    $stmt = $pdo->prepare("SELECT board_status, position FROM kanban_tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$taskId, $user_id]);
    $movingCard = $stmt->fetch();

    if (!$movingCard) {
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        exit;
    }

    $oldStatus = $movingCard['board_status'];
    $oldIndex = $movingCard['position'];

    $pdo->beginTransaction();

    if ($oldStatus === $targetStatus) {
        // Shifting positions within the same column
        if ($oldIndex < $newIndex) {
            $pdo->prepare("UPDATE kanban_tasks SET position = position - 1 WHERE user_id = ? AND board_status = ? AND position > ? AND position <= ?")
                ->execute([$user_id, $targetStatus, $oldIndex, $newIndex]);
        } else {
            $pdo->prepare("UPDATE kanban_tasks SET position = position + 1 WHERE user_id = ? AND board_status = ? AND position >= ? AND position < ?")
                ->execute([$user_id, $targetStatus, $newIndex, $oldIndex]);
        }
    } else {
        // Moving across columns: fix indices of old column and make room in new column
        $pdo->prepare("UPDATE kanban_tasks SET position = position - 1 WHERE user_id = ? AND board_status = ? AND position > ?")
            ->execute([$user_id, $oldStatus, $oldIndex]);

        $pdo->prepare("UPDATE kanban_tasks SET position = position + 1 WHERE user_id = ? AND board_status = ? AND position >= ?")
            ->execute([$user_id, $targetStatus, $newIndex]);
    }

    // Apply absolute placement value to the card
    $pdo->prepare("UPDATE kanban_tasks SET board_status = ?, position = ? WHERE id = ? AND user_id = ?")
        ->execute([$targetStatus, $newIndex, $taskId, $user_id]);

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete_task') {
    $taskId = intval($data['id'] ?? 0);
    
    $stmt = $pdo->prepare("SELECT board_status, position FROM kanban_tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$taskId, $user_id]);
    $card = $stmt->fetch();

    if ($card) {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM kanban_tasks WHERE id = ? AND user_id = ?")->execute([$taskId, $user_id]);
        $pdo->prepare("UPDATE kanban_tasks SET position = position - 1 WHERE user_id = ? AND board_status = ? AND position > ?")
            ->execute([$user_id, $card['board_status'], $card['position']]);
        $pdo->commit();
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'check_session') {
    echo json_encode(['logged_in' => isset($_SESSION['user_id']), 'email' => $_SESSION['user_email'] ?? '']);
    exit;
}
?>