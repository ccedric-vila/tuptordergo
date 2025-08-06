<?php
include '../config/db.php';

// Fetch customer count
$customer_sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'customer'";
$customer_result = $conn->query($customer_sql);
$customer_count = $customer_result->fetch_assoc()['total'];

// Fetch vendor count
$vendor_sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'vendor'";
$vendor_result = $conn->query($vendor_sql);
$vendor_count = $vendor_result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --primary-orange: #ff6b35;
    --secondary-orange: #ff9a56;
    --accent-orange: #f55a3c;
    --light-orange: #ffe4d6;
    --dark-orange: #cc4a26;
    --text-dark: #2c3e50;
    --text-light: #ffffff;
    --shadow-light: rgba(255, 107, 53, 0.1);
    --shadow-medium: rgba(255, 107, 53, 0.2);
    --shadow-heavy: rgba(255, 107, 53, 0.3);
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #ff6b35 0%, #ff9a56 25%, #f55a3c 50%, #ff7043 75%, #ff8a65 100%);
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
        radial-gradient(circle at 15% 25%, rgba(255, 154, 86, 0.4) 0%, transparent 60%),
        radial-gradient(circle at 85% 75%, rgba(245, 90, 60, 0.3) 0%, transparent 50%),
        radial-gradient(circle at 50% 50%, rgba(255, 107, 53, 0.2) 0%, transparent 70%),
        linear-gradient(45deg, rgba(255, 107, 53, 0.1) 0%, transparent 100%);
    pointer-events: none;
    z-index: -1;
}

.header {
    background: linear-gradient(135deg, rgba(255, 107, 53, 0.95) 0%, rgba(245, 90, 60, 0.95) 100%);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    color: white;
    padding: 20px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 
        0 8px 32px var(--shadow-heavy),
        0 4px 16px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    position: relative;
    z-index: 1000;
}

.header::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--secondary-orange), var(--primary-orange), var(--accent-orange));
}

.hamburger {
    cursor: pointer;
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px;
    border-radius: 12px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.hamburger:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: scale(1.05);
    box-shadow: 0 4px 16px rgba(255, 255, 255, 0.2);
}

.hamburger div {
    width: 32px;
    height: 3px;
    background: linear-gradient(45deg, #ffffff, #fff5f0);
    border-radius: 3px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.hamburger:hover div {
    box-shadow: 0 0 12px rgba(255, 255, 255, 0.6);
}

.header h2 {
    font-weight: 700;
    font-size: 1.75rem;
    text-shadow: 0 2px 12px rgba(0, 0, 0, 0.3);
    letter-spacing: -0.02em;
    display: flex;
    align-items: center;
    gap: 12px;
}

.header h2 i {
    font-size: 1.5rem;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
}

.dropdown {
    position: absolute;
    top: 85px;
    left: 32px;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 107, 53, 0.15);
    border-radius: 20px;
    display: none;
    box-shadow: 
        0 24px 48px var(--shadow-medium),
        0 8px 16px rgba(0, 0, 0, 0.1);
    z-index: 100;
    overflow: hidden;
    min-width: 180px;
}

.dropdown::before {
    content: '';
    position: absolute;
    top: -10px;
    left: 24px;
    width: 20px;
    height: 20px;
    background: rgba(255, 255, 255, 0.98);
    border: 1px solid rgba(255, 107, 53, 0.15);
    border-bottom: none;
    border-right: none;
    transform: rotate(45deg);
    backdrop-filter: blur(20px);
}

.dropdown a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 24px;
    color: var(--primary-orange);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 15px;
    letter-spacing: -0.01em;
}

.dropdown a:hover {
    background: linear-gradient(135deg, var(--secondary-orange), var(--primary-orange));
    color: white;
    transform: translateX(6px);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.dropdown a i {
    font-size: 16px;
    width: 20px;
    text-align: center;
}

.main-content {
    padding: 60px 24px;
    position: relative;
    z-index: 1;
}

h1 {
    text-align: center;
    margin-bottom: 60px;
    font-size: 3.5rem;
    font-weight: 800;
    color: white;
    text-shadow: 
        0 4px 20px rgba(0, 0, 0, 0.4),
        0 2px 8px rgba(0, 0, 0, 0.2);
    letter-spacing: -0.03em;
    line-height: 1.1;
}

h1 .emoji {
    font-size: 4rem;
    margin-right: 20px;
    filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.3));
    display: inline-block;
    animation: bounce 2s ease-in-out infinite;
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

