<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_user = getUser($user_id);

// Handle product creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_product'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category = trim($_POST['category']);
    
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $upload_result = uploadFile($_FILES['product_image'], 'marketplace');
        
        if ($upload_result['success']) {
            $stmt = $pdo->prepare("INSERT INTO marketplace (user_id, title, description, price, image_url, category) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $title, $description, $price, $upload_result['file_name'], $category])) {
                header('Location: marketplace.php?success=1');
                exit;
            }
        }
    }
}

// Handle product deletion
if (isset($_GET['delete_product'])) {
    $product_id = $_GET['delete_product'];
    $check_stmt = $pdo->prepare("SELECT id FROM marketplace WHERE id = ? AND user_id = ?");
    $check_stmt->execute([$product_id, $user_id]);
    
    if ($check_stmt->fetch()) {
        $delete_stmt = $pdo->prepare("DELETE FROM marketplace WHERE id = ?");
        $delete_stmt->execute([$product_id]);
        header('Location: marketplace.php?deleted=1');
        exit;
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Build query
$query = "SELECT m.*, u.username, u.profile_picture FROM marketplace m JOIN users u ON m.user_id = u.id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (m.title LIKE ? OR m.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $query .= " AND m.category = ?";
    $params[] = $category_filter;
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY m.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY m.price DESC";
        break;
    case 'oldest':
        $query .= " ORDER BY m.created_at ASC";
        break;
    default: // newest
        $query .= " ORDER BY m.created_at DESC";
        break;
}

$products_stmt = $pdo->prepare($query);
$products_stmt->execute($params);
$products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique categories for filter
$categories_stmt = $pdo->prepare("SELECT DISTINCT category FROM marketplace WHERE category IS NOT NULL ORDER BY category");
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get user's products
$user_products_stmt = $pdo->prepare("SELECT * FROM marketplace WHERE user_id = ? ORDER BY created_at DESC");
$user_products_stmt->execute([$user_id]);
$user_products = $user_products_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace - Connectify</title>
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
                <a href="marketplace.php" class="nav-link active">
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

    <div class="marketplace-container">
        <!-- Marketplace Header -->
        <div class="marketplace-header">
            <div class="marketplace-hero">
                <h1><i class="fas fa-store"></i> Marketplace</h1>
                <p>Buy and sell items within your community</p>
                <button class="primary-btn large-btn" onclick="toggleProductForm()">
                    <i class="fas fa-plus"></i> Sell Something
                </button>
            </div>

            <!-- Success Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span>Product listed successfully!</span>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span>Product deleted successfully!</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Search and Filters -->
        <div class="marketplace-filters">
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category); ?>" 
                                        <?php echo $category_filter === $category ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select name="sort">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    
                    <?php if (!empty($search) || !empty($category_filter)): ?>
                        <a href="marketplace.php" class="clear-btn">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Create Product Form -->
        <div id="productForm" class="product-form-modal" style="display: none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-tag"></i> List New Item</h3>
                    <button class="close-modal" onclick="toggleProductForm()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form method="POST" enctype="multipart/form-data" class="modal-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Title *</label>
                            <input type="text" name="title" placeholder="What are you selling?" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Price ($) *</label>
                            <input type="number" name="price" placeholder="0.00" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Category *</label>
                        <input type="text" name="category" placeholder="e.g., Electronics, Furniture, Clothing" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" placeholder="Describe your item..." rows="4" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="file-upload-label large-upload">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Click to upload product image</span>
                            <small>Recommended: Square image, max 5MB</small>
                            <input type="file" name="product_image" accept="image/*" required>
                        </label>
                        <div class="file-preview" id="productImagePreview"></div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="secondary-btn" onclick="toggleProductForm()">Cancel</button>
                        <button type="submit" name="create_product" class="primary-btn">
                            <i class="fas fa-check"></i> List Item
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="marketplace-content">
            <?php if (empty($products)): ?>
                <div class="empty-marketplace">
                    <i class="fas fa-store-slash"></i>
                    <h3>No Products Found</h3>
                    <p><?php echo empty($search) && empty($category_filter) ? 'Be the first to list an item!' : 'Try different search terms or filters.'; ?></p>
                    <button class="primary-btn" onclick="toggleProductForm()">
                        <i class="fas fa-plus"></i> List First Item
                    </button>
                </div>
            <?php else: ?>
                <div class="products-header">
                    <h3><?php echo count($products); ?> Product<?php echo count($products) !== 1 ? 's' : ''; ?> Available</h3>
                    <div class="view-options">
                        <button class="view-btn active" data-view="grid">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="view-btn" data-view="list">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>

                <div class="products-grid" id="productsView">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="assets/uploads/marketplace/<?php echo $product['image_url']; ?>" 
                                     alt="<?php echo htmlspecialchars($product['title']); ?>">
                                <div class="product-actions">
                                    <?php if ($product['user_id'] == $user_id): ?>
                                        <button class="action-btn delete-btn" 
                                                onclick="deleteProduct(<?php echo $product['id']; ?>)"
                                                title="Delete Product">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="action-btn favorite-btn" title="Add to Favorites">
                                            <i class="far fa-heart"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="product-info">
                                <h4 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h4>
                                <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                                
                                <div class="product-meta">
                                    <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                                    <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                                </div>
                                
                                <div class="product-seller">
                                    <img src="assets/uploads/profiles/<?php echo $product['profile_picture'] ?: 'default.png'; ?>" 
                                         alt="Seller" class="seller-avatar">
                                    <span class="seller-name"><?php echo htmlspecialchars($product['username']); ?></span>
                                    <span class="product-time"><?php echo time_ago($product['created_at']); ?></span>
                                </div>
                                
                                <div class="product-actions-bottom">
                                    <button class="contact-btn" onclick="contactSeller(<?php echo $product['user_id']; ?>, '<?php echo htmlspecialchars($product['title']); ?>')">
                                        <i class="fas fa-comment"></i> Contact Seller
                                    </button>
                                    <button class="interest-btn">
                                        <i class="fas fa-star"></i> Interested
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- My Products Section -->
        <?php if (!empty($user_products)): ?>
            <div class="my-products-section">
                <div class="section-header">
                    <h3><i class="fas fa-box"></i> My Listed Items</h3>
                    <span class="items-count"><?php echo count($user_products); ?> item<?php echo count($user_products) !== 1 ? 's' : ''; ?></span>
                </div>
                
                <div class="my-products-grid">
                    <?php foreach ($user_products as $product): ?>
                        <div class="my-product-card">
                            <img src="assets/uploads/marketplace/<?php echo $product['image_url']; ?>" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>" class="my-product-image">
                            <div class="my-product-info">
                                <h5><?php echo htmlspecialchars($product['title']); ?></h5>
                                <div class="my-product-meta">
                                    <span class="my-product-price">$<?php echo number_format($product['price'], 2); ?></span>
                                    <span class="my-product-time">Listed <?php echo time_ago($product['created_at']); ?></span>
                                </div>
                                <div class="my-product-actions">
                                    <button class="action-btn edit-btn" title="Edit Product">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn delete-btn" 
                                            onclick="deleteProduct(<?php echo $product['id']; ?>)" 
                                            title="Delete Product">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleProductForm() {
            const modal = document.getElementById('productForm');
            modal.style.display = modal.style.display === 'flex' ? 'none' : 'flex';
        }

        function deleteProduct(productId) {
            if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                window.location.href = `marketplace.php?delete_product=${productId}`;
            }
        }

        function contactSeller(sellerId, productTitle) {
            window.location.href = `chat.php?user_id=${sellerId}`;
        }

        // File preview for product image
        document.querySelector('input[name="product_image"]')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('productImagePreview');
            
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB');
                    this.value = '';
                    preview.innerHTML = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="preview-image large">
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" onclick="clearProductImage()" class="clear-preview">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            }
        });

        function clearProductImage() {
            document.querySelector('input[name="product_image"]').value = '';
            document.getElementById('productImagePreview').innerHTML = '';
        }

        // View toggle
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const view = this.getAttribute('data-view');
                const productsView = document.getElementById('productsView');
                productsView.className = `products-${view}`;
            });
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('productForm');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }

        // Auto-hide success messages
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>