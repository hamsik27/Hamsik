<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);

// ── Global analytics (no specific QR) ───────────────────────
if ($id === 0) {
    $pageTitle = 'الإحصائيات العامة';
    $pageDesc  = 'تحليل شامل لجميع رموز QR';
    $activeNav = 'analytics';

    $totalQr     = (int)$pdo->query("SELECT COUNT(*) FROM qr_links")->fetchColumn();
    $totalClicks = (int)$pdo->query("SELECT SUM(clicks) FROM qr_links")->fetchColumn();
    $todayClicks = (int)$pdo->query("SELECT COUNT(*) FROM qr_logs WHERE DATE(visited_at)=CURDATE()")->fetchColumn();
    $weekClicks  = (int)$pdo->query("SELECT COUNT(*) FROM qr_logs WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

    // Top QR codes
    $topQr = $pdo->query("SELECT id, title, short_code, clicks FROM qr_links ORDER BY clicks DESC LIMIT 10")->fetchAll();

    // Last 7 days clicks per day
    $dailyData = $pdo->query("
        SELECT DATE(visited_at) as day, COUNT(*) as cnt
        FROM qr_logs
        WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(visited_at)
        ORDER BY day ASC
    ")->fetchAll();

    // Recent logs
    $recentLogs = $pdo->query("
        SELECT l.*, q.title, q.short_code
        FROM qr_logs l
        JOIN qr_links q ON q.id = l.qr_id
        ORDER BY l.visited_at DESC LIMIT 20
    ")->fetchAll();

    require_once __DIR__ . '/../includes/header.php';
    ?>

    <div class="stats-grid">
      <div class="stat-card"><div class="stat-icon green">🔳</div>
        <div class="stat-info"><div class="stat-value"><?= $totalQr ?></div><div class="stat-label">إجمالي الرموز</div></div></div>
      <div class="stat-card"><div class="stat-icon pink">👆</div>
        <div class="stat-info"><div class="stat-value"><?= number_format($totalClicks) ?></div><div class="stat-label">إجمالي النقرات</div></div></div>
      <div class="stat-card"><div class="stat-icon yellow">📅</div>
        <div class="stat-info"><div class="stat-value"><?= $todayClicks ?></div><div class="stat-label">نقرات اليوم</div></div></div>
      <div class="stat-card"><div class="stat-icon blue">📆</div>
        <div class="stat-info"><div class="stat-value"><?= $weekClicks ?></div><div class="stat-label">آخر 7 أيام</div></div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px" class="analytics-top">

      <!-- Chart: Daily clicks -->
      <div class="card">
        <div class="card-header"><h2>📈 <span>النقرات اليومية (7 أيام)</span></h2></div>
        <div class="card-body">
          <canvas id="dailyChart" height="200"></canvas>
        </div>
      </div>

      <!-- Top QR codes -->
      <div class="card">
        <div class="card-header"><h2>🏆 <span>أكثر الرموز نقرات</span></h2></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>العنوان</th><th>الرمز</th><th>النقرات</th></tr></thead>
            <tbody>
              <?php foreach ($topQr as $i => $row): ?>
              <tr>
                <td style="color:#64748b"><?= $i+1 ?></td>
                <td><a href="<?= BASE_URL ?>/admin/analytics.php?id=<?= $row['id'] ?>" style="color:#38bdf8"><?= clean($row['title']) ?></a></td>
                <td><span class="short-code"><?= clean($row['short_code']) ?></span></td>
                <td><span class="badge badge-click">👆 <?= number_format($row['clicks']) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Recent logs -->
    <div class="card">
      <div class="card-header"><h2>🕒 <span>آخر الزيارات</span></h2></div>
      <?php if (empty($recentLogs)): ?>
      <div class="empty-state"><div class="empty-icon">📭</div><h3>لا توجد زيارات بعد</h3></div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="log-table">
          <thead><tr><th>الرمز</th><th>IP</th><th>المتصفح</th><th>التاريخ والوقت</th></tr></thead>
          <tbody>
            <?php foreach ($recentLogs as $log): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/admin/analytics.php?id=<?= $log['qr_id'] ?>" style="color:#38bdf8"><?= clean($log['title']) ?></a></td>
              <td class="num"><?= clean($log['ip_address'] ?? '—') ?></td>
              <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:#64748b" title="<?= clean($log['user_agent'] ?? '') ?>">
                <?= clean(substr($log['user_agent'] ?? '—', 0, 60)) ?>
              </td>
              <td><?= date('Y/m/d H:i', strtotime($log['visited_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    <?php
    $days  = array_column($dailyData, 'day');
    $cnts  = array_column($dailyData, 'cnt');
    ?>
    const ctx = document.getElementById('dailyChart').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($days) ?>,
        datasets: [{
          label: 'نقرات',
          data: <?= json_encode($cnts) ?>,
          backgroundColor: 'rgba(6,214,160,0.25)',
          borderColor: '#06d6a0',
          borderWidth: 2,
          borderRadius: 8,
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,0.04)' } },
          y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,0.04)' }, beginAtZero: true }
        }
      }
    });
    </script>

    <style>
    @media(max-width:700px){.analytics-top{grid-template-columns:1fr}}
    </style>

    <?php

// ── Per-QR analytics ──────────────────────────────────────────
} else {
    $linkStmt = $pdo->prepare("SELECT * FROM qr_links WHERE id = ? LIMIT 1");
    $linkStmt->execute([$id]);
    $link = $linkStmt->fetch();

    if (!$link) {
        setFlash('error', 'رمز QR غير موجود.');
        header('Location: ' . BASE_URL . '/admin/analytics.php');
        exit;
    }

    $pageTitle = 'إحصائيات: ' . $link['title'];
    $pageDesc  = 'تفاصيل الزيارات والنقرات';
    $activeNav = 'analytics';

    // Daily clicks - last 30 days
    $dailyData = $pdo->prepare("
        SELECT DATE(visited_at) as day, COUNT(*) as cnt
        FROM qr_logs
        WHERE qr_id = ? AND visited_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(visited_at)
        ORDER BY day ASC
    ");
    $dailyData->execute([$id]);
    $dailyData = $dailyData->fetchAll();

    // Unique IPs
    $uniqueIPs = (int)$pdo->prepare("SELECT COUNT(DISTINCT ip_address) FROM qr_logs WHERE qr_id = ?")->execute([$id]) ?
        $pdo->prepare("SELECT COUNT(DISTINCT ip_address) FROM qr_logs WHERE qr_id = ?")->execute([$id]) : 0;
    $stmtUiq = $pdo->prepare("SELECT COUNT(DISTINCT ip_address) as c FROM qr_logs WHERE qr_id = ?");
    $stmtUiq->execute([$id]);
    $uniqueIPs = (int)$stmtUiq->fetchColumn();

    $todayClicks = (int)$pdo->prepare("SELECT COUNT(*) FROM qr_logs WHERE qr_id = ? AND DATE(visited_at)=CURDATE()")->execute([$id]) ?
        0 : 0;
    $stmtToday = $pdo->prepare("SELECT COUNT(*) FROM qr_logs WHERE qr_id = ? AND DATE(visited_at)=CURDATE()");
    $stmtToday->execute([$id]);
    $todayClicks = (int)$stmtToday->fetchColumn();

    // Recent logs for this QR
    $logsStmt = $pdo->prepare("SELECT * FROM qr_logs WHERE qr_id = ? ORDER BY visited_at DESC LIMIT 50");
    $logsStmt->execute([$id]);
    $logs = $logsStmt->fetchAll();

    require_once __DIR__ . '/../includes/header.php';
    $goUrl = BASE_URL . '/go.php?id=' . $link['short_code'];
    ?>

    <!-- Back + QR info banner -->
    <div style="margin-bottom:20px;display:flex;gap:12px;flex-wrap:wrap">
      <a href="<?= BASE_URL ?>/admin/analytics.php" class="btn btn-secondary btn-sm">← الإحصائيات العامة</a>
      <a href="<?= BASE_URL ?>/admin/edit.php?id=<?= $id ?>" class="btn btn-warning btn-sm">✏️ تعديل</a>
      <button class="btn btn-info btn-sm" onclick="openQrModal('<?= htmlspecialchars($goUrl,ENT_QUOTES) ?>','<?= clean($link['title']) ?>')">🔳 عرض QR</button>
    </div>

    <div class="stats-grid">
      <div class="stat-card"><div class="stat-icon pink">👆</div>
        <div class="stat-info"><div class="stat-value"><?= number_format($link['clicks']) ?></div><div class="stat-label">إجمالي النقرات</div></div></div>
      <div class="stat-card"><div class="stat-icon yellow">📅</div>
        <div class="stat-info"><div class="stat-value"><?= $todayClicks ?></div><div class="stat-label">نقرات اليوم</div></div></div>
      <div class="stat-card"><div class="stat-icon blue">👥</div>
        <div class="stat-info"><div class="stat-value"><?= $uniqueIPs ?></div><div class="stat-label">زوار فريدون</div></div></div>
      <div class="stat-card"><div class="stat-icon green">📅</div>
        <div class="stat-info">
          <div class="stat-value" style="font-size:16px"><?= date('Y/m/d', strtotime($link['created_at'])) ?></div>
          <div class="stat-label">تاريخ الإنشاء</div>
        </div>
      </div>
    </div>

    <!-- Chart -->
    <div class="card" style="margin-bottom:18px">
      <div class="card-header"><h2>📈 <span>النقرات اليومية (30 يوم)</span></h2></div>
      <div class="card-body"><canvas id="qrChart" height="120"></canvas></div>
    </div>

    <!-- Logs table -->
    <div class="card">
      <div class="card-header"><h2>🕒 <span>سجل الزيارات</span></h2></div>
      <?php if (empty($logs)): ?>
      <div class="empty-state"><div class="empty-icon">📭</div><h3>لا توجد زيارات بعد</h3></div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="log-table">
          <thead><tr><th>#</th><th>عنوان IP</th><th>المتصفح / الجهاز</th><th>المصدر</th><th>التاريخ والوقت</th></tr></thead>
          <tbody>
            <?php foreach ($logs as $i => $log): ?>
            <tr>
              <td style="color:#64748b"><?= $i+1 ?></td>
              <td class="num"><?= clean($log['ip_address'] ?? '—') ?></td>
              <td style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px" title="<?= clean($log['user_agent'] ?? '') ?>">
                <?= clean(substr($log['user_agent'] ?? '—', 0, 70)) ?>
              </td>
              <td style="font-size:12px;color:#64748b;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= clean($log['referer'] ?? '') ?>">
                <?= $log['referer'] ? clean(parse_url($log['referer'], PHP_URL_HOST) ?: $log['referer']) : '—' ?>
              </td>
              <td><?= date('Y/m/d H:i:s', strtotime($log['visited_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    <?php
    $days = array_column($dailyData, 'day');
    $cnts = array_column($dailyData, 'cnt');
    ?>
    const ctx2 = document.getElementById('qrChart').getContext('2d');
    new Chart(ctx2, {
      type: 'line',
      data: {
        labels: <?= json_encode($days) ?>,
        datasets: [{
          label: 'نقرات',
          data: <?= json_encode($cnts) ?>,
          borderColor: '#4361ee',
          backgroundColor: 'rgba(67,97,238,0.1)',
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#4361ee',
          pointRadius: 4,
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,0.04)' } },
          y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,0.04)' }, beginAtZero: true }
        }
      }
    });
    </script>

    <?php
}

require_once __DIR__ . '/../includes/footer.php';
?>
