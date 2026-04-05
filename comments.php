<?php
require_once 'config.php';
$pdo = getDB();
$msg = ''; $msgType = 'success';

$allUsers = $pdo->query("SELECT user_id, username FROM users ORDER BY username")->fetchAll();
$allBlogs = $pdo->query("SELECT blog_id, title FROM blogs ORDER BY title")->fetchAll();

// CREATE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create') {
    $uid = (int)($_POST['user_id']??0);
    $bid = (int)($_POST['blog_id']??0);
    $content = trim($_POST['content']??'');
    if ($uid && $bid && $content) {
        $pdo->prepare("INSERT INTO comments (user_id, blog_id, content, comment_date) VALUES (?,?,?,NOW())")
            ->execute([$uid, $bid, $content]);
        $msg = "✓ Comment added.";
    } else { $msg = 'All fields required.'; $msgType = 'error'; }
}

// UPDATE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='update') {
    $id = (int)($_POST['comment_id']??0);
    $content = trim($_POST['content']??'');
    if ($id && $content) {
        $pdo->prepare("UPDATE comments SET content=? WHERE comment_id=?")->execute([$content,$id]);
        $msg = "✓ Comment #$id updated.";
    }
}

// DELETE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $id = (int)($_POST['comment_id']??0);
    if ($id) {
        $pdo->prepare("DELETE FROM comments WHERE comment_id=?")->execute([$id]);
        $msg = "✓ Comment #$id deleted.";
    }
}

// READ
$search = trim($_GET['search']??'');
$filterCol = in_array($_GET['filter_col']??'', ['comment_id','user_id','blog_id']) ? $_GET['filter_col'] : 'comment_id';
$where = ''; $params = [];
if ($search !== '') { $where = "WHERE CAST(c.$filterCol AS TEXT) ILIKE ?"; $params[] = "%$search%"; }

$stmt = $pdo->prepare(
    "SELECT c.comment_id, c.content, c.comment_date, c.user_id, c.blog_id,
            u.username, b.title as blog_title
     FROM comments c
     LEFT JOIN users u ON c.user_id=u.user_id
     LEFT JOIN blogs b ON c.blog_id=b.blog_id
     $where ORDER BY c.comment_id DESC"
);
$stmt->execute($params);
$comments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Forge — Comments</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-title">COMMENTS TABLE</div>
    <div class="topbar-badge"><?= count($comments) ?> records</div>
  </div>
  <div class="page-content">
    <?php if ($msg): ?>
    <div class="toast-container">
      <div class="toast <?= $msgType ?>"><span class="toast-icon"><?= $msgType==='success'?'✓':'✕' ?></span><span><?= htmlspecialchars($msg) ?></span></div>
    </div>
    <script>setTimeout(()=>document.querySelector('.toast')?.remove(),4000);</script>
    <?php endif; ?>

    <!-- CREATE -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">ADD COMMENT</div>
        <button class="btn btn-sm btn-outline" onclick="toggleSection('create-form')">Toggle</button>
      </div>
      <div class="card-body" id="create-form" style="display:none">
        <form method="POST">
          <input type="hidden" name="action" value="create">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">User *</label>
              <select name="user_id" class="form-control" required>
                <option value="">— Select User —</option>
                <?php foreach($allUsers as $u): ?>
                <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Blog Post *</label>
              <select name="blog_id" class="form-control" required>
                <option value="">— Select Blog —</option>
                <?php foreach($allBlogs as $b): ?>
                <option value="<?= $b['blog_id'] ?>"><?= htmlspecialchars($b['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Comment *</label>
            <textarea name="content" class="form-control" placeholder="Write your comment…" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary">＋ Post Comment</button>
        </form>
      </div>
    </div>

    <!-- READ -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">ALL COMMENTS</div>
        <form method="GET" class="search-wrap">
          <div class="search-input-wrap">
            <span class="search-icon">⌕</span>
            <input name="search" class="form-control" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
          </div>
          <select name="filter_col" class="filter-select">
            <option value="comment_id" <?= $filterCol==='comment_id'?'selected':'' ?>>by Comment ID</option>
            <option value="user_id"    <?= $filterCol==='user_id'   ?'selected':'' ?>>by User ID</option>
            <option value="blog_id"    <?= $filterCol==='blog_id'   ?'selected':'' ?>>by Blog ID</option>
          </select>
          <button type="submit" class="btn btn-outline btn-sm">Filter</button>
          <?php if($search): ?><a href="comments.php" class="btn btn-sm" style="background:var(--black4);color:var(--text-muted)">Clear</a><?php endif; ?>
        </form>
      </div>
      <div class="table-wrap">
        <?php if(empty($comments)): ?>
        <div class="empty-state"><div class="empty-icon">◈</div><p>No comments found</p></div>
        <?php else: ?>
        <table>
          <thead><tr><th>#ID</th><th>User</th><th>Blog</th><th>Comment</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach($comments as $c): ?>
            <tr>
              <td class="text-orange"><?= $c['comment_id'] ?></td>
              <td><?= htmlspecialchars($c['username']??'?') ?></td>
              <td class="truncate"><?= htmlspecialchars($c['blog_title']??'?') ?></td>
              <td class="truncate"><?= htmlspecialchars($c['content']) ?></td>
              <td class="text-muted"><?= $c['comment_date']?date('d M Y',strtotime($c['comment_date'])):'—' ?></td>
              <td class="td-actions">
                <button class="btn btn-xs btn-outline" onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)">Edit</button>
                <button class="btn btn-xs btn-danger" onclick="openDeleteModal(<?= $c['comment_id'] ?>)">Delete</button>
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

<!-- EDIT -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">EDIT COMMENT</div><button class="modal-close" onclick="closeModal('editModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="comment_id" id="edit_id">
      <div class="modal-body">
        <div class="diff-block"><div class="diff-label">Before</div><div class="diff-old" id="beforeContent"></div></div>
        <div class="form-group">
          <label class="form-label">Updated Content *</label>
          <textarea name="content" id="edit_content" class="form-control" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-success">✓ Update</button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">CONFIRM DELETE</div><button class="modal-close" onclick="closeModal('deleteModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="comment_id" id="del_id">
      <div class="modal-body">
        <div class="diff-block"><div class="diff-label">Deleting</div><div class="diff-old" id="del_info"></div></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
        <button type="submit" class="btn btn-danger">✕ Delete</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleSection(id){const el=document.getElementById(id);el.style.display=el.style.display==='none'?'block':'none';}
function openEditModal(c){
  document.getElementById('edit_id').value = c.comment_id;
  document.getElementById('edit_content').value = c.content;
  document.getElementById('beforeContent').textContent = c.content;
  document.getElementById('editModal').classList.add('active');
}
function openDeleteModal(id){
  document.getElementById('del_id').value=id;
  document.getElementById('del_info').textContent=`Comment #${id}`;
  document.getElementById('deleteModal').classList.add('active');
}
function closeModal(id){document.getElementById(id).classList.remove('active');}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('active');}));
</script>
</body>
</html>
