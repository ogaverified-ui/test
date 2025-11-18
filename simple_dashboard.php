<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_user = getUser($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Connectify</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Simple Navigation -->
    <nav class="main-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-users"></i>
                <span>Connectify</span>
            </div>
            <div class="nav-user">
                <img src="assets/uploads/profiles/<?php echo $current_user['profile_picture'] ?: 'default.png'; ?>" 
                     alt="Profile" class="user-avatar">
                <span><?php echo htmlspecialchars($current_user['username']); ?></span>
            </div>
        </div>
    </nav>

    <div class="dashboard-container">
        <!-- Main Content Only -->
        <div class="dashboard-main">
            <div class="create-post-card">
                <h3>Welcome to Connectify!</h3>
                <p>Your dashboard is working correctly.</p>
                <div class="post-actions">
                    <a href="profile.php" class="primary-btn">My Profile</a>
                    <a href="users.php" class="secondary-btn">Find Friends</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>