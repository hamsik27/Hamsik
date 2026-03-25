<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'إضافة رمز QR جديد';
$pageDesc  = 'أنشئ رمز QR ديناميكي جديد';
$activeNav = 'add';

// Pre-selected client from URL
$preClientId = (int)($_GET['client_id'] ?? 0);

// Get all clients for dropdown
$clients = $pdo->query("SELECT id, full_name FROM clients WHERE is_active=1 ORDER BY full_name")->fetchAll();

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = trim($_POST['title'] ?? '');
    $url       = trim($_POST['destination_url'] ?? '');
    $code      = trim($_POST['short_code'] ?? '');
    $clientId  = (int)($_POST['client_id'] ?? 0);

    // Auto generate short code if empty
    if ($code === '') {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $code  = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
    }

    if ($title && $url) {
        try {
            $stmt = $pdo->prepare("INSERT INTO qr_links (client_id, title, destination_url, short_code, is_active) VALUES (?,?,?,?,1)");
            $stmt->execute([
                $clientId > 0 ? $clientId : null,
                $title,
                $url,
                $code
            ]);
            $newId = $pdo->lastInsertId();
            $msg = 'success';

            // Redirect to client view if client selected
            if ($clientId > 0) {
                header('Location: /qr_manager/admin/client_view.php?id=' . $clientId);
                exit;
            } else {
                header('Location: /qr_manager/admin/dashboard.php');
                exit;
            }
        } catch(Exception $e) {
            $msg = 'error: ' . $e->getMessage();
        }
    } else {
        $msg = 'empty';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width:620px">

<?php if ($msg && $msg !== 'success'): ?>
<div class="alert alert-error">
  ❌ <?= $msg === 'empty' ? 'العنوان والرابط مطلوبان.' : htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2>➕ <span>بيانات رمز QR</span></h2>
    <a href="/qr_manager/admin/dashboard.php" class="btn btn-secondary btn-sm">← رجوع</a>
  </div>
  <div class="card-body">
    <form method="POST">

      <!-- Client selector -->
      <?php if (!empty($clients)): ?>
      <div class="form-group">
        <label>👤 ربط بعميل (اختياري)</label>
        <select name="client_id" class="form-control rtl-input" style="direction:rtl">
          <option value="0">— بدون عميل (عام) —</option>
          <?php foreach ($clients as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $preClientId == $cl['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cl['full_name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <p class="form-hint">اختر عميلاً ليظهر الرمز في صفحته</p>
      </div>
      <?php endif; ?>

      <div class="form-group">
        <label>العنوان *</label>
        <input type="text" name="title" class="form-control rtl-input"
          placeholder="مثال: موقع المطعم، صفحة فيسبوك..." required>
      </div>

      <div class="form-group">
        <label>رابط الوجهة *</label>
        <input type="url" name="destination_url" id="destUrl" class="form-control"
          placeholder="https://example.com"
          style="direction:ltr" required>
      </div>

      <div class="form-group">
        <label>الرمز القصير (اختياري)</label>
        <div style="display:flex;gap:8px">
          <input type="text" name="short_code" id="shortCode" class="form-control"
            placeholder="my-link"
            style="direction:ltr">
          <button type="button" class="btn btn-secondary" onclick="genCode()" style="flex-shrink:0">🎲</button>
        </div>
        <p class="form-hint">اتركه فارغاً للتوليد التلقائي</p>
      </div>

      <!-- QR Preview -->
      <div id="previewBox" style="display:none;margin-bottom:20px;padding:16px;background:var(--bg-input);border:1px solid var(--border);border-radius:12px;display:none;align-items:center;gap:16px">
        <div style="background:white;padding:8px;border-radius:8px;flex-shrink:0">
          <img id="previewImg" src="" width="100" height="100" alt="QR Preview">
        </div>
        <div>
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px">معاينة رمز QR</div>
          <div id="previewUrl" style="font-family:'Fira Code',monospace;font-size:11px;color:var(--accent);word-break:break-all;direction:ltr"></div>
        </div>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <button type="submit" class="btn btn-primary">🚀 إنشاء رمز QR</button>
        <button type="button" class="btn btn-secondary" onclick="previewQr()">🔳 معاينة</button>
      </div>

    </form>
  </div>
</div>
</div>

<script>
function genCode() {
  var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
  var code = '';
  for (var i = 0; i < 8; i++) code += chars[Math.floor(Math.random() * chars.length)];
  document.getElementById('shortCode').value = code;
}

function previewQr() {
  var url = document.getElementById('destUrl').value.trim();
  var code = document.getElementById('shortCode').value.trim() || 'preview';
  if (!url) { alert('أدخل رابط الوجهة أولاً'); return; }
  var goUrl = 'http://printdesigne27.infinityfree.me/qr_manager/go.php?id=' + code;
  var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' + encodeURIComponent(goUrl) + '&margin=4';
  document.getElementById('previewImg').src = qrUrl;
  document.getElementById('previewUrl').textContent = goUrl;
  var box = document.getElementById('previewBox');
  box.style.display = 'flex';
}

document.getElementById('destUrl').addEventListener('blur', function(){
  if (this.value.trim()) previewQr();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
