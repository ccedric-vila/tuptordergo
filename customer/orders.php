<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['product_id'])) {
    echo "No product selected.";
    exit;
}

$product_id = intval($_GET['product_id']);
$customer_id = $_SESSION['user_id'];

// Fetch product info
$stmt = $conn->prepare("SELECT p.*, u.fullname AS vendor_name FROM products p JOIN users u ON p.vendor_id = u.id WHERE p.id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Product not found.";
    exit;
}

$product = $result->fetch_assoc();
$imageFile = !empty($product['image_url']) ? htmlspecialchars($product['image_url']) : 'no-image.png';
$imagePath = "../images/" . $imageFile;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Confirm Order</title>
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
        background: linear-gradient(135deg, #ff9a56 0%, #ff6b35 100%);
        min-height: 100vh;
        padding: 20px;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
    }

    body::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="80" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="40" cy="60" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>') repeat;
        pointer-events: none;
    }

    .confirm-box {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        max-width: 580px;
        width: 100%;
        border-radius: 24px;
        padding: 40px;
        box-shadow: 
            0 20px 60px rgba(255, 107, 53, 0.3),
            0 8px 32px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.8);
        text-align: center;
        position: relative;
        border: 1px solid rgba(255, 255, 255, 0.3);
        animation: slideUp 0.6s ease-out;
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

    .back-btn {
        position: absolute;
        top: 24px;
        left: 24px;
        text-decoration: none;
        color: #fff;
        font-size: 14px;
        font-weight: 500;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        padding: 10px 18px;
        border-radius: 50px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(255, 107, 53, 0.4);
        display: flex;
        align-items: center;
        gap: 8px;
        z-index: 10;
    }

    .back-btn:hover {
        background: linear-gradient(135deg, #e55a2b, #d68910);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 107, 53, 0.5);
    }

    .header {
        margin-bottom: 32px;
        position: relative;
    }

    .header::before {
        content: '';
        position: absolute;
        top: -20px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 4px;
        background: linear-gradient(90deg, #ff6b35, #f39c12);
        border-radius: 2px;
    }

    h2 {
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
        font-size: 2rem;
        font-weight: 700;
        letter-spacing: -0.5px;
    }

    .subtitle {
        color: #666;
        font-size: 15px;
        font-weight: 400;
    }

    .product-showcase {
        background: linear-gradient(135deg, rgba(255, 107, 53, 0.1), rgba(243, 156, 18, 0.1));
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 28px;
        border: 2px solid rgba(255, 107, 53, 0.2);
        position: relative;
        overflow: hidden;
    }

    .product-showcase::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, transparent 0%, rgba(255, 255, 255, 0.1) 50%, transparent 100%);
        pointer-events: none;
    }

    .product-image {
        width: 200px;
        height: 200px;
        object-fit: cover;
        border-radius: 16px;
        border: 3px solid rgba(255, 107, 53, 0.3);
        margin-bottom: 20px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        transition: transform 0.3s ease;
    }

    .product-image:hover {
        transform: scale(1.02);
    }

    .product-details {
        display: grid;
        gap: 12px;
        text-align: left;
        margin-top: 16px;
    }

    .product-detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        background: rgba(255, 255, 255, 0.7);
        border-radius: 12px;
        border: 1px solid rgba(255, 107, 53, 0.2);
        transition: all 0.3s ease;
    }

    .product-detail-item:hover {
        background: rgba(255, 255, 255, 0.9);
        transform: translateX(4px);
    }

    .product-detail-item .label {
        font-weight: 500;
        color: #333;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .product-detail-item .value {
        font-weight: 600;
        color: #ff6b35;
    }

    .price-value {
        font-size: 1.2em;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    form {
        margin-top: 32px;
        text-align: left;
        background: rgba(255, 255, 255, 0.5);
        padding: 28px;
        border-radius: 20px;
        border: 1px solid rgba(255, 107, 53, 0.2);
    }

    .form-title {
        text-align: center;
        margin-bottom: 24px;
        color: #333;
        font-size: 1.2em;
        font-weight: 600;
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        font-size: 14px;
        color: #333;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    input[type="number"],
    select {
        width: 100%;
        padding: 14px 16px;
        border: 2px solid rgba(255, 107, 53, 0.2);
        border-radius: 12px;
        font-size: 15px;
        font-family: 'Poppins', sans-serif;
        background: rgba(255, 255, 255, 0.9);
        transition: all 0.3s ease;
        color: #333;
    }

    input[type="number"]:focus,
    select:focus {
        outline: none;
        border-color: #ff6b35;
        background: #fff;
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(255, 107, 53, 0.2);
    }

    select option {
        padding: 10px;
        background: #fff;
        color: #333;
    }

    button {
        width: 100%;
        padding: 16px;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        color: white;
        font-weight: 600;
        font-size: 16px;
        font-family: 'Poppins', sans-serif;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        position: relative;
        overflow: hidden;
        margin-top: 12px;
    }

    button::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
        transition: left 0.6s ease;
    }

    button:hover {
        background: linear-gradient(135deg, #e55a2b, #d68910);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255, 107, 53, 0.5);
    }

    button:hover::before {
        left: 100%;
    }

    button:active {
        transform: translateY(0);
    }

    .icon {
        color: #ff6b35;
        font-size: 16px;
    }

    @media (max-width: 600px) {
        .confirm-box {
            margin: 10px;
            padding: 28px 20px;
        }
        
        .back-btn {
            position: static;
            margin-bottom: 20px;
            align-self: flex-start;
        }
        
        .product-image {
            width: 160px;
            height: 160px;
        }
        
        h2 {
            font-size: 1.6rem;
        }
    }
</style>
</head>
<body>

<div class="confirm-box">
    <a href="dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back
    </a>
    
    <div class="header">
        <h2>Confirm Your Order</h2>
        <p class="subtitle">Review your order details before placing</p>
    </div>
    
    <div class="product-showcase">
        <img src="<?= $imagePath ?>" alt="Product Image" class="product-image">
        
        <div class="product-details">
            <div class="product-detail-item">
                <span class="label">
                    <i class="fas fa-box icon"></i>
                    Product
                </span>
                <span class="value"><?= htmlspecialchars($product['name']) ?></span>
            </div>
            
            <div class="product-detail-item">
                <span class="label">
                    <i class="fas fa-peso-sign icon"></i>
                    Price
                </span>
                <span class="value price-value">₱<?= number_format($product['price'], 2) ?></span>
            </div>
            
            <div class="product-detail-item">
                <span class="label">
                    <i class="fas fa-store icon"></i>
                    Vendor
                </span>
                <span class="value"><?= htmlspecialchars($product['vendor_name']) ?></span>
            </div>
        </div>
    </div>

    <form action="add_order.php" method="POST">
        <div class="form-title">
            <i class="fas fa-shopping-cart icon"></i>
            Order Configuration
        </div>
        
        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
        <input type="hidden" name="vendor_id" value="<?= $product['vendor_id'] ?>">
        <input type="hidden" name="price" value="<?= $product['price'] ?>">

        <div class="form-group">
            <label>
                <i class="fas fa-sort-numeric-up icon"></i>
                Quantity:
            </label>
            <input type="number" name="quantity" value="1" min="1" required>
        </div>

        <div class="form-group">
            <label>
                <i class="fas fa-credit-card icon"></i>
                Payment Method:
            </label>
            <select name="payment_method" required>
                <option value="">-- Select Payment Method --</option>
                <option value="Cash on Delivery">💵 Cash on Delivery</option>
                <option value="GCash">📱 GCash</option>
            </select>
        </div>

        <button type="submit">
            <i class="fas fa-check-circle" style="margin-right: 8px;"></i>
            Place Order
        </button>
    </form>
</div>

</body>
</html>