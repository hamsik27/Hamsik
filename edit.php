<?php

require_once __DIR__ . '/../includes/db.php';

require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM qr_links WHERE id = ? LIMIT 1");

$stmt->execute([$id]);

$link = $stmt->fetch();

if (!$link) { header('Location: /qr_manager/admin/dashboard.php'); exit; }

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title     = trim($_POST['title'] ?? '');

    $url       = trim($_POST['destination_url'] ?? '');

    $code      = trim($_POST['short_code'] ?? '');

    $qrColor   = trim($_POST['qr_color'] ?? '#000000');

    $qrBgColor = trim($_POST['qr_bg_color'] ?? '#ffffff');

    $qrLogoUrl = trim($_POST['qr_logo_url'] ?? '');

    if ($title && $url && $code) {

        try {

            $pdo->prepare("UPDATE qr_links SET title=?, destination_url=?, short_code=?, qr_color=?, qr_bg_color=?, qr_logo_url=? WHERE id=?")

                ->execute([$title, $url, $code, $qrColor, $qrBgColor, $qrLogoUrl ?: null, $id]);

            $msg = 'success';

        } catch(Exception $e) {

            $msg = 'error: '.$e->getMessage();

        }

    }

}

?>

<!DOCTYPE html>

<html dir="rtl" lang="ar">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>تعديل QR</title>

<link rel="stylesheet" href="/qr_manager/assets/style.css">

<style>

