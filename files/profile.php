<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
require 'db.php';

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user skills
$stmt = $pdo->prepare("SELECT s.skill_name, s.skill_id FROM user_skills us JOIN skills s ON us.skill_id = s.skill_id WHERE us.user_id = ?");
$stmt->execute([$user_id]);
$user_skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user projects
$stmt = $pdo->prepare("SELECT p.*, pm.role FROM project_members pm JOIN projects p ON pm.project_id = p.project_id WHERE pm.user_id = ?");
$stmt->execute([$user_id]);
$user_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user requests
$stmt = $pdo->prepare("SELECT cr.*, p.title FROM collaboration_requests cr JOIN projects p ON cr.project_id = p.project_id WHERE cr.sender_id = ? ORDER BY cr.requested_at DESC");
$stmt->execute([$user_id]);
$user_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    if (empty($fname) || empty($lname)) {
        $errors[] = "Name fields cannot be empty.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET fname = ?, lname = ? WHERE user_id = ?");
        $stmt->execute([$fname, $lname, $user_id]);
        $_SESSION['fname'] = $fname;
        $success = "Profile updated.";
        $user['fname'] = $fname;
        $user['lname'] = $lname;
    }
}

// Handle add skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_skill'])) {
    $skill_name = trim($_POST['skill_name']);
    if (!empty($skill_name)) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO skills (skill_name) VALUES (?)");
        $stmt->execute([$skill_name]);
        $stmt = $pdo->prepare("SELECT skill_id FROM skills WHERE skill_name = ?");
        $stmt->execute([$skill_name]);
        $skill = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare("INSERT IGNORE INTO user_skills (user_id, skill_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $skill['skill_id']]);
        header("Location: profile.php");
        exit;
    }
}

// Handle remove skill
if (isset($_GET['remove_skill'])) {
    $skill_id = (int)$_GET['remove_skill'];
    $stmt = $pdo->prepare("DELETE FROM user_skills WHERE user_id = ? AND skill_id = ?");
    $stmt->execute([$user_id, $skill_id]);
    header("Location: profile.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile — UTD Projects</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <nav>
    <a href="main.php" class="nav-logo">UTD <span>Projects</span></a>
    <ul class="nav-links">
      <li><a href="main.php">Explore</a></li>
      <li><a href="create_project.php">+ New Project</a></li>
      <li><a href="profile.php" class="active">Profile</a></li>
      <li><a href="logout.php" class="btn-nav">Sign Out</a></li>
    </ul>
  </nav>

  <div class="page" style="max-width:680px;">
    <div class="page-header">
      <h1 class="page-title">My Profile</h1>
    </div>

    <?php if ($success): ?>
      <div style="background:#dcfce7;border:1px solid #86efac;border-radius:8px;padding:1rem;margin-bottom:1rem;">
        <p style="color:#166534;font-size:0.875rem;"><?= $success ?></p>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1.25rem;">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">Account Info</h2>
      <form method="POST">
        <div class="two-col">
          <div class="form-group">
            <label>First Name</label>
            <input type="text" name="fname" value="<?= htmlspecialchars($user['fname']) ?>">
          </div>
          <div class="form-group">
            <label>Last Name</label>
            <input type="text" name="lname" value="<?= htmlspecialchars($user['lname']) ?>">
          </div>
        </div>
        <div class="form-group">
          <label>UTD Email</label>
          <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
        </div>
        <div class="form-group">
          <label>Role</label>
          <input type="text" value="<?= ucfirst(str_replace('_', ' ', $user['role'])) ?>" disabled>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">My Skills</h2>
      <form method="POST" style="display:flex;gap:0.5rem;margin-bottom:0.75rem;">
        <input type="text" name="skill_name" placeholder="Add a skill..." style="max-width:240px;">
        <button type="submit" name="add_skill" class="btn btn-primary btn-sm">Add</button>
      </form>
      <div class="skills-row">
        <?php foreach ($user_skills as $s): ?>
          <span class="skill-tag">
            <?= htmlspecialchars($s['skill_name']) ?>
            <a href="profile.php?remove_skill=<?= $s['skill_id'] ?>" style="color:inherit;margin-left:4px;text-decoration:none;">✕</a>
          </span>
        <?php endforeach; ?>
        <?php if (empty($user_skills)): ?><span style="color:#aaa;font-size:0.85rem;">No skills added yet.</span><?php endif; ?>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">My Projects</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Project</th><th>Role</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php if (empty($user_projects)): ?>
              <tr><td colspan="4" style="text-align:center;color:#aaa;padding:1.5rem;">No projects yet.</td></tr>
            <?php else: ?>
              <?php foreach ($user_projects as $p): ?>
                <tr>
                  <td><?= htmlspecialchars($p['title']) ?></td>
                  <td><span class="badge <?= $p['role'] === 'leader' ? 'badge-orange' : 'badge-gray' ?>"><?= ucfirst($p['role']) ?></span></td>
                  <td><span class="badge <?= $p['status'] === 'open' ? 'badge-green' : 'badge-gray' ?>"><?= ucfirst($p['status']) ?></span></td>
                  <td>
                    <a href="project_detail.php?id=<?= $p['project_id'] ?>" class="btn btn-secondary btn-sm">View</a>
                    <?php if ($p['role'] === 'leader'): ?>
                      <a href="manage_project.php?id=<?= $p['project_id'] ?>" class="btn btn-primary btn-sm">Manage</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">My Requests</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Project</th><th>Status</th><th>Sent</th></tr>
          </thead>
          <tbody>
            <?php if (empty($user_requests)): ?>
              <tr><td colspan="3" style="text-align:center;color:#aaa;padding:1.5rem;">No requests sent yet.</td></tr>
            <?php else: ?>
              <?php foreach ($user_requests as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['title']) ?></td>
                  <td><span class="badge <?= $r['status'] === 'accepted' ? 'badge-green' : ($r['status'] === 'rejected' ? 'badge-red' : 'badge-yellow') ?>"><?= ucfirst($r['status']) ?></span></td>
                  <td style="font-size:0.8rem;color:var(--gray-dark);"><?= date('M j, Y', strtotime($r['requested_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</body>
</html>