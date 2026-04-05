<?php
require_once 'config.php';
$pdo = getDB();
$msg = ''; $msgType = 'success';
$allUsers = $pdo->query("SELECT user_id, username FROM users ORDER BY username")->fetchAll();

// CREATE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create') {
    $uid = (int)($_POST['user_id']??0);
    $tid = (int)($_POST['target_id']??0);
    $ttype = trim($_POST['target_type']??'');
    $type = trim($_POST['type']??'');
    if ($uid && $tid && $ttype && $type) {
        $pdo->prepare("INSERT INTO reactions (user_id, target_id, target_type, type) VALUES (?,?,?,?)")
            ->execute([$uid, $tid, $ttype, $type]);
        $msg = "✓ Reaction added.";
    } else { $msg = 'All fields required.'; $msgType = 'error'; }
}

// UPDATE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='update') {
    $id = (int)($_POST['reaction_id']??0);
    $type = trim($_POST['type']??'');
    if ($id && $type) {
        $pdo->prepare("UPDATE reactions SET type=? WHERE reaction_id=?")->execute([$type,$id]);
        $msg = "✓ Reaction #$id updated.";
    }
}

// DELETE
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $id = (int)($_POST['reaction_id']??0);
    if ($id) { $pdo->prepare("DELETE FROM reactions WHERE reaction_id=?")->execute([$id]); $msg = "✓ Reaction #$id deleted."; }
}

// READ
$search = trim($_GET['search']??'');
$filterCol = in_array($_GET['filter_col']??'', ['reaction_id','user_id','target_id','target_type','type']) ? $_GET['filter_col'] : 'type';
$where = ''; $params = [];
if ($search !== '') { $where = "WHERE CAST(r.$filterCol AS TEXT) ILIKE ?"; $params[] = "%$search%"; }

$stmt = $pdo->prepare(
    "SELECT r.reaction_id, r.target_id, r.target_type, r.type, r.user_id, u.username
     FROM reactions r
     LEFT JOIN users u ON r.user_id=u.user_id
     $where ORDER BY r.reaction_id DESC"
);
$stmt->execute($params);
$reactions = $stmt->fetchAll();
$types = ['like','love','haha','wow','sad','angry'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Forge — Reactions</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-title">REACTIONS TABLE</div>
    <div class="topbar-badge"><?= count($reactions) ?> records</div>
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
        <div class="card-title">ADD REACTION</div>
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
                <?php foreach($allUsers as $u): ?><option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['username']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Target ID *</label>
              <input name="target_id" type="number" class="form-control" placeholder="Blog/Comment ID" required>
            </div>
            <div class="form-group">
              <label class="form-label">Target Type *</label>
              <select name="target_type" class="form-control" required>
                <option value="">— Select —</option>
                <option value="blog">Blog</option>
                <option value="comment">Comment</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Reaction Type *</label>
              <select name="type" class="form-control" required>
                <option value="">— Select —</option>
                <?php foreach($types as $t): ?><option value="<?= $t ?>"><?= ucfirst($t) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">＋ Add Reaction</button>
        </form>
      </div>
    </div>

    <!-- READ -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">ALL REACTIONS</div>
        <form method="GET" class="search-wrap">
          <div class="search-input-wrap">
            <span class="search-icon">⌕</span>
            <input name="search" class="form-control" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
          </div>
          <select name="filter_col" class="filter-select">
            <option value="type"        <?= $filterCol==='type'       ?'selected':'' ?>>by Type</option>
            <option value="target_type" <?= $filterCol==='target_type'?'selected':'' ?>>by Target Type</option>
            <option value="user_id"     <?= $filterCol==='user_id'    ?'selected':'' ?>>by User ID</option>
            <option value="target_id"   <?= $filterCol==='target_id'  ?'selected':'' ?>>by Target ID</option>
          </select>
          <button type="submit" class="btn btn-outline btn-sm">Filter</button>
          <?php if($search): ?><a href="reactions.php" class="btn btn-sm" style="background:var(--black4);color:var(--text-muted)">Clear</a><?php endif; ?>
        </form>
      </div>
      <div class="table-wrap">
        <?php if(empty($reactions)): ?>
        <div class="empty-state"><div class="empty-icon">◆</div><p>No reactions found</p></div>
        <?php else: ?>
        <table>
          <thead><tr><th>#ID</th><th>User</th><th>Target</th><th>Target Type</th><th>Type</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach($reactions as $r): ?>
            <tr>
              <td class="text-orange"><?= $r['reaction_id'] ?></td>
              <td><?= htmlspecialchars($r['username']??'?') ?></td>
              <td>#<?= $r['target_id'] ?></td>
              <td><span class="badge badge-orange"><?= htmlspecialchars($r['target_type']) ?></span></td>
              <td><?= htmlspecialchars($r['type']) ?></td>
              <td class="td-actions">
                <button class="btn btn-xs btn-outline" onclick="openEditModal(<?= htmlspecialchars(json_encode($r)) ?>)">Edit</button>
                <button class="btn btn-xs btn-danger" onclick="openDeleteModal(<?= $r['reaction_id'] ?>)">Delete</button>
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
    <div class="modal-header"><div class="modal-title">EDIT REACTION</div><button class="modal-close" onclick="closeModal('editModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="reaction_id" id="edit_id">
      <div class="modal-body">
        <div class="diff-block"><div class="diff-label">Before</div><div class="diff-old" id="beforeContent"></div></div>
        <div class="form-group">
          <label class="form-label">New Reaction Type</label>
          <select name="type" id="edit_type" class="form-control">
            <?php foreach($types as $t): ?><option value="<?= $t ?>"><?= ucfirst($t) ?></option><?php endforeach; ?>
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
      <input type="hidden" name="reaction_id" id="del_id">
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
function openEditModal(r){
  document.getElementById('edit_id').value=r.reaction_id;
  document.getElementById('edit_type').value=r.type;
  document.getElementById('beforeContent').textContent=`Reaction #${r.reaction_id} | ${r.type} on ${r.target_type} #${r.target_id} by ${r.username}`;
  document.getElementById('editModal').classList.add('active');
}
function openDeleteModal(id){document.getElementById('del_id').value=id;document.getElementById('del_info').textContent=`Reaction #${id}`;document.getElementById('deleteModal').classList.add('active');}
function closeModal(id){document.getElementById(id).classList.remove('active');}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('active');}));
</script>
</body>
</html>
