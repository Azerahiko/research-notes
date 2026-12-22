(function () {
  var root = document.documentElement;
  var hasGsap = typeof gsap !== 'undefined';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var animate = hasGsap && !reduce;

  // Tema gelap atau terang
  document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('rn-theme', next); } catch (e) {}
      if (animate) gsap.from(b.querySelectorAll('svg'), { rotate: -90, scale: 0.6, opacity: 0, duration: 0.4, ease: 'back.out(2)' });
    });
  });

  // Tampilkan atau sembunyikan password
  document.querySelectorAll('[data-toggle-password]').forEach(function (b) {
    var input = document.getElementById(b.getAttribute('data-toggle-password'));
    if (!input) return;
    b.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.setAttribute('aria-pressed', show ? 'true' : 'false');
      b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      input.focus();
      if (animate) gsap.from(b.querySelectorAll('svg'), { scale: 0.6, opacity: 0, duration: 0.25, ease: 'back.out(2)' });
    });
  });

  // Drawer navigasi (mobile): buka tutup lewat class, jadi tetap jalan tanpa GSAP
  var btn = document.getElementById('menuBtn');
  var scrim = document.getElementById('scrim');
  function drawer(open) {
    document.body.classList.toggle('nav-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    if (open && animate) {
      gsap.from('.sidebar-nav a, .btn-logout', { x: -14, opacity: 0, duration: 0.3, stagger: 0.04, delay: 0.1, clearProps: 'all' });
    }
  }
  if (btn && scrim) {
    btn.addEventListener('click', function () { drawer(!document.body.classList.contains('nav-open')); });
    scrim.addEventListener('click', function () { drawer(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') drawer(false); });
    window.matchMedia('(min-width: 901px)').addEventListener('change', function (m) { if (m.matches) drawer(false); });
  }

  // Screenshot bukti: klik untuk membuka ukuran penuh di tab baru
  document.querySelectorAll('.evidence-img').forEach(function (img) {
    img.title = 'Klik untuk membuka ukuran penuh';
    img.addEventListener('click', function () { window.open(img.src, '_blank', 'noopener'); });
  });

  // Konfirmasi hapus kustom: menggunakan dialog agar tampilannya bisa mengikuti tema aplikasi.
  var confirmDialog = document.getElementById('confirmDialog');
  if (confirmDialog && typeof confirmDialog.showModal === 'function') {
    var confirmTitle = document.getElementById('confirmDialogTitle');
    var confirmMessage = document.getElementById('confirmDialogMessage');
    var confirmCancel = confirmDialog.querySelector('[data-confirm-cancel]');
    var confirmAccept = confirmDialog.querySelector('[data-confirm-accept]');
    var pendingForm = null;
    var confirmedForm = null;
    var previousFocus = null;

    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
      if (form === confirmedForm) {
        confirmedForm = null;
        return;
      }

      event.preventDefault();
      pendingForm = form;
      previousFocus = document.activeElement;
      confirmTitle.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi penghapusan';
      confirmMessage.textContent = form.getAttribute('data-confirm-message') || 'Tindakan ini tidak dapat dibatalkan.';
      confirmDialog.showModal();
      confirmCancel.focus();
    });

    confirmCancel.addEventListener('click', function () {
      pendingForm = null;
      confirmDialog.close('cancel');
    });

    confirmAccept.addEventListener('click', function () {
      if (!pendingForm) {
        confirmDialog.close('cancel');
        return;
      }

      var form = pendingForm;
      pendingForm = null;
      confirmedForm = form;
      confirmDialog.close('confirm');

      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        HTMLFormElement.prototype.submit.call(form);
      }
    });

    confirmDialog.addEventListener('click', function (event) {
      if (event.target === confirmDialog) {
        pendingForm = null;
        confirmDialog.close('cancel');
      }
    });

    confirmDialog.addEventListener('cancel', function () {
      pendingForm = null;
    });

    confirmDialog.addEventListener('close', function () {
      if (previousFocus && typeof previousFocus.focus === 'function' && document.contains(previousFocus)) {
        previousFocus.focus();
      }
      previousFocus = null;
    });
  }

  if (!animate) return;
  function has(sel) { return document.querySelector(sel) !== null; }

  // Gelombang latar: tiga lapis, kecepatan dan arah berbeda
  function startWaves() {
    if (!has('.waves')) return;
    gsap.from('.waves', { y: 40, opacity: 0, duration: 1, ease: 'power2.out' });
    gsap.to('.wave-1', { xPercent: -50, duration: 40, ease: 'none', repeat: -1 });
    gsap.fromTo('.wave-2', { xPercent: -50 }, { xPercent: 0, duration: 28, ease: 'none', repeat: -1 });
    gsap.to('.wave-3', { xPercent: -50, duration: 20, ease: 'none', repeat: -1 });
    gsap.to('.wave', { y: 10, duration: 4, ease: 'sine.inOut', yoyo: true, repeat: -1, stagger: { each: 0.8, from: 'end' } });
  }

  // Login
  if (has('.login-shell')) {
    gsap.from('.login-shell', { y: 24, opacity: 0, duration: 0.6, ease: 'power3.out' });
    gsap.from('.login-aside h2, .login-aside p', { y: 16, opacity: 0, duration: 0.5, stagger: 0.1, delay: 0.25, ease: 'power2.out' });
    startWaves();
    return;
  }

  // Halaman error
  if (has('.error-card')) {
    gsap.from('.error-card', { y: 24, opacity: 0, duration: 0.6, ease: 'power3.out' });
    gsap.from('.error-code', { scale: 0.85, opacity: 0, duration: 0.7, delay: 0.15, ease: 'back.out(1.7)' });
    startWaves();
    return;
  }

  // Satu urutan saat halaman dibuka
  // page-header hanya memudar: transform di sana membuat tombol fixed (FAB) ikut bergeser
  if (has('.content > .page-header')) gsap.from('.content > .page-header', { opacity: 0, duration: 0.45, ease: 'power3.out', clearProps: 'all' });
  if (has('.content > :not(.page-header)')) gsap.from('.content > :not(.page-header)', { y: 14, opacity: 0, duration: 0.45, stagger: 0.07, delay: 0.05, ease: 'power3.out', clearProps: 'all' });

  // Angka naik
  document.querySelectorAll('.stat-value').forEach(function (el) {
    var end = parseInt(el.textContent, 10);
    if (isNaN(end) || end === 0) return;
    var o = { v: 0 };
    gsap.to(o, { v: end, duration: 0.9, delay: 0.2, ease: 'power2.out', onUpdate: function () { el.textContent = Math.round(o.v); } });
  });

  startWaves();
})();

