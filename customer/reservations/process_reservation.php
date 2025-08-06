<?php
session_start();
include '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_SESSION['user_id'];
    $vendor_id = $_POST['stall'];
    $product_id = $_POST['product'];
    $message = $_POST['message'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $status = 'pending';

    $sql = "INSERT INTO reservations 
        (customer_id, vendor_id, product_id, message, date, time, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiissss", $customer_id, $vendor_id, $product_id, $message, $date, $time, $status);

    if ($stmt->execute()) {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Reservation Receipt</title>
            <style>
                * {
                    box-sizing: border-box;
                    margin: 0;
                    padding: 0;
                }
                
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: linear-gradient(135deg, #ff8a00 0%, #ff6b00 50%, #e55100 100%);
                    margin: 0;
                    padding: 20px;
                    min-height: 100vh;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                }
                
                .receipt-container {
                    background: #fff;
                    padding: 40px 45px;
                    border-radius: 20px;
                    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15), 
                                0 10px 20px rgba(255, 107, 0, 0.2);
                    max-width: 550px;
                    width: 100%;
                    position: relative;
                    overflow: hidden;
                }
                
                .receipt-container::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 6px;
                    background: linear-gradient(90deg, #ff8a00, #ff6b00, #e55100);
                }
                
                .receipt-container::after {
                    content: '';
                    position: absolute;
                    top: -50px;
                    right: -50px;
                    width: 100px;
                    height: 100px;
                    background: radial-gradient(circle, rgba(255, 138, 0, 0.1) 0%, transparent 70%);
                    border-radius: 50%;
                }
                
                h2 {
                    color: #2c2c2c;
                    text-align: center;
                    margin-bottom: 30px;
                    font-size: 28px;
                    font-weight: 600;
                    position: relative;
                }
                
                h2::after {
                    content: '';
                    position: absolute;
                    bottom: -10px;
                    left: 50%;
                    transform: translateX(-50%);
                    width: 60px;
                    height: 3px;
                    background: linear-gradient(90deg, #ff8a00, #ff6b00);
                    border-radius: 2px;
                }
                
                .receipt-icon {
                    text-align: center;
                    margin-bottom: 20px;
                }
                
                .receipt-icon::before {
                    content: '🧾';
                    font-size: 48px;
                    display: inline-block;
                    animation: bounce 2s infinite;
                }
                
                @keyframes bounce {
                    0%, 20%, 50%, 80%, 100% {
                        transform: translateY(0);
                    }
                    40% {
                        transform: translateY(-10px);
                    }
                    60% {
                        transform: translateY(-5px);
                    }
                }
                
                .info-grid {
                    display: grid;
                    gap: 18px;
                    margin-bottom: 30px;
                }
                
                .info {
                    background: linear-gradient(135deg, #fff5f0 0%, #fff0e6 100%);
                    padding: 15px 20px;
                    border-radius: 12px;
                    font-size: 16px;
                    border-left: 4px solid #ff8a00;
                    display: flex;
                    align-items: center;
                    transition: all 0.3s ease;
                    position: relative;
                    overflow: hidden;
                }
                
                .info::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 100%;
                    height: 100%;
                    background: linear-gradient(90deg, transparent, rgba(255, 138, 0, 0.1), transparent);
                    transition: left 0.5s;
                }
                
                .info:hover {
                    transform: translateX(5px);
                    box-shadow: 0 5px 15px rgba(255, 138, 0, 0.2);
                }
                
                .info:hover::before {
                    left: 100%;
                }
                
                .info strong {
                    color: #e55100;
                    min-width: 120px;
                    font-weight: 600;
                }
                
                .info-value {
                    color: #333;
                    flex: 1;
                    margin-left: 15px;
                    font-weight: 500;
                }
                
                .status-pending {
                    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
                    border-left-color: #ff8a00;
                }
                
                .status-pending .info-value {
                    color: #e55100;
                    font-weight: 600;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                }
                
                .back-btn {
                    display: block;
                    width: 100%;
                    padding: 16px 24px;
                    text-align: center;
                    background: linear-gradient(135deg, #ff8a00 0%, #ff6b00 50%, #e55100 100%);
                    color: white;
                    border: none;
                    border-radius: 12px;
                    text-decoration: none;
                    font-size: 16px;
                    font-weight: 600;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                    transition: all 0.3s ease;
                    position: relative;
                    overflow: hidden;
                    box-shadow: 0 4px 15px rgba(255, 107, 0, 0.3);
                }
                
                .back-btn::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 100%;
                    height: 100%;
                    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
                    transition: left 0.5s;
                }
                
                .back-btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 8px 25px rgba(255, 107, 0, 0.4);
                }
                
                .back-btn:hover::before {
                    left: 100%;
                }
                
                .back-btn:active {
                    transform: translateY(0);
                }
                
                @media (max-width: 600px) {
                    .receipt-container {
                        margin: 10px;
                        padding: 30px 25px;
                    }
                    
                    h2 {
                        font-size: 24px;
                    }
                    
                    .info {
                        flex-direction: column;
                        align-items: flex-start;
                        gap: 8px;
                    }
                    
                    .info strong {
                        min-width: auto;
                    }
                    
                    .info-value {
                        margin-left: 0;
                    }
                }
            </style>
        </head>
        <body>
            <div class="receipt-container">
                <div class="receipt-icon"></div>
                <h2>Reservation Receipt</h2>
                <div class="info-grid">
                    <div class="info">
                        <strong>Stall ID:</strong>
                        <span class="info-value"><?= htmlspecialchars($vendor_id) ?></span>
                    </div>
                    <div class="info">
                        <strong>Product ID:</strong>
                        <span class="info-value"><?= htmlspecialchars($product_id) ?></span>
                    </div>
                    <div class="info">
                        <strong>Message:</strong>
                        <span class="info-value"><?= htmlspecialchars($message) ?></span>
                    </div>
                    <div class="info">
                        <strong>Date:</strong>
                        <span class="info-value"><?= htmlspecialchars($date) ?></span>
                    </div>
                    <div class="info">
                        <strong>Time:</strong>
                        <span class="info-value"><?= htmlspecialchars($time) ?></span>
                    </div>
                    <div class="info status-pending">
                        <strong>Status:</strong>
                        <span class="info-value"><?= htmlspecialchars($status) ?></span>
                    </div>
                </div>
                
                <a href="reservations.php" class="back-btn">Back to Reservations</a>
            </div>
        </body>
        </html>
        <?php
    } else {
        echo "Error saving reservation.";
    }
} else {
    header('Location: reservation.php');
    exit;
}
?>