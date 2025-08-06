<?php
session_start();
include '../config/db.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}

$fullname = $_SESSION['fullname'];
$customer_id = $_SESSION['user_id'];

// Fetch cart count from cart_items table
$cart_count = 0;
$cart_stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = ?");
$cart_stmt->bind_param("i", $customer_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();
if ($row = $cart_result->fetch_assoc()) {
    $cart_count = $row['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Dashboard - TUPTOrderGo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #e67e22;
            --primary-dark: #d35400;
            --primary-light: #fdf6f0;
            --primary-lighter: #fef9f4;
            --primary-gradient: linear-gradient(135deg, #e67e22 0%, #f39c12 100%);
            --secondary-gradient: linear-gradient(135deg, #ff6b35 0%, #f39c12 100%);
            --accent: #f39c12;
            --text: #2c3e50;
            --text-light: #7f8c8d;
            --text-muted: #95a5a6;
            --bg-primary: #f8fafc;
            --bg-secondary: #ecf0f1;
            --card-bg: #ffffff;
            --border: #e9ecef;
            --shadow-sm: 0 2px 8px rgba(230, 126, 34, 0.08);
            --shadow-md: 0 8px 25px rgba(230, 126, 34, 0.12);
            --shadow-lg: 0 15px 35px rgba(230, 126, 34, 0.15);
            --shadow-xl: 0 25px 50px rgba(230, 126, 34, 0.20);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --radius-2xl: 24px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
            min-height: 100vh;
            color: var(--text);
        }

        /* Enhanced Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 1.25rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-md);
            border-bottom: 1px solid rgba(230, 126, 34, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 1.3rem;
            color: var(--primary);
            text-decoration: none;
        }

        .navbar-brand i {
            font-size: 1.4rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hamburger {
            font-size: 1.3rem;
            cursor: pointer;
            color: var(--text);
            transition: all 0.3s ease;
            padding: 12px;
            border-radius: var(--radius-md);
            background: rgba(230, 126, 34, 0.05);
        }

        .hamburger:hover {
            background: rgba(230, 126, 34, 0.1);
            color: var(--primary);
            transform: scale(1.05);
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .welcome-text {
            font-weight: 600;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            background: var(--primary-light);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(230, 126, 34, 0.2);
        }

        .welcome-text i {
            color: var(--primary);
            font-size: 1.1rem;
        }

        .cart-icon {
            color: var(--primary);
            text-decoration: none;
            position: relative;
            font-size: 1.2rem;
            padding: 14px;
            border-radius: 50%;
            background: var(--primary-light);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border: 2px solid rgba(230, 126, 34, 0.2);
        }

        .cart-icon:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--shadow-lg);
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--secondary-gradient);
            color: white;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 50%;
            padding: 6px;
            min-width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-md);
            border: 2px solid white;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Enhanced Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: -320px;
            width: 320px;
            height: 100vh;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(253, 246, 240, 0.98) 100%);
            backdrop-filter: blur(20px);
            box-shadow: 4px 0 30px rgba(0, 0, 0, 0.15);
            padding-top: 120px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 999;
            border-right: 1px solid rgba(230, 126, 34, 0.1);
        }

        .sidebar.open {
            left: 0;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 20px 30px;
            color: var(--text);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-weight: 500;
            margin: 4px 0;
            position: relative;
        }

        .sidebar a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: var(--primary-gradient);
            transition: width 0.3s ease;
            border-radius: 0 var(--radius-md) var(--radius-md) 0;
        }

        .sidebar a:hover::before {
            width: 100%;
            opacity: 0.1;
        }

        .sidebar a:hover {
            color: var(--primary);
            border-left-color: var(--primary);
            transform: translateX(8px);
            background: rgba(230, 126, 34, 0.05);
        }

        .sidebar a i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 998;
        }

        .overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* Enhanced Content Area */
        .content {
            padding: 4rem 2rem;
            max-width: 1600px;
            margin: 0 auto;
        }

        .hero-section {
            text-align: center;
            margin-bottom: 4rem;
            background: var(--card-bg);
            padding: 3rem 2rem;
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--primary-gradient);
        }

        .hero-title {
            color: var(--text);
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
        }

        .hero-subtitle {
            color: var(--text-light);
            font-size: 1.2rem;
            font-weight: 400;
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .search-section {
            margin-bottom: 2rem;
        }

        .search-form {
            display: inline-flex;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: var(--radius-xl);
            padding: 8px;
            box-shadow: var(--shadow-lg);
            border: 2px solid rgba(230, 126, 34, 0.1);
            transition: all 0.3s ease;
            max-width: 500px;
            width: 100%;
        }

        .search-form:focus-within {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary);
        }

        .search-form input {
            padding: 18px 25px;
            flex: 1;
            border: none;
            background: transparent;
            font-size: 1rem;
            outline: none;
            color: var(--text);
            font-weight: 500;
        }

        .search-form input::placeholder {
            color: var(--text-muted);
            font-weight: 400;
        }

        .search-form button {
            padding: 18px 30px;
            border: none;
            background: var(--primary-gradient);
            color: white;
            border-radius: var(--radius-lg);
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow-sm);
        }

        .search-form button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .search-form button:active {
            transform: translateY(0);
        }

        /* Enhanced Stalls Section */
        .stalls-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 20px;
        }

        .stalls-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stalls-title i {
            color: var(--primary);
            background: var(--primary-light);
            padding: 12px;
            border-radius: var(--radius-md);
        }

        .stalls-count {
            background: var(--primary-light);
            color: var(--primary);
            padding: 8px 16px;
            border-radius: var(--radius-lg);
            font-weight: 600;
            border: 2px solid rgba(230, 126, 34, 0.2);
        }

        .stall-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2.5rem;
            margin-top: 2rem;
        }

        .stall {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(230, 126, 34, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            group: hover;
        }

        .stall::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .stall:hover::before {
            transform: scaleX(1);
        }

        .stall:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }

        .stall-image {
            position: relative;
            overflow: hidden;
            height: 220px;
            background: var(--primary-lighter);
        }

        .stall-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stall:hover .stall-image::after {
            opacity: 1;
        }

        .stall img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.4s ease;
        }

        .stall:hover img {
            transform: scale(1.08);
        }

        .stall-content {
            padding: 2rem;
        }

        .stall-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 1.5rem;
        }

        .stall-number {
            background: var(--primary-gradient);
            color: white;
            font-size: 0.9rem;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: var(--radius-xl);
            min-width: fit-content;
            box-shadow: var(--shadow-sm);
        }

        .vendor-name {
            color: var(--text);
            font-weight: 600;
            font-size: 1.1rem;
            flex: 1;
        }

        .stall-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 1.5rem;
            color: var(--text-light);
        }

        .stall-rating .stars {
            color: #ffd700;
        }

        .explore-btn {
            width: 100%;
            padding: 15px 24px;
            border: none;
            background: var(--primary-gradient);
            color: white;
            border-radius: var(--radius-lg);
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }

        .explore-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.3s ease;
        }

        .explore-btn:hover::before {
            left: 100%;
        }

        .explore-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .explore-btn:active {
            transform: translateY(0);
        }

        .no-results {
            text-align: center;
            padding: 5rem 2rem;
            background: var(--card-bg);
            border-radius: var(--radius-2xl);
            margin: 2rem 0;
            grid-column: 1 / -1;
            box-shadow: var(--shadow-md);
            border: 2px dashed rgba(230, 126, 34, 0.3);
        }

        .no-results-icon {
            font-size: 5rem;
            color: var(--primary);
            margin-bottom: 2rem;
            opacity: 0.6;
        }

        .no-results h3 {
            font-size: 1.8rem;
            color: var(--text);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .no-results p {
            color: var(--text-light);
            font-size: 1.1rem;
            max-width: 500px;
            margin: 0 auto;
        }

        /* Loading Animation */
        .loading {
            display: none;
            justify-content: center;
            align-items: center;
            padding: 3rem;
            grid-column: 1 / -1;
        }

        .loading.active {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--primary-light);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .content {
                padding: 3rem 1.5rem;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .stall-container {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 2rem;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }

            .navbar-right {
                gap: 15px;
            }

            .welcome-text {
                display: none;
            }

            .content {
                padding: 2rem 1rem;
            }

            .hero-section {
                padding: 2rem 1rem;
            }

            .hero-title {
                font-size: 2rem;
            }

            .hero-subtitle {
                font-size: 1rem;
            }

            .search-form {
                flex-direction: column;
                gap: 12px;
                padding: 20px;
                border-radius: var(--radius-lg);
            }

            .search-form input {
                width: 100%;
                text-align: center;
            }

            .search-form button {
                border-radius: var(--radius-md);
                justify-content: center;
            }

            .stalls-header {
                flex-direction: column;
                text-align: center;
            }

            .stalls-title {
                font-size: 1.8rem;
            }

            .stall-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .stall-content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .hero-title {
                font-size: 1.8rem;
            }
            
            .stall-image {
                height: 180px;
            }
            
            .sidebar {
                width: 280px;
                left: -280px;
            }
        }

        /* Smooth scroll behavior */
        html {
            scroll-behavior: smooth;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--bg-primary);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="navbar-left">
        <div class="hamburger" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </div>
        <a href="#" class="navbar-brand">
            <i class="fas fa-utensils"></i>
            TUPTOrderGo
        </a>
    </div>
    
    <div class="navbar-right">
        <div class="welcome-text">
            <i class="fas fa-user-circle"></i>
            Welcome, <?php echo htmlspecialchars($fullname); ?>!
        </div>
        <a href="cart.php" class="cart-icon">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($cart_count > 0): ?>
                <span class="cart-count"><?php echo $cart_count; ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<div class="sidebar" id="sidebar">
    <a href="updateprofile.php">
        <i class="fas fa-user-edit"></i>
        Update Profile
    </a>
    <a href="orderhistory.php">
        <i class="fas fa-history"></i>
        My Orders
    </a>
    <a href="reviews/myreviews.php">
        <i class="fas fa-star"></i>
        My Reviews
    </a>
    <a href="reservations/reservations.php">
        <i class="fas fa-calendar-check"></i>
        Reservation
    </a>
    <a href="notification.php">
        <i class="fas fa-bell"></i>
        Notification
    </a>
    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i>
        Logout
    </a>
</div>

<div class="content">
    <div class="hero-section">
        <h1 class="hero-title">
            <i class="fas fa-store"></i>
            Discover Amazing Food
        </h1>
        <p class="hero-subtitle">
            Explore our curated selection of food stalls and discover your next favorite meal
        </p>
        
        <div class="search-section">
            <form method="GET" class="search-form" onsubmit="showLoading()">
                <input type="text" name="search" placeholder="Search stall or vendor..." 
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="submit">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
        </div>
    </div>

    <?php
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    if ($search !== '') {
        $sql = "SELECT * FROM users WHERE role = 'vendor' AND status = 'active' AND (fullname LIKE ? OR id LIKE ?) ORDER BY id ASC";
        $stmt = $conn->prepare($sql);
        $searchParam = '%' . $search . '%';
        $stmt->bind_param("ss", $searchParam, $searchParam);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $sql = "SELECT * FROM users WHERE role = 'vendor' AND status = 'active' ORDER BY id ASC";
        $result = $conn->query($sql);
    }

    $totalStalls = $result ? $result->num_rows : 0;
    ?>

    <div class="stalls-header">
        <h2 class="stalls-title">
            <i class="fas fa-store"></i>
            Available Stalls
        </h2>
        <div class="stalls-count">
            <?php echo $totalStalls; ?> stall<?php echo $totalStalls !== 1 ? 's' : ''; ?> found
        </div>
    </div>

    <div class="stall-container" id="stallContainer">
        <div class="loading" id="loading">
            <div class="spinner"></div>
        </div>

        <?php
        if ($result && $result->num_rows > 0) {
            $stallNumber = 1;
            while ($row = $result->fetch_assoc()) {
                $vendorId = $row['id'];
                $vendorName = htmlspecialchars($row['fullname']);
                $photo = !empty($row['photo']) ? $row['photo'] : 'default-stall.jpg';
                $imagePath = "../images/" . $photo;

                // Generate random rating for demo (you can replace with actual ratings from database)
                $rating = rand(40, 50) / 10;
                $fullStars = floor($rating);
                $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;

                echo "
                <div class='stall' data-aos='fade-up' data-aos-delay='" . ($stallNumber * 100) . "'>
                    <div class='stall-image'>
                        <img src='{$imagePath}' alt='Stall {$stallNumber}' loading='lazy'>
                    </div>
                    <div class='stall-content'>
                        <div class='stall-header'>
                            <span class='stall-number'>Stall {$stallNumber}</span>
                            <span class='vendor-name'>{$vendorName}</span>
                        </div>
                        <div class='stall-rating'>
                            <div class='stars'>";
                
                for ($i = 0; $i < $fullStars; $i++) {
                    echo "<i class='fas fa-star'></i>";
                }
                if ($halfStar) {
                    echo "<i class='fas fa-star-half-alt'></i>";
                }
                for ($i = 0; $i < (5 - $fullStars - $halfStar); $i++) {
                    echo "<i class='far fa-star'></i>";
                }
                
                echo "
                            </div>
                            <span>{$rating}/5.0</span>
                        </div>
                        <button class='explore-btn' onclick=\"window.location.href='stall_view.php?vendor_id={$vendorId}'\">
                            <i class='fas fa-eye'></i>
                            Explore Menu
                        </button>
                    </div>
                </div>";
                $stallNumber++;
            }
        } else {
            echo "
            <div class='no-results'>
                <div class='no-results-icon'>
                    <i class='fas fa-search'></i>
                </div>
                <h3>No stalls found</h3>
                <p>We couldn't find any stalls matching your search. Try adjusting your search terms or browse all available stalls.</p>
            </div>";
        }

        $conn->close();
        ?>
    </div>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        sidebar.classList.toggle('open');
        overlay.classList.toggle('active');
    }

    function closeSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
    }

        function showLoading() {
        const loading = document.getElementById('loading');
        const stallContainer = document.getElementById('stallContainer');
        
        // Hide existing stalls
        const stalls = stallContainer.querySelectorAll('.stall, .no-results');
        stalls.forEach(stall => {
            stall.style.display = 'none';
        });
        
        // Show loading spinner
        loading.classList.add('active');
    }

    // Close sidebar when clicking outside
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const hamburger = document.querySelector('.hamburger');
        
        if (sidebar.classList.contains('open') && 
            !sidebar.contains(event.target) && 
            !hamburger.contains(event.target)) {
            closeSidebar();
        }
    });

    // Animation on scroll initialization
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize AOS (Animate On Scroll) if you're using it
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true
            });
        }
        
        // Add smooth scroll to all links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    });

    // Cart count update animation
    function updateCartCount(newCount) {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
            cartCount.textContent = newCount;
            cartCount.style.animation = 'none';
            void cartCount.offsetWidth; // Trigger reflow
            cartCount.style.animation = 'pulse 0.5s 2';
        }
    }

    // Example of how you might handle AJAX search in the future
    function handleSearch(event) {
        event.preventDefault();
        const searchTerm = document.querySelector('input[name="search"]').value;
        
        showLoading();
        
        // This would be replaced with actual fetch/AJAX call
        setTimeout(() => {
            window.location.href = `?search=${encodeURIComponent(searchTerm)}`;
        }, 800);
    }

    // Mobile menu toggle
    function toggleMobileMenu() {
        const mobileMenu = document.getElementById('mobileMenu');
        mobileMenu.classList.toggle('hidden');
    }
</script>
</body>
</html>