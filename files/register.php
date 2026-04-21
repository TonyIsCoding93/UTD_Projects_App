<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'db.php';

$errors = [];
$fname = $lname = $email = $role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($fname)) $errors[] = "First name is required.";
    if (empty($lname)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";
    if (empty($role)) $errors[] = "Role is required.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "An account with that email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (fname, lname, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$fname, $lname, $email, $hash, $role]);
            $user_id = $pdo->lastInsertId();
            $_SESSION['user_id'] = $user_id;
            $_SESSION['fname'] = $fname;
            $_SESSION['role'] = $role;
            header("Location: main.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — UTD Projects</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <nav>
    <a href="main.php" class="nav-logo">UTD <span>Projects</span></a>
  </nav>

  <div class="page-sm">
    <div class="card">
      <div class="auth-header">
        <h1>Create Account</h1>
        <p>UTD students only</p>
      </div>

      <?php if (!empty($errors)): ?>
        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:1rem;margin-bottom:1rem;">
          <?php foreach ($errors as $e): ?>
            <p style="color:#991b1b;font-size:0.875rem;"><?= htmlspecialchars($e) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php">
        <div class="two-col">
          <div class="form-group">
            <label>First Name</label>
            <input type="text" name="fname" placeholder="First name" value="<?= htmlspecialchars($fname) ?>">
          </div>
          <div class="form-group">
            <label>Last Name</label>
            <input type="text" name="lname" placeholder="Last name" value="<?= htmlspecialchars($lname) ?>">
          </div>
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($email) ?>">
        </div>

        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="At least 8 characters">
        </div>

        <div class="form-group">
          <label>Confirm Password</label>
          <input type="password" name="confirm" placeholder="Confirm your password">
        </div>

        <div class="form-group">
          <label>Role</label>
          <select name="role">
            <option value="">Select a role</option>
            <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
            <option value="project_leader" <?= $role === 'project_leader' ? 'selected' : '' ?>>Project Leader</option>
          </select>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Create Account</button>
      </form>

      <div class="auth-link">
        Already have an account? <a href="login.php">Sign in</a>
      </div>
    </div>
  </div>

</body>
</html>