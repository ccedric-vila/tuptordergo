<?php
session_start();
include '../../config/db.php';


// Only allow logged-in customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch all reviews by this customer (with product name)
$sql = "
SELECT 
    r.rating,
    r.comment,
    r.created_at,
    p.name AS product_name
FROM reviews r
JOIN orders o ON r.order_id = o.id
JOIN products p ON o.product_id = p.id
WHERE r.customer_id = ?
ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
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
    <title>My Reviews</title>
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
            --warning: #f1c40f;
            --warning-light: #fef9e7;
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
            max-width: 1200px;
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
        
        .reviews-container {
            background: var(--card-bg);
            border-radius: var(--radius-xl);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        .reviews-header {
            background: linear-gradient(135deg, var(--primary-lighter) 0%, var(--primary-light) 100%);
            padding: 30px 40px;
            border-bottom: 2px solid var(--primary-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .reviews-stats {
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
        
        .avg-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--warning-light);
            padding: 10px 20px;
            border-radius: var(--radius-md);
            border: 1px solid var(--warning);
        }
        
        .avg-rating .stars {
            color: var(--warning);
            font-size: 18px;
        }
        
        .avg-rating .rating-text {
            font-weight: 600;
            color: var(--text);
        }
        
        .table-container {
            overflow-x: auto;
            padding: 0;
        }
        
        .reviews-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 14px;
        }
        
        .reviews-table thead th {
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
        
        .reviews-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--border);
        }
        
        .reviews-table tbody tr:hover {
            background: linear-gradient(135deg, var(--primary-lighter) 0%, var(--primary-light) 100%);
            transform: scale(1.01);
            box-shadow: 0 4px 15px var(--shadow-light);
        }
        
        .reviews-table tbody td {
            padding: 20px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            vertical-align: middle;
        }
        
        .reviews-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .product-cell {
            font-weight: 600;
            color: var(--text);
            max-width: 200px;
        }
        
        .rating-cell {
            text-align: center;
        }
        
        .stars {
            color: var(--warning);
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .rating-number {
            background: var(--warning-light);
            color: var(--text);
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 12px;
            display: inline-block;
        }
        
        .comment-cell {
            max-width: 300px;
            line-height: 1.5;
            color: var(--text-light);
        }
        
        .comment-text {
            background: var(--bg);
            padding: 12px;
            border-radius: var(--radius-sm);
            border-left: 3px solid var(--primary);
            font-style: italic;
        }
        
        .date-cell {
            font-weight: 500;
            color: var(--text-light);
            text-align: center;
            white-space: nowrap;
        }
        
        .date-primary {
            color: var(--text);
            font-weight: 600;
        }
        
        .date-time {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        
        .edit-cell {
            text-align: center;
        }
        
        .edit-btn {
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
        
        .edit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px var(--shadow-medium);
        }
        
        .edit-btn:active {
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
            
            .reviews-header {
                padding: 20px;
                flex-direction: column;
                align-items: stretch;
            }
            
            .reviews-stats {
                justify-content: center;
                gap: 20px;
            }
            
            .reviews-table thead {
                display: none;
            }
            
            .reviews-table tbody tr {
                display: block;
                margin-bottom: 25px;
                border-radius: var(--radius-lg);
                box-shadow: 0 8px 20px rgba(0,0,0,0.08);
                padding: 25px;
                border: 1px solid var(--border);
            }
            
            .reviews-table tbody tr:hover {
                transform: none;
                box-shadow: 0 12px 30px rgba(0,0,0,0.12);
            }
            
            .reviews-table tbody td {
                display: block;
                padding: 12px 0;
                border-bottom: 1px solid var(--border);
                text-align: left;
            }
            
            .reviews-table tbody td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--primary-dark);
                text-transform: uppercase;
                font-size: 12px;
                letter-spacing: 0.5px;
                display: block;
                margin-bottom: 8px;
            }
            
            .reviews-table tbody td:last-child {
                border-bottom: none;
                text-align: center;
                padding-top: 20px;
            }
            
            .rating-cell,
            .edit-cell {
                text-align: left !important;
            }
            
            .rating-cell::before,
            .edit-cell::before {
                margin-bottom: 12px;
            }
        }
        
        @media (max-width: 480px) {
            .page-header {
                padding: 25px 20px;
            }
            
            .reviews-header {
                padding: 15px;
            }
            
            .reviews-table tbody tr {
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
                <i class="fas fa-star"></i>
                My Reviews
            </h1>
            <a href="../dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>
    </div>

    <div class="reviews-container">
        <?php if (count($reviews) > 0): ?>
            <?php 
                $total_rating = array_sum(array_column($reviews, 'rating'));
                $avg_rating = round($total_rating / count($reviews), 1);
            ?>
            <div class="reviews-header">
                <div class="reviews-stats">
                    <div class="stat-item">
                        <i class="fas fa-comment-dots"></i>
                        <span><?= count($reviews) ?> Total Reviews</span>
                    </div>
                </div>
                <div class="avg-rating">
                    <div class="stars"><?= str_repeat('★', floor($avg_rating)) ?><?= ($avg_rating - floor($avg_rating) >= 0.5) ? '☆' : '' ?></div>
                    <div class="rating-text"><?= $avg_rating ?>/5 Average</div>
                </div>
            </div>
            
            <div class="table-container">
                <table class="reviews-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td data-label="Product" class="product-cell">
                                    <?= htmlspecialchars($review['product_name']) ?>
                                </td>
                                <td data-label="Rating" class="rating-cell">
                                    <div class="stars"><?= str_repeat('★', (int)$review['rating']) ?></div>
                                    <div class="rating-number"><?= $review['rating'] ?>/5</div>
                                </td>
                                <td data-label="Comment" class="comment-cell">
                                    <div class="comment-text">
                                        "<?= htmlspecialchars($review['comment']) ?>"
                                    </div>
                                </td>
                                <td data-label="Date" class="date-cell">
                                    <div class="date-primary"><?= date('M j, Y', strtotime($review['created_at'])) ?></div>
                                    <div class="date-time"><?= date('g:i A', strtotime($review['created_at'])) ?></div>
                                </td>
                                <td data-label="Actions" class="edit-cell">
                                    <form action="editreviews.php" method="GET" style="margin:0;">
                                        <input type="hidden" name="product_name" value="<?= htmlspecialchars($review['product_name']) ?>">
                                        <input type="hidden" name="created_at" value="<?= htmlspecialchars($review['created_at']) ?>">
                                        <button type="submit" class="edit-btn">
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-star"></i>
                </div>
                <h3>No Reviews Yet</h3>
                <p>You haven't submitted any reviews yet. Start reviewing your purchased products to help other customers!</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>