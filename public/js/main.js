(function () {
    // Menu mobile
    var toggle = document.querySelector('.nav__toggle');
    var menu = document.getElementById('nav-menu');
    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            var open = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        menu.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                menu.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Tab contoh layar aplikasi
    var phone = document.querySelector('[data-tabs]');
    var tabs = document.querySelectorAll('[data-tab]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
            phone.querySelectorAll('[data-screen]').forEach(function (s) {
                s.hidden = s.dataset.screen !== tab.dataset.tab;
            });
            var title = phone.querySelector('[data-phone-title]');
            if (title && tab.dataset.title) title.textContent = tab.dataset.title;
        });
    });

    // Tampilkan / sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    // Cegah form terkirim dua kali saat menunggu server
    document.querySelectorAll('.auth__form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('[data-submit]');
            if (btn) { btn.disabled = true; btn.textContent = 'Memproses…'; }
        });
    });

    // Notifikasi singkat hilang sendiri
    var toast = document.querySelector('[data-toast]');
    if (toast) setTimeout(function () { toast.classList.add('is-hidden'); }, 4500);

    // Tombol cetak guidebook
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    // Animasi muncul saat di-scroll
    if ('IntersectionObserver' in window) {
        var targets = document.querySelectorAll('.section__head, .card, .item, .step, .game-card, .res, .level, .member, .faq details');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    en.target.classList.add('is-visible');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.12 });
        targets.forEach(function (el) { el.classList.add('reveal'); io.observe(el); });
    }

    // Konfirmasi sebelum menghapus (panel admin)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    // Konfirmasi saat menonaktifkan kartu (sebelumnya aktif, sekarang dicentang lepas)
    document.querySelectorAll('form[data-confirm-deactivate]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var box = form.querySelector('[data-active-toggle]');
            if (box && box.getAttribute('data-was-active') === '1' && !box.checked
                && !window.confirm(form.getAttribute('data-confirm-deactivate'))) {
                e.preventDefault();
            }
        });
    });

    // Jumlah karakter isi kartu
    document.querySelectorAll('textarea[maxlength]').forEach(function (area) {
        var field = area.closest('.field');
        var out = field && field.querySelector('[data-char-count]');
        if (!out) return;
        var update = function () { out.textContent = '(' + area.value.length + ' / ' + area.maxLength + ')'; };
        area.addEventListener('input', update);
        update();
    });

    // Kartu materi: hitung halaman (dipisah baris kosong) + pratinjau per halaman saat mengetik
    document.querySelectorAll('textarea[data-pages]').forEach(function (area) {
        var field = area.closest('.field');
        var out = field.querySelector('[data-page-count]');
        var preview = field.querySelector('[data-page-preview]');
        var list = field.querySelector('[data-page-preview-list]');
        var update = function () {
            var pages = area.value.split(/\n\s*\n/).filter(function (p) { return p.trim() !== ''; });
            var noTitle = pages.filter(function (p) { return p.indexOf(':') === -1; }).length;
            if (out) out.textContent = 'Terdeteksi ' + pages.length + ' halaman' + (noTitle ? ' (' + noTitle + ' tanpa "Judul:")' : '') + '.';
            if (!list) return;

            list.textContent = '';
            pages.forEach(function (raw) {
                raw = raw.trim();
                var cut = raw.indexOf(':');
                var li = document.createElement('li');
                var box = document.createElement('div');
                var title = document.createElement('b');
                var body = document.createElement('p');
                // textContent: isi diketik admin, jangan pernah dimasukkan sebagai HTML
                title.textContent = cut === -1 ? '(tanpa judul halaman)' : raw.slice(0, cut).trim();
                body.textContent = cut === -1 ? raw : raw.slice(cut + 1).trim();
                if (cut === -1) li.className = 'is-warn';
                box.append(title, body);
                li.append(box);
                list.append(li);
            });
            preview.hidden = pages.length === 0;
        };
        area.addEventListener('input', update);
        update();
    });

    // Penanda bagian aktif di daftar isi guidebook
    var tocLinks = document.querySelectorAll('.guide__toc a');
    if (tocLinks.length && 'IntersectionObserver' in window) {
        var map = {};
        tocLinks.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
        var spy = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    tocLinks.forEach(function (a) { a.classList.remove('is-active'); });
                    if (map[en.target.id]) map[en.target.id].classList.add('is-active');
                }
            });
        }, { rootMargin: '-40% 0px -55% 0px' });
        document.querySelectorAll('.guide__body section[id]').forEach(function (s) { spy.observe(s); });
    }

    /* Tombol "Lihat 3D" di kartu level: gulir ke viewer dan buka tab level yang sesuai */
    document.querySelectorAll('[data-show-level]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var tab = document.querySelector('[data-viewer3d] [data-level="' + btn.dataset.showLevel + '"]');
            if (tab && !tab.disabled && tab.getAttribute('aria-selected') !== 'true') tab.click();
        });
    });
})();
