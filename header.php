<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<style>
.header {
    position: fixed;
    top: 0;
    left: 250px;
    right: 0;
    height: 60px;
    background: #1C1C1C;
    border-bottom: 1px solid #C8A165;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    color: #F5F5F5;
    font-family: 'Montserrat', sans-serif;
    z-index: 1000;
}
.header .logo {
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    font-weight: bold;
    color: #C8A165;
}
.header .user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}
.header .user-info span {
    font-size: 14px;
    color: #B0B0B0;
}
.header .logout-btn {
    background: #7B2C3B;
    color: #F5F5F5;
    padding: 5px 10px;
    border-radius: 5px;
    text-decoration: none;
    transition: all 0.3s ease;
}
.header .logout-btn:hover {
    background: #C8A165;
    color: #1C1C1C;
}
</style>

<div class="header">
    <div class="logo">Gentleman BarberShop Manager Panel</div>
    <div class="user-info">
        <span>Welcome, <?= $_SESSION['manager_email'] ?? 'Manager' ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>
