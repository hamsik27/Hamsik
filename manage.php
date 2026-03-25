<?php
/**
 * manage.php — صفحة العميل
 * الرابط: /qr_manager/manage.php?token=XXXX
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/bio_icons.php';

$token = trim($_GET['token'] ?? '');

if ($token === '') {
    http_response_code(404);
    die('<div style="font-family:Cairo,sans-serif;text-align:center;padding:60px;background:#0b1120;color:#e2e8f0;min-height:100vh"><h1 style="color:#f72585">❌ رابط غير صالح</h1></div>');
}

// Get client by token
$stmt = $pdo->prepare("SELECT * FROM clients WHERE token = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$token]);
$client = $stmt->fetch();

if (!$client) {
    http_response_code(403);
    die('<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>غير مصرح</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <style>body{font-family:Cairo,sans-serif;background:#0b1120;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}
    .box{text-align:center;max-width:400px}.icon{font-size:64px;margin-bottom:16px}.h1{color:#f72585;font-size:22px;font-weight:800}p{color:#64748b}</style>
    </head><body><div class="box"><div class="icon">🔒</div><div class="h1">الوصول غير مسموح</div>
    <p>هذا الرابط غير صالح أو تم تعطيله. تواصل مع المزود لمزيد من المعلومات.</p></div></body></html>');
}

// Get client's QR codes
$qrCodes = $pdo->prepare("SELECT * FROM qr_links WHERE client_id = ? ORDER BY created_at DESC");
$qrCodes->execute([$client['id']]);
$qrCodes = $qrCodes->fetchAll();

$msg = '';
$msgType = '';

// Handle URL update — only when NOT a bio form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['bio_action'])) {
    $qrId    = (int)($_POST['qr_id'] ?? 0);
    $newUrl  = trim($_POST['destination_url'] ?? '');

    // Verify this QR belongs to this client
    $verify = $pdo->prepare("SELECT id FROM qr_links WHERE id = ? AND client_id = ? LIMIT 1");
    $verify->execute([$qrId, $client['id']]);

    if (!$verify->fetch()) {
        $msg = 'غير مسموح!';
        $msgType = 'error';
    } elseif (empty($newUrl)) {
        $msg = 'الرابط لا يمكن أن يكون فارغاً.';
        $msgType = 'error';
    } elseif (!filter_var($newUrl, FILTER_VALIDATE_URL)) {
        $msg = 'الرابط غير صالح. يجب أن يبدأ بـ https://';
        $msgType = 'error';
    } else {
        $pdo->prepare("UPDATE qr_links SET destination_url = ? WHERE id = ? AND client_id = ?")
            ->execute([$newUrl, $qrId, $client['id']]);
        $msg = 'تم تحديث الرابط بنجاح! ✅';
        $msgType = 'success';

        // Refresh list
        $qrCodes = $pdo->prepare("SELECT * FROM qr_links WHERE client_id = ? ORDER BY created_at DESC");
        $qrCodes->execute([$client['id']]);
        $qrCodes = $qrCodes->fetchAll();
    }
}

$totalClicks = array_sum(array_column($qrCodes, 'clicks'));

// Bio Link data
$bio = $pdo->prepare("SELECT * FROM bio_links WHERE client_id = ? LIMIT 1");
$bio->execute([$client['id']]);
$bio = $bio->fetch();

$bioButtons = [];
if ($bio) {
    $bb = $pdo->prepare("SELECT * FROM bio_buttons WHERE bio_id = ? ORDER BY sort_order ASC");
    $bb->execute([$bio['id']]);
    $bioButtons = $bb->fetchAll();
}

$bioMsg = ''; $bioMsgType = '';

// Handle Bio POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bio_action'])) {
    $bAction = $_POST['bio_action'];

    // Save profile
    if ($bAction === 'save_profile') {
        if (!$bio) {
            $pdo->prepare("INSERT INTO bio_links (client_id, display_name) VALUES (?,?)")
                ->execute([$client['id'], $client['full_name']]);
            $bioId = $pdo->lastInsertId();
        } else {
            $bioId = $bio['id'];
        }

        $displayName = trim($_POST['display_name'] ?? '');
        $bioText     = trim($_POST['bio_text'] ?? '');
        $photoUrl    = trim($_POST['photo_url'] ?? '');
        $theme       = $_POST['theme'] ?? 'dark';
        $btnColor    = $_POST['btn_color'] ?? '#6366f1';
        $btnRadius   = max(0, min(50, (int)($_POST['btn_radius'] ?? 14)));
        $fontFamily  = $_POST['font_family'] ?? 'Tajawal';
        $fontSize    = max(12, min(24, (int)($_POST['font_size'] ?? 16)));
        $coverUrl    = trim($_POST['cover_photo_url'] ?? $bio['cover_photo_url'] ?? '');

        $pdo->prepare("UPDATE bio_links SET display_name=?, bio_text=?, photo_url=?, cover_photo_url=?, theme=?, btn_color=?, btn_radius=?, font_family=?, font_size=? WHERE id=?")
            ->execute([$displayName, $bioText, $photoUrl, $coverUrl, $theme, $btnColor, $btnRadius, $fontFamily, $fontSize, $bioId]);

        $bioMsg = 'تم حفظ صفحتك ✅'; $bioMsgType = 'success';

        $bio = $pdo->prepare("SELECT * FROM bio_links WHERE id=? LIMIT 1");
        $bio->execute([$bioId]); $bio = $bio->fetch();
    }

    // Add button
    if ($bAction === 'add_btn' && $bio) {
        $btype = $_POST['btn_type'] ?? 'custom';
        $label = trim($_POST['btn_label'] ?? '');
        $value = trim($_POST['btn_value'] ?? '');
        $icon  = trim($_POST['btn_icon'] ?? '🔗');
        if ($label && $value) {
            $mo = $pdo->prepare("SELECT COALESCE(MAX(sort_order),0) FROM bio_buttons WHERE bio_id=?");
            $mo->execute([$bio['id']]); $mo = (int)$mo->fetchColumn() + 1;
            $pdo->prepare("INSERT INTO bio_buttons (bio_id,btn_type,label,value,icon,sort_order) VALUES(?,?,?,?,?,?)")
                ->execute([$bio['id'],$btype,$label,$value,$icon,$mo]);
            $bioMsg = 'تم إضافة الزر ✅'; $bioMsgType = 'success';
        }
        $bb = $pdo->prepare("SELECT * FROM bio_buttons WHERE bio_id=? ORDER BY sort_order ASC");
        $bb->execute([$bio['id']]); $bioButtons = $bb->fetchAll();
    }

    // Delete button
    if ($bAction === 'del_btn' && $bio) {
        $pdo->prepare("DELETE FROM bio_buttons WHERE id=? AND bio_id=?")->execute([(int)$_POST['btn_id'], $bio['id']]);
        $bb = $pdo->prepare("SELECT * FROM bio_buttons WHERE bio_id=? ORDER BY sort_order ASC");
        $bb->execute([$bio['id']]); $bioButtons = $bb->fetchAll();
        $bioMsg = 'تم حذف الزر.'; $bioMsgType = 'success';
    }

    // Move button up/down
    if ($bAction === 'move_btn' && $bio) {
        $btnId = (int)$_POST['btn_id'];
        $dir   = $_POST['direction'] ?? 'up';
        $all   = $pdo->prepare("SELECT id,sort_order FROM bio_buttons WHERE bio_id=? ORDER BY sort_order ASC");
        $all->execute([$bio['id']]); $all = $all->fetchAll();
        foreach ($all as $idx => $b) {
            if ($b['id'] == $btnId) {
                if ($dir === 'up' && $idx > 0) {
                    $sw = $all[$idx-1];
                    $pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$b['sort_order'],$sw['id']]);
                    $pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$sw['sort_order'],$b['id']]);
                } elseif ($dir === 'down' && $idx < count($all)-1) {
                    $sw = $all[$idx+1];
                    $pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$b['sort_order'],$sw['id']]);
                    $pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$sw['sort_order'],$b['id']]);
                }
                break;
            }
        }
        $bb = $pdo->prepare("SELECT * FROM bio_buttons WHERE bio_id=? ORDER BY sort_order ASC");
        $bb->execute([$bio['id']]); $bioButtons = $bb->fetchAll();
    }
}

?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>رموز QR — <?= htmlspecialchars($client['full_name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #0b1120;
      --card: #111827;
      --input: #1a2440;
      --accent: #06d6a0;
      --accent2: #4361ee;
      --danger: #f72585;
      --text: #e2e8f0;
      --muted: #64748b;
      --light: #94a3b8;
      --border: rgba(255,255,255,0.07);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Cairo', sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      direction: rtl;
    }
    a { color: inherit; text-decoration: none; }

    /* Header */
    .header {
      background: linear-gradient(135deg, #0d1b2a, #111827);
      border-bottom: 1px solid var(--border);
      padding: 20px 24px;
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .header-logo {
      width: 46px; height: 46px;
      background: linear-gradient(135deg, var(--accent), var(--accent2));
      border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 22px; flex-shrink: 0;
    }
    .header-info h1 { font-size: 18px; font-weight: 800; color: #fff; }
    .header-info p  { font-size: 12px; color: var(--muted); margin-top: 2px; }
    .header-stats {
      margin-right: auto;
      display: flex; gap: 16px;
    }
    .stat-pill {
      background: rgba(255,255,255,0.05);
      border: 1px solid var(--border);
      border-radius: 99px;
      padding: 6px 16px;
      font-size: 13px;
      text-align: center;
    }
    .stat-pill strong { display: block; font-size: 18px; font-weight: 800; color: var(--accent); }

    /* Container */
    .container { max-width: 800px; margin: 0 auto; padding: 24px 16px; }

    /* Alert */
    .alert {
      padding: 14px 18px; border-radius: 10px;
      font-size: 14px; font-weight: 600;
      margin-bottom: 20px;
      display: flex; align-items: center; gap: 10px;
    }
    .alert-success { background: rgba(6,214,160,0.12); color: var(--accent); border: 1px solid rgba(6,214,160,0.25); }
    .alert-error   { background: rgba(247,37,133,0.12); color: var(--danger); border: 1px solid rgba(247,37,133,0.25); }

    /* QR Card */
    .qr-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 16px;
      margin-bottom: 18px;
      overflow: hidden;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .qr-card:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(0,0,0,0.4); }

    .qr-card-header {
      padding: 18px 20px;
      display: flex; align-items: center; gap: 16px;
      border-bottom: 1px solid var(--border);
    }
    .qr-image {
      background: white;
      padding: 8px; border-radius: 10px;
      flex-shrink: 0;
    }
    .qr-image img { display: block; }
    .qr-title { flex: 1; }
    .qr-title h3 { font-size: 16px; font-weight: 700; color: #fff; margin-bottom: 4px; }
    .qr-title .meta { font-size: 12px; color: var(--muted); display: flex; gap: 12px; flex-wrap: wrap; }
    .badge {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 3px 10px; border-radius: 99px;
      font-size: 12px; font-weight: 600;
    }
    .badge-green { background: rgba(6,214,160,0.12);  color: var(--accent); }
    .badge-blue  { background: rgba(67,97,238,0.15);  color: #818cf8; }

    /* Current URL */
    .current-url {
      padding: 14px 20px;
      background: rgba(255,255,255,0.02);
      border-bottom: 1px solid var(--border);
    }
    .current-url label { font-size: 12px; color: var(--muted); display: block; margin-bottom: 6px; }
    .url-display {
      font-family: 'Fira Code', monospace;
      font-size: 13px;
      color: #38bdf8;
      direction: ltr;
      word-break: break-all;
      display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    }

    /* Edit form */
    .edit-form { padding: 18px 20px; }
    .edit-form label { font-size: 13px; color: var(--light); display: block; margin-bottom: 8px; }
    .edit-form .input-row { display: flex; gap: 10px; }
    .edit-form input[type="url"] {
      flex: 1;
      background: var(--input);
      border: 1.5px solid var(--border);
      color: var(--text);
      border-radius: 10px;
      padding: 10px 14px;
      font-size: 14px;
      font-family: 'Cairo', sans-serif;
      direction: ltr;
      transition: border-color 0.2s;
    }
    .edit-form input[type="url"]:focus { outline: none; border-color: var(--accent); }
    .save-btn {
      background: linear-gradient(135deg, var(--accent), #05b88a);
      color: #000;
      border: none;
      border-radius: 10px;
      padding: 10px 20px;
      font-size: 14px;
      font-weight: 700;
      font-family: 'Cairo', sans-serif;
      cursor: pointer;
      white-space: nowrap;
      flex-shrink: 0;
      transition: filter 0.2s;
    }
    .save-btn:hover { filter: brightness(1.08); }
    .save-btn:active { transform: scale(0.97); }

    /* Copy btn */
    .copy-btn {
      background: rgba(255,255,255,0.06);
      border: 1px solid var(--border);
      color: var(--muted);
      border-radius: 6px;
      padding: 3px 8px;
      font-size: 13px;
      cursor: pointer;
      transition: all 0.2s;
    }
    .copy-btn:hover { color: var(--accent); background: rgba(6,214,160,0.1); }

    /* Empty state */
    .empty {
      text-align: center; padding: 60px 20px;
      color: var(--muted);
    }
    .empty .icon { font-size: 52px; margin-bottom: 16px; opacity: .4; }
    .empty h3 { font-size: 16px; color: var(--light); margin-bottom: 8px; }

    /* Footer */
    .footer {
      text-align: center;
      padding: 20px;
      font-size: 12px;
      color: var(--muted);
      border-top: 1px solid var(--border);
      margin-top: 20px;
    }

    @media (max-width: 600px) {
      .header { padding: 14px 16px; }
      .header-stats { display: none; }
      .edit-form .input-row { flex-direction: column; }
      .save-btn { width: 100%; }
    }
  </style>
</head>
<body>

<!-- Header -->
<div class="header">
  <div class="header-logo">🔳</div>
  <div class="header-info">
    <h1><?= htmlspecialchars($client['full_name']) ?></h1>
    <p>لوحة إدارة رموز QR الخاصة بك</p>
  </div>
  <div class="header-stats">
    <div class="stat-pill">
      <strong><?= count($qrCodes) ?></strong>
      رمز QR
    </div>
    <div class="stat-pill">
      <strong><?= number_format($totalClicks) ?></strong>
      نقرة
    </div>
  </div>
</div>

<!-- Tabs -->
<div style="background:#111827;border-bottom:1px solid rgba(255,255,255,0.07);padding:0 24px;display:flex;gap:4px">
  <button id="tab-qr" onclick="showTab('qr')" style="background:none;border:none;color:#06d6a0;font-family:'Cairo',sans-serif;font-size:14px;font-weight:700;padding:14px 18px;cursor:pointer;border-bottom:3px solid #06d6a0">🔳 رموز QR</button>
  <button id="tab-bio" onclick="showTab('bio')" style="background:none;border:none;color:#64748b;font-family:'Cairo',sans-serif;font-size:14px;font-weight:600;padding:14px 18px;cursor:pointer;border-bottom:3px solid transparent">🔗 Bio Link</button>
</div>

<!-- Content -->
<div class="container">

<!-- QR TAB -->
<div id="panel-qr">

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msgType ?>">
    <?= $msgType === 'success' ? '✅' : '❌' ?>
    <?= htmlspecialchars($msg) ?>
  </div>
  <?php endif; ?>

  <?php if (empty($qrCodes)): ?>
  <div class="empty">
    <div class="icon">🔳</div>
    <h3>لا توجد رموز QR بعد</h3>
    <p>تواصل مع المزود لإضافة رموز QR</p>
  </div>

  <?php else: ?>

  <?php foreach ($qrCodes as $qr):
    $goUrl = 'http://printdesigne27.infinityfree.me/qr_manager/go.php?id=' . $qr['short_code'];
    $qrColor   = ltrim($qr['qr_color'] ?? '#000000', '#');
    $qrBgColor = ltrim($qr['qr_bg_color'] ?? '#ffffff', '#');
    $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=90x90&data=' . urlencode($goUrl)
               . '&color=' . $qrColor . '&bgcolor=' . $qrBgColor . '&margin=6&ecc=H';
    $qrApiUrlLarge = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($goUrl)
               . '&color=' . $qrColor . '&bgcolor=' . $qrBgColor . '&margin=10&ecc=H&format=png';
  ?>
  <div class="qr-card">

    <!-- Card Header -->
    <div class="qr-card-header">
      <div class="qr-image">
        <div style="position:relative;display:inline-block">
          <img src="<?= $qrApiUrl ?>" width="90" height="90" alt="QR Code" loading="lazy" style="display:block;border-radius:6px">
          <?php if (!empty($qr['qr_logo_url'])): ?>
          <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:25%;height:25%;background:white;border-radius:4px;display:flex;align-items:center;justify-content:center;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.3)">
            <img src="<?= htmlspecialchars($qr['qr_logo_url']) ?>" style="width:100%;height:100%;object-fit:contain">
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="qr-title">
        <h3><?= htmlspecialchars($qr['title']) ?></h3>
        <div class="meta">
          <span class="badge badge-blue">👆 <?= number_format($qr['clicks']) ?> نقرة</span>
          <span class="badge badge-green">● نشط</span>
          <span style="color:var(--muted)">📅 <?= date('Y/m/d', strtotime($qr['created_at'])) ?></span>
        </div>
      </div>
      <div style="flex-shrink:0">
        <a href="<?= htmlspecialchars($qrApiUrlLarge) ?>" download="qr-<?= $qr['short_code'] ?>.png"
           style="background:rgba(255,255,255,0.06);border:1px solid var(--border);color:var(--light);border-radius:8px;padding:8px 14px;font-size:13px;display:inline-block">
          ⬇️ تحميل
        </a>
      </div>
    </div>

    <!-- Current URL -->
    <div class="current-url">
      <label>الرابط الحالي</label>
      <div class="url-display">
        <span><?= htmlspecialchars($qr['destination_url']) ?></span>
        <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($qr['destination_url'], ENT_QUOTES) ?>',this)">📋</button>
      </div>
    </div>

    <!-- Edit Form -->
    <div class="edit-form">
      <label>تغيير الرابط إلى:</label>
      <form method="POST">
        <input type="hidden" name="qr_id" value="<?= $qr['id'] ?>">
        <div class="input-row">
          <input type="url" name="destination_url"
            placeholder="https://example.com/new-page"
            value="<?= htmlspecialchars($qr['destination_url']) ?>"
            required>
          <button type="submit" class="save-btn">💾 حفظ</button>
        </div>
      </form>
    </div>

  </div>
  <?php endforeach; ?>

  <?php endif; ?>

</div><!-- end panel-qr -->

<!-- BIO TAB -->
<div id="panel-bio" style="display:none">

<?php if ($bioMsg): ?>
<div class="alert alert-<?= $bioMsgType ?>"><?= $bioMsgType==='success'?'✅':'❌' ?> <?= htmlspecialchars($bioMsg) ?></div>
<?php endif; ?>

<?php
  $bioUrl2 = 'http://printdesigne27.infinityfree.me/qr_manager/bio.php?token=' . $client['token'];
?>

<!-- Profile form -->
<div class="qr-card">
  <div class="qr-card-header" style="border-bottom:none">
    <div style="font-size:22px">👤</div>
    <div class="qr-title"><h3>الملف الشخصي</h3><div class="meta"><span>اسم، نبذة، صورة</span></div></div>
    <a href="<?= htmlspecialchars($bioUrl2) ?>" target="_blank" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.08);color:#94a3b8;border-radius:8px;padding:8px 14px;font-size:13px">👁️ معاينة</a>
  </div>
  <div class="edit-form">
    <form method="POST">
      <input type="hidden" name="bio_action" value="save_profile">
      <input type="hidden" name="photo_url" id="mPhotoUrl" value="<?= htmlspecialchars($bio['photo_url']??'') ?>">
      <input type="hidden" name="cover_photo_url" id="mCoverUrl" value="<?= htmlspecialchars($bio['cover_photo_url']??'') ?>">
      <label>الاسم المعروض</label>
      <input type="text" name="display_name" value="<?= htmlspecialchars($bio['display_name'] ?? $client['full_name']) ?>"
        style="width:100%;background:var(--input);border:1.5px solid rgba(255,255,255,0.07);color:var(--text);border-radius:10px;padding:10px 14px;font-size:14px;font-family:'Cairo',sans-serif;margin-bottom:12px">
      <label>نبذة تعريفية</label>
      <textarea name="bio_text" rows="3"
        style="width:100%;background:var(--input);border:1.5px solid rgba(255,255,255,0.07);color:var(--text);border-radius:10px;padding:10px 14px;font-size:14px;font-family:'Cairo',sans-serif;margin-bottom:12px;resize:vertical"><?= htmlspecialchars($bio['bio_text'] ?? '') ?></textarea>
      <label>📸 الصورة الشخصية</label>
      <div id="mAvatarZone" onclick="document.getElementById('mAvatarFile').click()"
        style="border:2px dashed rgba(255,255,255,.12);border-radius:12px;padding:16px;text-align:center;cursor:pointer;margin-bottom:12px;position:relative">
        <input type="file" id="mAvatarFile" accept="image/*" style="display:none" onchange="mUpload(this,'avatar')">
        <?php if(!empty($bio['photo_url'])): ?>
          <img id="mAvatarImg" src="<?= htmlspecialchars($bio['photo_url']) ?>" style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid #06d6a0;display:block;margin:0 auto 8px">
          <div style="font-size:12px;color:#64748b">انقر لتغيير الصورة</div>
        <?php else: ?>
          <div id="mAvatarPh"><div style="font-size:32px">📸</div><div style="font-size:12px;color:#64748b;margin-top:4px">انقر لرفع صورتك</div></div>
        <?php endif; ?>
        <div id="mAvatarLd" style="display:none;font-size:12px;color:#06d6a0;margin-top:6px">⏳ جاري الرفع...</div>
      </div>

      <label>🖼️ صورة الغلاف (اختيارية)</label>
      <div id="mCoverZone" onclick="document.getElementById('mCoverFile').click()"
        style="border:2px dashed rgba(255,255,255,.12);border-radius:12px;padding:12px;text-align:center;cursor:pointer;margin-bottom:12px;position:relative">
        <input type="file" id="mCoverFile" accept="image/*" style="display:none" onchange="mUpload(this,'cover')">
        <?php if(!empty($bio['cover_photo_url'])): ?>
          <img id="mCoverImg" src="<?= htmlspecialchars($bio['cover_photo_url']) ?>" style="width:100%;height:70px;object-fit:cover;border-radius:8px;display:block">
          <div style="font-size:12px;color:#64748b;margin-top:6px">انقر لتغيير الغلاف</div>
        <?php else: ?>
          <div id="mCoverPh"><div style="font-size:28px">🖼️</div><div style="font-size:12px;color:#64748b;margin-top:4px">صورة الغلاف خلف صورتك الشخصية</div></div>
        <?php endif; ?>
        <div id="mCoverLd" style="display:none;font-size:12px;color:#06d6a0;margin-top:6px">⏳ جاري الرفع...</div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px">
        <div>
          <label>ثيم</label>
          <select name="theme" style="width:100%;background:var(--input);border:1.5px solid rgba(255,255,255,0.07);color:var(--text);border-radius:10px;padding:10px 14px;font-size:14px;font-family:'Cairo',sans-serif">
            <?php foreach(['dark'=>'🌑 Dark','ocean'=>'🌊 Ocean','purple'=>'🟣 Purple','sunset'=>'🌅 Sunset','forest'=>'🌲 Forest','light'=>'☀️ Light'] as $k=>$v): ?>
            <option value="<?= $k ?>" <?= ($bio['theme']??'dark')===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>لون الأزرار</label>
          <input type="color" name="btn_color" value="<?= htmlspecialchars($bio['btn_color']??'#6366f1') ?>"
            style="width:100%;height:48px;border:1.5px solid rgba(255,255,255,0.07);border-radius:10px;padding:4px 8px;background:var(--input)">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px">
        <div>
          <label>الخط</label>
          <select name="font_family" style="width:100%;background:var(--input);border:1.5px solid rgba(255,255,255,0.07);color:var(--text);border-radius:10px;padding:10px 14px;font-size:14px;font-family:'Cairo',sans-serif">
            <?php foreach(['Tajawal','Cairo','Almarai','Poppins','Roboto','Inter'] as $f): ?>
            <option value="<?= $f ?>" <?= ($bio['font_family']??'Tajawal')===$f?'selected':'' ?>><?= $f ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>حجم الخط: <span id="fsDisplay"><?= (int)($bio['font_size']??16) ?></span>px</label>
          <input type="range" name="font_size" min="12" max="24" value="<?= (int)($bio['font_size']??16) ?>"
            oninput="document.getElementById('fsDisplay').textContent=this.value"
            style="width:100%;margin-top:12px">
        </div>
      </div>

      <button type="submit" class="save-btn" style="width:100%">💾 حفظ الصفحة</button>
    </form>
  </div>
</div>

<!-- Buttons -->
<div class="qr-card">
  <div class="qr-card-header" style="border-bottom:none">
    <div style="font-size:22px">🔗</div>
    <div class="qr-title"><h3>أزرار التواصل</h3><div class="meta"><span><?= count($bioButtons) ?> زر</span></div></div>
  </div>
  <div class="edit-form">
    <form method="POST" style="margin-bottom:20px">
      <input type="hidden" name="bio_action" value="add_btn">
      <label>نوع الزر</label>
      <input type="hidden" name="btn_type" id="mBtnType" value="instagram">
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:7px;margin-bottom:12px">
        <?php
        $mBtnTypes=['instagram'=>'Instagram','twitter'=>'Twitter','facebook'=>'Facebook','tiktok'=>'TikTok','snapchat'=>'Snapchat','youtube'=>'YouTube','linkedin'=>'LinkedIn','whatsapp'=>'WhatsApp','phone'=>'هاتف','email'=>'بريد','maps'=>'خريطة','website'=>'موقع','custom'=>'مخصص'];
        foreach($mBtnTypes as $k=>$v): ?>
        <div onclick="mSelBtn('<?= $k ?>','<?= addslashes($v) ?>',this)"
          id="mbtn_<?= $k ?>"
          style="background:<?= getBtnTypeBg($k) ?>;border:2px solid transparent;border-radius:10px;padding:8px 4px;cursor:pointer;text-align:center;display:flex;flex-direction:column;align-items:center;gap:4px;transition:all .2s<?= $k==='instagram'?';border-color:#fff':'' ?>">
          <?= getBioIcon($k,24) ?>
          <span style="font-size:10px;color:#fff;font-weight:700"><?= htmlspecialchars($v) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:8px;margin-bottom:10px">
        <input type="text" name="btn_label" id="clientBtnLabel" placeholder="عنوان الزر" required
          style="flex:1;background:var(--input);border:1.5px solid rgba(255,255,255,0.07);color:var(--text);border-radius:10px;padding:10px 14px;font-size:14px;font-family:'Cairo',sans-serif">
      </div>
      <input type="text" name="btn_value" id="clientBtnValue" placeholder="https://..." required
        style="direction:ltr;width:100%;background:var(--input);border:1.5px solid rgba(255,255,255,0.07);color:var(--text);border-radius:10px;padding:10px 14px;font-size:14px;margin-bottom:10px">
      <button type="submit" class="save-btn">➕ إضافة</button>
    </form>

    <?php foreach($bioButtons as $bb): ?>
    <div style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.07);border-radius:10px;margin-bottom:8px;overflow:hidden">
      <div style="width:34px;height:34px;border-radius:8px;overflow:hidden;flex-shrink:0;background:<?= getBtnTypeBg($bb['btn_type']) ?>;display:flex;align-items:center;justify-content:center">
        <?= getBioIcon($bb['btn_type'],18) ?>
      </div>
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;color:#fff;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($bb['label']) ?></div>
        <div style="font-size:10px;color:#64748b;direction:ltr;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($bb['value']) ?></div>
      </div>
      <div style="display:flex;gap:4px;flex-shrink:0">
        <!-- ترتيب للأعلى -->
        <form method="POST" action="#bio" style="display:inline">
          <input type="hidden" name="bio_action" value="move_btn">
          <input type="hidden" name="btn_id" value="<?= $bb['id'] ?>">
          <input type="hidden" name="direction" value="up">
          <button type="submit" style="background:rgba(99,102,241,0.2);border:none;border-radius:6px;color:#818cf8;padding:5px 8px;cursor:pointer;font-size:12px">↑</button>
        </form>
        <!-- ترتيب للأسفل -->
        <form method="POST" action="#bio" style="display:inline">
          <input type="hidden" name="bio_action" value="move_btn">
          <input type="hidden" name="btn_id" value="<?= $bb['id'] ?>">
          <input type="hidden" name="direction" value="down">
          <button type="submit" style="background:rgba(99,102,241,0.2);border:none;border-radius:6px;color:#818cf8;padding:5px 8px;cursor:pointer;font-size:12px">↓</button>
        </form>
        <!-- حذف -->
        <form method="POST" action="#bio" onsubmit="return confirm('حذف هذا الزر؟')" style="display:inline">
          <input type="hidden" name="bio_action" value="del_btn">
          <input type="hidden" name="btn_id" value="<?= $bb['id'] ?>">
          <button type="submit" style="background:rgba(247,37,133,0.15);border:none;border-radius:6px;color:#f72585;padding:5px 8px;cursor:pointer;font-size:12px">🗑️</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

</div><!-- end panel-bio -->

</div><!-- end container -->

<div class="footer">
  Développement par Print &amp; Design
</div>

<script>
function copyText(text, btn) {
  navigator.clipboard.writeText(text).then(function() {
    var orig = btn.innerHTML;
    btn.innerHTML = '✅';
    setTimeout(function(){ btn.innerHTML = orig; }, 1800);
  });
}

function showTab(tab) {
  var isQr = tab === 'qr';
  document.getElementById('panel-qr').style.display  = isQr ? 'block' : 'none';
  document.getElementById('panel-bio').style.display  = isQr ? 'none'  : 'block';
  var tQr  = document.getElementById('tab-qr');
  var tBio = document.getElementById('tab-bio');
  tQr.style.color        = isQr ? '#06d6a0' : '#64748b';
  tQr.style.borderBottom = isQr ? '3px solid #06d6a0' : '3px solid transparent';
  tBio.style.color        = isQr ? '#64748b' : '#818cf8';
  tBio.style.borderBottom = isQr ? '3px solid transparent' : '3px solid #818cf8';
}

var mBtnPH = {
  instagram:'https://instagram.com/username', twitter:'https://x.com/username',
  facebook:'https://facebook.com/page', tiktok:'https://tiktok.com/@username',
  snapchat:'https://snapchat.com/add/username', youtube:'https://youtube.com/@channel',
  linkedin:'https://linkedin.com/in/username', whatsapp:'+966 555 000 000',
  phone:'+966 555 000 000', email:'email@example.com',
  maps:'https://maps.app.goo.gl/...', website:'https://example.com', custom:'https://...'
};
var mBtnLabels = {
  instagram:'Instagram',twitter:'Twitter / X',facebook:'Facebook',tiktok:'TikTok',
  snapchat:'Snapchat',youtube:'YouTube',linkedin:'LinkedIn',whatsapp:'واتساب',
  phone:'هاتف',email:'بريد إلكتروني',maps:'خريطة Google',website:'موقع ويب',custom:''
};

// Icon grid selector
function mSelBtn(k, label, el) {
  document.querySelectorAll('[id^="mbtn_"]').forEach(function(c){ c.style.borderColor='transparent'; });
  el.style.borderColor='#fff';
  document.getElementById('mBtnType').value = k;
  document.getElementById('clientBtnLabel').value = mBtnLabels[k] || '';
  document.getElementById('clientBtnValue').placeholder = mBtnPH[k] || 'https://...';
  document.getElementById('clientBtnValue').value = '';
}

// AJAX photo upload (client)
var mClientToken = '<?= htmlspecialchars($client['token'] ?? '', ENT_QUOTES) ?>';
function mUpload(input, type) {
  if (!input.files[0]) return;
  var fd = new FormData();
  fd.append('photo', input.files[0]);
  fd.append('token', mClientToken);
  var ld = document.getElementById(type === 'avatar' ? 'mAvatarLd' : 'mCoverLd');
  ld.style.display = 'block';
  fetch('/qr_manager/upload_bio.php', { method:'POST', body:fd })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      ld.style.display = 'none';
      if (data.success) {
        if (type === 'avatar') {
          document.getElementById('mPhotoUrl').value = data.url;
          var img = document.getElementById('mAvatarImg');
          if (img) { img.src = data.url; }
          else {
            var i = document.createElement('img'); i.id = 'mAvatarImg'; i.src = data.url;
            i.style.cssText = 'width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid #06d6a0;display:block;margin:0 auto 8px';
            document.getElementById('mAvatarZone').insertBefore(i, ld);
          }
        } else {
          document.getElementById('mCoverUrl').value = data.url;
          var img = document.getElementById('mCoverImg');
          if (img) { img.src = data.url; }
          else {
            var i = document.createElement('img'); i.id = 'mCoverImg'; i.src = data.url;
            i.style.cssText = 'width:100%;height:70px;object-fit:cover;border-radius:8px;display:block';
            document.getElementById('mCoverZone').insertBefore(i, ld);
          }
        }
      } else { alert('❌ ' + data.error); }
    })
    .catch(function(){ ld.style.display = 'none'; alert('فشل الرفع'); });
}

// Auto-open bio tab if URL ends with #bio OR if bio action was just performed
if (window.location.hash === '#bio') {
    showTab('bio');
    // Scroll to bio section smoothly
    setTimeout(function(){ var el=document.getElementById('panel-bio'); if(el) el.scrollIntoView({behavior:'smooth',block:'start'}); }, 100);
}
<?php if(isset($_POST['bio_action'])): ?>
// Remain on bio tab after any bio form submission
window.addEventListener('DOMContentLoaded', function(){ showTab('bio'); });
<?php endif; ?>
</script>
</body>
</html>
