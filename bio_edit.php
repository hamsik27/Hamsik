<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/bio_icons.php';
requireLogin();

$clientId = (int)($_GET['client_id'] ?? 0);
$client   = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
$client->execute([$clientId]); $client = $client->fetch();
if (!$client) { header('Location: /qr_manager/admin/clients.php'); exit; }

$bio = $pdo->prepare("SELECT * FROM bio_links WHERE client_id = ? LIMIT 1");
$bio->execute([$clientId]); $bio = $bio->fetch();
if (!$bio) {
    $pdo->prepare("INSERT INTO bio_links (client_id, display_name) VALUES (?, ?)")
        ->execute([$clientId, $client['full_name']]);
    $bioId = $pdo->lastInsertId();
    $bio   = $pdo->prepare("SELECT * FROM bio_links WHERE id = ? LIMIT 1");
    $bio->execute([$bioId]); $bio = $bio->fetch();
}
$bioId = $bio['id'];

// فحص وجود عمود cover_photo_url
$cols    = $pdo->query("SHOW COLUMNS FROM bio_links")->fetchAll(PDO::FETCH_COLUMN);
$hasCover = in_array('cover_photo_url', $cols);

function loadBtns($pdo, $bioId) {
    $s = $pdo->prepare("SELECT * FROM bio_buttons WHERE bio_id = ? ORDER BY sort_order ASC");
    $s->execute([$bioId]); return $s->fetchAll();
}
$buttons = loadBtns($pdo, $bioId);
$success = ''; $errors = []; $activeTab = 'profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'sort_buttons') {
        header('Content-Type: application/json');
        $ids = json_decode($_POST['ids'] ?? '[]', true);
        if (is_array($ids)) {
            foreach ($ids as $i => $id) {
                $pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=? AND bio_id=?")
                    ->execute([$i+1, (int)$id, $bioId]);
            }
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'save_bio') {
        $activeTab = 'profile';
        $dn  = trim($_POST['display_name']   ?? '');
        $bt  = trim($_POST['bio_text']       ?? '');
        $phu = trim($_POST['photo_url']      ?? '') ?: ($bio['photo_url'] ?? '');
        $th  = trim($_POST['theme']          ?? 'dark');
        $bgc = trim($_POST['bg_color']       ?? '#0a0a1a');
        $bgg = trim($_POST['bg_gradient']    ?? '');
        $tc  = trim($_POST['text_color']     ?? '#ffffff');
        $bc  = trim($_POST['btn_color']      ?? '#6366f1');
        $btc = trim($_POST['btn_text_color'] ?? '#ffffff');
        $br  = max(0, min(50, (int)($_POST['btn_radius'] ?? 14)));
        $bs  = trim($_POST['btn_style']      ?? 'filled');
        $ff  = trim($_POST['font_family']    ?? 'Tajawal');
        $fs  = max(12, min(24, (int)($_POST['font_size'] ?? 16)));
        $ia  = isset($_POST['is_active']) ? 1 : 0;

        if ($hasCover) {
            $cpu = trim($_POST['cover_photo_url'] ?? '') ?: ($bio['cover_photo_url'] ?? '');
            $pdo->prepare("UPDATE bio_links SET display_name=?,bio_text=?,photo_url=?,cover_photo_url=?,theme=?,bg_color=?,bg_gradient=?,text_color=?,btn_color=?,btn_text_color=?,btn_radius=?,btn_style=?,font_family=?,font_size=?,is_active=? WHERE id=?")
                ->execute([$dn,$bt,$phu,$cpu,$th,$bgc,$bgg,$tc,$bc,$btc,$br,$bs,$ff,$fs,$ia,$bioId]);
        } else {
            $pdo->prepare("UPDATE bio_links SET display_name=?,bio_text=?,photo_url=?,theme=?,bg_color=?,bg_gradient=?,text_color=?,btn_color=?,btn_text_color=?,btn_radius=?,btn_style=?,font_family=?,font_size=?,is_active=? WHERE id=?")
                ->execute([$dn,$bt,$phu,$th,$bgc,$bgg,$tc,$bc,$btc,$br,$bs,$ff,$fs,$ia,$bioId]);
        }
        $bio = $pdo->prepare("SELECT * FROM bio_links WHERE id=? LIMIT 1");
        $bio->execute([$bioId]); $bio = $bio->fetch();
        $success = 'تم حفظ الإعدادات بنجاح!';
    }
    elseif ($action === 'add_button') {
        $activeTab = 'buttons';
        $btype = trim($_POST['btn_type']  ?? 'custom');
        $label = trim($_POST['btn_label'] ?? '');
        $value = trim($_POST['btn_value'] ?? '');
        if ($label && $value) {
            $mo = $pdo->prepare("SELECT COALESCE(MAX(sort_order),0) FROM bio_buttons WHERE bio_id=?");
            $mo->execute([$bioId]);
            $pdo->prepare("INSERT INTO bio_buttons (bio_id,btn_type,label,value,sort_order) VALUES(?,?,?,?,?)")
                ->execute([$bioId,$btype,$label,$value,(int)$mo->fetchColumn()+1]);
            $success = 'تم إضافة الزر!';
        } else { $errors[] = 'العنوان والقيمة مطلوبان.'; }
        $buttons = loadBtns($pdo, $bioId);
    }
    elseif ($action === 'delete_button') {
        $activeTab = 'buttons';
        $pdo->prepare("DELETE FROM bio_buttons WHERE id=? AND bio_id=?")->execute([(int)$_POST['btn_id'],$bioId]);
        $buttons = loadBtns($pdo, $bioId); $success = 'تم حذف الزر.';
    }
    elseif ($action === 'toggle_button') {
        $activeTab = 'buttons';
        $pdo->prepare("UPDATE bio_buttons SET is_active=1-is_active WHERE id=? AND bio_id=?")->execute([(int)$_POST['btn_id'],$bioId]);
        $buttons = loadBtns($pdo, $bioId);
    }
    elseif ($action === 'move_button') {
        $activeTab = 'buttons';
        $btnId=(int)$_POST['btn_id']; $dir=$_POST['direction']??'up';
        $all=$pdo->prepare("SELECT id,sort_order FROM bio_buttons WHERE bio_id=? ORDER BY sort_order ASC");
        $all->execute([$bioId]); $all=$all->fetchAll();
        foreach($all as $idx=>$b){
            if($b['id']==$btnId){
                if($dir==='up'&&$idx>0){$sw=$all[$idx-1];$pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$b['sort_order'],$sw['id']]);$pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$sw['sort_order'],$b['id']]);}
                elseif($dir==='down'&&$idx<count($all)-1){$sw=$all[$idx+1];$pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$b['sort_order'],$sw['id']]);$pdo->prepare("UPDATE bio_buttons SET sort_order=? WHERE id=?")->execute([$sw['sort_order'],$b['id']]);}
                break;
            }
        }
        $buttons = loadBtns($pdo, $bioId);
    }
}

