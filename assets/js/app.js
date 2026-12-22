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

  // Pesan sukses atau gagal
  if (has('.alert-success, .alert-error')) gsap.from('.alert-success, .alert-error', { scale: 0.96, duration: 0.4, ease: 'back.out(2)' });

  startWaves();
})();
