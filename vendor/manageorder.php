<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header("Location: ../login.php");
    exit;
}

$vendor_id = $_SESSION['user_id'];
$vendor_name = $_SESSION['fullname'] ?? 'Vendor';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['action'])) {
    $order_id = intval($_POST['order_id']);
    $action = $_POST['action'];
    $status = '';

    if ($action === 'accept') {
        $status = 'accepted';
    } elseif ($action === 'reject') {
        $status = 'rejected';
    }

    if ($status !== '') {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ? AND vendor_id = ?");
        $stmt->bind_param("sii", $status, $order_id, $vendor_id);
        $stmt->execute();

        $order_stmt = $conn->prepare("SELECT customer_id FROM orders WHERE id = ?");
        $order_stmt->bind_param("i", $order_id);
        $order_stmt->execute();
        $order_result = $order_stmt->get_result();
        $order_row = $order_result->fetch_assoc();

        if ($order_row) {
            $customer_id = $order_row['customer_id'];
            $timestamp = date('M d, Y H:i');
            $emoji = ($status === 'accepted') ? '✅' : '❎';
            $message = "$emoji $vendor_name $status your order on $timestamp.";

            $notif_stmt = $conn->prepare("INSERT INTO notifications (customer_id, vendor_id, order_id, message) VALUES (?, ?, ?, ?)");
            $notif_stmt->bind_param("iiis", $customer_id, $vendor_id, $order_id, $message);
            $notif_stmt->execute();
        }
    }

    header("Location: manageorder.php");
    exit;
}

