<?php
session_start();
include '../config/db.php';

// Only allow logged-in vendors
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header("Location: ../login.php");
    exit;
}

$vendor_id = $_SESSION['user_id'];
$vendor_name = $_SESSION['fullname'] ?? 'Vendor';

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review_id'])) {
    $delete_review_id = (int)$_POST['delete_review_id'];

    // Verify that the review belongs to this vendor's product before deleting
    $verifySql = "
        SELECT r.id
        FROM reviews r
        JOIN orders o ON r.order_id = o.id
        JOIN products p ON o.product_id = p.id
        WHERE r.id = ? AND p.vendor_id = ?
    ";
    $verifyStmt = $conn->prepare($verifySql);
    $verifyStmt->bind_param("ii", $delete_review_id, $vendor_id);
    $verifyStmt->execute();
    $verifyResult = $verifyStmt->get_result();
    
    if ($verifyResult->num_rows > 0) {
        // Delete the review
        $deleteSql = "DELETE FROM reviews WHERE id = ?";
        $deleteStmt = $conn->prepare($deleteSql);
        $deleteStmt->bind_param("i", $delete_review_id);
        $deleteStmt->execute();
        $deleteStmt->close();

        $message = "Review deleted successfully.";
        $message_type = "success";
    } else {
        $message = "You do not have permission to delete this review.";
        $message_type = "error";
    }
    $verifyStmt->close();
}

// Fetch reviews for products belonging to this vendor with average rating
$sql = "
SELECT 
    r.id AS review_id,
    p.name AS product_name,
    p.image_url AS product_image,
    u.fullname AS customer_name,
    r.rating,
    r.comment,
    r.created_at,
    (SELECT AVG(r2.rating) FROM reviews r2 
     JOIN orders o2 ON r2.order_id = o2.id 
     WHERE o2.product_id = p.id) AS product_avg_rating
FROM reviews r
JOIN orders o ON r.order_id = o.id
JOIN products p ON o.product_id = p.id
JOIN users u ON r.customer_id = u.id
WHERE p.vendor_id = ?
ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$result = $stmt->get_result();

$reviews = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customer Reviews - TUPT OrderGo</title>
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

        .reviews-section {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid #ecf0f1;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .reviews-section h3 {
            color: #d35400;
            margin-bottom: 25px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border-left: 4px solid #e74c3c;
        }

        .review-card {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #eee;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .review-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .review-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .customer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 3px solid #e67e22;
        }

        .default-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e67e22, #d35400);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 15px;
            border: 3px solid #e67e22;
        }

        .customer-info {
            flex-grow: 1;
        }

        .customer-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .review-date {
            color: #7f8c8d;
            font-size: 13px;
        }

        .product-info {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #eee;
        }

        .product-image {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid #e67e22;
        }

        .no-product-image {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            background: linear-gradient(135deg, #ecf0f1, #bdc3c7);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7f8c8d;
            font-size: 12px;
            margin-right: 15px;
            border: 2px solid #e67e22;
        }

        .product-name {
            font-weight: 600;
            color: #d35400;
        }

        .product-rating {
            margin-top: 5px;
            display: flex;
            align-items: center;
        }

        .product-rating-text {
            font-size: 13px;
            color: #7f8c8d;
            margin-left: 5px;
        }

        .review-rating {
            color: #f39c12;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .review-comment {
            color: #34495e;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .review-actions {
            display: flex;
            justify-content: flex-end;
        }

        .delete-btn {
            padding: 8px 16px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.2);
        }

        .delete-btn:hover {
            background: linear-gradient(135deg, #c0392b, #a93226);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(231, 76, 60, 0.3);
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

            .reviews-section {
                padding: 20px;
            }

            .review-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .customer-avatar, .default-avatar {
                margin-bottom: 15px;
            }

            .product-info {
                flex-direction: column;
                align-items: flex-start;
            }

            .product-image, .no-product-image {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-star"></i> Customer Reviews</h2>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="reviews-section">
            <h3><i class="fas fa-comments"></i> Product Feedback</h3>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $message_type === 'success' ? 'success' : 'error' ?>">
                    <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (count($reviews) > 0): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <?php if (!empty($review['customer_avatar'])): ?>
                                <img src="../uploads/<?= htmlspecialchars($review['customer_avatar']) ?>" alt="Customer" class="customer-avatar">
                            <?php else: ?>
                                <div class="default-avatar">
                                    <?= strtoupper(substr($review['customer_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="customer-info">
                                <div class="customer-name"><?= htmlspecialchars($review['customer_name']) ?></div>
                                <div class="review-date"><?= date('F j, Y g:i A', strtotime($review['created_at'])) ?></div>
                            </div>
                        </div>

                        <div class="product-info">
                            <?php if (!empty($review['product_image'])): ?>
                                <img src="../images/<?= htmlspecialchars($review['product_image']) ?>" alt="Product" class="product-image">
                            <?php else: ?>
                                <div class="no-product-image">No Image</div>
                            <?php endif; ?>
                            <div>
                                <div class="product-name"><?= htmlspecialchars($review['product_name']) ?></div>
                                <div class="product-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= round($review['product_avg_rating'])): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span class="product-rating-text">(<?= number_format($review['product_avg_rating'], 1) ?> average)</span>
                                </div>
                            </div>
                        </div>

                        <div class="review-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $review['rating']): ?>
                                    <i class="fas fa-star"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>

                        <div class="review-comment">
                            <?= nl2br(htmlspecialchars($review['comment'])) ?>
                        </div>

                        <div class="review-actions">
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this review?');">
                                <input type="hidden" name="delete_review_id" value="<?= $review['review_id'] ?>">
                                <button type="submit" class="delete-btn">
                                    <i class="fas fa-trash-alt"></i> Delete Review
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-comment-slash"></i>
                    <h4>No Reviews Yet</h4>
                    <p>Your products haven't received any reviews yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add loading state to delete buttons
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                this.disabled = true;
            });
        });
    </script>
</body>
</html>