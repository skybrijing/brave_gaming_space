<?php
// Pastikan variabel ini di-set di halaman yang meng-include file ini
// Contoh: $activePage = 'dashboard';
$activePage = $activePage ?? '';
$bookingMenunggu = $bookingMenunggu ?? 0;
?>

<!-- Backdrop (Latar Gelap saat Sidebar terbuka di HP) -->
<div id="sidebar-backdrop" class="fixed inset-0 bg-black/60 z-40 hidden md:hidden transition-opacity backdrop-blur-sm"></div>

<!-- Sidebar Container -->
<aside id="sidebar" class="fixed top-0 left-0 z-50 w-64 h-screen bg-[#15181e] border-r border-[#303541] transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col shadow-2xl">
    
    <!-- Sidebar Header (Logo) -->
    <div class="h-16 flex items-center px-6 border-b border-[#303541]">
        <a href="../index.php" class="text-lg font-black text-white tracking-widest flex items-center gap-2">
            <span class="text-[#ff8a24]">BRAVE</span> ADMIN
        </a>
    </div>

    <!-- Menu Navigasi -->
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1.5">
        
        <!-- Dashboard -->
        <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-all <?= $activePage === 'dashboard' ? 'bg-[#ff8a24]/10 text-[#ff8a24] font-bold border-l-2 border-[#ff8a24]' : 'text-gray-400 hover:bg-[#252932] hover:text-white' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            Dashboard
        </a>

        <!-- Billing -->
        <a href="billing.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-all <?= $activePage === 'billing' ? 'bg-[#ff8a24]/10 text-[#ff8a24] font-bold border-l-2 border-[#ff8a24]' : 'text-gray-400 hover:bg-[#252932] hover:text-white' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            Billing
        </a>

        <!-- Booking VIP -->
        <a href="booking_vip.php" class="flex items-center justify-between px-3 py-2.5 rounded-lg transition-all <?= $activePage === 'booking' ? 'bg-[#ff8a24]/10 text-[#ff8a24] font-bold border-l-2 border-[#ff8a24]' : 'text-gray-400 hover:bg-[#252932] hover:text-white' ?>">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                Booking VIP
            </div>
            <?php if ($bookingMenunggu > 0): ?>
                <span class="bg-[#f0a52b] text-[#171717] text-[10px] px-2 py-0.5 rounded-full font-bold shadow-[0_0_10px_rgba(240,165,43,0.4)]"><?= $bookingMenunggu ?></span>
            <?php endif; ?>
        </a>

        <!-- Kelola Game -->
        <a href="kelola_game.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-all <?= $activePage === 'game' ? 'bg-[#ff8a24]/10 text-[#ff8a24] font-bold border-l-2 border-[#ff8a24]' : 'text-gray-400 hover:bg-[#252932] hover:text-white' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"></path></svg>
            Kelola Game
        </a>

        <div class="border-t border-[#303541] my-4"></div>

        <!-- Monitoring Publik -->
       
    </nav>

    <!-- Logout Area -->
    <div class="p-4 border-t border-[#303541]">
        <a href="logout.php" class="flex items-center justify-center gap-2 w-full px-3 py-2.5 rounded-lg text-red-400 bg-red-500/10 hover:bg-red-500/20 hover:text-red-300 transition-all font-semibold text-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </div>
</aside>

<!-- Script Toggle Sidebar Mobile -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnToggle = document.getElementById('btn-toggle-sidebar');
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');

        function toggleSidebar() {
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        if (btnToggle) btnToggle.addEventListener('click', toggleSidebar);
        if (backdrop) backdrop.addEventListener('click', toggleSidebar);
    });
</script>