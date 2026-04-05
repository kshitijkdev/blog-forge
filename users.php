<?php
require_once 'config.php';

$pdo = getDB();
$msg  = '';
$msgType = 'success';

// ─── CREATE ─────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if ($username && $password) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, hashed_password, join_date) VALUES (?,?,NOW())"
        );
        $stmt->execute([$username, $hashed]);
        $msg = "✓ User \"$username\" created successfully.";
    } else {
        $msg = 'Username and password are required.';
        $msgType = 'error';
    }
}

// ─── UPDATE ─────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $id       = (int)($_POST['user_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    if ($id && $username) {
        $extra = '';
        $params = [$username, $id];
        if (!empty($_POST['password'])) {
            $extra = ', hashed_password = ?';
            array_splice($params, 1, 0, [password_hash($_POST['password'], PASSWORD_BCRYPT)]);
        }
        $stmt = $pdo->prepare("UPDATE users SET username = ? $extra WHERE user_id = ?");
        $stmt->execute($params);
        $msg = "✓ User #$id updated successfully.";
    }
}

// ─── DELETE ─────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['user_id'] ?? 0);
    if ($id) {
        $stmt = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$id]);
        $msg = "✓ User \"" . htmlspecialchars($row['username'] ?? "#$id") . "\" deleted.";
    }
}

// ─── READ + FILTER ───────────────────────────────────────────────────────────
$search    = trim($_GET['search'] ?? '');
$filterCol = $_GET['filter_col'] ?? 'username';
$allowed   = ['username', 'user_id'];
$filterCol = in_array($filterCol, $allowed) ? $filterCol : 'username';

$where = '';
$params = [];
if ($search !== '') {
    $where   = "WHERE CAST($filterCol AS TEXT) ILIKE ?";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare("SELECT user_id, username, join_date FROM users $where ORDER BY user_id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get single user for update preview
$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT user_id, username, join_date FROM users WHERE user_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog Forge — Users</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-wrap">
  <div class="topbar">
    <div class="topbar-title">USERS TABLE</div>
    <div class="topbar-badge"><?= count($users) ?> records</div>
  </div>

  <div class="page-content">

    <!-- Toast message -->
    <?php if ($msg): ?>
    <div class="toast-container">
      <div class="toast <?= $msgType ?>">
        <span class="toast-icon"><?= $msgType === 'success' ? '✓' : '✕' ?></span>
        <span><?= htmlspecialchars($msg) ?></span>
      </div>
    </div>
    <script>setTimeout(() => document.querySelector('.toast')?.remove(), 4000);</script>
    <?php endif; ?>

    <!-- ── CREATE CARD ─────────────────────────────────── -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">CREATE USER</div>
        <button class="btn btn-sm btn-outline" onclick="toggleSection('create-form')">Toggle</button>
      </div>
      <div class="card-body" id="create-form" <?= (($_GET['action'] ?? '') === 'create') ? '' : 'style="display:none"' ?>>
        <form method="POST">
          <input type="hidden" name="action" value="create">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Username *</label>
              <input name="username" class="form-control" placeholder="e.g. john_doe" required>
            </div>
            <div class="form-group">
              <label class="form-label">Password *</label>
              <input name="password" type="password" class="form-control" placeholder="Min 6 characters" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">＋ Create User</button>
        </form>
      </div>
    </div>

    <!-- ── READ + FILTER CARD ──────────────────────────── -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">ALL USERS</div>
        <div class="search-wrap">
          <form method="GET" class="search-wrap">
            <div class="search-input-wrap">
              <span class="search-icon">⌕</span>
              <input name="search" class="form-control" placeholder="Search users…"
                     value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="filter_col" class="filter-select">
              <option value="username" <?= $filterCol==='username'?'selected':'' ?>>by Username</option>
              <option value="user_id"  <?= $filterCol==='user_id' ?'selected':'' ?>>by User ID</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Filter</button>
            <?php if ($search): ?>
            <a href="users.php" class="btn btn-sm" style="background:var(--black4);color:var(--text-muted)">Clear</a>
            <?php endif; ?>
          </form>
        </div>
      </div>

      <div class="table-wrap">
        <?php if (empty($users)): ?>
        <div class="empty-state">
          <div class="empty-icon">◎</div>
          <p>No users found<?= $search ? " matching \"$search\"" : '' ?></p>
        </div>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>#ID</th>
              <th>Username</th>
              <th>Joined</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td class="text-orange"><?= $u['user_id'] ?></td>
              <td><?= htmlspecialchars($u['username']) ?></td>
              <td class="text-muted"><?= $u['join_date'] ? date('d M Y', strtotime($u['join_date'])) : '—' ?></td>
              <td class="td-actions">
                <button class="btn btn-xs btn-outline" onclick="openEditModal(<?= htmlspecialchars(json_encode($u)) ?>)">Edit</button>
                <button class="btn btn-xs btn-danger" onclick="openDeleteModal(<?= $u['user_id'] ?>, '<?= htmlspecialchars(addslashes($u['username'])) ?>')">Delete</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

  </div><!-- /page-content -->
</div><!-- /main-wrap -->

<!-- ── EDIT MODAL ─────────────────────────────────────── -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">UPDATE USER</div>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="user_id" id="edit_user_id">
      <div class="modal-body">
        <div class="diff-block" id="beforeBlock">
          <div class="diff-label">Before</div>
          <div id="beforeContent"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Username *</label>
          <input name="username" id="edit_username" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">New Password <span class="text-muted">(leave blank to keep)</span></label>
          <input name="password" type="password" class="form-control" placeholder="Leave blank to keep current">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-success">✓ Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- ── DELETE CONFIRM MODAL ───────────────────────────── -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">CONFIRM DELETE</div>
      <button class="modal-close" onclick="closeModal('deleteModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="user_id" id="del_user_id">
      <div class="modal-body">
        <div class="diff-block">
          <div class="diff-label">Record to be deleted</div>
          <div class="diff-old" id="del_info"></div>
        </div>
        <p style="color:var(--text-muted); font-size:13px; margin-top:12px;">
          ⚠ This action cannot be undone. Associated blogs, comments, and reactions may also be affected.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
        <button type="submit" class="btn btn-danger">✕ Delete User</button>
      </div>
    </form>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
function toggleSection(id) {
  const el = document.getElementById(id);
  el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

function openEditModal(user) {
  document.getElementById('edit_user_id').value  = user.user_id;
  document.getElementById('edit_username').value = user.username;
  document.getElementById('beforeContent').innerHTML =
    `<span class="diff-old">ID: ${user.user_id} | Username: ${user.username} | Joined: ${user.join_date || '—'}</span>`;
  document.getElementById('editModal').classList.add('active');
}

function openDeleteModal(id, username) {
  document.getElementById('del_user_id').value = id;
  document.getElementById('del_info').textContent = `User #${id} — "${username}"`;
  document.getElementById('deleteModal').classList.add('active');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('active');
}

// Close on backdrop click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('active'); });
});
</script>
</body>
</html>
