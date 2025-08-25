<?php


include("includes/header.php");
include("includes/sidebar.php");
include("../db.php");

$errors = [];
$success = "";

// Handle Add User
if (isset($_POST['add_user'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $address = trim($_POST['address']);
    $password = $_POST['password'];

    if (!$first_name || !$last_name || !$email || !$role || !$password) {
        $errors[] = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "Email already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, role, address, password, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $first_name, $last_name, $email, $phone, $role, $address, $hashed_password);
            if ($stmt->execute()) {
                $success = "User added successfully.";
            } else {
                $errors[] = "Database error: could not add user.";
            }
        }
        $stmt->close();
    }
}

// Handle Delete User
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    // Prevent deleting self
    if ($delete_id === $_SESSION['user_id']) {
        $errors[] = "You cannot delete yourself.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = "User deleted successfully.";
        } else {
            $errors[] = "Error deleting user.";
        }
        $stmt->close();
    }
}

// Handle Update User
if (isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $address = trim($_POST['address']);
    $password = $_POST['password'];

    if (!$first_name || !$last_name || !$email || !$role) {
        $errors[] = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {
        // Check if email exists for other user
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "Email already exists for another user.";
        } else {
            if ($password) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, role=?, address=?, password=? WHERE user_id=?");
                $stmt->bind_param("sssssssi", $first_name, $last_name, $email, $phone, $role, $address, $hashed_password, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, role=?, address=? WHERE user_id=?");
                $stmt->bind_param("ssssssi", $first_name, $last_name, $email, $phone, $role, $address, $user_id);
            }

            if ($stmt->execute()) {
                $success = "User updated successfully.";
            } else {
                $errors[] = "Error updating user.";
            }
            $stmt->close();
        }
        $stmt->close();
    }
}

// Fetch all users
$result = $conn->query("SELECT * FROM users ORDER BY user_id DESC");
?>

<style>
main.main-content {
  margin-left: 220px;
  margin-top: 60px;
  padding: 40px;
  min-height: calc(100vh - 60px);
  background: var(--bg-light);
  box-sizing: border-box;
  font-family: 'Poppins', sans-serif;
  color: var(--text-dark);
}

/* Table styling */
table.styled-table {
  border-collapse: collapse;
  width: 100%;
  background: var(--white);
  border-radius: 10px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
  font-size: 1rem;
}

table.styled-table thead tr {
  background-color: var(--primary);
  color: var(--white);
  text-align: left;
  border-radius: 10px 10px 0 0;
}

table.styled-table th, table.styled-table td {
  padding: 12px 15px;
  border-bottom: 1px solid #ddd;
}

table.styled-table tbody tr:nth-child(even) {
  background-color: var(--table-stripe);
}

table.styled-table tbody tr:hover {
  background-color: var(--primary-dark);
  color: var(--white);
  cursor: pointer;
}

button, input[type="submit"] {
  background-color: var(--primary);
  border: none;
  color: var(--white);
  padding: 8px 14px;
  border-radius: 4px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

button:hover, input[type="submit"]:hover {
  background-color: var(--primary-dark);
}

input, select {
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 6px;
  width: 100%;
  box-sizing: border-box;
  font-family: 'Poppins', sans-serif;
  margin-top: 4px;
  margin-bottom: 15px;
}

form.user-form {
  background: var(--white);
  padding: 20px;
  border-radius: 10px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
  max-width: 400px;
  margin-bottom: 40px;
}

.error {
  background-color: #f8d7da;
  color: #721c24;
  padding: 12px;
  border-radius: 6px;
  margin-bottom: 20px;
}

.success {
  background-color: #d4edda;
  color: #155724;
  padding: 12px;
  border-radius: 6px;
  margin-bottom: 20px;
}

.actions a {
  margin-right: 10px;
  font-weight: 600;
  text-decoration: none;
}

.actions a.edit {
  color: var(--warning);
}

.actions a.delete {
  color: var(--danger);
}

.actions a.delete:hover {
  text-decoration: underline;
}

.actions a.edit:hover {
  text-decoration: underline;
}

@media (max-width: 768px) {
  main.main-content {
    margin-left: 60px;
    padding: 20px;
  }
  table.styled-table {
    font-size: 0.9rem;
  }
}
</style>

<main class="main-content">
  <h1>Manage Users</h1>

  <?php if ($errors): ?>
    <div class="error">
      <?php foreach ($errors as $error): ?>
        <div><?= htmlspecialchars($error) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <!-- Add User Form -->
  <form method="POST" class="user-form" autocomplete="off">
    <h2>Add New User</h2>
    <label>First Name *</label>
    <input type="text" name="first_name" required>

    <label>Last Name *</label>
    <input type="text" name="last_name" required>

    <label>Email *</label>
    <input type="email" name="email" required>

    <label>Phone</label>
    <input type="text" name="phone">

    <label>Role *</label>
    <select name="role" required>
      <option value="">-- Select Role --</option>
      <option value="manager">Manager</option>
      <option value="staff">Staff</option>
      <option value="customer">Customer</option>
    </select>

    <label>Address</label>
    <input type="text" name="address">

    <label>Password *</label>
    <input type="password" name="password" required>

    <input type="submit" name="add_user" value="Add User">
  </form>

  <!-- Users Table -->
  <table class="styled-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Role</th>
        <th>Address</th>
        <th>Created At</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($user = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $user['user_id'] ?></td>
          <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
          <td><?= htmlspecialchars($user['email']) ?></td>
          <td><?= htmlspecialchars($user['phone']) ?></td>
          <td><?= ucfirst($user['role']) ?></td>
          <td><?= htmlspecialchars($user['address']) ?></td>
          <td><?= $user['created_at'] ?></td>
          <td class="actions">
            <a href="edit_user.php?id=<?= $user['user_id'] ?>" class="edit">✏️ Edit</a>
            <?php if ($user['user_id'] !== $_SESSION['user_id']): ?>
              <a href="users.php?delete_id=<?= $user['user_id'] ?>" class="delete" onclick="return confirm('Delete user <?= htmlspecialchars(addslashes($user['first_name'] . ' ' . $user['last_name'])) ?>?');">🗑️ Delete</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</main>