$bioUrl   = 'http://printdesigne27.infinityfree.me/qr_manager/bio.php?token=' . $client['token'];
$qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='.urlencode($bioUrl).'&color=6366f1&bgcolor=0a0a1a&margin=10&ecc=H';
$btnTypes = ['instagram'=>'Instagram','twitter'=>'Twitter/X','facebook'=>'Facebook','tiktok'=>'TikTok','snapchat'=>'Snapchat','youtube'=>'YouTube','linkedin'=>'LinkedIn','whatsapp'=>'WhatsApp','phone'=>'هاتف','email'=>'بريد','maps'=>'Google Maps','website'=>'موقع ويب','custom'=>'مخصص'];
$btnPH    = ['instagram'=>'https://instagram.com/username','twitter'=>'https://x.com/username','facebook'=>'https://facebook.com/page','tiktok'=>'https://tiktok.com/@username','snapchat'=>'https://snapchat.com/add/username','youtube'=>'https://youtube.com/@channel','linkedin'=>'https://linkedin.com/in/username','whatsapp'=>'+213 XXX XXX XXX','phone'=>'+213 XXX XXX XXX','email'=>'example@email.com','maps'=>'https://maps.app.goo.gl/...','website'=>'https://example.com','custom'=>'https://...'];
$fonts    = ['Tajawal','Cairo','Almarai','Poppins','Roboto','Inter','Montserrat','Rubik'];
$themes   = ['dark'=>'🌑 Dark','ocean'=>'🌊 Ocean','purple'=>'🟣 Purple','sunset'=>'🌅 Sunset','forest'=>'🌲 Forest','light'=>'☀️ Light','custom'=>'🎨 مخصص'];
function thStyle($k){$s=['dark'=>'background:linear-gradient(135deg,#0b1120,#1e1b4b);color:#c4b5fd','ocean'=>'background:linear-gradient(135deg,#0f2027,#2c5364);color:#7dd3fc','purple'=>'background:linear-gradient(135deg,#1a1a2e,#533483);color:#e879f9','sunset'=>'background:linear-gradient(135deg,#1a0533,#f72585);color:#fda4af','forest'=>'background:linear-gradient(135deg,#0a1f0a,#2d5a1b);color:#86efac','light'=>'background:linear-gradient(135deg,#e0e7ff,#f8fafc);color:#1e293b','custom'=>'background:linear-gradient(135deg,#6366f1,#a855f7);color:#fff'];return $s[$k]??'';}
$pageTitle='Bio Link — '.$client['full_name']; $activeNav='clients';
require_once __DIR__ . '/../includes/header.php';
?>
<style>
/* ── Tabs ── */
.btabs-wrap{
  display:flex;gap:4px;border-bottom:1px solid var(--border);
  margin-bottom:16px;overflow-x:auto;-webkit-overflow-scrolling:touch;
  scrollbar-width:none;
}
.btabs-wrap::-webkit-scrollbar{display:none}
.btab{padding:10px 16px;border:none;background:transparent;color:var(--text-muted);font-size:13px;font-weight:700;cursor:pointer;border-radius:10px 10px 0 0;transition:.2s;font-family:inherit;white-space:nowrap;flex-shrink:0}
.btab.active{background:var(--bg-card);color:var(--accent);border-bottom:2px solid var(--accent)}
.bpanel{display:none}.bpanel.active{display:block}

