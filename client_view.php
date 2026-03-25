<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$client = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
$client->execute([$id]);
$client = $client->fetch();

if (!$client) {
    header('Location: /qr_manager/admin/clients.php');
    exit;
}

$pageTitle = 'عميل: ' . $client['full_name'];
$pageDesc  = 'رموز QR الخاصة بهذا العميل';
$activeNav = 'clients';

// Get QR codes for this client
$qrCodes = $pdo->prepare("SELECT * FROM qr_links WHERE client_id = ? ORDER BY created_at DESC");
$qrCodes->execute([$id]);
$qrCodes = $qrCodes->fetchAll();

$clientUrl = 'http://printdesigne27.infinityfree.me/qr_manager/manage.php?token=' . $client['token'];
$totalClicks = array_sum(array_column($qrCodes, 'clicks'));

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Back button -->
<div style="margin-bottom:20px;display:flex;gap:10px;flex-wrap:wrap">
  <a href="/qr_manager/admin/clients.php" class="btn btn-secondary btn-sm">← قائمة العملاء</a>
  <a href="/qr_manager/admin/client_edit.php?id=<?= $id ?>" class="btn btn-warning btn-sm">✏️ تعديل</a>
</div>

<!-- Client Info Card -->
<div class="card" style="margin-bottom:20px">
  <div class="card-body">
    <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
      <!-- Avatar -->
      <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--accent),var(--accent-2));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:26px;flex-shrink:0">
        👤
      </div>

      <!-- Info -->
      <div style="flex:1;min-width:0">
        <div style="font-size:20px;font-weight:800;color:#fff;margin-bottom:4px">
          <?= htmlspecialchars($client['full_name']) ?>
        </div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:13px;color:var(--text-muted)">
          <?php if ($client['phone']): ?>
          <span>📞 <?= htmlspecialchars($client['phone']) ?></span>
          <?php endif; ?>
          <?php if ($client['email']): ?>
          <span>📧 <?= htmlspecialchars($client['email']) ?></span>
          <?php endif; ?>
          <span>📅 <?= date('Y/m/d', strtotime($client['created_at'])) ?></span>
        </div>
        <?php if ($client['notes']): ?>
        <div style="margin-top:6px;font-size:12px;color:var(--text-muted)">
          📝 <?= htmlspecialchars($client['notes']) ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Stats -->
      <div style="display:flex;gap:16px;text-align:center;flex-shrink:0">
        <div>
          <div style="font-size:24px;font-weight:800;color:var(--accent)"><?= count($qrCodes) ?></div>
          <div style="font-size:11px;color:var(--text-muted)">رمز QR</div>
        </div>
        <div>
          <div style="font-size:24px;font-weight:800;color:#818cf8"><?= number_format($totalClicks) ?></div>
          <div style="font-size:11px;color:var(--text-muted)">نقرة</div>
        </div>
      </div>
    </div>

    <!-- Client URL -->
    <div style="margin-top:18px;padding:14px;background:var(--bg-input);border-radius:10px;border:1px solid var(--border)">
      <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px">🔗 رابط العميل الخاص (شاركه مع العميل)</div>
      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <code style="font-family:'Fira Code',monospace;font-size:12px;color:var(--accent);flex:1;word-break:break-all;direction:ltr">
          <?= htmlspecialchars($clientUrl) ?>
        </code>
        <button class="btn btn-primary btn-sm" onclick="copyText('<?= htmlspecialchars($clientUrl, ENT_QUOTES) ?>',this)">
          📋 نسخ الرابط
        </button>
        <a href="<?= htmlspecialchars($clientUrl) ?>" target="_blank" class="btn btn-secondary btn-sm">
          👁️ معاينة
        </a>
      </div>
    </div>
  </div>
</div>

<?php
// Bio Link info
$bioData = $pdo->prepare("SELECT * FROM bio_links WHERE client_id = ? LIMIT 1");
$bioData->execute([$id]);
$bioData = $bioData->fetch();
$bioUrl = 'http://printdesigne27.infinityfree.me/qr_manager/bio.php?token=' . $client['token'];
$bioQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($bioUrl) . '&color=6366f1&bgcolor=0f172a&margin=8&ecc=H';
?>

