<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/bio_icons.php';

$token = trim($_GET['token'] ?? '');
if (!$token) { http_response_code(404); exit; }

$stmt = $pdo->prepare("SELECT * FROM clients WHERE token = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$token]); $client = $stmt->fetch();
if (!$client) { http_response_code(403); exit; }

$bio = $pdo->prepare("SELECT * FROM bio_links WHERE client_id = ? AND is_active = 1 LIMIT 1");
$bio->execute([$client['id']]); $bio = $bio->fetch();
if (!$bio) {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>قيد الإعداد</title></head><body style="background:#0a0a1a;color:#888;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;text-align:center">
    <div><div style="font-size:48px;margin-bottom:16px">⚙️</div><h2 style="color:#6366f1">الصفحة قيد الإعداد</h2></div></body></html>';
    exit;
}

$buttons = $pdo->prepare("SELECT * FROM bio_buttons WHERE bio_id = ? AND is_active = 1 ORDER BY sort_order ASC");
$buttons->execute([$bio['id']]); $buttons = $buttons->fetchAll();

$themes = [
    'dark'   => ['bg'=>'linear-gradient(160deg,#0d0d1f 0%,#141428 50%,#0a0a18 100%)', 'particle'=>'120,87,255', 'glow'=>'99,102,241'],
    'ocean'  => ['bg'=>'linear-gradient(160deg,#050d1f 0%,#0a1a35 50%,#060d1a 100%)', 'particle'=>'0,212,255',  'glow'=>'14,165,233'],
    'purple' => ['bg'=>'linear-gradient(160deg,#0d0520 0%,#1a0c3a 50%,#0a0215 100%)', 'particle'=>'192,132,252','glow'=>'168,85,247'],
    'sunset' => ['bg'=>'linear-gradient(160deg,#0d0005 0%,#2a0820 50%,#0d0005 100%)', 'particle'=>'251,113,133','glow'=>'244,63,94'],
    'forest' => ['bg'=>'linear-gradient(160deg,#030d06 0%,#0a2010 50%,#030d06 100%)', 'particle'=>'74,222,128', 'glow'=>'34,197,94'],
    'light'  => ['bg'=>'linear-gradient(160deg,#f0f4ff 0%,#e8eeff 50%,#f8fafc 100%)', 'particle'=>'99,102,241', 'glow'=>'99,102,241'],
    'custom' => ['bg'=>'#0a0a1a', 'particle'=>'255,255,255','glow'=>'255,255,255'],
];
$th = $themes[$bio['theme'] ?? 'dark'] ?? $themes['dark'];
if (($bio['theme'] ?? '') === 'custom') {
    $th['bg']   = $bio['bg_gradient'] ?: ($bio['bg_color'] ?? '#0a0a1a');
    $hex        = ltrim($bio['btn_color'] ?? '#6366f1','#');
    $th['glow'] = hexdec(substr($hex,0,2)).','.hexdec(substr($hex,2,2)).','.hexdec(substr($hex,4,2));
}

$bg        = $th['bg'];
$particle  = $th['particle'];
$glowRGB   = $th['glow'];
$btnColor  = $bio['btn_color'] ?? '#6366f1';
$btnText   = $bio['btn_text_color'] ?? '#ffffff';
$btnRadius = (int)($bio['btn_radius'] ?? 14);
$btnStyleV = $bio['btn_style'] ?? 'filled';
$font      = $bio['font_family'] ?? 'Tajawal';
$fontSize  = (int)($bio['font_size'] ?? 16);
$name      = htmlspecialchars($bio['display_name'] ?: $client['full_name']);
$bioText   = $bio['bio_text'] ?? '';
$hasCover  = !empty($bio['cover_photo_url'] ?? '');
$hasAvatar = !empty($bio['photo_url']);
$textColor = ($bio['theme'] ?? 'dark') === 'light' ? '#1e293b' : '#ffffff';
if (!empty($bio['text_color'])) $textColor = $bio['text_color'];

function buildHref($type, $val) {
    switch($type) {
        case 'whatsapp': return 'https://wa.me/'.preg_replace('/\D/','',$val);
        case 'phone':    return 'tel:'.$val;
        case 'email':    return 'mailto:'.$val;
        default:         return (preg_match('/^https?:\/\//i',$val)?$val:'https://'.$val);
    }
}
function btnCSS($color, $text, $radius, $style) {
    switch($style) {
        case 'outline': return "background:transparent;border:2px solid {$color};color:{$color};border-radius:{$radius}px;";
        case 'soft':    return "background:rgba(".hexToRgb($color).",.12);border:1.5px solid rgba(".hexToRgb($color).",.35);color:{$color};border-radius:{$radius}px;";
        default:        return "background:{$color};color:{$text};border:none;border-radius:{$radius}px;";
    }
}
function hexToRgb($hex) {
    $hex = ltrim($hex,'#');
    if(strlen($hex)===3) $hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    return hexdec(substr($hex,0,2)).','.hexdec(substr($hex,2,2)).','.hexdec(substr($hex,4,2));
}
$btnCSS      = btnCSS($btnColor, $btnText, $btnRadius, $btnStyleV);
$btnColorRGB = hexToRgb($btnColor);

$fontMap = [
    'Tajawal'=>'Tajawal:wght@300;400;500;700;800','Cairo'=>'Cairo:wght@300;400;600;700;800',
    'Almarai'=>'Almarai:wght@300;400;700;800','Poppins'=>'Poppins:wght@300;400;500;600;700',
    'Roboto'=>'Roboto:wght@300;400;500;700','Inter'=>'Inter:wght@300;400;500;600;700',
    'Montserrat'=>'Montserrat:wght@300;400;500;600;700','Rubik'=>'Rubik:wght@300;400;500;600;700',
];
$fontParam = urlencode($fontMap[$font] ?? 'Tajawal:wght@400;700;800');
$coverH    = $hasCover ? 220 : 130;
$coverHMob = $hasCover ? 170 : 100;
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<meta name="theme-color" content="#0a0a1a">
<title><?= $name ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=<?= $fontParam ?>&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --btn:<?= htmlspecialchars($btnColor) ?>;
  --btn-rgb:<?= $btnColorRGB ?>;
  --glow:<?= $glowRGB ?>;
  --text:<?= htmlspecialchars($textColor) ?>;
  --r:<?= $btnRadius ?>px;
  --font:'<?= htmlspecialchars($font) ?>',sans-serif;
  --fs:<?= $fontSize ?>px;
}
html{scroll-behavior:smooth}
body{
  font-family:var(--font);font-size:var(--fs);color:var(--text);
  background:<?= htmlspecialchars($bg) ?>;background-attachment:fixed;
  min-height:100vh;direction:rtl;overflow-x:hidden;-webkit-font-smoothing:antialiased;
}
#canvas{position:fixed;inset:0;pointer-events:none;z-index:0;opacity:.5}

