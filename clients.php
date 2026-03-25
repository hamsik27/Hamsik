<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'إدارة العملاء';
$pageDesc  = 'جميع العملاء ورموز QR الخاصة بهم';
$activeNav = 'clients';

$clients = $pdo->query("
    SELECT c.*, 
           COUNT(q.id) as qr_count,
           COALESCE(SUM(q.clicks), 0) as total_clicks
    FROM clients c
    LEFT JOIN qr_links q ON q.client_id = c.id
    GROUP BY c.id
    ORDER BY c.created_at DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div></div>
  <a href="/qr_manager/admin/client_add.php" class="btn btn-primary">➕ إضافة عميل جديد</a>
</div>

<div class="card">
  <div class="card-header">
    <h2>👥 <span>قائمة العملاء</span></h2>
    <span style="font-size:13px;color:var(--text-muted)"><?= count($clients) ?> عميل</span>
  </div>

  <?php if (empty($clients)): ?>
  <div class="empty-state">
    <div class="empty-icon">👥</div>
    <h3>لا يوجد عملاء بعد</h3>
    <p>أضف أول عميل وأعطه رابط إدارة رمز QR الخاص به</p>
    <a href="/qr_manager/admin/client_add.php" class="btn btn-primary" style="margin-top:16px">➕ إضافة عميل</a>
  </div>
  <?php else: ?>

  <!-- Desktop Table -->
  <div class="table-wrap" style="overflow-x:auto;-webkit-overflow-scrolling:touch" id="clientsTable">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>الاسم</th>
          <th>الهاتف</th>
          <th>رموز QR</th>
          <th>النقرات</th>
          <th>الحالة</th>
          <th>رابط العميل</th>
          <th>الإجراءات</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clients as $c):
          $clientUrl = BASE_URL . '/manage.php?token=' . $c['token'];
        ?>
        <tr>
          <td class="num" style="color:#475569"><?= $c['id'] ?></td>
          <td style="font-weight:700;color:#fff"><?= htmlspecialchars($c['full_name']) ?></td>
          <td style="color:var(--text-muted);direction:ltr"><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
          <td><span class="badge badge-click">🔳 <?= $c['qr_count'] ?></span></td>
          <td><span class="badge badge-click">👆 <?= number_format($c['total_clicks']) ?></span></td>
          <td>
            <?php if ($c['is_active']): ?>
              <span class="badge badge-active">● نشط</span>
            <?php else: ?>
              <span class="badge badge-inactive">● معطل</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="short-code-wrap">
              <span class="short-code" style="font-size:11px;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($clientUrl) ?>">
                <?= substr($c['token'], 0, 12) ?>...
              </span>
              <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($clientUrl, ENT_QUOTES) ?>',this)" title="نسخ رابط العميل">📋</button>
            </div>
          </td>
          <td>
            <div class="actions">
              <a href="/qr_manager/admin/client_view.php?id=<?= $c['id'] ?>" class="btn btn-info btn-sm" title="عرض رموز العميل">🔳</a>
              <a href="/qr_manager/admin/client_edit.php?id=<?= $c['id'] ?>" class="btn btn-warning btn-sm" title="تعديل">✏️</a>
              <a href="/qr_manager/admin/client_delete.php?id=<?= $c['id'] ?>" class="btn btn-danger btn-sm" title="حذف"
                 onclick="return confirm('حذف العميل <?= htmlspecialchars($c['full_name'], ENT_QUOTES) ?>؟')">🗑️</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Mobile Cards -->
  <div class="client-cards" id="clientCards">
    <?php foreach ($clients as $c):
      $clientUrl = BASE_URL . '/manage.php?token=' . $c['token'];
    ?>
    <div class="client-card">
      <div class="cc-top">
        <div class="cc-avatar"><?= mb_substr($c['full_name'], 0, 1) ?></div>
        <div class="cc-info">
          <div class="cc-name"><?= htmlspecialchars($c['full_name']) ?></div>
          <?php if($c['phone']): ?>
          <div class="cc-phone">📞 <?= htmlspecialchars($c['phone']) ?></div>
          <?php endif; ?>
        </div>
        <div>
          <?php if($c['is_active']): ?>
            <span class="badge badge-active" style="font-size:11px">● نشط</span>
          <?php else: ?>
            <span class="badge badge-inactive" style="font-size:11px">● معطل</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="cc-stats">
        <div class="cc-stat"><span class="cc-sv"><?= $c['qr_count'] ?></span><span class="cc-sl">رمز QR</span></div>
        <div class="cc-stat"><span class="cc-sv"><?= number_format($c['total_clicks']) ?></span><span class="cc-sl">نقرة</span></div>
      </div>
      <div class="cc-actions">
        <a href="/qr_manager/admin/client_view.php?id=<?= $c['id'] ?>" class="btn btn-info btn-sm" style="flex:1">🔳 عرض</a>
        <a href="/qr_manager/admin/client_edit.php?id=<?= $c['id'] ?>" class="btn btn-warning btn-sm" style="flex:1">✏️ تعديل</a>
        <button class="btn btn-secondary btn-sm" style="flex:1" onclick="copyText('<?= htmlspecialchars($clientUrl,ENT_QUOTES) ?>',this)">📋 الرابط</button>
        <a href="/qr_manager/admin/client_delete.php?id=<?= $c['id'] ?>" class="btn btn-danger btn-sm"
           onclick="return confirm('حذف <?= htmlspecialchars($c['full_name'],ENT_QUOTES) ?>؟')">🗑️</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <style>
  /* Mobile cards hidden by default (desktop shows table) */
  .client-cards { display: none; }
  .client-card {
    background: var(--bg-card); border: 1px solid var(--border);
    border-radius: 14px; padding: 16px; margin-bottom: 12px;
    transition: border-color .2s;
  }
  .client-card:hover { border-color: rgba(99,102,241,.4); }
  .cc-top { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
  .cc-avatar {
    width:46px; height:46px; border-radius:50%; flex-shrink:0;
    background:linear-gradient(135deg,var(--accent),var(--accent-2));
    display:flex; align-items:center; justify-content:center;
    font-size:20px; font-weight:800; color:#0b1120;
  }
  .cc-info { flex:1; min-width:0; }
  .cc-name { font-weight:800; color:#fff; font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .cc-phone { font-size:12px; color:var(--text-muted); direction:ltr; margin-top:2px; }
  .cc-stats { display:flex; gap:0; border:1px solid var(--border); border-radius:10px; overflow:hidden; margin-bottom:12px; }
  .cc-stat { flex:1; text-align:center; padding:10px; border-left:1px solid var(--border); }
  .cc-stat:last-child { border-left:none; }
  .cc-sv { display:block; font-size:18px; font-weight:800; color:var(--accent); font-family:'Fira Code',monospace; }
  .cc-sl { display:block; font-size:11px; color:var(--text-muted); margin-top:2px; }
  .cc-actions { display:flex; gap:6px; flex-wrap:wrap; }
  /* Show cards on mobile, hide table */
  @media (max-width: 700px) {
    #clientsTable { display: none !important; }
    .client-cards { display: block !important; }
  }
  </style>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