.dashboard-container {
    display: flex;
    justify-content: center;
    gap: 60px;
    flex-wrap: wrap;
    max-width: 1400px;
    margin: 0 auto;
}

.card {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 32px;
    box-shadow: 
        0 24px 48px var(--shadow-light),
        0 12px 24px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.8),
        0 0 0 1px rgba(255, 107, 53, 0.1);
    width: 350px;
    padding: 40px 32px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--secondary-orange) 0%, var(--primary-orange) 50%, var(--accent-orange) 100%);
    border-radius: 32px 32px 0 0;
}

.card::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, var(--shadow-light) 0%, transparent 70%);
    transform: scale(0);
    transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 0;
}

.card:hover {
    transform: translateY(-16px) scale(1.03);
    box-shadow: 
        0 40px 80px var(--shadow-medium),
        0 20px 40px rgba(0, 0, 0, 0.15),
        inset 0 1px 0 rgba(255, 255, 255, 0.9),
        0 0 0 1px rgba(255, 107, 53, 0.2);
    border-color: rgba(255, 107, 53, 0.3);
}

.card:hover::after {
    transform: scale(1);
}

.card-icon {
    font-size: 4.5rem;
    margin-bottom: 24px;
    background: linear-gradient(135deg, var(--secondary-orange) 0%, var(--accent-orange) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 4px 8px var(--shadow-medium));
    position: relative;
    z-index: 2;
    transition: all 0.3s ease;
}

.card:hover .card-icon {
    transform: scale(1.1) rotateY(5deg);
    filter: drop-shadow(0 6px 12px var(--shadow-heavy));
}

.card h2 {
    font-size: 1.75rem;
    margin-bottom: 20px;
    color: var(--text-dark);
    font-weight: 700;
    letter-spacing: -0.02em;
    position: relative;
    z-index: 2;
    line-height: 1.2;
}

.count {
    font-size: 4.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary-orange) 0%, var(--dark-orange) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 32px;
    text-shadow: 0 4px 12px var(--shadow-medium);
    position: relative;
    z-index: 2;
    letter-spacing: -0.04em;
    line-height: 1;
    transition: all 0.3s ease;
}

.card:hover .count {
    transform: scale(1.05);
}

.view-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 16px 32px;
    border-radius: 50px;
    background: linear-gradient(135deg, var(--primary-orange) 0%, var(--dark-orange) 100%);
    color: white;
    text-decoration: none;
    font-size: 15px;
    font-weight: 700;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 
        0 12px 24px var(--shadow-medium),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
    position: relative;
    z-index: 2;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    border: 2px solid transparent;
}

.view-btn:hover {
    background: linear-gradient(135deg, var(--dark-orange) 0%, #a33a1f 100%);
    transform: translateY(-3px) scale(1.05);
    box-shadow: 
        0 20px 40px var(--shadow-heavy),
        inset 0 1px 0 rgba(255, 255, 255, 0.4);
    border-color: rgba(255, 255, 255, 0.2);
}

.view-btn:active {
    transform: translateY(-1px) scale(1.02);
    box-shadow: 
        0 8px 16px var(--shadow-medium),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.view-btn i {
    font-size: 14px;
    transition: transform 0.3s ease;
}

.view-btn:hover i {
    transform: translateX(2px);
}

.stats-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, var(--secondary-orange) 0%, var(--primary-orange) 100%);
    color: white;
    padding: 8px 16px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    box-shadow: 
        0 4px 12px var(--shadow-medium),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
    border: 1px solid rgba(255, 255, 255, 0.2);
    z-index: 3;
}

/* Enhanced floating elements */
.floating-elements {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    pointer-events: none;
    z-index: -1;
    overflow: hidden;
}

.floating-element {
    position: absolute;
    opacity: 0.08;
    animation: float 8s ease-in-out infinite;
    color: rgba(255, 255, 255, 0.15);
}

.floating-element:nth-child(1) {
    top: 15%;
    left: 8%;
    animation-delay: 0s;
    font-size: 5rem;
}

.floating-element:nth-child(2) {
    top: 45%;
    right: 12%;
    animation-delay: 2.5s;
    font-size: 4rem;
}

.floating-element:nth-child(3) {
    bottom: 25%;
    left: 15%;
    animation-delay: 5s;
    font-size: 4.5rem;
}

