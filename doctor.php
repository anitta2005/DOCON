<?php
// doctors.php
include 'includes/db_connect.php'; // <-- DB connection file

// Fetch departments with doctors (no photo field)
$sql = "SELECT d.department_id, d.department_name, 
               doc.doctor_id, doc.doctor_name, 
               doc.specialization, doc.qualification, 
               doc.experience, doc.bio
        FROM departments d
        LEFT JOIN doctors doc ON d.department_id = doc.department_id
        ORDER BY d.department_name, doc.doctor_name";
$result = $conn->query($sql);

// Organize data by department
$departments = [];
while ($row = $result->fetch_assoc()) {
    $deptId = $row['department_id'];
    if (!isset($departments[$deptId])) {
        $departments[$deptId] = [
            'name' => $row['department_name'],
            'doctors' => []
        ];
    }
    if (!empty($row['doctor_id'])) {
        $departments[$deptId]['doctors'][] = [
            'name' => $row['doctor_name'],
            'specialization' => $row['specialization'],
            'qualification' => $row['qualification'],
            'experience' => $row['experience'],
            'bio' => $row['bio']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Doctors - Hope Well Hospital</title>
  <link rel="stylesheet" href="assets/css/doctor.css">
  <style>
    body { font-family: Arial, sans-serif; margin: 0; padding: 0; }
    header { display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #0077b6; color: white; }
    header h1 { margin: 0; font-size: 22px; }
    .back-btn { background: white; color: #0077b6; border: none; padding: 6px 12px; border-radius: 5px; cursor: pointer; }
    .container { padding: 20px; }
    .department { margin-bottom: 30px; }
    .doctor-list { display: flex; flex-wrap: wrap; gap: 15px; }
    .doctor-card { border: 1px solid #ddd; padding: 15px; border-radius: 8px; width: 280px; background: #f9f9f9; }
    .doctor-name { font-size: 18px; font-weight: bold; color: #0077b6; }
    .doctor-specialization { font-style: italic; margin-bottom: 8px; }
    .doctor-detail { font-size: 14px; margin-bottom: 6px; }
    .doctor-bio { font-size: 13px; color: #444; }
    #searchBox { padding: 6px 10px; border-radius: 5px; border: none; width: 250px; }
  </style>
</head>
<body>
<header>
  <div class="header-left">
    <button onclick="history.back()" class="back-btn">← Back</button>
    <h1>Our Doctors - Hope Well Hospital</h1>
  </div>
  <input type="text" id="searchBox" placeholder="Search doctor or department...">
</header>

<div class="container" id="doctorContainer">

  <?php foreach ($departments as $dept): ?>
    <div class="department">
      <h2><?php echo htmlspecialchars($dept['name']); ?></h2>
      <div class="doctor-list">
        <?php if (!empty($dept['doctors'])): ?>
          <?php foreach ($dept['doctors'] as $doc): ?>
            <div class="doctor-card">
              <div class="doctor-name"><?php echo htmlspecialchars($doc['name']); ?></div>
              <div class="doctor-specialization"><?php echo htmlspecialchars($doc['specialization']); ?></div>
              <div class="doctor-detail"><strong>Qualification:</strong> <?php echo htmlspecialchars($doc['qualification']); ?></div>
              <div class="doctor-detail"><strong>Experience:</strong> <?php echo htmlspecialchars($doc['experience']); ?></div>
              <div class="doctor-bio"><?php echo htmlspecialchars($doc['bio']); ?></div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p>No doctors available in this department.</p>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const searchBox = document.getElementById("searchBox");
  const doctorContainer = document.getElementById("doctorContainer");

  searchBox.addEventListener("keyup", function () {
    const filter = searchBox.value.toLowerCase();
    const departments = doctorContainer.getElementsByClassName("department");

    Array.from(departments).forEach(dept => {
      const deptName = dept.querySelector("h2").textContent.toLowerCase();
      const doctorCards = dept.querySelectorAll(".doctor-card");

      let deptVisible = false;

      doctorCards.forEach(card => {
        const name = card.querySelector(".doctor-name").textContent.toLowerCase();
        const specialization = card.querySelector(".doctor-specialization").textContent.toLowerCase();
        const bio = card.querySelector(".doctor-bio").textContent.toLowerCase();

        if (name.includes(filter) || specialization.includes(filter) || bio.includes(filter) || deptName.includes(filter)) {
          card.style.display = "";
          deptVisible = true;
        } else {
          card.style.display = "none";
        }
      });

      // Hide entire department if no doctor matched
      dept.style.display = deptVisible ? "" : "none";
    });
  });
});
</script>

</body>
</html>
