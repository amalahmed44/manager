<?php
session_start();
include("../db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $office_location = trim($_POST['office_location']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO managers (first_name, last_name, email, password, phone, office_location, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $password, $phone, $office_location);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Manager account created successfully. Please login.";
        header("Location: login.php");
        exit;
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Registration</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto&family=Montserrat:wght@700&display=swap" rel="stylesheet">
<style>
body {
    margin: 0;
    font-family: 'Roboto', sans-serif;
    background: #1C1C1C url('../images/leather-texture.png') repeat;
    color: #F5F5F5;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}
.container {
    background: rgba(28,28,28,0.95);
    padding: 30px;
    border: 1px solid #C8A165;
    border-radius: 10px;
    width: 400px;
    animation: slideIn 0.8s ease-out;
}
h1 {
    font-family: 'Playfair Display', serif;
    text-align: center;
    color: #C8A165;
    margin-bottom: 20px;
}
form {
    display: flex;
    flex-direction: column;
}
.form-group {
    position: relative;
    margin-bottom: 20px;
}
input {
    width: 100%;
    padding: 10px;
    background: transparent;
    border: 1px solid #B0B0B0;
    border-radius: 5px;
    color: #F5F5F5;
    font-size: 14px;
}
input:focus {
    border-color: #C8A165;
    outline: none;
    box-shadow: 0 0 5px #C8A165;
}
label {
    position: absolute;
    top: 10px;
    left: 12px;
    color: #B0B0B0;
    font-size: 14px;
    pointer-events: none;
    transition: 0.3s ease;
}
input:focus + label,
input:not(:placeholder-shown) + label {
    top: -8px;
    left: 8px;
    background: #1C1C1C;
    padding: 0 4px;
    font-size: 12px;
    color: #C8A165;
}
button {
    background: #7B2C3B;
    color: #F5F5F5;
    font-family: 'Montserrat', sans-serif;
    padding: 10px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
    transition: all 0.3s ease;
}
button:hover {
    background: #C8A165;
    color: #1C1C1C;
    box-shadow: 0 0 8px #C8A165;
}
@keyframes slideIn {
    from { transform: translateY(-30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.error { color: red; margin-bottom: 10px; }
.success { color: green; margin-bottom: 10px; }
</style>
</head>
<body>
<div class="container">
    <h1>Manager Register</h1>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <?php if (!empty($_SESSION['success'])) { echo "<p class='success'>".$_SESSION['success']."</p>"; unset($_SESSION['success']); } ?>
    <form method="POST">
        <div class="form-group">
            <input type="text" name="first_name" required placeholder=" ">
            <label>First Name</label>
        </div>
        <div class="form-group">
            <input type="text" name="last_name" required placeholder=" ">
            <label>Last Name</label>
        </div>
        <div class="form-group">
            <input type="email" name="email" required placeholder=" ">
            <label>Email</label>
        </div>
        <div class="form-group">
            <input type="text" name="phone" placeholder=" ">
            <label>Phone</label>
        </div>
        <div class="form-group">
            <input type="text" name="office_location" placeholder=" ">
            <label>Office Location</label>
        </div>
        <div class="form-group">
            <input type="password" name="password" required placeholder=" ">
            <label>Password</label>
        </div>
        <button type="submit">Register</button>
    </form>
    <p style="margin-top:10px; text-align:center;">Already have an account? <a href="login.php" style="color:#C8A165;">Login</a></p>
</div>
</body>
</html>
