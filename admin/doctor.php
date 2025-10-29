<?php
session_start();

// ✅ Only allow logged-in admins
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: alogin.php"); // adjust path if needed
    exit;
}

include 'db_connect.php'; // Database connection

// =========================
// Handle Add Department
// =========================
if (isset($_POST['add_department'])) {
    $dept_name = trim($_POST['department_name']);
    if (!empty($dept_name)) {
        $stmt = $conn->prepare("INSERT INTO departments (department_name) VALUES (?)");
        $stmt->bind_param("s", $dept_name);
        $stmt->execute();
        $stmt->close();
    }
}

// =========================
// Handle Delete Department
// =========================
if (isset($_GET['delete_department'])) {
    $dept_id = intval($_GET['delete_department']);
    $conn->query("DELETE FROM departments WHERE department_id = $dept_id");
}

// =========================
// Handle Add Doctor
// =========================
if (isset($_POST['add_doctor'])) {
    $name = trim($_POST['doctor_name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $specialization = trim($_POST['specialization']);
    $qualification = trim($_POST['qualification']);
    $experience = trim($_POST['experience']);
    $bio = trim($_POST['bio']);
    $department_id = intval($_POST['department_id']);

    $stmt = $conn->prepare("INSERT INTO doctors 
        (doctor_name, email, password, specialization, qualification, experience, bio, department_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssi", $name, $email, $password, $specialization, $qualification, $experience, $bio, $department_id);
    $stmt->execute();
    $stmt->close();
}

// =========================
// Handle Delete Doctor
// =========================
if (isset($_GET['delete_doctor'])) {
    $doctor_id = intval($_GET['delete_doctor']);
    $conn->query("DELETE FROM doctors WHERE doctor_id = $doctor_id");
}

// =========================
// Handle Update Doctor
// =========================
if (isset($_POST['update_doctor'])) {
    $doctor_id = intval($_POST['doctor_id']);
    $name = trim($_POST['doctor_name']);
    $email = trim($_POST['email']);
    $specialization = trim($_POST['specialization']);
    $qualification = trim($_POST['qualification']);
    $experience = trim($_POST['experience']);
    $bio = trim($_POST['bio']);
    $department_id = intval($_POST['department_id']);

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "UPDATE doctors 
                SET doctor_name=?, email=?, password=?, specialization=?, qualification=?, experience=?, bio=?, department_id=? 
                WHERE doctor_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssii", $name, $email, $password, $specialization, $qualification, $experience, $bio, $department_id, $doctor_id);
    } else {
        $sql = "UPDATE doctors 
                SET doctor_name=?, email=?, specialization=?, qualification=?, experience=?, bio=?, department_id=? 
                WHERE doctor_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssii", $name, $email, $specialization, $qualification, $experience, $bio, $department_id, $doctor_id);
    }

    $stmt->execute();
    $stmt->close();

    header("Location: doctor.php");
    exit;
}

// =========================
// Fetch Data
// =========================
$departments = $conn->query("SELECT * FROM departments ORDER BY department_name");
$doctors = $conn->query("SELECT doc.*, dept.department_name 
                         FROM doctors doc 
                         JOIN departments dept ON doc.department_id = dept.department_id
                         ORDER BY dept.department_name, doc.doctor_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin - Manage Doctors</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f6f9;
      margin: 0;
      padding: 0;
    }
    header {
      background: linear-gradient(135deg, #2c5aa0, #1e3a5f);
      color: white;
      padding: 1rem 2rem;
      font-size: 1.2rem;
      font-weight: bold;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .back-btn {
      background: #f39c12;
      padding: 6px 12px;
      border-radius: 6px;
      color: white;
      font-size: 14px;
      text-decoration: none;
      font-weight: normal;
    }
    .back-btn:hover {
      background: #d35400;
    }
    .container {
      max-width: 1100px;
      margin: 30px auto;
      padding: 20px;
    }
    .card {
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    h2 {
      margin-top: 0;
      color: #2c3e50;
    }
    input, textarea, select {
      width: 100%;
      padding: 8px;
      margin: 6px 0 12px;
      border: 1px solid #ccc;
      border-radius: 6px;
    }
    .btn {
      padding: 6px 12px;
      background: #3498db;
      border: none;
      color: white;
      border-radius: 6px;
      cursor: pointer;
      font-size: 14px;
    }
    .btn:hover {
      background: #2980b9;
    }
    .btn-danger {
      background: #e74c3c;
    }
    .btn-danger:hover {
      background: #c0392b;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }
    th, td {
      border: 1px solid #ddd;
      padding: 10px;
      text-align: left;
    }
    th {
      background: #3498db;
      color: #fff;
    }
  </style>
</head>
<body>
<header>
  <span>Admin - Manage Doctors & Departments</span>
  <a href="home.php" class="back-btn">⬅ Back</a>
</header>
<div class="container">

  <!-- Add Department -->
  <div class="card">
    <h2>Add Department</h2>
    <form method="POST">
      <label>Department Name</label>
      <input type="text" name="department_name" required>
      <button type="submit" name="add_department" class="btn">Add Department</button>
    </form>
    <h3>Departments List</h3>
    <table>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Action</th>
      </tr>
      <?php
      $dept_list = $conn->query("SELECT * FROM departments");
      while ($dept = $dept_list->fetch_assoc()): ?>
        <tr>
          <td><?= $dept['department_id'] ?></td>
          <td><?= htmlspecialchars($dept['department_name']) ?></td>
          <td>
            <a href="?delete_department=<?= $dept['department_id'] ?>" 
               class="btn btn-danger" 
               onclick="return confirm('Delete this department?')">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </table>
  </div>

  <!-- Add / Edit Doctor -->
  <div class="card">
    <h2><?= isset($_GET['edit_doctor']) ? "Edit Doctor" : "Add Doctor" ?></h2>
    <?php
    if (isset($_GET['edit_doctor'])) {
        $edit_id = intval($_GET['edit_doctor']);
        $edit_doc = $conn->query("SELECT * FROM doctors WHERE doctor_id=$edit_id")->fetch_assoc();
    }
    ?>
    <form method="POST">
      <?php if (isset($_GET['edit_doctor'])): ?>
        <input type="hidden" name="doctor_id" value="<?= $edit_doc['doctor_id'] ?>">
      <?php endif; ?>

      <label>Doctor Name</label>
      <input type="text" name="doctor_name" required value="<?= $edit_doc['doctor_name'] ?? '' ?>">

      <label>Email</label>
      <input type="email" name="email" required value="<?= $edit_doc['email'] ?? '' ?>">

      <label>Password <?= isset($_GET['edit_doctor']) ? '(leave blank to keep current)' : '' ?></label>
      <input type="password" name="password" <?= isset($_GET['edit_doctor']) ? '' : 'required' ?>>

      <label>Specialization</label>
      <input type="text" name="specialization" required value="<?= $edit_doc['specialization'] ?? '' ?>">

      <label>Qualification</label>
      <input type="text" name="qualification" required value="<?= $edit_doc['qualification'] ?? '' ?>">

      <label>Experience</label>
      <input type="text" name="experience" required value="<?= $edit_doc['experience'] ?? '' ?>">

      <label>Bio</label>
      <textarea name="bio" rows="3" required><?= $edit_doc['bio'] ?? '' ?></textarea>

      <label>Department</label>
      <select name="department_id" required>
        <option value="">Select Department</option>
        <?php
        $dept_options = $conn->query("SELECT * FROM departments");
        while ($dept = $dept_options->fetch_assoc()): ?>
          <option value="<?= $dept['department_id'] ?>" 
            <?= (isset($edit_doc['department_id']) && $edit_doc['department_id'] == $dept['department_id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($dept['department_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>

      <?php if (isset($_GET['edit_doctor'])): ?>
        <button type="submit" name="update_doctor" class="btn">Update Doctor</button>
      <?php else: ?>
        <button type="submit" name="add_doctor" class="btn">Add Doctor</button>
      <?php endif; ?>
    </form>
  </div>

  <!-- List Doctors -->
  <div class="card">
    <h2>Doctors List</h2>
    <table>
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Specialization</th>
        <th>Qualification</th>
        <th>Experience</th>
        <th>Department</th>
        <th>Action</th>
      </tr>
      <?php if ($doctors->num_rows > 0): ?>
        <?php while ($doc = $doctors->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($doc['doctor_name']) ?></td>
            <td><?= htmlspecialchars($doc['email']) ?></td>
            <td><?= htmlspecialchars($doc['specialization']) ?></td>
            <td><?= htmlspecialchars($doc['qualification']) ?></td>
            <td><?= htmlspecialchars($doc['experience']) ?></td>
            <td><?= htmlspecialchars($doc['department_name']) ?></td>
            <td>
              <a href="?edit_doctor=<?= $doc['doctor_id'] ?>" class="btn">Edit</a>
              <a href="?delete_doctor=<?= $doc['doctor_id'] ?>" 
                 class="btn btn-danger" 
                 onclick="return confirm('Delete this doctor?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="7">No doctors found.</td></tr>
      <?php endif; ?>
    </table>
  </div>

</div>
</body>
</html>
