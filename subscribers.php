<?php
require_once 'config.php';
$pdo = getDB();
$msg = ''; $msgType = 'success';
$allUsers = $pdo->query("SELECT user_id, username FROM users ORDER BY username")->fetchAll();

// CREATE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create') {
    $fid = (int)($_POST['follower_id']??0);
    $aid = (int)($_POST['author_id']??0);
    $status = trim($_POST['status']??'active');
    if ($fid && $aid && $fid !== $aid) {
        $pdo->prepare("INSERT INTO subscribers (follower_id, author_id, status) VALUES (?,?,?)")
            ->execute([$fid, $aid, $status]);
        $msg = "✓ Subscription created.";
    } else { $msg = 'Follower and Author must be different valid users.'; $msgType = 'error'; }
}

// UPDATE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='update') {
    $id = (int)($_POST['subscription_id']??0);
    $status = trim($_POST['status']??'');
    if ($id && $status) {
        $pdo->prepare("UPDATE subscribers SET status=? WHERE subscription_id=?")->execute([$status,$id]);
        $msg = "✓ Subscription #$id updated.";
    }
}

// DELETE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $id = (int)($_POST['subscription_id']??0);
    if ($id) { $pdo->prepare("DELETE FROM subscribers WHERE subscription_id=?")->execute([$id]); $msg = "✓ Subscription #$id deleted."; }
}

// READ
$search = trim($_GET['search']??'');
$filterCol = in_array($_GET['filter_col']??'', ['subscription_id','follower_id','author_id','status']) ? $_GET['filter_col'] : 'status';
$where = ''; $params = [];
if ($search !== '') { $where = "WHERE CAST(s.$filterCol AS TEXT) ILIKE ?"; $params[] = "%$search%"; }

$stmt = $pdo->prepare(
    "SELECT s.subscription_id, s.status, s.follower_id, s.author_id,
            f.username as follower_name, a.username as author_name
     FROM subscribers s
     LEFT JOIN users f ON s.follower_id=f.user_id
     LEFT JOIN users a ON s.author_id=a.user_id
     $where ORDER BY s.subscription_id DESC"
);
$stmt->execute($params);
$subs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Forge — Subscribers</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-title">SUBSCRIBERS TABLE</div>
    <div class="topbar-badge"><?= count($subs) ?> records</div>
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
        <div class="card-title">NEW SUBSCRIPTION</div>
        <button class="btn btn-sm btn-outline" onclick="toggleSection('create-form')">Toggle</button>
      </div>
      <div class="card-body" id="create-form" style="display:none">
        <form method="POST">
          <input type="hidden" name="action" value="create">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Follower *</label>
              <select name="follower_id" class="form-control" required>
                <option value="">— Select Follower —</option>
                <?php foreach($allUsers as $u): ?><option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['username']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Author *</label>
              <select name="author_id" class="form-control" required>
                <option value="">— Select Author —</option>
                <?php foreach($allUsers as $u): ?><option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['username']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">＋ Subscribe</button>
        </form>
      </div>
    </div>

    <!-- READ -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">ALL SUBSCRIPTIONS</div>
        <form method="GET" class="search-wrap">
          <div class="search-input-wrap">
            <span class="search-icon">⌕</span>
            <input name="search" class="form-control" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
          </div>
          <select name="filter_col" class="filter-select">
            <option value="status"          <?= $filterCol==='status'         ?'selected':'' ?>>by Status</option>
            <option value="follower_id"     <?= $filterCol==='follower_id'    ?'selected':'' ?>>by Follower ID</option>
            <option value="author_id"       <?= $filterCol==='author_id'      ?'selected':'' ?>>by Author ID</option>
            <option value="subscription_id" <?= $filterCol==='subscription_id'?'selected':'' ?>>by Sub ID</option>
          </select>
          <button type="submit" class="btn btn-outline btn-sm">Filter</button>
          <?php if($search): ?><a href="subscribers.php" class="btn btn-sm" style="background:var(--black4);color:var(--text-muted)">Clear</a><?php endif; ?>
        </form>
      </div>
      <div class="table-wrap">
        <?php if(empty($subs)): ?>
        <div class="empty-state"><div class="empty-icon">◎</div><p>No subscriptions found</p></div>
        <?php else: ?>
        <table>
          <thead><tr><th>#ID</th><th>Follower</th><th>Author</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach($subs as $s): ?>
            <tr>
              <td class="text-orange"><?= $s['subscription_id'] ?></td>
              <td><?= htmlspecialchars($s['follower_name']??'?') ?></td>
              <td><?= htmlspecialchars($s['author_name']??'?') ?></td>
              <td><span class="badge <?= $s['status']==='active'?'badge-active':'badge-inactive' ?>"><?= $s['status'] ?></span></td>
              <td class="td-actions">
                <button class="btn btn-xs btn-outline" onclick="openEditModal(<?= htmlspecialchars(json_encode($s)) ?>)">Edit</button>
                <button class="btn btn-xs btn-danger" onclick="openDeleteModal(<?= $s['subscription_id'] ?>)">Delete</button>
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
    <div class="modal-header"><div class="modal-title">UPDATE STATUS</div><button class="modal-close" onclick="closeModal('editModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="subscription_id" id="edit_id">
      <div class="modal-body">
        <div class="diff-block"><div class="diff-label">Before</div><div class="diff-old" id="beforeContent"></div></div>
        <div class="form-group">
          <label class="form-label">New Status</label>
          <select name="status" id="edit_status" class="form-control">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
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
      <input type="hidden" name="subscription_id" id="del_id">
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
function openEditModal(s){
  document.getElementById('edit_id').value=s.subscription_id;
  document.getElementById('edit_status').value=s.status;
  document.getElementById('beforeContent').textContent=`Sub #${s.subscription_id} | ${s.follower_name} → ${s.author_name} | Status: ${s.status}`;
  document.getElementById('editModal').classList.add('active');
}
function openDeleteModal(id){document.getElementById('del_id').value=id;document.getElementById('del_info').textContent=`Subscription #${id}`;document.getElementById('deleteModal').classList.add('active');}
function closeModal(id){document.getElementById(id).classList.remove('active');}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('active');}));
</script>
</body>
</html>
