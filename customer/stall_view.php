<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$customer_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'] ?? 'Customer';

// Get vendor_id from URL
$vendorId = isset($_GET['vendor_id']) ? intval($_GET['vendor_id']) : 1;

// Fetch cart item quantity
$cart_count = 0;
$cart_stmt = $conn->prepare("SELECT SUM(quantity) AS total FROM cart_items WHERE user_id = ?");
$cart_stmt->bind_param("i", $customer_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();
if ($cart_row = $cart_result->fetch_assoc()) {
    $cart_count = $cart_row['total'] ?? 0;
}

// Fetch vendor name
$vendor_stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$vendor_stmt->bind_param("i", $vendorId);
$vendor_stmt->execute();
$vendor_result = $vendor_stmt->get_result();
$vendor_name = $vendor_result->fetch_assoc()['fullname'] ?? 'Vendor';

// Fetch products for the specified vendor
$sql = "SELECT * FROM products WHERE vendor_id = ? AND is_approved = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendorId);
$stmt->execute();
$product_query = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title><?php echo htmlspecialchars($vendor_name); ?> - Products | TUPTOrderGo</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --primary-orange: #FF6B35;
    --secondary-orange: #FF8C42;
    --accent-orange: #FFB347;
    --dark-orange: #E55A2B;
    --light-orange: #FFF4F0;
    --text-dark: #2D3748;
    --text-light: #718096;
    --success: #27AE60;
    --danger: #E74C3C;
    --warning: #F39C12;
    --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
    --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
    --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
    --border-radius: 12px;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    padding: 0;
    background: #f8f9fa;
    color: var(--text-dark);
    min-height: 100vh;
}

.page-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 90px 20px 30px;
}

.top-bar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: white;
    box-shadow: var(--shadow-md);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 25px;
    z-index: 1000;
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.top-bar h2 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--primary-orange);
    display: flex;
    align-items: center;
    gap: 10px;
}

.top-bar h2 i {
    font-size: 1.1em;
}

.nav-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: var(--border-radius);
    font-weight: 500;
    font-size: 0.875rem;
    text-decoration: none;
    transition: all 0.2s ease;
}

.back-btn {
    background: var(--primary-orange);
    color: white;
}

.back-btn:hover {
    background: var(--dark-orange);
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
}

.cart-icon {
    position: relative;
    background: var(--primary-orange);
    color: white;
    padding: 8px 16px;
    border-radius: var(--border-radius);
}

.cart-icon:hover {
    background: var(--dark-orange);
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
}

.cart-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: var(--danger);
    color: white;
    font-size: 0.7rem;
    font-weight: 600;
    min-width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2px;
}

.page-header {
    margin-bottom: 30px;
    text-align: center;
}

.page-header h1 {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--primary-orange);
    margin-bottom: 10px;
}

.page-header p {
    color: var(--text-light);
    font-size: 1rem;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-top: 30px;
}

.product-card {
    background: white;
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow-md);
    transition: all 0.3s ease;
    position: relative;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.product-image {
    height: 200px;
    overflow: hidden;
    position: relative;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.product-card:hover .product-image img {
    transform: scale(1.05);
}

.product-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 500;
}

.product-content {
    padding: 20px;
}

.product-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--text-dark);
}

.product-price {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--primary-orange);
    margin-bottom: 15px;
}

.product-actions {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.action-btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px;
    border-radius: 8px;
    font-weight: 500;
    font-size: 0.875rem;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
}

.cart-btn {
    background: var(--primary-orange);
    color: white;
}

.cart-btn:hover {
    background: var(--dark-orange);
    transform: translateY(-1px);
}

.order-btn {
    background: var(--success);
    color: white;
}

.order-btn:hover {
    background: #219955;
    transform: translateY(-1px);
}

.product-reviews {
    margin-top: 20px;
    border-top: 1px solid #f1f1f1;
    padding-top: 15px;
    max-height: 150px;
    overflow-y: auto;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 5px;
}

.review-customer {
    font-weight: 500;
    font-size: 0.875rem;
    color: var(--text-dark);
}

.review-stars {
    color: gold;
    font-size: 0.75rem;
}

