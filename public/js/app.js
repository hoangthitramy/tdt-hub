/* TDT Hub – tương tác phía trình duyệt.
   Trang vẫn dùng được khi tắt JavaScript; script này chỉ làm mọi thứ mượt hơn. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var csrfMeta = $('meta[name=csrf]');
  var CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var EMOJIS = ['😀', '😂', '🤣', '🥰', '😍', '😎', '🤩', '🥳', '😭', '🥺', '😡', '😴', '🤔', '🙏', '👍', '👏', '💪', '🔥', '💯', '🎉', '💖', '💔', '✨', '🌸', '📚', '✍️', '🏆', '⚽', '🎶', '🍜'];
  function send(url, body) {
    return fetch(url, { method: 'POST', body: body, headers: { 'x-requested-with': 'fetch', 'x-csrf-token': CSRF }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); });
  }
  function loginRedirect() { location.href = '/dang-nhap?next=' + encodeURIComponent(location.pathname); }

  // ---------- Toast ----------
  var toastEl = $('[data-toast]'), toastTimer;
  function toast(msg) {
    if (!toastEl) { alert(msg); return; }
    toastEl.textContent = msg; toastEl.hidden = false;
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.hidden = true; }, 2800);
  }

  // ---------- Giao diện sáng / tối ----------
  function toggleTheme() {
    var root = document.documentElement;
    var cur = root.getAttribute('data-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    var next = cur === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('tdt-theme', next); } catch (e) { /* bỏ qua */ }
    toast(next === 'dark' ? 'Đã bật giao diện tối' : 'Đã bật giao diện sáng');
  }

  // ---------- Flash ----------
  $$('[data-flash]').forEach(function (f) {
    var close = $('[data-flash-close]', f);
    if (close) close.addEventListener('click', function () { f.remove(); });
    if (f.classList.contains('flash-success')) setTimeout(function () { f.style.transition = 'opacity .4s'; f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 400); }, 5000);
  });

  // ---------- Đếm ngược ----------
  $$('[data-countdown]').forEach(function (cd) {
    var target = new Date(cd.getAttribute('data-countdown') + 'T07:30:00+07:00').getTime();
    var c = { d: $('[data-cd=d]', cd), h: $('[data-cd=h]', cd), m: $('[data-cd=m]', cd), s: $('[data-cd=s]', cd) };
    if (isNaN(target) || !c.d) return;
    var tick = function () {
      var diff = Math.max(0, target - Date.now());
      c.d.textContent = Math.floor(diff / 86400000);
      c.h.textContent = ('0' + Math.floor(diff / 3600000) % 24).slice(-2);
      c.m.textContent = ('0' + Math.floor(diff / 60000) % 60).slice(-2);
      c.s.textContent = ('0' + Math.floor(diff / 1000) % 60).slice(-2);
    };
    tick(); setInterval(tick, 1000);
  });

  // ---------- Ô nhập tự giãn, đếm ký tự ----------
  function grow(t) { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight + 2, 320) + 'px'; }
  document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('[data-autogrow]')) grow(e.target); });
  $$('textarea[data-counter][maxlength]').forEach(function (t) {
    var max = +t.getAttribute('maxlength');
    var c = document.createElement('small'); c.className = 'char-count';
    t.insertAdjacentElement('afterend', c);
    var upd = function () { c.textContent = t.value.length.toLocaleString('vi-VN') + ' / ' + max.toLocaleString('vi-VN'); };
    t.addEventListener('input', upd); upd();
  });
  function insertAtCursor(t, text) {
    var s = t.selectionStart || t.value.length, e2 = t.selectionEnd || t.value.length;
    t.value = t.value.slice(0, s) + text + t.value.slice(e2);
    t.focus(); t.selectionStart = t.selectionEnd = s + text.length; grow(t);
  }

  // ---------- Xem trước tệp ----------
  function previewNode(file) {
    var url = URL.createObjectURL(file);
    var el = document.createElement(/^video\//.test(file.type) ? 'video' : 'img');
    el.src = url; if (el.tagName === 'VIDEO') { el.muted = true; el.playsInline = true; } else el.alt = '';
    return el;
  }
  var MAX_IMG = 8 * 1048576;

  // ---------- Nền màu cho trạng thái ----------
  function setBg(form, key) {
    var input = $('[data-bg-input]', form), box = $('.composer-input', form);
    input.value = key || '';
    box.className = 'composer-input' + (key ? ' bg-' + key : '');
    form.classList.toggle('has-bg', !!key);
    $$('.bg-dot', form).forEach(function (d) { d.classList.toggle('on', (d.getAttribute('data-bg') || '') === (key || '')); });
  }

  // ---------- Thay đổi ô nhập ----------
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (el.matches('[data-autosubmit]') && el.form) el.form.submit();
    if (el.matches('[data-autoupload]') && el.form && el.files && el.files[0]) {
      if (el.files[0].size > MAX_IMG) { toast('Ảnh quá lớn (tối đa 8 MB).'); el.value = ''; return; }
      toast('Đang tải ảnh lên…'); el.form.submit();
    }
    if (el.matches('input[type=file][data-max-mb]')) {
      var f = el.files && el.files[0], max = +el.getAttribute('data-max-mb');
      if (f && f.size > max * 1048576) { alert('Tệp “' + f.name + '” nặng ' + (f.size / 1048576).toFixed(1) + ' MB, vượt quá giới hạn ' + max + ' MB.'); el.value = ''; }
    }
    if (el.matches('[data-images]')) {
      var form = el.closest('form'), box = $('[data-preview]', form);
      var files = Array.prototype.slice.call(el.files || []), maxN = +el.getAttribute('data-max') || 6, maxV = (+el.getAttribute('data-max-video-mb') || 10) * 1048576;
      var vids = files.filter(function (x) { return /^video\//.test(x.type); });
      var err = '';
      if (vids.length && files.length > 1) err = 'Mỗi bài chỉ đăng 1 video (không kèm ảnh khác).';
      else if (files.length > maxN) err = 'Mỗi bài tối đa ' + maxN + ' ảnh.';
      else if (vids.length && vids[0].size > maxV) err = 'Video quá lớn (tối đa ' + (maxV / 1048576) + ' MB). Video dài hãy đăng YouTube rồi dán liên kết.';
      else if (files.some(function (x) { return !/^video\//.test(x.type) && x.size > MAX_IMG; })) err = 'Có ảnh lớn hơn 8 MB.';
      if (err) { toast(err); el.value = ''; files = []; }
      box.innerHTML = '';
      files.forEach(function (x) { box.appendChild(previewNode(x)); });
      if (files.length) setBg(form, '');
    }
    if (el.matches('[data-attach]')) {
      var f2 = el.files && el.files[0], pv = $('[data-attach-preview]', el.closest('form'));
      pv.innerHTML = '';
      if (!f2) return;
      var isVid = /^video\//.test(f2.type);
      if ((isVid && f2.size > 10 * 1048576) || (!isVid && f2.size > MAX_IMG)) { toast(isVid ? 'Video quá lớn (tối đa 10 MB).' : 'Ảnh quá lớn (tối đa 8 MB).'); el.value = ''; return; }
      pv.appendChild(previewNode(f2));
      var rm = document.createElement('button'); rm.type = 'button'; rm.textContent = '✕ Bỏ'; rm.setAttribute('data-attach-clear', '');
      pv.appendChild(rm);
    }
  });

  // ---------- Gửi biểu mẫu ----------
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.hasAttribute('data-confirm') && !window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); return; }
    if (!window.fetch) return;

    // Thích (diễn đàn, tài liệu, confession)
    if (f.classList.contains('js-like')) {
      e.preventDefault();
      var btn = $('button', f); btn.disabled = true;
      send(f.action, new URLSearchParams(new FormData(f)))
        .then(function (d) {
          if (d.login) return loginRedirect();
          if (!d.ok) return toast(d.error || 'Có lỗi xảy ra');
          btn.classList.toggle('liked', d.liked);
          var h = $('.heart', btn); if (h) h.textContent = d.liked ? '♥' : '♡';
          var c = $('.count', btn); if (c) c.textContent = d.count;
        })
        .catch(function () { f.submit(); })
        .finally(function () { btn.disabled = false; });
      return;
    }

    // Cảm xúc (chọn từ bảng)
    if (f.hasAttribute('data-react')) {
      e.preventDefault();
      var kind = e.submitter ? e.submitter.value : 'love';
      react(f, kind);
      return;
    }

    // Bình chọn
    if (f.hasAttribute('data-poll')) {
      e.preventDefault();
      var fd = new FormData(f);
      if (e.submitter) fd.set('idx', e.submitter.value);
      send(f.action, new URLSearchParams(fd))
        .then(function (d) {
          if (d.login) return loginRedirect();
          if (!d.ok) return toast(d.error || 'Không bình chọn được');
          f.outerHTML = d.html;
        })
        .catch(function () { toast('Mất kết nối, thử lại nhé.'); });
      return;
    }

    // Bình luận kèm ảnh/video
    if (f.classList.contains('js-comment')) {
      e.preventDefault();
      var ta = $('textarea', f), file = $('[data-attach]', f);
      if (!ta.value.trim() && !(file && file.files && file.files.length)) return;
      var sendBtn = $('.send-btn', f), sendHtml = sendBtn.innerHTML; sendBtn.disabled = true; sendBtn.textContent = file && file.files.length ? 'Đang tải…' : 'Gửi…';
      send(f.action, new FormData(f))
        .then(function (d) {
          if (!d.ok) return toast(d.error || 'Không gửi được bình luận');
          var card = f.closest('.post-card');
          $('.cmt-list', card).insertAdjacentHTML('beforeend', d.html);
          var cc = $('[data-cmt-count]', card); if (cc) cc.textContent = d.count + ' bình luận';
          ta.value = ''; grow(ta);
          if (file) file.value = '';
          $('[data-attach-preview]', f).innerHTML = '';
        })
        .catch(function () { toast('Mất kết nối, thử lại nhé.'); })
        .finally(function () { sendBtn.disabled = false; sendBtn.innerHTML = sendHtml; });
      return;
    }

    // Chống bấm nhiều lần khi tải tệp
    if (f.enctype === 'multipart/form-data') {
      var b = $('button:not([type=button])', f);
      if (b) setTimeout(function () { b.disabled = true; b.textContent = 'Đang đăng…'; }, 0);
    }
  });

  function react(form, kind) {
    send(form.action, (function () { var p = new URLSearchParams(new FormData(form)); p.set('kind', kind); return p; })())
      .then(function (d) {
        if (d.login) return loginRedirect();
        if (!d.ok) return toast(d.error || 'Có lỗi xảy ra');
        var main = $('.react-main', form);
        main.classList.toggle('on', !!d.mine);
        $('.react-cur', main).innerHTML = d.emoji;
        $('.react-label', main).textContent = d.label;
        $$('.react-pick button', form).forEach(function (b) { b.classList.toggle('on', b.value === d.mine); });
        form.classList.remove('open');
        var card = form.closest('.post-card'), sum = card && $('[data-react-summary]', card);
        if (sum) sum.innerHTML = d.summary;
        if (d.mine) { main.animate && main.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.12)' }, { transform: 'scale(1)' }], { duration: 250 }); }
      })
      .catch(function () { form.submit(); });
  }

  // Giữ lâu nút cảm xúc (điện thoại) để mở bảng chọn
  var pressTimer, longPressed = false;
  document.addEventListener('touchstart', function (e) {
    var t = e.target.closest && e.target.closest('[data-react-toggle]');
    if (!t) return;
    longPressed = false;
    pressTimer = setTimeout(function () { longPressed = true; t.closest('form').classList.add('open'); }, 450);
  }, { passive: true });
  document.addEventListener('touchend', function () { clearTimeout(pressTimer); }, { passive: true });

  // Enter để gửi bình luận (Shift+Enter xuống dòng)
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && e.target.matches && e.target.matches('.cmt-form textarea')) {
      e.preventDefault();
      var f = e.target.form;
      if (f.requestSubmit) f.requestSubmit(); else f.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    }
    if (e.key === 'Escape') { closeLightbox(); closeEmoji(); }
  });

  // ---------- Xem ảnh phóng to ----------
  var lb = null, lbList = [], lbIdx = 0;
  function showLb() {
    $('img', lb).src = lbList[lbIdx];
    $('.lb-count', lb).textContent = lbList.length > 1 ? (lbIdx + 1) + ' / ' + lbList.length : '';
    $('.lb-prev', lb).hidden = $('.lb-next', lb).hidden = lbList.length < 2;
  }
  function openLightbox(list, i) {
    lbList = list; lbIdx = i;
    if (!lb) {
      lb = document.createElement('div'); lb.className = 'lightbox';
      lb.innerHTML = '<img alt=""><button class="lb-btn lb-close" aria-label="Đóng">✕</button><button class="lb-btn lb-prev" aria-label="Ảnh trước">‹</button><button class="lb-btn lb-next" aria-label="Ảnh sau">›</button><div class="lb-count"></div>';
      document.body.appendChild(lb);
      lb.addEventListener('click', function (e) {
        if (e.target.classList.contains('lb-prev')) { lbIdx = (lbIdx - 1 + lbList.length) % lbList.length; showLb(); }
        else if (e.target.classList.contains('lb-next')) { lbIdx = (lbIdx + 1) % lbList.length; showLb(); }
        else if (e.target.tagName !== 'IMG') closeLightbox();
      });
    }
    lb.hidden = false; document.body.style.overflow = 'hidden'; showLb();
  }
  function closeLightbox() { if (lb && !lb.hidden) { lb.hidden = true; document.body.style.overflow = ''; } }

  // ---------- Bảng emoji ----------
  var emojiPop = null, emojiTarget = null;
  function openEmoji(btn) {
    var form = btn.closest('form');
    emojiTarget = form && $('textarea', form);
    if (!emojiTarget) return;
    if (!emojiPop) {
      emojiPop = document.createElement('div'); emojiPop.className = 'emoji-pop';
      emojiPop.innerHTML = EMOJIS.map(function (x) { return '<button type="button">' + x + '</button>'; }).join('');
      document.body.appendChild(emojiPop);
      emojiPop.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON' && emojiTarget) insertAtCursor(emojiTarget, e.target.textContent); });
    }
    var r = btn.getBoundingClientRect();
    emojiPop.hidden = false;
    var w = Math.min(340, window.innerWidth - 16);
    emojiPop.style.width = w + 'px';
    emojiPop.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.left + window.scrollX - 20)) + 'px';
    emojiPop.style.top = (r.bottom + window.scrollY + 6) + 'px';
  }
  function closeEmoji() { if (emojiPop) emojiPop.hidden = true; }

  // ---------- Bấm chuột ----------
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('a, button, summary, [data-copy]') : null;

    $$('details.user-menu[open], details.post-menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    $$('.react.open').forEach(function (r) { if (!r.contains(e.target)) r.classList.remove('open'); });
    var nd = $('[data-notif-drop]');
    if (nd && !nd.hidden && !e.target.closest('.notif-wrap')) nd.hidden = true;
    if (emojiPop && !emojiPop.hidden && !e.target.closest('.emoji-pop') && !(t && t.hasAttribute('data-emoji'))) closeEmoji();
    if (!t) return;

    if (t.hasAttribute('data-confirm-click') && !window.confirm(t.getAttribute('data-confirm-click'))) { e.preventDefault(); return; }
    if (t.hasAttribute('data-back') && history.length > 1) { e.preventDefault(); history.back(); return; }
    if (t.hasAttribute('data-theme-toggle')) { toggleTheme(); return; }

    if (t.hasAttribute('data-react-toggle')) {
      if (longPressed) { longPressed = false; return; }
      var rf = t.closest('form'), on = $('.react-pick button.on', rf);
      react(rf, on ? on.value : 'love');
      return;
    }
    if (t.hasAttribute('data-emoji')) { e.preventDefault(); if (emojiPop && !emojiPop.hidden) closeEmoji(); else openEmoji(t); return; }
    if (t.hasAttribute('data-bg-toggle')) {
      var cf = t.closest('form'), row = $('[data-bg-row]', cf);
      if ($('[data-preview]', cf).children.length) { toast('Nền màu chỉ dùng cho bài chỉ có chữ (không ảnh/video).'); return; }
      row.hidden = !row.hidden; if (row.hidden) setBg(cf, '');
      return;
    }
    if (t.hasAttribute('data-bg')) { setBg(t.closest('form'), t.getAttribute('data-bg')); return; }
    if (t.hasAttribute('data-poll-toggle')) {
      var pb = $('[data-poll-box]', t.closest('form'));
      pb.hidden = !pb.hidden;
      if (pb.hidden) $$('input', pb).forEach(function (i) { i.value = ''; }); else $('input', pb).focus();
      return;
    }
    if (t.hasAttribute('data-attach-clear')) {
      var af = t.closest('form'); $('[data-attach]', af).value = ''; $('[data-attach-preview]', af).innerHTML = '';
      return;
    }
    if (t.hasAttribute('data-reply-to')) {
      var card = t.closest('.post-card'), ta = card && $('.cmt-form textarea', card);
      if (ta) { var name = t.getAttribute('data-reply-to'); if (name && ta.value.indexOf('@' + name) < 0) insertAtCursor(ta, '@' + name + ' '); else ta.focus(); }
      return;
    }
    if (t.hasAttribute('data-new-post')) {
      var comp = $('[data-composer] textarea');
      if (comp) { e.preventDefault(); comp.scrollIntoView({ behavior: 'smooth', block: 'center' }); setTimeout(function () { comp.focus(); }, 300); }
      return;
    }
    if (t.hasAttribute('data-copy-link')) {
      e.preventDefault();
      var url = t.getAttribute('data-copy-link');
      if (navigator.share && /Mobi|Android|iPhone/i.test(navigator.userAgent)) navigator.share({ url: url }).catch(function () {});
      else if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { toast('Đã sao chép liên kết bài viết'); });
      else prompt('Sao chép liên kết:', url);
      var pm = t.closest('details'); if (pm) pm.removeAttribute('open');
      return;
    }
    if (t.hasAttribute('data-copy')) {
      var v = t.getAttribute('data-copy');
      if (navigator.clipboard) navigator.clipboard.writeText(v).then(function () { var old = t.textContent; t.textContent = 'Đã sao chép ✓'; setTimeout(function () { t.textContent = old; }, 1500); });
      return;
    }
    if (t.hasAttribute('data-focus-comment')) {
      var c2 = t.closest('.post-card'), ta2 = c2 && $('.cmt-form textarea', c2);
      if (ta2) ta2.focus(); else loginRedirect();
      return;
    }
    if (t.hasAttribute('data-see-more')) { var body = t.previousElementSibling; if (body) body.classList.remove('clamp-post'); t.remove(); return; }
    if (t.hasAttribute('data-zoom')) { e.preventDefault(); openLightbox([t.getAttribute('href')], 0); return; }
    if (t.tagName === 'A' && t.parentElement && t.parentElement.hasAttribute('data-gallery')) {
      e.preventDefault();
      try { openLightbox(JSON.parse(t.parentElement.getAttribute('data-gallery')), +t.getAttribute('data-index') || 0); } catch (err) { location.href = t.href; }
      return;
    }
    if (t.hasAttribute('data-load-more') && window.fetch) {
      e.preventDefault();
      t.textContent = 'Đang tải…';
      fetch(t.href, { headers: { 'x-requested-with': 'fetch' }, credentials: 'same-origin' })
        .then(function (r) { return r.text(); })
        .then(function (html) { t.insertAdjacentHTML('afterend', html || '<p class="center muted small">Bạn đã xem hết bài viết.</p>'); t.remove(); })
        .catch(function () { location.href = t.href; });
      return;
    }
    if (t.hasAttribute('data-notif-toggle') && window.fetch) {
      e.preventDefault();
      var drop = $('[data-notif-drop]');
      drop.hidden = !drop.hidden;
      if (!drop.hidden) {
        fetch('/api/thong-bao', { headers: { 'x-requested-with': 'fetch' }, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (!d.ok) return;
            $('[data-notif-list]').innerHTML = d.html;
            if (d.unread) send('/api/thong-bao/da-doc', new URLSearchParams()).then(function () { setBadge(0); });
          });
      }
    }
  });

  // Mở ô đăng bài khi vào bằng /#dang-bai (nút ＋ ở dock)
  if (location.hash === '#dang-bai') { var ct = $('[data-composer] textarea'); if (ct) setTimeout(function () { ct.focus(); }, 200); }

  // ---------- Ứng dụng (PWA): service worker + nút cài ----------
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
  }
  var installEvt = null;
  var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  function closeBar() { var b = document.querySelector('.install-bar'); if (b && b.parentNode) b.parentNode.removeChild(b); }
  function showInstallBar() {
    if (standalone || document.querySelector('.install-bar') || store('tdt-install-hide') || !document.querySelector('[data-notif-dot]') || window.innerWidth > 900) return;
    var bar = document.createElement('div');
    bar.className = 'install-bar';
    bar.innerHTML = '<img src="/public/img/icon-192.png" alt="" width="40" height="40"><div><strong>Cài TDT Hub</strong><small>Mở nhanh từ màn hình chính</small></div>'
      + '<button type="button" class="btn" data-install-now>Cài</button><button type="button" class="ib-close" aria-label="Đóng" data-install-hide>×</button>';
    document.body.appendChild(bar);
  }
  if (standalone) {
    Array.prototype.forEach.call(document.querySelectorAll('[data-install-app]'), function (a) { a.hidden = true; });
    var dn = document.querySelector('[data-install-done]'); if (dn) dn.hidden = false;
  }
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault(); installEvt = e;
    var w = document.querySelector('[data-install-wrap]'); if (w) w.hidden = false;
    showInstallBar();
  });
  window.addEventListener('appinstalled', function () { installEvt = null; closeBar(); store('tdt-install-hide', '1'); });
  // iPhone không có sự kiện cài: gợi ý một lần trên Safari
  if (!standalone && /iphone|ipad|ipod/i.test(navigator.userAgent) && !store('tdt-install-hide')) setTimeout(showInstallBar, 4000);
  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('[data-install-now], [data-install-app], [data-install-hide]');
    if (!t) return;
    if (t.hasAttribute('data-install-hide')) { store('tdt-install-hide', '1'); closeBar(); return; }
    if (installEvt) {
      e.preventDefault();
      installEvt.prompt();
      installEvt.userChoice.then(function () { installEvt = null; closeBar(); });
    } else if (t.hasAttribute('data-install-now') && location.pathname !== '/cai-ung-dung') {
      location.href = '/cai-ung-dung';
    }
  });

  // ---------- Đếm thông báo chưa đọc (90 giây/lần) ----------
  var dot = $('[data-notif-dot]'), baseTitle = document.title;
  function setBadge(n) {
    if (!dot) return;
    dot.hidden = !n; dot.textContent = n > 99 ? '99+' : n;
    document.title = (n ? '(' + n + ') ' : '') + baseTitle;
  }
  if (dot && window.fetch) {
    setBadge(+dot.textContent || 0);
    var POLL = 180000, lastPoll = Date.now();
    var poll = function () {
      lastPoll = Date.now();
      fetch('/api/dem', { headers: { 'x-requested-with': 'fetch' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d.ok) setBadge(d.unread); })
        .catch(function () {});
    };
    setInterval(function () { if (!document.hidden) poll(); }, POLL);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && Date.now() - lastPoll > POLL) poll();
    });
  }
})();
