<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'إضافة عميل جديد';
$pageDesc  = 'أنشئ حساب عميل وأعطه رابط إدارة QR';
$activeNav = 'clients';

$errors = [];
$v = ['full_name'=>'','phone'=>'','email'=>'','notes'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['full_name'] = trim($_POST['full_name'] ?? '');
    $v['phone']     = trim($_POST['phone'] ?? '');
    $v['email']     = trim($_POST['email'] ?? '');
    $v['notes']     = trim($_POST['notes'] ?? '');

    if ($v['full_name'] === '') $errors[] = 'اسم العميل مطلوب.';

    if (empty($errors)) {
        // Generate unique token
        $token = bin2hex(random_bytes(24));

        $pdo->prepare("INSERT INTO clients (full_name, phone, email, notes, token) VALUES (?,?,?,?,?)")
            ->execute([$v['full_name'], $v['phone'], $v['email'], $v['notes'], $token]);

        $clientId = $pdo->lastInsertId();
        setFlash('success', 'تم إضافة العميل بنجاح! ✅');
        header('Location: /qr_manager/admin/client_view.php?id=' . $clientId);
        exit;
    }
}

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
      <h2>👤 <span>بيانات العميل</span></h2>
      <a href="/qr_manager/admin/clients.php" class="btn btn-secondary btn-sm">← رجوع</a>
    </div>
    <div class="card-body">
      <form method="POST">

        <div class="form-group">
          <label>الاسم الكامل *</label>
          <input type="text" name="full_name" class="form-control rtl-input"
            placeholder="مثال: أحمد بن علي"
            value="<?= htmlspecialchars($v['full_name']) ?>" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>رقم الهاتف</label>
            <input type="text" name="phone" class="form-control"
              placeholder="0555 123 456"
              value="<?= htmlspecialchars($v['phone']) ?>"
              style="direction:ltr">
          </div>
          <div class="form-group">
            <label>البريد الإلكتروني</label>
            <input type="email" name="email" class="form-control"
              placeholder="client@email.com"
              value="<?= htmlspecialchars($v['email']) ?>"
              style="direction:ltr">
          </div>
        </div>

        <div class="form-group">
          <label>ملاحظات</label>
          <textarea name="notes" class="form-control rtl-input"
            placeholder="أي معلومات إضافية عن العميل..."><?= htmlspecialchars($v['notes']) ?></textarea>
        </div>

        <div class="alert alert-info">
          <span>ℹ️</span>
          سيتم توليد رابط سري تلقائياً يمكن مشاركته مع العميل لإدارة رموز QR الخاصة به فقط.
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap">
          <button type="submit" class="btn btn-primary">✅ إضافة العميل</button>
          <a href="/qr_manager/admin/clients.php" class="btn btn-secondary">إلغاء</a>
        </div>

      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
