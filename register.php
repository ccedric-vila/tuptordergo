<?php
include 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $fullname, $email, $password);

    if ($stmt->execute()) {
        // Redirect to login.php after successful registration
        header("Location: login.php?success=1");
        exit;
    } else {
        $error = "❌ Error: " . $stmt->error;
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
  <title>Register - TUPT OrderGo</title>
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

    @keyframes float {
      0%, 100% { transform: translateY(0px) rotate(0deg); }
      50% { transform: translateY(-20px) rotate(1deg); }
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

    .register-container {
      position: relative;
      z-index: 10;
    }

    .register-box {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      padding: 45px 40px;
      border-radius: 25px;
      box-shadow: 
        0 20px 40px rgba(0, 0, 0, 0.1),
        0 10px 20px rgba(0, 0, 0, 0.05),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
      width: 420px;
      text-align: center;
      border: 1px solid rgba(255, 255, 255, 0.2);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .register-box:hover {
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

    .register-box h2 {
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

    .register-box input[type="text"],
    .register-box input[type="email"],
    .register-box input[type="password"] {
      width: 100%;
      padding: 15px 15px 15px 45px;
      border: 2px solid #ecf0f1;
      border-radius: 15px;
      font-size: 16px;
      background: rgba(255, 255, 255, 0.9);
      transition: all 0.3s ease;
      outline: none;
    }

    .register-box input[type="text"]:focus,
    .register-box input[type="email"]:focus,
    .register-box input[type="password"]:focus {
      border-color: #e67e22;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
      transform: translateY(-2px);
    }

    .register-box input[type="text"]:focus + i,
    .register-box input[type="email"]:focus + i,
    .register-box input[type="password"]:focus + i {
      color: #d35400;
    }

    .register-box button {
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
      margin-top: 10px;
    }

    .register-box button::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s ease;
    }

    .register-box button:hover {
      background: linear-gradient(135deg, #d35400 0%, #c0392b 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(230, 126, 34, 0.4);
    }

    .register-box button:hover::before {
      left: 100%;
    }

    .register-box button:active {
      transform: translateY(0);
    }

    .login-link {
      margin-top: 25px;
      padding-top: 25px;
      border-top: 1px solid #ecf0f1;
    }

    .login-link p {
      color: #7f8c8d;
      font-size: 14px;
      margin: 0;
    }

    .login-link a {
      color: #e67e22;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      position: relative;
    }

    .login-link a::after {
      content: '';
      position: absolute;
      width: 0;
      height: 2px;
      bottom: -2px;
      left: 0;
      background: #e67e22;
      transition: width 0.3s ease;
    }

    .login-link a:hover {
      color: #d35400;
    }

    .login-link a:hover::after {
      width: 100%;
    }

    .message.error {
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

    .message.success {
      background: linear-gradient(135deg, #27ae60, #229954);
      color: white;
      padding: 12px 20px;
      border-radius: 12px;
      margin-bottom: 20px;
      font-size: 14px;
      font-weight: 500;
      box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
      border-left: 4px solid #229954;
      animation: slideDown 0.5s ease-in-out;
    }

    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-5px); }
      75% { transform: translateX(5px); }
    }

    @keyframes slideDown {
      0% { transform: translateY(-20px); opacity: 0; }
      100% { transform: translateY(0); opacity: 1; }
    }

    /* Password strength indicator */
    .password-strength {
      margin-top: 5px;
      font-size: 12px;
      color: #7f8c8d;
    }

    .strength-bar {
      height: 3px;
      background: #ecf0f1;
      border-radius: 2px;
      margin-top: 5px;
      overflow: hidden;
    }

    .strength-fill {
      height: 100%;
      width: 0%;
      transition: all 0.3s ease;
      border-radius: 2px;
    }

    .strength-weak .strength-fill { width: 33%; background: #e74c3c; }
    .strength-medium .strength-fill { width: 66%; background: #f39c12; }
    .strength-strong .strength-fill { width: 100%; background: #27ae60; }

    /* Responsive Design */
    @media (max-width: 480px) {
      .register-box {
        width: 90%;
        margin: 20px;
        padding: 35px 25px;
      }

      .register-box h2 {
        font-size: 24px;
      }

      .emojis {
        font-size: 28px;
      }
    }

    /* Loading animation for button */
    .register-box button.loading {
      pointer-events: none;
      opacity: 0.8;
    }

    .register-box button.loading::after {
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

  <div class="register-container">
    <div class="register-box">
      <div class="brand-header">
        <div class="emojis">🍛 🥤 🍽️</div>
        <h2>TUPT OrderGo</h2>
        <p class="subtitle">Create your account to start ordering</p>
      </div>

      <?php if (isset($error)) echo "<div class='message error'><i class='fas fa-exclamation-triangle'></i> $error</div>"; ?>

      <form method="POST" action="register.php" id="registerForm">
        <div class="form-group">
          <label for="fullname">Full Name</label>
          <div class="input-wrapper">
            <input type="text" name="fullname" id="fullname" placeholder="Enter your full name" required>
            <i class="fas fa-user"></i>
          </div>
        </div>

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
            <input type="password" name="password" id="password" placeholder="Create a strong password" required>
            <i class="fas fa-lock"></i>
          </div>
          <div class="password-strength">
            <div class="strength-text">Password strength: <span id="strengthText">Enter password</span></div>
            <div class="strength-bar">
              <div class="strength-fill" id="strengthFill"></div>
            </div>
          </div>
        </div>

        <button type="submit" id="registerBtn">
          <i class="fas fa-user-plus"></i> Create Account
        </button>
      </form>

      <div class="login-link">
        <p>Already have an account? <a href="login.php">Sign in here</a></p>
      </div>
    </div>
  </div>

  <script>
    // Add loading state to button on form submission
    document.getElementById('registerForm').addEventListener('submit', function() {
      const btn = document.getElementById('registerBtn');
      btn.classList.add('loading');
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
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

    // Password strength checker
    const passwordInput = document.getElementById('password');
    const strengthText = document.getElementById('strengthText');
    const strengthFill = document.getElementById('strengthFill');
    const strengthBar = strengthFill.parentNode;

    passwordInput.addEventListener('input', function() {
      const password = this.value;
      const strength = checkPasswordStrength(password);
      
      // Remove all strength classes
      strengthBar.classList.remove('strength-weak', 'strength-medium', 'strength-strong');
      
      if (password.length === 0) {
        strengthText.textContent = 'Enter password';
        return;
      }
      
      if (strength.score < 3) {
        strengthBar.classList.add('strength-weak');
        strengthText.textContent = 'Weak';
      } else if (strength.score < 5) {
        strengthBar.classList.add('strength-medium');
        strengthText.textContent = 'Medium';
      } else {
        strengthBar.classList.add('strength-strong');
        strengthText.textContent = 'Strong';
      }
    });

    function checkPasswordStrength(password) {
      let score = 0;
      
      // Length check
      if (password.length >= 8) score++;
      if (password.length >= 12) score++;
      
      // Character variety checks
      if (/[a-z]/.test(password)) score++;
      if (/[A-Z]/.test(password)) score++;
      if (/[0-9]/.test(password)) score++;
      if (/[^A-Za-z0-9]/.test(password)) score++;
      
      return { score };
    }
  </script>
</body>
</html>