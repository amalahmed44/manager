<?php
session_start();


require_once '../db.php';

// Include header and sidebar
include 'header.php';
include 'sidebar.php';

// Fetch counts for stats
$appointments_count = $conn->query("SELECT COUNT(*) AS total FROM appointments")->fetch_assoc()['total'];
$employees_count = $conn->query("SELECT COUNT(*) AS total FROM employees")->fetch_assoc()['total'];
$services_count = $conn->query("SELECT COUNT(*) AS total FROM services")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
body {
    margin: 0;
    background-color: #1C1C1C;
    color: #F5F5F5;
    font-family: 'Roboto', sans-serif;
    overflow-x: hidden;
}

/* Main content area */
.main-content {
    margin-left: 250px;
    padding: 80px 30px;
    animation: slideIn 0.6s ease-out;
    position: relative;
}

/* Stat cards */
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}
.card {
    background: #2B2B2B;
    border: 1px solid #C8A165;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.5);
}
.card h3 {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    margin-bottom: 10px;
    color: #C8A165;
}
.card p {
    font-size: 24px;
    font-weight: bold;
}

/* Background animated shapes */
.bg-shape {
    position: absolute;
    border: 2px solid rgba(200,161,101,0.15);
    border-radius: 50%;
    animation: floatShape 15s infinite ease-in-out;
}
.shape1 { width: 200px; height: 200px; top: 20%; left: 10%; }
.shape2 { width: 300px; height: 300px; bottom: 15%; right: 15%; animation-delay: 5s; }
.shape3 { width: 150px; height: 150px; bottom: 30%; left: 40%; animation-delay: 2s; }

/* Animations */
@keyframes floatShape {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-20px) rotate(45deg); }
}
@keyframes slideIn {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}
</style>
</head>
<body>

<div class="main-content">
    <!-- Animated shapes -->
    <div class="bg-shape shape1"></div>
    <div class="bg-shape shape2"></div>
    <div class="bg-shape shape3"></div>

    <h1 style="font-family: 'Playfair Display', serif; color: #C8A165;">Dashboard</h1>
    <p style="color:#B0B0B0;">Welcome back, Manager. Here’s an overview of your barbershop.</p>

    <div class="cards">
        <div class="card">
            <h3>Appointments</h3>
            <p><?= $appointments_count ?></p>
        </div>
        <div class="card">
            <h3>Employees</h3>
            <p><?= $employees_count ?></p>
        </div>
        <div class="card">
            <h3>Services</h3>
            <p><?= $services_count ?></p>
        </div>
      
    </div>
</div>

</body>
</html>
