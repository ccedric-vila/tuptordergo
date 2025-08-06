<?php
include '../config/db.php';

// Handle activate/inactivate
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'] === 'deactivate' ? 'inactive' : 'active';

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'vendor'");
    $stmt->bind_param("si", $action, $id);
    $stmt->execute();

    header("Location: managevendor.php");
    exit;
}

// Fetch vendors
$sql = "SELECT id, fullname, email, photo, status FROM users WHERE role = 'vendor'";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Vendors</title>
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
    background: linear-gradient(135deg, #ff9a56 0%, #ff6b35 100%);
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 50%, rgba(255, 154, 86, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 107, 53, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 40% 80%, rgba(255, 165, 0, 0.2) 0%, transparent 50%);
    pointer-events: none;
    z-index: 0;
}

.container {
    position: relative;
    z-index: 1;
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px 20px;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.95);
    color: #d35400;
    padding: 12px 20px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 500;
    margin-bottom: 30px;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.back-btn:hover {
    background: rgba(255, 255, 255, 1);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

.header {
    text-align: center;
    margin-bottom: 40px;
}

h1 {
    font-size: 2.8rem;
    font-weight: 700;
    color: white;
    text-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

.subtitle {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.1rem;
    font-weight: 300;
}

.vendor-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 30px;
    margin-top: 30px;
}

.vendor-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    padding: 30px 25px;
    text-align: center;
    transition: all 0.4s ease;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    position: relative;
    overflow: hidden;
}

.vendor-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #ff9a56, #ff6b35, #ff8c42);
}

.vendor-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
    background: rgba(255, 255, 255, 1);
}

.vendor-photo {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #ff9a56;
    margin: 0 auto 20px;
    transition: all 0.3s ease;
    box-shadow: 0 8px 20px rgba(255, 154, 86, 0.3);
}

.vendor-card:hover .vendor-photo {
    border-color: #ff6b35;
    transform: scale(1.05);
    box-shadow: 0 12px 25px rgba(255, 107, 53, 0.4);
}

.vendor-name {
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 8px;
    color: #2c3e50;
    position: relative;
}

.vendor-email {
    font-size: 0.9rem;
    color: #7f8c8d;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.vendor-email::before {
    content: '\f0e0';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #ff9a56;
}

.status {
    font-weight: 600;
    margin-bottom: 20px;
    font-size: 0.95rem;
    padding: 8px 16px;
    border-radius: 25px;
    display: inline-block;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
}

.status.active {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
}

.status.active::before {
    content: '\f058';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    margin-right: 8px;
}

.status.inactive {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
}

.status.inactive::before {
    content: '\f057';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    margin-right: 8px;
}

.btn-group {
    display: flex;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
}

.btn {
    padding: 12px 20px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    min-width: 120px;
    justify-content: center;
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.btn:hover::before {
    left: 100%;
}

.view-btn {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
}

.view-btn:hover {
    background: linear-gradient(135deg, #2980b9, #1f618d);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
}

.view-btn::after {
    content: '\f06e';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
}

.toggle-btn {
    background: linear-gradient(135deg, #ff9a56, #ff6b35);
    color: white;
    box-shadow: 0 4px 15px rgba(255, 154, 86, 0.3);
}

.toggle-btn:hover {
    background: linear-gradient(135deg, #ff6b35, #e55a2b);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
}

.no-vendors {
    text-align: center;
    color: white;
    font-size: 1.2rem;
    margin-top: 60px;
    padding: 40px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    backdrop-filter: blur(10px);
}

@media (max-width: 768px) {
    .container {
        padding: 20px 15px;
    }
    
    h1 {
        font-size: 2.2rem;
        flex-direction: column;
        gap: 10px;
    }
    
    .vendor-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .btn-group {
        flex-direction: column;
    }
    
    .btn {
        min-width: auto;
        width: 100%;
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.vendor-card {
    animation: fadeInUp 0.6s ease-out forwards;
}

.vendor-card:nth-child(2) { animation-delay: 0.1s; }
.vendor-card:nth-child(3) { animation-delay: 0.2s; }
.vendor-card:nth-child(4) { animation-delay: 0.3s; }
.vendor-card:nth-child(5) { animation-delay: 0.4s; }
.vendor-card:nth-child(6) { animation-delay: 0.5s; }
</style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

    <div class="header">
        <h1>
            <i class="fas fa-store"></i>
            Manage Stalls
        </h1>
        <div class="subtitle">Oversee and manage all vendor stalls in your marketplace</div>
    </div>

    <div class="vendor-grid">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="vendor-card">
                <img src="../images/<?= htmlspecialchars($row['photo'] ?? 'default.jpg') ?>" alt="Vendor Photo" class="vendor-photo">
                <div class="vendor-name"><?= htmlspecialchars($row['fullname']) ?></div>
                <div class="vendor-email"><?= htmlspecialchars($row['email']) ?></div>
                <div class="status <?= $row['status'] === 'active' ? 'active' : 'inactive' ?>">
                    <?= ucfirst($row['status']) ?>
                </div>
                <div class="btn-group">
                    <a href="view_vendor_products.php?vendor_id=<?= $row['id'] ?>" class="btn view-btn">
                        View Products
                    </a>
                    <?php if ($row['status'] === 'active'): ?>
                        <a href="?action=deactivate&id=<?= $row['id'] ?>" class="btn toggle-btn">
                            <i class="fas fa-pause"></i>
                            Deactivate
                        </a>
                    <?php else: ?>
                        <a href="?action=activate&id=<?= $row['id'] ?>" class="btn toggle-btn">
                            <i class="fas fa-play"></i>
                            Activate
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="no-vendors">
            <i class="fas fa-store-slash" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.7;"></i>
            <p>No vendors found in the system.</p>
        </div>
    <?php endif; ?>
    </div>
</div>

</body>
</html>