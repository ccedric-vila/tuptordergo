<?php
session_start();
include '../config/db.php';

// Only allow admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Get vendor_id from URL
$vendorId = isset($_GET['vendor_id']) ? intval($_GET['vendor_id']) : 1;

// Handle approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_product'])) {
    $product_id = intval($_POST['product_id']);
    $stmt = $conn->prepare("UPDATE products SET is_approved = 1 WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    // Redirect to prevent resubmission
    header("Location: view_vendor_products.php?vendor_id=$vendorId");
    exit;
}

// Fetch all products (approved and unapproved) for the specified vendor
$sql = "SELECT * FROM products WHERE vendor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendorId);
$stmt->execute();
$product_query = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Vendor <?= $vendorId; ?> - Products</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
    position: relative;
    overflow-x: hidden;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 50%, rgba(255, 154, 86, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 107, 53, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 40% 80%, rgba(255, 165, 0, 0.2) 0%, transparent 50%);
    pointer-events: none;
    z-index: 0;
}

.top-bar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: linear-gradient(135deg, rgba(211, 84, 0, 0.95), rgba(230, 126, 34, 0.95));
    backdrop-filter: blur(15px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 25px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    z-index: 1000;
}

.top-bar h2 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 600;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    gap: 10px;
}

.top-bar h2::before {
    content: '\f07a';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #fff;
}

.back-btn {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    padding: 10px 16px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    backdrop-filter: blur(10px);
}

.back-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.back-btn::before {
    content: '\f060';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
}

.container {
    position: relative;
    z-index: 1;
    max-width: 1400px;
    margin: 0 auto;
    padding: 100px 20px 40px;
}

h1 {
    text-align: center;
    margin-bottom: 40px;
    color: white;
    font-size: 2.5rem;
    font-weight: 700;
    text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

h1::before {
    content: '\f291';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #fff;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-top: 20px;
}

.product {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    padding: 20px;
    text-align: center;
    transition: all 0.4s ease;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    position: relative;
    overflow: hidden;
    display: block;
    width: 100%;
    margin: 0;
}

.product::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #ff9a56, #ff6b35, #ff8c42);
}

.product:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
    background: rgba(255, 255, 255, 1);
}

.product img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border-radius: 12px;
    margin-bottom: 15px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.product:hover img {
    transform: scale(1.05);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
}

.product h3 {
    font-size: 1.1rem;
    margin: 15px 0 10px;
    color: #2c3e50;
    font-weight: 600;
    line-height: 1.3;
}

.product p {
    font-weight: 600;
    color: #27ae60;
    margin: 10px 0 15px;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

.product p::before {
    content: '\f155';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #ff9a56;
    font-size: 1rem;
}

.approve-btn {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    border: none;
    padding: 12px 20px;
    margin-top: 10px;
    cursor: pointer;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
    position: relative;
    overflow: hidden;
}

.approve-btn::before {
    content: '\f00c';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
}

.approve-btn::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.approve-btn:hover::after {
    left: 100%;
}

.approve-btn:hover {
    background: linear-gradient(135deg, #219150, #27ae60);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
}

.approved-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    font-size: 0.9rem;
    color: #27ae60;
    font-weight: 500;
    background: rgba(39, 174, 96, 0.1);
    padding: 8px 16px;
    border-radius: 25px;
    border: 1px solid rgba(39, 174, 96, 0.2);
}

.approved-label::before {
    content: '\f058';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #27ae60;
}

.no-products {
    text-align: center;
    color: white;
    font-size: 1.3rem;
    margin-top: 80px;
    padding: 60px 40px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.no-products::before {
    content: '\f291';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    font-size: 3rem;
    display: block;
    margin-bottom: 20px;
    opacity: 0.7;
    color: #fff;
}

@media (max-width: 768px) {
    .container {
        padding: 100px 15px 30px;
    }
    
    h1 {
        font-size: 2rem;
        flex-direction: column;
        gap: 10px;
    }
    
    .products-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .top-bar {
        padding: 12px 15px;
    }
    
    .top-bar h2 {
        font-size: 1.1rem;
    }
    
    .back-btn {
        padding: 8px 12px;
        font-size: 0.8rem;
    }
}

@media (max-width: 480px) {
    .product {
        padding: 15px;
    }
    
    .product img {
        height: 150px;
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.product {
    animation: fadeInUp 0.6s ease-out forwards;
}

.product:nth-child(2) { animation-delay: 0.1s; }
.product:nth-child(3) { animation-delay: 0.2s; }
.product:nth-child(4) { animation-delay: 0.3s; }
.product:nth-child(5) { animation-delay: 0.4s; }
.product:nth-child(6) { animation-delay: 0.5s; }
.product:nth-child(7) { animation-delay: 0.6s; }
.product:nth-child(8) { animation-delay: 0.7s; }
</style>
</head>
<body>

<div class="top-bar">
    <a href="managevendor.php" class="back-btn">Back</a>
    <h2>TUPT OrderGO</h2>
    <div></div>
</div>

<div class="container">
    <h1>Products from Vendor #<?= $vendorId; ?></h1>

    <div class="products-grid">
    <?php
    if ($product_query->num_rows > 0) {
        while ($product = $product_query->fetch_assoc()) {
            $name = htmlspecialchars($product['name']);
            $price = number_format($product['price'], 2);
            $image = !empty($product['image_url']) ? $product['image_url'] : 'default-product.jpg';
            $is_approved = $product['is_approved'];

            echo "<div class='product'>
                    <img src='../images/$image' alt='$name'>
                    <h3>$name</h3>
                    <p>₱$price</p>";
            if ($is_approved) {
                echo "<span class='approved-label'>Approved</span>";
            } else {
                echo "<form method='post'>
                        <input type='hidden' name='product_id' value='{$product['id']}'>
                        <input type='submit' name='approve_product' value='Approve' class='approve-btn'>
                      </form>";
            }
            echo "</div>";
        }
    } else {
        echo "<div class='no-products'>No products found for this vendor.</div>";
    }
    ?>
    </div>
</div>

</body>
</html>