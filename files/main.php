<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
require 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$skill = isset($_GET['skill']) ? $_GET['skill'] : '';

$sql = "SELECT p.*, u.fname, u.lname,
        (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.project_id) as member_count
        FROM projects p
        LEFT JOIN users u ON p.creator_id = u.user_id
        WHERE 1=1";

$params = [];

if ($search) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Explore — UTD Projects</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <nav>
    <a href="main.php" class="nav-logo">UTD <span>Projects</span></a>
    <ul class="nav-links">
      <li><a href="main.php" class="active">Explore</a></li>
      <li><a href="create_project.php">+ New Project</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="logout.php" class="btn-nav">Sign Out</a></li>
    </ul>
  </nav>

  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Browse Projects</h1>
      <p class="page-sub">Find a project to join or create your own.</p>
      <div style="margin-top:1rem;">
        <a href="create_project.php" class="btn btn-primary">+ Create Project</a>
      </div>
    </div>

    <form method="GET" action="main.php">
      <div class="filter-bar">
        <input type="text" name="search" placeholder="Search projects..." value="<?= htmlspecialchars($search) ?>" style="flex:1;max-width:340px;">
        <select name="status">
          <option value="">All Statuses</option>
          <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
          <option value="full" <?= $status === 'full' ? 'selected' : '' ?>>Full</option>
          <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Closed</option>
        </select>
        <button type="submit" class="btn btn-secondary">Search</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Project Title</th>
            <th>Creator</th>
            <th>Members</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($projects)): ?>
            <tr><td colspan="5" style="text-align:center;color:#aaa;padding:2rem;">No projects found.</td></tr>
          <?php else: ?>
            <?php foreach ($projects as $p): ?>
              <tr>
                <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
                <td><?= htmlspecialchars($p['fname'] . ' ' . $p['lname']) ?></td>
                <td><?= $p['member_count'] ?> / <?= $p['max_members'] ?></td>
                <td><span class="badge <?= $p['status'] === 'open' ? 'badge-green' : ($p['status'] === 'full' ? 'badge-yellow' : 'badge-gray') ?>"><?= ucfirst($p['status']) ?></span></td>
                <td><a href="project_detail.php?id=<?= $p['project_id'] ?>" class="btn btn-secondary btn-sm">View</a></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</body>
</html>