<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
require 'db.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $max_members = $_POST['max_members'];
    $status = $_POST['status'];
    $skills_input = trim($_POST['skills']);

    if (empty($title)) $errors[] = "Title is required.";
    if (empty($max_members) || !is_numeric($max_members) || $max_members < 2) $errors[] = "Max members must be at least 2.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO projects (creator_id, title, description, status, max_members) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $title, $description, $status, $max_members]);
        $project_id = $pdo->lastInsertId();

        // Add creator as leader in project_members
        $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, 'leader')");
        $stmt->execute([$project_id, $_SESSION['user_id']]);

        // Handle skills
        if (!empty($skills_input)) {
            $skills = array_map('trim', explode(',', $skills_input));
            foreach ($skills as $skill_name) {
                if (empty($skill_name)) continue;
                // Insert skill if it doesn't exist
                $stmt = $pdo->prepare("INSERT IGNORE INTO skills (skill_name) VALUES (?)");
                $stmt->execute([$skill_name]);
                // Get skill id
                $stmt = $pdo->prepare("SELECT skill_id FROM skills WHERE skill_name = ?");
                $stmt->execute([$skill_name]);
                $skill = $stmt->fetch(PDO::FETCH_ASSOC);
                // Link skill to project
                $stmt = $pdo->prepare("INSERT IGNORE INTO project_skills (project_id, skill_id) VALUES (?, ?)");
                $stmt->execute([$project_id, $skill['skill_id']]);
            }
        }

        header("Location: main.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Project — UTD Projects</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <nav>
    <a href="main.php" class="nav-logo">UTD <span>Projects</span></a>
    <ul class="nav-links">
      <li><a href="main.php">Explore</a></li>
      <li><a href="create_project.php" class="active">+ New Project</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="logout.php" class="btn-nav">Sign Out</a></li>
    </ul>
  </nav>

  <div class="page" style="max-width:640px;">
    <div class="page-header">
      <h1 class="page-title">Create a Project</h1>
      <p class="page-sub">Fill out the form below to post your project.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:1rem;margin-bottom:1rem;">
        <?php foreach ($errors as $e): ?>
          <p style="color:#991b1b;font-size:0.875rem;"><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="card">
      <form method="POST" action="create_project.php">
        <div class="form-group">
          <label>Project Title</label>
          <input type="text" name="title" placeholder="Enter a project title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" placeholder="Describe your project..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label>Required Skills</label>
          <input type="text" name="skills" placeholder="e.g. Python, React, SQL" value="<?= htmlspecialchars($_POST['skills'] ?? '') ?>">
          <div class="hint">Separate skills with commas</div>
        </div>
        <div class="two-col">
          <div class="form-group">
            <label>Max Members</label>
            <input type="number" name="max_members" placeholder="e.g. 4" min="2" max="20" value="<?= htmlspecialchars($_POST['max_members'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Status</label>
            <select name="status">
              <option value="open">Open</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>
        <div style="display:flex;gap:0.75rem;">
          <button type="submit" class="btn btn-primary">Create Project</button>
          <a href="main.php" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>

</body>
</html>