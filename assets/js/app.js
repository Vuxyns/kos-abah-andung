// JavaScript Kos Abah Andung
document.addEventListener('DOMContentLoaded', function () {
    // Ikon Lucide
    if (window.lucide) lucide.createIcons();

    // Konfirmasi sebelum aksi penting (hapus, nonaktifkan, dll.)
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!confirm(f.dataset.confirm)) e.preventDefault();
        });
    });

    // Filter kamar di landing page berdasarkan tipe
    var chips = document.querySelectorAll('#filter-tipe .chip');
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            document.querySelectorAll('#daftar-kamar .room-card').forEach(function (card) {
                card.hidden = chip.dataset.tipe !== 'semua' && card.dataset.tipe !== chip.dataset.tipe;
            });
        });
    });

    // Validasi form login
    var login = document.getElementById('form-login');
    if (login) {
        login.addEventListener('submit', function (e) {
            var err = document.getElementById('login-error');
            var email = login.email.value.trim(), pw = login.password.value;
            var pesan = '';
            if (!email || !/^\S+@\S+\.\S+$/.test(email)) pesan = 'Masukkan alamat email yang valid.';
            else if (!pw) pesan = 'Kata sandi wajib diisi.';
            err.hidden = !pesan;
            err.textContent = pesan;
            if (pesan) e.preventDefault();
        });
    }

    // Validasi konfirmasi kata sandi
    var sandi = document.getElementById('form-sandi');
    if (sandi) {
        sandi.addEventListener('submit', function (e) {
            var err = document.getElementById('sandi-error');
            var beda = sandi.baru.value !== sandi.ulang.value;
            err.hidden = !beda;
            err.textContent = beda ? 'Konfirmasi kata sandi tidak sama.' : '';
            if (beda) e.preventDefault();
        });
    }

    // Dropzone (bukti pembayaran & foto keluhan): tampilkan nama berkas, batasi 2 MB
    document.querySelectorAll('.dropzone input[type=file]').forEach(function (input) {
        var zone = input.closest('.dropzone');
        var label = zone.querySelector('span');
        var awal = label.innerHTML;
        ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.add('is-over'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.remove('is-over'); }); });
        input.addEventListener('change', function () {
            var f = input.files[0];
            if (f && f.size > 2 * 1024 * 1024) {
                alert('Ukuran berkas maksimal 2 MB.');
                input.value = '';
                f = null;
            }
            zone.classList.toggle('has-file', !!f);
            label.textContent = f ? f.name : '';
            if (!f) label.innerHTML = awal;
        });
    });

    // Tampilkan / sembunyikan kata sandi
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePw);
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            btn.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.innerHTML = '<i data-lucide="' + (tampil ? 'eye-off' : 'eye') + '"></i>';
            if (window.lucide) lucide.createIcons();
        });
    });

    // Halaman profil: tombol membuka panel ubah profil / kata sandi
    var panels = document.querySelectorAll('.panel[id]');
    function bukaPanel(id) {
        panels.forEach(function (p) { p.hidden = p.id !== id; });
        var t = document.getElementById(id);
        if (t) {
            t.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            var f = t.querySelector('input'); if (f) f.focus({ preventScroll: true });
        }
    }
    document.querySelectorAll('[data-panel]').forEach(function (b) {
        b.addEventListener('click', function () { bukaPanel(b.dataset.panel); });
    });
    function dariHash() { if (location.hash && document.querySelector('.panel' + location.hash)) bukaPanel(location.hash.slice(1)); }
    dariHash();
    window.addEventListener('hashchange', dariHash);

    // Validasi NIK 16 digit pada form penghuni
    var fp = document.getElementById('form-penghuni');
    if (fp) {
        fp.addEventListener('submit', function (e) {
            if (!/^\d{16}$/.test(fp.nik.value)) {
                alert('NIK harus 16 digit angka.');
                e.preventDefault();
            }
        });
    }

    // Pesan sukses hilang otomatis
    var ok = document.querySelector('.alert-success');
    if (ok) setTimeout(function () { ok.style.display = 'none'; }, 5000);
});
