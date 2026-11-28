/* Áp dụng giao diện sáng/tối trước khi trang hiển thị để không bị nháy */
(function () {
  try {
    var t = localStorage.getItem('tdt-theme');
    if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
  } catch (e) { /* trình duyệt chặn lưu trữ: dùng theo cài đặt hệ thống */ }
})();
