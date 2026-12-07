<?php
session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/harga.php';
require_once __DIR__ . '/../config/pengaturan_perawatan.php';

date_default_timezone_set('Asia/Jakarta');

$conn->query("SET time_zone = '+07:00'");

$conn->query("
    CREATE TABLE IF NOT EXISTS billing_sesi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        perangkat_id INT NOT NULL,
        waktu_mulai DATETIME NOT NULL,
        waktu_selesai DATETIME DEFAULT NULL,
        tarif_per_jam DECIMAL(12,2) NOT NULL,
        durasi_jam INT DEFAULT NULL,
        total_biaya DECIMAL(12,2) DEFAULT NULL,
        status ENUM('Berjalan','Selesai') DEFAULT 'Berjalan',
        INDEX (perangkat_id),
        INDEX (status)
    ) ENGINE=InnoDB
");

$checkDurasi = $conn->query("SHOW COLUMNS FROM billing_sesi LIKE 'durasi_jam'");
if ($checkDurasi && $checkDurasi->num_rows === 0) {
    $conn->query("
        ALTER TABLE billing_sesi
        ADD COLUMN durasi_jam INT DEFAULT NULL AFTER tarif_per_jam
    ");
}

siapkanTabelPengaturanPerawatan($conn);

$pesan = $_SESSION['flash_pesan'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_pesan'], $_SESSION['flash_error']);

const JENIS_PERANGKAT_VALID = ['PC', 'PS4', 'VIP PS5'];
const DURASI_MIN = 1;
const DURASI_MAX = 24;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $perangkatId = filter_input(INPUT_POST, 'perangkat_id', FILTER_VALIDATE_INT);

    // ================================================================
    // SIMPAN CATATAN PERAWATAN (untuk pelanggan)
    // ================================================================
    if ($aksi === 'simpan_catatan_perawatan') {
        try {
            $catatanBaru = trim($_POST['catatan_perawatan'] ?? '');
            if (mb_strlen($catatanBaru) > 500) {
                throw new Exception('Catatan maksimal 500 karakter.');
            }
            setCatatanPerawatan($conn, $catatanBaru);
            $_SESSION['flash_pesan'] = $catatanBaru === ''
                ? 'Catatan perawatan berhasil dihapus.'
                : 'Catatan perawatan berhasil disimpan. Pelanggan akan melihat pesan ini.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    // ================================================================
    // TAMBAH PERANGKAT BARU
    // ================================================================
    if ($aksi === 'tambah_perangkat') {
        try {
            $kode  = trim($_POST['kode'] ?? '');
            $nama  = trim($_POST['nama'] ?? '');
            $jenis = trim($_POST['jenis'] ?? '');
            $tarif = (float)($_POST['tarif_per_jam'] ?? 0);

            if ($kode === '') throw new Exception('Kode perangkat wajib diisi.');
            if (!in_array($jenis, JENIS_PERANGKAT_VALID, true)) {
                throw new Exception(
                    'Jenis perangkat tidak valid. Pilihan yang tersedia: ' .
                    implode(' / ', JENIS_PERANGKAT_VALID)
                );
            }
            if ($tarif < 0) throw new Exception('Tarif per jam tidak boleh negatif.');

            $stmt = $conn->prepare("SELECT id FROM perangkat WHERE kode = ? LIMIT 1");
            $stmt->bind_param('s', $kode);
            $stmt->execute();
            $dupe = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($dupe) throw new Exception('Kode perangkat "' . $kode . '" sudah digunakan.');

            $status = 'Tersedia';
            $stmt = $conn->prepare(
                "INSERT INTO perangkat (kode, nama, jenis, status, tarif_per_jam)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('ssssd', $kode, $nama, $jenis, $status, $tarif);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_pesan'] = 'Perangkat "' . $kode . '" berhasil ditambahkan.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    // ================================================================
    // PERAWATAN MASSAL PER KATEGORI
    // ================================================================
    if ($aksi === 'perawatan_jenis' || $aksi === 'selesai_perawatan_jenis') {
        $jenisTarget = trim($_POST['jenis'] ?? '');

        if (!in_array($jenisTarget, JENIS_PERANGKAT_VALID, true)) {
            $_SESSION['flash_error'] = 'Jenis perangkat tidak valid.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        try {
            $conn->begin_transaction();

            if ($aksi === 'perawatan_jenis') {
                $stmt = $conn->prepare(
                    "SELECT COUNT(*) AS n
                     FROM billing_sesi b
                     JOIN perangkat p ON p.id = b.perangkat_id
                     WHERE b.status = 'Berjalan' AND p.jenis = ?"
                );
                $stmt->bind_param('s', $jenisTarget);
                $stmt->execute();
                $aktifCount = (int) $stmt->get_result()->fetch_assoc()['n'];
                $stmt->close();

                if ($aktifCount > 0) {
                    throw new Exception(
                        "Masih ada {$aktifCount} sesi billing berjalan di kategori {$jenisTarget}. " .
                        "Hentikan billing terlebih dahulu."
                    );
                }

                $stmt = $conn->prepare(
                    "UPDATE perangkat SET status = 'Perawatan'
                     WHERE jenis = ? AND status = 'Tersedia'"
                );
                $stmt->bind_param('s', $jenisTarget);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();

                if ($affected === 0) {
                    throw new Exception("Tidak ada perangkat {$jenisTarget} berstatus Tersedia untuk dirawat.");
                }

                $_SESSION['flash_pesan'] = "{$affected} perangkat {$jenisTarget} berhasil masuk perawatan.";

            } else {
                $stmt = $conn->prepare(
                    "UPDATE perangkat SET status = 'Tersedia'
                     WHERE jenis = ? AND status = 'Perawatan'"
                );
                $stmt->bind_param('s', $jenisTarget);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();

                if ($affected === 0) {
                    throw new Exception("Tidak ada perangkat {$jenisTarget} berstatus Perawatan.");
                }

                $_SESSION['flash_pesan'] = "{$affected} perangkat {$jenisTarget} selesai perawatan & kembali tersedia.";
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    // ================================================================
    // AKSI BILLING / PERAWATAN / TAMBAH WAKTU
    // ================================================================
    if (
        !in_array($aksi, ['mulai', 'berhenti', 'perawatan', 'selesai_perawatan', 'tambah_waktu'], true)
        || !$perangkatId
    ) {
        $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    } else {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT id, jenis, nama, status, tarif_per_jam
                 FROM perangkat
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->bind_param('i', $perangkatId);
            $stmt->execute();
            $perangkat = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$perangkat) throw new Exception('Perangkat tidak ditemukan.');

            $kategori = kategoriPerangkat($perangkat['jenis'], $perangkat['nama']);
            $sekarang = date('Y-m-d H:i:s');

            if ($aksi === 'perawatan' || $aksi === 'selesai_perawatan') {

                if ($aksi === 'perawatan') {
                    $stmt = $conn->prepare(
                        "SELECT id FROM billing_sesi
                         WHERE perangkat_id = ? AND status = 'Berjalan'
                         LIMIT 1"
                    );
                    $stmt->bind_param('i', $perangkatId);
                    $stmt->execute();
                    $sesiAktif = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($sesiAktif) throw new Exception('Hentikan billing sebelum perangkat masuk perawatan.');
                    if ($perangkat['status'] !== 'Tersedia') {
                        throw new Exception('Hanya perangkat berstatus Tersedia yang dapat masuk perawatan.');
                    }
                    $statusBaru = 'Perawatan';
                } else {
                    if ($perangkat['status'] !== 'Perawatan') {
                        throw new Exception('Perangkat tidak sedang dalam perawatan.');
                    }
                    $statusBaru = 'Tersedia';
                }

                $stmt = $conn->prepare("UPDATE perangkat SET status = ? WHERE id = ?");
                $stmt->bind_param('si', $statusBaru, $perangkatId);
                $stmt->execute();
                $stmt->close();

                $_SESSION['flash_pesan'] = $statusBaru === 'Perawatan'
                    ? 'Perangkat berhasil masuk perawatan.'
                    : 'Perangkat tersedia kembali.';

            } elseif ($aksi === 'mulai') {

                $durasi = filter_input(INPUT_POST, 'durasi_jam', FILTER_VALIDATE_INT);
                if ($durasi === false || $durasi === null || $durasi < DURASI_MIN || $durasi > DURASI_MAX) {
                    throw new Exception('Durasi harus antara ' . DURASI_MIN . '–' . DURASI_MAX . ' jam.');
                }

                if ($perangkat['status'] !== 'Tersedia') {
                    throw new Exception('Perangkat tidak tersedia untuk memulai billing.');
                }

                $stmt = $conn->prepare(
                    "SELECT id FROM billing_sesi
                     WHERE perangkat_id = ? AND status = 'Berjalan'
                     LIMIT 1"
                );
                $stmt->bind_param('i', $perangkatId);
                $stmt->execute();
                $aktif = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($aktif) throw new Exception('Perangkat masih memiliki sesi aktif.');

                $tarif = (float)$perangkat['tarif_per_jam'];
                if ($kategori === null && $tarif <= 0) {
                    throw new Exception(
                        'Jenis perangkat tidak dikenali oleh aturan harga dan tarif dasar belum diatur.'
                    );
                }

                $stmt = $conn->prepare(
                    "INSERT INTO billing_sesi
                        (perangkat_id, waktu_mulai, tarif_per_jam, durasi_jam, status)
                     VALUES (?, ?, ?, ?, 'Berjalan')"
                );
                $stmt->bind_param('isdi', $perangkatId, $sekarang, $tarif, $durasi);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare(
                    "UPDATE perangkat SET status = 'Digunakan'
                     WHERE id = ? AND status = 'Tersedia'"
                );
                $stmt->bind_param('i', $perangkatId);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) {
                    $stmt->close();
                    throw new Exception('Status perangkat berubah. Silakan coba kembali.');
                }
                $stmt->close();

                if (preg_match('/VIP/i', $perangkat['jenis'] . ' ' . $perangkat['nama'])) {
                    $waktuSelesaiAwal = date('Y-m-d H:i:s', strtotime($sekarang) + $durasi * 3600);

                    $stmtBook = $conn->prepare("
                        SELECT id FROM booking_vip 
                        WHERE perangkat_id = ? 
                          AND status IN ('Menunggu', 'Dipesan') 
                          AND waktu_selesai >= ? 
                        ORDER BY waktu_mulai ASC LIMIT 1
                        FOR UPDATE
                    ");
                    $stmtBook->bind_param('is', $perangkatId, $sekarang);
                    $stmtBook->execute();
                    $bookingAda = $stmtBook->get_result()->fetch_assoc();
                    $stmtBook->close();

                    if ($bookingAda) {
                        $stmtUpdateB = $conn->prepare("
                            UPDATE booking_vip 
                            SET waktu_mulai = ?, waktu_selesai = ?, durasi_jam = ?, status = 'Dipesan' 
                            WHERE id = ?
                        ");
                        $stmtUpdateB->bind_param('ssii', $sekarang, $waktuSelesaiAwal, $durasi, $bookingAda['id']);
                        $stmtUpdateB->execute();
                        $stmtUpdateB->close();
                    } else {
                        $estimasiAwal = hitungBiayaSesi('PS5', $sekarang, $waktuSelesaiAwal, 0);
                        $stmtInsertB = $conn->prepare("
                            INSERT INTO booking_vip (perangkat_id, nama_pelanggan, no_hp, waktu_mulai, waktu_selesai, durasi_jam, estimasi_biaya, status)
                            VALUES (?, 'Walk-in (Admin)', '-', ?, ?, ?, ?, 'Dipesan')
                        ");
                        $stmtInsertB->bind_param('issid', $perangkatId, $sekarang, $waktuSelesaiAwal, $durasi, $estimasiAwal);
                        $stmtInsertB->execute();
                        $stmtInsertB->close();
                    }
                }

                $jamSelesai = date('H:i', strtotime($sekarang) + $durasi * 3600);
                $_SESSION['flash_pesan'] = 'Billing dimulai · ' . $durasi . ' jam · selesai jam ' . $jamSelesai . '.';

            } elseif ($aksi === 'tambah_waktu') {

                $tambahan = filter_input(INPUT_POST, 'tambahan_jam', FILTER_VALIDATE_INT);
                if ($tambahan === false || $tambahan === null || $tambahan < 1 || $tambahan > DURASI_MAX) {
                    throw new Exception('Tambahan waktu harus antara 1–' . DURASI_MAX . ' jam.');
                }

                $stmt = $conn->prepare(
                    "SELECT id, waktu_mulai, durasi_jam
                     FROM billing_sesi
                     WHERE perangkat_id = ? AND status = 'Berjalan'
                     ORDER BY id DESC
                     LIMIT 1
                     FOR UPDATE"
                );
                $stmt->bind_param('i', $perangkatId);
                $stmt->execute();
                $sesiAktif = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$sesiAktif) throw new Exception('Tidak ada sesi billing aktif untuk perangkat ini.');

                $durasiLama = (int)($sesiAktif['durasi_jam'] ?? 0);
                $durasiBaru = $durasiLama + $tambahan;

                if ($durasiBaru > DURASI_MAX) {
                    throw new Exception(
                        'Total durasi tidak boleh melebihi ' . DURASI_MAX . ' jam. ' .
                        'Durasi sekarang: ' . $durasiLama . ' jam, sisa kuota: ' . max(0, DURASI_MAX - $durasiLama) . ' jam.'
                    );
                }

                if (preg_match('/VIP/i', $perangkat['jenis'] . ' ' . $perangkat['nama'])) {
                    $stmtBook = $conn->prepare("
                        SELECT id, waktu_mulai, waktu_selesai, durasi_jam, nama_pelanggan 
                        FROM booking_vip
                        WHERE perangkat_id = ?
                          AND status = 'Dipesan'
                          AND waktu_selesai >= ?
                        ORDER BY waktu_mulai ASC 
                        LIMIT 1
                        FOR UPDATE
                    ");
                    $stmtBook->bind_param('is', $perangkatId, $sesiAktif['waktu_mulai']);
                    $stmtBook->execute();
                    $bookingAktif = $stmtBook->get_result()->fetch_assoc();
                    $stmtBook->close();

                    if ($bookingAktif) {
                        $waktuSelesaiLama = $bookingAktif['waktu_selesai'];
                        $waktuSelesaiBaru = date('Y-m-d H:i:s', strtotime($waktuSelesaiLama) + ($tambahan * 3600));
                        $durasiBaruBooking = (int)$bookingAktif['durasi_jam'] + $tambahan;

                        $stmtNext = $conn->prepare("
                            SELECT waktu_mulai, nama_pelanggan FROM booking_vip
                            WHERE perangkat_id = ?
                              AND status IN ('Menunggu', 'Dipesan')
                              AND waktu_mulai >= ?
                              AND id != ?
                            ORDER BY waktu_mulai ASC 
                            LIMIT 1
                            FOR UPDATE
                        ");
                        $stmtNext->bind_param('isi', $perangkatId, $waktuSelesaiLama, $bookingAktif['id']);
                        $stmtNext->execute();
                        $nextBooking = $stmtNext->get_result()->fetch_assoc();
                        $stmtNext->close();

                        if ($nextBooking && $waktuSelesaiBaru > $nextBooking['waktu_mulai']) {
                            $jamBentrok = date('H:i', strtotime($nextBooking['waktu_mulai']));
                            throw new Exception("Gagal menambah waktu: Akan bentrok dengan booking berikutnya (a.n. {$nextBooking['nama_pelanggan']}) pada jam $jamBentrok.");
                        }

                        $estimasiBaru = hitungBiayaSesi('PS5', $bookingAktif['waktu_mulai'], $waktuSelesaiBaru, 0);

                        $stmtUpdateBook = $conn->prepare("
                            UPDATE booking_vip
                            SET waktu_selesai = ?,
                                durasi_jam = ?,
                                estimasi_biaya = ?
                            WHERE id = ?
                        ");
                        $stmtUpdateBook->bind_param('sidi', $waktuSelesaiBaru, $durasiBaruBooking, $estimasiBaru, $bookingAktif['id']);
                        $stmtUpdateBook->execute();
                        $stmtUpdateBook->close();
                    }
                }

                $stmt = $conn->prepare("UPDATE billing_sesi SET durasi_jam = ? WHERE id = ?");
                $stmt->bind_param('ii', $durasiBaru, $sesiAktif['id']);
                $stmt->execute();
                $stmt->close();

                $jamSelesai = date('H:i', strtotime($sesiAktif['waktu_mulai']) + $durasiBaru * 3600);
                $_SESSION['flash_pesan'] = 'Waktu ditambah ' . $tambahan . ' jam. Total ' . $durasiBaru . ' jam · perkiraan selesai jam ' . $jamSelesai . '.';

            } else { // berhenti

                $stmt = $conn->prepare(
                    "SELECT id, waktu_mulai, tarif_per_jam
                     FROM billing_sesi
                     WHERE perangkat_id = ? AND status = 'Berjalan'
                     ORDER BY id DESC
                     LIMIT 1
                     FOR UPDATE"
                );
                $stmt->bind_param('i', $perangkatId);
                $stmt->execute();
                $sesi = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$sesi) throw new Exception('Tidak ditemukan sesi billing yang aktif.');

                $biaya = hitungBiayaSesi(
                    $kategori,
                    $sesi['waktu_mulai'],
                    $sekarang,
                    $sesi['tarif_per_jam']
                );

                $stmt = $conn->prepare(
                    "UPDATE billing_sesi
                     SET waktu_selesai = ?, total_biaya = ?, status = 'Selesai'
                     WHERE id = ? AND status = 'Berjalan'"
                );
                $stmt->bind_param('sdi', $sekarang, $biaya, $sesi['id']);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare(
                    "UPDATE perangkat SET status = 'Tersedia'
                     WHERE id = ? AND status = 'Digunakan'"
                );
                $stmt->bind_param('i', $perangkatId);
                $stmt->execute();
                $stmt->close();

                if (preg_match('/VIP/i', $perangkat['jenis'] . ' ' . $perangkat['nama'])) {
                    $stmtBookDone = $conn->prepare("
                        UPDATE booking_vip 
                        SET status = 'Selesai', waktu_selesai = ? 
                        WHERE perangkat_id = ? 
                          AND status = 'Dipesan' 
                          AND waktu_mulai <= ?
                    ");
                    $stmtBookDone->bind_param('sis', $sekarang, $perangkatId, $sekarang);
                    $stmtBookDone->execute();
                    $stmtBookDone->close();
                }

                $_SESSION['flash_pesan'] = 'Billing selesai. Total biaya: ' . rupiah($biaya);
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION['flash_pesan'] = '';
            $_SESSION['flash_error'] = $e->getMessage();
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$sql = "
    SELECT
        p.id,
        p.kode,
        p.nama,
        p.jenis,
        p.status,
        p.tarif_per_jam,
        b.id AS sesi_id,
        b.waktu_mulai,
        b.tarif_per_jam AS tarif_sesi,
        b.durasi_jam
    FROM perangkat p
    LEFT JOIN billing_sesi b
        ON b.perangkat_id = p.id
        AND b.status = 'Berjalan'
    ORDER BY p.jenis, p.kode, p.id
";

$result = $conn->query($sql);
$perangkatList = [];
while ($row = $result->fetch_assoc()) {
    $perangkatList[] = $row;
}

$perJenis = [];
foreach (JENIS_PERANGKAT_VALID as $j) $perJenis[$j] = [];
foreach ($perangkatList as $p) {
    $j = $p['jenis'];
    if (!isset($perJenis[$j])) $perJenis[$j] = [];
    $perJenis[$j][] = $p;
}

$ringkasJenis = [];
foreach ($perJenis as $jenis => $list) {
    $total = 0; $dipakai = 0; $tersedia = 0; $perawatan = 0;
    foreach ($list as $p) {
        $total++;
        if (!empty($p['sesi_id'])) { $dipakai++; continue; }
        if ($p['status'] === 'Tersedia') $tersedia++;
        elseif ($p['status'] === 'Perawatan') $perawatan++;
        else $dipakai++;
    }
    $ringkasJenis[$jenis] = compact('total', 'tersedia', 'dipakai', 'perawatan');
}

// ✅ Total untuk panel catatan perawatan
$totalTersedia  = 0;
$totalPerawatan = 0;
$totalDigunakan = 0;
foreach ($ringkasJenis as $r) {
    $totalTersedia  += $r['tersedia'];
    $totalPerawatan += $r['perawatan'];
    $totalDigunakan += $r['dipakai'];
}

// ✅ Catatan perawatan saat ini
$dataCatatan       = getCatatanPerawatan($conn);
$catatanPerawatan  = trim((string)($dataCatatan['catatan'] ?? ''));
$diperbaruiPada    = $dataCatatan['diperbarui_pada'] ?? null;

$riwayat = $conn->query("
    SELECT
        b.id, p.kode, p.nama, p.jenis,
        b.waktu_mulai, b.waktu_selesai, b.durasi_jam, b.total_biaya
    FROM billing_sesi b
    JOIN perangkat p ON p.id = b.perangkat_id
    WHERE b.status = 'Selesai'
    ORDER BY b.id DESC
    LIMIT 10
");

$activePage = 'billing';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Billing Perangkat | Brave Gaming Space</title>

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
<body class="bg-[#14171d] text-[#f4f4f5] font-sans antialiased min-h-screen">

    <?php include 'sidebar.php'; ?>

    <header class="md:hidden flex items-center justify-between bg-[#15181e] border-b border-[#303541] p-4 sticky top-0 z-30">
        <div class="text-lg font-black tracking-widest text-white"><span class="text-[#ff8a24]">BRAVE</span> BILLING</div>
        <button id="btn-toggle-sidebar" class="p-2 text-gray-400 hover:text-white bg-[#252932] rounded-lg focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
    </header>

    <main class="md:ml-64 p-4 md:p-8 transition-all duration-300">

        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 mb-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-white mb-1">Billing Perangkat</h1>
                <p class="text-gray-400 text-sm md:text-base">Mulai sesi, pantau sisa waktu, dan selesaikan transaksi.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="edit_billing.php" class="inline-flex items-center gap-2 bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white font-semibold py-2.5 px-4 rounded-xl transition-all text-sm shadow-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    Edit Perangkat
                </a>
                <a href="booking_vip.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-brand-accent/20 transition-all text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Booking VIP
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if ($pesan): ?>
            <div class="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/30 flex items-center gap-3 text-green-400 text-sm font-medium">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 flex items-center gap-3 text-red-400 text-sm font-medium">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

       

        <!-- ===== NOTE PANDUAN PERAWATAN ===== -->
        <div class="bg-gradient-to-r from-yellow-500/10 to-[#1a1d25] border border-yellow-500/30 rounded-2xl p-4 md:p-5 mb-6 shadow-lg">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-yellow-500/20 text-yellow-400 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-white text-sm md:text-base mb-1 flex items-center gap-2">📌 Panduan Perawatan Massal</h3>
                    <ul class="text-xs md:text-sm text-gray-300 space-y-1.5 leading-relaxed">
                        <li class="flex gap-2"><span class="text-yellow-400 shrink-0">•</span><span>Setiap kategori (<strong class="text-white">PC / PS4 / VIP PS5</strong>) punya tombol perawatan massal sendiri di header-nya.</span></li>
                        <li class="flex gap-2"><span class="text-yellow-400 shrink-0">•</span><span>Klik <strong class="text-[#f0a52b]">⚙ Perawatan Semua</strong> untuk memindahkan semua device <em>Tersedia</em> ke status <em>Perawatan</em> sekaligus.</span></li>
                        <li class="flex gap-2"><span class="text-yellow-400 shrink-0">•</span><span>Klik <strong class="text-green-400">✓ Selesai Semua</strong> untuk mengembalikan semua device <em>Perawatan</em> ke status <em>Tersedia</em>.</span></li>
                        <li class="flex gap-2"><span class="text-yellow-400 shrink-0">•</span><span>⚠️ <strong class="text-white">Wajib hentikan billing dulu</strong> di kategori tersebut sebelum perawatan massal.</span></li>
                        <li class="flex gap-2"><span class="text-yellow-400 shrink-0">•</span><span>💬 Jangan lupa isi <strong>Catatan Perawatan</strong> di atas agar pelanggan tahu apa yang sedang diperbaiki.</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Tambah Perangkat Baru -->
        <details class="group bg-[#1a1d25] border border-[#303541] rounded-2xl mb-8 overflow-hidden shadow-lg">
            <summary class="flex items-center justify-between p-4 md:p-5 cursor-pointer hover:bg-[#252932]/50 transition-colors font-bold text-white list-none">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-green-500/20 text-green-400 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </span>
                    Tambah Perangkat Baru
                </div>
                <svg class="w-5 h-5 text-gray-400 group-open:rotate-180 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </summary>
            <div class="p-4 md:p-5 border-t border-[#303541] bg-[#15181e]">
                <form method="post" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end" onsubmit="return confirm('Tambahkan perangkat baru?')">
                    <input type="hidden" name="aksi" value="tambah_perangkat">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5 uppercase tracking-wider">Kode Perangkat</label>
                        <input type="text" name="kode" required maxlength="20" placeholder="Misal: PC-06, PS5-03" class="w-full px-3 py-2.5 bg-[#111318] border border-[#303541] rounded-lg text-white focus:outline-none focus:border-[#ff8a24] focus:ring-1 focus:ring-[#ff8a24] text-sm transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5 uppercase tracking-wider">Nama Tampilan <span class="text-[10px] text-gray-500">(Opsional)</span></label>
                        <input type="text" name="nama" maxlength="100" placeholder="Misal: PC Gaming 6" class="w-full px-3 py-2.5 bg-[#111318] border border-[#303541] rounded-lg text-white focus:outline-none focus:border-[#ff8a24] focus:ring-1 focus:ring-[#ff8a24] text-sm transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5 uppercase tracking-wider">Jenis</label>
                        <select name="jenis" required class="w-full px-3 py-2.5 bg-[#111318] border border-[#303541] rounded-lg text-white focus:outline-none focus:border-[#ff8a24] focus:ring-1 focus:ring-[#ff8a24] text-sm transition-all">
                            <option value="">— Pilih jenis —</option>
                            <?php foreach (JENIS_PERANGKAT_VALID as $jenisOpt): ?>
                                <option value="<?= htmlspecialchars($jenisOpt) ?>"><?= htmlspecialchars($jenisOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5 uppercase tracking-wider">Tarif Dasar <span class="text-[10px] text-gray-500">(Rp/jam)</span></label>
                        <input type="number" name="tarif_per_jam" min="0" step="500" placeholder="8000" value="0" class="w-full px-3 py-2.5 bg-[#111318] border border-[#303541] rounded-lg text-white focus:outline-none focus:border-[#ff8a24] focus:ring-1 focus:ring-[#ff8a24] text-sm transition-all">
                    </div>
                    <button type="submit" class="w-full bg-green-600 hover:bg-green-500 text-white font-bold py-2.5 rounded-lg transition-colors text-sm shadow-lg shadow-green-900/50">Tambah Perangkat</button>
                </form>
            </div>
        </details>

        <!-- Daftar Perangkat per Jenis -->
        <?php foreach ($perJenis as $jenis => $list): if (empty($list)) continue; $r = $ringkasJenis[$jenis]; ?>
        <section class="mb-10">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 mb-4">
                <h2 class="text-lg md:text-xl font-bold text-white flex items-center gap-3"><?= htmlspecialchars($jenis) ?></h2>
                <div class="flex flex-wrap gap-2 items-center">
                    <span class="px-3 py-1 rounded-full bg-[#1a1d25] border border-[#303541] text-xs font-semibold text-gray-300">Total: <?= (int)$r['total'] ?></span>
                    <span class="px-3 py-1 rounded-full bg-green-500/10 border border-green-500/30 text-xs font-semibold text-green-400">Tersedia: <?= (int)$r['tersedia'] ?></span>
                    <span class="px-3 py-1 rounded-full bg-orange-500/10 border border-orange-500/30 text-xs font-semibold text-orange-400">Dipakai: <?= (int)$r['dipakai'] ?></span>
                    <?php if ($r['perawatan'] > 0): ?>
                        <span class="px-3 py-1 rounded-full bg-red-500/10 border border-red-500/30 text-xs font-semibold text-red-400">maintenance: <?= (int)$r['perawatan'] ?></span>
                    <?php endif; ?>
                    <?php if ($r['tersedia'] > 0): ?>
                        <form method="post" class="inline" onsubmit="return confirm('Masukkan SEMUA perangkat <?= htmlspecialchars(addslashes($jenis)) ?> yang Tersedia (<?= (int)$r['tersedia'] ?> unit) ke perawatan?\n\nPastikan tidak ada pelanggan di kategori ini yang akan bermain.')">
                            <input type="hidden" name="aksi" value="perawatan_jenis">
                            <input type="hidden" name="jenis" value="<?= htmlspecialchars($jenis) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#f0a52b] hover:bg-yellow-500 text-black text-xs font-bold shadow-lg shadow-yellow-900/30 transition-colors whitespace-nowrap">
                                ⚙ Perawatan Semua (<?= (int)$r['tersedia'] ?>)
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($r['perawatan'] > 0): ?>
                        <form method="post" class="inline" onsubmit="return confirm('Selesaikan perawatan SEMUA <?= htmlspecialchars(addslashes($jenis)) ?> (<?= (int)$r['perawatan'] ?> unit) dan kembalikan ke Tersedia?')">
                            <input type="hidden" name="aksi" value="selesai_perawatan_jenis">
                            <input type="hidden" name="jenis" value="<?= htmlspecialchars($jenis) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-green-600 hover:bg-green-500 text-white text-xs font-bold shadow-lg shadow-green-900/30 transition-colors whitespace-nowrap">
                                ✓ Selesai Semua (<?= (int)$r['perawatan'] ?>)
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if ($r['perawatan'] > 0 && $r['tersedia'] === 0 && $r['dipakai'] === 0): ?>
                    <div class="w-full mt-2 text-[11px] text-yellow-400 bg-yellow-500/10 border border-yellow-500/30 rounded-lg px-3 py-2 flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <span>Semua device <strong><?= htmlspecialchars($jenis) ?></strong> sedang dalam perawatan. Klik <strong>Selesai Semua</strong> saat maintenance selesai.</span>
                    </div>
                <?php elseif ($r['tersedia'] > 0 && $r['perawatan'] > 0): ?>
                    <div class="w-full mt-2 text-[11px] text-gray-400 bg-[#252932]/50 border border-[#303541] rounded-lg px-3 py-2 flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span><strong class="text-[#f0a52b]"><?= (int)$r['tersedia'] ?></strong> device siap dipakai, <strong class="text-red-400"><?= (int)$r['perawatan'] ?></strong> dalam perawatan. Gunakan tombol di atas untuk ubah massal.</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <?php foreach ($list as $p):
                    $kategori = kategoriPerangkat($p['jenis'], $p['nama']);
                    $aktif = !empty($p['sesi_id']);
                    $biaya = 0;
                    if ($aktif) {
                        try { $biaya = hitungBiayaSesi($kategori, $p['waktu_mulai'], null, $p['tarif_sesi']); }
                        catch (Throwable $e) { $biaya = 0; }
                    }
                    $cardClass = 'bg-[#1a1d25] border-[#303541]';
                    if ($aktif) $cardClass = 'bg-[#2b1216] border-[#c93636] shadow-[0_0_15px_rgba(201,54,54,0.15)]';
                    elseif ($p['status'] === 'Tersedia') $cardClass = 'bg-[#0e1f15] border-[#2c7a45] hover:border-green-400 transition-colors';
                    elseif ($p['status'] === 'Perawatan') $cardClass = 'bg-[#2b2414] border-[#f0a52b]';
                ?>
                <article class="border-2 <?= $cardClass ?> rounded-2xl p-5 flex flex-col transition-all relative overflow-hidden">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-base font-bold text-white truncate pr-2"><?= htmlspecialchars($p['nama'] ?: $p['kode']) ?></h3>
                        <span class="text-[10px] px-2 py-1 rounded bg-black/40 text-gray-300 font-mono border border-white/10 shrink-0"><?= htmlspecialchars($p['kode']) ?></span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold self-start mb-4 <?= $aktif ? 'bg-orange-500/20 text-orange-400' : ($p['status'] === 'Tersedia' ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400') ?>">
                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                        <?= $aktif ? 'Digunakan' : htmlspecialchars($p['status']) ?>
                    </span>

                    <?php if ($aktif):
                        $mulaiTs = strtotime($p['waktu_mulai']);
                        $nowTs   = time();
                        $durasi  = (int)($p['durasi_jam'] ?? 0);
                    ?>
                        <div class="bg-black/20 rounded-xl p-3 mb-4 mt-auto border border-white/5">
                            <div class="flex justify-between text-xs text-gray-400 mb-1">
                                <span>Mulai: <strong class="text-white"><?= date('H:i', $mulaiTs) ?></strong></span>
                                <?php if ($durasi > 0): ?><span>Durasi: <strong class="text-white"><?= $durasi ?> jam</strong></span><?php endif; ?>
                            </div>
                            <?php if ($durasi > 0):
                                $selesaiTs = $mulaiTs + $durasi * 3600;
                                $sisaSec   = $selesaiTs - $nowTs;
                            ?>
                                <div class="text-center mt-2 pb-2 border-b border-white/5">
                                    <?php if ($sisaSec >= 0): ?>
                                        <div class="text-[10px] text-gray-400 uppercase tracking-widest mb-0.5">Sisa Waktu</div>
                                        <div class="font-mono text-xl font-bold text-[#4ade80]"><?= floor($sisaSec / 3600) ?>j <?= floor(($sisaSec % 3600) / 60) ?>m</div>
                                    <?php else: ?>
                                        <div class="text-[10px] text-red-400 uppercase tracking-widest mb-0.5">⚠ Terlambat</div>
                                        <div class="font-mono text-xl font-bold text-red-500 animate-pulse"><?= floor(abs($sisaSec) / 3600) ?>j <?= floor((abs($sisaSec) % 3600) / 60) ?>m</div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <div class="text-center mt-2">
                                <span class="text-[10px] text-gray-400 uppercase tracking-widest">Estimasi Biaya</span>
                                <div class="text-lg font-bold text-[#ff8a24]"><?= rupiah($biaya) ?></div>
                            </div>
                        </div>
                        <?php if ($durasi < DURASI_MAX): $sisaKuota = DURASI_MAX - max(0, $durasi); ?>
                            <form method="post" onsubmit="return confirm('Tambahkan ' + this.tambahan_jam.value + ' jam ke sesi ini?')" class="mb-2">
                                <input type="hidden" name="perangkat_id" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="aksi" value="tambah_waktu">
                                <div class="flex items-center gap-1.5 bg-[#0e1f15] p-1.5 rounded-lg border border-[#2c7a45]/50">
                                    <span class="text-[10px] font-bold text-green-400 pl-1 uppercase whitespace-nowrap">+ Waktu:</span>
                                    <input type="number" name="tambahan_jam" min="1" max="<?= $sisaKuota ?>" value="1" required class="w-12 bg-[#111318] text-center text-white border border-green-600/50 rounded py-1 text-sm font-bold focus:outline-none focus:border-green-400">
                                    <span class="text-[10px] text-gray-400">jam</span>
                                    <button type="submit" class="ml-auto bg-[#16834a] hover:bg-green-500 text-white font-bold px-2.5 py-1 rounded-md transition-colors text-[11px] whitespace-nowrap">+ Tambah</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="mb-2 text-center text-[11px] text-yellow-500 font-semibold py-1.5 bg-yellow-500/10 border border-yellow-500/30 rounded-lg">⚠ Durasi sudah mencapai batas maksimal (<?= DURASI_MAX ?> jam)</div>
                        <?php endif; ?>
                        <form method="post" onsubmit="return confirm('Akhiri billing perangkat ini?')" class="mt-auto">
                            <input type="hidden" name="perangkat_id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="aksi" value="berhenti">
                            <button class="w-full bg-[#c93636] hover:bg-red-500 text-white font-bold py-2.5 rounded-xl transition-colors text-sm shadow-lg shadow-red-900/30" type="submit">Hentikan Billing</button>
                        </form>

                    <?php elseif ($p['status'] === 'Tersedia'): ?>
                        <div class="bg-black/20 rounded-xl p-3 mb-4 mt-auto text-center flex flex-col items-center justify-center min-h-[80px] border border-white/5">
                            <svg class="w-7 h-7 text-green-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span class="text-sm font-bold text-green-400">Siap Digunakan</span>
                        </div>
                        <form method="post" onsubmit="return confirm('Mulai billing ' + this.durasi_jam.value + ' jam?')" class="mt-auto">
                            <input type="hidden" name="perangkat_id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="aksi" value="mulai">
                            <div class="flex items-center gap-2 mb-3 bg-black/30 p-1.5 rounded-lg border border-white/10">
                                <label class="text-[11px] font-semibold text-gray-400 pl-1 uppercase">Durasi:</label>
                                <input type="number" name="durasi_jam" id="durasi-<?= (int)$p['id'] ?>" min="<?= DURASI_MIN ?>" max="<?= DURASI_MAX ?>" value="1" required oninput="updatePreview<?= (int)$p['id'] ?>(this)" class="w-14 bg-[#111318] text-center text-white border border-gray-600 rounded py-1 text-sm font-bold focus:outline-none focus:border-[#ff8a24]">
                                <span class="text-[11px] text-gray-400">jam</span>
                                <span class="text-[10px] text-green-400 font-bold ml-auto pr-1" id="preview-<?= (int)$p['id'] ?>"></span>
                            </div>
                            <button class="w-full bg-green-600 hover:bg-green-500 text-white font-bold py-2.5 rounded-xl transition-colors text-sm mb-2 shadow-lg shadow-green-900/30" type="submit">Mulai Billing</button>
                        </form>
                        <form method="post" onsubmit="return confirm('Masukkan perangkat ke perawatan?')">
                            <input type="hidden" name="perangkat_id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="aksi" value="perawatan">
                            <button class="w-full bg-[#f0a52b] hover:bg-yellow-500 text-black font-bold py-2 rounded-xl transition-colors text-xs" type="submit">Set Perawatan</button>
                        </form>
                        <script>
                        (function() {
                            function updatePreview<?= (int)$p['id'] ?>(input) {
                                var val = parseInt(input.value, 10) || 0;
                                var preview = document.getElementById('preview-<?= (int)$p['id'] ?>');
                                if (val > 0) {
                                    var end = new Date(Date.now() + val * 3600 * 1000);
                                    preview.textContent = '→ ' + String(end.getHours()).padStart(2,'0') + ':' + String(end.getMinutes()).padStart(2,'0');
                                } else preview.textContent = '';
                            }
                            window.updatePreview<?= (int)$p['id'] ?> = updatePreview<?= (int)$p['id'] ?>;
                            updatePreview<?= (int)$p['id'] ?>(document.getElementById('durasi-<?= (int)$p['id'] ?>'));
                        })();
                        </script>

                    <?php elseif ($p['status'] === 'Perawatan'): ?>
                        <div class="bg-black/20 rounded-xl p-3 mb-4 mt-auto text-center flex flex-col items-center justify-center min-h-[80px] border border-white/5">
                            <svg class="w-7 h-7 text-yellow-500 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span class="text-sm font-bold text-yellow-500">Sedang Diperbaiki</span>
                        </div>
                        <form method="post" onsubmit="return confirm('Tandai perangkat selesai diperbaiki?')" class="mt-auto">
                            <input type="hidden" name="perangkat_id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="aksi" value="selesai_perawatan">
                            <button class="w-full bg-green-600 hover:bg-green-500 text-white font-bold py-2.5 rounded-xl transition-colors text-sm shadow-lg shadow-green-900/30" type="submit">Selesai Perawatan</button>
                        </form>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>

        <!-- Riwayat Billing -->
        <div class="mt-8">
            <h2 class="text-xl font-bold text-white mb-4">Riwayat Billing Terakhir</h2>
            <div class="overflow-x-auto rounded-xl border border-[#303541] bg-[#1a1d25] shadow-lg">
                <table class="w-full text-left border-collapse min-w-[900px]">
                    <thead class="bg-[#252932] text-gray-400 text-xs uppercase tracking-wider font-bold">
                        <tr>
                            <th class="p-4">Kode</th>
                            <th class="p-4">Perangkat</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Mulai</th>
                            <th class="p-4">Selesai</th>
                            <th class="p-4">Durasi</th>
                            <th class="p-4 text-right">Total Biaya</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#303541]">
                        <?php if ($riwayat && $riwayat->num_rows > 0): ?>
                            <?php while ($r = $riwayat->fetch_assoc()): ?>
                            <tr class="hover:bg-[#252932]/50 transition-colors">
                                <td class="p-4 text-sm font-mono text-gray-300"><?= htmlspecialchars($r['kode']) ?></td>
                                <td class="p-4 text-sm font-bold text-white"><?= htmlspecialchars($r['nama']) ?></td>
                                <td class="p-4 text-sm text-gray-400"><?= htmlspecialchars(labelKategori(kategoriPerangkat($r['jenis'], $r['nama']))) ?></td>
                                <td class="p-4 text-sm text-gray-300"><?= htmlspecialchars($r['waktu_mulai']) ?></td>
                                <td class="p-4 text-sm text-gray-300"><?= htmlspecialchars($r['waktu_selesai']) ?></td>
                                <td class="p-4 text-sm text-gray-400"><?= $r['durasi_jam'] ? (int)$r['durasi_jam'] . ' jam' : '—' ?></td>
                                <td class="p-4 text-sm font-bold text-[#ff8a24] text-right"><?= rupiah($r['total_biaya']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="p-8 text-center text-gray-500 italic text-sm">Belum ada riwayat billing.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500 mt-4 leading-relaxed bg-[#1a1d25] p-4 rounded-xl border border-[#303541]">
                Durasi yang diisi saat mulai billing hanya sebagai <strong>patokan sisa waktu</strong>.
                Total biaya tetap dihitung dari <strong>waktu aktual</strong> saat admin menekan
                "Hentikan Billing". Butuh koreksi? Gunakan <a href="edit_billing.php" class="text-[#ff8a24] hover:underline">Edit Billing</a>.
            </p>
        </div>

    </main>
</body>
</html>