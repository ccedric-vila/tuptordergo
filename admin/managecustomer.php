<?php
include '../config/db.php';

// Handle activate/inactivate action
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'] === 'deactivate' ? 'inactive' : 'active';

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $action, $id);
    $stmt->execute();
    header("Location: managecustomer.php");
    exit;
}

// Fetch all customers
$sql = "SELECT id, fullname, email, photo, status FROM users WHERE role = 'customer'";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Customers</title>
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
    background: linear-gradient(135deg, #ff9a56 0%, #ff6b35 50%, #f55a3c 100%);
    min-height: 100vh;
    position: relative;
    padding: 32px;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 25% 25%, rgba(255, 154, 86, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 75% 75%, rgba(245, 90, 60, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 50% 10%, rgba(255, 107, 53, 0.2) 0%, transparent 50%);
    pointer-events: none;
    z-index: -1;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
}

.header-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 40px;
    flex-wrap: wrap;
    gap: 20px;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    color: #e67e22;
    padding: 14px 24px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 
        0 8px 16px rgba(230, 126, 34, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.4);
    border: 1px solid rgba(230, 126, 34, 0.3);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.back-btn:hover {
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    transform: translateY(-3px) scale(1.02);
    box-shadow: 
        0 12px 24px rgba(230, 126, 34, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.back-btn i {
    font-size: 16px;
    transition: transform 0.3s ease;
}

.back-btn:hover i {
    transform: translateX(-3px);
}

.page-title {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    padding: 20px 32px;
    border-radius: 20px;
    box-shadow: 
        0 12px 32px rgba(230, 126, 34, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.4);
    border: 1px solid rgba(255, 255, 255, 0.3);
}

h1 {
    font-size: 2.2rem;
    font-weight: 700;
    color: #e67e22;
    text-align: center;
    letter-spacing: -0.5px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.page-icon {
    font-size: 2.5rem;
    background: linear-gradient(135deg, #ff9a56, #f55a3c);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 2px 4px rgba(230, 126, 34, 0.3));
}

.stats-bar {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(15px);
    padding: 16px 24px;
    border-radius: 16px;
    margin-bottom: 32px;
    box-shadow: 0 8px 24px rgba(230, 126, 34, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.stats-content {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 32px;
    flex-wrap: wrap;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 14px;
}

.stat-active {
    color: #27ae60;
}

.stat-inactive {
    color: #e74c3c;
}

.customer-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 32px;
    margin-top: 24px;
}

.customer-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    box-shadow: 
        0 20px 40px rgba(230, 126, 34, 0.15),
        0 8px 16px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.5);
    padding: 32px 24px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.customer-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #ff9a56, #ff6b35, #f55a3c);
}

.customer-card::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255, 154, 86, 0.08) 0%, transparent 70%);
    transform: scale(0);
    transition: transform 0.6s ease;
}

.customer-card:hover {
    transform: translateY(-12px) scale(1.02);
    box-shadow: 
        0 32px 64px rgba(230, 126, 34, 0.25),
        0 16px 32px rgba(0, 0, 0, 0.15),
        inset 0 1px 0 rgba(255, 255, 255, 0.6);
}

.customer-card:hover::after {
    transform: scale(1);
}

.photo-container {
    position: relative;
    display: inline-block;
    margin-bottom: 20px;
}

.customer-photo {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid transparent;
    background: linear-gradient(white, white) padding-box, 
                linear-gradient(135deg, #ff9a56, #f55a3c) border-box;
    transition: all 0.3s ease;
    position: relative;
    z-index: 2;
}

.customer-card:hover .customer-photo {
    transform: scale(1.05);
    box-shadow: 0 8px 24px rgba(230, 126, 34, 0.3);
}

.status-indicator {
    position: absolute;
    bottom: 4px;
    right: 4px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: 3px solid white;
    z-index: 3;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: bold;
    color: white;
}

.status-indicator.active {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    box-shadow: 0 2px 8px rgba(39, 174, 96, 0.3);
}

.status-indicator.inactive {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
}

.customer-info {
    position: relative;
    z-index: 2;
}

.customer-name {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 6px;
    color: #2d3436;
    letter-spacing: 0.3px;
}

.customer-email {
    font-size: 0.9rem;
    color: #636e72;
    margin-bottom: 16px;
    word-break: break-word;
}

.customer-id {
    font-size: 0.8rem;
    color: #95a5a6;
    margin-bottom: 16px;
    font-family: 'Courier New', monospace;
    background: rgba(149, 165, 166, 0.1);
    padding: 4px 8px;
    border-radius: 6px;
    display: inline-block;
}

.status {
    margin-bottom: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    padding: 8px 16px;
    border-radius: 20px;
    display: inline-block;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status.active {
    background: linear-gradient(135deg, rgba(39, 174, 96, 0.1), rgba(46, 204, 113, 0.1));
    color: #27ae60;
    border: 1px solid rgba(39, 174, 96, 0.3);
}

.status.inactive {
    background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.1));
    color: #e74c3c;
    border: 1px solid rgba(231, 76, 60, 0.3);
}

.toggle-btn {
    padding: 12px 24px;
    border-radius: 50px;
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 
        0 8px 16px rgba(230, 126, 34, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
    z-index: 2;
}

.toggle-btn:hover {
    background: linear-gradient(135deg, #d35400, #b7471f);
    transform: translateY(-2px);
    box-shadow: 
        0 12px 24px rgba(230, 126, 34, 0.4),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.toggle-btn:active {
    transform: translateY(0);
}

.toggle-btn.deactivate {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
}

.toggle-btn.deactivate:hover {
    background: linear-gradient(135deg, #c0392b, #a93226);
}

.toggle-btn.activate {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
}

.toggle-btn.activate:hover {
    background: linear-gradient(135deg, #229954, #27ae60);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    margin: 40px 0;
}

.empty-state i {
    font-size: 4rem;
    color: #bdc3c7;
    margin-bottom: 20px;
}

.empty-state h3 {
    color: #7f8c8d;
    margin-bottom: 10px;
}

.empty-state p {
    color: #95a5a6;
}

/* Loading animation */
.loading {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 200px;
}

.spinner {
    width: 40px;
    height: 40px;
    border: 4px solid rgba(230, 126, 34, 0.3);
    border-left: 4px solid #e67e22;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Floating elements */
.floating-elements {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    pointer-events: none;
    z-index: -1;
}

.floating-element {
    position: absolute;
    opacity: 0.05;
    animation: float 8s ease-in-out infinite;
}

.floating-element:nth-child(1) {
    top: 15%;
    left: 10%;
    animation-delay: 0s;
}

.floating-element:nth-child(2) {
    top: 70%;
    right: 15%;
    animation-delay: 3s;
}

.floating-element:nth-child(3) {
    bottom: 25%;
    left: 25%;
    animation-delay: 6s;
}

@keyframes float {
    0%, 100% {
        transform: translateY(0px) rotate(0deg);
    }
    50% {
        transform: translateY(-30px) rotate(15deg);
    }
}

/* Responsive design */
@media (max-width: 768px) {
    body {
        padding: 20px;
    }
    
    .customer-grid {
        grid-template-columns: 1fr;
        gap: 24px;
    }
    
    .customer-card {
        padding: 24px 20px;
    }
    
    h1 {
        font-size: 1.8rem;
    }
    
    .header-section {
        flex-direction: column;
        align-items: stretch;
    }
    
    .page-title {
        order: -1;
    }
    
    .back-btn {
        align-self: flex-start;
    }
    
    .stats-content {
        gap: 16px;
    }
}

@media (max-width: 480px) {
    .customer-card {
        padding: 20px 16px;
    }
    
    .customer-photo {
        width: 80px;
        height: 80px;
    }
    
    .customer-name {
        font-size: 1.1rem;
    }
    
    .stats-content {
        flex-direction: column;
        gap: 12px;
    }
}
</style>
</head>
<body>

<div class="floating-elements">
    <div class="floating-element">
        <i class="fas fa-users" style="font-size: 5rem; color: rgba(255, 255, 255, 0.1);"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-user-friends" style="font-size: 4rem; color: rgba(255, 255, 255, 0.1);"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-chart-bar" style="font-size: 4.5rem; color: rgba(255, 255, 255, 0.1);"></i>
    </div>
</div>

<div class="container">
    <div class="header-section">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>
        
        <div class="page-title">
            <h1>
                <i class="fas fa-users-cog page-icon"></i>
                Manage Customers
            </h1>
        </div>
    </div>

    <?php
    // Count active and inactive customers for stats
    $active_count = 0;
    $inactive_count = 0;
    $result_copy = $conn->query($sql);
    while ($row = $result_copy->fetch_assoc()) {
        if ($row['status'] === 'active') {
            $active_count++;
        } else {
            $inactive_count++;
        }
    }
    $total_count = $active_count + $inactive_count;
    ?>

    <div class="stats-bar">
        <div class="stats-content">
            <div class="stat-item">
                <i class="fas fa-users"></i>
                <span>Total: <?= $total_count ?></span>
            </div>
            <div class="stat-item stat-active">
                <i class="fas fa-check-circle"></i>
                <span>Active: <?= $active_count ?></span>
            </div>
            <div class="stat-item stat-inactive">
                <i class="fas fa-times-circle"></i>
                <span>Inactive: <?= $inactive_count ?></span>
            </div>
        </div>
    </div>

    <div class="customer-grid">
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="customer-card">
                <div class="photo-container">
                    <img src="../images/<?= htmlspecialchars($row['photo'] ?? 'default.jpg') ?>" alt="Customer Photo" class="customer-photo">
                    <div class="status-indicator <?= $row['status'] === 'active' ? 'active' : 'inactive' ?>">
                        <i class="fas fa-<?= $row['status'] === 'active' ? 'check' : 'times' ?>"></i>
                    </div>
                </div>
                
                <div class="customer-info">
                    <div class="customer-id">ID: #<?= htmlspecialchars($row['id']) ?></div>
                    <div class="customer-name"><?= htmlspecialchars($row['fullname']) ?></div>
                    <div class="customer-email">
                        <i class="fas fa-envelope" style="margin-right: 6px; color: #95a5a6;"></i>
                        <?= htmlspecialchars($row['email']) ?>
                    </div>
                    
                    <div class="status <?= $row['status'] === 'active' ? 'active' : 'inactive' ?>">
                        <i class="fas fa-<?= $row['status'] === 'active' ? 'check-circle' : 'times-circle' ?>" style="margin-right: 6px;"></i>
                        <?= ucfirst($row['status']) ?>
                    </div>
                    
                    <?php if ($row['status'] === 'active'): ?>
                        <a href="?action=deactivate&id=<?= $row['id'] ?>" class="toggle-btn deactivate">
                            <i class="fas fa-ban"></i>
                            Deactivate
                        </a>
                    <?php else: ?>
                        <a href="?action=activate&id=<?= $row['id'] ?>" class="toggle-btn activate">
                            <i class="fas fa-check"></i>
                            Activate
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-users-slash"></i>
            <h3>No Customers Found</h3>
            <p>There are no customers registered in the system yet.</p>
        </div>
    <?php endif; ?>
    </div>
</div>

</body>
</html>