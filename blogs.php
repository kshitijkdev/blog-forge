<?php
require_once 'config.php';
$pdo = getDB();
$msg = ''; $msgType = 'success';
define('DB_PASSWORD', 'postgres');
// Fetch users for dropdown
$allUsers = $pdo->query("SELECT user_id, username FROM users ORDER BY username")->fetchAll();

// ─── CREATE ──────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action']??'') === 'create') {
    $title = trim($_POST['title']??'');
    $content = trim($_POST['content']??'');
    $creator = (int)($_POST['creator_id']??0);
    if ($title && $content && $creator) {
        $pdo->prepare("INSERT INTO blogs (creator_id, title, content, publish_date) VALUES (?,?,?,NOW())")
            ->execute([$creator, $title, $content]);
        $msg = "✓ Blog \"$title\" created successfully.";
    } else { $msg = 'All fields required.'; $msgType = 'error'; }
}

// ─── UPDATE ──────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action']??'') === 'update') {
    $id = (int)($_POST['blog_id']??0);
    $title = trim($_POST['title']??'');
    $content = trim($_POST['content']??'');
    if ($id && $title) {
        $pdo->prepare("UPDATE blogs SET title=?, content=? WHERE blog_id=?")
            ->execute([$title, $content, $id]);
        $msg = "✓ Blog #$id updated.";
    }
}

// ─── DELETE ──────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action']??'') === 'delete') {
    $id = (int)($_POST['blog_id']??0);
    if ($id) {
        $row = $pdo->prepare("SELECT title FROM blogs WHERE blog_id=?");
        $row->execute([$id]);
        $title = $row->fetchColumn();
        $pdo->prepare("DELETE FROM blogs WHERE blog_id=?")->execute([$id]);
        $msg = "✓ Blog \"".htmlspecialchars($title)."\" deleted.";
    }
}

// ─── READ + FILTER ────────────────────────────────────────────────────────────
$search = trim($_GET['search']??'');
$filterCol = $_GET['filter_col']??'title';
$allowed = ['title','blog_id','creator_id'];
$filterCol = in_array($filterCol, $allowed) ? $filterCol : 'title';

