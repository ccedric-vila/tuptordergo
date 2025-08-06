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
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($vendor_name); ?> - Products | TUPTOrderGo</title>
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
    --warning: #F59E0B;
    --white: #FFFFFF;
    --gray-50: #F9FAFB;
    --gray-100: #F3F4F6;
    --gray-200: #E5E7EB;
    --gray-300: #D1D5DB;
    --shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    --shadow-orange: 0 10px 25px -5px rgba(255, 107, 53, 0.15);
    --border-radius: 16px;
    --border-radius-lg: 20px;
    --border-radius-sm: 12px;
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    --transition-fast: all 0.15s ease-out;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

*::before,
*::after {
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    margin: 0;
    padding: 0;
    background: linear-gradient(135deg, var(--ultra-light-orange) 0%, var(--gray-50) 100%);
    color: var(--text-dark);
    min-height: 100vh;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.page-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 120px 24px 40px;
    position: relative;
}

/* Floating background elements */
.page-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 300px;
    background: linear-gradient(135deg, var(--light-orange) 0%, transparent 70%);
    border-radius: 0 0 50px 50px;
    z-index: -1;
}

.top-bar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    box-shadow: var(--shadow-sm);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 32px;
    z-index: 1000;
    border-bottom: 1px solid rgba(255, 107, 53, 0.1);
}

.top-bar h2 {
    margin: 0;
    font-size: 1.375rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 12px;
}

.top-bar h2 i {
    font-size: 1.25em;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.nav-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: var(--border-radius-sm);
    font-weight: 600;
    font-size: 0.875rem;
    text-decoration: none;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.nav-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.nav-btn:hover::before {
    left: 100%;
}

.back-btn {
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    color: white;
    box-shadow: var(--shadow-sm);
}

.back-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-orange);
}

.cart-icon {
    position: relative;
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: white;
    box-shadow: var(--shadow-sm);
}

.cart-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.25);
}

.cart-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    background: linear-gradient(135deg, var(--danger), #DC2626);
    color: white;
    font-size: 0.75rem;
    font-weight: 700;
    min-width: 22px;
    height: 22px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.page-header {
    margin-bottom: 48px;
    text-align: center;
    position: relative;
}

.page-header::before {
    content: '';
    position: absolute;
    top: -20px;
    left: 50%;
    transform: translateX(-50%);
    width: 100px;
    height: 4px;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    border-radius: 2px;
}

.page-header h1 {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 12px;
    font-family: 'Poppins', sans-serif;
}

.page-header p {
    color: var(--text-light);
    font-size: 1.125rem;
    font-weight: 400;
    max-width: 600px;
    margin: 0 auto;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 32px;
    margin-top: 40px;
}

.product-card {
    background: var(--white);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-md);
    transition: var(--transition);
    position: relative;
    border: 1px solid var(--gray-200);
}

.product-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-orange), var(--secondary-orange), var(--accent-orange));
    transform: scaleX(0);
    transition: transform 0.3s ease;
    transform-origin: left;
}

.product-card:hover::before {
    transform: scaleX(1);
}

.product-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-xl);
    border-color: rgba(255, 107, 53, 0.2);
}

.product-image {
    height: 240px;
    overflow: hidden;
    position: relative;
    background: var(--gray-100);
}

.product-image::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 40px;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.1));
    pointer-events: none;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.product-card:hover .product-image img {
    transform: scale(1.08);
}

.product-badge {
    position: absolute;
    top: 16px;
    right: 16px;
    background: rgba(26, 26, 26, 0.8);
    backdrop-filter: blur(10px);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.025em;
}

.product-content {
    padding: 24px;
}

.product-title {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text-dark);
    line-height: 1.4;
    font-family: 'Poppins', sans-serif;
}

.product-price {
    font-size: 1.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 20px;
    font-family: 'Poppins', sans-serif;
}

.product-actions {
    display: flex;
    gap: 12px;
    margin-top: 20px;
}

.action-btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 16px;
    border-radius: var(--border-radius-sm);
    font-weight: 600;
    font-size: 0.875rem;
    text-decoration: none;
    transition: var(--transition);
    border: none;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.action-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.action-btn:hover::before {
    left: 100%;
}

