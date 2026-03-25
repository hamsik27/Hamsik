<?php
/**
 * setup.php - Run once to create the admin account
 * DELETE this file after setup is complete!
 */

require_once 'includes/db.php';

$username  = 'admin';
$password  = 'Admin@1234';
$full_name = 'مدير النظام';
$hash      = password_hash($password, PASSWORD_DEFAULT);

// Delete existing admin
$pdo->exec("DELETE FROM users WHERE username = 'admin'");

$stmt = $pdo->prepare("INSERT INTO users (username, password, full_name) VALUES (?, ?, ?)");
$stmt->execute([$username, $hash, $full_name]);

echo '<!DOCTYPE html><html dir="rtl" lang="ar"><head>
<meta charset="UTF-8">
<title>الإعداد</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>
  body{font-family:Cairo,sans-serif;background:#0f172a;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
  .box{background:#1e293b;padding:40px;border-radius:16px;text-align:center;max-width:420px}
  h2{color:#10b981;margin-bottom:20px}
  .info{background:#0f172a;border-radius:10px;padding:16px;margin:16px 0;text-align:right}
  .info p{margin:6px 0;font-size:14px;color:#94a3b8}
  .info span{color:#fff;font-weight:700}
  .warn{color:#f59e0b;font-size:13px;margin-top:16px}
  a{display:inline-block;margin-top:20px;background:#10b981;color:#fff;padding:10px 28px;border-radius:8px;text-decoration:none;font-weight:700}
  a:hover{background:#059669}
</style>
</head><body>
<div class="box">
  <h2>✅ تم الإعداد بنجاح!</h2>
  <div class="info">
    <p>اسم المستخدم: <span>' . htmlspecialchars($username) . '</span></p>
    <p>كلمة المرور: <span>' . htmlspecialchars($password) . '</span></p>
  </div>
  <p class="warn">⚠️ احذف ملف setup.php فوراً بعد تسجيل الدخول!</p>
  <a href="admin/login.php">تسجيل الدخول ←</a>
</div>
</body></html>';
