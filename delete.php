<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo "<script>window.location='/qr_manager/admin/dashboard.php';</script>";

exit;

}

$stmt = $pdo->prepare("SELECT * FROM qr_links WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$link = $stmt->fetch();

if (!$link) {
    setFlash('error', 'رمز QR غير موجود.');
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

// Confirmed delete via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $pdo->prepare("DELETE FROM qr_links WHERE id = ?")->execute([$id]);
    setFlash('success', 'تم حذف رمز QR بنجاح.');
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

// Quick delete via GET with onclick confirm (from dashboard)
// If no POST confirm, show confirmation page
$pageTitle = 'حذف رمز QR';
$pageDesc  = 'تأكيد الحذف';
$activeNav = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
$goUrl = BASE_URL . '/go.php?id=' . $link['short_code'];
?>

<div class="confirm-page">
  <div class="confirm-card">
    <div class="confirm-icon">🗑️</div>
    <h2>حذف رمز QR</h2>
    <p>
      هل أنت متأكد من حذف الرمز التالي؟<br>
      لا يمكن التراجع عن هذه العملية.
    </p>

    <!-- QR Info -->
    <div style="background:var(--bg-input);border:1px solid var(--border);border-radius:12px;padding:16px;margin-bottom:24px;text-align:right">
      <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
        <div style="background:white;padding:6px;border-radius:8px;flex-shrink:0">
          <img src="https://api.qrserver.com/v1/create-qr-code/?size=70x70&data=<?= urlencode($goUrl) ?>&margin=4"
               alt="QR" width="70" height="70">
        </div>
        <div style="flex:1;min-width:0">
          <div style="font-size:15px;font-weight:700;color:#fff;margin-bottom:4px"><?= clean($link['title']) ?></div>
          <div style="font-size:12px;color:#64748b;direction:ltr;word-break:break-all;font-family:'Fira Code',monospace"><?= clean($link['destination_url']) ?></div>
          <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap">
            <span class="badge badge-click">👆 <?= number_format($link['clicks']) ?> نقرة</span>
            <span class="badge <?= $link['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
              <?= $link['is_active'] ? '● نشط' : '● معطل' ?>
            </span>
          </div>
        </div>
      </div>
    </div>

    <div class="confirm-actions">
      <form method="POST">
        <input type="hidden" name="confirm" value="1">
        <button type="submit" class="btn btn-danger">🗑️ نعم، احذف الرمز</button>
      </form>
      <a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-secondary">إلغاء</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
