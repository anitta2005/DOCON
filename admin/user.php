<?php
session_start();

// ✅ Only allow logged-in admins
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// ---------------- CONFIG ----------------
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("Database connection failed: " . $conn->connect_error);
}

// ---------------- HANDLE DELETE ----------------
if (isset($_GET['delete_user'])) {
    $id = intval($_GET['delete_user']);
    $conn->query("DELETE FROM users WHERE id = $id");
    header("Location: user.php");
    exit;
}

// ---------------- FETCH USERS ----------------
$query = "SELECT id, full_name, email, phone, address, username, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin - Registered Users</title>
  <link rel="stylesheet" href="css/user.css">
</head>
<body>
<header>
  <h1>Admin - Registered Users</h1>
  <a href="home.php" class="back-btn">⬅ Back</a>
</header>

<div class="container">
  <h2>Users List</h2>
  <table>
    <tr>
      <th>ID</th>
      <th>Full Name</th>
      <th>Email</th>
      <th>Phone</th>
      <th>Address</th>
      <th>Username</th>
      <th>Registered At</th>
      <th>Action</th>
    </tr>
    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['full_name']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td><?= htmlspecialchars($row['address']) ?></td>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= $row['created_at'] ?></td>
          <td>
            <a href="?delete_user=<?= $row['id'] ?>" 
               class="btn btn-danger"
               onclick="return confirm('Are you sure you want to delete this user?');">
               Delete
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="8">No users found</td></tr>
    <?php endif; ?>
  </table>
</div>
</body>
</html>
