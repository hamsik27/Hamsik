    </div><!-- /.page-body -->
  </div><!-- /.main-content -->
</div><!-- /.layout -->

<!-- QR Preview Modal -->
<div class="modal-overlay" id="qrModal">
  <div class="modal-box">
    <button class="modal-close" onclick="closeQrModal()">✕</button>
    <h3 id="modalTitle">معاينة رمز QR</h3>
    <div class="qr-img-wrap" style="position:relative;display:inline-block">
      <img id="modalQrImg" src="" alt="QR Code" width="200" height="200" style="display:block">
      <div id="modalLogoOverlay" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:22%;height:22%;background:white;border-radius:6px;display:none;align-items:center;justify-content:center;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.4)">
        <img id="modalLogoImg" src="" style="width:100%;height:100%;object-fit:contain">
      </div>
    </div>
    <div class="modal-url" id="modalUrl"></div>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a id="modalDownload" href="#" download="qr-code.png" class="btn btn-primary btn-sm">
        ⬇️ تحميل PNG
      </a>
      <button class="btn btn-secondary btn-sm" onclick="closeQrModal()">إغلاق</button>
    </div>
  </div>
</div>

<script>
/* ── Sidebar Toggle ───────────────────────────────────────── */
        // Close sidebar on mobile by default

if (window.innerWidth <= 900) {

  document.getElementById('sidebar').classList.remove('open');

  document.getElementById('sidebarOverlay').classList.remove('open');

}

// Close sidebar when clicking any nav link on mobile

document.querySelectorAll('.nav-item').forEach(function(item) {

  item.addEventListener('click', function() {

    if (window.innerWidth <= 900) {

      closeSidebar();

    }

  });

});
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('open');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('open');
}

/* ── QR Modal ─────────────────────────────────────────────── */
function openQrModal(url, title, color, bgColor, logoUrl) {
  color   = (color   || '000000').replace('#','');
  bgColor = (bgColor || 'ffffff').replace('#','');
  const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(url)
              + '&color=' + color + '&bgcolor=' + bgColor + '&margin=10&ecc=H&format=png';
  document.getElementById('modalQrImg').src = qrUrl;
  document.getElementById('modalTitle').textContent = title || 'معاينة رمز QR';
  document.getElementById('modalUrl').textContent = url;
  document.getElementById('modalDownload').href = qrUrl;

  // Logo overlay
  var overlay = document.getElementById('modalLogoOverlay');
  if (logoUrl && overlay) {
    var li = document.getElementById('modalLogoImg');
    if (li) li.src = logoUrl;
    overlay.style.display = 'flex';
  } else if (overlay) {
    overlay.style.display = 'none';
  }

  document.getElementById('qrModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeQrModal() {
  document.getElementById('qrModal').classList.remove('open');
  document.body.style.overflow = '';
}
document.getElementById('qrModal').addEventListener('click', function(e) {
  if (e.target === this) closeQrModal();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeQrModal();
});

/* ── Copy to Clipboard ────────────────────────────────────── */
function copyText(text, btn) {
  navigator.clipboard.writeText(text).then(function() {
    const orig = btn.innerHTML;
    btn.innerHTML = '✅';
    btn.classList.add('copied');
    setTimeout(function() {
      btn.innerHTML = orig;
      btn.classList.remove('copied');
    }, 1800);
  }).catch(function() {
    // Fallback
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select(); document.execCommand('copy');
    document.body.removeChild(ta);
    btn.innerHTML = '✅';
    setTimeout(function() { btn.innerHTML = '📋'; }, 1800);
  });
}

/* ── Table Search ─────────────────────────────────────────── */
function filterTable(input, tableId) {
  const filter = input.value.toLowerCase();
  const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
  rows.forEach(function(row) {
    row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
  });
}
</script>
</body>
</html>
