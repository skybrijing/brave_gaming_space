<?php
/**
 * Navbar Include - Brave Gaming Space
 * =====================================
 * File ini HANYA berisi CSS + HTML + JS navbar.
 * TIDAK ADA function PHP / business logic di sini.
 *
 * Cara pakai di halaman:
 *   $navActive = 'beranda';   // 'beranda' | 'fasilitas' | 'menu' | 'harga' | 'ketersediaan' | 'kontak' | 'booking'
 *   $navBase   = '';          // '' jika di root, '../' jika di subfolder
 *   include __DIR__ . '/navbar.php';
 */

$navActive = $navActive ?? '';
$navBase   = $navBase   ?? '';
?>

<?php if (!defined('BRAVE_NAVBAR_CSS_LOADED')):
    define('BRAVE_NAVBAR_CSS_LOADED', true);
?>
<style>
/* ===== SMOOTH SCROLL GLOBAL ===== */
html { scroll-behavior: smooth; }
section[id], div[id] { scroll-margin-top: 100px; }

/* ===== NAVBAR FLOATING GLASS ===== */
.navbar-wrap {
    width: 100%;
    padding: 16px 24px 8px;
    position: sticky;
    top: 0;
    z-index: 9999;
}
.navbar {
    max-width: 1280px;
    margin: 0 auto;
    background: rgba(21, 24, 30, 0.9);
    -webkit-backdrop-filter: blur(14px);
    backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 16px;
    padding: 12px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.6);
    transition: box-shadow .3s ease, background .3s ease;
    position: relative;
}
.navbar.is-scrolled {
    box-shadow: 0 10px 32px rgba(0, 0, 0, 0.55);
    background: rgba(21, 24, 30, 0.98);
}
.navbar .logo {
    display: flex;
    align-items: center;
    text-decoration: none;
    z-index: 10000;
    flex-shrink: 0;
}
.navbar .logo img {
    height: 40px;
    width: auto;
    max-width: 160px;
    object-fit: contain;
    display: block;
}

/* Hamburger */
.nav-toggle {
    display: none;
    background: none;
    border: 0;
    padding: 10px;
    cursor: pointer;
    z-index: 10000;
    position: relative;
}
.nav-toggle:focus { outline: none; }
.hamburger {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 26px;
    height: 20px;
}
.hamburger span {
    display: block;
    height: 3px;
    width: 100%;
    background: #fff;
    border-radius: 3px;
    transition: transform 0.3s ease, opacity 0.2s ease, background 0.2s;
}
.nav-toggle[aria-expanded="true"] .hamburger span:nth-child(1) {
    transform: translateY(8.5px) rotate(45deg);
    background: #f59e0b;
}
.nav-toggle[aria-expanded="true"] .hamburger span:nth-child(2) { opacity: 0; }
.nav-toggle[aria-expanded="true"] .hamburger span:nth-child(3) {
    transform: translateY(-8.5px) rotate(-45deg);
    background: #f59e0b;
}

/* Menu Desktop */
.nav-menu {
    display: flex;
    align-items: center;
    gap: 28px;
}
.nav-menu a {
    color: #cbd5e1;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    position: relative;
    padding: 4px 0;
    transition: color 0.2s;
}
.nav-menu a:hover { color: #fff; }
.nav-menu a.active {
    color: #f59e0b;
    font-weight: 600;
}
.nav-menu a.active::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: -2px;
    height: 2.5px;
    background: #f59e0b;
    border-radius: 999px;
}