// Get product names for orders
$sql = "SELECT o.*, u.fullname AS customer_name, p.name AS product_name 
        FROM orders o 
        JOIN users u ON o.customer_id = u.id 
        JOIN products p ON o.product_id = p.id 
        WHERE o.vendor_id = ? 
        ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - TUPT OrderGo</title>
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
            --danger: #e74c3c;
            --danger-light: #fdeaea;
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
            margin-bottom: 1rem;
        }

        .stats-bar {
            display: flex;
            gap: 2rem;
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

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .orders-table th {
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

        .orders-table td {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid #f1f3f4;
            vertical-align: middle;
            color: var(--text-dark);
        }

        .orders-table tbody tr {
            transition: all 0.2s ease;
        }

        .orders-table tbody tr:hover {
            background: rgba(255, 107, 53, 0.04);
        }

        .order-id {
            font-weight: 700;
            color: var(--primary-orange);
            background: var(--light-orange);
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 107, 53, 0.2);
            display: inline-block;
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

        .quantity-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .timestamp {
            color: var(--text-light);
            font-size: 0.875rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .date {
            font-weight: 500;
        }

        .time {
            font-size: 0.75rem;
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

        .status-pending {
            background: var(--warning-light);
            color: var(--warning);
            border: 1px solid rgba(243, 156, 18, 0.2);
        }

        .status-accepted {
            background: var(--success-light);
            color: var(--success);
            border: 1px solid rgba(39, 174, 96, 0.2);
        }

        .status-rejected {
            background: var(--danger-light);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.2);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            white-space: nowrap;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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

        .reject-btn {
            background: linear-gradient(135deg, var(--danger) 0%, #c0392b 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .reject-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        .action-btn.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .order-form {
            display: inline-block;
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
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Priority indicator */
        .priority-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 0.5rem;
        }

        .priority-high {
            background: var(--danger);
            box-shadow: 0 0 8px rgba(231, 76, 60, 0.4);
        }

        .priority-medium {
            background: var(--warning);
            box-shadow: 0 0 8px rgba(243, 156, 18, 0.4);
        }

        .priority-low {
            background: var(--success);
            box-shadow: 0 0 8px rgba(39, 174, 96, 0.4);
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
            
            .orders-table,
            .orders-table thead,
            .orders-table tbody,
            .orders-table th,
            .orders-table td,
            .orders-table tr {
                display: block;
            }
            
            .orders-table thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            
            .orders-table tr {
                background: white;
                border-radius: 12px;
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
                border: 1px solid #f1f3f4;
            }
            
            .orders-table td {
                border: none;
                position: relative;
                padding: 0.75rem 0;
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-bottom: 1px solid #f8f9fa;
            }

            .orders-table td:last-child {
                border-bottom: none;
            }
            
            .orders-table td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--primary-orange);
                text-transform: uppercase;
                font-size: 0.75rem;
                letter-spacing: 0.5px;
                flex: 0 0 35%;
            }
            
            .customer-info {
                flex: 1;
                justify-content: flex-end;
            }
            
            .action-buttons {
                width: 100%;
                justify-content: flex-end;
                margin-top: 0.5rem;
            }

            .action-btn {
                flex: 1;
                justify-content: center;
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

            .action-buttons {
                flex-direction: column;
                gap: 0.5rem;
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
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <h1>Manage Orders</h1>
            </div>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

        <div class="main-content">
            <div class="content-header">
                <h2>
                    <i class="fas fa-shopping-bag"></i>
                    Order Management
                </h2>
                
                <?php
                // Count orders by status
                $stmt_stats = $conn->prepare("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted,
                        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                    FROM orders 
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
                        <div class="stat-label">Total Orders</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['pending'] ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['accepted'] ?></div>
                        <div class="stat-label">Accepted</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['rejected'] ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
            </div>
            
            <?php if ($orders->num_rows === 0): ?>
                <div class="empty-state">
                    <div class="icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h3>No Orders Yet</h3>
                    <p>You don't have any orders at this time. When customers place orders, they'll appear here for you to manage.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Order Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $orders->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Order ID">
                                    <span class="order-id">#<?= str_pad($row['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                </td>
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
                                <td data-label="Quantity">
                                    <span class="quantity-badge">
                                        <i class="fas fa-box"></i>
                                        <?= $row['quantity'] ?>
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge status-<?= $row['status'] ?>">
                                        <i class="fas <?= 
                                            $row['status'] === 'accepted' ? 'fa-check-circle' : 
                                            ($row['status'] === 'rejected' ? 'fa-times-circle' : 'fa-clock') 
                                        ?>"></i>
                                        <?= ucfirst($row['status']) ?>
                                    </span>
                                </td>
                                <td data-label="Order Date">
                                    <div class="timestamp">
                                        <div class="date">
                                            <i class="fas fa-calendar"></i>
                                            <?= date('M d, Y', strtotime($row['created_at'])) ?>
                                        </div>
                                        <div class="time">
                                            <i class="fas fa-clock"></i>
                                            <?= date('g:i A', strtotime($row['created_at'])) ?>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Actions">
                                    <div class="action-buttons">
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <form method="POST" class="order-form" onsubmit="return confirm('Are you sure you want to accept this order?')">
                                                <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                                <button type="submit" name="action" value="accept" class="action-btn accept-btn">
                                                    <i class="fas fa-check"></i>
                                                    Accept
                                                </button>
                                            </form>
                                            <form method="POST" class="order-form" onsubmit="return confirm('Are you sure you want to reject this order?')">
                                                <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                                <button type="submit" name="action" value="reject" class="action-btn reject-btn">
                                                    <i class="fas fa-times"></i>
                                                    Reject
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="status-badge status-<?= $row['status'] ?>">
                                                <i class="fas <?= 
                                                    $row['status'] === 'accepted' ? 'fa-check-circle' : 'fa-times-circle'
                                                ?>"></i>
                                                <?= ucfirst($row['status']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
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
        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const form = this.closest('form');
                const action = this.value;
                
                const confirmMessage = action === 'accept' ? 
                    'Are you sure you want to accept this order?' : 
                    'Are you sure you want to reject this order?';
                
                if (!confirm(confirmMessage)) {
                    e.preventDefault();
                    return false;
                }
                
                this.classList.add('loading');
                this.innerHTML = `<div class="spinner"></div> ${action === 'accept' ? 'Accepting...' : 'Rejecting...'}`;
                this.style.pointerEvents = 'none';
                
                // Prevent multiple submissions
                form.style.pointerEvents = 'none';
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

            // Animate table rows
            const rows = document.querySelectorAll('.orders-table tbody tr');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(20px)';
                
                setTimeout(() => {
                    row.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
                    row.style.opacity = '1'
                    row.style.transform = 'translateX(0)';
                }, 200 + (index * 50));
            });
        });

        // Add hover effects to table rows
        const tableRows = document.querySelectorAll('.orders-table tbody tr');
        tableRows.forEach(row => {
            row.addEventListener('mouseenter', () => {
                row.style.transform = 'translateY(-2px)';
                row.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.08)';
            });
            
            row.addEventListener('mouseleave', () => {
                row.style.transform = 'translateY(0)';
                row.style.boxShadow = 'none';
            });
        });
    </script>
</body>
</html>