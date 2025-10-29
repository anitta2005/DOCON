<?php
session_start();
$conn = new mysqli("localhost", "root", "", "docon");
$msg = '';

if ($conn->connect_errno) {
    die("Database connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['username']);
    $password = $_POST['password'];

    // ---------- 1️⃣ Check if Admin ----------
    $ADMIN_EMAIL = 'admin123@gmail.com';
    $ADMIN_PASS  = 'admin123';
    if ($login_input === $ADMIN_EMAIL && $password === $ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $ADMIN_EMAIL;
        header("Location: admin/home.php");
        exit;
    }

    // ---------- 2️⃣ Check if Doctor ----------
    $stmt = $conn->prepare("SELECT doctor_id, doctor_name, email, password FROM doctors WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $login_input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($doctor = $result->fetch_assoc()) {
        if (password_verify($password, $doctor['password'])) {
            $_SESSION['doctor_logged_in'] = true;
            $_SESSION['doctor_id'] = $doctor['doctor_id'];
            $_SESSION['doctor_name'] = $doctor['doctor_name'];
            $_SESSION['doctor_email'] = $doctor['email'];
            header("Location: doctor/doctor_dashboard.php");
            exit;
        } else {
            $msg = "❌ Invalid password for Doctor!";
        }
    }

    // ---------- 3️⃣ Check if User ----------
    $stmt = $conn->prepare("SELECT id, full_name, username, email, password FROM users WHERE username=? OR email=? LIMIT 1");
    $stmt->bind_param("ss", $login_input, $login_input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            header("Location: home.php");
            exit;
        } else {
            $msg = "❌ Invalid password for User!";
        }
    }

    // ---------- 4️⃣ If no match found ----------
    if (empty($msg)) {
        $msg = "❌ No matching account found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Universal Login</title>
  <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
  <header>
    <nav>
      <span class="logo-container">
        <img src="assets/onittede hospital.png" alt="Logo" class="logo-img">
        <div class="logo">Hope Well Hospital</div>
      </span>
    </nav>
  </header>

  <div class="login-container">
    <h2>Login Portal</h2>
    <?php if($msg): ?>
      <div class="msg error"><?= $msg ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="text" name="username" placeholder="Email or Username" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit" class="login-btn">Login</button>
    </form>

    <button onclick="window.location.href='index.html'" class="back-btn">⬅ Back</button>
  </div>

  <footer><p>&copy; 2025 Hope Well Hospital</p></footer>
</body>
</html>
