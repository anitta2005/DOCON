<?php
// ---------------- CONFIG ----------------
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("Database connection failed: " . $conn->connect_error);
}

/* 1) Ensure table exists (first-time setup) */
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

/* 2) Auto-migrate: add missing columns used by the form */
function ensureColumn($conn, $table, $column, $definition) {
    $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN $column $definition");
    }
}
ensureColumn($conn, 'users', 'full_name', "VARCHAR(100) NOT NULL");
ensureColumn($conn, 'users', 'phone',     "VARCHAR(20) NOT NULL");
ensureColumn($conn, 'users', 'address',   "TEXT NOT NULL");

/* 3) Handle registration */
$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $email === '' || $phone === '' || $address === '' || $username === '' || $password === '' || $confirm === '') {
        $msg = "❌ All fields are required.";
    } elseif ($password !== $confirm) {
        $msg = "❌ Passwords do not match!";
    } else {
        // Duplicate checks
        $check = $conn->prepare("SELECT 1 FROM users WHERE username=? OR email=?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $msg = "❌ Username or Email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, address, username, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $full_name, $email, $phone, $address, $username, $hashed);
            if ($stmt->execute()) {
                $msg = "✅ Registration successful! You can now <a href='login.php'>Login</a>";
            } else {
                $msg = "❌ Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Register - Hope Well Hospital</title>
  <!-- Link external CSS -->
  <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
  <header>
    <nav>
      <span class="logo-container">
        <img src="assets/onittede hospital.png" alt="Logo" class="logo-img" />
        <div class="logo">Hope Well Hospital</div>
      </span>
    </nav>
  </header>

  <div class="register-container">
    <h2>Register</h2>
    <?php if($msg): ?>
      <div class="msg <?= strpos($msg,'✅')!==false ? 'success' : 'error' ?>"><?= $msg ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="text" name="full_name" placeholder="Full Name" required />
      <input type="email" name="email" placeholder="Email" required />
      <input type="text" name="phone" placeholder="Phone Number" required />
      <input type="text" name="address" placeholder="Address" required />
      <input type="text" name="username" placeholder="Username" required />
      <input type="password" name="password" placeholder="Password" required />
      <input type="password" name="confirm_password" placeholder="Confirm Password" required />
      <button type="submit" class="register-btn">Register</button>
    </form>
    <button onclick="window.location.href='index.html'" class="back-btn">⬅ Back</button>
  </div>

  <footer>
    <p>&copy; 2025 Hope Well Hospital. All rights reserved.</p>
  </footer>
</body>
</html>
