<?php
/**
 * upload_bio.php — نسخة مصلحة لـ InfinityFree
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php'; // يفعّل session_start داخله

header('Content-Type: application/json');

// Auth check
$isAdmin = !empty($_SESSION['user_id']);
$token   = trim($_POST['token'] ?? '');

if (!$isAdmin && $token === '') {
    echo json_encode(['success' => false, 'error' => 'غير مصرح']);
    exit;
}
if (!$isAdmin && $token !== '') {
    $s = $pdo->prepare("SELECT id FROM clients WHERE token=? AND is_active=1 LIMIT 1");
    $s->execute([$token]);
    if (!$s->fetch()) {
        echo json_encode(['success' => false, 'error' => 'رمز غير صالح']);
        exit;
    }
}

if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'لم يتم استلام الملف بشكل صحيح']);
    exit;
}

$file    = $_FILES['photo'];
$maxSize = 5 * 1024 * 1024;
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'error' => 'الصورة أكبر من 5MB']);
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowed)) {
    echo json_encode(['success' => false, 'error' => 'النوع غير مسموح — JPG, PNG, WEBP فقط']);
    exit;
}

$extMap   = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
$ext      = $extMap[$mime] ?? 'jpg';
$filename = 'bio_' . uniqid() . '.' . $ext; // uniqid أكثر توافقاً من random_bytes
$dir      = __DIR__ . '/uploads/bio/';

if (!is_dir($dir)) @mkdir($dir, 0755, true);

if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
    echo json_encode(['success' => false, 'error' => 'فشل الحفظ — تحقق من صلاحيات مجلد uploads/bio/']);
    exit;
}

// رابط ثابت لـ InfinityFree
$url = 'http://printdesigne27.infinityfree.me/qr_manager/uploads/bio/' . $filename;

echo json_encode(['success' => true, 'url' => $url]);