/* CTA Booking */
.navbar .btn-nav-booking {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 12px;
    background: linear-gradient(to right, #f59e0b, #f97316);
    color: #171717 !important;
    font-weight: 800;
    font-size: 14px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.25);
    transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
    white-space: nowrap;
    flex-shrink: 0;
}
.navbar .btn-nav-booking:hover {
    background: linear-gradient(to right, #fbbf24, #ea580c);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(245, 158, 11, 0.4);
}
.navbar .btn-nav-booking:active { transform: scale(0.95); }

/* ===== MOBILE ===== */
@media (max-width: 768px) {
    .navbar-wrap { padding: 10px 12px 6px; }
    .navbar { padding: 10px 16px; border-radius: 14px; gap: 12px; }
    .navbar .logo img { height: 36px; max-width: 140px; }
    .nav-toggle { display: inline-flex; }

    .nav-menu {
        position: absolute;
        top: calc(100% + 10px);
        left: 0;
        right: 0;
        background: #15181e;
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 16px;
        flex-direction: column;
        align-items: stretch;
        padding: 12px 16px;
        gap: 2px;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.55);
        max-height: 0;
        overflow: hidden;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-8px);
        transition: max-height 0.35s ease, opacity 0.25s ease,
                    transform 0.25s ease, visibility 0.35s;
    }
    .nav-menu a {
        padding: 12px 14px !important;
        border-radius: 8px;
        font-size: 15px !important;
        text-align: left;
        width: 100%;
    }
    .nav-menu a:hover,
    .nav-menu a.active {
        background: rgba(245, 158, 11, 0.12);
        color: #f59e0b !important;
    }
    .nav-menu a.active::after { display: none; }

    .nav-menu.is-open {
        max-height: 500px;
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    body.nav-open { overflow: hidden; }

    .navbar .btn-nav-booking {
        width: 100%;
        margin-top: 8px;
        padding: 12px 14px;
        font-size: 14px;
    }
}
</style>
<?php endif; ?>

<!-- ===== NAVBAR HTML ===== -->
<header class="navbar-wrap">
    <nav class="navbar" aria-label="Navigasi utama">
        <a class="logo" href="<?= htmlspecialchars($navBase) ?>index.php" aria-label="Brave Gaming Space Home">
            <img src="<?= htmlspecialchars($navBase) ?>assets/icon/dbravenew.webp" alt="Brave Gaming Space">
        </a>

        <button class="nav-toggle" id="navToggle" type="button"
                aria-expanded="false" aria-label="Buka menu"
                aria-controls="navMenu">
            <span class="hamburger">
                <span></span><span></span><span></span>
            </span>
        </button>

        <nav class="nav-menu" id="navMenu">
            <a href="<?= $navBase ?>index.php#beranda"   class="<?= $navActive === 'beranda'   ? 'active' : '' ?>">Beranda</a>
<a href="<?= $navBase ?>index.php#fasilitas" class="<?= $navActive === 'fasilitas' ? 'active' : '' ?>">Fasilitas</a>
<a href="<?= $navBase ?>index.php#menu"      class="<?= $navActive === 'menu'      ? 'active' : '' ?>">Makan &amp; Minum</a>
<a href="<?= $navBase ?>index.php#harga"     class="<?= $navActive === 'harga'     ? 'active' : '' ?>">Harga</a>
<a href="<?= $navBase ?>index.php#kontak"    class="<?= $navActive === 'kontak'    ? 'active' : '' ?>">Kontak</a>
<a href="<?= $navBase ?>ketersediaan.php"    class="<?= $navActive === 'ketersediaan' ? 'active' : '' ?>">Ketersediaan</a>
<a href="<?= $navBase ?>booking.php"         class="btn-nav-booking">Booking VIP</a>
        </nav>
    </nav>
</header>

<?php if (!defined('BRAVE_NAVBAR_JS_LOADED')):
    define('BRAVE_NAVBAR_JS_LOADED', true);