.floating-element:nth-child(4) {
    top: 25%;
    right: 25%;
    animation-delay: 1.5s;
    font-size: 3.5rem;
}

.floating-element:nth-child(5) {
    bottom: 40%;
    right: 8%;
    animation-delay: 4s;
    font-size: 3rem;
}

.floating-element:nth-child(6) {
    top: 60%;
    left: 40%;
    animation-delay: 6s;
    font-size: 2.5rem;
}

@keyframes float {
    0%, 100% {
        transform: translateY(0px) translateX(0px) rotate(0deg);
        opacity: 0.08;
    }
    25% {
        transform: translateY(-15px) translateX(10px) rotate(5deg);
        opacity: 0.12;
    }
    50% {
        transform: translateY(-25px) translateX(-5px) rotate(-3deg);
        opacity: 0.15;
    }
    75% {
        transform: translateY(-10px) translateX(15px) rotate(8deg);
        opacity: 0.10;
    }
}

/* Enhanced responsive design */
@media (max-width: 1200px) {
    .dashboard-container {
        gap: 40px;
    }
    
    .card {
        width: 320px;
    }
}

@media (max-width: 768px) {
    .dashboard-container {
        gap: 32px;
        padding: 0 20px;
    }
    
    .card {
        width: 300px;
        padding: 32px 24px;
    }
    
    h1 {
        font-size: 2.75rem;
        margin-bottom: 40px;
    }
    
    .header {
        padding: 16px 24px;
    }
    
    .main-content {
        padding: 40px 20px;
    }
    
    .card-icon {
        font-size: 3.5rem;
    }
    
    .count {
        font-size: 3.5rem;
    }
}

@media (max-width: 480px) {
    .card {
        width: 100%;
        max-width: 300px;
        margin: 0 auto;
    }
    
    h1 {
        font-size: 2.25rem;
    }
    
    h1 .emoji {
        font-size: 2.75rem;
        margin-right: 12px;
    }
    
    .count {
        font-size: 3rem;
    }
    
    .header h2 {
        font-size: 1.5rem;
    }
    
    .main-content {
        padding: 32px 16px;
    }
}

/* Accessibility improvements */
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
    
    .floating-element {
        animation: none;
    }
    
    h1 .emoji {
        animation: none;
    }
}

/* Focus styles for accessibility */
.hamburger:focus,
.dropdown a:focus,
.view-btn:focus {
    outline: 3px solid rgba(255, 255, 255, 0.8);
    outline-offset: 2px;
}
</style>
</head>
<body>

<div class="floating-elements">
    <div class="floating-element">
        <i class="fas fa-users"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-store"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-chart-line"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-shield-alt"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-cog"></i>
    </div>
    <div class="floating-element">
        <i class="fas fa-star"></i>
    </div>
</div>

<div class="header">
    <div class="hamburger" onclick="toggleDropdown()">
        <div></div>
        <div></div>
        <div></div>
    </div>
    <h2><i class="fas fa-shield-alt"></i> Admin Panel</h2>
</div>

<div class="dropdown" id="dropdownMenu">
    <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main-content">
    <h1><span class="emoji">👨‍💼</span>Admin Dashboard</h1>
    <div class="dashboard-container">
        <div class="card">
            <div class="stats-badge">Active</div>
            <div class="card-icon">
                <i class="fas fa-users"></i>
            </div>
            <h2>Customers</h2>
            <div class="count"><?= $customer_count ?></div>
            <a href="managecustomer.php" class="view-btn">
                <i class="fas fa-eye"></i> View Details
            </a>
        </div>

        <div class="card">
            <div class="stats-badge">Partners</div>
            <div class="card-icon">
                <i class="fas fa-store"></i>
            </div>
            <h2>Vendors</h2>
            <div class="count"><?= $vendor_count ?></div>
            <a href="managevendor.php" class="view-btn">
                <i class="fas fa-eye"></i> View Details
            </a>
        </div>
    </div>
</div>

<script>
function toggleDropdown() {
    const menu = document.getElementById('dropdownMenu');
    menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}
window.addEventListener('click', function(e) {
    const menu = document.getElementById('dropdownMenu');
    const hamburger = document.querySelector('.hamburger');
    if (!menu.contains(e.target) && !hamburger.contains(e.target)) {
        menu.style.display = 'none';
    }
});
</script>

</body>
</html>