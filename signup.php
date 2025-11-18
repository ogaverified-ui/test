<?php
include 'includes/config.php';
include 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = trim($_POST['full_name']);
    
    // Check if username or email exists
    $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_stmt->execute([$username, $email]);
    
    if ($check_stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
        exit;
    }
    
    // Handle profile picture upload
    $profile_picture = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $upload_result = uploadFile($_FILES['profile_picture'], 'profile');
        if ($upload_result['success']) {
            $profile_picture = $upload_result['file_name'];
        }
    }
    
    // Insert user
    $insert_stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, profile_picture) VALUES (?, ?, ?, ?, ?)");
    
    if ($insert_stmt->execute([$username, $email, $password, $full_name, $profile_picture])) {
        $_SESSION['user_id'] = $pdo->lastInsertId();
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed']);
    }
    exit;
}
?>