<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header('Location: ../login.php');
    exit;
}

$fullname = $_SESSION['fullname'] ?? 'Vendor';
$vendor_id = $_SESSION['user_id'];

// Insert new announcement and generate customer notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['title']) && !empty($_POST['content'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    // Insert into announcements table
    $stmt = $conn->prepare("INSERT INTO announcements (vendor_id, title, message, date_posted) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iss", $vendor_id, $title, $content);
    $stmt->execute();
    $stmt->close();

    // Fetch all customers
    $customer_result = $conn->query("SELECT id FROM users WHERE role = 'customer'");
    if ($customer_result && $customer_result->num_rows > 0) {
        $notif_stmt = $conn->prepare("INSERT INTO notifications (customer_id, vendor_id, message, created_at) VALUES (?, ?, ?, NOW())");
        while ($row = $customer_result->fetch_assoc()) {
            $customer_id = $row['id'];
            $notif_msg = "$title - $content";
            $notif_stmt->bind_param("iis", $customer_id, $vendor_id, $notif_msg);
            $notif_stmt->execute();
        }
        $notif_stmt->close();
    }
}

// Fetch announcements for this vendor
$stmt = $conn->prepare("SELECT * FROM announcements WHERE vendor_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$result = $stmt->get_result();
$announcements = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Announcements - TUPT OrderGo</title>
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
      min-height: 100vh;
      padding: 20px;
      position: relative;
    }

    body::before {
      content: '';
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: 
        radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
      animation: float 6s ease-in-out infinite;
      z-index: 1;
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px) rotate(0deg); }
      50% { transform: translateY(-20px) rotate(1deg); }
    }

    .container {
      max-width: 1000px;
      margin: auto;
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 25px;
      padding: 40px;
      box-shadow: 
        0 20px 40px rgba(0, 0, 0, 0.1),
        0 10px 20px rgba(0, 0, 0, 0.05),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
      border: 1px solid rgba(255, 255, 255, 0.2);
      position: relative;
      z-index: 10;
    }

    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 40px;
      padding-bottom: 20px;
      border-bottom: 2px solid #ecf0f1;
    }

    .header h1 {
      color: #d35400;
      font-size: 32px;
      font-weight: 700;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
      color: #fff;
      text-decoration: none;
      border-radius: 15px;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(230, 126, 34, 0.3);
    }

    .back-btn:hover {
      background: linear-gradient(135deg, #d35400 0%, #c0392b 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(230, 126, 34, 0.4);
    }

    .announcement-form {
      background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
      border-radius: 20px;
      padding: 30px;
      margin-bottom: 40px;
      border: 1px solid #ecf0f1;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .announcement-form h2 {
      color: #d35400;
      margin-bottom: 25px;
      font-size: 24px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #2c3e50;
    }

    .form-control {
      width: 100%;
      padding: 15px;
      border: 2px solid #ecf0f1;
      border-radius: 15px;
      font-size: 16px;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: #e67e22;
      box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
      outline: none;
    }

    textarea.form-control {
      min-height: 150px;
      resize: vertical;
    }

    .submit-btn {
      padding: 15px 30px;
      background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
      color: #fff;
      border: none;
      border-radius: 15px;
      cursor: pointer;
      font-size: 16px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 0 auto;
    }

    .submit-btn:hover {
      background: linear-gradient(135deg, #229954 0%, #1e8449 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
    }

    .announcements-list {
      background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
      border-radius: 20px;
      padding: 30px;
      border: 1px solid #ecf0f1;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .announcements-list h2 {
      color: #d35400;
      margin-bottom: 25px;
      font-size: 24px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .table-container {
      overflow-x: auto;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border-radius: 15px;
      overflow: hidden;
    }

    th, td {
      padding: 18px 15px;
      text-align: left;
      font-size: 14px;
      border-bottom: 1px solid #ecf0f1;
    }

    th {
      background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
      color: #fff;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-size: 13px;
    }

    tr:hover {
      background: rgba(230, 126, 34, 0.05);
    }

    .announcement-title {
      font-weight: 600;
      color: #2c3e50;
    }

    .announcement-content {
      color: #7f8c8d;
      line-height: 1.6;
    }

    .announcement-date {
      color: #95a5a6;
      font-size: 13px;
      white-space: nowrap;
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #7f8c8d;
    }

    .empty-state i {
      font-size: 64px;
      margin-bottom: 20px;
      opacity: 0.5;
    }

    .empty-state h4 {
      font-size: 24px;
      margin-bottom: 10px;
    }

    .empty-state p {
      font-size: 16px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .container {
        padding: 20px;
      }

      .header {
        flex-direction: column;
        gap: 20px;
        text-align: center;
      }

      .header h1 {
        font-size: 24px;
      }

      .announcement-form, .announcements-list {
        padding: 20px;
      }

      table, thead, tbody, th, td, tr {
        display: block;
      }

      th {
        position: absolute;
        top: -9999px;
        left: -9999px;
      }

      tr {
        margin-bottom: 15px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      }

      td {
        border: none;
        position: relative;
        padding-left: 50%;
        text-align: right;
      }

      td::before {
        content: attr(data-label);
        position: absolute;
        left: 15px;
        font-weight: 600;
        color: #d35400;
        text-align: left;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1><i class="fas fa-bullhorn"></i> Manage Announcements</h1>
      <a href="dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
      </a>
    </div>

    <div class="announcement-form">
      <h2><i class="fas fa-plus-circle"></i> Create New Announcement</h2>
      <form method="post">
        <div class="form-group">
          <label for="title">Announcement Title</label>
          <input type="text" id="title" name="title" class="form-control" placeholder="Enter announcement title" required>
        </div>
        <div class="form-group">
          <label for="content">Announcement Content</label>
          <textarea id="content" name="content" class="form-control" placeholder="Write your announcement here..." required></textarea>
        </div>
        <button type="submit" class="submit-btn">
          <i class="fas fa-paper-plane"></i> Post Announcement
        </button>
      </form>
    </div>

    <div class="announcements-list">
      <h2><i class="fas fa-list"></i> Your Announcements</h2>
      
      <?php if (count($announcements) > 0): ?>
        <div class="table-container">
          <table>
            <thead>
              <tr>
                <th>Title</th>
                <th>Content</th>
                <th>Date Posted</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($announcements as $announcement): ?>
                <tr>
                  <td data-label="Title">
                    <div class="announcement-title"><?= htmlspecialchars($announcement['title']) ?></div>
                  </td>
                  <td data-label="Content">
                    <div class="announcement-content"><?= nl2br(htmlspecialchars($announcement['message'])) ?></div>
                  </td>
                  <td data-label="Date Posted">
                    <div class="announcement-date"><?= date('M j, Y g:i A', strtotime($announcement['date_posted'])) ?></div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-bullhorn"></i>
          <h4>No Announcements Yet</h4>
          <p>You haven't posted any announcements yet.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    // Add loading state to submit button
    document.querySelector('form').addEventListener('submit', function() {
      const submitBtn = this.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...';
        submitBtn.disabled = true;
      }
    });
  </script>
</body>
</html>