<!-- Bio Link Card -->
<div class="card" style="margin-bottom:20px">
  <div class="card-header">
    <h2>🔗 <span>Bio Link</span></h2>
    <a href="/qr_manager/admin/bio_edit.php?client_id=<?= $id ?>" class="btn btn-primary btn-sm">✏️ تعديل Bio Link</a>
  </div>
  <div class="card-body">
    <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap">

      <!-- QR -->
      <div style="text-align:center;flex-shrink:0">
        <div style="background:#0f172a;border:1px solid var(--border);border-radius:12px;padding:10px;display:inline-block">
          <img src="<?= htmlspecialchars($bioQrUrl) ?>" width="120" height="120" style="display:block;border-radius:6px" alt="Bio QR">
        </div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:6px">QR Code للبيو</div>
        <a href="<?= htmlspecialchars($bioQrUrl) ?>" download="bio-qr-<?= $id ?>.png"
           style="font-size:11px;color:var(--accent);display:block;margin-top:4px">⬇️ تحميل</a>
      </div>

      <!-- Info -->
      <div style="flex:1;min-width:0">
        <?php if ($bioData): ?>
          <div style="display:flex;gap:10px;align-items:center;margin-bottom:10px;flex-wrap:wrap">
            <?php if ($bioData['photo_url']): ?>
            <img src="<?= htmlspecialchars($bioData['photo_url']) ?>"
              style="width:50px;height:50px;border-radius:50%;object-fit:cover;border:2px solid var(--accent)">
            <?php endif; ?>
            <div>
              <div style="font-size:16px;font-weight:800;color:#fff"><?= htmlspecialchars($bioData['display_name'] ?: $client['full_name']) ?></div>
              <div style="font-size:12px;color:var(--text-muted)"><?= $bioData['is_active'] ? '● نشطة' : '● معطلة' ?></div>
            </div>
          </div>
          <?php if ($bioData['bio_text']): ?>
          <div style="font-size:13px;color:var(--text-muted);margin-bottom:10px"><?= htmlspecialchars(mb_substr($bioData['bio_text'],0,100)) ?>...</div>
          <?php endif; ?>
          <?php
            $btnCount = $pdo->prepare("SELECT COUNT(*) FROM bio_buttons WHERE bio_id=?");
            $btnCount->execute([$bioData['id']]);
            $btnCount = $btnCount->fetchColumn();
          ?>
          <span class="badge badge-click" style="margin-bottom:10px">🔗 <?= $btnCount ?> أزرار</span>
          <span class="badge" style="background:rgba(99,102,241,0.15);color:#818cf8;margin-bottom:10px">🎨 <?= htmlspecialchars($bioData['theme'] ?? 'dark') ?></span>
        <?php else: ?>
          <div class="alert alert-info" style="margin:0">
            <span>ℹ️</span> لم يتم إعداد Bio Link بعد. اضغط "تعديل Bio Link" لإنشاء الصفحة.
          </div>
        <?php endif; ?>

        <div style="margin-top:10px;padding:10px;background:var(--bg-input);border-radius:8px;border:1px solid var(--border)">
          <div style="font-size:11px;color:var(--text-muted);margin-bottom:5px">🔗 رابط صفحة Bio</div>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <code style="font-size:11px;color:var(--accent);flex:1;word-break:break-all;direction:ltr"><?= htmlspecialchars($bioUrl) ?></code>
            <button class="btn btn-secondary btn-sm" onclick="copyText('<?= htmlspecialchars($bioUrl,ENT_QUOTES) ?>',this)">📋</button>
            <a href="<?= htmlspecialchars($bioUrl) ?>" target="_blank" class="btn btn-info btn-sm">👁️</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- QR Codes -->
<div class="card">
  <div class="card-header">
    <h2>🔳 <span>رموز QR للعميل</span></h2>
    <a href="/qr_manager/admin/add.php?client_id=<?= $id ?>" class="btn btn-primary btn-sm">➕ إضافة رمز جديد</a>
  </div>

  <?php if (empty($qrCodes)): ?>
  <div class="empty-state">
    <div class="empty-icon">🔳</div>
    <h3>لا توجد رموز QR بعد</h3>
    <p>أضف رمز QR لهذا العميل</p>
    <a href="/qr_manager/admin/add.php?client_id=<?= $id ?>" class="btn btn-primary" style="margin-top:16px">➕ إضافة رمز</a>
  </div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>العنوان</th>
          <th>الرمز القصير</th>
          <th>رابط الوجهة</th>
          <th>النقرات</th>
          <th>الحالة</th>
          <th>الإجراءات</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($qrCodes as $qr):
          $goUrl = 'http://printdesigne27.infinityfree.me/qr_manager/go.php?id=' . $qr['short_code'];
        ?>
        <tr>
          <td style="font-weight:600"><?= htmlspecialchars($qr['title']) ?></td>
          <td>
            <div class="short-code-wrap">
              <span class="short-code"><?= htmlspecialchars($qr['short_code']) ?></span>
              <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($goUrl, ENT_QUOTES) ?>',this)">📋</button>
            </div>
          </td>
          <td class="url-cell">
            <a href="<?= htmlspecialchars($qr['destination_url']) ?>" target="_blank" class="url-text">
              <?= htmlspecialchars($qr['destination_url']) ?>
            </a>
          </td>
          <td><span class="badge badge-click">👆 <?= number_format($qr['clicks']) ?></span></td>
          <td>
            <span class="badge <?= $qr['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
              <?= $qr['is_active'] ? '● نشط' : '● معطل' ?>
            </span>
          </td>
          <td>
            <div class="actions">
              <button class="btn btn-info btn-sm" onclick="openQrModal('<?= htmlspecialchars($goUrl,ENT_QUOTES) ?>','<?= htmlspecialchars($qr['title'],ENT_QUOTES) ?>','<?= htmlspecialchars($qr['qr_color'] ?? '#000000',ENT_QUOTES) ?>','<?= htmlspecialchars($qr['qr_bg_color'] ?? '#ffffff',ENT_QUOTES) ?>','<?= htmlspecialchars($qr['qr_logo_url'] ?? '',ENT_QUOTES) ?>')">🔳</button>
              <a href="/qr_manager/admin/edit.php?id=<?= $qr['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
              <a href="/qr_manager/admin/delete.php?id=<?= $qr['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('حذف هذا الرمز؟')">🗑️</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
