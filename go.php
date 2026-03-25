<?php
/**
 * go.php
 * Redirect handler for QR codes
 * Usage: /go.php?id=short_code  OR  /go.php?id=123 (numeric ID)
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    header('Location: ' . BASE_URL);
    exit;
}

// Try by short_code first, then by numeric id
if (is_numeric($id)) {
    $stmt = $pdo->prepare("SELECT * FROM qr_links WHERE id = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([(int)$id]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM qr_links WHERE short_code = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$id]);
}

$link = $stmt->fetch();

if (!$link) {
    // Show friendly 404
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html dir="rtl" lang="ar">
    <head>
      <meta charset="UTF-8">
      <title>الرابط غير موجود</title>
      <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
      <style>
        body{font-family:Cairo,sans-serif;background:#0b1120;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}
        .box{text-align:center;max-width:420px}
        .icon{font-size:72px;margin-bottom:20px;opacity:.5}
        h1{font-size:28px;font-weight:800;margin-bottom:10px}
        p{color:#64748b;font-size:15px;margin-bottom:28px}
        a{display:inline-block;background:linear-gradient(135deg,#06d6a0,#05b88a);color:#0b1120;padding:12px 30px;border-radius:99px;font-weight:700;font-size:14px;text-decoration:none}
      </style>
    </head>
    <body>
      <div class="box">
        <div class="icon">🔍</div>
        <h1>رابط QR غير موجود</h1>
        <p>هذا الرابط غير موجود أو تم تعطيله. تحقق من صحة الرمز وحاول مجدداً.</p>
        <a href="<?= BASE_URL ?>">العودة للرئيسية</a>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Log the visit
try {
    $logStmt = $pdo->prepare(
        "INSERT INTO qr_logs (qr_id, ip_address, user_agent, referer) VALUES (?, ?, ?, ?)"
    );
    $logStmt->execute([
        $link['id'],
        getClientIP(),
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        substr($_SERVER['HTTP_REFERER'] ?? '', 0, 500),
    ]);

    // Increment click counter
    $pdo->prepare("UPDATE qr_links SET clicks = clicks + 1 WHERE id = ?")->execute([$link['id']]);
} catch (PDOException $e) {
    // Logging failure should not block redirect
}

// Redirect
$url = $link['destination_url'];
if (!preg_match('/^https?:\/\//i', $url)) {
    $url = 'https://' . $url;
}

header('Location: ' . $url, true, 302);
exit;
