<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'لوحة التحكم';
$pageDesc  = 'إدارة جميع رموز QR';
$activeNav = 'dashboard';

// ── Stats ──────────────────────────────────────────────────
$totalQr     = (int)$pdo->query("SELECT COUNT(*) FROM qr_links")->fetchColumn();
$totalBio    = (int)$pdo->query("SELECT COUNT(*) FROM bio_links WHERE is_active=1")->fetchColumn();
$totalActive = (int)$pdo->query("SELECT COUNT(*) FROM qr_links WHERE is_active=1")->fetchColumn();
$totalClicks = (int)$pdo->query("SELECT SUM(clicks) FROM qr_links")->fetchColumn();
$todayClicks = (int)$pdo->query("SELECT COUNT(*) FROM qr_logs WHERE DATE(visited_at)=CURDATE()")->fetchColumn();

// ── QR Links with search/filter ────────────────────────────
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = '';
$params = [];
if ($search !== '') {
    $where = "WHERE title LIKE ? OR destination_url LIKE ? OR short_code LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM qr_links $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$stmt = $pdo->prepare("SELECT * FROM qr_links $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$links = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon green">🔳</div>
    <div class="stat-info">
      <div class="stat-value"><?= $totalQr ?></div>
      <div class="stat-label">إجمالي رموز QR</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">✅</div>
    <div class="stat-info">
      <div class="stat-value"><?= $totalActive ?></div>
      <div class="stat-label">رموز نشطة</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon pink">👆</div>
    <div class="stat-info">
      <div class="stat-value"><?= number_format($totalClicks) ?></div>
      <div class="stat-label">إجمالي النقرات</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon yellow">📅</div>
    <div class="stat-info">
      <div class="stat-value"><?= $todayClicks ?></div>
      <div class="stat-label">نقرات اليوم</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#6366f1,#a855f7)">🔗</div>
    <div class="stat-info">
      <div class="stat-value"><?= $totalBio ?></div>
      <div class="stat-label">صفحات Bio نشطة</div>
    </div>
  </div>
</div>

<!-- QR Table Card -->
<div class="card">
  <div class="card-header">
    <h2>🔳 <span>جميع رموز QR</span></h2>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <!-- Search -->
      <div class="search-wrap">
        <span class="search-icon">🔍</span>
        <input
          type="text"
          placeholder="بحث عن رمز QR..."
          id="searchInput"
          value="<?= clean($search) ?>"
          oninput="filterTable(this,'qrTable')"
          onkeyup="liveSearch(this)"
        >
      </div>
      <a href="<?= BASE_URL ?>/admin/add.php" class="btn btn-primary btn-sm">➕ إضافة رمز جديد</a>
    </div>
  </div>

  <?php if (empty($links)): ?>
  <div class="empty-state">
    <div class="empty-icon">🔳</div>
    <h3>لا توجد رموز QR</h3>
    <p>ابدأ بإضافة أول رمز QR الآن</p>
    <a href="<?= BASE_URL ?>/admin/add.php" class="btn btn-primary" style="margin-top:16px">➕ إضافة رمز QR</a>
  </div>
  <?php else: ?>

  <div class="table-wrap">
    <table id="qrTable">
      <thead>
        <tr>
          <th>#</th>
          <th>العنوان</th>
          <th>الرمز القصير</th>
          <th>رابط الوجهة</th>
          <th>النقرات</th>
          <th>الحالة</th>
          <th>تاريخ الإنشاء</th>
          <th>الإجراءات</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($links as $link): ?>
        <tr>
          <td class="num" style="color:#475569"><?= $link['id'] ?></td>
          <td class="title-cell"><?= clean($link['title']) ?></td>
          <td>
            <div class="short-code-wrap">
              <span class="short-code"><?= clean($link['short_code']) ?></span>
              <?php $goUrl = BASE_URL . '/go.php?id=' . $link['short_code']; ?>
              <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($goUrl, ENT_QUOTES) ?>',this)" title="نسخ الرابط">📋</button>
            </div>
          </td>
          <td class="url-cell">
            <a href="<?= clean($link['destination_url']) ?>" target="_blank" class="url-text" title="<?= clean($link['destination_url']) ?>">
              <?= clean($link['destination_url']) ?>
            </a>
          </td>
          <td>
            <span class="badge badge-click">👆 <?= number_format($link['clicks']) ?></span>
          </td>
          <td>
            <?php if ($link['is_active']): ?>
              <span class="badge badge-active">● نشط</span>
            <?php else: ?>
              <span class="badge badge-inactive">● معطل</span>
            <?php endif; ?>
          </td>
          <td style="font-size:12px;color:#64748b;white-space:nowrap">
            <?= date('Y/m/d', strtotime($link['created_at'])) ?>
          </td>
          <td>
            <div class="actions">
              <button
                class="btn btn-info btn-sm"
                onclick="openQrModal('<?= htmlspecialchars($goUrl, ENT_QUOTES) ?>','<?= htmlspecialchars($link['title'], ENT_QUOTES) ?>','<?= htmlspecialchars($link['qr_color'] ?? '#000000', ENT_QUOTES) ?>','<?= htmlspecialchars($link['qr_bg_color'] ?? '#ffffff', ENT_QUOTES) ?>','<?= htmlspecialchars($link['qr_logo_url'] ?? '', ENT_QUOTES) ?>')"
                title="عرض رمز QR"
              >🔳</button>
              <a href="<?= BASE_URL ?>/admin/analytics.php?id=<?= $link['id'] ?>" class="btn btn-secondary btn-sm" title="الإحصائيات">📈</a>
              <a href="<?= BASE_URL ?>/admin/edit.php?id=<?= $link['id'] ?>" class="btn btn-warning btn-sm" title="تعديل">✏️</a>
              <a href="<?= BASE_URL ?>/admin/delete.php?id=<?= $link['id'] ?>" class="btn btn-danger btn-sm" title="حذف"
                 onclick="return confirm('هل أنت متأكد من حذف هذا الرمز؟')">🗑️</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="pagination">
    <span>إظهار <?= count($links) ?> من <?= $totalRows ?> رمز</span>
    <div class="page-btns">
      <button class="page-btn" onclick="goPage(<?= $page - 1 ?>)" <?= $page <= 1 ? 'disabled' : '' ?>>→</button>
      <?php for ($p = max(1, $page-2); $p <= min($totalPages, $page+2); $p++): ?>
        <button class="page-btn <?= $p == $page ? 'active' : '' ?>" onclick="goPage(<?= $p ?>)"><?= $p ?></button>
      <?php endfor; ?>
      <button class="page-btn" onclick="goPage(<?= $page + 1 ?>)" <?= $page >= $totalPages ? 'disabled' : '' ?>>←</button>
    </div>
  </div>
  <?php endif; ?>

  <?php endif; ?>
</div>

<script>
function goPage(p) {
  const q = document.getElementById('searchInput').value;
  window.location = '?page=' + p + (q ? '&q=' + encodeURIComponent(q) : '');
}
let searchTimer;
function liveSearch(inp) {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(function() {
    const q = inp.value.trim();
    window.location = '?' + (q ? 'q=' + encodeURIComponent(q) : '');
  }, 500);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
