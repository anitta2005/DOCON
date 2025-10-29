<?php
session_start(); // ✅ Start session at very top before any HTML
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>MediCare Hospital - Your Health, Our Priority</title>
    <!-- Link external CSS -->
    <link rel="stylesheet" href="assets/css/home.css">
</head>
<body>
    <!-- Header -->
    <header>
        <nav>
            <span class="logo-container">
                <img src="assets/onittede hospital.png" alt="MediCare Hospital Logo" class="logo-img" />
                <div class="logo">Hope Well Hospital</div>
            </span>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#contact">Contact</a></li>
                <li><a href="about.html">About</a></li>
                <li><a href="dashboard.php" id="profileBtn">Profile</a></li>
                
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1 class="hospital-name">Hope Well Hospital</h1>
            <p class="hospital-tagline">Your Health, Our Priority</p>
            <p class="hospital-description">
                Welcome to Hope Well Hospital, a leading healthcare institution dedicated to providing 
                exceptional medical care with compassion and excellence. With over 25 years of experience, 
                we combine cutting-edge technology with personalized patient care to ensure the best 
                possible outcomes for our patients and their families.
            </p>
            <a href="booking.php" class="cta-button">Book Appointment</a>
            <a href="doctor.php" class="cta-button">Our Doctors</a>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services" id="services">
        <div class="container">
            <h2 class="section-title">Our Medical Services</h2>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">🏥</div>
                    <h3 class="service-title">Emergency Care</h3>
                    <p>24/7 emergency medical services with state-of-the-art equipment and experienced staff.</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">❤</div>
                    <h3 class="service-title">Cardiology</h3>
                    <p>Comprehensive heart care including diagnostics, treatment, and preventive cardiology services.</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">🧠</div>
                    <h3 class="service-title">Neurology</h3>
                    <p>Advanced neurological care for brain, spine, and nervous system disorders.</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">👶</div>
                    <h3 class="service-title">Pediatrics</h3>
                    <p>Specialized medical care for infants, children, and adolescents with gentle, family-centered approach.</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">🔬</div>
                    <h3 class="service-title">Laboratory</h3>
                    <p>Advanced diagnostic laboratory services with accurate and timely test results.</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">💊</div>
                    <h3 class="service-title">Pharmacy</h3>
                    <p>Full-service pharmacy with prescription medications and health consultations.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact" id="contact">
        <div class="container">
            <h2 class="section-title">Contact Us</h2>
            <div class="contact-info">
                <div class="contact-item">
                    <h3>📍 Address</h3>
                    <p>Kurukkanmoola City<br>Trivandrum<br>Kerala, India</p>
                </div>
                <div class="contact-item">
                    <h3>📞 Phone</h3>
                    <p>Emergency: 9995441224<br>General: 8590239067</p>
                </div>
                <div class="contact-item">
                    <h3>🕒 Hours</h3>
                    <p>Emergency: 24/7<br>General: Mon-Fri 8AM-6PM<br>Weekend: 9AM-4PM</p>
                </div>
                <div class="contact-item">
                    <h3>✉ Email</h3>
                    <p>hopewellhospital@gmail.com<br>docon@hopewellhospital@gmail.com</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 Hope Well Hospital. All rights reserved. | Accredited Healthcare Provider</p>
            <p>Quality Care • Advanced Technology • Compassionate Service</p>
        </div>
    </footer>

    <!-- JS -->
    <script src="script.js"></script>
</body>
</html>
