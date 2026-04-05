<?php
require_once 'config.php';

function safeCount(string $table): int {
    try { $pdo = getDB(); return (int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn(); }
    catch (Exception $e) { return 0; }
}

$counts = [
    'users'       => safeCount('users'),
    'blogs'       => safeCount('blogs'),
    'comments'    => safeCount('comments'),
    'subscribers' => safeCount('subscribers'),
    'reactions'   => safeCount('reactions'),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Forge — Dashboard</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-title">Dashboard</div>
    <div class="topbar-badge">PostgreSQL Live</div>
  </div>

  <div class="page-content">

    <!-- Hero -->
    <div class="dashboard-hero">
      <div class="hero-bg-text">FORGE</div>
      <div class="hero-eyebrow">Database Management Interface</div>
      <div class="hero-title">Blog <em>Forge</em></div>
      <div class="hero-sub">Full CRUD operations across all 5 tables — Users, Blogs, Comments, Subscribers &amp; Reactions</div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <a href="users.php" class="stat-card">
        <div class="stat-label">Users</div>
        <div class="stat-value"><?= $counts['users'] ?></div>
        <div class="stat-sub">Registered accounts</div>
      </a>
      <a href="blogs.php" class="stat-card">
        <div class="stat-label">Blogs</div>
        <div class="stat-value"><?= $counts['blogs'] ?></div>
        <div class="stat-sub">Published posts</div>
      </a>
      <a href="comments.php" class="stat-card">
        <div class="stat-label">Comments</div>
        <div class="stat-value"><?= $counts['comments'] ?></div>
        <div class="stat-sub">User interactions</div>
      </a>
      <a href="subscribers.php" class="stat-card">
        <div class="stat-label">Subscribers</div>
        <div class="stat-value"><?= $counts['subscribers'] ?></div>
        <div class="stat-sub">Followers tracked</div>
      </a>
      <a href="reactions.php" class="stat-card">
        <div class="stat-label">Reactions</div>
        <div class="stat-value"><?= $counts['reactions'] ?></div>
        <div class="stat-sub">Likes &amp; responses</div>
      </a>
    </div>

    <!-- Quick Actions -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Quick Actions</div>
      </div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;">
          <a href="users.php?action=create"       class="btn btn-outline" style="justify-content:center">＋ New User</a>
          <a href="blogs.php?action=create"        class="btn btn-outline" style="justify-content:center">＋ New Blog Post</a>
          <a href="comments.php?action=create"     class="btn btn-outline" style="justify-content:center">＋ New Comment</a>
          <a href="subscribers.php?action=create"  class="btn btn-outline" style="justify-content:center">＋ New Subscriber</a>
          <a href="reactions.php?action=create"    class="btn btn-outline" style="justify-content:center">＋ New Reaction</a>
        </div>
      </div>
    </div>

    <!-- Schema Overview -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Schema Overview</div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Table</th><th>Primary Key</th><th>Key Columns</th><th>Records</th><th>Manage</th></tr>
          </thead>
          <tbody>
            <tr>
              <td class="text-orange">users</td>
              <td class="font-mono">user_id</td>
              <td class="text-muted">username, hashed_password, join_date</td>
              <td><?= $counts['users'] ?></td>
              <td><a href="users.php" class="btn btn-xs btn-outline">Open →</a></td>
            </tr>
            <tr>
              <td class="text-orange">blogs</td>
              <td class="font-mono">blog_id</td>
              <td class="text-muted">creator_id, title, content, publish_date</td>
              <td><?= $counts['blogs'] ?></td>
              <td><a href="blogs.php" class="btn btn-xs btn-outline">Open →</a></td>
            </tr>
            <tr>
              <td class="text-orange">comments</td>
              <td class="font-mono">comment_id</td>
              <td class="text-muted">user_id, blog_id, content, comment_date</td>
              <td><?= $counts['comments'] ?></td>
              <td><a href="comments.php" class="btn btn-xs btn-outline">Open →</a></td>
            </tr>
            <tr>
              <td class="text-orange">subscribers</td>
              <td class="font-mono">subscription_id</td>
              <td class="text-muted">follower_id, author_id, status</td>
              <td><?= $counts['subscribers'] ?></td>
              <td><a href="subscribers.php" class="btn btn-xs btn-outline">Open →</a></td>
            </tr>
            <tr>
              <td class="text-orange">reactions</td>
              <td class="font-mono">reaction_id</td>
              <td class="text-muted">user_id, target_id, target_type, type</td>
              <td><?= $counts['reactions'] ?></td>
              <td><a href="reactions.php" class="btn btn-xs btn-outline">Open →</a></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
</body>
</html>
