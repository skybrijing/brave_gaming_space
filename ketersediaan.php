<?php
require_once __DIR__ . "/config/koneksi.php";
require_once __DIR__ . '/config/pengaturan_perawatan.php';


$infoPerawatan = getInfoPerawatanPelanggan($conn);

date_default_timezone_set('Asia/Jakarta');
$conn->query("SET time_zone = '+07:00'");

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

const JENIS_PERANGKAT = ['PC', 'PS4', 'VIP PS5'];

// Pastikan tabel billing_sesi punya kolom durasi_jam
$checkTabel = $conn->query("SHOW TABLES LIKE 'billing_sesi'");
if ($checkTabel && $checkTabel->num_rows > 0) {
    $checkDurasi = $conn->query("SHOW COLUMNS FROM billing_sesi LIKE 'durasi_jam'");
    if ($checkDurasi && $checkDurasi->num_rows === 0) {
        $conn->query("
            ALTER TABLE billing_sesi
            ADD COLUMN durasi_jam INT DEFAULT NULL AFTER tarif_per_jam
        ");
    }
}

// Ambil data perangkat + sesi aktif
$sql = "
    SELECT
        p.id, p.kode, p.nama, p.jenis, p.status,
        b.id AS sesi_id,
        b.waktu_mulai,
        b.durasi_jam
    FROM perangkat p
    LEFT JOIN billing_sesi b
        ON b.perangkat_id = p.id AND b.status = 'Berjalan'
    ORDER BY p.jenis, p.kode, p.id
";
$res = $conn->query($sql);
$perangkat = [];
if ($res) {
    while ($row = $res->fetch_assoc()) $perangkat[] = $row;
}

// Kelompokkan per jenis
$perJenis = [];
foreach (JENIS_PERANGKAT as $j) $perJenis[$j] = [];
foreach ($perangkat as $p) {
    if (!isset($perJenis[$p['jenis']])) $perJenis[$p['jenis']] = [];
    $perJenis[$p['jenis']][] = $p;
}

// Global summary
$total = ['total' => 0, 'tersedia' => 0, 'dipakai' => 0, 'perawatan' => 0];
foreach ($perangkat as $p) {
    $total['total']++;
    if (!empty($p['sesi_id'])) $total['dipakai']++;
    elseif ($p['status'] === 'Perawatan') $total['perawatan']++;
    elseif ($p['status'] === 'Tersedia') $total['tersedia']++;
    else $total['dipakai']++;
}

// Summary per jenis
$ringkasJenis = [];
foreach ($perJenis as $jenis => $list) {
    $r = ['total' => 0, 'tersedia' => 0, 'dipakai' => 0, 'perawatan' => 0];
    foreach ($list as $p) {
        $r['total']++;
        if (!empty($p['sesi_id'])) $r['dipakai']++;
        elseif ($p['status'] === 'Perawatan') $r['perawatan']++;
        elseif ($p['status'] === 'Tersedia') $r['tersedia']++;
        else $r['dipakai']++;
    }
    $ringkasJenis[$jenis] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ketersediaan Perangkat | Brave Gaming Space</title>
<link rel="stylesheet" href="style.css?v=20261016">

<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: { brand: { dark: '#111318', surface: '#1c2029', border: '#303541', accent: '#ff8a24' } },
        animation: { 'pulse-fast': 'pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite', 'blink-red': 'blink-red 1.4s ease-in-out infinite' },
        keyframes: { 'blink-red': { '0%, 100%': { opacity: '1' }, '50%': { opacity: '0.65' } } }
      }
    }
  }
</script>

