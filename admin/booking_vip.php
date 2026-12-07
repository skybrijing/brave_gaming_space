<?php
    session_start();

    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/../config/koneksi.php';
    require_once __DIR__ . '/harga.php';   // rupiah(), hitungBiayaSesi()
    require_once __DIR__ . '/../config/pengaturan_vip.php';

    date_default_timezone_set('Asia/Jakarta');

    const MAKS_DURASI = 12;
    const RENTANG_HARI = 7;

    // ===================== SCHEMA =====================
    $conn->query("
        CREATE TABLE IF NOT EXISTS booking_vip (
            id INT AUTO_INCREMENT PRIMARY KEY,
            perangkat_id INT NOT NULL,
            nama_pelanggan VARCHAR(100) NOT NULL,
            no_hp VARCHAR(20) NOT NULL,
            waktu_mulai DATETIME NOT NULL,
            waktu_selesai DATETIME NOT NULL,
            durasi_jam INT NOT NULL,
            estimasi_biaya DECIMAL(12,2) NOT NULL DEFAULT 0,
            catatan VARCHAR(255) DEFAULT NULL,
            status ENUM('Menunggu','Dipesan','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (perangkat_id),
            INDEX (waktu_mulai),
            INDEX (status)
        ) ENGINE=InnoDB
    ");

    $colCheck = $conn->query("SHOW COLUMNS FROM booking_vip LIKE 'status'");
    if ($colCheck && $col = $colCheck->fetch_assoc()) {
        if (stripos($col['Type'], "'Menunggu'") === false) {
            $conn->query("
                ALTER TABLE booking_vip
                MODIFY COLUMN status ENUM('Menunggu','Dipesan','Selesai','Dibatalkan')
                NOT NULL DEFAULT 'Dipesan'
            ");
        }
    }

    // ===== PENGATURAN GLOBAL BOOKING VIP =====
    siapkanTabelPengaturanVip($conn);
    $pengaturanVip = getPengaturanVip($conn);
    $vipAktif      = (int) $pengaturanVip['booking_vip_aktif'] === 1;

    function h($v) {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }

    $NAMA_HARI  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $NAMA_BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function tglIndo($ymd) {
        global $NAMA_HARI, $NAMA_BULAN;
        $t = strtotime($ymd);
        return $NAMA_HARI[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . $NAMA_BULAN[(int)date('n', $t)];
    }

    function linkWA($hp) {
        $n = preg_replace('/\D/', '', $hp);
        if (strpos($n, '0') === 0) $n = '62' . substr($n, 1);
        return 'https://wa.me/' . $n;
    }

    function daftarVIP($conn) {
        $res = $conn->query("SELECT id, kode, nama, jenis, status FROM perangkat ORDER BY kode, id");
        $vip = [];
        while ($r = $res->fetch_assoc()) {
            if (preg_match('/VIP/i', $r['jenis'] . ' ' . $r['nama'])) {
                $vip[(int)$r['id']] = $r;
            }
        }
        return $vip;
    }

    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    $pesan = $_SESSION['flash_pesan'] ?? '';
    $error = $_SESSION['flash_error'] ?? '';
    unset($_SESSION['flash_pesan'], $_SESSION['flash_error']);

    $hariList = [];
    for ($i = 0; $i < RENTANG_HARI; $i++) {
        $hariList[] = date('Y-m-d', strtotime("today +$i day"));
    }

    $vipList = daftarVIP($conn);
    $kapasitasTotal = count($vipList);

    // ===================== PROSES POST =====================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
                throw new Exception('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
            }

            $aksi = $_POST['aksi'] ?? '';

            // ===== TOGGLE AKTIF / NONAKTIF BOOKING VIP =====
            if ($aksi === 'toggle_vip') {
                $aktifBaru = ($_POST['aktif'] ?? '0') === '1';
                $pesanBaru = trim($_POST['pesan_nonaktif'] ?? '');
                if ($pesanBaru === '') $pesanBaru = null;
                if ($pesanBaru !== null && mb_strlen($pesanBaru) > 255) {
                    throw new Exception('Pesan maksimal 255 karakter.');
                }
                setBookingVipAktif($conn, $aktifBaru, $pesanBaru);
                $_SESSION['flash_pesan'] = $aktifBaru
                    ? 'Booking VIP berhasil diaktifkan kembali.'
                    : 'Booking VIP berhasil dinonaktifkan. Pelanggan tidak dapat memesan VIP.';
            }

            elseif ($aksi === 'tambah') {
                $perangkatId = filter_input(INPUT_POST, 'perangkat_id', FILTER_VALIDATE_INT);
                $nama    = trim($_POST['nama_pelanggan'] ?? '');
                $hp      = trim($_POST['no_hp'] ?? '');
                $tanggal = $_POST['tanggal'] ?? '';
                $jam     = filter_input(INPUT_POST, 'jam', FILTER_VALIDATE_INT);
                $durasi  = filter_input(INPUT_POST, 'durasi', FILTER_VALIDATE_INT);
                $catatan = trim($_POST['catatan'] ?? '');

                if (!$perangkatId || !isset($vipList[$perangkatId])) throw new Exception('Silakan pilih Ruangan VIP terlebih dahulu.');
                if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) throw new Exception('Nama pelanggan 2–100 karakter.');
                if (!preg_match('/^[0-9+\-\s]{8,20}$/', $hp)) throw new Exception('Nomor HP tidak valid.');
                if (!in_array($tanggal, $hariList, true)) throw new Exception('Booking hanya untuk ' . RENTANG_HARI . ' hari ke depan.');
                if ($jam === false || $jam === null || $jam < 0 || $jam > 23) throw new Exception('Jam mulai tidak valid.');
                if (!$durasi || $durasi < 1 || $durasi > MAKS_DURASI) throw new Exception('Durasi 1–' . MAKS_DURASI . ' jam.');

                $tsMulai   = strtotime($tanggal . ' ' . sprintf('%02d:00:00', $jam));
                $tsSelesai = $tsMulai + ($durasi * 3600);

                if ($tsMulai < time()) throw new Exception('Jam mulai sudah lewat. Pilih jam berikutnya.');
                if ($tsSelesai > strtotime('today +' . (RENTANG_HARI + 1) . ' day')) throw new Exception('Melewati batas hari.');

                $mulai   = date('Y-m-d H:i:s', $tsMulai);
                $selesai = date('Y-m-d H:i:s', $tsSelesai);

                $conn->begin_transaction();
                $stmt = $conn->prepare("SELECT id FROM perangkat WHERE id = ? FOR UPDATE");
                $stmt->bind_param('i', $perangkatId);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare(
                    "SELECT id FROM booking_vip
                    WHERE perangkat_id = ? AND status IN ('Menunggu','Dipesan')
                    AND waktu_mulai < ? AND waktu_selesai > ? LIMIT 1"
                );
                $stmt->bind_param('iss', $perangkatId, $selesai, $mulai);
                $stmt->execute();
                $bentrok = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($bentrok) throw new Exception('Jadwal bentrok dengan booking lain di ruangan ini.');

                $estimasi  = hitungBiayaSesi('PS5', $mulai, $selesai, 0);
                $catatanDb = $catatan === '' ? null : $catatan;

                $stmt = $conn->prepare(
                    "INSERT INTO booking_vip (perangkat_id, nama_pelanggan, no_hp, waktu_mulai, waktu_selesai, durasi_jam, estimasi_biaya, catatan, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Dipesan')"
                );
                $stmt->bind_param('issssids', $perangkatId, $nama, $hp, $mulai, $selesai, $durasi, $estimasi, $catatanDb);
                $stmt->execute();
                $idBaru = $stmt->insert_id;
                $stmt->close();
                $conn->commit();
                $_SESSION['flash_pesan'] = 'Booking BVIP-' . $idBaru . ' berhasil ditambahkan.';

            } elseif ($aksi === 'konfirmasi') {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                $perangkatIdBaru = filter_input(INPUT_POST, 'perangkat_id', FILTER_VALIDATE_INT);

                if (!$id || !$perangkatIdBaru || !isset($vipList[$perangkatIdBaru])) {
                    throw new Exception('Data konfirmasi tidak lengkap atau ruangan tidak valid.');
                }

                $stmt = $conn->prepare("SELECT waktu_mulai, waktu_selesai FROM booking_vip WHERE id = ? AND status = 'Menunggu'");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $b_data = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$b_data) throw new Exception('Booking tidak ditemukan atau sudah dikonfirmasi sebelumnya.');

                $stmt = $conn->prepare(
                    "SELECT id FROM booking_vip
                    WHERE perangkat_id = ? AND status IN ('Menunggu','Dipesan')
                    AND id != ?
                    AND waktu_mulai < ? AND waktu_selesai > ? LIMIT 1"
                );
                $stmt->bind_param('iiss', $perangkatIdBaru, $id, $b_data['waktu_selesai'], $b_data['waktu_mulai']);
                $stmt->execute();
                $bentrok = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($bentrok) throw new Exception('Gagal Konfirmasi: Ruangan yang Anda pilih sudah terisi pada jam tersebut.');

                $sql = "UPDATE booking_vip SET status = 'Dipesan', perangkat_id = ? WHERE id = ? AND status = 'Menunggu'";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('ii', $perangkatIdBaru, $id);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) throw new Exception('Status gagal diubah.');
                $stmt->close();

                $namaRuang = $vipList[$perangkatIdBaru]['nama'] ?: $vipList[$perangkatIdBaru]['kode'];
                $_SESSION['flash_pesan'] = 'Dikonfirmasi untuk ruangan ' . h($namaRuang) . '.';

            } elseif (in_array($aksi, ['selesai', 'batal'], true)) {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                if (!$id) throw new Exception('Permintaan tidak valid.');

                if ($aksi === 'selesai') {
                    $sql = "UPDATE booking_vip SET status = 'Selesai' WHERE id = ? AND status IN ('Menunggu','Dipesan')";
                } else {
                    $sql = "UPDATE booking_vip SET status = 'Dibatalkan' WHERE id = ? AND status IN ('Menunggu','Dipesan')";
                }

                $stmt = $conn->prepare($sql);
                $stmt->bind_param('i', $id);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) throw new Exception('Status gagal diubah (sudah berubah).');
                $stmt->close();

                $_SESSION['flash_pesan'] = ($aksi === 'selesai') ? 'Selesai.' : 'Dibatalkan.';
            }
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $_) {}
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    // ===================== AMBIL DATA & FILTER =====================
    $awalRentang  = date('Y-m-d 00:00:00');
    $akhirRentang = date('Y-m-d 00:00:00', strtotime('today +' . RENTANG_HARI . ' day'));

    $filterRuang = filter_input(INPUT_GET, 'filter_ruang', FILTER_VALIDATE_INT);
    if ($filterRuang && isset($vipList[$filterRuang])) {
        $stmt = $conn->prepare(
            "SELECT b.*, p.kode, p.nama FROM booking_vip b
            JOIN perangkat p ON p.id = b.perangkat_id
            WHERE b.waktu_selesai > ? AND b.waktu_mulai < ? AND b.perangkat_id = ?
            ORDER BY b.waktu_mulai, b.id"
        );
        $stmt->bind_param('ssi', $awalRentang, $akhirRentang, $filterRuang);
    } else {
        $stmt = $conn->prepare(
            "SELECT b.*, p.kode, p.nama FROM booking_vip b
            JOIN perangkat p ON p.id = b.perangkat_id
            WHERE b.waktu_selesai > ? AND b.waktu_mulai < ?
            ORDER BY b.waktu_mulai, b.id"
        );
        $stmt->bind_param('ss', $awalRentang, $akhirRentang);
    }

    $stmt->execute();
    $bookingRes = $stmt->get_result();

    $perHari = array_fill_keys($hariList, []);
    $terisiPerRuang = [];

    $totalMenunggu = 0;
    $totalDipesan  = 0;

    while ($b = $bookingRes->fetch_assoc()) {
        $kunci = max(date('Y-m-d', strtotime($b['waktu_mulai'])), $hariList[0]);
        if (isset($perHari[$kunci])) {
            $perHari[$kunci][] = $b;
        }
        if ($b['status'] === 'Menunggu') $totalMenunggu++;
        if ($b['status'] === 'Dipesan')  $totalDipesan++;

        if (in_array($b['status'], ['Menunggu', 'Dipesan'], true)) {
            $tsA = strtotime($b['waktu_mulai']);
            $tsB = strtotime($b['waktu_selesai']);
            $rId = (int)$b['perangkat_id'];
            for ($t = $tsA; $t < $tsB; $t += 3600) {
                $k = date('Y-m-d H', $t);
                $terisiPerRuang[$rId][$k] = true;
            }
        }
    }
    $stmt->close();
    $sekarang = time();

    $activePage = 'booking';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking VIP | Brave Gaming Space</title>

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
    
    <?php include 'sidebar.php'; ?>

    <header class="md:hidden flex items-center justify-between bg-[#15181e] border-b border-[#303541] p-4 sticky top-0 z-30">
        <div class="text-lg font-black tracking-widest"><span class="text-[#ff8a24]">BRAVE</span> ADMIN</div>
        <button id="btn-toggle-sidebar" class="p-2 text-gray-400 hover:text-white bg-[#252932] rounded-lg focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
    </header>

    <main class="md:ml-64 p-4 md:p-8 transition-all duration-300">

        <!-- Page Header -->
        <div class="mb-6 md:mb-8">
            <h1 class="text-2xl md:text-3xl font-bold mb-2">Booking Ruang VIP</h1>
            <p class="text-gray-400 text-sm md:text-base">
                Jadwal <?= RENTANG_HARI ?> hari ke depan ·
                <strong class="text-[#ff8a24]"><?= (int)$totalMenunggu ?> menunggu</strong> ·
                <strong class="text-[#4ade80]"><?= (int)$totalDipesan ?> dikonfirmasi</strong>
            </p>
        </div>

        <!-- ✅ PANEL TOGGLE STATUS BOOKING VIP -->
        <div class="bg-[#1a1d25] border border-[#303541] rounded-xl p-5 mb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="mt-1 w-3 h-3 rounded-full <?= $vipAktif ? 'bg-[#4ade80]' : 'bg-[#c93636]' ?>"></span>
                    <div>
                        <h3 class="font-bold text-base">
                            Status Booking VIP:
                            <span class="<?= $vipAktif ? 'text-[#4ade80]' : 'text-[#ff9b9b]' ?>">
                                <?= $vipAktif ? 'AKTIF' : 'NONAKTIF' ?>
                            </span>
                        </h3>
                        <p class="text-xs text-gray-400 mt-1">
                            <?= $vipAktif
                                ? 'Pelanggan dapat memesan VIP dari halaman booking publik.'
                                : 'Pelanggan TIDAK dapat memesan VIP. Peringatan ditampilkan di halaman publik.' ?>
                        </p>
                    </div>
                </div>
                <form method="post" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="aksi" value="toggle_vip">
                    <input type="hidden" name="aktif" value="<?= $vipAktif ? '0' : '1' ?>">
                    <?php if ($vipAktif): ?>
                        <input type="text" name="pesan_nonaktif" maxlength="255"
                               value="<?= h($pengaturanVip['pesan_nonaktif'] ?? '') ?>"
                               placeholder="Pesan untuk pelanggan (opsional, mis. 'Sedang maintenance')"
                               class="bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24] min-w-[240px]">
                        <button type="submit"
                                class="bg-[#c93636] hover:bg-[#a02828] text-white text-sm font-bold px-4 py-2 rounded-lg whitespace-nowrap transition-colors">
                            Nonaktifkan
                        </button>
                    <?php else: ?>
                        <button type="submit"
                                class="bg-[#4ade80] hover:bg-[#22c55e] text-black text-sm font-bold px-4 py-2 rounded-lg whitespace-nowrap transition-colors">
                            ✓ Aktifkan Kembali
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if ($pesan): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#0e1f15] border border-[#2c7a45] text-[#4ade80] text-sm"><?= h($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if (!$vipAktif): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm">
                ⚠️ <strong>Booking VIP sedang NONAKTIF.</strong>
                Pelanggan tidak dapat memesan VIP dari halaman publik.
                <?php if (!empty($pengaturanVip['pesan_nonaktif'])): ?>
                    <br><em>Pesan ke pelanggan: "<?= h($pengaturanVip['pesan_nonaktif']) ?>"</em>
                <?php endif; ?>
                <br><span class="text-xs text-[#ffce80]">Admin masih bisa menambah booking manual di bawah.</span>
            </div>
        <?php endif; ?>

        <?php if ($totalMenunggu > 0): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#2b2414] border border-[#f0a52b] text-[#ffce80] text-sm">
                ⚠️ Ada <strong><?= $totalMenunggu ?></strong> booking berstatus <strong>Menunggu</strong> konfirmasi.
            </div>
        <?php endif; ?>

        <?php if ($kapasitasTotal === 0): ?>
            <div class="p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm">Belum ada perangkat VIP terdaftar di sistem.</div>
        <?php else: ?>

        <!-- Form Booking -->
        <div class="bg-[#1a1d25] border border-[#303541] rounded-xl p-5 md:p-6 mb-8">
            <h2 class="text-base font-bold mb-4 text-white">Tambah Booking Baru</h2>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="tambah">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Ruang VIP</label>
                        <select name="perangkat_id" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            <option value="" disabled selected>-- Pilih Ruangan --</option>
                            <?php foreach ($vipList as $v): ?>
                                <option value="<?= (int)$v['id'] ?>"><?= h($v['nama'] ?: $v['kode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Nama Pelanggan</label>
                        <input name="nama_pelanggan" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">No. HP / WA</label>
                        <input name="no_hp" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Tanggal</label>
                        <select name="tanggal" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            <?php foreach ($hariList as $i => $tgl): ?>
                                <option value="<?= h($tgl) ?>"><?= h(tglIndo($tgl)) ?><?= $i === 0 ? ' (hari ini)' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Jam Mulai</label>
                        <select name="jam" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            <?php for ($j = 0; $j < 24; $j++): ?><option value="<?= $j ?>"><?= sprintf('%02d.00', $j) ?></option><?php endfor; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Durasi</label>
                        <select name="durasi" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            <?php for ($d = 1; $d <= MAKS_DURASI; $d++): ?><option value="<?= $d ?>"><?= $d ?> jam</option><?php endfor; ?>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Catatan (opsional)</label>
                        <input name="catatan" class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    </div>
                </div>
                <button type="submit" class="mt-5 inline-flex items-center gap-2 bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-bold py-3 px-6 rounded-xl shadow-lg shadow-brand-accent/20 transition-all">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Simpan Booking
                </button>
            </form>
        </div>

        <!-- Filter & Legend -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <h2 class="text-lg font-bold">Jadwal <?= RENTANG_HARI ?> Hari</h2>
            <form method="get" class="flex items-center gap-3">
                <select name="filter_ruang" onchange="this.form.submit()" class="bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    <option value="">-- Tampilkan Semua Ruangan --</option>
                    <?php foreach ($vipList as $v): ?>
                        <option value="<?= (int)$v['id'] ?>" <?= ($filterRuang == $v['id']) ? 'selected' : '' ?>>
                            Hanya <?= h($v['nama'] ?: $v['kode']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="flex flex-wrap gap-4 text-xs text-gray-400 mb-4">
            <span class="flex items-center gap-1.5"><i class="inline-block w-3.5 h-3.5 rounded-sm bg-[#0e1f15] border border-[#2c7a45]"></i>Waktu Kosong</span>
            <span class="flex items-center gap-1.5"><i class="inline-block w-3.5 h-3.5 rounded-sm bg-[#c93636]"></i>Sudah Dibooking</span>
        </div>

        <!-- Days Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
        <?php
        $roomsToRender = ($filterRuang && isset($vipList[$filterRuang]))
                        ? [$filterRuang => $vipList[$filterRuang]]
                        : $vipList;

        foreach ($hariList as $idx => $tgl):
            $daftar = $perHari[$tgl];
            $aktifHari = 0;
            foreach ($daftar as $x) {
                if (in_array($x['status'], ['Menunggu', 'Dipesan'], true)) $aktifHari++;
            }
            $isToday = ($idx === 0);
        ?>
            <section class="bg-[#1a1d25] border rounded-xl p-4 md:p-5 <?= $isToday ? 'border-[#ff8a24]' : 'border-[#303541]' ?>">
                <div class="flex justify-between items-center mb-3 gap-2">
                    <strong class="text-base"><?= h(tglIndo($tgl)) ?></strong>
                    <span class="text-[11px] px-2.5 py-1 rounded-full <?= $isToday ? 'bg-[#ff8a24] text-black font-bold' : 'bg-[#252932] text-gray-300' ?>">
                        <?= $aktifHari ?> booking
                    </span>
                </div>

                <?php foreach ($roomsToRender as $rId => $rData):
                    $namaRuang = h($rData['nama'] ?: $rData['kode']);
                ?>
                    <div class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1"><?= $namaRuang ?></div>
                    <div class="grid gap-0.5 mb-2" style="grid-template-columns: repeat(24, 1fr)">
                        <?php for ($j = 0; $j < 24; $j++):
                            $isBooked = !empty($terisiPerRuang[$rId][$tgl . ' ' . sprintf('%02d', $j)]);
                            $kelas = $isBooked
                                ? 'bg-[#c93636] border-[#c93636]'
                                : 'bg-[#0e1f15] border-[#2c7a45]';
                            if (strtotime($tgl . ' ' . sprintf('%02d:00:00', $j)) + 3600 <= $sekarang) {
                                $kelas .= ' opacity-40';
                            }
                            $judul = sprintf('%02d.00', $j) . ($isBooked ? ' · Terisi' : ' · Kosong');
                        ?>
                            <span class="h-4 rounded-sm border <?= $kelas ?>" title="<?= $namaRuang ?>: <?= h($judul) ?>"></span>
                        <?php endfor; ?>
                    </div>
                <?php endforeach; ?>
                <div class="flex justify-between text-[10px] text-gray-500 mb-3">
                    <span>00</span><span>06</span><span>12</span><span>18</span><span>24</span>
                </div>

                <?php if (!$daftar): ?>
                    <p class="text-sm text-gray-500 italic">Belum ada booking.</p>
                <?php endif; ?>

                <?php foreach ($daftar as $b):
                    if ($filterRuang && $b['perangkat_id'] != $filterRuang) continue;

                    $tsA = strtotime($b['waktu_mulai']);
                    $tsB = strtotime($b['waktu_selesai']);
                    $statusTampil = $b['status'];
                    if (in_array($b['status'], ['Menunggu', 'Dipesan'], true) && $tsB < $sekarang) {
                        $statusTampil = 'Terlewat';
                    }
                    $off = in_array($b['status'], ['Selesai', 'Dibatalkan'], true);

                    $badgeClasses = [
                        'Menunggu'   => 'bg-[#2b2414] text-[#ffce80] border border-[#f0a52b]',
                        'Dipesan'    => 'bg-[#0e1f15] text-[#4ade80] border border-[#2c7a45]',
                        'Selesai'    => 'bg-[#252932] text-gray-300 border border-[#303541]',
                        'Dibatalkan' => 'bg-[#2b1216] text-[#ff9b9b] border border-[#c93636]',
                        'Terlewat'   => 'bg-[#2a1530] text-[#e0aaff] border border-[#8b3a9c]',
                    ];
                    $badgeCls = $badgeClasses[$statusTampil] ?? 'bg-[#252932] text-gray-300 border border-[#303541]';
                ?>
                    <div class="mt-2.5 border border-[#303541] rounded-lg p-3 text-sm <?= $off ? 'opacity-50' : 'bg-[#14171d]' ?>">
                        <div class="flex justify-between items-center gap-2 mb-1">
                            <span class="font-bold text-[15px]">
                                <?= date('H.i', $tsA) ?>–<?= date('H.i', $tsB) ?>
                                <span class="font-mono text-[11px] bg-[#252932] text-[#ff8a24] px-1.5 py-0.5 rounded ml-1">BVIP-<?= (int)$b['id'] ?></span>
                            </span>
                            <span class="text-[11px] px-2.5 py-1 rounded-full font-semibold <?= $badgeCls ?>"><?= h($statusTampil) ?></span>
                        </div>
                        <div class="text-gray-300">
                            <strong class="text-white"><?= h($b['nama_pelanggan']) ?></strong> ·
                            <a href="<?= h(linkWA($b['no_hp'])) ?>" target="_blank" rel="noopener" class="text-[#4ade80] hover:underline"><?= h($b['no_hp']) ?></a>
                        </div>
                        <div class="text-gray-400 text-xs mt-1"><?= (int)$b['durasi_jam'] ?> jam · Estimasi <?= rupiah($b['estimasi_biaya']) ?></div>
                        <div class="text-xs font-bold text-[#ff8a24] mt-1">[ <?= h($b['nama'] ?: $b['kode']) ?> ]</div>

                        <?php if ($b['status'] === 'Menunggu'): ?>
                            <div class="mt-3 p-3 rounded-lg bg-[#2b2414]/40 border border-[#f0a52b]/40">
                                <form method="post" onsubmit="return confirm('Konfirmasi booking ini dengan ruangan terpilih?')">
                                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="konfirmasi">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">

                                    <label class="block text-[11px] font-semibold text-[#ffce80] uppercase tracking-wider mb-1.5">Tentukan / Ubah Ruangan VIP:</label>
                                    <div class="flex gap-1.5 items-stretch">
                                        <select name="perangkat_id" required class="flex-1 bg-[#0f1218] border border-[#d4af5c] rounded-md px-2 py-1.5 text-xs text-white focus:outline-none focus:border-[#ff8a24]">
                                            <?php foreach ($vipList as $v): ?>
                                                <option value="<?= (int)$v['id'] ?>" <?= $v['id'] == $b['perangkat_id'] ? 'selected' : '' ?>>
                                                    <?= h($v['nama'] ?: $v['kode']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="bg-[#ff8a24] hover:bg-[#f97316] text-black text-xs font-bold px-3 py-1.5 rounded-md transition-colors whitespace-nowrap" type="submit">✓ Konfirmasi</button>
                                    </div>
                                </form>
                                <form method="post" onsubmit="return confirm('Batalkan booking ini?')" class="mt-2">
                                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="batal">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button class="w-full bg-[#c93636] hover:bg-[#a02828] text-white text-xs font-bold px-3 py-1.5 rounded-md transition-colors" type="submit">✕ Batalkan Booking</button>
                                </form>
                            </div>

                        <?php elseif ($b['status'] === 'Dipesan'): ?>
                            <div class="flex gap-1.5 mt-2 flex-wrap">
                                <form method="post" onsubmit="return confirm('Tandai booking ini selesai?')">
                                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="selesai">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button class="bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white text-xs font-bold px-3 py-1.5 rounded-md transition-colors" type="submit">✓ Tandai Selesai</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Batalkan booking ini?')">
                                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="batal">
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button class="bg-[#c93636] hover:bg-[#a02828] text-white text-xs font-bold px-3 py-1.5 rounded-md transition-colors" type="submit">✕ Batalkan</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </main>

</body>
</html>