/* Page */
.page{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;min-height:100vh;padding-bottom:80px}

/* Cover */
.cover{width:100%;max-width:600px;height:<?= $coverH ?>px;position:relative;overflow:hidden;flex-shrink:0;border-radius:0 0 32px 32px}
.cover-img{width:100%;height:100%;object-fit:cover;display:block;animation:coverZoom 14s ease-in-out infinite alternate}
@keyframes coverZoom{from{transform:scale(1)}to{transform:scale(1.07)}}
.cover-default{width:100%;height:100%;background:linear-gradient(135deg,rgba(var(--glow),.35) 0%,rgba(var(--glow),.06) 50%,rgba(var(--glow),.2) 100%);position:relative;overflow:hidden}
.cover-default::before{content:'';position:absolute;width:350px;height:350px;background:radial-gradient(circle,rgba(var(--glow),.45) 0%,transparent 65%);top:-100px;right:-60px;animation:floatOrb 7s ease-in-out infinite}
.cover-default::after{content:'';position:absolute;width:250px;height:250px;background:radial-gradient(circle,rgba(var(--glow),.25) 0%,transparent 65%);bottom:-70px;left:-40px;animation:floatOrb 10s ease-in-out infinite reverse}
.scan-line{position:absolute;width:100%;height:2px;background:linear-gradient(90deg,transparent,rgba(var(--glow),.8),transparent);animation:scan 4s ease-in-out infinite}
@keyframes floatOrb{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(15px,-15px) scale(1.1)}}
@keyframes scan{0%,100%{top:0%;opacity:0}50%{top:100%;opacity:1}}
.cover-fade{position:absolute;bottom:0;left:0;right:0;height:100px;background:linear-gradient(to bottom,transparent,rgba(10,10,26,.95));pointer-events:none}
.cover-glow-bar{position:absolute;bottom:0;left:8%;right:8%;height:1px;background:linear-gradient(90deg,transparent,rgba(var(--glow),.65),transparent)}

