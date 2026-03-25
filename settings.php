<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'الإعدادات';
$pageDesc  = 'إعدادات الحساب والنظام';
$activeNav = 'settings';

$errors  = [];
$success = '';

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $user = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    $user->execute([$_SESSION['user_id']]);
    $user = $user->fetch();

    if (!password_verify($current, $user['password'])) {
        $errors[] = 'كلمة المرور الحالية غير صحيحة.';
    } elseif (strlen($new) < 6) {
        $errors[] = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.';
    } elseif ($new !== $confirm) {
        $errors[] = 'كلمتا المرور غير متطابقتين.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
        setFlash('success', 'تم تغيير كلمة المرور بنجاح! ✅');
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
}

// Update full name
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $fullName = trim($_POST['full_name'] ?? '');
    if ($fullName !== '') {
        $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?")->execute([$fullName, $_SESSION['user_id']]);
        $_SESSION['full_name'] = $fullName;
        setFlash('success', 'تم تحديث الملف الشخصي بنجاح! ✅');
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width:700px">

  <?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <span>⚠️</span>
    <div><?php foreach ($errors as $e): ?><div><?= clean($e) ?></div><?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <!-- Profile -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><h2>👤 <span>الملف الشخصي</span></h2></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="update_profile">
        <div class="form-row">
          <div class="form-group">
            <label>اسم المستخدم</label>
            <input type="text" class="form-control rtl-input" value="<?= clean($_SESSION['username'] ?? '') ?>" disabled style="opacity:.5;cursor:not-allowed">
            <p class="form-hint">لا يمكن تغيير اسم المستخدم</p>
          </div>
          <div class="form-group">
            <label for="full_name">الاسم الكامل</label>
            <input type="text" id="full_name" name="full_name" class="form-control rtl-input"
              value="<?= clean($_SESSION['full_name'] ?? '') ?>">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">💾 حفظ</button>
      </form>
    </div>
  </div>

  <!-- Change Password -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><h2>🔒 <span>تغيير كلمة المرور</span></h2></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label for="current_password">كلمة المرور الحالية</label>
          <input type="password" id="current_password" name="current_password" class="form-control" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="new_password">كلمة المرور الجديدة</label>
            <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
          </div>
          <div class="form-group">
            <label for="confirm_password">تأكيد كلمة المرور</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">🔑 تغيير كلمة المرور</button>
      </form>
    </div>
  </div>

  <!-- System Info -->
  <div class="card">
    <div class="card-header"><h2>⚙️ <span>معلومات النظام</span></h2></div>
    <div class="card-body">
      <table style="width:100%;font-size:13px">
        <tr style="border-bottom:1px solid var(--border)">
          <td style="padding:10px 0;color:#64748b;width:200px">إصدار PHP</td>
          <td class="num"><?= PHP_VERSION ?></td>
        </tr>
        <tr style="border-bottom:1px solid var(--border)">
          <td style="padding:10px 0;color:#64748b">قاعدة البيانات</td>
          <td class="num"><?= DB_NAME ?></td>
        </tr>
        <tr style="border-bottom:1px solid var(--border)">
          <td style="padding:10px 0;color:#64748b">الرابط الأساسي</td>
          <td style="direction:ltr;font-family:'Fira Code',monospace;font-size:12px;color:#38bdf8"><?= BASE_URL ?></td>
        </tr>
        <tr>
          <td style="padding:10px 0;color:#64748b">الحزمة الزمنية</td>
          <td class="num"><?= date_default_timezone_get() ?></td>
        </tr>
      </table>
      <div class="alert alert-info" style="margin-top:16px">
        <span>ℹ️</span>
        لتغيير الرابط الأساسي وإعدادات قاعدة البيانات، عدّل ملف <code style="background:rgba(0,0,0,.3);padding:2px 6px;border-radius:4px">includes/db.php</code>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
