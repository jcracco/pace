<?php
require_once __DIR__ . '/bootstrap.php';

// Access via ?token=ADMIN_TOKEN  OR  via logged-in admin session
$tokenOk = defined('ADMIN_TOKEN') && ($_GET['token'] ?? '') === ADMIN_TOKEN;

$sessionOk = false;
if (!$tokenOk) {
    start_session();
    if (isset($_SESSION['user_id'])) {
        $stmt = get_db()->prepare('SELECT is_admin FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        $sessionOk = $row && (int)$row['is_admin'] === 1;
    }
}

if (!$tokenOk && !$sessionOk) {
    http_response_code(403);
    exit('Forbidden');
}

$currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

$message = '';
$messageOk = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user_id'])) {
        $deleteId = (int)$_POST['delete_user_id'];
        if ($deleteId === $currentUserId) {
            $message = 'You cannot delete your own account.';
        } else {
            get_db()->prepare('DELETE FROM users WHERE id = ?')->execute([$deleteId]);
            $message   = 'User deleted.';
            $messageOk = true;
        }
    } elseif (isset($_POST['reset_password_user_id'])) {
        $resetId = (int)$_POST['reset_password_user_id'];
        $newPwd  = $_POST['new_password'] ?? '';
        if (strlen($newPwd) >= 8) {
            $hash = password_hash($newPwd, PASSWORD_DEFAULT);
            get_db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $resetId]);
            $message   = 'Password updated.';
            $messageOk = true;
        } else {
            $message = 'New password must be at least 8 characters.';
        }
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $isAdmin  = isset($_POST['is_admin']) ? 1 : 0;
        if ($username && strlen($password) >= 8) {
            $existing = get_db()->prepare('SELECT id FROM users WHERE username = ?');
            $existing->execute([$username]);
            if ($existing->fetch()) {
                $message = "Username '{$username}' is already taken — choose a different one.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    get_db()->prepare('INSERT INTO users (username, password_hash, is_admin) VALUES (?, ?, ?)')
                            ->execute([$username, $hash, $isAdmin]);
                    $message   = "User '{$username}' created" . ($isAdmin ? ' (admin)' : '') . '.';
                    $messageOk = true;
                } catch (Exception $e) {
                    $message = 'Could not create user. Please try again.';
                }
            }
        } else {
            $message = 'Username required and password must be at least 8 characters.';
        }
    }
}

$users = get_db()->query('SELECT id, username, is_admin, created_at FROM users ORDER BY id ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PACE — User Management</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div style="max-width:520px;margin:60px auto;padding:0 20px;">
  <div style="font-family:monospace;font-size:22px;font-weight:700;margin-bottom:4px;">PACE</div>
  <div style="color:var(--text-muted);font-size:13px;margin-bottom:32px;">User Management</div>

  <?php if ($message): ?>
    <div class="<?php echo $messageOk ? 'success-msg' : 'error-msg'; ?>" style="margin-bottom:20px;"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <div class="card" style="margin-bottom:24px;">
    <div class="card-title">Create User</div>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Username</label>
        <input class="form-input" name="username" type="text" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password (min 8 chars)</label>
        <input class="form-input" name="password" type="password" minlength="8" required>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:8px;">
        <input type="checkbox" name="is_admin" id="is_admin" value="1" style="width:auto;margin:0;">
        <label for="is_admin" class="form-label" style="margin:0;cursor:pointer;">Admin — can access this page and manage users</label>
      </div>
      <button class="btn btn-primary" type="submit">Create User</button>
    </form>
  </div>

  <div class="card">
    <div class="card-title">Existing Users</div>
    <?php foreach ($users as $u): ?>
      <?php $isSelf = (int)$u['id'] === $currentUserId; ?>
      <div style="border-bottom:1px solid var(--border);">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;font-size:13px;">
          <div>
            <strong><?php echo htmlspecialchars($u['username']); ?></strong>
            <?php if ((int)$u['is_admin']): ?>
              <span style="display:inline-block;margin-left:8px;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:600;background:var(--accent);color:#fff;vertical-align:middle;">ADMIN</span>
            <?php endif; ?>
          </div>
          <div style="display:flex;align-items:center;gap:8px;">
            <span style="color:var(--text-muted);font-size:11px;margin-right:8px;"><?php echo htmlspecialchars($u['created_at']); ?></span>
            <button type="button" class="btn btn-sm" style="width:46px;" onclick="toggleReset(<?php echo (int)$u['id']; ?>)">Pwd</button>
            <?php if ($isSelf): ?>
              <span style="display:inline-block;width:58px;text-align:center;padding:2px 0;border-radius:4px;font-size:11px;border:1px solid var(--border);color:var(--text-muted);">you</span>
            <?php else: ?>
              <form method="POST" style="margin:0;" onsubmit="return confirmDelete(this, <?php echo htmlspecialchars(json_encode($u['username'])); ?>)">
                <input type="hidden" name="delete_user_id" value="<?php echo (int)$u['id']; ?>">
                <button class="btn btn-sm" type="submit" style="width:58px;color:var(--danger);border-color:var(--danger);">Delete</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
        <div id="reset-<?php echo (int)$u['id']; ?>" style="display:none;padding-bottom:10px;">
          <form method="POST" style="display:flex;gap:8px;align-items:center;">
            <input type="hidden" name="reset_password_user_id" value="<?php echo (int)$u['id']; ?>">
            <input class="form-input" type="password" name="new_password" placeholder="New password (min 8 chars)" minlength="8" required style="flex:1;margin:0;">
            <button class="btn btn-primary btn-sm" type="submit" style="white-space:nowrap;flex-shrink:0;">Set Password</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($users)): ?>
      <div style="color:var(--text-muted);font-size:13px;">No users yet.</div>
    <?php endif; ?>
  </div>
</div>
<script>
function confirmDelete(form, username) {
  const entered = prompt('Type the username to confirm deletion:\n\n' + username);
  if (entered === null) return false;
  if (entered !== username) {
    alert('Username did not match — deletion cancelled.');
    return false;
  }
  return true;
}
function toggleReset(id) {
  const el = document.getElementById('reset-' + id);
  el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
</body>
</html>
