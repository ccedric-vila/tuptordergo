<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$customer_id = $_SESSION['user_id'];

// Delete single notification
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $notification_id = intval($_GET['delete']);
    $deleteStmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND customer_id = ?");
    $deleteStmt->bind_param("ii", $notification_id, $customer_id);
    $deleteStmt->execute();
    header("Location: notification.php");
    exit;
}

// Delete all notifications
if (isset($_GET['delete_all'])) {
    $deleteAllStmt = $conn->prepare("DELETE FROM notifications WHERE customer_id = ?");
    $deleteAllStmt->bind_param("i", $customer_id);
    $deleteAllStmt->execute();
    header("Location: notification.php");
    exit;
}

// Fetch notifications
$sql = "SELECT id, message, created_at FROM notifications WHERE customer_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications</title>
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
            background: linear-gradient(135deg, #ff9a56 0%, #ff7f39 25%, #e67e22 75%, #d35400 100%);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background particles */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 40%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 40% 70%, rgba(255, 255, 255, 0.06) 0%, transparent 30%),
                radial-gradient(circle at 70% 30%, rgba(255, 255, 255, 0.12) 0%, transparent 35%);
            animation: particleFloat 20s ease-in-out infinite;
            z-index: 1;
        }

        @keyframes particleFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            25% { transform: translateY(-10px) rotate(90deg); }
            50% { transform: translateY(-5px) rotate(180deg); }
            75% { transform: translateY(-15px) rotate(270deg); }
        }

        .container {
            max-width: 800px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 
                0 25px 50px rgba(230, 126, 34, 0.3),
                0 0 0 1px rgba(255, 255, 255, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.6);
            position: relative;
            z-index: 2;
            overflow: hidden;
            animation: slideInUp 0.8s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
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
            height: 5px;
            background: linear-gradient(90deg, #ff9a56, #e67e22, #d35400, #e67e22, #ff9a56);
            background-size: 300% 100%;
            animation: gradientShift 4s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .header {
            background: linear-gradient(135deg, rgba(255, 154, 86, 0.15) 0%, rgba(230, 126, 34, 0.15) 100%);
            padding: 30px;
            text-align: center;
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
            font-size: 32px;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(230, 126, 34, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .page-subtitle {
            font-size: 16px;
            color: #666;
            font-weight: 400;
        }

        .notifications-container {
            padding: 30px;
        }

        .notification {
            position: relative;
            background: linear-gradient(135deg, rgba(255, 247, 240, 0.9) 0%, rgba(255, 255, 255, 0.8) 100%);
            border: 1px solid rgba(230, 126, 34, 0.2);
            border-left: 5px solid #e67e22;
            padding: 20px 24px;
            margin-bottom: 16px;
            border-radius: 16px;
            font-size: 15px;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.1);
            transition: all 0.3s ease;
            animation: slideInRight 0.6s ease-out;
            animation-fill-mode: both;
        }

        .notification:nth-child(1) { animation-delay: 0.1s; }
        .notification:nth-child(2) { animation-delay: 0.2s; }
        .notification:nth-child(3) { animation-delay: 0.3s; }
        .notification:nth-child(4) { animation-delay: 0.4s; }
        .notification:nth-child(5) { animation-delay: 0.5s; }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .notification:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.2);
            background: linear-gradient(135deg, rgba(255, 247, 240, 1) 0%, rgba(255, 255, 255, 0.95) 100%);
        }

        .notification::before {
            content: '📢';
            position: absolute;
            left: -3px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 14px;
            background: #e67e22;
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(230, 126, 34, 0.3);
        }

        .notification-message {
            color: #444;
            line-height: 1.6;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .notification small {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #666;
            font-size: 13px;
            font-weight: 400;
        }

        .delete-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: none;
            border: none;
            color: #e74c3c;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .delete-btn:hover {
            background: rgba(231, 76, 60, 0.1);
            color: #c0392b;
            transform: scale(1.1);
        }

        .delete-all-section {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background: rgba(255, 154, 86, 0.05);
            border-radius: 16px;
            border: 1px solid rgba(230, 126, 34, 0.1);
        }

        .delete-all-btn {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            padding: 14px 24px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .delete-all-btn:hover {
            background: linear-gradient(135deg, #c0392b, #a93226);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(231, 76, 60, 0.4);
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 16px;
            border: 2px dashed rgba(230, 126, 34, 0.3);
        }

        .no-data i {
            font-size: 48px;
            color: #e67e22;
            margin-bottom: 16px;
            display: block;
        }

        .no-data h3 {
            color: #e67e22;
            margin-bottom: 8px;
            font-weight: 600;
        }

        /* Notification count badge */
        .notifications-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 12px;
            min-width: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(230, 126, 34, 0.3);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
                border-radius: 16px;
            }
            
            .notifications-container {
                padding: 20px;
            }
            
            .header {
                padding: 24px;
            }
            
            .page-title {
                font-size: 28px;
            }
            
            .back-btn {
                position: static;
                margin-bottom: 20px;
                width: fit-content;
            }
            
            .notification {
                padding: 16px 20px;
                margin-bottom: 12px;
            }
            
            .notification::before {
                left: -2px;
                width: 24px;
                height: 24px;
                font-size: 12px;
            }
        }

        /* Loading animation for delete actions */
        .deleting {
            opacity: 0.5;
            transform: scale(0.95);
            pointer-events: none;
        }

        /* Success message animation */
        .success-message {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(16, 185, 129, 0.1) 100%);
            color: #10b981;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(16, 185, 129, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInDown 0.5s ease-out;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Floating animation for the main container */
        .container {
            animation: slideInUp 0.8s ease-out, float 6s ease-in-out infinite 1s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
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
        <h1 class="page-title">
            <i class="fas fa-bell"></i>
            My Notifications
            <?php if ($result->num_rows > 0): ?>
                <span class="notifications-count"><?= $result->num_rows ?></span>
            <?php endif; ?>
        </h1>
        <p class="page-subtitle">Stay updated with your latest activities and updates</p>
    </div>

    <div class="notifications-container">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="notification">
                    <div class="notification-message">
                        <?= htmlspecialchars($row['message']) ?>
                    </div>
                    <small>
                        <i class="fas fa-clock"></i>
                        <?= date('M d, Y H:i', strtotime($row['created_at'])) ?>
                    </small>
                    <form method="get" style="margin:0;" onsubmit="this.closest('.notification').classList.add('deleting')">
                        <button class="delete-btn" name="delete" value="<?= $row['id'] ?>" title="Delete notification">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            <?php endwhile; ?>
            
            <div class="delete-all-section">
                <form method="get" style="margin:0;">
                    <button class="delete-all-btn" name="delete_all" onclick="return confirm('Are you sure you want to delete all notifications? This action cannot be undone.')">
                        <i class="fas fa-trash-alt"></i>
                        Delete All Notifications
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-bell-slash"></i>
                <h3>No Notifications Yet</h3>
                <p>You don't have any notifications at the moment. Check back later for updates!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Add confirmation for individual delete actions
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (!confirm('Are you sure you want to delete this notification?')) {
            e.preventDefault();
            this.closest('.notification').classList.remove('deleting');
        }
    });
});

// Add loading state for delete all button
document.querySelector('.delete-all-btn')?.addEventListener('click', function() {
    if (this.closest('form').checkValidity()) {
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        this.disabled = true;
    }
});

// Auto-refresh notifications count (optional enhancement)
function refreshNotificationCount() {
    // This could be implemented to check for new notifications
    // without requiring a full page refresh
}

// Add subtle entrance animations with delays
document.addEventListener('DOMContentLoaded', function() {
    const notifications = document.querySelectorAll('.notification');
    notifications.forEach((notification, index) => {
        notification.style.animationDelay = `${index * 0.1}s`;
    });
});
</script>
</body>
</html>