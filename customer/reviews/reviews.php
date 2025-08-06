<?php
session_start();
include '../../config/db.php';


// Only allow logged-in customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

// Get order_id and product_name from GET
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$product_name = isset($_GET['product_name']) ? htmlspecialchars($_GET['product_name']) : '';

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    if ($rating >= 1 && $rating <= 5 && $order_id) {
        $stmt = $conn->prepare("INSERT INTO reviews (order_id, customer_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiis", $order_id, $_SESSION['user_id'], $rating, $comment);
        if ($stmt->execute()) {
            $stmt->close();
            // Redirect to orderhistory.php after successful submission
            header("Location: ../orderhistory.php");
            exit;
        } else {
            $error = "❌ Failed to submit review.";
            $stmt->close();
        }
    } else {
        $error = "❌ Invalid input.";
    }
}
?>


<!DOCTYPE html>
<html>
<head>
    <title>Leave a Review</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 650px;
            margin: 50px auto;
            background-color: #FFF8F0;
            padding: 30px;
            color: #333;
        }
        h2 {
            text-align: center;
            color: #E67A00;
            margin-bottom: 25px;
            font-size: 28px;
        }
        form {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(230, 122, 0, 0.1);
            border: 1px solid #FFE4C4;
        }
        label {
            display: block;
            margin: 15px 0 8px;
            color: #E67A00;
            font-weight: 500;
        }
        textarea {
            width: 100%;
            height: 100px;
            resize: vertical;
            padding: 12px;
            border: 1px solid #FFCC99;
            border-radius: 6px;
            font-family: inherit;
            transition: border 0.3s;
        }
        textarea:focus {
            outline: none;
            border-color: #E67A00;
            box-shadow: 0 0 0 3px rgba(230, 122, 0, 0.1);
        }
        button {
            margin-top: 20px;
            background-color: #E67A00;
            color: white;
            border: none;
            padding: 12px 24px;
            cursor: pointer;
            border-radius: 6px;
            font-weight: 600;
            width: 100%;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #CC6C00;
        }
        .message {
            text-align: center;
            margin: 15px 0;
            color: #4CAF50;
            font-weight: 500;
        }
        .error {
            text-align: center;
            margin: 15px 0;
            color: #F44336;
            font-weight: 500;
        }
        .star-rating {
            direction: rtl;
            display: flex;
            justify-content: center;
            font-size: 2.2em;
            margin: 15px 0;
        }
        .star-rating input[type=radio] {
            display: none;
        }
        .star-rating label {
            color: #FFD699;
            cursor: pointer;
            transition: color 0.2s, transform 0.2s;
            padding: 0 8px;
        }
        .star-rating input[type=radio]:checked ~ label {
            color: #FFA726;
            transform: scale(1.1);
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #FFA726;
            transform: scale(1.1);
        }
        .back-link {
            display: inline-block;
            text-align: center;
            margin-top: 25px;
            text-decoration: none;
            color: #E67A00;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 4px;
            transition: all 0.3s;
            border: 1px solid transparent;
        }
        .back-link:hover {
            color: #CC6C00;
            text-decoration: underline;
            background-color: rgba(230, 122, 0, 0.05);
            border-color: #FFE4C4;
        }
        .product-name {
            text-align: center;
            font-weight: 600;
            color: #E67A00;
            margin-bottom: 20px;
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <h2>Leave a Review</h2>
    <div class="product-name"><?= htmlspecialchars($product_name) ?></div>

    <?php if (!empty($success)): ?>
        <p class="message"><?= $success ?></p>
    <?php elseif (!empty($error)): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Rating:</label>
        <div class="star-rating">
            <input type="radio" id="star5" name="rating" value="5" required><label for="star5">★</label>
            <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
            <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
            <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
            <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
        </div>

        <label>Comment:</label>
        <textarea name="comment" required placeholder="Share your experience with this product..."></textarea>

        <button type="submit">Submit Review</button>
    </form>

    <a href="../orderhistory.php" class="back-link">← Back to Order History</a>
</body>
</html>