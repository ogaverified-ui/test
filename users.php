<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$current_user_id = $_SESSION['user_id'];
$current_user = getUser($current_user_id);

// Handle follow/unfollow actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'follow') {
        $target_user_id = $_POST['user_id'];
        $check_stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $check_stmt->execute([$current_user_id, $target_user_id]);
        
        if (!$check_stmt->fetch()) {
            $insert_stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
            $insert_stmt->execute([$current_user_id, $target_user_id]);
        }
    } elseif ($_POST['action'] === 'unfollow') {
        $target_user_id = $_POST['user_id'];
        $delete_stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $delete_stmt->execute([$current_user_id, $target_user_id]);
    }
    header('Location: users.php');
    exit;
}

// Get search parameters
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';

// Build query to get users
$query = "SELECT u.*, 
                 (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as followers_count,
                 (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as posts_count,
                 EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
          FROM users u 
          WHERE u.id != ?";
$params = [$current_user_id, $current_user_id];

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Apply filters
switch ($filter) {
    case 'popular':
        $query .= " ORDER BY followers_count DESC";
        break;
    case 'active':
        $query .= " ORDER BY posts_count DESC";
        break;
    case 'new':
        $query .= " ORDER BY u.created_at DESC";
        break;
    default: // all
        $query .= " ORDER BY u.username ASC";
        break;
}

$users_stmt = $pdo->prepare($query);
$users_stmt->execute($params);
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get suggested users (people you might know)
$suggested_stmt = $pdo->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as followers_count,
           EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
    FROM users u 
    WHERE u.id != ? 
    AND u.id NOT IN (
        SELECT following_id FROM follows WHERE follower_id = ?
    )
    ORDER BY RAND() 
    LIMIT 6
");
$suggested_stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
$suggested_users = $suggested_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user stats
$following_count = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
$following_count->execute([$current_user_id]);
$following_count = $following_count->fetchColumn();

$followers_count = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$followers_count->execute([$current_user_id]);
$followers_count = $followers_count->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discover People - Connectify</title>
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
                <a href="users.php" class="nav-link active">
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

    <div class="discover-container">
        <!-- Discover Header -->
        <div class="discover-header">
            <div class="discover-hero">
                <h1><i class="fas fa-compass"></i> Discover People</h1>
                <p>Connect with amazing people in your community</p>
                
                <div class="user-stats">
                    <div class="user-stat">
                        <strong><?php echo $following_count; ?></strong>
                        <span>Following</span>
                    </div>
                    <div class="user-stat">
                        <strong><?php echo $followers_count; ?></strong>
                        <span>Followers</span>
                    </div>
                    <div class="user-stat">
                        <strong><?php echo count($users); ?></strong>
                        <span>People to Discover</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="discover-filters">
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search by name or username..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="filter">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Users</option>
                            <option value="popular" <?php echo $filter === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                            <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Most Active</option>
                            <option value="new" <?php echo $filter === 'new' ? 'selected' : ''; ?>>New Users</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                    
                    <?php if (!empty($search) || $filter !== 'all'): ?>
                        <a href="users.php" class="clear-btn">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Suggested Users -->
        <?php if (!empty($suggested_users) && empty($search)): ?>
            <div class="suggested-section">
                <div class="section-header">
                    <h3><i class="fas fa-user-plus"></i> People You May Know</h3>
                    <p>Based on your connections and activity</p>
                </div>
                
                <div class="suggested-grid">
                    <?php foreach ($suggested_users as $user): ?>
                        <div class="suggested-card">
                            <div class="suggested-cover"></div>
                            <div class="suggested-info">
                                <img src="assets/uploads/profiles/<?php echo $user['profile_picture'] ?: 'default.png'; ?>" 
                                     alt="Profile" class="suggested-avatar">
                                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                <p>@<?php echo htmlspecialchars($user['username']); ?></p>
                                
                                <div class="user-stats-small">
                                    <span><i class="fas fa-users"></i> <?php echo $user['followers_count']; ?> followers</span>
                                    <span><i class="fas fa-image"></i> <?php echo $user['posts_count'] ?? 0; ?> posts</span>
                                </div>
                                
                                <form method="POST" class="follow-form">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if ($user['is_following']): ?>
                                        <button type="submit" name="action" value="unfollow" class="follow-btn following">
                                            <i class="fas fa-check"></i> Following
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="follow" class="follow-btn">
                                            <i class="fas fa-user-plus"></i> Follow
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- All Users Grid -->
        <div class="users-section">
            <div class="section-header">
                <h3>
                    <i class="fas fa-users"></i> 
                    <?php if (!empty($search)): ?>
                        Search Results for "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        All Users
                    <?php endif; ?>
                    <span class="users-count">(<?php echo count($users); ?> users)</span>
                </h3>
                
                <div class="view-options">
                    <button class="view-btn active" data-view="grid">
                        <i class="fas fa-th"></i>
                    </button>
                    <button class="view-btn" data-view="list">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>

            <?php if (empty($users)): ?>
                <div class="empty-users">
                    <i class="fas fa-user-slash"></i>
                    <h3>No Users Found</h3>
                    <p><?php echo empty($search) ? 'No users to display at the moment.' : 'No users found matching your search.'; ?></p>
                </div>
            <?php else: ?>
                <div class="users-grid" id="usersView">
                    <?php foreach ($users as $user): 
                        $is_online = false;
                        $online_check = $pdo->prepare("SELECT id FROM online_users WHERE user_id = ? AND last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
                        $online_check->execute([$user['id']]);
                        $is_online = $online_check->fetch() ? true : false;
                    ?>
                        <div class="user-card">
                            <div class="user-card-header">
                                <div class="user-avatar-container">
                                    <img src="assets/uploads/profiles/<?php echo $user['profile_picture'] ?: 'default.png'; ?>" 
                                         alt="Profile" class="user-card-avatar">
                                    <?php if ($is_online): ?>
                                        <span class="online-indicator"></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="user-actions">
                                    <form method="POST" class="follow-form">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <?php if ($user['is_following']): ?>
                                            <button type="submit" name="action" value="unfollow" class="follow-btn following">
                                                <i class="fas fa-check"></i> Following
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="follow" class="follow-btn">
                                                <i class="fas fa-user-plus"></i> Follow
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                    
                                    <a href="chat.php?user_id=<?php echo $user['id']; ?>" class="message-btn" title="Send Message">
                                        <i class="fas fa-comment"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <div class="user-card-info">
                                <h4 class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                <p class="user-username">@<?php echo htmlspecialchars($user['username']); ?></p>
                                
                                <div class="user-bio">
                                    <p>Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                                </div>
                                
                                <div class="user-stats">
                                    <div class="user-stat">
                                        <strong><?php echo $user['followers_count']; ?></strong>
                                        <span>Followers</span>
                                    </div>
                                    <div class="user-stat">
                                        <strong><?php echo $user['posts_count']; ?></strong>
                                        <span>Posts</span>
                                    </div>
                                </div>
                                
                                <div class="user-actions-bottom">
                                    <a href="profile.php?user_id=<?php echo $user['id']; ?>" class="profile-link">
                                        <i class="fas fa-eye"></i> View Profile
                                    </a>
                                    <span class="user-status <?php echo $is_online ? 'online' : 'offline'; ?>">
                                        <i class="fas fa-circle"></i>
                                        <?php echo $is_online ? 'Online' : 'Offline'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions-section">
            <div class="section-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            
            <div class="actions-grid">
                <a href="dashboard.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h4>Back to Feed</h4>
                    <p>Return to your dashboard</p>
                </a>
                
                <a href="profile.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-user-edit"></i>
                    </div>
                    <h4>Edit Profile</h4>
                    <p>Update your profile information</p>
                </a>
                
                <a href="marketplace.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <h4>Browse Marketplace</h4>
                    <p>Discover items for sale</p>
                </a>
                
                <a href="chat.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h4>Start Chat</h4>
                    <p>Message your connections</p>
                </a>
            </div>
        </div>
    </div>

    <script>
        // View toggle
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const view = this.getAttribute('data-view');
                const usersView = document.getElementById('usersView');
                usersView.className = `users-${view}`;
            });
        });

        // Follow button animation
        document.querySelectorAll('.follow-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const form = this.closest('form');
                const originalText = this.innerHTML;
                
                // Add loading state
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;
                
                // Submit form after animation
                setTimeout(() => {
                    form.submit();
                }, 500);
            });
        });

        // Search functionality
        const searchInput = document.querySelector('input[name="search"]');
        let searchTimer;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                this.closest('form').submit();
            }, 500);
        });

        // User card hover effects
        document.querySelectorAll('.user-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>