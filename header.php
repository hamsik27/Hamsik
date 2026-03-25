<?php
/**
 * includes/header.php — مع إضافة العملاء
 */
if (!isset($pageTitle))  $pageTitle = 'لوحة التحكم';
if (!isset($pageDesc))   $pageDesc  = '';
if (!isset($activeNav))  $activeNav = '';

$totalQr      = $pdo->query("SELECT COUNT(*) FROM qr_links")->fetchColumn();
$totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> – QR Manager</title>
  <link rel="stylesheet" href="/qr_manager/assets/style.css">
  <style>
  @media (max-width: 900px) {
    .sidebar { transform: translateX(110%) !important; }
    .sidebar.open { transform: translateX(0) !important; }
    .main-content { margin-right: 0 !important; width: 100% !important; }
    .menu-toggle { display: flex !important; }
  }
  @media (min-width: 901px) {
    .sidebar { transform: translateX(0) !important; }
    .menu-toggle { display: none !important; }
  }
  </style>
</head>
<body>
<div class="layout">

  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="sidebar-logo">
        <div class="logo-box">🔳</div>
        <div class="logo-text">
          <h2>QR Manager</h2>
          <span>نظام إدارة رموز QR</span>
        </div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section-title">القائمة الرئيسية</div>

      <a href="/qr_manager/admin/dashboard.php" class="nav-item <?= $activeNav==='dashboard'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">📊</span>
        لوحة التحكم
        <?php if ($totalQr > 0): ?>
          <span class="nav-badge"><?= $totalQr ?></span>
        <?php endif; ?>
      </a>

      <a href="/qr_manager/admin/add.php" class="nav-item <?= $activeNav==='add'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">➕</span>
        إضافة رمز QR
      </a>

      <div class="nav-section-title">العملاء</div>

      <a href="/qr_manager/admin/clients.php" class="nav-item <?= $activeNav==='clients'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">👥</span>
        إدارة العملاء
        <?php if ($totalClients > 0): ?>
          <span class="nav-badge"><?= $totalClients ?></span>
        <?php endif; ?>
      </a>

      <a href="/qr_manager/admin/client_add.php" class="nav-item <?= $activeNav==='client_add'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">👤</span>
        إضافة عميل
      </a>

      <div class="nav-section-title">Bio Link</div>

      <a href="/qr_manager/admin/clients.php" class="nav-item <?= $activeNav==='biolinks'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">🔗</span>
        صفحات Bio Link
      </a>

      <div class="nav-section-title">التقارير</div>

      <a href="/qr_manager/admin/analytics.php" class="nav-item <?= $activeNav==='analytics'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">📈</span>
        الإحصائيات
      </a>

      <div class="nav-section-title">الأدوات</div>

      <a href="/qr_manager/admin/settings.php" class="nav-item <?= $activeNav==='settings'?'active':'' ?>" onclick="if(window.innerWidth<=900)closeSidebar()">
        <span class="nav-icon">⚙️</span>
        الإعدادات
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar">👤</div>
        <div class="user-info">
          <div class="name"><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin') ?></div>
          <div class="role">مدير النظام</div>
        </div>
        <a href="/qr_manager/admin/logout.php" class="logout-btn" title="خروج">🚪</a>
      </div>
    </div>
  </aside>

  <div class="main-content">
    <div class="topbar">
      <div class="topbar-title">
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <?php if ($pageDesc): ?><p><?= htmlspecialchars($pageDesc) ?></p><?php endif; ?>
      </div>
      <div class="topbar-actions">
        <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
      </div>
    </div>

    <?php
    if (!empty($_SESSION['flash'])):
      $flash = $_SESSION['flash'];
      unset($_SESSION['flash']);
    ?>
    <div style="padding:0 20px;padding-top:16px">
      <div class="alert alert-<?= $flash['type'] ?>">
        <?= $flash['type']==='success' ? '✅' : '❌' ?>
        <?= htmlspecialchars($flash['message']) ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="page-body">