body { background: #0b1120; }

.wrap { max-width: 600px; margin: 0 auto; padding: 20px; }

.top { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }

.top h1 { color:#fff; font-size:20px; }

.save-btn {

  width: 100%;

  padding: 16px;

  background: linear-gradient(135deg, #06d6a0, #05b88a);

  color: #000;

  font-size: 18px;

  font-weight: 800;

  border: none;

  border-radius: 14px;

  cursor: pointer;

  margin-top: 20px;

  font-family: Cairo, sans-serif;

}

.save-btn:active { opacity: 0.8; }

.success { background:#06d6a022; color:#06d6a0; border:1px solid #06d6a044; padding:14px; border-radius:10px; margin-bottom:16px; font-size:16px; text-align:center; }

.qr-box { background:#111827; border:1px solid rgba(255,255,255,.07); border-radius:14px; padding:16px; margin-bottom:20px; display:flex; gap:14px; align-items:center; }

.qr-box img { background:white; padding:8px; border-radius:8px; }

.qr-info { flex:1; }

.qr-info .clicks { font-size:28px; font-weight:800; color:#818cf8; }

.qr-info .label { font-size:12px; color:#64748b; }

</style>

</head>

<body>

<div class="wrap">

  <div class="top">

    <h1>✏️ تعديل رمز QR</h1>

    <a href="/qr_manager/admin/dashboard.php" class="btn btn-secondary btn-sm">← رجوع</a>

  </div>

  <?php if ($msg === 'success'): ?>

  <div class="success">✅ تم حفظ التغييرات بنجاح!</div>

  <?php elseif ($msg): ?>

  <div class="alert alert-error">❌ <?= htmlspecialchars($msg) ?></div>

  <?php endif; ?>

  <!-- QR Info -->

  <div class="qr-box">

    <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=<?= urlencode('http://printdesigne27.infinityfree.me/qr_manager/go.php?id='.$link['short_code']) ?>&margin=4" width="80" height="80">

    <div class="qr-info">

      <div class="clicks"><?= $link['clicks'] ?></div>

      <div class="label">إجمالي النقرات</div>

    </div>

  </div>

  <!-- Form -->

  <form method="POST">

    <div class="form-group">

      <label style="color:#94a3b8;font-size:13px;display:block;margin-bottom:8px">العنوان *</label>

      <input type="text" name="title" class="form-control rtl-input" 

        value="<?= htmlspecialchars($link['title']) ?>" required>

    </div>

    <div class="form-group">

      <label style="color:#94a3b8;font-size:13px;display:block;margin-bottom:8px">رابط الوجهة *</label>

      <input type="url" name="destination_url" class="form-control" 

        value="<?= htmlspecialchars($link['destination_url']) ?>" 

        style="direction:ltr" required>

    </div>

    <div class="form-group">

      <label style="color:#94a3b8;font-size:13px;display:block;margin-bottom:8px">الرمز القصير *</label>

      <input type="text" name="short_code" class="form-control" 

        value="<?= htmlspecialchars($link['short_code']) ?>" 

        style="direction:ltr" required>

    </div>

    <!-- QR Customization -->
    <div style="background:#111827;border:1px solid rgba(255,255,255,.07);border-radius:14px;padding:18px;margin-bottom:20px">
      <div style="font-size:15px;font-weight:700;color:#fff;margin-bottom:16px">🎨 تخصيص شكل رمز QR</div>
      <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;margin-bottom:16px">
        <div style="display:flex;flex-direction:column;gap:8px">
          <label style="font-size:12px;color:#94a3b8;font-weight:600">لون النقاط</label>
          <input type="color" name="qr_color" id="qrColor"
            value="<?= htmlspecialchars($link['qr_color'] ?? '#000000') ?>"
            oninput="updatePreview()"
            style="width:56px;height:44px;border:2px solid rgba(255,255,255,.1);border-radius:10px;cursor:pointer;background:none;padding:2px">
          <span style="font-size:11px;color:#64748b" id="colorVal"><?= htmlspecialchars($link['qr_color'] ?? '#000000') ?></span>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px">
          <label style="font-size:12px;color:#94a3b8;font-weight:600">لون الخلفية</label>
          <input type="color" name="qr_bg_color" id="qrBgColor"
            value="<?= htmlspecialchars($link['qr_bg_color'] ?? '#ffffff') ?>"
            oninput="updatePreview()"
            style="width:56px;height:44px;border:2px solid rgba(255,255,255,.1);border-radius:10px;cursor:pointer;background:none;padding:2px">
          <span style="font-size:11px;color:#64748b" id="bgVal"><?= htmlspecialchars($link['qr_bg_color'] ?? '#ffffff') ?></span>
        </div>
        <div style="flex:1;min-width:140px">
          <label style="font-size:12px;color:#94a3b8;display:block;margin-bottom:8px;font-weight:600">معاينة مباشرة</label>
          <div id="previewBox" style="display:inline-block;padding:10px;border-radius:12px;border:2px solid rgba(255,255,255,.08);background:<?= htmlspecialchars($link['qr_bg_color'] ?? '#ffffff') ?>;position:relative">
            <img id="previewImg"
              src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=<?= urlencode('http://printdesigne27.infinityfree.me/qr_manager/go.php?id='.$link['short_code']) ?>&color=<?= ltrim($link['qr_color'] ?? '#000000','#') ?>&bgcolor=<?= ltrim($link['qr_bg_color'] ?? '#ffffff','#') ?>&margin=4&ecc=H"
              width="110" height="110" style="display:block;border-radius:6px">
            <div id="logoOverlay" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:30%;height:30%;background:white;border-radius:6px;display:<?= !empty($link['qr_logo_url']) ? 'flex' : 'none' ?>;align-items:center;justify-content:center;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.4)">
              <img id="logoPreviewImg" src="<?= htmlspecialchars($link['qr_logo_url'] ?? '') ?>" style="width:100%;height:100%;object-fit:contain" onerror="hideLogo()">
            </div>
          </div>
        </div>
      </div>
      <div style="margin-bottom:14px">
        <label style="font-size:13px;color:#94a3b8;display:block;margin-bottom:8px">🖼️ رابط الشعار (اختياري)</label>
        <input type="url" name="qr_logo_url" id="qrLogoUrl" class="form-control"
          value="<?= htmlspecialchars($link['qr_logo_url'] ?? '') ?>"
          placeholder="https://i.ibb.co/example/logo.png"
          style="direction:ltr"
          oninput="updateLogo()">
        <div id="logoWarn" style="display:none;background:rgba(247,37,133,0.12);border:1px solid rgba(247,37,133,0.3);color:#f72585;border-radius:8px;padding:10px 14px;font-size:13px;margin-top:8px">
          ⚠️ هذا رابط مشاهدة وليس رابط صورة مباشر!<br>
          في imgbb اختر <strong>"Direct link"</strong> — يبدأ بـ <strong>i.ibb.co</strong>
        </div>
        <p style="font-size:12px;color:#64748b;margin-top:6px">ارفع الشعار على <a href="https://imgbb.com" target="_blank" style="color:#06d6a0">imgbb.com</a> ← اختر <strong style="color:#e2e8f0">Direct link</strong> (يبدأ بـ i.ibb.co)</p>
      </div>
      <div style="font-size:12px;color:#64748b;margin-bottom:8px;font-weight:600">ألوان جاهزة</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" onclick="setPreset('#000000','#ffffff')" style="width:32px;height:32px;background:#000;border:2px solid #fff;border-radius:8px;cursor:pointer"></button>
        <button type="button" onclick="setPreset('#06d6a0','#0b1120')" style="width:32px;height:32px;background:#06d6a0;border:none;border-radius:8px;cursor:pointer"></button>
        <button type="button" onclick="setPreset('#4361ee','#ffffff')" style="width:32px;height:32px;background:#4361ee;border:none;border-radius:8px;cursor:pointer"></button>
        <button type="button" onclick="setPreset('#f72585','#ffffff')" style="width:32px;height:32px;background:#f72585;border:none;border-radius:8px;cursor:pointer"></button>
        <button type="button" onclick="setPreset('#fb923c','#ffffff')" style="width:32px;height:32px;background:#fb923c;border:none;border-radius:8px;cursor:pointer"></button>
        <button type="button" onclick="setPreset('#8b5cf6','#ffffff')" style="width:32px;height:32px;background:#8b5cf6;border:none;border-radius:8px;cursor:pointer"></button>
        <button type="button" onclick="setPreset('#1a1a2e','#e94560')" style="width:32px;height:32px;background:#1a1a2e;border:2px solid #e94560;border-radius:8px;cursor:pointer"></button>
      </div>
    </div>

    <button type="submit" class="save-btn">💾 حفظ التغييرات</button>
    <a href="/qr_manager/admin/dashboard.php" style="display:block;text-align:center;margin-top:14px;color:#64748b;font-size:14px">إلغاء والرجوع</a>

  </form>

</div>

<script>
var BASE_URL = 'http://printdesigne27.infinityfree.me/qr_manager/go.php?id=<?= $link['short_code'] ?>';

function updatePreview() {
  var color = document.getElementById('qrColor').value.replace('#','');
  var bg    = document.getElementById('qrBgColor').value.replace('#','');
  document.getElementById('colorVal').textContent = '#' + color;
  document.getElementById('bgVal').textContent    = '#' + bg;
  var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=110x110'
            + '&data=' + encodeURIComponent(BASE_URL)
            + '&color=' + color + '&bgcolor=' + bg + '&margin=4&ecc=H';
  document.getElementById('previewImg').src = qrUrl;
  document.getElementById('previewBox').style.background = '#' + bg;
}

function updateLogo() {
  var raw=document.getElementById('qrLogoUrl').value.trim();
  var overlay=document.getElementById('logoOverlay');
  var img=document.getElementById('logoPreviewImg');
  var warn=document.getElementById('logoWarn');
  if(!raw){overlay.style.display='none';if(warn)warn.style.display='none';return;}
  if(/^https?:\/\/ibb\.co\//.test(raw)&&!/^https?:\/\/i\.ibb\.co\//.test(raw)){
    if(warn)warn.style.display='block';overlay.style.display='none';return;
  }
  if(warn)warn.style.display='none';
  img.src=raw;overlay.style.display='flex';
}

function hideLogo(){document.getElementById('logoOverlay').style.display='none';}

function setPreset(color, bg) {
  document.getElementById('qrColor').value   = color;
  document.getElementById('qrBgColor').value = bg;
  updatePreview();
}
</script>

</body>

</html>