<?php
require_once __DIR__ . "/config/koneksi.php";
require_once __DIR__ . "/config/pengaturan_vip.php";

$navActive = 'menu';
$navBase   = '';

siapkanTabelPengaturanVip($conn);
$pengaturanVip = getPengaturanVip($conn);
$vipAktif      = (int) $pengaturanVip['booking_vip_aktif'] === 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Menu Lengkap | Brave Gaming Space</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body { 
            background-color: #14171d; 
            color: #fff; 
            font-family: Arial, sans-serif; 
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            overflow: hidden; /* Kunci scroll agar efek buku maksimal */
        }
        
        /* Tombol Kembali (Fixed di atas) */
        .top-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 15px 20px;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(to bottom, rgba(20,23,29,0.9) 0%, rgba(20,23,29,0) 100%);
            pointer-events: none; /* Agar bisa klik area belakang */
        }
        .top-bar a, .top-bar .page-indicator {
            pointer-events: auto;
        }
        .back-btn { 
            display: inline-block; 
            padding: 10px 20px; 
            background: #ff8a24; 
            color: #000; 
            text-decoration: none; 
            font-weight: bold; 
            border-radius: 8px; 
            transition: 0.3s; 
            font-size: 14px;
        }
        .back-btn:hover { background: #ffab60; }
        
        .page-indicator {
            background: rgba(255,255,255,0.1);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            color: #b9bec9;
            backdrop-filter: blur(5px);
        }

        /* Container Buku */
        .book-container {
            width: 100%;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 2000px; /* Efek 3D */
            padding: 60px 10px 40px;
        }

        .book {
            position: relative;
            width: 100%;
            max-width: 450px; /* Lebar maksimal buku (portrait) */
            height: 100%;
            max-height: 640px;
            transform-style: preserve-3d;
            transition: transform 0.5s;
        }

        /* Setiap Halaman */
        .page {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #1a1a2e;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.7);
            overflow: hidden;
            transform-origin: left center; /* Poros lipatan di kiri */
            transition: transform 0.8s cubic-bezier(0.645, 0.045, 0.355, 1), opacity 0.5s ease;
            backface-visibility: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            border: 1px solid #303541;
        }

        .page img {
            width: 100%;
            height: 100%;
            object-fit: contain; /* Agar gambar utuh */
            user-select: none;
            -webkit-user-drag: none;
        }

        /* State: Halaman yang sedang aktif (depan) */
        .page.active {
            z-index: 10;
            transform: rotateY(0deg);
            opacity: 1;
        }

        /* State: Halaman yang sudah dibalik (ke kiri) */
        .page.flipped {
            transform: rotateY(-180deg);
            opacity: 0;
            z-index: 1;
            pointer-events: none;
        }

        /* State: Halaman yang belum dibuka (di belakang) */
        .page.hidden-page {
            transform: rotateY(0deg);
            opacity: 0;
            z-index: 0;
            pointer-events: none;
        }

        /* Tombol Navigasi Bawah */
        .nav-controls {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 15px;
            z-index: 100;
            background: rgba(26, 26, 46, 0.8);
            padding: 10px 20px;
            border-radius: 50px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .nav-btn {
            background: #ff8a24;
            color: #000;
            border: none;
            font-size: 18px;
            font-weight: bold;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            box-shadow: 0 4px 10px rgba(0,0,0,0.5);
        }
        .nav-btn:hover:not(:disabled) { background: #ffab60; transform: scale(1.05); }
        .nav-btn:active:not(:disabled) { transform: scale(0.95); }
        .nav-btn:disabled { opacity: 0.3; cursor: not-allowed; }

        /* Animasi halaman masuk */
        @keyframes pageIn {
            from { opacity: 0; transform: translateX(50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Responsif Mobile */
        @media (max-width: 500px) {
            .book { max-width: 100%; max-height: 100%; }
            .book-container { padding: 50px 5px 80px; }
            .page { border-radius: 0; border: none; }
            .page img { object-fit: contain; }
        }
    </style>
</head>
<body>

    <!-- Top Bar -->
    <div class="top-bar">
        <a href="index.php" class="back-btn">← Beranda</a>
        <div class="page-indicator" id="pageIndicator">1 / 4</div>
    </div>

    <!-- Container Buku -->
    <div class="book-container">
        <div class="book" id="book">
            <!-- Setiap div adalah satu halaman penuh -->
            <div class="page active" data-page="1">
                <img src="assets/menu/cover.webp" alt="Cover Menu">
            </div>
            <div class="page hidden-page" data-page="2">
                <img src="assets/menu/makanan1.webp" alt="Menu Makanan 1">
            </div>
            <div class="page hidden-page" data-page="3">
                <img src="assets/menu/makanan2.webp" alt="Menu Makanan 2">
            </div>
            <div class="page hidden-page" data-page="4">
                <img src="assets/menu/minuman.webp" alt="Menu Minuman">
            </div>
        </div>
    </div>

    <!-- Tombol Navigasi -->
    <div class="nav-controls">
        <button class="nav-btn" id="prevBtn" disabled>&#10094;</button>
        <button class="nav-btn" id="nextBtn">&#10095;</button>
    </div>

    <script>
        const pages = document.querySelectorAll('.page');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const indicator = document.getElementById('pageIndicator');
        const totalPages = pages.length;
        let currentPage = 1; // Mulai dari halaman 1

        // Fungsi untuk update tampilan
        function updateView() {
            pages.forEach((page, index) => {
                const pageNum = index + 1;
                
                // Reset class
                page.classList.remove('active', 'flipped', 'hidden-page');
                
                if (pageNum < currentPage) {
                    // Halaman yang sudah dilewati (dibalik ke kiri)
                    page.classList.add('flipped');
                } else if (pageNum === currentPage) {
                    // Halaman yang sedang aktif (tampil)
                    page.classList.add('active');
                } else {
                    // Halaman yang belum dibuka (tersembunyi)
                    page.classList.add('hidden-page');
                }
            });

            // Update tombol & indikator
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages;
            indicator.textContent = `${currentPage} / ${totalPages}`;
        }

        // Fungsi navigasi
        function goNext() {
            if (currentPage < totalPages) {
                currentPage++;
                updateView();
            }
        }

        function goPrev() {
            if (currentPage > 1) {
                currentPage--;
                updateView();
            }
        }

        // Event Listener Tombol
        nextBtn.addEventListener('click', goNext);
        prevBtn.addEventListener('click', goPrev);

        // Klik pada area buku untuk next (opsional, biar kayak buka buku beneran)
        document.getElementById('book').addEventListener('click', function(e) {
            // Jika klik di gambar, lanjut ke halaman berikutnya
            if (e.target.tagName === 'IMG') {
                if (currentPage < totalPages) {
                    goNext();
                }
            }
        });

        // Dukungan Swipe untuk Mobile
        let touchStartX = 0;
        let touchEndX = 0;

        document.getElementById('book').addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        document.getElementById('book').addEventListener('touchend', e => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });

        function handleSwipe() {
            const swipeThreshold = 50;
            if (touchEndX < touchStartX - swipeThreshold) {
                // Swipe kiri -> Next
                goNext();
            }
            if (touchEndX > touchStartX + swipeThreshold) {
                // Swipe kanan -> Prev
                goPrev();
            }
        }

        // Dukungan keyboard (kiri/kanan)
        document.addEventListener('keydown', e => {
            if (e.key === 'ArrowRight') goNext();
            if (e.key === 'ArrowLeft') goPrev();
        });

        // Inisialisasi
        updateView();
    </script>

</body>
</html>