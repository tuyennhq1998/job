<?php
require_once __DIR__ . '/config/database.php';

$action  = $_POST['action']  ?? '';
$newuser = trim($_POST['newuser'] ?? 'admin');
$newpass = trim($_POST['newpass'] ?? '');

$message = '';

if ($action === 'reset' && $newpass) {
    $hash = password_hash($newpass, PASSWORD_DEFAULT);

    // Kiểm tra xem user đã tồn tại chưa
    $check = $pdo->prepare("SELECT id FROM seo_accounts WHERE username = ?");
    $check->execute([$newuser]);

    if ($check->fetch()) {
        // Update password
        $pdo->prepare("UPDATE seo_accounts SET password = ?, status = 'active' WHERE username = ?")
            ->execute([$hash, $newuser]);
        $message = "✅ Đã reset password cho tài khoản <b>$newuser</b>";
    } else {
        // Tạo mới
        $pdo->prepare("INSERT INTO seo_accounts (username, password, full_name, status, created_at) VALUES (?, ?, 'Admin', 'active', NOW())")
            ->execute([$newuser, $hash]);
        $message = "✅ Đã tạo tài khoản mới <b>$newuser</b>";
    }
}

// Liệt kê tài khoản hiện có
$accounts = [];
try {
    $accounts = $pdo->query("SELECT id, username, full_name, status, last_login FROM seo_accounts ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Reset Admin Password</title>
<style>
  body { font-family: sans-serif; max-width: 600px; margin: 60px auto; background: #f5f5f5; }
  .box { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 12px rgba(0,0,0,.1); }
  h2 { margin-top: 0; color: #333; }
  input { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; font-size: 15px; }
  button { width: 100%; padding: 12px; background: #00918d; color: #fff; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; margin-top: 6px; }
  button:hover { background: #007a77; }
  .msg { padding: 12px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 6px; margin-bottom: 16px; color: #155724; }
  table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px; }
  th, td { padding: 8px 10px; border: 1px solid #dee2e6; text-align: left; }
  th { background: #f8f9fa; }
  .warn { margin-top: 20px; padding: 10px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 6px; font-size: 13px; color: #856404; }
</style>
</head>
<body>
<div class="box">
  <h2>🔑 Reset Admin Password</h2>

  <?php if ($message): ?>
    <div class="msg"><?= $message ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="action" value="reset">
    <label>Tên đăng nhập</label>
    <input type="text" name="newuser" value="<?= htmlspecialchars($newuser) ?>" placeholder="admin" required>
    <label>Mật khẩu mới</label>
    <input type="password" name="newpass" placeholder="Nhập mật khẩu mới" required>
    <button type="submit">Reset / Tạo tài khoản</button>
  </form>

  <?php if ($accounts): ?>
  <table>
    <tr><th>ID</th><th>Username</th><th>Full name</th><th>Status</th><th>Last login</th></tr>
    <?php foreach ($accounts as $a): ?>
    <tr>
      <td><?= $a['id'] ?></td>
      <td><?= htmlspecialchars($a['username']) ?></td>
      <td><?= htmlspecialchars($a['full_name']) ?></td>
      <td><?= $a['status'] ?></td>
      <td><?= $a['last_login'] ?? '-' ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <div class="warn">⚠️ <b>Xóa file này ngay sau khi dùng xong!</b><br>
  Đường dẫn: <code>blog/reset-admin.php</code></div>
</div>
</body>
</html>
