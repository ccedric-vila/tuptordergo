<?php
session_start();
include '../../config/db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$product_name = isset($_GET['product_name']) ? $_GET['product_name'] : '';
$created_at = isset($_GET['created_at']) ? $_GET['created_at'] : '';

// Get existing review by product name + created_at
$sql = "
SELECT r.id, r.rating, r.comment, p.name AS product_name
FROM reviews r
JOIN orders o ON r.order_id = o.id
JOIN products p ON o.product_id = p.id
WHERE r.customer_id = ? AND p.name = ? AND r.created_at = ?
LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $user_id, $product_name, $created_at);
$stmt->execute();
$result = $stmt->get_result();
$review = $result->fetch_assoc();
$stmt->close();

if (!$review) {
    die("Review not found or access denied.");
}

// If form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_rating = (int)$_POST['rating'];
    $new_comment = trim($_POST['comment']);

    if ($new_rating >= 1 && $new_rating <= 5) {
        $stmt = $conn->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND customer_id = ?");
        $stmt->bind_param("isii", $new_rating, $new_comment, $review['id'], $user_id);
        if ($stmt->execute()) {
            $stmt->close();
            // Redirect to myreviews.php after successful update
            header("Location: myreviews.php");
            exit;
        } else {
            $error = "❌ Failed to update review.";
            $stmt->close();
        }
    } else {
        $error = "❌ Invalid rating.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Review</title>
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
            height: 120px;
            resize: vertical;
            padding: 12px;
            border: 1px solid #FFCC99;
            border-radius: 6px;
            font-family: inherit;
            transition: border 0.3s;
            margin-bottom: 10px;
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
            transition: all 0.3s;
            font-size: 16px;
        }
        button:hover {
            background-color: #CC6C00;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(230, 122, 0, 0.2);
        }
        .message {
            text-align: center;
            margin: 15px 0;
            padding: 12px;
            color: #4CAF50;
            font-weight: 500;
            background-color: #F0FFF0;
            border-radius: 6px;
            border: 1px solid #C8E6C9;
        }
        .error {
            text-align: center;
            margin: 15px 0;
            padding: 12px;
            color: #F44336;
            font-weight: 500;
            background-color: #FFF0F0;
            border-radius: 6px;
            border: 1px solid #FFCDD2;
        }
        .star-rating {
            direction: rtl;
            display: flex;
            justify-content: center;
            font-size: 2.5em;
            margin: 15px 0 25px;
        }
        .star-rating input[type=radio] {
            display: none;
        }
        .star-rating label {
            color: #FFD699;
            cursor: pointer;
            transition: all 0.2s;
            padding: 0 10px;
        }
        .star-rating input[type=radio]:checked ~ label {
            color: #FFA726;
            transform: scale(1.2);
            text-shadow: 0 0 8px rgba(255, 167, 38, 0.4);
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #FFB74D;
            transform: scale(1.1);
        }
        .back-link {
            display: inline-block;
            text-align: center;
            margin-top: 25px;
            text-decoration: none;
            color: #E67A00;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 6px;
            transition: all 0.3s;
            border: 1px solid #FFE0B2;
            background-color: rgba(255, 224, 178, 0.2);
        }
        .back-link:hover {
            color: #CC6C00;
            background-color: rgba(255, 224, 178, 0.4);
            text-decoration: none;
            transform: translateY(-1px);
        }
        .product-name {
            text-align: center;
            font-size: 1.2em;
            color: #E67A00;
            margin-bottom: 30px;
            padding: 10px;
            background-color: rgba(255, 224, 178, 0.2);
            border-radius: 6px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <h2>✏️ Edit Your Review</h2>
    <div class="product-name"><?= htmlspecialchars($review['product_name']) ?></div>

    <?php if (!empty($success)): ?>
        <p class="message"><?= $success ?></p>
    <?php elseif (!empty($error)): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Rating:</label>
        <div class="star-rating">
            <?php for ($i=5; $i>=1; $i--): ?>
                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($review['rating'] == $i) ? 'checked' : '' ?> required>
                <label for="star<?= $i ?>">★</label>
            <?php endfor; ?>
        </div>

        <label>Comment:</label>
        <textarea name="comment" required><?= htmlspecialchars($review['comment']) ?></textarea>

        <button type="submit">Update Review</button>
    </form>

    <a href="myreviews.php" class="back-link">← Back to My Reviews</a>
</body>
</html>