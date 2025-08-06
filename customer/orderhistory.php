<?php
session_start();
include '../config/db.php';

// Only allow logged-in customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch all orders for the customer
$sql = "
SELECT 
    o.id AS order_id,
    p.name AS product_name,
    u.fullname AS vendor_name,
    o.quantity,
    p.price,
    o.payment_method,
    o.created_at
FROM orders o
JOIN products p ON o.product_id = p.id
JOIN users u ON o.vendor_id = u.id
WHERE o.customer_id = ?
ORDER BY o.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch all reviewed order IDs by this customer
$reviewed_order_ids = [];
$review_sql = "SELECT order_id FROM reviews WHERE customer_id = ?";
$stmt = $conn->prepare($review_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$review_result = $stmt->get_result();
while ($row = $review_result->fetch_assoc()) {
    $reviewed_order_ids[] = $row['order_id'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Order History</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #e67e22;
            --primary-dark: #d35400;
            --primary-light: #fdf6f0;
            --primary-lighter: #fef9f4;
            --accent: #f39c12;
            --text: #2c3e50;
            --text-light: #7f8c8d;
            --text-muted: #95a5a6;
            --bg: #f8fafc;
            --card-bg: #ffffff;
            --border: #e9ecef;
            --shadow-light: rgba(230, 126, 34, 0.08);
            --shadow-medium: rgba(230, 126, 34, 0.15);
            --shadow-strong: rgba(230, 126, 34, 0.25);
            --success: #27ae60;
            --success-light: #d5f4e6;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--bg) 0%, #ecf0f1 100%);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border-radius: var(--radius-xl);
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 20px 40px var(--shadow-medium);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            backdrop-filter: blur(20px);
        }
        
        .page-header::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            position: relative;
            z-index: 1;
        }
        
        .page-title {
            color: white;
            margin: 0;
            font-size: 32px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .page-title i {
            font-size: 28px;
            background: rgba(255, 255, 255, 0.2);
            padding: 12px;
            border-radius: var(--radius-md);
            backdrop-filter: blur(10px);
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .orders-container {
            background: var(--card-bg);
            border-radius: var(--radius-xl);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        .orders-header {
            background: linear-gradient(135deg, var(--primary-lighter) 0%, var(--primary-light) 100%);
            padding: 30px 40px;
            border-bottom: 2px solid var(--primary-light);
        }
        
        .orders-stats {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--primary-dark);
            font-weight: 600;
        }
        
        .stat-item i {
            font-size: 20px;
            background: var(--primary);
            color: white;
            padding: 8px;
            border-radius: var(--radius-sm);
        }
        
        .table-container {
            overflow-x: auto;
            padding: 0;
        }
        
        .order-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 14px;
        }
        
        .order-table thead th {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            color: white;
            font-weight: 600;
            padding: 20px 16px;
            text-align: left;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .order-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--border);
        }
        
        .order-table tbody tr:hover {
            background: linear-gradient(135deg, var(--primary-lighter) 0%, var(--primary-light) 100%);
            transform: scale(1.01);
            box-shadow: 0 4px 15px var(--shadow-light);
        }
        
        .order-table tbody td {
            padding: 20px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            vertical-align: middle;
        }
        
        .order-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .date-cell {
            font-weight: 500;
            color: var(--text-light);
        }
        
        .product-cell {
            font-weight: 600;
            color: var(--text);
        }
        
        .vendor-cell {
            color: var(--text-light);
            font-weight: 500;
        }
        
        .price-cell {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 15px;
        }
        
        .quantity-cell {
            text-align: center;
            font-weight: 600;
            background: var(--primary-light);
            border-radius: var(--radius-sm);
            padding: 4px 8px !important;
            color: var(--primary-dark);
        }
        
        .total-cell {
            font-weight: 700;
            color: var(--primary-dark);
            font-size: 16px;
        }
        
        .payment-cell {
            text-transform: capitalize;
            font-weight: 500;
            padding: 6px 12px !important;
            background: var(--bg);
            border-radius: var(--radius-sm);
            color: var(--text-light);
        }
        
        .review-cell {
            text-align: center;
        }
        
        .reviewed-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--success-light);
            color: var(--success);
            padding: 8px 16px;
            border-radius: var(--radius-md);
            font-weight: 600;
            font-size: 13px;
        }
        
        .reviewed-badge i {
            font-size: 14px;
        }
        
        .review-btn {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            color: white;
            border: none;
            padding: 10px 18px;
            cursor: pointer;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .review-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px var(--shadow-medium);
        }
        
        .review-btn:active {
            transform: translateY(0);
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            color: var(--text-muted);
        }
        
        .empty-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-lighter) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            color: var(--primary);
        }
        
        .empty-state h3 {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            font-size: 16px;
            margin: 0;
            max-width: 400px;
            margin: 0 auto;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                padding: 30px 15px;
            }
            
            .page-header {
                padding: 30px 25px;
            }
            
            .page-title {
                font-size: 28px;
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .orders-header {
                padding: 20px;
            }
            
            .orders-stats {
                justify-content: center;
                gap: 20px;
            }
            
            .order-table thead {
                display: none;
            }
            
            .order-table tbody tr {
                display: block;
                margin-bottom: 25px;
                border-radius: var(--radius-lg);
                box-shadow: 0 8px 20px rgba(0,0,0,0.08);
                padding: 25px;
                border: 1px solid var(--border);
            }
            
            .order-table tbody tr:hover {
                transform: none;
                box-shadow: 0 12px 30px rgba(0,0,0,0.12);
            }
            
            .order-table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 12px 0;
                border-bottom: 1px solid var(--border);
            }
            
            .order-table tbody td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--primary-dark);
                text-transform: uppercase;
                font-size: 12px;
                letter-spacing: 0.5px;
                flex-shrink: 0;
                min-width: 80px;
            }
            
            .order-table tbody td:last-child {
                border-bottom: none;
                justify-content: center;
                padding-top: 20px;
            }
            
            .quantity-cell,
            .payment-cell {
                padding: 4px 8px !important;
            }
        }
        
        @media (max-width: 480px) {
            .page-header {
                padding: 25px 20px;
            }
            
            .orders-header {
                padding: 15px;
            }
            
            .order-table tbody tr {
                padding: 20px;
            }
            
            .empty-state {
                padding: 60px 20px;
            }
            
            .empty-icon {
                width: 100px;
                height: 100px;
                font-size: 40px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <div class="header-content">
            <h1 class="page-title">
                <i class="fas fa-receipt"></i>
                Order History
            </h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>
    </div>

    <div class="orders-container">
        <?php if (count($orders) > 0): ?>
            <div class="orders-header">
                <div class="orders-stats">
                    <div class="stat-item">
                        <i class="fas fa-shopping-bag"></i>
                        <span><?= count($orders) ?> Total Orders</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-star"></i>
                        <span><?= count($reviewed_order_ids) ?> Reviewed</span>
                    </div>
                </div>
            </div>
            
            <div class="table-container">
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Order Date</th>
                            <th>Product</th>
                            <th>Vendor</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td data-label="Date" class="date-cell">
                                    <?= date('M j, Y', strtotime($order['created_at'])) ?><br>
                                    <small style="color: var(--text-muted);"><?= date('g:i A', strtotime($order['created_at'])) ?></small>
                                </td>
                                <td data-label="Product" class="product-cell">
                                    <?= htmlspecialchars($order['product_name']) ?>
                                </td>
                                <td data-label="Vendor" class="vendor-cell">
                                    <?= htmlspecialchars($order['vendor_name']) ?>
                                </td>
                                <td data-label="Price" class="price-cell">
                                    ₱<?= number_format($order['price'], 2) ?>
                                </td>
                                <td data-label="Qty" class="quantity-cell">
                                    <?= $order['quantity'] ?>
                                </td>
                                <td data-label="Total" class="total-cell">
                                    ₱<?= number_format($order['price'] * $order['quantity'], 2) ?>
                                </td>
                                <td data-label="Payment" class="payment-cell">
                                    <?= htmlspecialchars($order['payment_method']) ?>
                                </td>
                                <td data-label="Review" class="review-cell">
                                    <?php if (in_array($order['order_id'], $reviewed_order_ids)): ?>
                                        <div class="reviewed-badge">
                                            <i class="fas fa-check-circle"></i>
                                            Reviewed
                                        </div>
                                    <?php else: ?>
                                        <form action="reviews/reviews.php" method="GET" style="margin:0;">
                                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                            <input type="hidden" name="product_name" value="<?= htmlspecialchars($order['product_name']) ?>">
                                            <button type="submit" class="review-btn">
                                                <i class="fas fa-star"></i>
                                                Review
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h3>No Orders Yet</h3>
                <p>You haven't placed any orders yet. Start shopping to see your order history here!</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>