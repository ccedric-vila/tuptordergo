<?php 
session_start(); 
include 'config/db.php';  

if ($_SERVER['REQUEST_METHOD'] === 'POST') {     
    $email = $_POST['email'];     
    $password = $_POST['password'];      
    
    $sql = "SELECT * FROM users WHERE email = ?";     
    $stmt = $conn->prepare($sql);     
    $stmt->bind_param("s", $email);     
    $stmt->execute();      
    
    $result = $stmt->get_result();     
    $user = $result->fetch_assoc();      
    
    if ($user) {         
        if ($user['status'] !== 'active') {             
            $error = "Your account is inactive.";         
        } elseif (password_verify($password, $user['password'])) {             
            $_SESSION['user_id'] = $user['id'];             
            $_SESSION['fullname'] = $user['fullname'];             
            $_SESSION['role'] = $user['role'];              
            
            // Redirect based on role             
            if ($user['role'] === 'customer') {                 
                header("Location: customer/dashboard.php");                 
                exit;             
            } elseif ($user['role'] === 'vendor') {                 
                header("Location: vendor/dashboard.php");                 
                exit;             
            } elseif ($user['role'] === 'admin') {                 
                header("Location: admin/dashboard.php");                 
                exit;             
            } else {                 
                $error = "Unknown user role.";             
            }         
        } else {             
            $error = "Invalid email or password.";         
        }     
    } else {         
        $error = "Invalid email or password.";     
    }      
    
    $stmt->close();     
    $conn->close(); 
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login - TUPT OrderGo</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #ff7f50 0%, #ff6347 25%, #e67e22 50%, #d35400 75%, #c0392b 100%);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      margin: 0;
      position: relative;
      overflow: hidden;
    }

    body::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: 
        radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
      animation: float 6s ease-in-out infinite;
    }

    .floating-food {
      position: absolute;
      font-size: 20px;
      opacity: 0.6;
      pointer-events: none;
      z-index: 1;
    }

    .floating-food:nth-child(1) {
      top: 10%;
      left: 15%;
      animation: floatFood 8s ease-in-out infinite;
    }

    .floating-food:nth-child(2) {
      top: 20%;
      right: 20%;
      animation: floatFood 10s ease-in-out infinite reverse;
    }

    .floating-food:nth-child(3) {
      top: 70%;
      left: 10%;
      animation: floatFood 12s ease-in-out infinite;
    }

    .floating-food:nth-child(4) {
      top: 80%;
      right: 15%;
      animation: floatFood 9s ease-in-out infinite reverse;
    }

    .floating-food:nth-child(5) {
      top: 40%;
      left: 5%;
      animation: floatFood 11s ease-in-out infinite;
    }

    .floating-food:nth-child(6) {
      top: 60%;
      right: 8%;
      animation: floatFood 7s ease-in-out infinite reverse;
    }

    .floating-food:nth-child(7) {
      top: 15%;
      left: 85%;
      animation: floatFood 13s ease-in-out infinite;
    }

    .floating-food:nth-child(8) {
      top: 85%;
      left: 80%;
      animation: floatFood 10s ease-in-out infinite reverse;
    }

    .floating-food:nth-child(9) {
      top: 30%;
      right: 5%;
      animation: floatFood 9s ease-in-out infinite;
    }

    .floating-food:nth-child(10) {
      top: 50%;
      left: 2%;
      animation: floatFood 14s ease-in-out infinite reverse;
    }

    @keyframes floatFood {
      0%, 100% { 
        transform: translateY(0px) translateX(0px) rotate(0deg);
        opacity: 0.4;
      }
      25% { 
        transform: translateY(-20px) translateX(10px) rotate(5deg);
        opacity: 0.7;
      }
      50% { 
        transform: translateY(-40px) translateX(-5px) rotate(-3deg);
        opacity: 0.6;
      }
      75% { 
        transform: translateY(-15px) translateX(15px) rotate(8deg);
        opacity: 0.5;
      }
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px) rotate(0deg); }
      50% { transform: translateY(-20px) rotate(1deg); }
    }

    .login-container {
      position: relative;
      z-index: 10;
    }

    .login-box {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      padding: 45px 40px;
      border-radius: 25px;
      box-shadow: 
        0 20px 40px rgba(0, 0, 0, 0.1),
        0 10px 20px rgba(0, 0, 0, 0.05),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
      width: 400px;
      text-align: center;
      border: 1px solid rgba(255, 255, 255, 0.2);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .login-box:hover {
      transform: translateY(-5px);
      box-shadow: 
        0 25px 50px rgba(0, 0, 0, 0.15),
        0 15px 30px rgba(0, 0, 0, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }

    .brand-header {
      margin-bottom: 35px;
    }

    .emojis {
      font-size: 32px;
      margin-bottom: 15px;
      animation: bounce 2s ease-in-out infinite;
    }

    @keyframes bounce {
      0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
      40% { transform: translateY(-5px); }
      60% { transform: translateY(-3px); }
    }

    .login-box h2 {
      margin: 0 0 10px 0;
      color: #d35400;
      font-size: 28px;
      font-weight: 700;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .subtitle {
      color: #7f8c8d;
      font-size: 14px;
      margin-bottom: 30px;
      font-weight: 400;
    }

    .form-group {
      position: relative;
      margin-bottom: 25px;
      text-align: left;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #2c3e50;
      font-size: 14px;
      transition: color 0.3s ease;
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper i {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #e67e22;
      font-size: 16px;
      transition: color 0.3s ease;
    }

    .login-box input[type="email"],
    .login-box input[type="password"] {
      width: 100%;
      padding: 15px 15px 15px 45px;
      border: 2px solid #ecf0f1;
      border-radius: 15px;
      font-size: 16px;
      background: rgba(255, 255, 255, 0.9);
      transition: all 0.3s ease;
      outline: none;
    }

    .login-box input[type="email"]:focus,
    .login-box input[type="password"]:focus {
      border-color: #e67e22;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
      transform: translateY(-2px);
    }

    .login-box input[type="email"]:focus + i,
    .login-box input[type="password"]:focus + i {
      color: #d35400;
    }

    .login-box button {
      width: 100%;
      padding: 16px;
      background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
      color: #fff;
      border: none;
      border-radius: 15px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(230, 126, 34, 0.3);
      position: relative;
      overflow: hidden;
    }

    .login-box button::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s ease;
    }

    .login-box button:hover {
      background: linear-gradient(135deg, #d35400 0%, #c0392b 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(230, 126, 34, 0.4);
    }

    .login-box button:hover::before {
      left: 100%;
    }

    .login-box button:active {
      transform: translateY(0);
    }

    .register-link {
      margin-top: 25px;
      padding-top: 25px;
      border-top: 1px solid #ecf0f1;
    }

    .register-link p {
      color: #7f8c8d;
      font-size: 14px;
      margin: 0;
    }

    .register-link a {
      color: #e67e22;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      position: relative;
    }

    .register-link a::after {
      content: '';
      position: absolute;
      width: 0;
      height: 2px;
      bottom: -2px;
      left: 0;
      background: #e67e22;
      transition: width 0.3s ease;
    }

    .register-link a:hover {
      color: #d35400;
    }

    .register-link a:hover::after {
      width: 100%;
    }

    .error {
      background: linear-gradient(135deg, #e74c3c, #c0392b);
      color: white;
      padding: 12px 20px;
      border-radius: 12px;
      margin-bottom: 20px;
      font-size: 14px;
      font-weight: 500;
      box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
      border-left: 4px solid #c0392b;
      animation: shake 0.5s ease-in-out;
    }

    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-5px); }
      75% { transform: translateX(5px); }
    }

    /* Responsive Design */
    @media (max-width: 480px) {
      .login-box {
        width: 90%;
        margin: 20px;
        padding: 35px 25px;
      }

      .login-box h2 {
        font-size: 24px;
      }

      .emojis {
        font-size: 28px;
      }
    }

    /* Loading animation for button */
    .login-box button.loading {
      pointer-events: none;
      opacity: 0.8;
    }

    .login-box button.loading::after {
      content: '';
      position: absolute;
      width: 20px;
      height: 20px;
      top: 50%;
      left: 50%;
      margin-left: -10px;
      margin-top: -10px;
      border: 2px solid transparent;
      border-top: 2px solid #fff;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>
<body>
  <!-- Floating Food Emojis -->
  <div class="floating-food">🍕</div>
  <div class="floating-food">🍔</div>
  <div class="floating-food">🌮</div>
  <div class="floating-food">🍜</div>
  <div class="floating-food">🥪</div>
  <div class="floating-food">🍱</div>
  <div class="floating-food">🥗</div>
  <div class="floating-food">🍟</div>
  <div class="floating-food">🥤</div>
  <div class="floating-food">🍰</div>

  <div class="login-container">
    <div class="login-box">
      <div class="brand-header">
        <div class="emojis">🍛 🥤 🍽️</div>
        <h2>TUPT OrderGo</h2>
        <p class="subtitle">Welcome back! Please sign in to your account</p>
      </div>

      <?php if (isset($error)) echo "<div class='error'><i class='fas fa-exclamation-triangle'></i> $error</div>"; ?>

      <form method="POST" action="login.php" id="loginForm">
        <div class="form-group">
          <label for="email">Email Address</label>
          <div class="input-wrapper">
            <input type="email" name="email" id="email" placeholder="Enter your email address" required>
            <i class="fas fa-envelope"></i>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-wrapper">
            <input type="password" name="password" id="password" placeholder="Enter your password" required>
            <i class="fas fa-lock"></i>
          </div>
        </div>

        <button type="submit" id="loginBtn">
          <i class="fas fa-sign-in-alt"></i> Sign In
        </button>
      </form>

      <div class="register-link">
        <p>Don't have an account? <a href="register.php">Create one here</a></p>
      </div>
    </div>
  </div>

  <script>
    // Add loading state to button on form submission
    document.getElementById('loginForm').addEventListener('submit', function() {
      const btn = document.getElementById('loginBtn');
      btn.classList.add('loading');
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
    });

    // Add focus effects to inputs
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
      input.addEventListener('focus', function() {
        this.parentNode.parentNode.querySelector('label').style.color = '#e67e22';
      });
      
      input.addEventListener('blur', function() {
        if (!this.value) {
          this.parentNode.parentNode.querySelector('label').style.color = '#2c3e50';
        }
      });
    });
  </script>
</body>
</html>