/* Profile card */
.profile-card{width:100%;max-width:480px;display:flex;flex-direction:column;align-items:center;padding:0 20px}

/* Avatar */
.avatar-wrap{position:relative;margin-top:<?= $hasCover?'-62px':'-32px' ?>;z-index:2}
.avatar-ring{width:118px;height:118px;border-radius:50%;background:conic-gradient(from 0deg,rgba(var(--glow),1) 0deg,rgba(var(--glow),.15) 120deg,rgba(var(--glow),1) 240deg,rgba(var(--glow),.15) 360deg);display:flex;align-items:center;justify-content:center;animation:ringRot 10s linear infinite;filter:drop-shadow(0 0 18px rgba(var(--glow),.7));flex-shrink:0}
@keyframes ringRot{to{transform:rotate(360deg)}}
.avatar-inner{width:106px;height:106px;border-radius:50%;overflow:hidden;background:rgba(var(--glow),.12);display:flex;align-items:center;justify-content:center;animation:ringRot 10s linear infinite reverse;border:4px solid rgba(10,10,26,.85);flex-shrink:0}
.avatar-inner img{width:100%;height:100%;object-fit:cover;display:block}
.avatar-ph{font-size:46px}
.online-dot{position:absolute;bottom:6px;left:6px;width:18px;height:18px;border-radius:50%;background:#22c55e;border:3px solid rgba(10,10,26,.9);animation:pulse 2.2s ease infinite}
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,.5)}50%{box-shadow:0 0 0 7px rgba(34,197,94,0)}}

