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
    <title>Connectify - Join Our Community</title>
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
                <h1>Join Our Growing Community</h1>
                <p>Share your moments, connect with friends, and discover amazing content that disappears in 24 hours.</p>
                
                <div class="features-list">
                    <div class="feature">
                        <i class="fas fa-clock"></i>
                        <span>24-hour posts</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-comments"></i>
                        <span>Real-time chat</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-store"></i>
                        <span>Marketplace</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <span>Secure & Private</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Signup Form -->
        <div class="auth-right">
            <div class="auth-form-wrapper">
                <div class="form-header">
                    <h2>Create Your Account</h2>
                    <p>Start your social journey today</p>
                </div>

                <form id="signupForm" method="POST" action="signup.php" enctype="multipart/form-data" class="modern-form">
                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" name="username" placeholder="Choose a username" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" placeholder="Your email address" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-id-card"></i>
                            <input type="text" name="full_name" placeholder="Full name" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" placeholder="Create password" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="input-with-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="confirm_password" placeholder="Confirm password" required>
                        </div>
                    </div>

                    <div class="file-upload-group">
                        <label class="file-upload-label">
                            <i class="fas fa-camera"></i>
                            <span>Upload Profile Picture (Optional)</span>
                            <input type="file" name="profile_picture" accept="image/*" class="file-input">
                        </label>
                        <div class="file-preview" id="filePreview"></div>
                    </div>

                    <button type="submit" class="submit-btn">
                        <span class="btn-text">Create Account</span>
                        <div class="btn-loader" style="display: none;">
                            <div class="spinner"></div>
                        </div>
                    </button>
                </form>

                <div class="auth-footer">
                    <p>Already have an account? <a href="login.php" class="auth-link">Sign In</a></p>
                </div>

                <div class="form-message" id="formMessage"></div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('.submit-btn');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnLoader = submitBtn.querySelector('.btn-loader');
            const messageDiv = document.getElementById('formMessage');
            
            // Validate passwords match
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                showMessage('Passwords do not match!', 'error');
                return;
            }
            
            if (password.length < 6) {
                showMessage('Password must be at least 6 characters!', 'error');
                return;
            }
            
            // Show loading state
            btnText.textContent = 'Creating Account...';
            btnLoader.style.display = 'flex';
            submitBtn.disabled = true;
            messageDiv.innerHTML = '';
            
            const formData = new FormData(this);
            
            fetch('signup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Account created successfully! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1500);
                } else {
                    showMessage(data.message || 'Registration failed. Please try again.', 'error');
                    resetButton();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Network error. Please check your connection.', 'error');
                resetButton();
            });
            
            function resetButton() {
                btnText.textContent = 'Create Account';
                btnLoader.style.display = 'none';
                submitBtn.disabled = false;
            }
            
            function showMessage(text, type) {
                messageDiv.innerHTML = `<div class="message ${type}">${text}</div>`;
            }
        });

        // File upload preview
        document.querySelector('input[name="profile_picture"]').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('filePreview');
            
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    showMessage('File size must be less than 2MB', 'error');
                    this.value = '';
                    preview.innerHTML = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <div class="preview-image">
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" onclick="clearImage()" class="clear-preview">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            }
        });

        function clearImage() {
            document.querySelector('input[name="profile_picture"]').value = '';
            document.getElementById('filePreview').innerHTML = '';
        }
    </script>
</body>
</html>