<?php
include("includes/header.php");
include("includes/sidebar.php");
include("../db.php");

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = intval($_GET['id']);
$error = "";
$success = "";

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: users.php");
    exit;
}

$user = $result->fetch_assoc();

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $address = trim($_POST['address']);
    $password = $_POST['password']; // Optional

    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($role)) {
        $error = "Please fill in all required fields (First Name, Last Name, Email, Role).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check if email is already used by another user
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = "Email is already in use by another user.";
        } else {
            // Update user
            if (!empty($password)) {
                // Hash new password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, role=?, address=?, password=? WHERE user_id=?");
                $update_stmt->bind_param("sssssssi", $first_name, $last_name, $email, $phone, $role, $address, $hashed_password, $user_id);
            } else {
                // Update without changing password
                $update_stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, role=?, address=? WHERE user_id=?");
                $update_stmt->bind_param("ssssssi", $first_name, $last_name, $email, $phone, $role, $address, $user_id);
            }

            if ($update_stmt->execute()) {
                $success = "User updated successfully.";
                // Refresh user data after update
                $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
            } else {
                $error = "Failed to update user. Please try again.";
            }
        }
    }
}
?>

<main class="main-content">
    <h2>✏️ Edit User #<?= $user['user_id'] ?></h2>

    <?php if ($error): ?>
        <div style="background:#ff4c4c;color:#fff;padding:10px;margin-bottom:15px; border-radius:5px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div style="background:#5cd65c;color:#000;padding:10px;margin-bottom:15px; border-radius:5px;"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" style="max-width:600px;">
        <label>First Name <span style="color:#d4af37;">*</span></label><br>
        <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required style="width:100%;padding:8px;margin-bottom:15px;">

        <label>Last Name <span style="color:#d4af37;">*</span></label><br>
        <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required style="width:100%;padding:8px;margin-bottom:15px;">

        <label>Email <span style="color:#d4af37;">*</span></label><br>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required style="width:100%;padding:8px;margin-bottom:15px;">

        <label>Phone</label><br>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" style="width:100%;padding:8px;margin-bottom:15px;">

        <label>Role <span style="color:#d4af37;">*</span></label><br>
        <select name="role" required style="width:100%;padding:8px;margin-bottom:15px;">
            <option value="customer" <?= $user['role'] == 'customer' ? 'selected' : '' ?>>Customer</option>
            <option value="employee" <?= $user['role'] == 'employee' ? 'selected' : '' ?>>Staff</option>
            <option value="manager" <?= $user['role'] == 'manager' ? 'selected' : '' ?>>Manager</option>
        </select>

        <label>Address</label><br>
        <textarea name="address" rows="3" style="width:100%;padding:8px;margin-bottom:15px;"><?= htmlspecialchars($user['address']) ?></textarea>

        <label>New Password (leave blank to keep current)</label><br>
        <input type="password" name="password" autocomplete="new-password" style="width:100%;padding:8px;margin-bottom:25px;">

        <button type="submit" style="background:#d4af37;color:#000;padding:10px 20px;border:none;cursor:pointer;font-weight:bold;">Update User</button>
        <a href="users.php" style="margin-left:15px;color:#d4af37;text-decoration:none;font-weight:bold;">Cancel</a>
    </form>
</main>

<style>
    .main-content {
        margin-left: 220px;
        padding: 30px;
        flex: 1;
        min-height: 100vh;
        background: #111;
        color: #d4af37;
        font-family: 'Aptos', sans-serif;
    }

    input, select, textarea {
        background: #222;
        border: 1px solid #d4af37;
        color: #d4af37;
        font-size: 16px;
        border-radius: 5px;
        font-family: 'Aptos', sans-serif;
    }

    input::placeholder, textarea::placeholder {
        color: #bfa94f;
    }

    label {
        font-weight: 600;
    }

    button:hover {
        background: #c29d2d;
    }

    a:hover {
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        .main-content {
            margin-left: 0;
            padding: 20px;
        }
    }
</style>

</body>
</html>
