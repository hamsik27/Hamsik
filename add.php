<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'إضافة رمز QR جديد';
$pageDesc  = 'أنشئ رمز QR ديناميكي';
$activeNav = 'add';

$preClientId = (int)($_GET['client_id'] ?? 0);
$clients = $pdo->query("SELECT id, full_name FROM clients WHERE is_active=1 ORDER BY full_name")->fetchAll();

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = trim($_POST['title'] ?? '');
    $url       = trim($_POST['destination_url'] ?? '');
    $code      = trim($_POST['short_code'] ?? '');
    $clientId  = (int)($_POST['client_id'] ?? 0);
    $qrColor   = trim($_POST['qr_color'] ?? '#000000');
    $qrBgColor = trim($_POST['qr_bg_color'] ?? '#ffffff');
    $qrLogoUrl = trim($_POST['qr_logo_url'] ?? '');

    if ($code === '') {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $code  = '';
        for ($i = 0; $i < 8; $i++) $code .= $chars[rand(0, strlen($chars)-1)];
    }

    if ($title && $url) {
        try {
            $stmt = $pdo->prepare("INSERT INTO qr_links (client_id, title, destination_url, short_code, is_active, qr_color, qr_bg_color, qr_logo_url)
                                   VALUES (?,?,?,?,1,?,?,?)");
            $stmt->execute([
                $clientId > 0 ? $clientId : null,
                $title, $url, $code,
                $qrColor, $qrBgColor,
                $qrLogoUrl ?: null
            ]);

            if ($clientId > 0) {
                header('Location: /qr_manager/admin/client_view.php?id=' . $clientId);
            } else {
                header('Location: /qr_manager/admin/dashboard.php');
            }
            exit;

        } catch(Exception $e) {
            $msg = 'error: ' . $e->getMessage();
        }
    } else {
        $msg = 'empty';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.design-box {
  background: var(--bg-input);
  border: 1.5px solid var(--border);
  border-radius: 14px;
  overflow: hidden;
  margin-bottom: 20px;
  transition: border-color .2s;
}
.design-box.active { border-color: var(--accent); }

.design-header {
  display: flex; align-items: center; gap: 12px;
  padding: 14px 18px; cursor: pointer; user-select: none;
}
.design-header:hover { background: rgba(255,255,255,.03); }
.design-title { flex: 1; }
.design-title h3 { font-size: 14px; font-weight: 700; color: #fff; margin: 0; }
.design-title p  { font-size: 12px; color: var(--text-muted); margin: 2px 0 0; }
.optional-badge {
  font-size: 11px; padding: 3px 10px; border-radius: 99px;
  background: rgba(6,214,160,.12); color: var(--accent); font-weight: 700;
}
.design-body { padding: 18px; display: none; }
.design-body.open { display: block; }

/* Color pickers */
.colors-row { display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap; margin-bottom: 20px; }
.color-item { display: flex; flex-direction: column; gap: 8px; }
.color-item label { font-size: 12px; color: var(--text-muted); font-weight: 600; }
.color-item input[type=color] {
  width: 56px; height: 44px;
  border: 2px solid var(--border); border-radius: 10px;
  cursor: pointer; background: none; padding: 2px;
}

/* Live preview */
.preview-wrap {
  flex: 1; min-width: 160px;
}
.preview-wrap label { font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 8px; font-weight: 600; }
.qr-preview-box {
  display: inline-block;
  padding: 10px; border-radius: 12px;
  border: 2px solid rgba(255,255,255,.08);
  position: relative;
}
.qr-preview-box img { display: block; border-radius: 6px; }
.logo-overlay {
  position: absolute; top: 50%; left: 50%;
  transform: translate(-50%,-50%);
  width: 30%; height: 30%;
  background: white; border-radius: 6px;
  display: flex; align-items: center; justify-content: center;
  overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.4);
}
.logo-overlay img { width: 100%; height: 100%; object-fit: contain; }
</style>

<div style="max-width:640px">

<?php if ($msg): ?>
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
      <select name="client_id" class="form-control" style="direction:rtl">
        <option value="0">— بدون عميل —</option>
        <?php foreach ($clients as $cl): ?>
        <option value="<?= $cl['id'] ?>" <?= $preClientId==$cl['id']?'selected':'' ?>>
          <?= htmlspecialchars($cl['full_name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>

    <!-- Title -->
    <div class="form-group">
      <label>العنوان *</label>
      <input type="text" name="title" class="form-control rtl-input"
        placeholder="مثال: موقع المطعم، صفحة فيسبوك..." required>
    </div>

    <!-- URL -->
    <div class="form-group">
      <label>رابط الوجهة *</label>
      <input type="url" name="destination_url" id="destUrl" class="form-control"
        placeholder="https://example.com" style="direction:ltr" required>
    </div>

    <!-- Short code -->
    <div class="form-group">
      <label>الرمز القصير (اختياري)</label>
      <div style="display:flex;gap:8px">
        <input type="text" name="short_code" id="shortCode" class="form-control"
          placeholder="my-qr-01" style="direction:ltr">
        <button type="button" class="btn btn-secondary" onclick="genCode()" style="flex-shrink:0" title="توليد تلقائي">🎲</button>
      </div>
      <p class="form-hint">اتركه فارغاً للتوليد التلقائي</p>
    </div>

    <!-- ═══════════════════════════════════════════
         🎨 تخصيص شكل QR — اختياري
    ═══════════════════════════════════════════ -->
    <div class="design-box" id="designBox">
      <div class="design-header" onclick="toggleDesign()">
        <span style="font-size:22px">🎨</span>
        <div class="design-title">
          <h3>تخصيص شكل رمز QR</h3>
          <p>ألوان مخصصة + شعار في وسط الرمز</p>
        </div>
        <span class="optional-badge">اختياري</span>
        <span id="designArrow" style="color:var(--text-muted);font-size:12px;margin-right:4px">▼</span>
      </div>

      <div class="design-body" id="designBody">

        <div class="colors-row">
          <!-- Color pickers -->
          <div class="color-item">
            <label>لون النقاط</label>
            <input type="color" name="qr_color" id="qrColor" value="#000000" oninput="updatePreview()">
            <span style="font-size:11px;color:var(--text-muted)" id="colorVal">#000000</span>
          </div>
          <div class="color-item">
            <label>لون الخلفية</label>
            <input type="color" name="qr_bg_color" id="qrBgColor" value="#ffffff" oninput="updatePreview()">
            <span style="font-size:11px;color:var(--text-muted)" id="bgVal">#ffffff</span>
          </div>

          <!-- Live Preview -->
          <div class="preview-wrap">
            <label>معاينة مباشرة</label>
            <div class="qr-preview-box" id="previewBox" style="background:#ffffff">
              <img id="previewImg"
                src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=https://example.com&color=000000&bgcolor=ffffff&margin=4&ecc=H"
                width="110" height="110" alt="QR Preview">
              <div class="logo-overlay" id="logoOverlay" style="display:none">
                <img id="logoPreviewImg" src="" alt="logo" onerror="hideLogo()">
              </div>
            </div>
          </div>
        </div>

        <!-- Logo URL -->
        <div class="form-group" style="margin-bottom:0">
          <label>🖼️ رابط الشعار (اختياري)</label>
          <input type="url" name="qr_logo_url" id="qrLogoUrl" class="form-control"
            placeholder="https://i.ibb.co/example/logo.png"
            style="direction:ltr"
            oninput="updateLogo()">
          <div id="logoWarn" style="display:none;background:rgba(247,37,133,0.12);border:1px solid rgba(247,37,133,0.3);color:#f72585;border-radius:8px;padding:10px 14px;font-size:13px;margin-top:8px">
            ⚠️ هذا رابط مشاهدة وليس رابط صورة مباشر!<br>
            في imgbb اختر <strong>"Direct link"</strong> (الرابط المباشر) — يبدأ بـ <strong>i.ibb.co</strong>
          </div>
          <p class="form-hint">
            ارفع شعارك مجاناً على
            <a href="https://imgbb.com" target="_blank" style="color:var(--accent)">imgbb.com</a>
            ← بعد الرفع اختر <strong style="color:#fff">Direct link</strong> (يبدأ بـ i.ibb.co)
          </p>
        </div>

        <!-- Color presets -->
        <div style="margin-top:14px">
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;font-weight:600">ألوان جاهزة</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="preset-btn" onclick="setPreset('#000000','#ffffff')" style="background:#000;border:2px solid #fff">⬛</button>
            <button type="button" class="preset-btn" onclick="setPreset('#06d6a0','#0b1120')" style="background:#06d6a0">🟩</button>
            <button type="button" class="preset-btn" onclick="setPreset('#4361ee','#ffffff')" style="background:#4361ee">🟦</button>
            <button type="button" class="preset-btn" onclick="setPreset('#f72585','#ffffff')" style="background:#f72585">🟥</button>
            <button type="button" class="preset-btn" onclick="setPreset('#fb923c','#ffffff')" style="background:#fb923c">🟧</button>
            <button type="button" class="preset-btn" onclick="setPreset('#8b5cf6','#ffffff')" style="background:#8b5cf6">🟪</button>
            <button type="button" class="preset-btn" onclick="setPreset('#1a1a2e','#e94560')" style="background:#1a1a2e;border:2px solid #e94560">🖤</button>
          </div>
        </div>

      </div>
    </div>

    <!-- Submit -->
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <button type="submit" class="btn btn-primary">🚀 إنشاء رمز QR</button>
      <a href="/qr_manager/admin/dashboard.php" class="btn btn-secondary">إلغاء</a>
    </div>

  </form>
  </div>
</div>
</div>

<style>
.preset-btn {
  width: 36px; height: 36px; border-radius: 8px;
  border: 2px solid rgba(255,255,255,.2);
  cursor: pointer; font-size: 18px;
  display: flex; align-items: center; justify-content: center;
  transition: transform .15s, box-shadow .15s;
}
.preset-btn:hover { transform: scale(1.15); box-shadow: 0 4px 12px rgba(0,0,0,.4); }
</style>

<script>
/* ── Toggle design section ── */
function toggleDesign() {
  var body = document.getElementById('designBody');
  var box  = document.getElementById('designBox');
  var arr  = document.getElementById('designArrow');
  var open = body.classList.toggle('open');
  box.classList.toggle('active', open);
  arr.textContent = open ? '▲' : '▼';
}

/* ── Generate short code ── */
function genCode() {
  var c = 'abcdefghijklmnopqrstuvwxyz0123456789', r = '';
  for (var i = 0; i < 8; i++) r += c[Math.floor(Math.random()*c.length)];
  document.getElementById('shortCode').value = r;
}

/* ── Update QR preview ── */
function updatePreview() {
  var url   = document.getElementById('destUrl').value.trim() || 'https://example.com';
  var color = document.getElementById('qrColor').value.replace('#','');
  var bg    = document.getElementById('qrBgColor').value.replace('#','');

  document.getElementById('colorVal').textContent = '#' + color;
  document.getElementById('bgVal').textContent    = '#' + bg;

  var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=110x110'
            + '&data=' + encodeURIComponent(url)
            + '&color=' + color
            + '&bgcolor=' + bg
            + '&margin=4&ecc=H';

  document.getElementById('previewImg').src = qrUrl;
  document.getElementById('previewBox').style.background = '#' + bg;
}

/* ── Update logo overlay ── */
function fixImgbbUrl(url) {
  // Convert viewer link https://ibb.co/ID to direct https://i.ibb.co/ID
  var viewerMatch = url.match(/^https?:\/\/ibb\.co\/([a-zA-Z0-9]+)$/);
  if (viewerMatch) return null; // can't convert without filename, show warning
  // If already direct link i.ibb.co - OK
  return url;
}

function updateLogo() {
  var raw     = document.getElementById('qrLogoUrl').value.trim();
  var overlay = document.getElementById('logoOverlay');
  var img     = document.getElementById('logoPreviewImg');
  var warn    = document.getElementById('logoWarn');

  if (!raw) { overlay.style.display='none'; if(warn) warn.style.display='none'; return; }

  // Detect wrong ibb.co viewer link (not i.ibb.co)
  if (/^https?:\/\/ibb\.co\//.test(raw) && !/^https?:\/\/i\.ibb\.co\//.test(raw)) {
    if(warn) warn.style.display='block';
    overlay.style.display='none';
    return;
  }
  if(warn) warn.style.display='none';
  img.src = raw;
  overlay.style.display = 'flex';
}
function hideLogo() {
  document.getElementById('logoOverlay').style.display = 'none';
}

/* ── Color presets ── */
function setPreset(color, bg) {
  document.getElementById('qrColor').value   = color;
  document.getElementById('qrBgColor').value = bg;
  updatePreview();
}

/* ── Auto-update preview on URL change ── */
document.getElementById('destUrl').addEventListener('input', updatePreview);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