$where = ''; $params = [];
if ($search !== '') {
    $where = "WHERE CAST(b.$filterCol AS TEXT) ILIKE ?";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare(
    "SELECT b.blog_id, b.title, b.content, b.publish_date, b.creator_id, u.username as author
     FROM blogs b
     LEFT JOIN users u ON b.creator_id = u.user_id
     $where ORDER BY b.blog_id DESC"
);
$stmt->execute($params);
$blogs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Forge — Blogs</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-title">BLOGS TABLE</div>
    <div class="topbar-badge"><?= count($blogs) ?> records</div>
  </div>

  <div class="page-content">

    <?php if ($msg): ?>
    <div class="toast-container">
      <div class="toast <?= $msgType ?>">
        <span class="toast-icon"><?= $msgType==='success'?'✓':'✕' ?></span>
        <span><?= htmlspecialchars($msg) ?></span>
      </div>
    </div>
    <script>setTimeout(()=>document.querySelector('.toast')?.remove(),4000);</script>
    <?php endif; ?>

    <!-- CREATE -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">CREATE BLOG POST</div>
        <button class="btn btn-sm btn-outline" onclick="toggleSection('create-form')">Toggle</button>
      </div>
      <div class="card-body" id="create-form" <?= (($_GET['action']??'')==='create')?'':'style="display:none"' ?>>
        <form method="POST">
          <input type="hidden" name="action" value="create">
          <div class="form-group">
            <label class="form-label">Author (Creator) *</label>
            <select name="creator_id" class="form-control" required>
              <option value="">— Select Author —</option>
              <?php foreach ($allUsers as $u): ?>
              <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Title *</label>
            <input name="title" class="form-control" placeholder="Blog post title" required>
          </div>
          <div class="form-group">
            <label class="form-label">Content *</label>
            <textarea name="content" class="form-control" placeholder="Write your blog content here…" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary">＋ Publish Blog</button>
        </form>
      </div>
    </div>

    <!-- READ + FILTER -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">ALL BLOGS</div>
        <form method="GET" class="search-wrap">
          <div class="search-input-wrap">
            <span class="search-icon">⌕</span>
            <input name="search" class="form-control" placeholder="Search blogs…"
                   value="<?= htmlspecialchars($search) ?>">
          </div>
          <select name="filter_col" class="filter-select">
            <option value="title"      <?= $filterCol==='title'     ?'selected':'' ?>>by Title</option>
            <option value="blog_id"    <?= $filterCol==='blog_id'   ?'selected':'' ?>>by Blog ID</option>
            <option value="creator_id" <?= $filterCol==='creator_id'?'selected':'' ?>>by Creator ID</option>
          </select>
          <button type="submit" class="btn btn-outline btn-sm">Filter</button>
          <?php if ($search): ?><a href="blogs.php" class="btn btn-sm" style="background:var(--black4);color:var(--text-muted)">Clear</a><?php endif; ?>
        </form>
      </div>
      <div class="table-wrap">
        <?php if (empty($blogs)): ?>
        <div class="empty-state"><div class="empty-icon">▣</div><p>No blogs found</p></div>
        <?php else: ?>
        <table>
          <thead><tr><th>#ID</th><th>Title</th><th>Author</th><th>Published</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($blogs as $b): ?>
            <tr>
              <td class="text-orange"><?= $b['blog_id'] ?></td>
              <td class="truncate"><?= htmlspecialchars($b['title']) ?></td>
              <td><span class="badge badge-orange"><?= htmlspecialchars($b['author'] ?? 'Unknown') ?></span></td>
              <td class="text-muted"><?= $b['publish_date'] ? date('d M Y', strtotime($b['publish_date'])) : '—' ?></td>
              <td class="td-actions">
                <button class="btn btn-xs btn-outline" onclick="openEditModal(<?= htmlspecialchars(json_encode($b)) ?>)">Edit</button>
                <button class="btn btn-xs btn-danger" onclick="openDeleteModal(<?= $b['blog_id'] ?>, '<?= htmlspecialchars(addslashes($b['title'])) ?>')">Delete</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">UPDATE BLOG</div>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="blog_id" id="edit_blog_id">
      <div class="modal-body">
        <div class="diff-block">
          <div class="diff-label">Before</div>
          <div class="diff-old" id="beforeContent"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input name="title" id="edit_title" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Content *</label>
          <textarea name="content" id="edit_content" class="form-control" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-success">✓ Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE MODAL -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">CONFIRM DELETE</div>
      <button class="modal-close" onclick="closeModal('deleteModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="blog_id" id="del_blog_id">
      <div class="modal-body">
        <div class="diff-block">
          <div class="diff-label">Record to be deleted</div>
          <div class="diff-old" id="del_info"></div>
        </div>
        <p style="color:var(--text-muted);font-size:13px;margin-top:12px;">⚠ All comments and reactions linked to this blog will also be removed.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
        <button type="submit" class="btn btn-danger">✕ Delete Blog</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleSection(id){const el=document.getElementById(id);el.style.display=el.style.display==='none'?'block':'none';}
function openEditModal(b){
  document.getElementById('edit_blog_id').value = b.blog_id;
  document.getElementById('edit_title').value   = b.title;
  document.getElementById('edit_content').value = b.content;
  document.getElementById('beforeContent').textContent = `Blog #${b.blog_id}: ${b.title}`;
  document.getElementById('editModal').classList.add('active');
}
function openDeleteModal(id,title){
  document.getElementById('del_blog_id').value = id;
  document.getElementById('del_info').textContent = `Blog #${id} — "${title}"`;
  document.getElementById('deleteModal').classList.add('active');
}
function closeModal(id){document.getElementById(id).classList.remove('active');}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('active');}));
</script>
</body>
</html>
