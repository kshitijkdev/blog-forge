<?php
$current = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="sidebar">
  <div class="sidebar-brand">
    <span class="logo-mark">BLOG FORGE</span>
    <span class="logo-sub">DB Manager</span>
  </div>

  <div class="sidebar-section-label">Navigation</div>
  <nav>
    <a href="index.php" class="<?= $current === 'index' ? 'active' : '' ?>">
      <span class="nav-icon">⊞</span> Dashboard
    </a>
  </nav>

  <div class="sidebar-section-label">Tables</div>
  <nav>
    <a href="users.php" class="<?= $current === 'users' ? 'active' : '' ?>">
      <span class="nav-icon">◉</span> Users
    </a>
    <a href="blogs.php" class="<?= $current === 'blogs' ? 'active' : '' ?>">
      <span class="nav-icon">▣</span> Blogs
    </a>
    <a href="comments.php" class="<?= $current === 'comments' ? 'active' : '' ?>">
      <span class="nav-icon">◈</span> Comments
    </a>
    <a href="subscribers.php" class="<?= $current === 'subscribers' ? 'active' : '' ?>">
      <span class="nav-icon">◎</span> Subscribers
    </a>
    <a href="reactions.php" class="<?= $current === 'reactions' ? 'active' : '' ?>">
      <span class="nav-icon">◆</span> Reactions
    </a>
  </nav>

  <div class="sidebar-footer">
    Blog Forge v1.0<br>
    PostgreSQL • PHP
  </div>
</div>
