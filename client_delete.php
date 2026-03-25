<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    header('Location: /qr_manager/admin/clients.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $deleteQr = ($_POST['delete_qr'] ?? '0') === '1';

    if ($deleteQr) {
        // Delete QR logs first, then QR codes
        $qrIds = $pdo->prepare("SELECT id FROM qr_links WHERE client_id = ?");
        $qrIds->execute([$id]);
        foreach ($qrIds->fetchAll() as $qr) {
            $pdo->prepare("DELETE FROM qr_logs WHERE qr_id = ?")->execute([$qr['id']]);
        }
        $pdo->prepare("DELETE FROM qr_links WHERE client_id = ?")->execute([$id]);
    } else {
        // Keep QR codes but unlink from client
        $pdo->prepare("UPDATE qr_links SET client_id = NULL WHERE client_id = ?")->execute([$id]);
    }

    $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
    setFlash('success', 'تم حذف العميل بنجاح.');
    header('Location: /qr_manager/admin/clients.php');
    exit;
}

$pageTitle = 'حذف العميل';
$activeNav = 'clients';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="confirm-page">
  <div class="confirm-card">
    <div class="confirm-icon">🗑️</div>
    <h2>حذف العميل</h2>
    <p>
      هل أنت متأكد من حذف العميل:<br>
      <strong style="color:#fff"><?= htmlspecialchars($client['full_name']) ?></strong> ؟<br><br>
      <span style="color:#f72585;font-size:13px">⚠️ سيتم إلغاء ربط رموز QR الخاصة به (لن تُحذف)</span>
    </p>
    <div style="background:rgba(247,37,133,0.08);border:1px solid rgba(247,37,133,0.2);border-radius:12px;padding:16px;margin:16px 0;text-align:right">
      <p style="font-size:13px;color:#e2e8f0;margin-bottom:12px;font-weight:700">ماذا تريد برموز QR الخاصة بهذا العميل؟</p>
      <form method="POST" id="deleteForm">
        <input type="hidden" name="confirm" value="1">
        <input type="hidden" name="delete_qr" id="deleteQrInput" value="0">
        <div style="display:flex;flex-direction:column;gap:10px">
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;color:#e2e8f0">
            <input type="radio" name="qr_action" value="delete" onchange="document.getElementById('deleteQrInput').value='1'"
              style="width:16px;height:16px;accent-color:#f72585">
            🗑️ <span>حذف رموز QR أيضاً <span style="color:#f72585;font-size:12px">(لا يمكن التراجع)</span></span>
          </label>
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;color:#e2e8f0">
            <input type="radio" name="qr_action" value="keep" checked onchange="document.getElementById('deleteQrInput').value='0'"
              style="width:16px;height:16px;accent-color:#06d6a0">
            🔗 <span>الاحتفاظ برموز QR بدون عميل</span>
          </label>
        </div>
      </form>
    </div>
    <div class="confirm-actions">
      <button type="button" class="btn btn-danger" onclick="document.getElementById('deleteForm').submit()">🗑️ نعم، احذف</button>
      <a href="/qr_manager/admin/clients.php" class="btn btn-secondary">إلغاء</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
