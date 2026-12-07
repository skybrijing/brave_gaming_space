<?php
session_start();

require_once "auth.php";
require_once "../config/koneksi.php";

$total = $conn->query("SELECT COUNT(*) AS jumlah FROM perangkat")->fetch_assoc()['jumlah'];
$tersedia = $conn->query("SELECT COUNT(*) AS jumlah FROM perangkat WHERE status = 'Tersedia'")->fetch_assoc()['jumlah'];
$digunakan = $conn->query("SELECT COUNT(*) AS jumlah FROM perangkat WHERE status = 'Digunakan'")->fetch_assoc()['jumlah'];
$perawatan = $conn->query("SELECT COUNT(*) AS jumlah FROM perangkat WHERE status = 'Perawatan'")->fetch_assoc()['jumlah'];
$sesiAktif = $conn->query("SELECT COUNT(*) AS jumlah FROM billing_sesi WHERE status = 'Berjalan'")->fetch_assoc()['jumlah'];

$bookingMenunggu = 0;
$checkBookingTable = $conn->query("SHOW TABLES LIKE 'booking_vip'");
if ($checkBookingTable && $checkBookingTable->num_rows > 0) {
    $resB = $conn->query("SELECT COUNT(*) AS jumlah FROM booking_vip WHERE status = 'Menunggu'");
    if ($resB) {
        $bookingMenunggu = (int)$resB->fetch_assoc()['jumlah'];
    }
}

// ✅ VARIABEL UNTUK MENANDAI MENU AKTIF DI SIDEBAR
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Brave Gaming Space</title>
    
    <!-- ✅ TAMBAHKAN TAILWIND CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: { dark: '#14171d', surface: '#1a1a2e', accent: '#ff8a24' }
            }
          }
        }
      }
    </script>
</head>
<body class="bg-[#14171d] text-white font-sans antialiased min-h-screen">

    <!-- ✅ INCLUDE SIDEBAR DI SINI -->
    <?php include 'sidebar.php'; ?>

    <!-- Mobile Header (Hanya muncul di HP untuk tombol hamburger) -->
    <header class="md:hidden flex items-center justify-between bg-[#15181e] border-b border-[#303541] p-4 sticky top-0 z-30">
        <div class="text-lg font-black tracking-widest"><span class="text-[#ff8a24]">BRAVE</span> ADMIN</div>
        <button id="btn-toggle-sidebar" class="p-2 text-gray-400 hover:text-white bg-[#252932] rounded-lg focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
    </header>

    <!-- MAIN CONTENT WRAPPER (Geser ke kanan sejauh lebar sidebar di Desktop) -->
    <main class="md:ml-64 p-4 md:p-8 transition-all duration-300">
        
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-2xl md:text-3xl font-bold mb-2">Dashboard Admin</h1>
            <p class="text-gray-400 text-sm md:text-base">
                Selamat datang kembali, <strong class="text-[#ff8a24]"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></strong>.
            </p>
        </div>

        <!-- Statistik Cards Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6 mb-8">
            
            <!-- Total -->
            <div class="bg-[#1a1d25] border border-[#303541] p-5 rounded-xl">
                <h3 class="text-xs md:text-sm text-gray-400 mb-2 font-semibold uppercase tracking-wider">Total</h3>
                <p class="text-2xl md:text-4xl font-bold text-white"><?= $total ?></p>
            </div>

            <!-- Tersedia -->
            <div class="bg-[#0e1f15] border border-[#2c7a45] p-5 rounded-xl">
                <h3 class="text-xs md:text-sm text-[#4ade80] mb-2 font-semibold uppercase tracking-wider">Tersedia</h3>
                <p class="text-2xl md:text-4xl font-bold text-[#4ade80]"><?= $tersedia ?></p>
            </div>

            <!-- Digunakan -->
            <div class="bg-[#2b1216] border border-[#c93636] p-5 rounded-xl">
                <h3 class="text-xs md:text-sm text-[#ff9b9b] mb-2 font-semibold uppercase tracking-wider">Digunakan</h3>
                <p class="text-2xl md:text-4xl font-bold text-[#ff9b9b]"><?= $digunakan ?></p>
            </div>

            <!-- Perawatan -->
            <div class="bg-[#2b2414] border border-[#f0a52b] p-5 rounded-xl">
                <h3 class="text-xs md:text-sm text-[#ffce80] mb-2 font-semibold uppercase tracking-wider">Perawatan</h3>
                <p class="text-2xl md:text-4xl font-bold text-[#ffce80]"><?= $perawatan ?></p>
            </div>

            <!-- Sesi Billing (Lebar Penuh di HP) -->
            <div class="col-span-2 md:col-span-4 bg-[#191c23] border border-[#ff8a24] p-5 rounded-xl flex justify-between items-center">
                <div>
                    <h3 class="text-xs md:text-sm text-[#ff8a24] mb-1 font-semibold uppercase tracking-wider">Sesi Billing Berjalan</h3>
                    <p class="text-2xl md:text-3xl font-bold text-white"><?= $sesiAktif ?> <span class="text-sm text-gray-400 font-normal">Sesi aktif</span></p>
                </div>
                <svg class="w-12 h-12 text-[#ff8a24] opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <!-- Quick Actions -->
        <h2 class="text-lg font-bold mb-4">Aksi Cepat</h2>
        <div class="flex flex-col md:flex-row gap-3">
            <a href="billing.php" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-bold py-3 px-6 rounded-xl shadow-lg shadow-brand-accent/20 transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                Kelola Billing
            </a>
            
            <a href="booking_vip.php" class="inline-flex items-center justify-center gap-2 bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white font-semibold py-3 px-6 rounded-xl transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                Booking VIP 
                <?php if ($bookingMenunggu > 0): ?>
                    <span class="bg-[#c93636] text-white text-xs px-2 py-0.5 rounded-full ml-1"><?= $bookingMenunggu ?> Baru</span>
                <?php endif; ?>
            </a>

            <a href="kelola_game.php" class="inline-flex items-center justify-center gap-2 bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white font-semibold py-3 px-6 rounded-xl transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"></path></svg>
                Kelola Game
            </a>
        </div>

    </main>

</body>
</html>