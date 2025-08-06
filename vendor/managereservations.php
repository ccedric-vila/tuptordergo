<?php
session_start();
include '../config/db.php';

// Only vendors can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header("Location: ../login.php");
    exit;
}

$vendor_id = $_SESSION['user_id'];
$vendor_name = $_SESSION['fullname'] ?? 'Vendor';

// Handle reservation acceptance
if (isset($_GET['pending'])) {
    $reservation_id = intval($_GET['pending']);

    // Accept the reservation
    $update_sql = "UPDATE reservations SET status = 'accepted' WHERE id = ? AND vendor_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ii", $reservation_id, $vendor_id);
    $stmt->execute();
    $stmt->close();

    // Get customer ID for notification
    $res_sql = "SELECT customer_id FROM reservations WHERE id = ?";
    $stmt = $conn->prepare($res_sql);
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $res_result = $stmt->get_result();

    if ($res_row = $res_result->fetch_assoc()) {
        $customer_id = $res_row['customer_id'];
        $timestamp = date('M d, Y H:i');
        $message = "📅 $vendor_name accepted your reservation on $timestamp.";

        // Insert into notifications table
        $notif_sql = "INSERT INTO notifications (customer_id, vendor_id, reservation_id, message) VALUES (?, ?, ?, ?)";
        $notif_stmt = $conn->prepare($notif_sql);
        $notif_stmt->bind_param("iiis", $customer_id, $vendor_id, $reservation_id, $message);
        $notif_stmt->execute();
        $notif_stmt->close();
    }

    $stmt->close();
    header("Location: managereservations.php");
    exit;
}

