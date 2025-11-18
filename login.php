<?php 
include 'includes/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connectify - Welcome Back</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <!-- Left Side - Branding -->
        <div class="auth-left">
            <div class="brand-section">
                <div class="logo">
                    <i class="fas fa-users"></i>
                    <span>Connectify</span>
                </div>
                <h1>Welcome Back!</h1>
                <p>Continue your social journey and catch up with what you've missed.</p>
                
                <div class="features-list">
                    <div class="feature">
                        <i class="fas fa-bolt"></i>
                        <span>Instant connections</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-photo-video"></i>
                        <span>Latest posts</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-bell"></i>
                        <span>Real-time notifications</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="auth-right">
            <div class="auth-form-wrapper">
                <div class="form-header">
                    <h2>Sign In</h2>
                    <p>Welcome back! Please enter your details</p>
                </div>

                <form id="loginForm" method="POST" action="login.php" class="modern-form">
                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn">
                        <span class="btn-text">Sign In</span>
                        <div class="btn-loader" style="display: none;">
                            <div class="spinner"></div>
                        </div>
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Don't have an account? <a href="index.php" class="auth-link">Sign Up</a></p>
                </div>

                <div class="form-message" id="formMessage"></div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('.submit-btn');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnLoader = submitBtn.querySelector('.btn-loader');
            const messageDiv = document.getElementById('formMessage');
            
            // Show loading state
            btnText.textContent = 'Signing In...';
            btnLoader.style.display = 'flex';
            submitBtn.disabled = true;
            messageDiv.innerHTML = '';
            
            const formData = new FormData(this);
            
            fetch('login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Login successful! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1000);
                } else {
                    showMessage(data.message || 'Login failed. Please try again.', 'error');
                    resetButton();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Network error. Please check your connection.', 'error');
                resetButton();
            });
            
            function resetButton() {
                btnText.textContent = 'Sign In';
                btnLoader.style.display = 'none';
                submitBtn.disabled = false;
            }
            
            function showMessage(text, type) {
                messageDiv.innerHTML = `<div class="message ${type}">${text}</div>`;
            }
        });
    </script>
</body>
</html>