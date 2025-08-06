<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header('Location: ../login.php');
    exit;
}

$vendor_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

include '../config/db.php';

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'] ?? '';
    $price = floatval($_POST['price']);

    if (!empty($name) && $price > 0) {
        $image_url = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../images/';
            $imageName = basename($_FILES['image']['name']);
            $imageFileType = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $allowedTypes = ['jpg', 'jpeg', 'png'];

            if (in_array($imageFileType, $allowedTypes)) {
                $newFileName = time() . "_" . $imageName;
                $targetFile = $uploadDir . $newFileName;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                    $image_url = $newFileName;
                }
            }
        }

        $stmt = $conn->prepare("INSERT INTO products (vendor_id, name, price, image_url, is_approved) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("isds", $vendor_id, $name, $price, $image_url);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $product_id = intval($_POST['product_id']);
    $name = $_POST['name'] ?? '';
    $price = floatval($_POST['price']);
    $image_url = null;

    if ($product_id > 0 && !empty($name) && $price > 0) {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../images/';
            $imageName = basename($_FILES['image']['name']);
            $imageFileType = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $allowedTypes = ['jpg', 'jpeg', 'png'];

            if (in_array($imageFileType, $allowedTypes)) {
                $newFileName = time() . "_" . $imageName;
                $targetFile = $uploadDir . $newFileName;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                    $image_url = $newFileName;
                }
            }
        }

        if ($image_url) {
            $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, image_url = ?, is_approved = 0 WHERE id = ? AND vendor_id = ?");
            $stmt->bind_param("sdsii", $name, $price, $image_url, $product_id, $vendor_id);
        } else {
            $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, is_approved = 0 WHERE id = ? AND vendor_id = ?");
            $stmt->bind_param("sdii", $name, $price, $product_id, $vendor_id);
        }

        $stmt->execute();
        $stmt->close();
    }
}

