<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_user = getUser($user_id);

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile']) && canChangeProfile($user_id)) {
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
            $upload_result = uploadFile($_FILES['profile_picture'], 'profile');
            if ($upload_result['success']) {
                $update_stmt = $pdo->prepare("UPDATE users SET profile_picture = ?, profile_change_count = profile_change_count + 1, last_profile_change = CURDATE() WHERE id = ?");
                $update_stmt->execute([$upload_result['file_name'], $user_id]);
                header('Location: profile.php');
                exit;
            }
        }
    } elseif (isset($_POST['update_name']) && canChangeName($user_id)) {
        $new_name = trim($_POST['full_name']);
        $update_stmt = $pdo->prepare("UPDATE users SET full_name = ?, name_change_count = name_change_count + 1, last_name_change = CURDATE() WHERE id = ?");
        $update_stmt->execute([$new_name, $user_id]);
        header('Location: profile.php');
        exit;
    }
}

// Get user's posts
$user_posts_stmt = $pdo->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC");
$user_posts_stmt->execute([$user_id]);
$user_posts = $user_posts_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Connectify</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation Header -->
    <nav class="main-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-users"></i>
                <span>Connectify</span>
            </div>
            
            <div class="nav-search">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search Connectify...">
            </div>
            
            <div class="nav-links">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
                <a href="users.php" class="nav-link">
                    <i class="fas fa-compass"></i>
                    <span>Discover</span>
                </a>
                <a href="chat.php" class="nav-link">
                    <i class="fas fa-comments"></i>
                    <span>Messages</span>
                </a>
                <a href="marketplace.php" class="nav-link">
                    <i class="fas fa-store"></i>
                    <span>Marketplace</span>
                </a>
            </div>
            
            <div class="nav-user">
                <div class="user-dropdown">
                    <img src="assets/uploads/profiles/<?php echo $current_user['profile_picture'] ?: 'default.png'; ?>" 
                         alt="Profile" class="user-avatar">
                    <span><?php echo htmlspecialchars($current_user['username']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                    
                    <div class="dropdown-menu">
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>My Profile</span>
                        </a>
                        <a href="logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="profile-container">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-cover-section">
                <div class="profile-cover-large"></div>
                <div class="profile-main-info">
                    <img src="assets/uploads/profiles/<?php echo $current_user['profile_picture'] ?: 'default.png'; ?>" 
                         alt="Profile" class="profile-avatar-large">
                    <div class="profile-text">
                        <h1><?php echo htmlspecialchars($current_user['full_name']); ?></h1>
                        <p>@<?php echo htmlspecialchars($current_user['username']); ?></p>
                        <div class="profile-stats-large">
                            <div class="stat-large">
                                <strong><?php 
                                    $post_count = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
                                    $post_count->execute([$user_id]);
                                    echo $post_count->fetchColumn();
                                ?></strong>
                                <span>Posts</span>
                            </div>
                            <div class="stat-large">
                                <strong><?php 
                                    $following = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
                                    $following->execute([$user_id]);
                                    echo $following->fetchColumn();
                                ?></strong>
                                <span>Following</span>
                            </div>
                            <div class="stat-large">
                                <strong><?php 
                                    $followers = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
                                    $followers->execute([$user_id]);
                                    echo $followers->fetchColumn();
                                ?></strong>
                                <span>Followers</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Content -->
        <div class="profile-content">
            <!-- Edit Profile Section -->
            <div class="profile-edit-section">
                <div class="edit-card">
                    <h3><i class="fas fa-camera"></i> Update Profile Picture</h3>
                    <?php if (canChangeProfile($user_id)): ?>
                        <form method="POST" enctype="multipart/form-data" class="edit-form">
                            <div class="form-group">
                                <label class="file-upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>Choose New Profile Picture</span>
                                    <input type="file" name="profile_picture" accept="image/*" required>
                                </label>
                                <p class="form-help">You can change your profile picture 2 times per month</p>
                            </div>
                            <button type="submit" name="update_profile" class="primary-btn">
                                <i class="fas fa-save"></i> Update Picture
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="limit-message">
                            <i class="fas fa-info-circle"></i>
                            <p>You've reached your monthly limit for profile picture changes. You can change it again next month.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="edit-card">
                    <h3><i class="fas fa-edit"></i> Update Name</h3>
                    <?php if (canChangeName($user_id)): ?>
                        <form method="POST" class="edit-form">
                            <div class="form-group">
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($current_user['full_name']); ?>" 
                                       placeholder="Enter your full name" required>
                                <p class="form-help">You can change your name once per month</p>
                            </div>
                            <button type="submit" name="update_name" class="primary-btn">
                                <i class="fas fa-save"></i> Update Name
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="limit-message">
                            <i class="fas fa-info-circle"></i>
                            <p>You can change your name once per month. Come back next month to update it.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- User's Posts -->
            <div class="user-posts-section">
                <h3><i class="fas fa-images"></i> My Posts</h3>
                <?php if (empty($user_posts)): ?>
                    <div class="empty-state">
                        <i class="fas fa-camera"></i>
                        <h3>No Posts Yet</h3>
                        <p>You haven't created any posts yet. Share your first moment with the community!</p>
                        <a href="dashboard.php" class="primary-btn">Create First Post</a>
                    </div>
                <?php else: ?>
                    <div class="posts-grid">
                        <?php foreach ($user_posts as $post): 
                            $time_left = strtotime($post['expires_at']) - time();
                            $hours_left = max(0, floor($time_left / 3600));
                        ?>
                            <div class="post-grid-card">
                                <?php if ($post['media_type'] === 'photo'): ?>
                                    <img src="assets/uploads/posts/<?php echo $post['media_url']; ?>" 
                                         alt="Post" class="post-grid-image">
                                <?php else: ?>
                                    <div class="video-thumbnail">
                                        <i class="fas fa-play"></i>
                                        <video>
                                            <source src="assets/uploads/posts/<?php echo $post['media_url']; ?>" type="video/mp4">
                                        </video>
                                    </div>
                                <?php endif; ?>
                                <div class="post-grid-info">
                                    <p class="post-caption-preview"><?php echo htmlspecialchars($post['caption'] ?: 'No caption'); ?></p>
                                    <div class="post-grid-meta">
                                        <span class="post-time"><?php echo time_ago($post['created_at']); ?></span>
                                        <span class="expiry-time">Expires in <?php echo $hours_left; ?>h</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // File upload preview for profile picture
        document.querySelector('input[name="profile_picture"]')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Update the profile avatar preview
                    const avatar = document.querySelector('.profile-avatar-large');
                    avatar.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>