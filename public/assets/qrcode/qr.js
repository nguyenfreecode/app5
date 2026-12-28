// Ve ma QR tai trinh duyet cho moi phan tu [data-qr] (du lieu khong roi khoi may).
// Dung trong PHP: <?= qr_code($noiDung) ?>. Noi dung nap sau (AJAX, modal): goi renderQR(phanTu).
(function () {
  qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
  window.renderQR = function (root) {
    (root || document).querySelectorAll('[data-qr]').forEach(function (el) {
      var q = qrcode(0, 'M'); // 0: tu chon kich co theo do dai noi dung
      q.addData(el.getAttribute('data-qr'));
      q.make();
      el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 16, scalable: true });
    });
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { renderQR(); });
  } else {
    renderQR();
  }
})();