/* ── Layout: QR sidebar on RIGHT desktop, BOTTOM mobile ── */
.bio-wrap{display:flex;gap:16px;align-items:flex-start;flex-direction:row-reverse}
.bio-main{flex:1;min-width:0}
.bio-sb{width:200px;flex-shrink:0;position:sticky;top:76px}

@media(max-width:760px){
  .bio-wrap{flex-direction:column}
  .bio-sb{width:100%;position:static}
  .bio-sb .card{margin-top:0}
  /* QR card horizontal on mobile */
  .bio-sb .card .card-body{display:flex;gap:14px;align-items:center;justify-content:flex-start;flex-wrap:wrap;padding:12px!important}
  .bio-sb .card .card-body img{width:90px!important;height:90px!important}
  .bio-sb .card .card-body>div{flex-direction:row!important;flex-wrap:wrap;gap:6px}
  .bio-sb .card .card-body>div a,
  .bio-sb .card .card-body>div button{flex:1;min-width:80px;font-size:11px!important;padding:6px 8px!important}
}
.tg{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:8px 0}
.tc{border:2px solid var(--border);border-radius:10px;padding:10px 6px;cursor:pointer;text-align:center;transition:.2s}
.tc:hover{border-color:rgba(99,102,241,.5)}.tc.sel{border-color:var(--accent);box-shadow:0 0 0 2px rgba(99,102,241,.25)}
.btg{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:10px 0}
@media(max-width:480px){.btg{grid-template-columns:repeat(3,1fr)}}
.btc2{border:2px solid transparent;border-radius:10px;padding:8px 4px;cursor:pointer;text-align:center;font-size:10px;font-weight:700;transition:.2s;display:flex;flex-direction:column;align-items:center;gap:5px;color:#fff;min-height:58px;justify-content:center}
.btc2:hover{transform:translateY(-2px)}.btc2.sel{box-shadow:0 0 0 3px var(--accent)}
.bi{display:flex;align-items:center;gap:8px;padding:10px 12px;background:var(--bg-input);border:1px solid var(--border);border-radius:10px;margin-bottom:8px;overflow:hidden}
.bi:hover{border-color:rgba(99,102,241,.4)}.bi.dragging{opacity:.4}.bi.drag-over{border-color:var(--accent);background:rgba(99,102,241,.08)}
.dh{color:var(--text-muted);font-size:14px;padding:0 4px;cursor:grab;flex-shrink:0}
.bi-info{flex:1;min-width:0;overflow:hidden}
.bi-lbl{font-weight:700;color:#fff;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bi-val{font-size:10px;color:var(--text-muted);direction:ltr;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bi-acts{display:flex;gap:3px;flex-shrink:0}
.uz{border:2px dashed var(--border);border-radius:12px;padding:20px 16px;text-align:center;cursor:pointer;transition:.2s;background:rgba(99,102,241,.03)}
.uz:hover{border-color:var(--accent)}
.pa{width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid var(--accent);display:block;margin:0 auto 8px}
.pc{width:100%;height:60px;object-fit:cover;border-radius:8px;display:block;margin-top:8px}
.pb{height:4px;background:rgba(99,102,241,.2);border-radius:4px;overflow:hidden;margin-top:8px}
.pbf{height:100%;background:var(--accent);width:0;transition:width .3s;border-radius:4px}
.ok{background:rgba(6,214,160,.1);border:1px solid rgba(6,214,160,.3);color:#06d6a0;border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:14px;font-weight:700}
.cr{display:flex;gap:12px;flex-wrap:wrap}.cr .form-group{flex:1;min-width:120px}
input[type=color]{height:44px;padding:3px;cursor:pointer;border-radius:8px}
input[type=range]{width:100%;accent-color:var(--accent);cursor:pointer}
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px">
  <div>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
      <a href="/qr_manager/admin/client_view.php?id=<?= $clientId ?>" class="btn btn-secondary btn-sm">← رجوع</a>
      <span style="font-size:15px;font-weight:800;color:#fff">🔗 <?= htmlspecialchars($client['full_name']) ?></span>
    </div>
  </div>
  <a href="<?= htmlspecialchars($bioUrl) ?>" target="_blank" class="btn btn-info btn-sm">👁️ معاينة</a>
</div>

<?php if($success): ?><div class="ok">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if(!empty($errors)): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($errors[0]) ?></div><?php endif; ?>

<div class="btabs-wrap">
  <button class="btab <?= $activeTab==='profile'?'active':'' ?>" onclick="bTab('profile',this)">👤 الملف والتصميم</button>
  <button class="btab <?= $activeTab==='buttons'?'active':'' ?>" onclick="bTab('buttons',this)">🔗 الأزرار <span style="background:var(--accent);color:#000;border-radius:99px;font-size:10px;padding:1px 6px;margin-right:4px"><?= count($buttons) ?></span></button>
</div>

<div class="bio-wrap">
<div class="bio-main">

<!-- PROFILE TAB -->
<div id="bpanel-profile" class="bpanel <?= $activeTab==='profile'?'active':'' ?>">
<form method="POST">
  <input type="hidden" name="action"     value="save_bio">
  <input type="hidden" name="theme"      id="sT" value="<?= htmlspecialchars($bio['theme']??'dark') ?>">
  <input type="hidden" name="btn_radius" id="rV" value="<?= (int)($bio['btn_radius']??14) ?>">
  <input type="hidden" name="font_size"  id="fV" value="<?= (int)($bio['font_size']??16) ?>">
  <input type="hidden" name="photo_url"  id="pU" value="<?= htmlspecialchars($bio['photo_url']??'') ?>">
  <?php if($hasCover): ?><input type="hidden" name="cover_photo_url" id="cU" value="<?= htmlspecialchars($bio['cover_photo_url']??'') ?>"><?php endif; ?>
  <input type="hidden" name="bg_color"    id="bCH" value="<?= htmlspecialchars($bio['bg_color']??'#0a0a1a') ?>">
  <input type="hidden" name="text_color"  id="tCH" value="<?= htmlspecialchars($bio['text_color']??'#ffffff') ?>">
  <input type="hidden" name="bg_gradient" id="gH"  value="<?= htmlspecialchars($bio['bg_gradient']??'') ?>">

  <div class="card" style="margin-bottom:14px">
    <div class="card-header"><h2>👤 <span>معلومات الملف</span></h2></div>
    <div class="card-body">
      <div class="form-group">
        <label>الاسم المعروض</label>
        <input type="text" name="display_name" class="form-control rtl-input" value="<?= htmlspecialchars($bio['display_name']??$client['full_name']) ?>" required>
      </div>
      <div class="form-group">
        <label>النبذة التعريفية</label>
        <textarea name="bio_text" class="form-control rtl-input" rows="3" placeholder="اكتب نبذة..."><?= htmlspecialchars($bio['bio_text']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>📸 الصورة الشخصية</label>
        <div class="uz" onclick="document.getElementById('aF').click()">
          <input type="file" id="aF" accept="image/*" style="display:none" onchange="doUp(this,'a')">
          <?php if(!empty($bio['photo_url'])): ?><img id="aP" class="pa" src="<?= htmlspecialchars($bio['photo_url']) ?>"><div style="font-size:11px;color:var(--text-muted)">انقر لتغيير</div>
          <?php else: ?><div id="aPH"><div style="font-size:32px">📸</div><div style="font-size:12px;color:var(--text-muted);margin-top:6px">انقر لرفع الصورة الشخصية</div><div style="font-size:10px;color:var(--text-muted)">JPG, PNG, WEBP — حتى 5MB</div></div><?php endif; ?>
          <div id="aPr" style="display:none"><div class="pb"><div class="pbf" id="aB"></div></div><div style="font-size:11px;color:var(--accent);margin-top:4px">⏳ جاري الرفع...</div></div>
        </div>
      </div>
      <?php if($hasCover): ?>
      <div class="form-group">
        <label>🖼️ صورة الغلاف — اختيارية</label>
        <div class="uz" onclick="document.getElementById('cF').click()">
          <input type="file" id="cF" accept="image/*" style="display:none" onchange="doUp(this,'c')">
          <?php if(!empty($bio['cover_photo_url'])): ?><img id="cP" class="pc" src="<?= htmlspecialchars($bio['cover_photo_url']) ?>"><div style="font-size:11px;color:var(--text-muted);margin-top:4px">انقر لتغيير</div>
          <?php else: ?><div id="cPH"><div style="font-size:28px">🖼️</div><div style="font-size:12px;color:var(--text-muted);margin-top:4px">انقر لرفع صورة الغلاف</div></div><?php endif; ?>
          <div id="cPr" style="display:none"><div class="pb"><div class="pbf" id="cB"></div></div><div style="font-size:11px;color:var(--accent);margin-top:4px">⏳ جاري الرفع...</div></div>
        </div>
      </div>
      <?php endif; ?>
      <div style="display:flex;align-items:center;gap:10px;margin-top:4px">
        <label class="toggle"><input type="checkbox" name="is_active" <?= ($bio['is_active']??1)?'checked':'' ?>><span class="toggle-slider"></span></label>
        <span style="font-size:13px;color:var(--text-muted)">الصفحة نشطة</span>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:14px">
    <div class="card-header"><h2>🎨 <span>التصميم</span></h2></div>
    <div class="card-body">
      <div class="form-group">
        <label style="font-size:12px">ثيم الخلفية</label>
        <div class="tg">
          <?php foreach($themes as $k=>$v): ?>
          <div class="tc <?= ($bio['theme']??'dark')===$k?'sel':'' ?>" onclick="sT('<?= $k ?>',this)" style="<?= thStyle($k) ?>">
            <div style="font-size:16px"><?= mb_substr($v,0,2) ?></div>
            <div style="font-size:10px;font-weight:700;margin-top:2px"><?= htmlspecialchars(trim(mb_substr($v,2))) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div id="ccBox" style="<?= ($bio['theme']??'dark')!=='custom'?'display:none':'' ?>">
        <div class="cr">
          <div class="form-group"><label style="font-size:12px">لون الخلفية</label><input type="color" class="form-control" value="<?= htmlspecialchars($bio['bg_color']??'#0a0a1a') ?>" oninput="document.getElementById('bCH').value=this.value"></div>
          <div class="form-group"><label style="font-size:12px">لون النص</label><input type="color" class="form-control" value="<?= htmlspecialchars($bio['text_color']??'#ffffff') ?>" oninput="document.getElementById('tCH').value=this.value"></div>
        </div>
        <div class="form-group"><label style="font-size:12px">تدرج مخصص</label><input type="text" class="form-control" style="direction:ltr;font-size:12px" value="<?= htmlspecialchars($bio['bg_gradient']??'') ?>" placeholder="linear-gradient(135deg,#1a1a2e,#6366f1)" oninput="document.getElementById('gH').value=this.value"></div>
      </div>
      <div class="cr" style="margin-top:10px">
        <div class="form-group"><label style="font-size:12px">لون الأزرار</label><input type="color" name="btn_color" class="form-control" value="<?= htmlspecialchars($bio['btn_color']??'#6366f1') ?>"></div>
        <div class="form-group"><label style="font-size:12px">لون نص الأزرار</label><input type="color" name="btn_text_color" class="form-control" value="<?= htmlspecialchars($bio['btn_text_color']??'#ffffff') ?>"></div>
      </div>
      <div class="form-group" style="margin-top:10px">
        <label style="font-size:12px">شكل الأزرار</label>
        <select name="btn_style" class="form-control">
          <option value="filled" <?= ($bio['btn_style']??'filled')==='filled'?'selected':'' ?>>ممتلئ</option>
          <option value="outline" <?= ($bio['btn_style']??'')==='outline'?'selected':'' ?>>إطار</option>
          <option value="soft" <?= ($bio['btn_style']??'')==='soft'?'selected':'' ?>>ناعم</option>
        </select>
      </div>
      <div class="form-group" style="margin-top:10px">
        <label style="font-size:12px">استدارة الأزرار — <b id="rD"><?= (int)($bio['btn_radius']??14) ?></b>px</label>
        <input type="range" min="0" max="50" value="<?= (int)($bio['btn_radius']??14) ?>" oninput="rD.textContent=this.value;rV.value=this.value">
      </div>
      <div class="cr" style="margin-top:10px">
        <div class="form-group">
          <label style="font-size:12px">الخط</label>
          <select name="font_family" class="form-control">
            <?php foreach($fonts as $f): ?><option value="<?= $f ?>" <?= ($bio['font_family']??'Tajawal')===$f?'selected':'' ?>><?= $f ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label style="font-size:12px">حجم الخط — <b id="fD"><?= (int)($bio['font_size']??16) ?></b>px</label>
          <input type="range" min="12" max="22" value="<?= (int)($bio['font_size']??16) ?>" oninput="fD.textContent=this.value;fV.value=this.value" style="margin-top:14px">
        </div>
      </div>
    </div>
  </div>
  <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;font-size:15px;font-weight:800">💾 حفظ الإعدادات</button>
</form>
</div>

<!-- BUTTONS TAB -->
<div id="bpanel-buttons" class="bpanel <?= $activeTab==='buttons'?'active':'' ?>">
  <div class="card" style="margin-bottom:14px">
    <div class="card-header"><h2>➕ <span>إضافة زر</span></h2></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="add_button">
        <input type="hidden" name="btn_type" id="sBT" value="instagram">
        <div class="form-group">
          <label style="font-size:12px">نوع الزر</label>
          <div class="btg">
            <?php foreach($btnTypes as $k=>$v): ?>
            <div class="btc2 <?= $k==='instagram'?'sel':'' ?>" onclick="sBTF('<?= $k ?>','<?= addslashes($v) ?>',this)" style="background:<?= getBtnTypeBg($k) ?>">
              <?= getBioIcon($k,20) ?><span><?= htmlspecialchars($v) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="form-group"><label style="font-size:12px">عنوان الزر</label><input type="text" name="btn_label" id="bL" class="form-control rtl-input" placeholder="مثال: تابعني على إنستغرام" required></div>
        <div class="form-group"><label style="font-size:12px">الرابط / الرقم / البريد</label><input type="text" name="btn_value" id="bV" class="form-control" style="direction:ltr" placeholder="https://..." required></div>
        <button type="submit" class="btn btn-primary" style="width:100%">➕ إضافة الزر</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h2>🔗 <span>الأزرار (<?= count($buttons) ?>)</span></h2><?php if(count($buttons)>1): ?><span style="font-size:11px;color:var(--text-muted)">↕ اسحب</span><?php endif; ?></div>
    <?php if(empty($buttons)): ?>
    <div class="empty-state"><div class="empty-icon">🔗</div><h3>لا توجد أزرار</h3></div>
    <?php else: ?>
    <div style="padding:14px">
      <div id="sL">
        <?php foreach($buttons as $b): ?>
        <div class="bi" data-id="<?= $b['id'] ?>" style="<?= !$b['is_active']?'opacity:.45':'' ?>">
          <span class="dh">⠿</span>
          <div style="width:32px;height:32px;border-radius:8px;overflow:hidden;flex-shrink:0;background:<?= getBtnTypeBg($b['btn_type']) ?>;display:flex;align-items:center;justify-content:center"><?= getBioIcon($b['btn_type'],16) ?></div>
          <div class="bi-info"><div class="bi-lbl"><?= htmlspecialchars($b['label']) ?></div><div class="bi-val"><?= htmlspecialchars($b['value']) ?></div></div>
          <div class="bi-acts">
            <form method="POST" style="display:inline"><input type="hidden" name="action" value="move_button"><input type="hidden" name="btn_id" value="<?= $b['id'] ?>"><input type="hidden" name="direction" value="up"><button type="submit" class="btn btn-secondary btn-sm" style="padding:4px 7px">↑</button></form>
            <form method="POST" style="display:inline"><input type="hidden" name="action" value="move_button"><input type="hidden" name="btn_id" value="<?= $b['id'] ?>"><input type="hidden" name="direction" value="down"><button type="submit" class="btn btn-secondary btn-sm" style="padding:4px 7px">↓</button></form>
            <form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle_button"><input type="hidden" name="btn_id" value="<?= $b['id'] ?>"><button type="submit" class="btn <?= $b['is_active']?'btn-warning':'btn-secondary' ?> btn-sm" style="padding:4px 7px"><?= $b['is_active']?'👁️':'🙈' ?></button></form>
            <form method="POST" style="display:inline" onsubmit="return confirm('حذف؟')"><input type="hidden" name="action" value="delete_button"><input type="hidden" name="btn_id" value="<?= $b['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" style="padding:4px 7px">🗑️</button></form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
</div><!-- /bio-main -->

<div class="bio-sb">
  <div class="card" style="">
    <div class="card-header"><h2 style="font-size:13px">🔳 <span>QR Bio</span></h2></div>
    <div class="card-body" style="text-align:center;padding:12px;display:flex;flex-direction:column;align-items:center;gap:6px">
      <img src="<?= htmlspecialchars($qrApiUrl) ?>" width="155" height="155" style="border:1px solid var(--border);border-radius:8px">
      <div style="margin-top:10px;display:flex;flex-direction:column;gap:6px">
        <a href="<?= htmlspecialchars($qrApiUrl) ?>" download="bio-qr.png" class="btn btn-primary btn-sm">⬇️ تحميل</a>
        <a href="<?= htmlspecialchars($bioUrl) ?>" target="_blank" class="btn btn-secondary btn-sm">👁️ معاينة</a>
        <button class="btn btn-secondary btn-sm" onclick="navigator.clipboard.writeText('<?= addslashes($bioUrl) ?>').then(()=>{this.textContent='✅ تم!'})">📋 نسخ</button>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<script>
function bTab(n,b){document.querySelectorAll('.bpanel').forEach(p=>p.classList.remove('active'));document.querySelectorAll('.btab').forEach(x=>x.classList.remove('active'));document.getElementById('bpanel-'+n).classList.add('active');b.classList.add('active');}
function sT(k,el){document.querySelectorAll('.tc').forEach(c=>c.classList.remove('sel'));el.classList.add('sel');document.getElementById('sT').value=k;document.getElementById('ccBox').style.display=k==='custom'?'block':'none';}
var bPH=<?= json_encode($btnPH) ?>;
function sBTF(k,label,el){document.querySelectorAll('.btc2').forEach(c=>c.classList.remove('sel'));el.classList.add('sel');document.getElementById('sBT').value=k;document.getElementById('bL').value=label;document.getElementById('bV').placeholder=bPH[k]||'https://...';document.getElementById('bV').value='';document.getElementById('bV').focus();}
function doUp(input,type){
  if(!input.files||!input.files[0])return;
  var isA=type==='a';
  var prog=document.getElementById(isA?'aPr':'cPr');
  var bar=document.getElementById(isA?'aB':'cB');
  prog.style.display='block';
  var pv=0,iv=setInterval(function(){pv=Math.min(pv+12,85);bar.style.width=pv+'%';},200);
  var fd=new FormData();fd.append('photo',input.files[0]);
  fetch('/qr_manager/upload_bio.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(d=>{
      clearInterval(iv);bar.style.width='100%';
      setTimeout(()=>{prog.style.display='none';bar.style.width='0';},600);
      if(d.success){
        var hidId=isA?'pU':'cU';
        var hidEl=document.getElementById(hidId);if(hidEl)hidEl.value=d.url;
        if(isA){var p=document.getElementById('aP');if(p){p.src=d.url;}else{var ph=document.getElementById('aPH');if(ph)ph.innerHTML='<img class="pa" src="'+d.url+'" id="aP"><div style="font-size:11px;color:var(--text-muted)">انقر لتغيير</div>';}}
        else{var p=document.getElementById('cP');if(p){p.src=d.url;}else{var ph=document.getElementById('cPH');if(ph)ph.innerHTML='<img class="pc" src="'+d.url+'" id="cP">';}}
        var t=document.createElement('div');t.textContent='✅ تم الرفع!';t.style.cssText='color:#06d6a0;font-size:12px;font-weight:700;margin-top:6px';input.parentElement.appendChild(t);setTimeout(()=>t.remove(),2500);
      }else{alert('❌ '+(d.error||'فشل الرفع'));}
    })
    .catch(()=>{clearInterval(iv);prog.style.display='none';alert('❌ خطأ في الشبكة');});
}
(function(){
  var list=document.getElementById('sL');if(!list)return;var dragging=null;
  list.querySelectorAll('.bi').forEach(function(item){
    item.draggable=true;
    item.addEventListener('dragstart',function(){dragging=this;setTimeout(()=>this.classList.add('dragging'),0);});
    item.addEventListener('dragend',function(){this.classList.remove('dragging');list.querySelectorAll('.bi').forEach(i=>i.classList.remove('drag-over'));var ids=[];list.querySelectorAll('.bi').forEach(i=>ids.push(i.dataset.id));var fd=new FormData();fd.append('action','sort_buttons');fd.append('ids',JSON.stringify(ids));fetch('?client_id=<?= $clientId ?>',{method:'POST',body:fd}).catch(()=>{});});
    item.addEventListener('dragover',function(e){e.preventDefault();if(this===dragging)return;list.querySelectorAll('.bi').forEach(i=>i.classList.remove('drag-over'));this.classList.add('drag-over');var mid=this.getBoundingClientRect().top+this.getBoundingClientRect().height/2;list.insertBefore(dragging,e.clientY<mid?this:this.nextSibling);});
  });
})();
var ok=document.querySelector('.ok');if(ok)setTimeout(()=>{ok.style.transition='opacity .5s';ok.style.opacity='0';setTimeout(()=>ok.remove(),500);},4000);
</script>