<style>
body { font-family: Arial, sans-serif; overflow-x: hidden; }
a { color: inherit; text-decoration: none; }
.kt-live .dot { width: 8px; height: 8px; border-radius: 50%; background: #4ade80; }

/* Collapse */
.kt-section.is-collapsed .kt-section-body { display: none; }
.kt-section.is-collapsed .kt-chevron { transform: rotate(-90deg); }
.kt-section.is-collapsed .kt-section-head { border-bottom: none; margin-bottom: 0; padding-bottom: 1rem; }

/* Device Card */
.dev { transition: transform .2s, box-shadow .2s; }
.dev-tersedia { background: #0e1f15; border-color: #2c7a45; }
.dev-dipakai { background: #2b1216; border-color: #c93636; box-shadow: 0 0 0 1px #c93636 inset, 0 4px 24px rgba(201,54,54,.2); }
.dev-perawatan { background: #2b2414; border-color: #f0a52b; }

.dev-status .dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.dev-tersedia .dev-status { background: #16301f; color: #4ade80; }
.dev-dipakai .dev-status { background: #3a1d20; color: #ff9b9b; }
.dev-perawatan .dev-status { background: #3a2f1c; color: #ffce80; }

.dev-tersedia .dev-time, .dev-perawatan .dev-time { display: none; }
.dev-time-value.stopwatch { text-shadow: 0 0 12px rgba(255,138,36,.4); }
.dev-time-value.overtime { color: #ff4545 !important; text-shadow: 0 0 14px rgba(255,69,69,.6) !important; }
.dev-tersedia .dev-msg { color: #7ed4a0; }
.dev-perawatan .dev-msg { color: #ffce80; font-style: normal; }

.kt-title-icon[data-jenis="PC"] { background: #2563eb; }
.kt-title-icon[data-jenis="PS4"] { background: #16834a; }
.kt-title-icon[data-jenis="VIP PS5"] { background: #a855f7; }
</style>
</head>
<body class="bg-[#111318] text-[#f4f4f5] leading-relaxed">

<?php
$navActive = 'ketersediaan';
$navBase   = '';
include __DIR__ . '/navbar.php';
?>



<main class="max-w-[1400px] mx-auto px-3 sm:px-6 lg:px-8 py-6 md:py-12">

    <!-- HERO SECTION -->
    <section class="bg-gradient-to-br from-[#1a1a2e] to-[#232640] border border-[#303541] rounded-2xl p-5 md:p-8 mb-6 md:mb-8 flex flex-col md:flex-row justify-between items-center gap-4 md:gap-6 text-center md:text-left">
        <div>
            <h1 class="text-xl md:text-3xl font-bold mb-1 md:mb-2">Ketersediaan Perangkat</h1>
            <p class="text-[#b9bec9] text-xs md:text-base">Status real-time · Update otomatis tiap 30 detik</p>
        </div>
        <span class="kt-live inline-flex items-center gap-2 px-4 py-1.5 md:py-2 rounded-full bg-[#0e1f15] border border-[#2c7a45] text-xs md:text-sm text-[#4ade80] font-bold w-full md:w-auto justify-center shadow-[0_0_15px_rgba(74,222,128,0.2)]">
            <span class="dot animate-pulse-fast"></span> LIVE
        </span>
    </section>

    <!-- SUMMARY CARDS -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-8">
        <div class="bg-[#1c2029] border border-[#303541] rounded-xl p-3 md:p-6 text-center">
            <strong class="block text-xl md:text-4xl text-gray-200 mb-0.5 md:mb-1"><?= (int)$total['total'] ?></strong>
            <span class="text-[9px] md:text-xs text-[#b9bec9] uppercase tracking-wider font-semibold">Total Unit</span>
        </div>
        <div class="bg-[#1c2029] border border-[#303541] rounded-xl p-3 md:p-6 text-center">
            <strong class="block text-xl md:text-4xl text-[#4ade80] mb-0.5 md:mb-1"><?= (int)$total['tersedia'] ?></strong>
            <span class="text-[9px] md:text-xs text-[#b9bec9] uppercase tracking-wider font-semibold">Tersedia</span>
        </div>
        <div class="bg-[#1c2029] border border-[#303541] rounded-xl p-3 md:p-6 text-center">
            <strong class="block text-xl md:text-4xl text-[#ff8a24] mb-0.5 md:mb-1"><?= (int)$total['dipakai'] ?></strong>
            <span class="text-[9px] md:text-xs text-[#b9bec9] uppercase tracking-wider font-semibold">Digunakan</span>
        </div>
        <div class="bg-[#1c2029] border border-[#303541] rounded-xl p-3 md:p-6 text-center">
            <strong class="block text-xl md:text-4xl text-[#f0a52b] mb-0.5 md:mb-1"><?= (int)$total['perawatan'] ?></strong>
            <span class="text-[9px] md:text-xs text-[#b9bec9] uppercase tracking-wider font-semibold">Perawatan</span>
        </div>
    </div>

    <!-- DEVICE SECTIONS -->
    <?php foreach ($perJenis as $jenis => $list):
        $r = $ringkasJenis[$jenis];
        $isPC = ($jenis === 'PC');
        
        // ✅ TENTUKAN JUMLAH KOLOM: PC & PS4 = 5, VIP PS5 = 3
        $gridCols = ($jenis === 'PC' || $jenis === 'PS4') ? 'grid-cols-5' : 'grid-cols-3';
    ?>
    <section class="kt-section bg-[#1a1d25] border border-[#303541] rounded-2xl mb-6 overflow-hidden shadow-lg">
        
        <!-- HEADER (Clickable) -->
        <div class="kt-section-head flex flex-col md:flex-row justify-between items-start md:items-center p-4 md:p-6 cursor-pointer select-none border-b-2 border-[#252932] hover:bg-[#252932]/30 transition-colors gap-3 md:gap-4">
            <h2 class="flex items-center justify-between w-full md:w-auto m-0 text-base md:text-xl font-bold">
                <div class="flex items-center gap-2 md:gap-3">
                    <span class="kt-title-icon inline-flex items-center justify-center w-8 h-8 md:w-10 md:h-10 rounded-lg text-white text-xs md:text-sm font-bold shadow-md" data-jenis="<?= h($jenis) ?>">
                        <?= h(strtoupper(substr($jenis, 0, 2))) ?>
                    </span>
                    <?= h($jenis) ?>
                </div>
                <svg class="kt-chevron w-5 h-5 md:hidden text-gray-400 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </h2>
            <div class="flex flex-wrap items-center gap-1.5 md:gap-2 w-full md:w-auto">
                <span class="text-[10px] md:text-xs px-2 md:px-3 py-1 rounded-full bg-[#252932] text-[#b9bec9] font-semibold">Total: <?= (int)$r['total'] ?></span>
                <span class="text-[10px] md:text-xs px-2 md:px-3 py-1 rounded-full bg-[#16301f] text-[#4ade80] border border-[#2c7a45] font-semibold">Tersedia: <?= (int)$r['tersedia'] ?></span>
                <span class="text-[10px] md:text-xs px-2 md:px-3 py-1 rounded-full bg-[#3a1d20] text-[#ff9b9b] border border-[#7a2c33] font-semibold">Digunakan: <?= (int)$r['dipakai'] ?></span>
                <?php if ($r['perawatan'] > 0): ?>
                    <span class="text-[10px] md:text-xs px-2 md:px-3 py-1 rounded-full bg-[#3a2f1c] text-[#ffce80] border border-[#7a5f2c] font-semibold">Rusak: <?= (int)$r['perawatan'] ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- BODY (Grid System) -->
        <div class="kt-section-body p-2 md:p-6 bg-[#151820]/50">
            <?php if (empty($list)): ?>
                <div class="text-center p-6 text-[#8892a4] italic text-sm bg-[#151820] rounded-xl border border-dashed border-[#303541]">Belum ada perangkat <?= h($jenis) ?>.</div>
            <?php else: ?>
                <!-- ✅ MENGGUNAKAN KOLOM DINAMIS (5 ATAU 3) -->
                <div class="grid <?= $gridCols ?> gap-1.5 md:gap-4">
                <?php foreach ($list as $p):
                    $aktif = !empty($p['sesi_id']);
                    if ($aktif) {
                        $kelas = 'dev-dipakai';
                        $label = 'Digunakan';
                    } elseif ($p['status'] === 'Perawatan') {
                        $kelas = 'dev-perawatan';
                        $label = 'Perawatan';
                    } elseif ($p['status'] === 'Tersedia') {
                        $kelas = 'dev-tersedia';
                        $label = 'Tersedia';
                    } else {
                        $kelas = 'dev-dipakai';
                        $label = $p['status'];
                    }

                    $durasi = (int)($p['durasi_jam'] ?? 0);
                    $mulaiTs = $aktif ? strtotime($p['waktu_mulai']) : 0;
                    $selesaiTs = ($aktif && $durasi > 0) ? $mulaiTs + ($durasi * 3600) : 0;
                ?>
                    <!-- Card Device: Dibuat sangat compact di HP untuk menyesuaikan 5 kolom -->
                    <article class="dev <?= $kelas ?> rounded md:rounded-xl p-1.5 md:p-4 border md:border-2 flex flex-col hover:-translate-y-1"
                        <?php if ($aktif): ?>
                            data-start="<?= h($p['waktu_mulai']) ?>"
                            data-durasi="<?= $durasi ?>"
                            data-pc="<?= $isPC ? '1' : '0' ?>"
                        <?php endif; ?>>

                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-0.5 md:gap-2 mb-1 md:mb-3 min-w-0">
                            <h3 class="text-[9px] md:text-base font-bold text-[#f4f4f5] m-0 truncate w-full"><?= h($p['nama'] ?: $p['kode']) ?></h3>
                            <span class="text-[7px] md:text-xs px-1 md:px-2 py-0.5 rounded bg-white/10 text-[#b9bec9] font-mono shrink-0"><?= h($p['kode']) ?></span>
                        </div>

                        <span class="dev-status inline-flex items-center gap-1 text-[7px] md:text-xs px-1 md:px-2.5 py-0.5 md:py-1 rounded md:rounded-full font-bold self-start mb-1 md:mb-2 truncate max-w-full">
                            <span class="dot hidden md:inline-block"></span><?= h($label) ?>
                        </span>

                        <?php if ($aktif): ?>
                            <div class="mt-1 md:mt-3 p-1 md:p-4 rounded bg-black/30 text-center mt-auto">
                                <div class="text-[6px] md:text-xs text-[#b9bec9] uppercase tracking-wider mb-0.5 md:mb-1 font-semibold truncate">
                                    <?= $durasi > 0
                                        ? ($isPC ? 'Sisa' : 'Waktu')
                                        : ($isPC ? 'Main' : 'Stopwatch') ?>
                                </div>
                                <!-- Timer: font disesuaikan agar muat di 5 kolom -->
                                <div class="elapsed text-[9px] md:text-2xl font-bold text-white font-mono tabular-nums leading-tight <?= $isPC ? 'dev-time-value-pc' : 'dev-time-value-stopwatch' ?>">
                                    --:--
                                </div>
                                <!-- Info Mulai/Selesai disembunyikan di mobile agar tidak sesak -->
                                <div class="hidden md:block text-[11px] md:text-xs text-[#8892a4] mt-2">
                                    Mulai: <strong class="text-[#c4cbd8]"><?= date('H:i', $mulaiTs) ?></strong>
                                    <?php if ($selesaiTs > 0): ?>
                                        <br>Selesai: <strong class="text-[#c4cbd8]"><?= date('H:i', $selesaiTs) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php elseif ($p['status'] === 'Tersedia'): ?>
                            <div class="dev-msg text-[7px] md:text-sm text-center italic mt-auto pt-1 md:pt-2 truncate">✓ Siap</div>
                        <?php elseif ($p['status'] === 'Perawatan'): ?>
                            <div class="dev-msg text-[7px] md:text-sm text-center mt-auto pt-1 md:pt-2 truncate">🔧 Maintenance</div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endforeach; ?>

    <!-- FOOTER NOTE -->
    <div class="text-center text-[#8892a4] text-[10px] md:text-sm mt-8 leading-relaxed bg-[#1a1d25] p-4 md:p-6 rounded-xl border border-[#303541]">
        <p class="mb-1 md:mb-2"><strong class="text-white">PC</strong>: menampilkan sisa waktu.</p>
        <p class="mb-1 md:mb-2"><strong class="text-white">PS4 / PS5</strong>: menampilkan countdown <code class="bg-black/30 px-1 py-0.5 rounded text-[#ff8a24]">HH:MM:SS</code>.</p>
        <p class="mb-1 md:mb-2">Waktu habis = <span class="text-red-500 font-bold animate-pulse-fast">merah berkedip</span>.</p>
    </div>

</main>

<script>
/* ===== DROPDOWN KATEGORI & LOCALSTORAGE ===== */
(function () {
    var headers = document.querySelectorAll('.kt-section-head');

    headers.forEach(function (header) {
        var section = header.closest('.kt-section');
        var icon = header.querySelector('.kt-title-icon');
        if (!icon) return;

        var jenis = icon.getAttribute('data-jenis');
        var storageKey = 'kt_collapse_' + jenis.replace(/\s+/g, '_');

        var isCollapsed = localStorage.getItem(storageKey) === 'true';
        if (isCollapsed) {
            section.classList.add('is-collapsed');
        }

        header.addEventListener('click', function () {
            section.classList.toggle('is-collapsed');
            var nowCollapsed = section.classList.contains('is-collapsed');
            localStorage.setItem(storageKey, nowCollapsed);
        });
    });
})();

/* ===== STOPWATCH & COUNTDOWN ===== */
(function () {
    function pad(n) { return String(n).padStart(2, '0'); }

    function updateStopwatch() {
        var now = Date.now();
        // Deteksi apakah layar HP (di bawah 768px)
        var isMobile = window.innerWidth < 768; 

        document.querySelectorAll('[data-start]').forEach(function (el) {
            var startStr = el.dataset.start;
            if (!startStr) return;

            var durasi = parseInt(el.dataset.durasi || '0', 10);
            var isPC   = el.dataset.pc === '1';

            var start = new Date(startStr.replace(' ', 'T') + '+07:00').getTime();
            var elapsed = Math.max(0, Math.floor((now - start) / 1000));

            var target = el.querySelector('.elapsed');
            if (!target) return;

            if (durasi > 0) {
                var totalSec = durasi * 3600;
                var remaining = totalSec - elapsed;
                var absSec = Math.abs(remaining);
                var h = Math.floor(absSec / 3600);
                var m = Math.floor((absSec % 3600) / 60);
                var s = absSec % 60;

                if (remaining < 0) {
                    target.classList.add('overtime');
                } else {
                    target.classList.remove('overtime');
                }

                if (isPC) {
                    // ✅ Singkat teks jika di HP agar tidak merusak layout 5 kolom
                    if (isMobile) {
                        target.textContent = (remaining >= 0 ? '' : '-') + h + 'j ' + m + 'm';
                    } else {
                        target.textContent = (remaining >= 0 ? 'Sisa ' : 'Lebih ') + h + ' jam ' + m + ' menit';
                    }
                } else {
                    var sign = remaining >= 0 ? '' : '-';
                    target.textContent = sign + pad(h) + ':' + pad(m) + ':' + pad(s);
                }
            } else {
                var h2 = Math.floor(elapsed / 3600);
                var m2 = Math.floor((elapsed % 3600) / 60);
                var s2 = elapsed % 60;

                if (isPC) {
                    if (isMobile) {
                        target.textContent = h2 + 'j ' + m2 + 'm';
                    } else {
                        target.textContent = h2 + ' jam ' + m2 + ' menit';
                    }
                } else {
                    target.textContent = pad(h2) + ':' + pad(m2) + ':' + pad(s2);
                }
            }
        });
    }

    updateStopwatch();
    setInterval(updateStopwatch, 1000);

    setTimeout(function () { location.reload(); }, 30000);
})();
</script>
</body>
</html>