<?php
session_start();
include("../db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT manager_id, password FROM managers WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows === 1) {
        $stmt->bind_result($manager_id, $hashed_password);
        $stmt->fetch();
        
        if (password_verify($password, $hashed_password)) {
            // Store session securely
            $_SESSION['manager_id'] = $manager_id;
            $_SESSION['manager_email'] = $email;
            
            // Redirect to dashboard
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Login</title>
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
    width: 350px;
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
</style>
</head>
<body>
<div class="container">
    <h1>Manager Login</h1>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
        <div class="form-group">
            <input type="email" name="email" required placeholder=" ">
            <label>Email</label>
        </div>
        <div class="form-group">
            <input type="password" name="password" required placeholder=" ">
            <label>Password</label>
        </div>
        <button type="submit">Login</button>
    </form>
    <p style="margin-top:10px; text-align:center;">Don't have an account? <a href="register.php" style="color:#C8A165;">Register</a></p>
</div>
</body>
</html>
