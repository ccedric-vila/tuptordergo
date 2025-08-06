<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$order_ids = [];

if (isset($_GET['order_id'])) {
    $order_ids[] = intval($_GET['order_id']);
} elseif (isset($_GET['order_ids'])) {
    $ids = explode(",", $_GET['order_ids']);
    foreach ($ids as $id) {
        $order_ids[] = intval($id);
    }
}

$orders = [];
$grand_total = 0;

foreach ($order_ids as $id) {
    $stmt = $conn->prepare("
        SELECT o.*, p.name AS product_name, p.price, p.image_url
        FROM orders o
        JOIN products p ON o.product_id = p.id
        WHERE o.id = ? AND o.customer_id = ?
    ");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $orders[] = $row;
        $grand_total += $row['price'] * $row['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order Receipt - TUPTOrderGo</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #ff9a56 0%, #ff6b35 50%, #f39c12 100%);
        min-height: 100vh;
        padding: 20px;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        position: relative;
    }

    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><defs><pattern id="receipt-pattern" width="80" height="80" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="60" cy="60" r="1.5" fill="rgba(255,255,255,0.08)"/><circle cx="40" cy="10" r="1" fill="rgba(255,255,255,0.12)"/><circle cx="10" cy="50" r="1.2" fill="rgba(255,255,255,0.09)"/></pattern></defs><rect width="80" height="80" fill="url(%23receipt-pattern)"/></svg>') repeat;
        pointer-events: none;
        z-index: 0;
    }

    .receipt-box {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        max-width: 900px;
        width: 100%;
        border-radius: 24px;
        padding: 40px;
        box-shadow: 
            0 25px 70px rgba(255, 107, 53, 0.3),
            0 10px 40px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.8);
        position: relative;
        z-index: 1;
        border: 1px solid rgba(255, 255, 255, 0.3);
        animation: slideInUp 0.8s ease-out;
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(50px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .receipt-box::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 80%;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255, 107, 53, 0.5), transparent);
    }

    .top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 32px;
        padding-bottom: 20px;
        border-bottom: 2px solid rgba(255, 107, 53, 0.1);
        position: relative;
    }

    .top-bar::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 60px;
        height: 2px;
        background: linear-gradient(90deg, #ff6b35, #f39c12);
        border-radius: 1px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        padding: 12px 20px;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        color: white;
        border-radius: 50px;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(255, 107, 53, 0.4);
        position: relative;
        overflow: hidden;
    }

    .back-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
        transition: left 0.6s ease;
    }

    .back-btn:hover {
        background: linear-gradient(135deg, #e55a2b, #d68910);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 107, 53, 0.5);
    }

    .back-btn:hover::before {
        left: 100%;
    }

    .top-bar h2 {
        flex: 1;
        text-align: center;
        margin: 0;
        font-size: 2.2rem;
        font-weight: 700;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
    }

    .receipt-icon {
        font-size: 2rem;
        color: #ff6b35;
        filter: drop-shadow(0 2px 4px rgba(255, 107, 53, 0.3));
    }

    .order-card {
        display: flex;
        gap: 20px;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 248, 245, 0.9));
        padding: 24px;
        border-radius: 20px;
        margin-bottom: 20px;
        align-items: center;
        transition: all 0.4s ease;
        border: 1px solid rgba(255, 107, 53, 0.2);
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
    }

    .order-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 107, 53, 0.1), transparent);
        transition: left 0.8s ease;
    }

    .order-card:hover {
        transform: translateY(-4px) scale(1.02);
        box-shadow: 
            0 15px 40px rgba(255, 107, 53, 0.2),
            0 5px 15px rgba(0, 0, 0, 0.1);
        border-color: rgba(255, 107, 53, 0.4);
    }

    .order-card:hover::before {
        left: 100%;
    }

    .order-card img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 16px;
        border: 3px solid rgba(255, 107, 53, 0.3);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        transition: transform 0.3s ease;
    }

    .order-card:hover img {
        transform: scale(1.05);
    }

    .order-details {
        flex: 1;
        display: grid;
        gap: 8px;
    }

    .order-details p {
        margin: 0;
        font-size: 15px;
        color: #333;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 0;
        border-bottom: 1px solid rgba(255, 107, 53, 0.1);
        transition: all 0.3s ease;
    }

    .order-details p:last-child {
        border-bottom: none;
    }

    .order-details p:hover {
        padding-left: 8px;
        color: #ff6b35;
    }

    .order-details p strong {
        color: #ff6b35;
        font-weight: 600;
        min-width: 80px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .detail-icon {
        font-size: 14px;
        color: #ff6b35;
        width: 16px;
        text-align: center;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        color: white;
        box-shadow: 0 2px 8px rgba(255, 107, 53, 0.3);
    }

    .grand-total {
        text-align: center;
        font-size: 1.6rem;
        font-weight: 700;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-top: 24px;
        background-color: rgba(255, 248, 245, 0.9);
        padding: 20px 24px;
        border-radius: 16px;
        border: 2px solid rgba(255, 107, 53, 0.3);
        position: relative;
        backdrop-filter: blur(10px);
        animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.02); }
    }

    .grand-total::before {
        content: '💰';
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 1.5rem;
        background: rgba(255, 255, 255, 0.95);
        padding: 4px 8px;
        border-radius: 50%;
        border: 2px solid rgba(255, 107, 53, 0.3);
    }

    .no-order {
        text-align: center;
        color: #666;
        font-style: italic;
        margin-top: 40px;
        font-size: 18px;
        padding: 40px;
        background: rgba(255, 248, 245, 0.7);
        border-radius: 16px;
        border: 2px dashed rgba(255, 107, 53, 0.3);
    }

    .no-order::before {
        content: '📋';
        display: block;
        font-size: 3rem;
        margin-bottom: 16px;
    }

    .orders-summary {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        padding: 16px 20px;
        background: rgba(255, 248, 245, 0.7);
        border-radius: 12px;
        border: 1px solid rgba(255, 107, 53, 0.2);
    }

    .summary-item {
        text-align: center;
        flex: 1;
    }

    .summary-item .number {
        font-size: 1.8rem;
        font-weight: 700;
        color: #ff6b35;
        display: block;
    }

    .summary-item .label {
        font-size: 14px;
        color: #666;
        text-transform: uppercase;
        font-weight: 500;
        letter-spacing: 0.5px;
    }

    @media(max-width: 768px) {
        body {
            padding: 10px;
        }
        
        .receipt-box {
            padding: 24px 20px;
        }
        
        .top-bar {
            flex-direction: column;
            gap: 16px;
            text-align: center;
        }
        
        .top-bar h2 {
            font-size: 1.8rem;
        }
        
        .order-card {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .order-card img {
            width: 120px;
            height: 120px;
        }
        
        .order-details {
            width: 100%;
        }
        
        .orders-summary {
            flex-direction: column;
            gap: 12px;
        }
        
        .summary-item {
            width: 100%;
            padding: 8px 0;
        }
    }

    @media(max-width: 480px) {
        .receipt-box {
            padding: 20px 16px;
        }
        
        .grand-total {
            font-size: 1.3rem;
        }
        
        .order-card img {
            width: 100px;
            height: 100px;
        }
    }
</style>
</head>
<body>

<div class="receipt-box">
    <div class="top-bar">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>
        <h2>
            <i class="fas fa-receipt receipt-icon"></i>
            Order Receipt
        </h2>
    </div>

    <?php if (empty($orders)): ?>
        <p class="no-order">No order found.</p>
    <?php else: ?>
        <div class="orders-summary">
            <div class="summary-item">
                <span class="number"><?= count($orders) ?></span>
                <span class="label">Total Orders</span>
            </div>
            <div class="summary-item">
                <span class="number">₱<?= number_format($grand_total, 2) ?></span>
                <span class="label">Grand Total</span>
            </div>
        </div>

        <?php foreach ($orders as $order): ?>
            <?php
                $imageFile = !empty($order['image_url']) ? htmlspecialchars($order['image_url']) : 'no-image.png';
                $imagePath = "../images/" . $imageFile;
            ?>
            <div class="order-card">
                <img src="<?= $imagePath ?>" alt="Product Image">
                <div class="order-details">
                    <p>
                        <strong><i class="fas fa-box detail-icon"></i>Product:</strong> 
                        <?= htmlspecialchars($order['product_name']) ?>
                    </p>
                    <p>
                        <strong><i class="fas fa-sort-numeric-up detail-icon"></i>Quantity:</strong> 
                        <?= $order['quantity'] ?>
                    </p>
                    <p>
                        <strong><i class="fas fa-peso-sign detail-icon"></i>Total:</strong> 
                        ₱<?= number_format($order['price'] * $order['quantity'], 2) ?>
                    </p>
                    <p>
                        <strong><i class="fas fa-credit-card detail-icon"></i>Payment:</strong> 
                        <?= htmlspecialchars($order['payment_method']) ?>
                    </p>
                    <p>
                        <strong><i class="fas fa-info-circle detail-icon"></i>Status:</strong> 
                        <span class="status-badge"><?= htmlspecialchars($order['status']) ?></span>
                    </p>
                    <p>
                        <strong><i class="fas fa-calendar-alt detail-icon"></i>Order Date:</strong> 
                        <?= htmlspecialchars($order['created_at']) ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="grand-total">Grand Total: ₱<?= number_format($grand_total, 2) ?></div>
    <?php endif; ?>

</div>

</body>
</html>