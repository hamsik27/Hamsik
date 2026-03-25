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

$pageTitle = 'تعديل العميل';
$pageDesc  = $client['full_name'];
$activeNav = 'clients';

$errors = [];
$v = $client;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['full_name'] = trim($_POST['full_name'] ?? '');
    $v['phone']     = trim($_POST['phone'] ?? '');
    $v['email']     = trim($_POST['email'] ?? '');
    $v['notes']     = trim($_POST['notes'] ?? '');
    $v['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if ($v['full_name'] === '') $errors[] = 'الاسم مطلوب.';

    if (empty($errors)) {
        // Regenerate token if requested
        if (isset($_POST['regen_token'])) {
            $v['token'] = bin2hex(random_bytes(24));
        }

        $pdo->prepare("UPDATE clients SET full_name=?, phone=?, email=?, notes=?, is_active=?, token=? WHERE id=?")
            ->execute([$v['full_name'], $v['phone'], $v['email'], $v['notes'], $v['is_active'], $v['token'], $id]);

        setFlash('success', 'تم تحديث بيانات العميل! ✅');
        header('Location: /qr_manager/admin/client_view.php?id=' . $id);
        exit;
    }
}

$clientUrl = 'http://printdesigne27.infinityfree.me/qr_manager/manage.php?token=' . $v['token'];
require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width:600px">
  <?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <span>⚠️</span>
    <div><?php foreach($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <h2>✏️ <span>تعديل بيانات العميل</span></h2>
      <a href="/qr_manager/admin/client_view.php?id=<?= $id ?>" class="btn btn-secondary btn-sm">← رجوع</a>
    </div>
    <div class="card-body">
      <form method="POST">

        <div class="form-group">
          <label>الاسم الكامل *</label>
          <input type="text" name="full_name" class="form-control rtl-input"
            value="<?= htmlspecialchars($v['full_name']) ?>" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>رقم الهاتف</label>
            <input type="text" name="phone" class="form-control"
              value="<?= htmlspecialchars($v['phone'] ?? '') ?>"
              style="direction:ltr">
          </div>
          <div class="form-group">
            <label>البريد الإلكتروني</label>
            <input type="email" name="email" class="form-control"
              value="<?= htmlspecialchars($v['email'] ?? '') ?>"
              style="direction:ltr">
          </div>
        </div>

        <div class="form-group">
          <label>ملاحظات</label>
          <textarea name="notes" class="form-control rtl-input"><?= htmlspecialchars($v['notes'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <label class="toggle-wrap">
            <label class="toggle">
              <input type="checkbox" name="is_active" <?= $v['is_active'] ? 'checked' : '' ?>>
              <span class="toggle-slider"></span>
            </label>
            الحساب نشط (العميل يستطيع الوصول للرابط)
          </label>
        </div>

        <!-- Client URL -->
        <div style="padding:14px;background:var(--bg-input);border-radius:10px;border:1px solid var(--border);margin-bottom:20px">
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px">🔗 رابط العميل الحالي</div>
          <code style="font-size:11px;color:var(--accent);direction:ltr;display:block;word-break:break-all">
            <?= htmlspecialchars($clientUrl) ?>
          </code>
          <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="btn btn-secondary btn-sm" onclick="copyText('<?= htmlspecialchars($clientUrl, ENT_QUOTES) ?>',this)">
              📋 نسخ الرابط
            </button>
            <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:#f72585;cursor:pointer">
              <input type="checkbox" name="regen_token" style="width:auto"> 
              🔄 توليد رابط جديد (سيبطل القديم)
            </label>
          </div>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap">
          <button type="submit" class="btn btn-primary">💾 حفظ التغييرات</button>
          <a href="/qr_manager/admin/client_delete.php?id=<?= $id ?>" class="btn btn-danger"
             onclick="return confirm('حذف هذا العميل نهائياً؟')">🗑️ حذف العميل</a>
        </div>

      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