.cart-btn {
    background: linear-gradient(135deg, var(--primary-orange), var(--secondary-orange));
    color: white;
    box-shadow: var(--shadow-sm);
}

.cart-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-orange);
}

.order-btn {
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: white;
    box-shadow: var(--shadow-sm);
}

.order-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.25);
}

.product-reviews {
    margin-top: 24px;
    border-top: 1px solid var(--gray-200);
    padding-top: 20px;
    max-height: 180px;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: var(--primary-orange) var(--gray-100);
}

.product-reviews::-webkit-scrollbar {
    width: 4px;
}

.product-reviews::-webkit-scrollbar-track {
    background: var(--gray-100);
    border-radius: 2px;
}

.product-reviews::-webkit-scrollbar-thumb {
    background: var(--primary-orange);
    border-radius: 2px;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.review-customer {
    font-weight: 600;
    font-size: 0.875rem;
    color: var(--text-dark);
}

.review-stars {
    color: #FFA500;
    font-size: 0.875rem;
    text-shadow: 0 1px 2px rgba(255, 165, 0, 0.2);
}

.review-comment {
    font-size: 0.875rem;
    color: var(--text-medium);
    line-height: 1.6;
    margin-bottom: 16px;
    padding-bottom: 16px;
    border-bottom: 1px dashed var(--gray-200);
    position: relative;
}

.review-comment:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.review-comment p {
    margin: 0;
    padding: 8px 12px;
    background: var(--gray-50);
    border-radius: 8px;
    border-left: 3px solid var(--primary-orange);
}

.no-reviews {
    font-size: 0.875rem;
    color: var(--text-light);
    text-align: center;
    padding: 20px 0;
    font-style: italic;
}

.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 80px 40px;
    background: linear-gradient(135deg, var(--white), var(--ultra-light-orange));
    border-radius: var(--border-radius-lg);
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--gray-200);
    position: relative;
    overflow: hidden;
}

.empty-state::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-orange), var(--secondary-orange), var(--accent-orange));
}

.empty-state i {
    font-size: 4rem;
    background: linear-gradient(135deg, var(--gray-300), var(--gray-200));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 24px;
    display: block;
}

.empty-state h3 {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 12px;
    font-family: 'Poppins', sans-serif;
}

.empty-state p {
    color: var(--text-light);
    font-size: 1rem;
    max-width: 500px;
    margin: 0 auto;
    line-height: 1.6;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .products-grid {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 24px;
    }
}

@media (max-width: 768px) {
    .page-container {
        padding: 100px 20px 32px;
    }

    .top-bar {
        padding: 16px 20px;
    }

    .top-bar h2 {
        font-size: 1.25rem;
    }

    .nav-btn {
        padding: 10px 16px;
        font-size: 0.8125rem;
    }

    .page-header h1 {
        font-size: 2rem;
    }

    .page-header p {
        font-size: 1rem;
    }

    .products-grid {
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 20px;
    }

    .product-content {
        padding: 20px;
    }

    .product-actions {
        flex-direction: column;
        gap: 8px;
    }
}

@media (max-width: 640px) {
    .page-container {
        padding: 90px 16px 24px;
    }

    .top-bar {
        padding: 12px 16px;
    }

    .page-header {
        margin-bottom: 32px;
    }

    .page-header h1 {
        font-size: 1.75rem;
    }

    .products-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .empty-state {
        padding: 60px 24px;
    }

    .empty-state i {
        font-size: 3rem;
    }

    .empty-state h3 {
        font-size: 1.25rem;
    }
}

/* Loading animation */
@keyframes shimmer {
    0% {
        background-position: -200px 0;
    }
    100% {
        background-position: calc(200px + 100%) 0;
    }
}

.loading {
    animation: shimmer 1.5s ease-in-out infinite;
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200px 100%;
}

/* Focus states for accessibility */
.nav-btn:focus,
.action-btn:focus {
    outline: 2px solid var(--primary-orange);
    outline-offset: 2px;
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
        <p>Browse and order from our delicious selection of fresh, quality items</p>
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
                    <p>This vendor doesn't have any products listed yet. Please check back later or explore other vendors.</p>
                  </div>";
        }
        ?>
    </div>
</div>

</body>
</html>