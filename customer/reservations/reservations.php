<?php
session_start();
include '../../config/db.php';

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../../login.php');
    exit;
}

// Fetch available stalls (vendors with products)
$stall_sql = "SELECT DISTINCT u.id, u.fullname 
              FROM users u 
              JOIN products p ON u.id = p.vendor_id 
              WHERE u.role = 'vendor'";
$stalls_result = $conn->query($stall_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve Table</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #ff9a56 0%, #ff7f39 25%, #e67e22 75%, #d35400 100%);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 25% 75%, rgba(255, 255, 255, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 75% 25%, rgba(255, 255, 255, 0.12) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.06) 0%, transparent 50%);
            animation: floatBg 25s ease-in-out infinite;
            z-index: 1;
        }

        @keyframes floatBg {
            0%, 100% { transform: translate(-50%, -50%) rotate(0deg) scale(1); }
            25% { transform: translate(-50%, -50%) rotate(90deg) scale(1.1); }
            50% { transform: translate(-50%, -50%) rotate(180deg) scale(0.9); }
            75% { transform: translate(-50%, -50%) rotate(270deg) scale(1.05); }
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 
                0 25px 50px rgba(230, 126, 34, 0.3),
                0 0 0 1px rgba(255, 255, 255, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.6);
            position: relative;
            z-index: 2;
            overflow: hidden;
            animation: slideInUp 0.8s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #ff9a56, #e67e22, #d35400, #e67e22, #ff9a56);
            background-size: 300% 100%;
            animation: gradientShift 4s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .header {
            background: linear-gradient(135deg, rgba(255, 154, 86, 0.15) 0%, rgba(230, 126, 34, 0.15) 100%);
            padding: 30px;
            text-align: center;
            position: relative;
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #fff;
            background: linear-gradient(135deg, #ff9a56, #e67e22);
            font-size: 14px;
            font-weight: 500;
            padding: 10px 16px;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(230, 126, 34, 0.3);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(230, 126, 34, 0.4);
            background: linear-gradient(135deg, #e67e22, #d35400);
        }

        .page-title {
            font-size: 32px;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(230, 126, 34, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .page-subtitle {
            font-size: 16px;
            color: #666;
            font-weight: 400;
        }

        .form-container {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group label {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: #444;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group label i {
            color: #e67e22;
            width: 16px;
            text-align: center;
        }

        select, 
        input[type="text"], 
        input[type="date"], 
        input[type="time"] {
            width: 100%;
            padding: 16px 20px;
            padding-left: 50px;
            border: 2px solid rgba(230, 126, 34, 0.2);
            border-radius: 14px;
            font-size: 15px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            color: #333;
        }

        select:focus, 
        input[type="text"]:focus, 
        input[type="date"]:focus, 
        input[type="time"]:focus {
            outline: none;
            border-color: #e67e22;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(230, 126, 34, 0.1);
            transform: translateY(-2px);
        }

        .form-group::before {
            content: '';
            position: absolute;
            left: 18px;
            top: 45px;
            width: 16px;
            height: 16px;
            background-size: contain;
            z-index: 3;
            pointer-events: none;
        }

        .form-group.stall::before {
            content: '🏪';
            font-size: 16px;
        }

        .form-group.product::before {
            content: '🍽️';
            font-size: 16px;
        }

        .form-group.message::before {
            content: '💬';
            font-size: 16px;
        }

        .form-group.date::before {
            content: '📅';
            font-size: 16px;
        }

        .form-group.time::before {
            content: '⏰';
            font-size: 16px;
        }

        select option {
            padding: 10px;
            background: #fff;
            color: #333;
        }

        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #ff9a56, #e67e22);
            color: white;
            padding: 18px 24px;
            border: none;
            border-radius: 14px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(230, 126, 34, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .submit-btn:hover {
            background: linear-gradient(135deg, #e67e22, #d35400);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(230, 126, 34, 0.4);
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        .view-reservations {
            margin-top: 30px;
            text-align: center;
        }

        .view-reservations a {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            background: rgba(230, 126, 34, 0.1);
            color: #e67e22;
            padding: 14px 24px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid rgba(230, 126, 34, 0.2);
        }

        .view-reservations a:hover {
            background: rgba(230, 126, 34, 0.15);
            border-color: rgba(230, 126, 34, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(230, 126, 34, 0.2);
        }

        /* Loading states */
        .loading-option {
            background: linear-gradient(90deg, #f3f4f6, #e5e7eb, #f3f4f6);
            background-size: 200% 100%;
            animation: shimmer 1.5s ease-in-out infinite;
            color: #999;
        }

        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        /* Form validation styles */
        .form-group.error select,
        .form-group.error input {
            border-color: #ef4444;
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
        }

        .form-group.success select,
        .form-group.success input {
            border-color: #10b981;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
                border-radius: 16px;
            }
            
            .form-container {
                padding: 24px;
            }
            
            .header {
                padding: 24px;
            }
            
            .page-title {
                font-size: 28px;
            }
            
            .back-btn {
                position: static;
                margin-bottom: 20px;
                width: fit-content;
            }
            
            select, 
            input[type="text"], 
            input[type="date"], 
            input[type="time"] {
                padding: 14px 18px;
                padding-left: 45px;
            }
            
            .form-group::before {
                left: 15px;
                top: 42px;
            }
        }

        /* Custom date and time input styling */
        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator {
            background: linear-gradient(135deg, #ff9a56, #e67e22);
            border-radius: 4px;
            cursor: pointer;
            padding: 4px;
        }

        /* Custom select arrow */
        select {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23e67e22' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 16px center;
            background-size: 16px;
        }

        /* Floating animation for the main container */
        .container {
            animation: slideInUp 0.8s ease-out, float 6s ease-in-out infinite 1s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <a href="../dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>
        <h1 class="page-title">
            <i class="fas fa-utensils"></i>
            Reserve a Table
        </h1>
        <p class="page-subtitle">Book your dining experience with our amazing vendors</p>
    </div>

    <div class="form-container">
        <form method="POST" action="process_reservation.php" id="reservationForm">
            <div class="form-group stall">
                <label for="stall">
                    <i class="fas fa-store"></i>
                    Select Stall
                </label>
                <select name="stall" id="stall" required>
                    <option value="">-- Choose your preferred stall --</option>
                    <?php while ($row = $stalls_result->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['fullname']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group product">
                <label for="product">
                    <i class="fas fa-hamburger"></i>
                    Select Product
                </label>
                <select name="product" id="product" required>
                    <option value="">-- First select a stall --</option>
                </select>
            </div>

            <div class="form-group message">
                <label for="message">
                    <i class="fas fa-comment"></i>
                    Special Message (optional)
                </label>
                <input type="text" name="message" id="message" placeholder="Any special requests or dietary requirements...">
            </div>

            <div class="form-group date">
                <label for="date">
                    <i class="fas fa-calendar-alt"></i>
                    Reservation Date
                </label>
                <input type="date" name="date" id="date" required>
            </div>

            <div class="form-group time">
                <label for="time">
                    <i class="fas fa-clock"></i>
                    Reservation Time
                </label>
                <input type="time" name="time" id="time" required>
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-calendar-check"></i>
                Reserve Table
            </button>
        </form>

        <div class="view-reservations">
            <a href="my_reservations.php">
                <i class="fas fa-list-alt"></i>
                View My Reservations
            </a>
        </div>
    </div>
</div>

<script>
document.getElementById('stall').addEventListener('change', function () {
    const vendorId = this.value;
    const productSelect = document.getElementById('product');
    const productGroup = productSelect.closest('.form-group');
    
    // Add loading state
    productSelect.innerHTML = '<option value="" class="loading-option">Loading products...</option>';
    productSelect.disabled = true;

    if (vendorId) {
        fetch('fetch_products.php?vendor_id=' + vendorId)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                productSelect.innerHTML = '<option value="">-- Select a delicious product --</option>';
                if (data.length > 0) {
                    data.forEach(product => {
                        const option = document.createElement('option');
                        option.value = product.id;
                        option.textContent = product.name + ' (₱' + parseFloat(product.price).toFixed(2) + ')';
                        productSelect.appendChild(option);
                    });
                    productGroup.classList.remove('error');
                    productGroup.classList.add('success');
                } else {
                    productSelect.innerHTML = '<option value="">No products available</option>';
                    productGroup.classList.add('error');
                }
                productSelect.disabled = false;
            })
            .catch(error => {
                console.error('Error fetching products:', error);
                productSelect.innerHTML = '<option value="">Error loading products - please try again</option>';
                productSelect.disabled = false;
                productGroup.classList.add('error');
            });
    } else {
        productSelect.innerHTML = '<option value="">-- First select a stall --</option>';
        productSelect.disabled = false;
        productGroup.classList.remove('error', 'success');
    }
});

// Set minimum date to today
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.getElementById('date');
    const today = new Date().toISOString().split('T')[0];
    dateInput.setAttribute('min', today);
    
    // Add form validation
    const form = document.getElementById('reservationForm');
    const inputs = form.querySelectorAll('select, input');
    
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            const formGroup = this.closest('.form-group');
            if (this.required && !this.value) {
                formGroup.classList.add('error');
                formGroup.classList.remove('success');
            } else if (this.value) {
                formGroup.classList.remove('error');
                formGroup.classList.add('success');
            }
        });
    });
    
    // Form submission with loading state
    form.addEventListener('submit', function(e) {
        const submitBtn = form.querySelector('.submit-btn');
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitBtn.disabled = true;
    });
});
</script>
</body>
</html>