<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
require 'db.php';

$project_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT p.*, u.fname, u.lname FROM projects p LEFT JOIN users u ON p.creator_id = u.user_id WHERE p.project_id = ?");
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header("Location: main.php");
    exit;
}

// Get members
$stmt = $pdo->prepare("SELECT u.fname, u.lname, pm.role FROM project_members pm JOIN users u ON pm.user_id = u.user_id WHERE pm.project_id = ?");
$stmt->execute([$project_id]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get skills
$stmt = $pdo->prepare("SELECT s.skill_name FROM project_skills ps JOIN skills s ON ps.skill_id = s.skill_id WHERE ps.project_id = ?");
$stmt->execute([$project_id]);
$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if user already sent a request
$stmt = $pdo->prepare("SELECT * FROM collaboration_requests WHERE sender_id = ? AND project_id = ?");
$stmt->execute([$_SESSION['user_id'], $project_id]);
$existing_request = $stmt->fetch();

// Check if user is already a member
$stmt = $pdo->prepare("SELECT * FROM project_members WHERE user_id = ? AND project_id = ?");
$stmt->execute([$_SESSION['user_id'], $project_id]);
$is_member = $stmt->fetch();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message']);
    if (empty($message)) $errors[] = "Message is required.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO collaboration_requests (sender_id, project_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $project_id, $message]);
        $success = "Request sent successfully!";
        $existing_request = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($project['title']) ?> — UTD Projects</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <nav>
    <a href="main.php" class="nav-logo">UTD <span>Projects</span></a>
    <ul class="nav-links">
      <li><a href="main.php">Explore</a></li>
      <li><a href="create_project.php">+ New Project</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="logout.php" class="btn-nav">Sign Out</a></li>
    </ul>
  </nav>

  <div class="page" style="max-width:700px;">
    <a href="main.php" style="color:var(--gray-dark);text-decoration:none;font-size:0.875rem;">← Back to projects</a>

    <div class="card" style="margin-top:1rem;margin-bottom:1.25rem;">
      <div class="flex-between" style="margin-bottom:1rem;">
        <h1 class="page-title"><?= htmlspecialchars($project['title']) ?></h1>
        <span class="badge <?= $project['status'] === 'open' ? 'badge-green' : ($project['status'] === 'full' ? 'badge-yellow' : 'badge-gray') ?>"><?= ucfirst($project['status']) ?></span>
      </div>

      <table style="width:100%;font-size:0.875rem;">
        <tr>
          <td style="padding:0.4rem 0;color:var(--gray-dark);width:140px;">Creator</td>
          <td><?= htmlspecialchars($project['fname'] . ' ' . $project['lname']) ?></td>
        </tr>
        <tr>
          <td style="padding:0.4rem 0;color:var(--gray-dark);">Members</td>
          <td><?= count($members) ?> / <?= $project['max_members'] ?></td>
        </tr>
        <tr>
          <td style="padding:0.4rem 0;color:var(--gray-dark);">Required Skills</td>
          <td>
            <div class="skills-row">
              <?php foreach ($skills as $s): ?>
                <span class="skill-tag"><?= htmlspecialchars($s['skill_name']) ?></span>
              <?php endforeach; ?>
              <?php if (empty($skills)): ?><span style="color:#aaa;">None listed</span><?php endif; ?>
            </div>
          </td>
        </tr>
      </table>

      <hr>
      <h2 style="font-size:0.95rem;font-weight:700;margin-bottom:0.5rem;">Description</h2>
      <p style="font-size:0.875rem;color:var(--gray-dark);"><?= nl2br(htmlspecialchars($project['description'])) ?></p>

      <hr>
      <h2 style="font-size:0.95rem;font-weight:700;margin-bottom:0.75rem;">Current Members</h2>
      <?php foreach ($members as $m): ?>
        <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.4rem;">
          <span style="font-size:0.875rem;"><?= htmlspecialchars($m['fname'] . ' ' . $m['lname']) ?></span>
          <span class="badge <?= $m['role'] === 'leader' ? 'badge-orange' : 'badge-gray' ?>"><?= ucfirst($m['role']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!$is_member && $project['status'] === 'open'): ?>
      <div class="card">
        <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:0.5rem;">Send Collaboration Request</h2>

        <?php if ($existing_request): ?>
          <p style="color:var(--gray-dark);font-size:0.875rem;">You have already sent a request for this project.</p>
        <?php else: ?>
          <?php if (!empty($errors)): ?>
            <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:1rem;margin-bottom:1rem;">
              <?php foreach ($errors as $e): ?>
                <p style="color:#991b1b;font-size:0.875rem;"><?= htmlspecialchars($e) ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($success): ?>
            <p style="color:var(--green);font-size:0.875rem;margin-bottom:1rem;"><?= $success ?></p>
          <?php endif; ?>
          <p style="font-size:0.875rem;color:var(--gray-dark);margin-bottom:1rem;">Introduce yourself and explain why you would be a good fit.</p>
          <form method="POST">
            <div class="form-group">
              <label>Message</label>
              <textarea name="message" placeholder="Write a short message to the project leader..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Request</button>
          </form>
        <?php endif; ?>
      </div>
    <?php elseif ($is_member): ?>
      <div class="card">
        <p style="color:var(--green);font-weight:600;">You are a member of this project.</p>
      </div>
    <?php endif; ?>
  </div>

</body>
</html>