?>
<script>
(function () {
    'use strict';

    function initBraveNavbar() {

        /* =====================================================
           1. HAMBURGER MENU
           ===================================================== */
        var toggle = document.getElementById('navToggle');
        var menu   = document.getElementById('navMenu');
        if (toggle && menu) {
            function closeMenu() {
                menu.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Buka menu');
                document.body.classList.remove('nav-open');
            }
            function openMenu() {
                menu.classList.add('is-open');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.setAttribute('aria-label', 'Tutup menu');
                document.body.classList.add('nav-open');
            }

            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                if (menu.classList.contains('is-open')) closeMenu();
                else openMenu();
            });

            menu.querySelectorAll('a').forEach(function (a) {
                a.addEventListener('click', function () { closeMenu(); });
            });

            document.addEventListener('click', function (e) {
                if (!menu.classList.contains('is-open')) return;
                if (menu.contains(e.target) || toggle.contains(e.target)) return;
                closeMenu();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && menu.classList.contains('is-open')) {
                    closeMenu();
                    toggle.focus();
                }
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth > 768 && menu.classList.contains('is-open')) closeMenu();
            });
        }

        /* =====================================================
           2. NAVBAR STICKY SHADOW
           ===================================================== */
        var navbar = document.querySelector('.navbar');
        if (navbar) {
            var onScrollShadow = function () {
                if (window.scrollY > 10) navbar.classList.add('is-scrolled');
                else navbar.classList.remove('is-scrolled');
            };
            window.addEventListener('scroll', onScrollShadow, { passive: true });
            onScrollShadow();
        }

        /* =====================================================
           3. SMOOTH SCROLL + AUTO-HIGHLIGHT
           ===================================================== */
        var navLinks = document.querySelectorAll('.nav-menu a[href*="#"]');
        if (!navLinks.length) return;

        var currentPage = (location.pathname.split('/').pop() || 'index.php').toLowerCase();
        if (currentPage === '') currentPage = 'index.php';

        function isSamePage(href) {
            var idx = href.indexOf('#');
            if (idx === -1) return false;
            var path = href.slice(0, idx).toLowerCase();
            return (path === '' || path === currentPage || path === './' + currentPage);
        }

        /* --- 3a. Smooth scroll saat klik --- */
        navLinks.forEach(function (link) {
            link.addEventListener('click', function (e) {
                var href = link.getAttribute('href') || '';
                if (!isSamePage(href)) return;

                var hash = href.slice(href.indexOf('#'));
                var target = document.querySelector(hash);
                if (!target) return;

                e.preventDefault();

                var offset = 100;
                var top = target.getBoundingClientRect().top + window.scrollY - offset;
                if (top < 0) top = 0;

                window.scrollTo({ top: top, behavior: 'smooth' });
                if (history.pushState) history.pushState(null, '', hash);
                else location.hash = hash;

                /* Immediate feedback: langsung tandai link yang diklik */
                navLinks.forEach(function (l) { l.classList.remove('active'); });
                link.classList.add('active');
            });
        });

        /* --- 3b. Kumpulkan section untuk auto-highlight --- */
        var sections = [];
        navLinks.forEach(function (link) {
            var href = link.getAttribute('href') || '';
            if (!isSamePage(href)) return;
            var hash = href.slice(href.indexOf('#'));
            var sec = document.querySelector(hash);
            if (sec) sections.push({ el: sec, link: link });
        });

        if (!sections.length) return;

        /* --- 3c. Update active berdasarkan posisi scroll --- */
        function updateActive() {
            var scrollPos = window.scrollY + 120;
            var current = sections[0];

            sections.forEach(function (s) {
                if (s.el.offsetTop <= scrollPos) current = s;
            });

            /* Jika sudah di dasar halaman, aktifkan section terakhir */
            var docH = document.documentElement.scrollHeight;
            var winH = window.innerHeight;
            if (window.scrollY + winH >= docH - 5) {
                current = sections[sections.length - 1];
            }

            navLinks.forEach(function (l) { l.classList.remove('active'); });
            if (current) current.link.classList.add('active');
        }

        window.addEventListener('scroll', updateActive, { passive: true });
        window.addEventListener('resize', updateActive, { passive: true });
        window.addEventListener('hashchange', updateActive);

        updateActive();
    }

    /* ✅ Tunggu DOM siap sebelum init */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBraveNavbar);
    } else {
        initBraveNavbar();
    }
})();
</script>
<?php endif; ?>