// Fetch vendor-specific reservations
$sql = "SELECT r.*, u.fullname AS customer_name, p.name AS product_name 
        FROM reservations r
        JOIN users u ON r.customer_id = u.id
        JOIN products p ON r.product_id = p.id
        WHERE r.vendor_id = ?
        ORDER BY r.date, r.time";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$reservations = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reservations - TUPT OrderGo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-orange: #ff6b35;
            --secondary-orange: #ff8f65;
            --accent-orange: #ffb49a;
            --dark-orange: #e55a2b;
            --light-orange: #fff4f0;
            --gradient-orange: linear-gradient(135deg, #ff6b35 0%, #ff8f65 100%);
            --gradient-light: linear-gradient(135deg, #fff4f0 0%, #ffe8d9 100%);
            --text-dark: #2c3e50;
            --text-light: #7f8c8d;
            --success: #27ae60;
            --success-light: #d5f4e6;
            --warning: #f39c12;
            --warning-light: #fef9e7;
            --shadow: 0 10px 25px rgba(255, 107, 53, 0.15);
            --shadow-hover: 0 15px 35px rgba(255, 107, 53, 0.25);
            --border-radius: 16px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--gradient-light);
            min-height: 100vh;
            line-height: 1.6;
            overflow-x: hidden;
        }

        .page-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--gradient-light);
            z-index: -2;
        }

        .page-background::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 107, 53, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 143, 101, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 180, 154, 0.06) 0%, transparent 50%);
            animation: float 15s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
            position: relative;
            z-index: 1;
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 107, 53, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--gradient-orange);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-title .icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-orange);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            box-shadow: var(--shadow);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: var(--gradient-orange);
            color: white;
            text-decoration: none;
            border-radius: var(--border-radius);
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow);
            border: none;
            cursor: pointer;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .main-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 107, 53, 0.1);
            overflow: hidden;
        }

        .content-header {
            padding: 2rem;
            border-bottom: 1px solid rgba(255, 107, 53, 0.1);
            background: linear-gradient(135deg, #fff 0%, #fafafa 100%);
        }

        .content-header h2 {
            color: var(--text-dark);
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .stats-bar {
            display: flex;
            gap: 2rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--light-orange);
            border-radius: 12px;
            border: 1px solid rgba(255, 107, 53, 0.2);
        }

        .stat-value {
            font-weight: 700;
            color: var(--primary-orange);
        }

        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .table-container {
            overflow-x: auto;
            position: relative;
        }

        .reservations-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .reservations-table th {
            background: var(--gradient-orange);
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1.25rem 1rem;
            text-align: left;
            border: none;
            white-space: nowrap;
        }

        .reservations-table td {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid #f1f3f4;
            vertical-align: middle;
            color: var(--text-dark);
        }

        .reservations-table tbody tr {
            transition: all 0.2s ease;
        }

        .reservations-table tbody tr:hover {
            background: rgba(255, 107, 53, 0.04);
        }

        .customer-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .customer-avatar {
            width: 40px;
            height: 40px;
            background: var(--gradient-orange);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .customer-name {
            font-weight: 600;
            color: var(--text-dark);
        }

        .product-name {
            font-weight: 500;
            color: var(--primary-orange);
            background: var(--light-orange);
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 107, 53, 0.2);
            display: inline-block;
        }

        .date-time {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .date {
            font-weight: 600;
            color: var(--text-dark);
        }

        .time {
            font-size: 0.875rem;
            color: var(--text-light);
        }

        .message-cell {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .message-text {
            color: var(--text-dark);
            font-style: italic;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .status-accepted {
            background: var(--success-light);
            color: var(--success);
            border: 1px solid rgba(39, 174, 96, 0.2);
        }

        .status-pending {
            background: var(--warning-light);
            color: var(--warning);
            border: 1px solid rgba(243, 156, 18, 0.2);
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            white-space: nowrap;
        }

        .accept-btn {
            background: linear-gradient(135deg, var(--success) 0%, #229954 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        .accept-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
        }

        .accept-btn.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-light);
        }

        .empty-state .icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.1) 0%, rgba(255, 143, 101, 0.1) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            color: var(--primary-orange);
            font-size: 3rem;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            font-size: 1rem;
            max-width: 400px;
            margin: 0 auto;
        }

        /* Loading spinner */
        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                padding: 0 1rem;
            }
            
            .page-header {
                padding: 1.5rem;
            }
            
            .page-title h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-bar {
                justify-content: center;
            }
            
            .table-container {
                border-radius: 0;
            }
            
            .reservations-table,
            .reservations-table thead,
            .reservations-table tbody,
            .reservations-table th,
            .reservations-table td,
            .reservations-table tr {
                display: block;
            }
            
            .reservations-table thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            
            .reservations-table tr {
                background: white;
                border-radius: 12px;
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
                border: 1px solid #f1f3f4;
            }
            
            .reservations-table td {
                border: none;
                position: relative;
                padding: 0.75rem 0;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .reservations-table td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--primary-orange);
                text-transform: uppercase;
                font-size: 0.75rem;
                letter-spacing: 0.5px;
                flex: 0 0 40%;
            }
            
            .customer-info {
                flex: 1;
                justify-content: flex-end;
            }
            
            .message-cell {
                max-width: none;
                white-space: normal;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
                margin-top: 0.5rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                margin: 1rem auto;
            }
            
            .page-title .icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }
            
            .page-title h1 {
                font-size: 1.75rem;
            }
            
            .content-header {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="page-background"></div>
    
    <div class="container">
        <div class="page-header">
            <div class="page-title">
                <div class="icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h1>Manage Reservations</h1>
            </div>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

        <div class="main-content">
            <div class="content-header">
                <h2>
                    <i class="fas fa-list-ul"></i>
                    Reservation Requests
                </h2>
                
                <?php
                // Count reservations by status
                $stmt_stats = $conn->prepare("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted
                    FROM reservations 
                    WHERE vendor_id = ?
                ");
                $stmt_stats->bind_param("i", $vendor_id);
                $stmt_stats->execute();
                $stats = $stmt_stats->get_result()->fetch_assoc();
                $stmt_stats->close();
                ?>
                
                <div class="stats-bar">
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['total'] ?></div>
                        <div class="stat-label">Total</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['pending'] ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['accepted'] ?></div>
                        <div class="stat-label">Accepted</div>
                    </div>
                </div>
            </div>
            
            <?php if ($reservations->num_rows === 0): ?>
                <div class="empty-state">
                    <div class="icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <h3>No Reservations Yet</h3>
                    <p>You don't have any reservation requests at this time. When customers make reservations, they'll appear here for you to manage.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="reservations-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Date & Time</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $reservations->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Customer">
                                    <div class="customer-info">
                                        <div class="customer-avatar">
                                            <?= strtoupper(substr($row['customer_name'], 0, 1)) ?>
                                        </div>
                                        <div class="customer-name">
                                            <?= htmlspecialchars($row['customer_name']) ?>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Product">
                                    <span class="product-name">
                                        <?= htmlspecialchars($row['product_name']) ?>
                                    </span>
                                </td>
                                <td data-label="Date & Time">
                                    <div class="date-time">
                                        <div class="date">
                                            <i class="fas fa-calendar"></i>
                                            <?= date('M d, Y', strtotime($row['date'])) ?>
                                        </div>
                                        <div class="time">
                                            <i class="fas fa-clock"></i>
                                            <?= date('g:i A', strtotime($row['time'])) ?>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Message" class="message-cell">
                                    <div class="message-text" title="<?= htmlspecialchars($row['message']) ?>">
                                        <?= htmlspecialchars($row['message']) ?>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge <?= $row['status'] === 'accepted' ? 'status-accepted' : 'status-pending' ?>">
                                        <i class="fas <?= $row['status'] === 'accepted' ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                                        <?= ucfirst($row['status']) ?>
                                    </span>
                                </td>
                                <td data-label="Action">
                                    <?php if ($row['status'] === 'pending'): ?>
                                        <a href="?pending=<?= $row['id'] ?>" 
                                           class="action-btn accept-btn" 
                                           onclick="return confirm('Are you sure you want to accept this reservation?')">
                                            <i class="fas fa-check"></i>
                                            Accept
                                        </a>
                                    <?php else: ?>
                                        <span class="status-badge status-accepted">
                                            <i class="fas fa-check-circle"></i>
                                            Accepted
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Enhanced button loading state
        document.querySelectorAll('.accept-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to accept this reservation?')) {
                    e.preventDefault();
                    return false;
                }
                
                this.classList.add('loading');
                this.innerHTML = '<div class="spinner"></div> Processing...';
                this.style.pointerEvents = 'none';
            });
        });

        // Smooth animations on load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.main-content, .page-header');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Auto-refresh page every 30 seconds to check for new reservations
        let autoRefreshInterval;
        
        function startAutoRefresh() {
            autoRefreshInterval = setInterval(() => {
                // Only refresh if no modals or confirmations are open
                if (!document.querySelector('.loading')) {
                    window.location.reload();
                }
            }, 30000); // 30 seconds
        }

        // Start auto-refresh
        startAutoRefresh();

        // Clear interval when page is hidden
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(autoRefreshInterval);
            } else {
                startAutoRefresh();
            }
        });
    </script>
</body>
</html>