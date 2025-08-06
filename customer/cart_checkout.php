<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$customer_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'];

    $cart_stmt = $conn->prepare("SELECT product_id, quantity FROM cart_items WHERE user_id = ?");
    $cart_stmt->bind_param("i", $customer_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();

    $order_ids = [];

    while ($row = $cart_result->fetch_assoc()) {
        $product_id = $row['product_id'];
        $quantity = $row['quantity'];

        $vendor_stmt = $conn->prepare("SELECT vendor_id FROM products WHERE id = ?");
        $vendor_stmt->bind_param("i", $product_id);
        $vendor_stmt->execute();
        $vendor_result = $vendor_stmt->get_result();
        $vendor_id = $vendor_result->fetch_assoc()['vendor_id'];

        $order_stmt = $conn->prepare("INSERT INTO orders (customer_id, vendor_id, product_id, quantity, payment_method, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $order_stmt->bind_param("iiiis", $customer_id, $vendor_id, $product_id, $quantity, $payment_method);
        $order_stmt->execute();
        $order_ids[] = $order_stmt->insert_id;
    }

    $delete_cart = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
    $delete_cart->bind_param("i", $customer_id);
    $delete_cart->execute();

    $encoded = urlencode(implode(",", $order_ids));
    header("Location: order_success.php?order_ids=$encoded");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Checkout - TUPTOrderGo</title>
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
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60"><defs><pattern id="checkout-pattern" width="60" height="60" patternUnits="userSpaceOnUse"><circle cx="15" cy="15" r="1.5" fill="rgba(255,255,255,0.1)"/><circle cx="45" cy="45" r="1" fill="rgba(255,255,255,0.08)"/><circle cx="30" cy="8" r="0.8" fill="rgba(255,255,255,0.12)"/><circle cx="8" cy="38" r="1.2" fill="rgba(255,255,255,0.09)"/></pattern></defs><rect width="60" height="60" fill="url(%23checkout-pattern)"/></svg>') repeat;
        pointer-events: none;
        z-index: 0;
    }

    .cart-box {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        max-width: 980px;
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

    .cart-box::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 80%;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255, 107, 53, 0.5), transparent);
    }

    .back-btn {
        text-decoration: none;
        color: white;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        font-size: 14px;
        font-weight: 600;
        padding: 12px 20px;
        border-radius: 50px;
        position: absolute;
        top: 24px;
        left: 24px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(255, 107, 53, 0.4);
        display: flex;
        align-items: center;
        gap: 8px;
        z-index: 10;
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

    header {
        text-align: center;
        font-size: 2.5rem;
        font-weight: 700;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 32px;
        position: relative;
        letter-spacing: -0.5px;
        padding-top: 20px;
    }

    header::after {
        content: '';
        position: absolute;
        bottom: -8px;
        left: 50%;
        transform: translateX(-50%);
        width: 120px;
        height: 3px;
        background: linear-gradient(90deg, #ff6b35, #f39c12);
        border-radius: 2px;
    }

    h2 {
        font-size: 1.8rem;
        color: #333;
        margin-bottom: 28px;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        font-weight: 600;
        position: relative;
    }

    h2::before {
        content: '';
        position: absolute;
        top: -12px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 2px;
        background: linear-gradient(90deg, #ff6b35, #f39c12);
        border-radius: 1px;
    }

    .cart-icon {
        font-size: 1.6rem;
        color: #ff6b35;
        filter: drop-shadow(0 2px 4px rgba(255, 107, 53, 0.3));
    }

    .cart-item {
        display: flex;
        align-items: center;
        gap: 24px;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 248, 245, 0.9));
        padding: 24px;
        border-radius: 20px;
        margin-bottom: 20px;
        border: 1px solid rgba(255, 107, 53, 0.2);
        transition: all 0.4s ease;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
    }

    .cart-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 107, 53, 0.1), transparent);
        transition: left 0.8s ease;
    }

    .cart-item:hover {
        transform: translateY(-4px) scale(1.01);
        box-shadow: 
            0 15px 40px rgba(255, 107, 53, 0.2),
            0 5px 15px rgba(0, 0, 0, 0.1);
        border-color: rgba(255, 107, 53, 0.4);
    }

    .cart-item:hover::before {
        left: 100%;
    }

    .cart-item img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 16px;
        border: 3px solid rgba(255, 107, 53, 0.3);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        transition: transform 0.3s ease;
    }

    .cart-item:hover img {
        transform: scale(1.05);
    }

    .cart-details {
        flex: 1;
        display: grid;
        gap: 8px;
    }

    .cart-details span.name {
        font-size: 18px;
        font-weight: 600;
        color: #333;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        padding-bottom: 8px;
        border-bottom: 1px solid rgba(255, 107, 53, 0.2);
    }

    .cart-details span:not(.name) {
        font-size: 15px;
        color: #666;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 0;
        transition: all 0.3s ease;
    }

    .cart-details span:not(.name):hover {
        color: #ff6b35;
        padding-left: 8px;
    }

    .detail-icon {
        color: #ff6b35;
        font-size: 14px;
        width: 16px;
        text-align: center;
    }

    .empty {
        background: linear-gradient(135deg, rgba(255, 107, 53, 0.1), rgba(243, 156, 18, 0.1));
        color: #333;
        text-align: center;
        padding: 40px 24px;
        border-radius: 20px;
        font-style: italic;
        font-size: 18px;
        margin-bottom: 28px;
        border: 2px dashed rgba(255, 107, 53, 0.3);
        backdrop-filter: blur(10px);
        position: relative;
    }

    .empty::before {
        content: '🛒';
        display: block;
        font-size: 4rem;
        margin-bottom: 16px;
        filter: grayscale(0.3);
    }

    .total {
        text-align: center;
        font-size: 2rem;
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

    .total::before {
        content: '💰';
        position: absolute;
        top: -12px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 1.8rem;
        background: rgba(255, 255, 255, 0.95);
        padding: 6px 10px;
        border-radius: 50%;
        border: 2px solid rgba(255, 107, 53, 0.3);
    }

    form {
        margin-top: 32px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        background: rgba(255, 248, 245, 0.7);
        padding: 32px;
        border-radius: 20px;
        border: 1px solid rgba(255, 107, 53, 0.2);
        backdrop-filter: blur(10px);
    }

    .payment-section {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        width: 100%;
        max-width: 400px;
    }

    .payment-label {
        font-size: 1.2rem;
        font-weight: 600;
        color: #333;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    select {
        padding: 16px 20px;
        font-size: 16px;
        font-family: 'Poppins', sans-serif;
        border: 2px solid rgba(255, 107, 53, 0.3);
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.9);
        color: #333;
        transition: all 0.3s ease;
        width: 100%;
        cursor: pointer;
    }

    select:focus {
        outline: none;
        border-color: #ff6b35;
        background: #fff;
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(255, 107, 53, 0.2);
    }

    select option {
        padding: 12px;
        background: #fff;
        color: #333;
        font-family: 'Poppins', sans-serif;
    }

    button {
        padding: 16px 32px;
        background: linear-gradient(135deg, #ff6b35, #f39c12);
        color: white;
        font-size: 16px;
        font-weight: 600;
        font-family: 'Poppins', sans-serif;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        gap: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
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

    .cart-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 24px;
        padding: 20px;
        background: rgba(255, 248, 245, 0.7);
        border-radius: 16px;
        border: 1px solid rgba(255, 107, 53, 0.2);
    }

    .summary-item {
        text-align: center;
        padding: 16px;
        background: rgba(255, 255, 255, 0.8);
        border-radius: 12px;
        border: 1px solid rgba(255, 107, 53, 0.2);
    }

    .summary-item .number {
        font-size: 1.8rem;
        font-weight: 700;
        color: #ff6b35;
        display: block;
        margin-bottom: 4px;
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
        
        .cart-box {
            padding: 24px 20px;
        }
        
        .back-btn {
            position: static;
            margin-bottom: 20px;
            align-self: flex-start;
        }
        
        header {
            font-size: 2rem;
            padding-top: 0;
        }
        
        .cart-item {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .cart-item img {
            width: 120px;
            height: 120px;
        }
        
        .cart-details {
            width: 100%;
        }
        
        form {
            padding: 24px 16px;
        }
        
        .cart-summary {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width: 480px) {
        .cart-box {
            padding: 20px 16px;
        }
        
        .total {
            font-size: 1.6rem;
        }
        
        .cart-item img {
            width: 100px;
            height: 100px;
        }
    }
</style>
</head>
<body>

<div class="cart-box">
    <a href="cart.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back
    </a>
    
    <header>
        TUPTOrderGo Checkout
    </header>
    
    <h2>
        <i class="fas fa-shopping-cart cart-icon"></i>
        Review Your Cart
    </h2>

    <?php
    $cart_display_stmt = $conn->prepare("
        SELECT p.name, p.image_url, p.price, ci.quantity 
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.user_id = ?
    ");
    $cart_display_stmt->bind_param("i", $customer_id);
    $cart_display_stmt->execute();
    $cart_display_result = $cart_display_stmt->get_result();

    $total = 0;
    $item_count = 0;

    if ($cart_display_result->num_rows === 0) {
        echo "<div class='empty'>Your cart is empty. Add items first!</div>";
    } else {
        // Count items first
        $temp_result = $cart_display_result;
        while ($temp_item = $temp_result->fetch_assoc()) {
            $item_count++;
            $total += $temp_item['price'] * $temp_item['quantity'];
        }
        
        // Reset the result pointer
        $cart_display_stmt->execute();
        $cart_display_result = $cart_display_stmt->get_result();
        
        echo "<div class='cart-summary'>";
        echo "<div class='summary-item'>";
        echo "<span class='number'>$item_count</span>";
        echo "<span class='label'>Items in Cart</span>";
        echo "</div>";
        echo "<div class='summary-item'>";
        echo "<span class='number'>₱" . number_format($total, 2) . "</span>";
        echo "<span class='label'>Total Amount</span>";
        echo "</div>";
        echo "</div>";

        while ($item = $cart_display_result->fetch_assoc()) {
            $imageFile = !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : 'no-image.png';
            $imagePath = "../images/" . $imageFile;

            $price = $item['price'];
            $quantity = $item['quantity'];
            $subtotal = $price * $quantity;

            echo "<div class='cart-item'>";
            echo "<img src='$imagePath' alt='Product'>";
            echo "<div class='cart-details'>";
            echo "<span class='name'><i class='fas fa-box detail-icon'></i>" . htmlspecialchars($item['name']) . "</span>";
            echo "<span><i class='fas fa-sort-numeric-up detail-icon'></i>Quantity: " . htmlspecialchars($quantity) . "</span>";
            echo "<span><i class='fas fa-peso-sign detail-icon'></i>Price: ₱" . number_format($price, 2) . "</span>";
            echo "<span><i class='fas fa-calculator detail-icon'></i>Subtotal: ₱" . number_format($subtotal, 2) . "</span>";
            echo "</div></div>";
        }
        echo "<div class='total'>Total: ₱" . number_format($total, 2) . "</div>";
    }
    ?>

    <?php if ($cart_display_result->num_rows > 0): ?>
    <form method="POST">
        <div class="payment-section">
            <div class="payment-label">
                <i class="fas fa-credit-card"></i>
                Choose Payment Method
            </div>
            <select name="payment_method" required>
                <option value="">-- Select Payment Method --</option>
                <option value="cash">💵 Cash on Delivery</option>
                <option value="gcash">📱 GCash</option>
            </select>
        </div>
        <button type="submit">
            <i class="fas fa-check-circle"></i>
            Confirm All Orders
        </button>
    </form>
    <?php endif; ?>
</div>

</body>
</html>