/* Name */
.profile-name{font-size:clamp(22px,6vw,30px);font-weight:800;text-align:center;margin:18px 0 10px;line-height:1.2;animation:fadeUp .5s .1s both;background:linear-gradient(135deg,var(--text) 30%,rgba(var(--glow),1) 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.profile-bio{font-size:clamp(13px,3.5vw,15px);text-align:center;opacity:.75;line-height:1.8;margin-bottom:30px;max-width:360px;animation:fadeUp .5s .2s both;-webkit-text-fill-color:unset;color:var(--text)}

/* Divider */
.divider{width:100%;display:flex;align-items:center;gap:10px;margin-bottom:22px;animation:fadeUp .5s .25s both}
.divider-line{flex:1;height:1px;background:linear-gradient(90deg,transparent,rgba(var(--glow),.35),transparent)}
.divider-dot{width:6px;height:6px;border-radius:50%;background:rgba(var(--glow),.6);box-shadow:0 0 8px rgba(var(--glow),.6)}

@keyframes fadeUp{from{transform:translateY(22px);opacity:0}to{transform:translateY(0);opacity:1}}

/* Buttons */
.buttons{width:100%;display:flex;flex-direction:column;gap:11px}
.bio-btn{
  display:flex;align-items:center;gap:0;width:100%;text-decoration:none;
  position:relative;overflow:hidden;
  <?= $btnCSS ?>
  padding:0;min-height:54px;
  backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);
  box-shadow:0 4px 20px rgba(var(--btn-rgb),.25),inset 0 1px 0 rgba(255,255,255,.08);
  transition:transform .28s cubic-bezier(.34,1.56,.64,1),box-shadow .28s;
  animation:btnSlide .5s calc(var(--i,0)*.06s) both;
}
@keyframes btnSlide{from{transform:translateX(50px);opacity:0}to{transform:translateX(0);opacity:1}}
.bio-btn::before{content:'';position:absolute;top:0;left:-160%;width:70%;height:100%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.15),transparent);transition:left .6s;pointer-events:none}
.bio-btn:hover::before{left:170%}
.bio-btn:hover{transform:translateY(-3px) scale(1.012);box-shadow:0 12px 36px rgba(var(--btn-rgb),.5),inset 0 1px 0 rgba(255,255,255,.12)}
.bio-btn:active{transform:scale(.97);transition-duration:.1s}
.btn-icon{width:54px;height:54px;min-width:54px;display:flex;align-items:center;justify-content:center;border-left:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.12);flex-shrink:0}
.btn-icon svg{width:26px;height:26px;display:block}
.btn-label{flex:1;text-align:center;font-weight:700;font-size:var(--fs);font-family:var(--font);padding:0 8px;letter-spacing:.3px;line-height:1.3}
.btn-arrow{width:44px;min-width:44px;text-align:center;font-size:18px;opacity:.4;flex-shrink:0;transition:transform .2s,opacity .2s}
.bio-btn:hover .btn-arrow{transform:translateX(-5px);opacity:.85}

/* Footer */
.bio-footer{margin-top:50px;font-size:11px;opacity:.25;text-align:center;letter-spacing:.5px;-webkit-text-fill-color:unset;color:var(--text);animation:fadeUp .5s .5s both}

/* Scroll reveal */
.reveal{opacity:0;transform:translateY(28px);transition:opacity .55s,transform .55s}
.reveal.visible{opacity:1;transform:translateY(0)}

@media(max-width:480px){
  .cover{height:<?= $coverHMob ?>px;border-radius:0 0 22px 22px}
  .avatar-ring{width:102px;height:102px}
  .avatar-inner{width:90px;height:90px}
  .avatar-ph{font-size:38px}
  .profile-card{padding:0 16px}
  .btn-icon{width:48px;height:48px;min-width:48px}
  .bio-btn{min-height:50px}
}
</style>
</head>
<body>
<canvas id="canvas"></canvas>
<div class="page">

  <!-- Cover -->
  <div class="cover">
    <?php if($hasCover): ?>
      <img class="cover-img" src="<?= htmlspecialchars($bio['cover_photo_url']) ?>" alt="cover" loading="eager">
    <?php else: ?>
      <div class="cover-default"><div class="scan-line"></div></div>
    <?php endif; ?>
    <div class="cover-fade"></div>
    <div class="cover-glow-bar"></div>
  </div>

  <!-- Profile -->
  <div class="profile-card">

    <!-- Avatar -->
    <div class="avatar-wrap">
      <div class="avatar-ring">
        <div class="avatar-inner">
          <?php if($hasAvatar): ?>
            <img src="<?= htmlspecialchars($bio['photo_url']) ?>" alt="<?= $name ?>" loading="eager">
          <?php else: ?>
            <div class="avatar-ph">👤</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="online-dot"></div>
    </div>

    <!-- Name -->
    <div class="profile-name"><?= $name ?></div>

    <!-- Bio -->
    <?php if(!empty($bioText)): ?>
      <div class="profile-bio"><?= nl2br(htmlspecialchars($bioText)) ?></div>
    <?php else: ?>
      <div style="margin-bottom:24px"></div>
    <?php endif; ?>

    <!-- Buttons -->
    <?php if(!empty($buttons)): ?>
    <div class="divider">
      <div class="divider-line"></div>
      <div class="divider-dot"></div>
      <div class="divider-line"></div>
    </div>
    <div class="buttons">
      <?php foreach($buttons as $i=>$btn): ?>
        <?php $href=buildHref($btn['btn_type'],$btn['value']); ?>
        <a href="<?= htmlspecialchars($href) ?>"
           class="bio-btn reveal" style="--i:<?= $i ?>"
           <?= !in_array($btn['btn_type'],['phone','whatsapp','email'])?'target="_blank" rel="noopener noreferrer"':'' ?>>
          <span class="btn-icon"><?= getBioIcon($btn['btn_type'],26) ?></span>
          <span class="btn-label"><?= htmlspecialchars($btn['label']) ?></span>
          <span class="btn-arrow">‹</span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="bio-footer">Développé par Print &amp; Design ✦</div>
  </div>