/* =========================================================
   NOTIFICATION: toast dan drawer riwayat
   ========================================================= */
(function () {
  "use strict";

  var notificationButton = document.getElementById('notificationButton');
  var notificationDialog = document.getElementById('notificationHistory');
  var notificationList = document.getElementById('notificationHistoryList');
  var notificationRegion = document.getElementById('notificationToastRegion');
  var notificationCount = document.getElementById('notificationCount');

  if (notificationButton && notificationDialog && notificationList && notificationRegion) {
    var notificationUser = notificationButton.getAttribute('data-notification-user') || '0';
    var notificationStorageKey = 'rn-notifications-v1:' + notificationUser;
    var notificationDuration = 5000;
    var notificationLimit = 60;
    var maxVisibleToasts = 4;
    var notificationHistory = loadNotificationHistory();
    var toastQueue = [];
    var activeToasts = [];

    function loadNotificationHistory() {
      try {
        var saved = JSON.parse(localStorage.getItem(notificationStorageKey) || '[]');
        if (!Array.isArray(saved)) return [];
        return saved.filter(function (item) {
          return item && typeof item.id === 'string' &&
            typeof item.message === 'string' &&
            (item.type === 'success' || item.type === 'error') &&
            typeof item.createdAt === 'number' && Number.isFinite(item.createdAt) &&
            item.createdAt > 0 && item.createdAt <= 8640000000000000;
        }).slice(0, notificationLimit);
      } catch (e) {
        return [];
      }
    }

    function saveNotificationHistory() {
      notificationHistory = notificationHistory.slice(0, notificationLimit);
      try {
        localStorage.setItem(notificationStorageKey, JSON.stringify(notificationHistory));
      } catch (e) {
        // Riwayat tetap dapat dipakai selama halaman terbuka jika storage diblokir.
      }
      updateNotificationCount();
    }

    function updateNotificationCount() {
      var unread = notificationHistory.filter(function (item) { return !item.read; }).length;
      notificationCount.textContent = unread > 99 ? '99+' : String(unread);
      notificationCount.hidden = unread === 0;
      notificationButton.setAttribute('aria-label', unread > 0
        ? 'Riwayat notifikasi, ' + unread + ' belum dibaca'
        : 'Riwayat notifikasi');
    }

    function notificationIcon(type) {
      var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('stroke', 'currentColor');
      svg.setAttribute('stroke-width', '2');
      svg.setAttribute('stroke-linecap', 'round');
      svg.setAttribute('stroke-linejoin', 'round');
      svg.setAttribute('aria-hidden', 'true');
      var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', type === 'error'
        ? 'M12 9v4m0 4h.01M10.3 3.9 2.7 17a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3l-7.6-13.1a2 2 0 0 0-3.4 0Z'
        : 'm5 12 4 4L19 6');
      svg.appendChild(path);
      return svg;
    }

    function createNotificationId() {
      if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
      }
      return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
    }

    function addNotification(message, type) {
      var record = {
        id: createNotificationId(),
        type: type === 'error' ? 'error' : 'success',
        title: type === 'error' ? 'Terjadi kesalahan' : 'Berhasil',
        message: message,
        createdAt: Date.now(),
        read: false
      };
      notificationHistory.unshift(record);
      saveNotificationHistory();
      toastQueue.push(record);
      showQueuedToasts();
    }

    function removeToast(id, immediately) {
      var index = activeToasts.findIndex(function (toast) { return toast.id === id; });
      if (index === -1) return;
      var toast = activeToasts[index];
      if (toast.timer) window.clearTimeout(toast.timer);
      if (immediately) {
        toast.element.remove();
      } else {
        toast.element.classList.add('is-leaving');
        window.setTimeout(function () { toast.element.remove(); }, 210);
      }
      activeToasts.splice(index, 1);
      showQueuedToasts();
    }

    function createToast(record) {
      var element = document.createElement('article');
      element.className = 'notification-toast notification-toast--' + record.type;
      element.setAttribute('role', record.type === 'error' ? 'alert' : 'status');

      var icon = document.createElement('div');
      icon.className = 'notification-toast__icon';
      icon.appendChild(notificationIcon(record.type));

      var body = document.createElement('div');
      body.className = 'notification-toast__body';
      var title = document.createElement('strong');
      title.className = 'notification-toast__title';
      title.textContent = record.title;
      var message = document.createElement('p');
      message.className = 'notification-toast__message';
      message.textContent = record.message;
      body.appendChild(title);
      body.appendChild(message);

      var close = document.createElement('button');
      close.type = 'button';
      close.className = 'notification-toast__close';
      close.setAttribute('aria-label', 'Tutup notifikasi');
      close.appendChild(createCloseIcon());

      var progress = document.createElement('div');
      progress.className = 'notification-toast__progress';
      var progressBar = document.createElement('span');
      progressBar.style.setProperty('--notification-duration', notificationDuration + 'ms');
      progress.appendChild(progressBar);

      element.appendChild(icon);
      element.appendChild(body);
      element.appendChild(close);
      element.appendChild(progress);
      notificationRegion.appendChild(element);

      var toast = {
        id: record.id,
        element: element,
        timer: null,
        startedAt: 0,
        remaining: notificationDuration
      };
      activeToasts.push(toast);

      function startTimer() {
        if (toast.timer || toast.remaining <= 0) return;
        toast.startedAt = Date.now();
        progressBar.style.animationPlayState = 'running';
        toast.timer = window.setTimeout(function () {
          toast.timer = null;
          removeToast(record.id, false);
        }, toast.remaining);
      }

      function pauseTimer() {
        if (!toast.timer) return;
        window.clearTimeout(toast.timer);
        toast.timer = null;
        toast.remaining = Math.max(0, toast.remaining - (Date.now() - toast.startedAt));
        progressBar.style.animationPlayState = 'paused';
      }

      close.addEventListener('click', function () { removeToast(record.id, false); });
      element.addEventListener('mouseenter', pauseTimer);
      element.addEventListener('mouseleave', function () {
        if (!element.contains(document.activeElement)) startTimer();
      });
      element.addEventListener('focusin', pauseTimer);
      element.addEventListener('focusout', function (event) {
        if (!element.contains(event.relatedTarget) && !element.matches(':hover')) startTimer();
      });
      startTimer();
    }

    function showQueuedToasts() {
      while (activeToasts.length < maxVisibleToasts && toastQueue.length > 0) {
        createToast(toastQueue.shift());
      }
    }

    function createCloseIcon() {
      var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('stroke', 'currentColor');
      svg.setAttribute('stroke-width', '2');
      svg.setAttribute('stroke-linecap', 'round');
      var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', 'm6 6 12 12M18 6 6 18');
      svg.appendChild(path);
      return svg;
    }

    function formatNotificationDate(timestamp) {
      try {
        return new Intl.DateTimeFormat('id-ID', {
          dateStyle: 'medium',
          timeStyle: 'short'
        }).format(new Date(timestamp));
      } catch (e) {
        return new Date(timestamp).toLocaleString('id-ID');
      }
    }

    function renderNotificationHistory() {
      notificationList.replaceChildren();
      if (notificationHistory.length === 0) {
        var empty = document.createElement('p');
        empty.className = 'notification-history__empty';
        empty.textContent = 'Belum ada notifikasi.';
        notificationList.appendChild(empty);
        document.getElementById('notificationClearAll').disabled = true;
        return;
      }

      notificationHistory.forEach(function (record, index) {
        var item = document.createElement('article');
        item.className = 'notification-history__item notification-history__item--' + record.type;

        var icon = document.createElement('div');
        icon.className = 'notification-history__item-icon';
        icon.appendChild(notificationIcon(record.type));

        var content = document.createElement('div');
        content.className = 'notification-history__item-content';
        var title = document.createElement('strong');
        title.className = 'notification-history__item-title';
        title.textContent = record.title;
        var message = document.createElement('p');
        message.className = 'notification-history__item-message';
        message.textContent = record.message;
        var time = document.createElement('time');
        time.dateTime = new Date(record.createdAt).toISOString();
        time.textContent = formatNotificationDate(record.createdAt);
        content.appendChild(title);
        content.appendChild(message);
        content.appendChild(time);

        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'notification-history__delete';
        remove.setAttribute('aria-label', 'Hapus notifikasi ini');
        remove.setAttribute('data-notification-delete', record.id);
        remove.appendChild(createCloseIcon());

        item.appendChild(icon);
        item.appendChild(content);
        item.appendChild(remove);
        notificationList.appendChild(item);
      });
      document.getElementById('notificationClearAll').disabled = false;
    }

    function deleteNotification(id) {
      notificationHistory = notificationHistory.filter(function (item) { return item.id !== id; });
      toastQueue = toastQueue.filter(function (item) { return item.id !== id; });
      removeToast(id, true);
      saveNotificationHistory();
      renderNotificationHistory();
    }

    // Pindahkan semua pesan server ke toast, lalu hapus alert statis dari halaman.
    document.querySelectorAll('.alert-success, .alert-error').forEach(function (alert) {
      var message = (alert.textContent || '').trim();
      var type = alert.classList.contains('alert-error') ? 'error' : 'success';
      alert.remove();
      if (message) addNotification(message, type);
    });

    notificationButton.addEventListener('click', function () {
      renderNotificationHistory();
      notificationHistory.forEach(function (item) { item.read = true; });
      saveNotificationHistory();
      notificationDialog.showModal();
      notificationButton.setAttribute('aria-expanded', 'true');

      // Animasi diterapkan ke setiap baris, bukan ke container daftar.
      window.requestAnimationFrame(function () {
        var historyItems = notificationList.querySelectorAll(
          '.notification-history__item, .notification-history__empty'
        );
        var reduceMotion = window.matchMedia &&
          window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        historyItems.forEach(function (item, index) {
          item.style.setProperty(
            '--notification-item-delay',
            String(Math.min(index, 8) * 75) + 'ms'
          );

          if (!reduceMotion) {
            item.classList.add('is-entering');
          }
        });
      });
    });

    var notificationCloseTimer = null;

    function closeNotificationDrawer() {
      if (!notificationDialog.open || notificationDialog.classList.contains('is-closing')) return;
      notificationDialog.classList.add('is-closing');
      notificationCloseTimer = window.setTimeout(function () {
        notificationDialog.close();
      }, 220);
    }

    notificationDialog.querySelector('[data-notification-close]').addEventListener('click', closeNotificationDrawer);
    notificationDialog.addEventListener('click', function (event) {
      if (event.target === notificationDialog) {
        closeNotificationDrawer();
        return;
      }
      var deleteButton = event.target.closest('[data-notification-delete]');
      if (deleteButton) deleteNotification(deleteButton.getAttribute('data-notification-delete'));
    });
    notificationDialog.addEventListener('cancel', function (event) {
      event.preventDefault();
      closeNotificationDrawer();
    });
    notificationDialog.addEventListener('close', function () {
      if (notificationCloseTimer) window.clearTimeout(notificationCloseTimer);
      notificationCloseTimer = null;
      notificationDialog.classList.remove('is-closing');
      notificationButton.setAttribute('aria-expanded', 'false');
      notificationButton.focus();
    });

    document.getElementById('notificationClearAll').addEventListener('click', function () {
      notificationHistory = [];
      toastQueue = [];
      activeToasts.slice().forEach(function (toast) { removeToast(toast.id, true); });
      saveNotificationHistory();
      renderNotificationHistory();
    });

    window.addEventListener('storage', function (event) {
      if (event.key !== notificationStorageKey) return;
      notificationHistory = loadNotificationHistory();
      updateNotificationCount();
      if (notificationDialog.open) renderNotificationHistory();
    });

    updateNotificationCount();
  }
})();
