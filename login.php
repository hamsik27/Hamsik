<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور.';
    } elseif (!loginUser($pdo, $username, $password)) {
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        // Small delay to prevent brute force
        sleep(1);
    } else {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تسجيل الدخول – QR Manager</title>
 <link rel="stylesheet" href="/qr_manager/assets/style.css">
  <style>
    .dots-bg {
      position: fixed; inset: 0; z-index: 0;
      background-image: radial-gradient(circle, rgba(255,255,255,.04) 1px, transparent 1px);
      background-size: 28px 28px;
      pointer-events: none;
    }
    .lang-bar {
      position: fixed; top: 18px; left: 18px;
      display: flex; gap: 8px; z-index: 10;
    }
    .lang-btn {
      background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
      color: #94a3b8; padding: 5px 14px; border-radius: 99px;
      font-size: 12px; font-family: Cairo,sans-serif; cursor: pointer;
      transition: all .2s;
    }
    .lang-btn:hover, .lang-btn.active { background: rgba(6,214,160,0.12); color: #06d6a0; border-color: rgba(6,214,160,.3); }
    .input-icon-wrap { position: relative; }
    .input-icon-wrap .form-control { padding-right: 42px; }
    .input-icon-wrap .fi {
      position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
      color: #475569; font-size: 16px; pointer-events: none;
    }
    .eye-btn {
      position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
      background: none; border: none; color: #475569; cursor: pointer; font-size: 16px;
      transition: color .2s; padding: 0;
    }
    .eye-btn:hover { color: #06d6a0; }
    .divider {
      display: flex; align-items: center; gap: 12px;
      color: #334155; font-size: 12px; margin: 16px 0;
    }
    .divider::before, .divider::after {
      content: ''; flex: 1; height: 1px; background: rgba(255,255,255,.06);
    }
  </style>
</head>
<body class="auth-body">
  <div class="dots-bg"></div>

  <div class="lang-bar">
    <button class="lang-btn active" onclick="setLang('ar')">عربي</button>
    <button class="lang-btn" onclick="setLang('fr')">Français</button>
  </div>

  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-icon">🔳</div>
      <h1 id="app-name">نظام إدارة QR</h1>
      <p id="app-sub">لوحة التحكم الاحترافية</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
      <span>⚠️</span> <?= clean($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label id="lbl-user" for="username">اسم المستخدم</label>
        <div class="input-icon-wrap">
          <span class="fi">👤</span>
          <input
            type="text"
            id="username"
            name="username"
            class="form-control rtl-input"
            placeholder="admin"
            value="<?= clean($username) ?>"
            required
            autocomplete="username"
            dir="ltr"
            style="direction:ltr;text-align:right"
          >
        </div>
      </div>

      <div class="form-group">
        <label id="lbl-pass" for="password">كلمة المرور</label>
        <div class="input-icon-wrap">
          <span class="fi">🔒</span>
          <input
            type="password"
            id="password"
            name="password"
            class="form-control"
            placeholder="••••••••"
            required
            autocomplete="current-password"
            dir="ltr"
          >
          <button type="button" class="eye-btn" onclick="togglePwd()" id="eye-btn" title="إظهار/إخفاء">👁️</button>
        </div>
      </div>

      <div class="divider" id="div-or">أو</div>

      <button type="submit" class="btn btn-primary btn-lg" id="btn-login">
        🚀 &nbsp; تسجيل الدخول
      </button>
    </form>

    <p style="text-align:center;font-size:12px;color:#334155;margin-top:22px" id="footer-note">
      نظام إدارة رموز QR الديناميكية
    </p>
  </div>

  <script>
    // Toggle password visibility
    function togglePwd() {
      const p = document.getElementById('password');
      const b = document.getElementById('eye-btn');
      if (p.type === 'password') { p.type = 'text';  b.textContent = '🙈'; }
      else                        { p.type = 'password'; b.textContent = '👁️'; }
    }

    // Language switcher
    const langs = {
      ar: {
        'app-name':     'نظام إدارة QR',
        'app-sub':      'لوحة التحكم الاحترافية',
        'lbl-user':     'اسم المستخدم',
        'lbl-pass':     'كلمة المرور',
        'div-or':       'أو',
        'btn-login':    '🚀 &nbsp; تسجيل الدخول',
        'footer-note':  'نظام إدارة رموز QR الديناميكية',
        dir: 'rtl'
      },
      fr: {
        'app-name':     'Gestionnaire QR',
        'app-sub':      'Tableau de bord professionnel',
        'lbl-user':     "Nom d'utilisateur",
        'lbl-pass':     'Mot de passe',
        'div-or':       'ou',
        'btn-login':    '🚀 &nbsp; Se connecter',
        'footer-note':  'Système de gestion des QR codes dynamiques',
        dir: 'ltr'
      }
    };

    function setLang(lang) {
      const t = langs[lang];
      document.documentElement.dir = t.dir;
      document.querySelectorAll('.lang-btn').forEach(b => b.classList.remove('active'));
      document.querySelector(`.lang-btn[onclick="setLang('${lang}')"]`).classList.add('active');
      Object.keys(t).forEach(id => {
        if (id === 'dir') return;
        const el = document.getElementById(id);
        if (el) el.innerHTML = t[id];
      });
    }
  </script>
</body>
</html>
