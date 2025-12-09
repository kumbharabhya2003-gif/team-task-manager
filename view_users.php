<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$currentUser = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'customer';

// ✅ Manager can always view users
if ($role === 'manager') {
    $sql = "SELECT * FROM view_users";
    $result = $conn->query($sql);
} else {
    // ✅ For normal users, check if they have permission
    $perm_query = "SELECT can_view_member FROM view_users WHERE username = ?";
    $stmt = $conn->prepare($perm_query);
    $stmt->bind_param("s", $currentUser);
    $stmt->execute();
    $result_perm = $stmt->get_result();
    $user_perm = $result_perm->fetch_assoc();

    if (!$user_perm || $user_perm['can_view_member'] != 1) {
        header("Location: dashboard.php?msg=You don't have permission to view members");
        exit();
    }

    $sql = "SELECT * FROM view_users";
    $result = $conn->query($sql);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>View Users</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body { 
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #74ebd5 0%, #ACB6E5 100%);
      padding: 30px;
    }
    .container-card { 
      background: #fff; 
      padding: 25px; 
      border-radius: 20px; 
      box-shadow: 0 8px 24px rgba(0,0,0,0.15); 
    }
    h2 {
      font-weight: 600;
      color: #333;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .btn-dashboard {
      background: #ff7f27;
      color: #fff;
      border: none;
      font-weight: 500;
      border-radius: 8px;
      transition: 0.3s;
    }
    .btn-dashboard:hover {
      background: #e66a1c;
      color: #fff;
    }

    .user-card {
      background: linear-gradient(135deg, #ffffff, #f9fafc);
      border-radius: 16px;
      box-shadow: 0 6px 18px rgba(0,0,0,0.1);
      padding: 20px;
      transition: all 0.3s ease;
    }
    .user-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }
    .user-icon {
      background: #0d6efd;
      color: #fff;
      border-radius: 50%;
      width: 60px;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      box-shadow: 0 4px 10px rgba(13,110,253,0.4);
      margin-bottom: 10px;
    }
    .user-details h5 {
      font-weight: 600;
      color: #333;
      margin: 5px 0;
    }
    .user-details p {
      margin: 0;
      font-size: 14px;
      color: #555;
    }
    .user-password {
      background: #f1f3f5;
      border-radius: 6px;
      padding: 5px 10px;
      font-family: monospace;
      color: #444;
      font-size: 13px;
      margin-top: 5px;
    }
    .action-buttons {
      margin-top: 10px;
    }
    .btn-edit, .btn-delete {
      border: none;
      padding: 8px 12px;
      border-radius: 8px;
      font-weight: 500;
      transition: 0.3s;
    }
    .btn-edit {
      background: #198754;
      color: #fff;
    }
    .btn-edit:hover {
      background: #157347;
    }
    .btn-delete {
      background: #dc3545;
      color: #fff;
    }
    .btn-delete:hover {
      background: #bb2d3b;
    }
    .user-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 20px;
    }
    @media (max-width: 576px) {
      .user-card { text-align: center; }
      .user-icon { margin: 0 auto 10px; }
    }
  </style>
</head>
<body>

<div class="container container-card">
  <?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-info text-center">
    <?= htmlspecialchars($_GET['msg']) ?>
  </div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h2><i class="fa-solid fa-users"></i> User Management</h2>
    <a href="dashboard.php" class="btn btn-dashboard mt-2 mt-sm-0">🏠 Dashboard</a>
  </div>

  <div class="user-grid">
    <?php while ($row = $result->fetch_assoc()): ?>
      <div class="user-card">
        <div class="user-icon">
          <i class="fa-solid fa-user"></i>
        </div>
        <div class="user-details">
          <h5><?= htmlspecialchars($row['username']) ?></h5>
          <p><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($row['email']) ?></p>
          <div class="user-password"><?= htmlspecialchars($row['password']) ?></div>
        </div>
        <div class="action-buttons">
          <a href="edit_user.php?id=<?= $row['id'] ?>" class="btn btn-edit me-1">
            <i class="fas fa-edit"></i> Edit
          </a>
          <a href="delete_user.php?id=<?= $row['id'] ?>" 
             class="btn btn-delete" 
             onclick="return confirm('Are you sure you want to delete this user?');">
            <i class="fas fa-trash"></i> Delete
          </a>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

</body>
</html>