.review-comment {
    font-size: 0.8125rem;
    color: var(--text-light);
    line-height: 1.5;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px dashed #eee;
}

.review-comment:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.no-reviews {
    font-size: 0.8125rem;
    color: #aaa;
    text-align: center;
    padding: 10px 0;
}

.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 50px 20px;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-md);
}

.empty-state i {
    font-size: 3rem;
    color: #ddd;
    margin-bottom: 15px;
}

.empty-state h3 {
    font-size: 1.25rem;
    color: var(--text-dark);
    margin-bottom: 10px;
}

.empty-state p {
    color: var(--text-light);
    max-width: 500px;
    margin: 0 auto;
}

@media (max-width: 768px) {
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
    }
}

@media (max-width: 480px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .top-bar {
        padding: 12px 15px;
    }
    
    .top-bar h2 {
        font-size: 1.1rem;
    }
    
    .nav-btn {
        padding: 6px 12px;
        font-size: 0.8125rem;
    }
    
    .page-container {
        padding: 80px 15px 25px;
    }
}
</style>
</head>
<body>

<div class="top-bar">
    <a href="dashboard.php" class="nav-btn back-btn">
        <i class="fas fa-arrow-left"></i>
        Back
    </a>
    <h2><i class="fas fa-store"></i> TUPTOrderGo</h2>
    <a href="cart.php" class="nav-btn cart-icon">
        <i class="fas fa-shopping-cart"></i>
        <?php if ($cart_count > 0): ?>
            <span class="cart-badge"><?php echo $cart_count; ?></span>
        <?php endif; ?>
    </a>
</div>

<div class="page-container">
    <div class="page-header">
        <h1><?php echo htmlspecialchars($vendor_name); ?>'s Products</h1>
        <p>Browse and order from our delicious selection</p>
    </div>

    <div class="products-grid">
        <?php
        if ($product_query->num_rows > 0) {
            while ($product = $product_query->fetch_assoc()) {
                $id = $product['id'];
                $name = htmlspecialchars($product['name']);
                $price = number_format($product['price'], 2);
                $image = $product['image_url'] ? htmlspecialchars($product['image_url']) : 'default-product.jpg';

                // Fetch reviews
                $reviewStmt = $conn->prepare("
                    SELECT r.rating, r.comment, u.fullname
                    FROM reviews r
                    JOIN orders o ON r.order_id = o.id
                    JOIN users u ON r.customer_id = u.id
                    WHERE o.product_id = ?
                    ORDER BY r.created_at DESC
                    LIMIT 5
                ");
                $reviewStmt->bind_param("i", $id);
                $reviewStmt->execute();
                $reviews = $reviewStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $reviewStmt->close();

                echo "<div class='product-card'>
                    <div class='product-image'>
                        <img src='../images/$image' alt='$name'>
                    </div>
                    <div class='product-content'>
                        <h3 class='product-title'>$name</h3>
                        <div class='product-price'>₱$price</div>
                        
                        <div class='product-actions'>
                            <a href='add_to_cart.php?product_id=$id' class='action-btn cart-btn'>
                                <i class='fas fa-cart-plus'></i> Add to Cart
                            </a>
                            <a href='orders.php?product_id=$id' class='action-btn order-btn'>
                                <i class='fas fa-utensils'></i> Order Now
                            </a>
                        </div>
                        
                        <div class='product-reviews'>";
                
                if ($reviews) {
                    foreach ($reviews as $r) {
                        $stars = str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']);
                        $customer = htmlspecialchars($r['fullname']);
                        $comment = nl2br(htmlspecialchars($r['comment']));
                        echo "<div class='review-comment'>
                                <div class='review-header'>
                                    <span class='review-customer'>$customer</span>
                                    <span class='review-stars'>$stars</span>
                                </div>
                                <p>$comment</p>
                              </div>";
                    }
                } else {
                    echo "<p class='no-reviews'>No reviews yet</p>";
                }
                
                echo "</div></div></div>";
            }
        } else {
            echo "<div class='empty-state'>
                    <i class='fas fa-box-open'></i>
                    <h3>No Products Available</h3>
                    <p>This stall doesn't have any products listed yet. Please check back later.</p>
                  </div>";
        }
        ?>
    </div>
</div>

</body>
</html>