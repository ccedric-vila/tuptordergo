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
<title>Profile Settings | TUPTOrderGo</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --primary-orange: #FF6B35;
    --secondary-orange: #FF8C42;
    --accent-orange: #FFB347;
    --dark-orange: #E55A2B;
    --darker-orange: #CC4A20;
    --light-orange: #FFF4F0;
    --ultra-light-orange: #FFFAF8;
    --text-dark: #1A1A1A;
    --text-medium: #4A4A4A;
    --text-light: #6B7280;
    --success: #10B981;
    --success-dark: #059669;
    --danger: #EF4444;
    --danger-light: #FEF2F2;
    --white: #FFFFFF;
    --gray-50: #F9FAFB;
    --gray-100: #F3F4F6;
    --gray-200: #E5E7EB;
    --gray-300: #D1D5DB;
    --gray-400: #9CA3AF;
    --shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    --shadow-orange: 0 10px 25px -5px rgba(255, 107, 53, 0.25);
    --shadow-orange-lg: 0 20px 40px -10px rgba(255, 107, 53, 0.3);
    --border-radius: 16px;
    --border-radius-lg: 24px;
    --border-radius-xl: 32px;
    --border-radius-sm: 12px;
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    --transition-fast: all 0.15s ease-out;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: linear-gradient(135deg, var(--primary-orange) 0%, var(--secondary-orange) 35%, var(--dark-orange) 100%);
    min-height: 100vh;
    padding: 24px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.container {
    max-width: 1200px;
    margin: 60px auto;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border-radius: var(--border-radius-xl);
    box-shadow: var(--shadow-orange-lg), 0 0 0 1px rgba(255, 255, 255, 0.1);
    position: relative;
    z-index: 2;
    overflow: hidden;
    border: 1px solid rgba(255, 107, 53, 0.1);
}

.header {
    text-align: center;
    padding: 48px 40px 32px;
    background: linear-gradient(135deg, rgba(255, 154, 86, 0.08) 0%, rgba(230, 126, 34, 0.05) 100%);
    border-bottom: 1px solid rgba(255, 107, 53, 0.1);
}

.page-title {
    font-size: 2rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary-orange), var(--dark-orange));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 12px;
    font-family: 'Poppins', sans-serif;
}

/* Horizontal layout */
.content {
    display: flex;
    padding: 0;
}

.profile-section {
    flex: 0 0 300px;
    padding: 40px;
    background: var(--ultra-light-orange);
    border-right: 1px solid rgba(255, 107, 53, 0.1);
    display: flex;
    flex-direction: column;
    align-items: center;
}

.forms-container {
    flex: 1;
    display: flex;
}

.form-column {
    flex: 1;
    padding: 40px;
}

/* Profile photo styles */
.profile-photo-container {
    margin-bottom: 24px;
    position: relative;
}

.profile-photo {
    width: 180px;
    height: 180px;
    object-fit: cover;
    border-radius: 50%;
    border: 6px solid var(--white);
    box-shadow: var(--shadow-lg), 0 0 0 2px rgba(255, 107, 53, 0.1);
}

.default-avatar {
    width: 180px;
    height: 180px;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
    color: var(--white);
    font-weight: 700;
    border: 6px solid var(--white);
    box-shadow: var(--shadow-lg), 0 0 0 2px rgba(255, 107, 53, 0.1);
}

/* Form styles */
.form-section {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.8) 0%, rgba(255, 250, 248, 0.9) 100%);
    border-radius: var(--border-radius-lg);
    padding: 36px;
    margin-bottom: 20px;
    border: 1px solid rgba(255, 107, 53, 0.15);
}

.section-title {
    font-size: 1.375rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-orange), var(--dark-orange));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 28px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.form-group {
    margin-bottom: 24px;
}

label {
    display: block;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-medium);
    margin-bottom: 10px;
}

input[type="text"],
input[type="email"],
input[type="file"],
input[type="password"] {
    width: 100%;
    padding: 16px 20px;
    border: 2px solid rgba(255, 107, 53, 0.15);
    border-radius: var(--border-radius-sm);
    font-size: 1rem;
    transition: var(--transition);
}

.btn {
    width: 100%;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    color: var(--white);
    padding: 16px 32px;
    border: none;
    border-radius: var(--border-radius-sm);
    font-weight: 700;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: var(--shadow-md);
}

.btn:hover {
    background: linear-gradient(135deg, var(--secondary-orange), var(--dark-orange));
    transform: translateY(-3px);
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .content {
        flex-direction: column;
    }
    
    .profile-section {
        flex: 0 0 auto;
        border-right: none;
        border-bottom: 1px solid rgba(255, 107, 53, 0.1);
    }
    
    .forms-container {
        flex-direction: column;
    }
}

@media (max-width: 768px) {
    .container {
        margin: 20px auto;
    }
    
    .profile-photo,
    .default-avatar {
        width: 140px;
        height: 140px;
    }
}

.back-btn {
    position: absolute;
    top: 24px;
    left: 24px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: var(--white);
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    font-size: 0.875rem;
    font-weight: 600;
    padding: 12px 18px;
    border-radius: var(--border-radius-sm);
    transition: var(--transition);
    box-shadow: var(--shadow-md);
    z-index: 3;
}

.back-btn:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-orange);
    background: linear-gradient(135deg, var(--secondary-orange), var(--dark-orange));
}

/* Add this to ensure header content is properly positioned */
.header {
    position: relative;
    padding-top: 80px; /* Give space for the back button */
}

/* Responsive adjustment for back button */
@media (max-width: 768px) {
    .back-btn {
        top: 16px;
        left: 16px;
        padding: 10px 14px;
    }
    
    .header {
        padding-top: 70px;
    }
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
        <p class="page-subtitle">Manage your account information and security preferences</p>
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

        <div class="forms-container">
            <div class="form-column">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-user-circle"></i>
                            Personal Information
                        </h3>

                        <div class="form-group">
                            <label for="fullname">Full Name</label>
                            <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($fullname) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" value="<?= htmlspecialchars($email) ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="photo">Profile Photo</label>
                            <input type="file" id="photo" name="photo" accept="image/*">
                        </div>

                        <button type="submit" name="update_profile" class="btn">
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>

            <div class="form-column">
                <form method="POST">
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-shield-alt"></i>
                            Security Settings
                        </h3>

                        <?php if ($password_error): ?>
                            <div class="error">
                                <?= htmlspecialchars($password_error) ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="old_password">Current Password</label>
                            <input type="password" id="old_password" name="old_password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>

                        <button type="submit" name="change_password" class="btn">
                            Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // File input preview
    const fileInput = document.getElementById('photo');
    const profilePhoto = document.querySelector('.profile-photo');
    const defaultAvatar = document.querySelector('.default-avatar');

    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(event) {
                if (profilePhoto) {
                    profilePhoto.src = event.target.result;
                } else {
                    const newPhoto = document.createElement('img');
                    newPhoto.src = event.target.result;
                    newPhoto.classList.add('profile-photo');
                    newPhoto.alt = 'Profile Photo';
                    
                    const container = document.querySelector('.profile-photo-container');
                    container.innerHTML = '';
                    container.appendChild(newPhoto);
                }
            }
            
            reader.readAsDataURL(file);
        }
    });
</script>
</body>
</html>