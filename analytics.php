<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Basic admin stats
$stats_stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM posts WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as posts_today,
        (SELECT COUNT(*) FROM marketplace) as total_products,
        (SELECT COUNT(*) FROM messages WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)) as messages_hour
");
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!-- Simple admin dashboard -->