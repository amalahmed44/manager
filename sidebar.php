<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<style>
.sidebar {
    width: 250px;
    background: #1C1C1C;
    border-right: 1px solid #C8A165;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    padding-top: 60px;
    font-family: 'Montserrat', sans-serif;
}
.sidebar ul {
    list-style: none;
    margin: 0;
    padding: 0;
}
.sidebar ul li {
    border-bottom: 1px solid rgba(200, 161, 101, 0.2);
}
.sidebar ul li a {
    display: block;
    padding: 15px 20px;
    color: #F5F5F5;
    text-decoration: none;
    transition: all 0.3s ease;
}
.sidebar ul li a:hover {
    background: #7B2C3B;
    color: #C8A165;
    padding-left: 25px;
}
.sidebar ul li a.active {
    background: #7B2C3B;
    color: #C8A165;
}
</style>

<div class="sidebar">
    <ul>
        <li><a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">📊 Dashboard</a></li>
        <li><a href="appointments.php" class="<?= basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : '' ?>">💈 Appointments</a></li>
        <li><a href="employees.php" class="<?= basename($_SERVER['PHP_SELF']) == 'employees.php' ? 'active' : '' ?>">👥 Employees</a></li>
        <li><a href="services.php" class="<?= basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : '' ?>">✂️ Services</a></li>
        <li><a href="sales_report.php" class="<?= basename($_SERVER['PHP_SELF']) == 'sales_report.php' ? 'active' : '' ?>">📄 Sales Report</a></li>
        
        <li><a href="logout.php">🚪 Logout</a></li>
    </ul>
</div>
