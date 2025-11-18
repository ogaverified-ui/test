<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$current_user_id = $_SESSION['user_id'];
$current_user = getUser($current_user_id);

// Get chat users (people you follow and who follow you back)
$chat_users_stmt = $pdo->prepare("
    SELECT u.*, 
           (SELECT message FROM messages 
            WHERE (sender_id = u.id AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = u.id) 
            ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM messages 
            WHERE (sender_id = u.id AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = u.id) 
            ORDER BY created_at DESC LIMIT 1) as last_message_time
    FROM users u 
    WHERE u.id IN (
        SELECT following_id FROM follows WHERE follower_id = ?
        UNION
        SELECT follower_id FROM follows WHERE following_id = ?
    )
    AND u.id != ?
    ORDER BY CASE WHEN last_message_time IS NULL THEN 1 ELSE 0 END, last_message_time DESC
");
$chat_users_stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id]);
$chat_users = $chat_users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get messages with a specific user if selected
$selected_user_id = $_GET['user_id'] ?? null;
$messages = [];
$selected_user = null;

if ($selected_user_id) {
    // Get selected user info
    $selected_user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $selected_user_stmt->execute([$selected_user_id]);
    $selected_user = $selected_user_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get messages
    $messages_stmt = $pdo->prepare("
        SELECT m.*, u.username, u.profile_picture 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $messages_stmt->execute([$current_user_id, $selected_user_id, $selected_user_id, $current_user_id]);
    $messages = $messages_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Update online status
    $update_online = $pdo->prepare("INSERT INTO online_users (user_id, last_activity, chatting_with) VALUES (?, NOW(), ?) 
                                   ON DUPLICATE KEY UPDATE last_activity = NOW(), chatting_with = ?");
    $update_online->execute([$current_user_id, $selected_user_id, $selected_user_id]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Connectify</title>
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
                <a href="chat.php" class="nav-link active">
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

    <div class="chat-main-container">
        <!-- Chat Sidebar -->
        <div class="chat-sidebar">
            <div class="chat-sidebar-header">
                <h2><i class="fas fa-comments"></i> Messages</h2>
                <button class="new-chat-btn" onclick="openNewChatModal()">
                    <i class="fas fa-edit"></i>
                </button>
            </div>
            
            <div class="chat-search">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search conversations..." id="chatSearch">
            </div>
            
            <div class="chat-users-list">
                <?php if (empty($chat_users)): ?>
                    <div class="no-conversations">
                        <i class="fas fa-comment-slash"></i>
                        <h3>No Conversations</h3>
                        <p>Start chatting with people you follow!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($chat_users as $user): 
                        $last_message = $user['last_message'];
                        $last_time = $user['last_message_time'];
                        $is_online = false;
                        
                        if ($last_time) {
                            $online_check = $pdo->prepare("SELECT id FROM online_users WHERE user_id = ? AND last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
                            $online_check->execute([$user['id']]);
                            $is_online = $online_check->fetch() ? true : false;
                        }
                    ?>
                        <div class="chat-user-item <?php echo $selected_user_id == $user['id'] ? 'active' : ''; ?>" 
                             onclick="selectUser(<?php echo $user['id']; ?>)">
                            <div class="chat-user-avatar">
                                <img src="assets/uploads/profiles/<?php echo $user['profile_picture'] ?: 'default.png'; ?>" 
                                     alt="Profile" class="user-avatar">
                                <?php if ($is_online): ?>
                                    <span class="online-indicator"></span>
                                <?php endif; ?>
                            </div>
                            <div class="chat-user-info">
                                <div class="chat-user-header">
                                    <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                    <?php if ($last_time): ?>
                                        <span class="message-time"><?php echo time_ago($last_time); ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="last-message">
                                    <?php if ($last_message): ?>
                                        <?php echo strlen($last_message) > 50 ? substr($last_message, 0, 50) . '...' : $last_message; ?>
                                    <?php else: ?>
                                        <em>Start a conversation...</em>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chat Main Area -->
        <div class="chat-main-area">
            <?php if ($selected_user_id && $selected_user): ?>
                <!-- Chat Header -->
                <div class="chat-header">
                    <div class="chat-partner-info">
                        <img src="assets/uploads/profiles/<?php echo $selected_user['profile_picture'] ?: 'default.png'; ?>" 
                             alt="Profile" class="user-avatar">
                        <div class="partner-details">
                            <strong><?php echo htmlspecialchars($selected_user['full_name']); ?></strong>
                            <span class="partner-status" id="partnerStatus">
                                <?php
                                $online_check = $pdo->prepare("SELECT id FROM online_users WHERE user_id = ? AND last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
                                $online_check->execute([$selected_user_id]);
                                echo $online_check->fetch() ? 'Online' : 'Offline';
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="chat-actions">
                        <button class="chat-action-btn">
                            <i class="fas fa-phone"></i>
                        </button>
                        <button class="chat-action-btn">
                            <i class="fas fa-video"></i>
                        </button>
                        <button class="chat-action-btn">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
                </div>

                <!-- Chat Messages -->
                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($messages)): ?>
                        <div class="no-messages">
                            <i class="fas fa-comments"></i>
                            <h3>No messages yet</h3>
                            <p>Send a message to start the conversation!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $message): ?>
                            <div class="message <?php echo $message['sender_id'] == $current_user_id ? 'sent' : 'received'; ?>" 
                                 data-message-id="<?php echo $message['id']; ?>">
                                <div class="message-content">
                                    <p><?php echo htmlspecialchars($message['message']); ?></p>
                                    <?php if ($message['is_edited']): ?>
                                        <small class="edited-indicator">(edited)</small>
                                    <?php endif; ?>
                                </div>
                                <div class="message-meta">
                                    <span class="message-time"><?php echo date('h:i A', strtotime($message['created_at'])); ?></span>
                                    <?php if ($message['sender_id'] == $current_user_id): ?>
                                        <div class="message-actions">
                                            <button class="message-action-btn" onclick="editMessage(<?php echo $message['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="message-action-btn" onclick="deleteMessage(<?php echo $message['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Typing Indicator -->
                <div class="typing-indicator" id="typingIndicator" style="display: none;">
                    <div class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <span><?php echo htmlspecialchars($selected_user['full_name']); ?> is typing...</span>
                </div>

                <!-- Chat Input -->
                <div class="chat-input-container">
                    <div class="chat-input-actions">
                        <button class="input-action-btn">
                            <i class="fas fa-smile"></i>
                        </button>
                        <button class="input-action-btn">
                            <i class="fas fa-paperclip"></i>
                        </button>
                    </div>
                    <div class="chat-input-wrapper">
                        <input type="text" placeholder="Type a message..." id="messageInput" 
                               onkeydown="handleKeyDown(event, <?php echo $selected_user_id; ?>)">
                        <button class="send-btn" onclick="sendMessage(<?php echo $selected_user_id; ?>)">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <!-- No Chat Selected -->
                <div class="no-chat-selected">
                    <div class="no-chat-content">
                        <i class="fas fa-comments"></i>
                        <h2>Your Messages</h2>
                        <p>Select a conversation from the sidebar or start a new chat</p>
                        <button class="primary-btn" onclick="openNewChatModal()">
                            <i class="fas fa-edit"></i> Start New Chat
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- New Chat Modal -->
    <div id="newChatModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>New Conversation</h3>
                <button class="close-modal" onclick="closeNewChatModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="modal-search">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search users..." id="newChatSearch">
                </div>
                <div class="user-list" id="newChatUserList">
                    <!-- Users will be loaded here via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/chat.js"></script>
    <script>
        let currentChatUser = <?php echo $selected_user_id ?: 'null'; ?>;
        let typingTimer = null;
        const TYPING_TIMEOUT = 1000;

        function selectUser(userId) {
            window.location.href = `chat.php?user_id=${userId}`;
        }

        function openNewChatModal() {
            document.getElementById('newChatModal').style.display = 'flex';
            loadUsersForNewChat();
        }

        function closeNewChatModal() {
            document.getElementById('newChatModal').style.display = 'none';
        }

        function handleKeyDown(event, receiverId) {
            if (event.key === 'Enter') {
                sendMessage(receiverId);
            } else {
                // User is typing
                updateTypingStatus(receiverId, true);
                
                // Clear existing timer
                if (typingTimer) {
                    clearTimeout(typingTimer);
                }
                
                // Set timer to stop typing indicator
                typingTimer = setTimeout(() => {
                    updateTypingStatus(receiverId, false);
                }, TYPING_TIMEOUT);
            }
        }

        function updateTypingStatus(receiverId, isTyping) {
            fetch('ajax/update_typing.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    receiver_id: receiverId,
                    is_typing: isTyping
                })
            });
        }

        function sendMessage(receiverId) {
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (message) {
                fetch('ajax/send_message.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        receiver_id: receiverId,
                        message: message
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messageInput.value = '';
                        updateTypingStatus(receiverId, false);
                        // Message will be added via real-time update
                    }
                });
            }
        }

        function loadUsersForNewChat() {
            fetch('ajax/get_users_for_chat.php')
                .then(response => response.json())
                .then(data => {
                    const userList = document.getElementById('newChatUserList');
                    if (data.success) {
                        userList.innerHTML = data.users.map(user => `
                            <div class="user-list-item" onclick="startChatWith(${user.id})">
                                <img src="assets/uploads/profiles/${user.profile_picture || 'default.png'}" 
                                     alt="Profile" class="user-avatar">
                                <div class="user-list-info">
                                    <strong>${user.full_name}</strong>
                                    <span>@${user.username}</span>
                                </div>
                            </div>
                        `).join('');
                    }
                });
        }

        function startChatWith(userId) {
            selectUser(userId);
            closeNewChatModal();
        }

        // Real-time updates
        function checkForUpdates() {
            if (!currentChatUser) return;
            
            // Check for new messages
            const lastMessageTime = getLastMessageTime();
            fetch(`ajax/get_new_messages.php?user_id=${currentChatUser}&after=${lastMessageTime}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.messages.length > 0) {
                        data.messages.forEach(message => {
                            addMessageToChat(message, false);
                        });
                        scrollToBottom();
                    }
                });
            
            // Check typing status
            fetch(`ajax/check_typing.php?user_id=${currentChatUser}`)
                .then(response => response.json())
                .then(data => {
                    const typingIndicator = document.getElementById('typingIndicator');
                    if (data.is_typing) {
                        typingIndicator.style.display = 'flex';
                    } else {
                        typingIndicator.style.display = 'none';
                    }
                });
            
            // Check online status
            fetch(`ajax/check_online.php?user_id=${currentChatUser}`)
                .then(response => response.json())
                .then(data => {
                    const statusElement = document.getElementById('partnerStatus');
                    statusElement.textContent = data.is_online ? 'Online' : 'Offline';
                    statusElement.className = `partner-status ${data.is_online ? 'online' : 'offline'}`;
                });
        }

        function addMessageToChat(message, isSent) {
            const chatMessages = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isSent ? 'sent' : 'received'}`;
            messageDiv.setAttribute('data-message-id', message.id);
            
            messageDiv.innerHTML = `
                <div class="message-content">
                    <p>${message.message}</p>
                    ${message.is_edited ? '<small class="edited-indicator">(edited)</small>' : ''}
                </div>
                <div class="message-meta">
                    <span class="message-time">${formatTime(message.created_at)}</span>
                    ${isSent ? `
                        <div class="message-actions">
                            <button class="message-action-btn" onclick="editMessage(${message.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="message-action-btn" onclick="deleteMessage(${message.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    ` : ''}
                </div>
            `;
            
            chatMessages.appendChild(messageDiv);
        }

        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: true 
            });
        }

        function getLastMessageTime() {
            const messages = document.querySelectorAll('.message');
            if (messages.length === 0) return '0';
            return messages[messages.length - 1].getAttribute('data-message-id') || '0';
        }

        // Check for updates every 2 seconds
        setInterval(checkForUpdates, 2000);

        // Scroll to bottom on page load
        document.addEventListener('DOMContentLoaded', function() {
            scrollToBottom();
        });
    </script>
</body>
</html>