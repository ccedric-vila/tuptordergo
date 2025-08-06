<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header('Location: ../login.php');
    exit;
}

include '../config/db.php';  // your mysqli connection $conn

$vendor_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// Check if vendor is active
$status = '';
$stmt = $conn->prepare("SELECT status FROM users WHERE id = ? AND role = 'vendor' LIMIT 1");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$stmt->bind_result($status);
$stmt->fetch();
$stmt->close();

if ($status !== 'active') {
    // Force logout and redirect to login page
    session_destroy();
    header('Location: ../login.php?error=inactive');
    exit;
}

// Total products count for vendor
$productCount = 0;
$stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = ?");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$stmt->bind_result($productCount);
$stmt->fetch();
$stmt->close();

// Total reviews count for vendor's products
$reviewCount = 0;
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM reviews r
    JOIN orders o ON r.order_id = o.id
    WHERE o.vendor_id = ?
");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$stmt->bind_result($reviewCount);
$stmt->fetch();
$stmt->close();

// Sales data
$salesData = [];
$stmt = $conn->prepare("
    SELECT p.name, COALESCE(SUM(o.quantity), 0) AS total_quantity
    FROM products p
    LEFT JOIN orders o ON p.id = o.product_id AND o.vendor_id = ?
    WHERE p.vendor_id = ?
    GROUP BY p.id, p.name
");
$stmt->bind_param("ii", $vendor_id, $vendor_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $salesData[] = [
        'name' => $row['name'],
        'quantity' => (int)$row['total_quantity']
    ];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Vendor Dashboard - TUPT OrderGo</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary-orange: #ff6b35;
      --secondary-orange: #ff8f65;
      --accent-orange: #ffb49a;
      --dark-orange: #e55a2b;
      --light-orange: #fff4f0;
      --gradient-orange: linear-gradient(135deg, #ff6b35 0%, #ff8f65 100%);
      --gradient-light: linear-gradient(135deg, #fff4f0 0%, #ffe8d9 100%);
      --text-dark: #2c3e50;
      --text-light: #7f8c8d;
      --shadow: 0 10px 25px rgba(255, 107, 53, 0.15);
      --shadow-hover: 0 15px 35px rgba(255, 107, 53, 0.25);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--gradient-light);
      min-height: 100vh;
      line-height: 1.6;
    }

    .navbar {
      background: var(--gradient-orange);
      padding: 1.2rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      color: white;
      position: sticky;
      top: 0;
      z-index: 1000;
      box-shadow: var(--shadow);
      backdrop-filter: blur(10px);
    }

    .navbar-brand {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .hamburger {
      font-size: 24px;
      cursor: pointer;
      padding: 8px;
      border-radius: 8px;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 40px;
      height: 40px;
    }

    .hamburger:hover {
      background: rgba(255, 255, 255, 0.2);
      transform: scale(1.1);
    }

    .welcome-text {
      font-weight: 600;
      font-size: 1.1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .sidebar {
      position: fixed;
      top: 0;
      left: -280px;
      width: 280px;
      height: 100vh;
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px);
      box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
      padding-top: 80px;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      z-index: 999;
      overflow-y: auto;
    }

    .sidebar.open {
      left: 0;
    }

    .sidebar::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 80px;
      background: var(--gradient-orange);
      z-index: -1;
    }

    .sidebar-header {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      font-size: 1.2rem;
    }

    .sidebar a {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 1rem 1.5rem;
      color: var(--text-dark);
      text-decoration: none;
      border-bottom: 1px solid rgba(255, 107, 53, 0.1);
      transition: all 0.3s ease;
      font-weight: 500;
    }

    .sidebar a:hover {
      background: var(--light-orange);
      color: var(--primary-orange);
      transform: translateX(8px);
    }

    .sidebar a i {
      width: 20px;
      color: var(--primary-orange);
    }

    .overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
      z-index: 998;
    }

    .overlay.active {
      opacity: 1;
      visibility: visible;
    }

    .content {
      padding: 3rem 2rem;
      max-width: 1400px;
      margin: 0 auto;
    }

    .page-header {
      text-align: center;
      margin-bottom: 3rem;
    }

    .page-title {
      font-size: 2.5rem;
      font-weight: 700;
      background: var(--gradient-orange);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: 0.5rem;
    }

    .page-subtitle {
      color: var(--text-light);
      font-size: 1.1rem;
      font-weight: 400;
    }

    .dashboard-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 2rem;
      margin-bottom: 2rem;
    }

    .card {
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(20px);
      border-radius: 20px;
      padding: 2rem;
      box-shadow: var(--shadow);
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      border: 1px solid rgba(255, 107, 53, 0.1);
      position: relative;
      overflow: hidden;
    }

    .card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: var(--gradient-orange);
    }

    .card:hover {
      transform: translateY(-8px);
      box-shadow: var(--shadow-hover);
    }

    .card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1.5rem;
    }

    .card h3 {
      color: var(--text-dark);
      margin: 0;
      font-size: 1.2rem;
      font-weight: 600;
    }

    .card-icon {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      background: var(--gradient-orange);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 24px;
    }

    .card-value {
      font-size: 3rem;
      font-weight: 700;
      background: var(--gradient-orange);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin: 0;
      line-height: 1;
    }

    .card-description {
      color: var(--text-light);
      margin-top: 0.5rem;
      font-size: 0.9rem;
    }

    .chart-card {
      grid-column: span 2;
      min-height: 400px;
    }

    .chart-container {
      width: 100%;
      height: 300px;
      margin-top: 1rem;
      position: relative;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-top: 2rem;
    }

    .stat-item {
      background: var(--light-orange);
      padding: 1rem;
      border-radius: 12px;
      text-align: center;
      border: 1px solid rgba(255, 107, 53, 0.2);
    }

    .stat-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--primary-orange);
    }

    .stat-label {
      color: var(--text-light);
      font-size: 0.8rem;
      margin-top: 0.25rem;
    }

    @media (max-width: 1200px) {
      .chart-card {
        grid-column: span 1;
      }
    }

    @media (max-width: 768px) {
      .content {
        padding: 2rem 1rem;
      }
      
      .navbar {
        padding: 1rem;
      }
      
      .page-title {
        font-size: 2rem;
      }
      
      .dashboard-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
      }
      
      .card {
        padding: 1.5rem;
      }
      
      .card-value {
        font-size: 2.5rem;
      }
    }

    /* Loading animation */
    .loading {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid rgba(255, 107, 53, 0.3);
      border-radius: 50%;
      border-top-color: var(--primary-orange);
      animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* Smooth scrollbar */
    ::-webkit-scrollbar {
      width: 8px;
    }

    ::-webkit-scrollbar-track {
      background: rgba(255, 107, 53, 0.1);
    }

    ::-webkit-scrollbar-thumb {
      background: var(--primary-orange);
      border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: var(--dark-orange);
    }
  </style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="navbar">
  <div class="navbar-brand">
    <div class="hamburger" onclick="toggleSidebar()">
      <i class="fas fa-bars"></i>
    </div>
    <div class="welcome-text">
      <i class="fas fa-store"></i>
      Welcome, <?php echo htmlspecialchars($fullname); ?>!
    </div>
  </div>
</div>

<div class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <i class="fas fa-store-alt"></i>
    TUPT OrderGo
  </div>
  <a href="editstall.php">
    <i class="fas fa-edit"></i>
    Edit Stall
  </a>
  <a href="manageproduct.php">
    <i class="fas fa-box"></i>
    Manage Products
  </a>
  <a href="managereservations.php">
    <i class="fas fa-calendar-check"></i>
    Manage Reservations
  </a>
  <a href="manageorder.php">
    <i class="fas fa-shopping-cart"></i>
    Manage Orders
  </a>
  <a href="managereviews.php">
    <i class="fas fa-star"></i>
    Manage Reviews
  </a>
  <a href="announcement.php">
    <i class="fas fa-bullhorn"></i>
    Announcement
  </a>
  <a href="../logout.php">
    <i class="fas fa-sign-out-alt"></i>
    Logout
  </a>
</div>

<div class="content">
  <div class="page-header">
    <h1 class="page-title">Vendor Dashboard</h1>
    <p class="page-subtitle">Monitor your business performance and manage your store</p>
  </div>

  <div class="dashboard-grid">
    <div class="card">
      <div class="card-header">
        <h3>Total Products</h3>
        <div class="card-icon">
          <i class="fas fa-utensils"></i>
        </div>
      </div>
      <div class="card-value"><?php echo $productCount; ?></div>
      <div class="card-description">Active products in your store</div>
    </div>

    <div class="card">
      <div class="card-header">
        <h3>Customer Reviews</h3>
        <div class="card-icon">
          <i class="fas fa-star"></i>
        </div>
      </div>
      <div class="card-value"><?php echo $reviewCount; ?></div>
      <div class="card-description">Total reviews received</div>
    </div>

    <div class="card chart-card">
      <div class="card-header">
        <h3>Sales Distribution</h3>
        <div class="card-icon">
          <i class="fas fa-chart-pie"></i>
        </div>
      </div>
      <div class="chart-container">
        <canvas id="salesChart"></canvas>
      </div>
    </div>
  </div>
</div>

<script>
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
  }

  document.getElementById('overlay').addEventListener('click', function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    
    sidebar.classList.remove('open');
    overlay.classList.remove('active');
  });

  // Initialize chart
  const ctx = document.getElementById('salesChart').getContext('2d');
  
  const salesData = <?php echo json_encode($salesData); ?>;
  const hasData = salesData.some(item => item.quantity > 0);
  
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: hasData ? <?php echo json_encode(array_column($salesData, 'name')); ?> : ['No Sales Data'],
      datasets: [{
        data: hasData ? <?php echo json_encode(array_column($salesData, 'quantity')); ?> : [1],
        backgroundColor: hasData ? [
          '#FF6B35', '#4ECDC4', '#45B7D1', '#96CEB4', 
          '#FFEAA7', '#DDA0DD', '#98D8C8', '#F7DC6F',
          '#BB8FCE', '#85C1E9', '#F8C471', '#82E0AA',
          '#F1948A', '#85C1E9', '#D7BDE2', '#A9DFBF'
        ] : ['#e0e0e0'],
        borderColor: '#fff',
        borderWidth: 3,
        hoverBorderWidth: 4,
        hoverOffset: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '60%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            color: '#2c3e50',
            font: {
              family: 'Inter',
              size: 12,
              weight: '500'
            },
            padding: 20,
            usePointStyle: true,
            pointStyle: 'circle'
          }
        },
        tooltip: {
          backgroundColor: 'rgba(44, 62, 80, 0.9)',
          titleColor: '#fff',
          bodyColor: '#fff',
          borderColor: '#ff6b35',
          borderWidth: 1,
          cornerRadius: 8,
          displayColors: true,
          callbacks: {
            label: function(context) {
              return hasData ? 
                context.label + ': ' + context.parsed + ' sold' :
                'No sales data available';
            }
          }
        }
      },
      animation: {
        animateRotate: true,
        animateScale: true,
        duration: 1000,
        easing: 'easeOutQuart'
      }
    }
  });

  // Add smooth scroll behavior
  document.documentElement.style.scrollBehavior = 'smooth';
</script>

</body>
</html>