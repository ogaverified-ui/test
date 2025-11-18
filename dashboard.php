<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_user = getUser($user_id);

// Get posts from followed users and current user
$posts_stmt = $pdo->prepare("
    SELECT p.*, u.username, u.profile_picture,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
           EXISTS(SELECT 1 FROM likes WHERE post_id = p.id AND user_id = ?) as user_liked
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.user_id IN (
        SELECT following_id FROM follows WHERE follower_id = ?
    ) OR p.user_id = ?
    ORDER BY p.created_at DESC
    LIMIT 20
");
$posts_stmt->execute([$user_id, $user_id, $user_id]);
$posts = $posts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get suggested users
$suggested_users_stmt = $pdo->prepare("
    SELECT u.* 
    FROM users u 
    WHERE u.id != ? 
    AND u.id NOT IN (
        SELECT following_id FROM follows WHERE follower_id = ?
    )
    ORDER BY RAND() 
    LIMIT 4
");
$suggested_users_stmt->execute([$user_id, $user_id]);
$suggested_users = $suggested_users_stmt->fetchAll(PDO::FETCH_ASSOC);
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
                <a href="dashboard.php" class="nav-link active">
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

    <div class="dashboard-container">
        <!-- Left Sidebar -->
        <div class="dashboard-sidebar">
            <!-- User Profile Card -->
            <div class="profile-card">
                <div class="profile-cover"></div>
                <div class="profile-info">
                    <img src="assets/uploads/profiles/<?php echo $current_user['profile_picture'] ?: 'default.png'; ?>" 
                         alt="Profile" class="profile-avatar">
                    <h3><?php echo htmlspecialchars($current_user['full_name']); ?></h3>
                    <p>@<?php echo htmlspecialchars($current_user['username']); ?></p>
                </div>
                
                <div class="profile-stats">
                    <div class="stat">
                        <strong><?php 
                            $post_count = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
                            $post_count->execute([$user_id]);
                            echo $post_count->fetchColumn();
                        ?></strong>
                        <span>Posts</span>
                    </div>
                    <div class="stat">
                        <strong><?php 
                            $following = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
                            $following->execute([$user_id]);
                            echo $following->fetchColumn();
                        ?></strong>
                        <span>Following</span>
                    </div>
                    <div class="stat">
                        <strong><?php 
                            $followers = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
                            $followers->execute([$user_id]);
                            echo $followers->fetchColumn();
                        ?></strong>
                        <span>Followers</span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>Quick Actions</h3>
                <a href="profile.php" class="action-btn">
                    <i class="fas fa-edit"></i>
                    <span>Edit Profile</span>
                </a>
                <a href="users.php" class="action-btn">
                    <i class="fas fa-user-plus"></i>
                    <span>Find Friends</span>
                </a>
                <a href="marketplace.php?showForm=true" class="action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <span>Sell Item</span>
                </a>
            </div>

            <!-- Suggested Users -->
            <div class="suggested-users">
                <h3>People You May Know</h3>
                <?php foreach ($suggested_users as $user): ?>
                    <div class="suggested-user">
                        <img src="assets/uploads/profiles/<?php echo $user['profile_picture'] ?: 'default.png'; ?>" 
                             alt="Profile" class="user-avatar-sm">
                        <div class="user-info">
                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                            <span>@<?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                        <button class="follow-btn-sm" onclick="followUser(<?php echo $user['id']; ?>)">
                            <i class="fas fa-user-plus"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main Content -->
        <div class="dashboard-main">
            <!-- Create Post Card -->
            <div class="create-post-card">
                <div class="post-header">
                    <img src="assets/uploads/profiles/<?php echo $current_user['profile_picture'] ?: 'default.png'; ?>" 
                         alt="Profile" class="user-avatar">
                    <input type="text" placeholder="What's on your mind, <?php echo htmlspecialchars($current_user['username']); ?>?" 
                           onclick="togglePostModal()">
                </div>
                
                <div class="post-actions">
                    <button class="post-action-btn" onclick="togglePostModal()">
                        <i class="fas fa-image" style="color: #45bd62;"></i>
                        <span>Photo/Video</span>
                    </button>
                    <button class="post-action-btn">
                        <i class="fas fa-smile" style="color: #f7b928;"></i>
                        <span>Feeling</span>
                    </button>
                </div>
            </div>

            <!-- Posts Feed -->
            <div class="posts-feed">
                <?php if (empty($posts)): ?>
                    <div class="empty-state">
                        <i class="fas fa-newspaper"></i>
                        <h3>No Posts Yet</h3>
                        <p>Follow some users or create your first post to see content here!</p>
                        <button class="primary-btn" onclick="togglePostModal()">Create First Post</button>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): 
                        $time_left = strtotime($post['expires_at']) - time();
                        $hours_left = max(0, floor($time_left / 3600));
                    ?>
                        <div class="post-card" data-post="<?php echo $post['id']; ?>">
                            <div class="post-header">
                                <img src="assets/uploads/profiles/<?php echo $post['profile_picture'] ?: 'default.png'; ?>" 
                                     alt="Profile" class="user-avatar">
                                <div class="post-user-info">
                                    <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                                    <span><?php echo time_ago($post['created_at']); ?></span>
                                </div>
                                <div class="post-options">
                                    <i class="fas fa-ellipsis-h"></i>
                                </div>
                            </div>
                            
                            <?php if ($post['caption']): ?>
                                <div class="post-caption">
                                    <p><?php echo htmlspecialchars($post['caption']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($post['media_url']): ?>
                                <div class="post-media">
                                    <?php if ($post['media_type'] === 'photo'): ?>
                                        <img src="assets/uploads/posts/<?php echo $post['media_url']; ?>" 
                                             alt="Post" class="media-content">
                                    <?php else: ?>
                                        <video controls class="media-content">
                                            <source src="assets/uploads/posts/<?php echo $post['media_url']; ?>" type="video/mp4">
                                        </video>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="post-stats">
                                <span class="stat-item">
                                    <i class="fas fa-heart"></i>
                                    <?php echo $post['like_count']; ?> likes
                                </span>
                                <span class="stat-item">
                                    <i class="fas fa-comment"></i>
                                    <?php echo $post['comment_count']; ?> comments
                                </span>
                                <span class="expiry-badge">
                                    <i class="fas fa-clock"></i>
                                    Expires in <?php echo $hours_left; ?>h
                                </span>
                            </div>
                            
                            <div class="post-actions">
                                <button class="post-action <?php echo $post['user_liked'] ? 'liked' : ''; ?>" 
                                        onclick="likePost(<?php echo $post['id']; ?>)">
                                    <i class="fas fa-heart"></i>
                                    <span>Like</span>
                                </button>
                                <button class="post-action" onclick="toggleComments(<?php echo $post['id']; ?>)">
                                    <i class="fas fa-comment"></i>
                                    <span>Comment</span>
                                </button>
                                <button class="post-action" onclick="sharePost(<?php echo $post['id']; ?>)">
                                    <i class="fas fa-share"></i>
                                    <span>Share</span>
                                </button>
                            </div>
                            
                            <!-- Comments Section -->
                            <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display: none;">
                                <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                                    <!-- Comments loaded via AJAX -->
                                </div>
                                <div class="comment-input">
                                    <input type="text" placeholder="Write a comment..." 
                                           onkeypress="postComment(event, <?php echo $post['id']; ?>)">
                                    <button class="comment-btn">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Create Post Modal -->
    <div id="postModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create Post</h3>
                <button class="close-modal" onclick="togglePostModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="postForm" enctype="multipart/form-data" class="modal-form">
                <div class="form-group">
                    <textarea name="caption" placeholder="What's on your mind?" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label class="file-upload-label modal-upload">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>Add Photo/Video</span>
                        <input type="file" name="media" accept="image/*,video/*" required>
                    </label>
                    <div class="file-preview" id="postFilePreview"></div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="secondary-btn" onclick="togglePostModal()">Cancel</button>
                    <button type="submit" class="primary-btn">Post</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/posts.js"></script>
    <script>
        function togglePostModal() {
            const modal = document.getElementById('postModal');
            modal.style.display = modal.style.display === 'flex' ? 'none' : 'flex';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('postModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }

        // Post form handling
        document.getElementById('postForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('ajax/upload_post.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    togglePostModal();
                    location.reload();
                } else {
                    alert(data.message || 'Failed to create post');
                }
            });
        });

        // File preview for post modal
        document.querySelector('input[name="media"]').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('postFilePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="preview-image">
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" onclick="clearPostImage()" class="clear-preview">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            }
        });

        function clearPostImage() {
            document.querySelector('input[name="media"]').value = '';
            document.getElementById('postFilePreview').innerHTML = '';
        }
    </script>
</body>
</html>