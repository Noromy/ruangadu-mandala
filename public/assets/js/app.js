/* RuangAdu Mandala: perilaku antarmuka.
   Semua fitur bersifat tambahan (progressive enhancement): tanpa JS, situs tetap bisa dipakai. */
(function () {
  'use strict';
  var d = document;

  /* 1. Menu navigasi halaman publik ------------------------------------------ */
  var nav = d.querySelector('[data-nav]');
  if (nav) {
    var toggle = nav.querySelector('.nav__toggle');
    var setBuka = function (buka) {
      nav.classList.toggle('is-open', buka);
      if (toggle) { toggle.setAttribute('aria-expanded', String(buka)); }
    };
    if (toggle) {
      toggle.addEventListener('click', function () { setBuka(!nav.classList.contains('is-open')); });
      nav.addEventListener('click', function (e) {
        if (e.target.closest('a')) { setBuka(false); }
      });
      d.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && nav.classList.contains('is-open')) { setBuka(false); toggle.focus(); }
      });
    }
    var geser = function () { nav.classList.toggle('is-scrolled', window.scrollY > 8); };
    geser();
    window.addEventListener('scroll', geser, { passive: true });
  }

  /* 2. Laci sidebar dashboard (layar kecil) ---------------------------------- */
  var tombolBuka = d.querySelector('[data-buka-menu]');
  var side = d.getElementById('sidebar');
  var lapis = d.querySelector('.side__lapis');
  if (tombolBuka && side) {
    var laci = function (buka) {
      d.body.classList.toggle('drawer-open', buka);
      tombolBuka.setAttribute('aria-expanded', String(buka));
      if (lapis) { lapis.hidden = !buka; }
      if (buka) {
        var pertama = side.querySelector('a[href], button');
        if (pertama) { pertama.focus(); }
      }
    };
    tombolBuka.addEventListener('click', function () { laci(true); });
    d.querySelectorAll('[data-tutup-menu]').forEach(function (el) {
      el.addEventListener('click', function () { laci(false); tombolBuka.focus(); });
    });
    d.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && d.body.classList.contains('drawer-open')) { laci(false); tombolBuka.focus(); }
    });
    // Bila jendela dilebarkan, pastikan laci tertutup dan tidak ada sisa status.
    window.matchMedia('(min-width: 961px)').addEventListener('change', function (m) {
      if (m.matches) { laci(false); }
    });
  }

  /* 3. Tampilkan/sembunyikan password ---------------------------------------- */
  d.querySelectorAll('[data-toggle-sandi]').forEach(function (btn) {
    var input = d.getElementById(btn.getAttribute('data-toggle-sandi'));
    if (!input) { return; }
    btn.addEventListener('click', function () {
      var tampil = input.type === 'password';
      input.type = tampil ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(tampil));
      btn.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
      btn.parentNode.classList.toggle('is-tampil', tampil);
    });
  });

  /* 4. Pesan galat: pindahkan fokus agar terbaca pembaca layar ---------------- */
  var galat = d.querySelector('[data-galat]');
  if (galat) { galat.focus({ preventScroll: false }); }

  /* 5. Penghitung karakter (judul & kronologi) ------------------------------- */
  d.querySelectorAll('[data-hitung]').forEach(function (el) {
    var input = d.getElementById(el.getAttribute('data-hitung'));
    if (!input) { return; }
    var min = parseInt(el.getAttribute('data-min') || '0', 10);
    var maks = parseInt(el.getAttribute('data-maks') || '0', 10);
    var perbarui = function () {
      var n = input.value.trim().length;
      el.textContent = maks ? n + '/' + maks : n + ' karakter';
      el.classList.toggle('is-ok', n >= min);
      el.classList.toggle('is-kurang', n < min);
    };
    input.addEventListener('input', perbarui);
    perbarui();
  });

  /* 6. Mode rahasia: hanya aktif untuk jenis yang mengizinkan ---------------- */
  var jenis = d.getElementById('id_jenis');
  var rahasia = d.getElementById('rahasia');
  if (jenis && rahasia) {
    var ket = d.querySelector('[data-opsi-rahasia] .opsi__ket');
    var teksAsli = ket ? ket.textContent : '';
    var sinkron = function () {
      var opt = jenis.options[jenis.selectedIndex];
      var boleh = !!opt && opt.getAttribute('data-rahasia') === '1';
      rahasia.disabled = !boleh;
      if (!boleh) { rahasia.checked = false; }
      if (ket) {
        ket.textContent = boleh ? 'Identitasmu tidak ditampilkan kepada pihak yang tidak berkepentingan.' : teksAsli;
      }
    };
    // Tautan "PPKPT" dari beranda membawa ?rahasia=1: pilihkan jenis yang sesuai.
    if (rahasia.checked && !jenis.value) {
      for (var i = 0; i < jenis.options.length; i++) {
        if (jenis.options[i].getAttribute('data-rahasia') === '1') { jenis.selectedIndex = i; break; }
      }
    }
    jenis.addEventListener('change', sinkron);
    sinkron();
  }

  /* 7. Unggah bukti: daftar berkas + pemeriksaan awal ------------------------ */
  // Bisa ada beberapa dropzone di satu halaman (mis. satu per pertanyaan klarifikasi);
  // daftar berkas tiap zona adalah saudaranya di dalam .medan yang sama.
  d.querySelectorAll('[data-dropzone]').forEach(function (zona) {
    var daftar = zona.parentNode.querySelector('[data-daftar-berkas]');
    if (!daftar) { return; }
    var input = zona.querySelector('input[type=file]');
    var MAKS_FILE = 5, MAKS_BYTE = 5 * 1024 * 1024, TIPE = ['image/jpeg', 'image/png', 'application/pdf'];
    var ukuran = function (b) { return b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; };
    var ikonBerkas = '<svg class="ikon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>';
    var tampilkan = function () {
      daftar.innerHTML = '';
      var files = Array.prototype.slice.call(input.files || []);
      var masalah = '';
      if (files.length > MAKS_FILE) { masalah = 'Maksimal ' + MAKS_FILE + ' file bukti.'; }
      files.forEach(function (f) {
        var salah = '';
        if (TIPE.indexOf(f.type) === -1) { salah = 'Format tidak didukung'; }
        else if (f.size > MAKS_BYTE) { salah = 'Melebihi 5 MB'; }
        if (salah && !masalah) { masalah = '“' + f.name + '”: ' + salah + '.'; }
        var li = d.createElement('li');
        if (salah) { li.className = 'is-salah'; }
        li.innerHTML = ikonBerkas;
        var nama = d.createElement('span');
        nama.className = 'berkas__nama';
        nama.textContent = f.name;
        var info = d.createElement('span');
        info.className = 'berkas__ukuran';
        info.textContent = salah || ukuran(f.size);
        li.appendChild(nama);
        li.appendChild(info);
        daftar.appendChild(li);
      });
      input.setCustomValidity(masalah);
    };
    input.addEventListener('change', tampilkan);
    ['dragenter', 'dragover'].forEach(function (n) {
      zona.addEventListener(n, function () { zona.classList.add('is-seret'); });
    });
    ['dragleave', 'drop'].forEach(function (n) {
      zona.addEventListener(n, function () { zona.classList.remove('is-seret'); });
    });
    tampilkan();
  });

  /* 8. Verifikasi: tampilkan isian sesuai keputusan --------------------------- */
  var formKeputusan = d.querySelector('[data-keputusan]');
  if (formKeputusan) {
    var bagian = formKeputusan.querySelectorAll('[data-untuk]');
    var atur = function () {
      var dipilih = formKeputusan.querySelector('input[name=keputusan]:checked');
      var nilai = dipilih ? dipilih.value : '';
      bagian.forEach(function (b) {
        var tampil = b.getAttribute('data-untuk') === nilai;
        b.hidden = !tampil;
        // Isian yang disembunyikan dinonaktifkan agar tidak ikut terkirim
        b.querySelectorAll('input, textarea').forEach(function (i) { i.disabled = !tampil; });
      });
    };
    formKeputusan.querySelectorAll('input[name=keputusan]').forEach(function (r) { r.addEventListener('change', atur); });
    atur();
  }

  /* 9. Pilih semua tiket (penutupan) ----------------------------------------- */
  var pilihSemua = d.querySelector('[data-pilih-semua]');
  if (pilihSemua) {
    var kotak = d.querySelectorAll('input[name="ids[]"]');
    pilihSemua.addEventListener('change', function () {
      kotak.forEach(function (k) { k.checked = pilihSemua.checked; });
    });
    kotak.forEach(function (k) {
      k.addEventListener('change', function () {
        pilihSemua.checked = Array.prototype.every.call(kotak, function (x) { return x.checked; });
      });
    });
  }

  /* 10. Konfirmasi sebelum kirim form berbahaya (hapus, reset, nonaktifkan) ---- */
  d.querySelectorAll('form[data-konfirmasi]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-konfirmasi'))) { e.preventDefault(); }
    });
  });

  /* 11. Menu aksi pada baris tabel ("...") ------------------------------------
     Daftar menu memakai position: fixed agar tidak terpotong pembungkus tabel yang bisa digulir. */
  var menuAksi = d.querySelectorAll('details[data-menu-aksi]');
  if (menuAksi.length) {
    var tutupMenu = function (kecuali) {
      menuAksi.forEach(function (m) {
        if (m !== kecuali && m.open) { m.open = false; }
      });
    };
    var taruhMenu = function (m) {
      var tombol = m.querySelector('summary');
      var daftar = m.querySelector('.menu-aksi__daftar');
      if (!tombol || !daftar) { return; }
      var t = tombol.getBoundingClientRect();
      var lebar = daftar.offsetWidth, tinggi = daftar.offsetHeight;
      var naik = (window.innerHeight - t.bottom) < tinggi + 12 && t.top > tinggi + 12;
      daftar.style.left = Math.max(8, Math.min(t.right - lebar, window.innerWidth - lebar - 8)) + 'px';
      daftar.style.top = (naik ? t.top - tinggi - 6 : t.bottom + 6) + 'px';
      daftar.classList.add('is-siap');
    };
    menuAksi.forEach(function (m) {
      m.addEventListener('toggle', function () {
        var daftar = m.querySelector('.menu-aksi__daftar');
        if (m.open) {
          tutupMenu(m);
          taruhMenu(m);
          var pertama = daftar && daftar.querySelector('button');
          if (pertama) { pertama.focus({ preventScroll: true }); }
        } else if (daftar) {
          daftar.classList.remove('is-siap');
        }
      });
    });
    d.addEventListener('click', function (e) {
      if (!e.target.closest('details[data-menu-aksi]')) { tutupMenu(); }
    });
    d.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') { return; }
      var terbuka = d.querySelector('details[data-menu-aksi][open]');
      if (terbuka) { terbuka.open = false; terbuka.querySelector('summary').focus(); }
    });
    window.addEventListener('scroll', function () { tutupMenu(); }, { passive: true, capture: true });
    window.addEventListener('resize', function () { tutupMenu(); });
  }

  /* 12. Beranda: bagian muncul halus saat di-scroll -------------------------- */
  if (d.querySelector('.hero') && 'IntersectionObserver' in window &&
      !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var target = d.querySelectorAll('.kepala, .kartu, .poin, .fakta, .langkah li, .foto-kampus, .faq__daftar details, .ajakan__in');
    var amati = new IntersectionObserver(function (daftar) {
      daftar.forEach(function (x) {
        if (x.isIntersecting) { x.target.classList.add('is-tampil'); amati.unobserve(x.target); }
      });
    }, { threshold: 0.12 });
    target.forEach(function (el, i) {
      el.classList.add('muncul');
      el.style.transitionDelay = (i % 4) * 70 + 'ms';   // sedikit berurutan agar terasa hidup
      amati.observe(el);
    });
  }
})();