// Handle Delete Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $product_id = intval($_POST['product_id']);

    if ($product_id > 0) {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
        $stmt->bind_param("ii", $product_id, $vendor_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch products
$stmt = $conn->prepare("SELECT * FROM products WHERE vendor_id = ?");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Products - TUPT OrderGo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #ff7f50 0%, #ff6347 25%, #e67e22 50%, #d35400 75%, #c0392b 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: auto;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            animation: float 6s ease-in-out infinite;
            z-index: 1;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            padding: 40px;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.1),
                0 10px 20px rgba(0, 0, 0, 0.05),
                inset 0 1px 0 rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            z-index: 10;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
        }

        .header h2 {
            color: #d35400;
            font-size: 32px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 15px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.3);
        }

        .back-btn:hover {
            background: linear-gradient(135deg, #d35400 0%, #c0392b 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(230, 126, 34, 0.4);
        }

        .add-product-section {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            border: 1px solid #ecf0f1;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .add-product-section h3 {
            color: #d35400;
            margin-bottom: 25px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr auto auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #e67e22;
            font-size: 16px;
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid #ecf0f1;
            border-radius: 15px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
            outline: none;
        }

        input[type="file"] {
            width: 100%;
            padding: 15px;
            border: 2px dashed #e67e22;
            border-radius: 15px;
            font-size: 14px;
            background: rgba(230, 126, 34, 0.05);
            transition: all 0.3s ease;
            outline: none;
        }

        input[type="text"]:focus,
        input[type="number"]:focus {
            border-color: #e67e22;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
            transform: translateY(-2px);
        }

        input[type="file"]:hover {
            border-color: #d35400;
            background: rgba(230, 126, 34, 0.1);
        }

        input[type="submit"] {
            padding: 15px 30px;
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: #fff;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        input[type="submit"]:hover {
            background: linear-gradient(135deg, #229954 0%, #1e8449 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
        }

        .products-section {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid #ecf0f1;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .products-section h3 {
            color: #d35400;
            margin-bottom: 25px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            min-width: 800px;
        }

        th, td {
            padding: 20px 15px;
            text-align: left;
            font-size: 14px;
            border-bottom: 1px solid #ecf0f1;
        }

        th {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: #fff;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 13px;
        }

        tr:hover {
            background: rgba(230, 126, 34, 0.05);
        }

        tr:last-child td {
            border-bottom: none;
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 15px;
            border: 3px solid #e67e22;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .product-image:hover {
            transform: scale(1.1);
        }

        .no-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #ecf0f1 0%, #bdc3c7 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7f8c8d;
            font-size: 12px;
            font-weight: 600;
        }

        .status-approved {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-pending {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .price-tag {
            font-weight: 700;
            color: #27ae60;
            font-size: 16px;
        }

        .product-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 200px;
        }

        .edit-form {
            background: rgba(52, 152, 219, 0.1);
            padding: 15px;
            border-radius: 15px;
            border: 1px solid rgba(52, 152, 219, 0.2);
        }

        .edit-form input[type="text"],
        .edit-form input[type="number"] {
            width: 100%;
            padding: 8px 12px;
            margin: 3px 0;
            border: 2px solid #3498db;
            border-radius: 10px;
            font-size: 12px;
        }

        .edit-form input[type="file"] {
            width: 100%;
            padding: 8px;
            margin: 3px 0;
            border: 2px dashed #3498db;
            border-radius: 10px;
            font-size: 11px;
            background: rgba(52, 152, 219, 0.05);
        }

        .edit-form input[type="submit"] {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            padding: 8px 16px;
            font-size: 12px;
            box-shadow: 0 3px 10px rgba(52, 152, 219, 0.3);
        }

        .edit-form input[type="submit"]:hover {
            background: linear-gradient(135deg, #2980b9 0%, #1f618d 100%);
        }

        .delete-form input[type="submit"] {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            padding: 10px 20px;
            font-size: 12px;
            box-shadow: 0 3px 10px rgba(231, 76, 60, 0.3);
        }

        .delete-form input[type="submit"]:hover {
            background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h4 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .empty-state p {
            font-size: 16px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                padding: 20px;
            }

            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .header h2 {
                font-size: 24px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .add-product-section,
            .products-section {
                padding: 20px;
            }

            .table-container {
                margin: 0 -20px;
            }
        }

        /* Loading animation */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            left: 50%;
            margin-left: -10px;
            margin-top: -10px;
            border: 2px solid transparent;
            border-top: 2px solid #fff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-store"></i> Manage Products</h2>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="add-product-section">
            <h3><i class="fas fa-plus-circle"></i> Add New Product</h3>
            <form method="post" enctype="multipart/form-data" class="add-product-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Product Name</label>
                        <div class="input-wrapper">
                            <input type="text" name="name" id="name" placeholder="Enter product name" required>
                            <i class="fas fa-utensils"></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price (₱)</label>
                        <div class="input-wrapper">
                            <input type="number" name="price" id="price" placeholder="0.00" step="0.01" min="0" required>
                            <i class="fas fa-peso-sign"></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Product Image</label>
                        <input type="file" name="image" id="image" accept="image/*">
                    </div>
                    
                    <input type="submit" name="add_product" value="Add Product">
                </div>
            </form>
        </div>

        <div class="products-section">
            <h3><i class="fas fa-list"></i> Your Products</h3>
            
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-basket"></i>
                    <h4>No Products Yet</h4>
                    <p>Start by adding your first product above!</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-tag"></i> Name</th>
                                <th><i class="fas fa-peso-sign"></i> Price</th>
                                <th><i class="fas fa-image"></i> Image</th>
                                <th><i class="fas fa-check-circle"></i> Status</th>
                                <th><i class="fas fa-cogs"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                <td><span class="price-tag">₱<?= number_format($product['price'], 2) ?></span></td>
                                <td>
                                    <?php if (!empty($product['image_url'])): ?>
                                        <img src="../images/<?= htmlspecialchars($product['image_url']) ?>" alt="Product Image" class="product-image">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($product['is_approved']): ?>
                                        <span class="status-approved">
                                            <i class="fas fa-check"></i> Approved
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="product-actions">
                                    <form method="post" enctype="multipart/form-data" class="edit-form">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" placeholder="Product name" required>
                                        <input type="number" name="price" value="<?= $product['price'] ?>" placeholder="Price" step="0.01" required>
                                        <input type="file" name="image" accept="image/*">
                                        <input type="submit" name="edit_product" value="Update Product">
                                    </form>
                                    
                                    <form method="post" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this product?')">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <input type="submit" name="delete_product" value="Delete Product">
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add loading state to forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('input[type="submit"]');
                if (submitBtn) {
                    submitBtn.classList.add('loading');
                    submitBtn.disabled = true;
                }
            });
        });

        // Add focus effects to inputs
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                if (this.previousElementSibling && this.previousElementSibling.tagName === 'I') {
                    this.previousElementSibling.style.color = '#d35400';
                }
            });
            
            input.addEventListener('blur', function() {
                if (this.previousElementSibling && this.previousElementSibling.tagName === 'I' && !this.value) {
                    this.previousElementSibling.style.color = '#e67e22';
                }
            });
        });

        // File input preview
        document.getElementById('image').addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // You could add image preview functionality here
                    console.log('Image selected:', file.name);
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>