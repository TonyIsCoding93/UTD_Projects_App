<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
require 'db.php';

$project_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get project and verify ownership
$stmt = $pdo->prepare("SELECT * FROM projects WHERE project_id = ? AND creator_id = ?");
$stmt->execute([$project_id, $_SESSION['user_id']]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header("Location: main.php");
    exit;
}

// Handle delete project
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM projects WHERE project_id = ? AND creator_id = ?");
    $stmt->execute([$project_id, $_SESSION['user_id']]);
    header("Location: main.php");
    exit;
}

// Get members
$stmt = $pdo->prepare("SELECT u.user_id, u.fname, u.lname, u.email, pm.role, pm.joined_at FROM project_members pm JOIN users u ON pm.user_id = u.user_id WHERE pm.project_id = ?");
$stmt->execute([$project_id]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get requests
$stmt = $pdo->prepare("SELECT cr.*, u.fname, u.lname, u.email FROM collaboration_requests cr JOIN users u ON cr.sender_id = u.user_id WHERE cr.project_id = ? ORDER BY cr.requested_at DESC");
$stmt->execute([$project_id]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';

// Handle project update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $max_members = $_POST['max_members'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE projects SET title = ?, description = ?, max_members = ?, status = ? WHERE project_id = ?");
    $stmt->execute([$title, $description, $max_members, $status, $project_id]);
    $success = "Project updated.";
    $project['title'] = $title;
    $project['description'] = $description;
    $project['max_members'] = $max_members;
    $project['status'] = $status;
}

// Handle remove member
if (isset($_GET['remove_member'])) {
    $remove_user_id = (int)$_GET['remove_member'];
    if ($remove_user_id !== $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM project_members WHERE project_id = ? AND user_id = ?");
        $stmt->execute([$project_id, $remove_user_id]);
    }
    header("Location: manage_project.php?id=$project_id");
    exit;
}

// Handle accept/reject request
if (isset($_GET['accept'])) {
    $request_id = (int)$_GET['accept'];
    $stmt = $pdo->prepare("SELECT * FROM collaboration_requests WHERE request_id = ? AND project_id = ?");
    $stmt->execute([$request_id, $project_id]);
    $req = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($req) {
        $stmt = $pdo->prepare("UPDATE collaboration_requests SET status = 'accepted', updated_at = NOW() WHERE request_id = ?");
        $stmt->execute([$request_id]);
        $stmt = $pdo->prepare("INSERT IGNORE INTO project_members (project_id, user_id, role) VALUES (?, ?, 'member')");
        $stmt->execute([$project_id, $req['sender_id']]);
    }
    header("Location: manage_project.php?id=$project_id");
    exit;
}

if (isset($_GET['reject'])) {
    $request_id = (int)$_GET['reject'];
    $stmt = $pdo->prepare("UPDATE collaboration_requests SET status = 'rejected', updated_at = NOW() WHERE request_id = ? AND project_id = ?");
    $stmt->execute([$request_id, $project_id]);
    header("Location: manage_project.php?id=$project_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Project — UTD Projects</title>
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

  <div class="page" style="max-width:740px;">
    <div class="page-header">
      <h1 class="page-title">Manage: <?= htmlspecialchars($project['title']) ?></h1>
    </div>

    <?php if ($success): ?>
      <div style="background:#dcfce7;border:1px solid #86efac;border-radius:8px;padding:1rem;margin-bottom:1rem;">
        <p style="color:#166534;font-size:0.875rem;"><?= $success ?></p>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1.25rem;">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">Edit Project Info</h2>
      <form method="POST">
        <div class="form-group">
          <label>Project Title</label>
          <input type="text" name="title" value="<?= htmlspecialchars($project['title']) ?>">
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description"><?= htmlspecialchars($project['description']) ?></textarea>
        </div>
        <div class="two-col">
          <div class="form-group">
            <label>Max Members</label>
            <input type="number" name="max_members" value="<?= $project['max_members'] ?>">
          </div>
          <div class="form-group">
            <label>Status</label>
            <select name="status">
              <option value="open" <?= $project['status'] === 'open' ? 'selected' : '' ?>>Open</option>
              <option value="full" <?= $project['status'] === 'full' ? 'selected' : '' ?>>Full</option>
              <option value="closed" <?= $project['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
          </div>
        </div>
        <button type="submit" name="update_project" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">Current Members</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($members as $m): ?>
              <tr>
                <td><?= htmlspecialchars($m['fname'] . ' ' . $m['lname']) ?></td>
                <td><?= htmlspecialchars($m['email']) ?></td>
                <td><span class="badge <?= $m['role'] === 'leader' ? 'badge-orange' : 'badge-gray' ?>"><?= ucfirst($m['role']) ?></span></td>
                <td style="font-size:0.8rem;color:var(--gray-dark);"><?= date('M j, Y', strtotime($m['joined_at'])) ?></td>
                <td>
                  <?php if ($m['user_id'] !== $_SESSION['user_id']): ?>
                    <a href="manage_project.php?id=<?= $project_id ?>&remove_member=<?= $m['user_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this member?')">Remove</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
      <h2 style="font-size:1rem;font-weight:700;color:var(--green);margin-bottom:1rem;">Incoming Requests</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Applicant</th><th>Email</th><th>Message</th><th>Sent</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php if (empty($requests)): ?>
              <tr><td colspan="6" style="text-align:center;color:#aaa;padding:1.5rem;">No requests yet.</td></tr>
            <?php else: ?>
              <?php foreach ($requests as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['fname'] . ' ' . $r['lname']) ?></td>
                  <td><?= htmlspecialchars($r['email']) ?></td>
                  <td style="max-width:200px;font-size:0.8rem;color:var(--gray-dark);"><?= htmlspecialchars(substr($r['message'], 0, 80)) ?>...</td>
                  <td style="font-size:0.8rem;color:var(--gray-dark);"><?= date('M j, Y', strtotime($r['requested_at'])) ?></td>
                  <td><span class="badge <?= $r['status'] === 'accepted' ? 'badge-green' : ($r['status'] === 'rejected' ? 'badge-red' : 'badge-yellow') ?>"><?= ucfirst($r['status']) ?></span></td>
                  <td>
                    <?php if ($r['status'] === 'pending'): ?>
                      <a href="manage_project.php?id=<?= $project_id ?>&accept=<?= $r['request_id'] ?>" class="btn btn-green btn-sm">Accept</a>
                      <a href="manage_project.php?id=<?= $project_id ?>&reject=<?= $r['request_id'] ?>" class="btn btn-danger btn-sm">Reject</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card" style="border:1px solid #fca5a5;">
      <h2 style="font-size:1rem;font-weight:700;color:#dc2626;margin-bottom:0.5rem;">Delete Project</h2>
      <p style="font-size:0.875rem;color:var(--gray-dark);margin-bottom:1rem;">This will permanently delete this project and all associated requests and members.</p>
      <a href="manage_project.php?id=<?= $project_id ?>&delete=1" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this project? This cannot be undone.')">Delete Project</a>
    </div>

  </div>
</body>
</html>