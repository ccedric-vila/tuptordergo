<?php
session_start();
include '../config/db.php';

// Redirect if user not logged in or not a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ✅ 1. Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = max(1, intval($_POST['quantity']));

    $check_stmt = $conn->prepare("SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
    $check_stmt->bind_param("ii", $user_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result && $check_result->num_rows > 0) {
        $row = $check_result->fetch_assoc();
        $new_quantity = $row['quantity'] + $quantity;
        $update_stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $new_quantity, $row['id']);
        $update_stmt->execute();
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
        $insert_stmt->execute();
    }

    header("Location: cart.php");
    exit;
}

// ✅ 2. Handle cart update actions: increment, decrement, remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['cart_id'])) {
    $cart_id = intval($_POST['cart_id']);
    $action = $_POST['action'];

    if ($action === 'increment') {
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = quantity + 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();
    } elseif ($action === 'decrement') {
        $check = $conn->prepare("SELECT quantity FROM cart_items WHERE id = ? AND user_id = ?");
        $check->bind_param("ii", $cart_id, $user_id);
        $check->execute();
        $result = $check->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            if ($row['quantity'] > 1) {
                $stmt = $conn->prepare("UPDATE cart_items SET quantity = quantity - 1 WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $cart_id, $user_id);
                $stmt->execute();
            }
        }
    } elseif ($action === 'remove') {
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();
    }

    header("Location: cart.php");
    exit;
}

// ✅ 3. Fetch cart items for this user
$cart_sql = $conn->prepare("
    SELECT ci.id AS cart_id, ci.quantity, p.id AS product_id, p.name, p.price, p.image_url
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = ?
");
$cart_sql->bind_param("i", $user_id);
$cart_sql->execute();
$cart_items = $cart_sql->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Shopping</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: slideIn 0.6s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            padding: 30px;
            text-align: center;
            position: relative;
        }

        .back-btn {
            position: absolute;
            left: 30px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-50%) translateX(-5px);
        }

        .header h2 {
            color: white;
            font-size: 28px;
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .cart-content {
            padding: 30px;
        }

        .cart-item {
            background: #fafafa;
            margin-bottom: 20px;
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .cart-item:hover {
            background: #f5f5f5;
            border-color: #e67e22;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.1);
        }

        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
            margin-right: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .cart-item:hover img {
            transform: scale(1.05);
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-details h3 {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .price-info {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .price-highlight {
            color: #e67e22;
            font-weight: 600;
        }

        .controls-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            background: white;
            border-radius: 25px;
            padding: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .quantity-controls form {
            display: inline;
        }

        .quantity-controls button {
            background: #e67e22;
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quantity-controls button:hover {
            background: #d35400;
            transform: scale(1.1);
        }

        .quantity-display {
            padding: 0 15px;
            font-weight: 600;
            color: #2c3e50;
            min-width: 30px;
            text-align: center;
        }

        .remove-btn button {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .remove-btn button:hover {
            background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .summary-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            margin: 30px -30px -30px;
            padding: 30px;
            border-top: 1px solid #dee2e6;
        }

        .total {
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .total-label {
            font-size: 16px;
            color: #7f8c8d;
            font-weight: 400;
        }

        .total-amount {
            color: #e67e22;
            font-size: 32px;
            display: block;
            margin-top: 5px;
        }

        .order-btn {
            text-align: center;
        }

        .order-btn button {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 16px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.3);
            position: relative;
            overflow: hidden;
        }

        .order-btn button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .order-btn button:hover::before {
            left: 100%;
        }

        .order-btn button:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(230, 126, 34, 0.4);
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-cart i {
            font-size: 80px;
            color: #bdc3c7;
            margin-bottom: 20px;
        }

        .empty-cart h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #95a5a6;
        }

        .empty-cart p {
            font-size: 16px;
            margin-bottom: 30px;
        }

        .continue-shopping {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            text-decoration: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .continue-shopping:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.3);
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
                border-radius: 15px;
            }
            
            .header {
                padding: 20px 15px;
            }
            
            .back-btn {
                left: 15px;
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .cart-content {
                padding: 20px 15px;
            }
            
            .cart-item {
                flex-direction: column;
                text-align: center;
                padding: 15px;
            }
            
            .cart-item img {
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .controls-wrapper {
                justify-content: center;
                margin-top: 15px;
            }
            
            .summary-section {
                margin: 20px -15px -20px;
                padding: 20px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h2><i class="fas fa-shopping-cart"></i> Your Cart</h2>
        </div>

        <div class="cart-content">
            <?php
            $grand_total = 0;

            if ($cart_items && $cart_items->num_rows > 0) {
                while ($item = $cart_items->fetch_assoc()) {
                    $cart_id = $item['cart_id'];
                    $name = htmlspecialchars($item['name']);
                    $price = number_format($item['price'], 2);
                    $qty = $item['quantity'];
                    $image = $item['image_url'] ?: 'default-product.jpg';
                    $subtotal = $item['price'] * $qty;
                    $grand_total += $subtotal;
                    $subtotalFormatted = number_format($subtotal, 2);

                    echo "
                    <div class='cart-item'>
                        <img src='../images/$image' alt='$name'>
                        <div class='cart-item-details'>
                            <h3>$name</h3>
                            <div class='price-info'>
                                ₱$price × $qty = <span class='price-highlight'>₱$subtotalFormatted</span>
                            </div>
                            <div class='controls-wrapper'>
                                <div class='quantity-controls'>
                                    <form method='POST'>
                                        <input type='hidden' name='cart_id' value='$cart_id'>
                                        <input type='hidden' name='action' value='decrement'>
                                        <button type='submit'><i class='fas fa-minus'></i></button>
                                    </form>
                                    <span class='quantity-display'>$qty</span>
                                    <form method='POST'>
                                        <input type='hidden' name='cart_id' value='$cart_id'>
                                        <input type='hidden' name='action' value='increment'>
                                        <button type='submit'><i class='fas fa-plus'></i></button>
                                    </form>
                                </div>
                                <div class='remove-btn'>
                                    <form method='POST'>
                                        <input type='hidden' name='cart_id' value='$cart_id'>
                                        <input type='hidden' name='action' value='remove'>
                                        <button type='submit'>
                                            <i class='fas fa-trash'></i> Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>";
                }

                echo "<div class='summary-section'>";
                echo "<div class='total'>";
                echo "<span class='total-label'>Total Amount</span>";
                echo "<span class='total-amount'>₱" . number_format($grand_total, 2) . "</span>";
                echo "</div>";
                echo "<div class='order-btn'>";
                echo "<form method='GET' action='cart_checkout.php'>";
                echo "<button type='submit' name='cart_checkout'>";
                echo "<i class='fas fa-credit-card'></i> Proceed to Checkout";
                echo "</button>";
                echo "</form>";
                echo "</div>";
                echo "</div>";
            } else {
                echo "<div class='empty-cart'>";
                echo "<i class='fas fa-shopping-cart'></i>";
                echo "<h3>Your cart is empty</h3>";
                echo "<p>Looks like you haven't added anything to your cart yet.</p>";
                echo "<a href='dashboard.php' class='continue-shopping'>";
                echo "<i class='fas fa-shopping-bag'></i> Continue Shopping";
                echo "</a>";
                echo "</div>";
            }
            ?>
        </div>
    </div>
</body>
</html>