</div>

<script>
(function(){
  var c=document.getElementById('canvas'),ctx=c.getContext('2d');
  var W,H,dots=[],mouse={x:-9999,y:-9999};
  var clr='<?= addslashes($particle) ?>';
  var N=window.innerWidth<600?35:60;
  function resize(){W=c.width=window.innerWidth;H=c.height=window.innerHeight}
  window.addEventListener('resize',resize);resize();
  for(var i=0;i<N;i++) dots.push({x:Math.random()*W,y:Math.random()*H,r:Math.random()*2+.4,vx:(Math.random()-.5)*.35,vy:(Math.random()-.5)*.35,o:Math.random()*.4+.08});
  function draw(){
    ctx.clearRect(0,0,W,H);
    dots.forEach(function(d){
      d.x+=d.vx;d.y+=d.vy;
      if(d.x<0)d.x=W;if(d.x>W)d.x=0;if(d.y<0)d.y=H;if(d.y>H)d.y=0;
      var dx=d.x-mouse.x,dy=d.y-mouse.y,dist=Math.sqrt(dx*dx+dy*dy);
      var alpha=dist<150?Math.min(d.o+(1-dist/150)*0.55,1):d.o;
      ctx.beginPath();ctx.arc(d.x,d.y,d.r,0,Math.PI*2);
      ctx.fillStyle='rgba('+clr+','+alpha+')';ctx.fill();
    });
    requestAnimationFrame(draw);
  }
  draw();
  document.addEventListener('mousemove',function(e){mouse.x=e.clientX;mouse.y=e.clientY;});
  document.addEventListener('touchmove',function(e){mouse.x=e.touches[0].clientX;mouse.y=e.touches[0].clientY;},{passive:true});
})();

var obs=new IntersectionObserver(function(entries){entries.forEach(function(e){if(e.isIntersecting)e.target.classList.add('visible');});},{threshold:.12});
document.querySelectorAll('.reveal').forEach(function(el){obs.observe(el);});

document.querySelectorAll('.bio-btn').forEach(function(btn){
  btn.addEventListener('click',function(e){
    var r=document.createElement('span'),rect=btn.getBoundingClientRect();
    var sz=Math.max(rect.width,rect.height);
    r.style.cssText='position:absolute;border-radius:50%;background:rgba(255,255,255,.22);width:'+sz+'px;height:'+sz+'px;top:'+(e.clientY-rect.top-sz/2)+'px;left:'+(e.clientX-rect.left-sz/2)+'px;transform:scale(0);animation:rpl .55s ease-out;pointer-events:none;';
    btn.appendChild(r);setTimeout(function(){r.remove();},600);
  });
});
var rs=document.createElement('style');rs.textContent='@keyframes rpl{to{transform:scale(2.8);opacity:0}}';document.head.appendChild(rs);
</script>
</body>
</html>
