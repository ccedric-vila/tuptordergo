<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = $_POST['fullname'];

    if (!empty($_FILES['photo']['name'])) {
        $target_dir = "../images/";
        $photo_name = basename($_FILES["photo"]["name"]);
        $target_file = $target_dir . $photo_name;
        move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file);

        $stmt = $conn->prepare("UPDATE users SET fullname = ?, photo = ? WHERE id = ?");
        $stmt->bind_param("ssi", $fullname, $photo_name, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET fullname = ? WHERE id = ?");
        $stmt->bind_param("si", $fullname, $user_id);
    }

    $stmt->execute();
    $stmt->close();
}

// Handle password change
$password_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($current_hashed_password);
    $stmt->fetch();
    $stmt->close();

    if (password_verify($old_password, $current_hashed_password)) {
        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $new_hashed, $user_id);
        $stmt->execute();
        $stmt->close();
    } else {
        $password_error = 'Old password is incorrect.';
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT fullname, email, photo FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($fullname, $email, $photo);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #ff9a56 0%, #ff7f39 50%, #e67e22 100%);
        min-height: 100vh;
        padding: 20px;
        position: relative;
        overflow-x: hidden;
    }
    
    /* Animated background elements */
    body::before {
        content: '';
        position: fixed;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: 
            radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.15) 0%, transparent 50%),
            radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
        animation: float 20s ease-in-out infinite;
        z-index: 1;
    }
    
    @keyframes float {
        0%, 100% { transform: translate(-50%, -50%) rotate(0deg); }
        33% { transform: translate(-50%, -50%) rotate(120deg); }
        66% { transform: translate(-50%, -50%) rotate(240deg); }
    }
    
    .container {
        max-width: 520px;
        margin: 50px auto;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 24px;
        box-shadow: 
            0 20px 40px rgba(230, 126, 34, 0.3),
            0 0 0 1px rgba(255, 255, 255, 0.2),
            inset 0 1px 0 rgba(255, 255, 255, 0.5);
        position: relative;
        z-index: 2;
        overflow: hidden;
        animation: slideUp 0.8s ease-out;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #ff9a56, #e67e22, #ff9a56);
        background-size: 200% 100%;
        animation: shimmer 3s ease-in-out infinite;
    }
    
    @keyframes shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    
    .header {
        text-align: center;
        padding: 40px 30px 20px;
        background: linear-gradient(135deg, rgba(255, 154, 86, 0.1) 0%, rgba(230, 126, 34, 0.1) 100%);
        position: relative;
    }
    
    .back-btn {
        position: absolute;
        top: 20px;
        left: 20px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: #fff;
        background: linear-gradient(135deg, #ff9a56, #e67e22);
        font-size: 14px;
        font-weight: 500;
        padding: 10px 16px;
        border-radius: 12px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(230, 126, 34, 0.3);
    }
    
    .back-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(230, 126, 34, 0.4);
        background: linear-gradient(135deg, #e67e22, #d35400);
    }
    
    .page-title {
        font-size: 28px;
        font-weight: 700;
        color: #e67e22;
        margin-bottom: 8px;
        text-shadow: 0 2px 4px rgba(230, 126, 34, 0.1);
    }
    
    .page-subtitle {
        font-size: 14px;
        color: #666;
        font-weight: 400;
    }
    
    .content {
        padding: 30px;
    }
    
    .profile-section {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .profile-photo-container {
        position: relative;
        display: inline-block;
        margin-bottom: 20px;
    }
    
    .profile-photo {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid #fff;
        box-shadow: 
            0 8px 24px rgba(230, 126, 34, 0.3),
            0 0 0 4px rgba(255, 154, 86, 0.2);
        transition: all 0.3s ease;
    }
    
    .profile-photo:hover {
        transform: scale(1.05);
        box-shadow: 
            0 12px 32px rgba(230, 126, 34, 0.4),
            0 0 0 4px rgba(255, 154, 86, 0.3);
    }
    
    .default-avatar {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, #ff9a56, #e67e22);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: white;
        font-weight: 600;
        border: 4px solid #fff;
        box-shadow: 
            0 8px 24px rgba(230, 126, 34, 0.3),
            0 0 0 4px rgba(255, 154, 86, 0.2);
    }
    
    .form-section {
        background: rgba(255, 255, 255, 0.6);
        border-radius: 16px;
        padding: 30px;
        margin-bottom: 24px;
        border: 1px solid rgba(255, 154, 86, 0.2);
        transition: all 0.3s ease;
    }
    
    .form-section:hover {
        background: rgba(255, 255, 255, 0.8);
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(230, 126, 34, 0.15);
    }
    
    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: #e67e22;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    label {
        display: block;
        font-size: 14px;
        font-weight: 500;
        color: #444;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    input[type="text"],
    input[type="email"],
    input[type="file"],
    input[type="password"] {
        width: 100%;
        padding: 14px 16px;
        border: 2px solid rgba(230, 126, 34, 0.2);
        border-radius: 12px;
        font-size: 15px;
        font-family: inherit;
        transition: all 0.3s ease;
        background: rgba(255, 255, 255, 0.8);
    }
    
    input[type="text"]:focus,
    input[type="email"]:focus,
    input[type="password"]:focus {
        outline: none;
        border-color: #e67e22;
        background: #fff;
        box-shadow: 0 0 0 4px rgba(230, 126, 34, 0.1);
        transform: translateY(-1px);
    }
    
    input[readonly] {
        background: rgba(243, 244, 246, 0.8);
        color: #666;
        cursor: not-allowed;
    }
    
    input[type="file"] {
        padding: 12px 16px;
        background: rgba(255, 255, 255, 0.9);
        cursor: pointer;
    }
    
    input[type="file"]::-webkit-file-upload-button {
        background: linear-gradient(135deg, #ff9a56, #e67e22);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        margin-right: 12px;
        transition: all 0.3s ease;
    }
    
    input[type="file"]::-webkit-file-upload-button:hover {
        background: linear-gradient(135deg, #e67e22, #d35400);
        transform: translateY(-1px);
    }
    
    .btn {
        width: 100%;
        background: linear-gradient(135deg, #ff9a56, #e67e22);
        color: white;
        padding: 14px 24px;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(230, 126, 34, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .btn:hover {
        background: linear-gradient(135deg, #e67e22, #d35400);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(230, 126, 34, 0.4);
    }
    
    .btn:active {
        transform: translateY(0);
    }
    
    .error {
        background: rgba(239, 68, 68, 0.1);
        color: #dc2626;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
    
    .success-message {
        background: rgba(34, 197, 94, 0.1);
        color: #16a34a;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(34, 197, 94, 0.2);
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .container {
            margin: 20px auto;
            border-radius: 16px;
        }
        
        .content {
            padding: 20px;
        }
        
        .form-section {
            padding: 20px;
        }
        
        .page-title {
            font-size: 24px;
        }
        
        .profile-photo,
        .default-avatar {
            width: 100px;
            height: 100px;
        }
        
        .back-btn {
            position: static;
            margin-bottom: 20px;
            width: fit-content;
        }
        
        .header {
            padding: 30px 20px 20px;
        }
    }
    
    /* Loading animation */
    .btn.loading {
        pointer-events: none;
        opacity: 0.7;
    }
    
    .btn.loading::after {
        content: '';
        width: 16px;
        height: 16px;
        border: 2px solid transparent;
        border-top: 2px solid currentColor;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin-left: 8px;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>
        <h1 class="page-title">Profile Settings</h1>
        <p class="page-subtitle">Manage your account information and security</p>
    </div>

    <div class="content">
        <div class="profile-section">
            <div class="profile-photo-container">
                <?php if ($photo): ?>
                    <img src="../images/<?= htmlspecialchars($photo) ?>" alt="Profile Photo" class="profile-photo">
                <?php else: ?>
                    <div class="default-avatar">
                        <?= strtoupper(substr($fullname, 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-section">
                <h3 class="section-title">
                    <i class="fas fa-user"></i>
                    Personal Information
                </h3>

                <div class="form-group">
                    <label for="fullname">
                        <i class="fas fa-id-card"></i>
                        Full Name
                    </label>
                    <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($fullname) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <input type="email" id="email" value="<?= htmlspecialchars($email) ?>" readonly>
                </div>

                <div class="form-group">
                    <label for="photo">
                        <i class="fas fa-camera"></i>
                        Profile Photo
                    </label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>

                <button type="submit" name="update_profile" class="btn">
                    <i class="fas fa-save"></i>
                    Update Profile
                </button>
            </div>
        </form>

        <form method="POST">
            <div class="form-section">
                <h3 class="section-title">
                    <i class="fas fa-lock"></i>
                    Change Password
                </h3>

                <?php if ($password_error): ?>
                    <div class="error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($password_error) ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="old_password">
                        <i class="fas fa-key"></i>
                        Current Password
                    </label>
                    <input type="password" id="old_password" name="old_password" required>
                </div>

                <div class="form-group">
                    <label for="new_password">
                        <i class="fas fa-shield-alt"></i>
                        New Password
                    </label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>

                <button type="submit" name="change_password" class="btn">
                    <i class="fas fa-sync-alt"></i>
                    Change Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Add loading animation to buttons on form submit
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const button = this.querySelector('.btn');
            button.classList.add('loading');
        });
    });

    // File input preview
    const fileInput = document.getElementById('photo');
    const profilePhoto = document.querySelector('.profile-photo');
    const defaultAvatar = document.querySelector('.default-avatar');
    
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (profilePhoto) {
                        profilePhoto.src = e.target.result;
                    } else if (defaultAvatar) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'profile-photo';
                        img.alt = 'Profile Photo';
                        defaultAvatar.parentNode.replaceChild(img, defaultAvatar);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
</script>

</body>
</html>