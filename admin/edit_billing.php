<?php
session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/harga.php';

date_default_timezone_set('Asia/Jakarta');

// Samakan zona waktu MySQL dengan PHP.
$conn->query("SET time_zone = '+07:00'");

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

const JENIS_PERANGKAT_VALID  = ['PC', 'PS4', 'VIP PS5'];
const STATUS_PERANGKAT_VALID = ['Tersedia', 'Digunakan', 'Perawatan'];

// Pesan flash (Post/Redirect/Get)
$pesan = $_SESSION['flash_pesan'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_pesan'], $_SESSION['flash_error']);

// ===================== PROSES POST =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        // ---------------------------------------------------
        // EDIT PERANGKAT
        // ---------------------------------------------------
        if ($aksi === 'edit_perangkat') {
            $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $kode   = trim($_POST['kode'] ?? '');
            $nama   = trim($_POST['nama'] ?? '');
            $jenis  = trim($_POST['jenis'] ?? '');
            $status = trim($_POST['status'] ?? '');
            $tarif  = filter_var($_POST['tarif_per_jam'] ?? null, FILTER_VALIDATE_FLOAT);

            if (!$id || $kode === '' || $nama === '' || $jenis === '') {
                throw new RuntimeException('Data perangkat tidak lengkap.');
            }
            if (!in_array($status, STATUS_PERANGKAT_VALID, true)) {
                throw new RuntimeException('Status perangkat tidak valid.');
            }
            if ($tarif === false || $tarif < 0) {
                throw new RuntimeException('Tarif per jam tidak valid.');
            }

            // Ambil data lama (untuk fallback jenis legacy + validasi sesi aktif)
            $stmt = $conn->prepare(
                "SELECT jenis, status FROM perangkat WHERE id = ? LIMIT 1"
            );
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $lama = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$lama) {
                throw new RuntimeException('Perangkat tidak ditemukan.');
            }

            // Validasi jenis: harus salah satu yang valid, KECUALI sama dengan nilai lama
            // (biar perangkat legacy tidak "terkunci" tidak bisa disimpan tanpa ubah jenis)
            if (!in_array($jenis, JENIS_PERANGKAT_VALID, true)
                && $jenis !== $lama['jenis']
            ) {
                throw new RuntimeException(
                    'Jenis perangkat tidak valid. Pilihan: ' .
                    implode(' / ', JENIS_PERANGKAT_VALID)
                );
            }

            // Kategori harus dikenali ATAU tarif dasar > 0
            if (kategoriPerangkat($jenis, $nama) === null && $tarif <= 0) {
                throw new RuntimeException(
                    'Kategori perangkat tidak dikenali dan tarif dasar masih 0. ' .
                    'Isi tarif dasar per jam atau pilih jenis yang valid.'
                );
            }

            // Cegah perubahan status jika masih ada sesi aktif
            if ($status !== 'Digunakan') {
                $stmt = $conn->prepare(
                    "SELECT id FROM billing_sesi
                     WHERE perangkat_id = ? AND status = 'Berjalan'
                     LIMIT 1"
                );
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $aktif = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($aktif) {
                    throw new RuntimeException(
                        'Perangkat memiliki billing aktif. Hentikan billing dulu sebelum mengubah statusnya.'
                    );
                }
            }

            $stmt = $conn->prepare(
                "UPDATE perangkat
                 SET kode = ?, nama = ?, jenis = ?, status = ?, tarif_per_jam = ?
                 WHERE id = ?"
            );
            $stmt->bind_param('ssssdi', $kode, $nama, $jenis, $status, $tarif, $id);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_pesan'] = 'Perangkat "' . $kode . '" berhasil diperbarui.';

        // ---------------------------------------------------
        // EDIT SESI BILLING
        // ---------------------------------------------------
        } elseif ($aksi === 'edit_sesi') {
            $id           = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $mulaiInput   = trim($_POST['waktu_mulai'] ?? '');
            $selesaiInput = trim($_POST['waktu_selesai'] ?? '');
            $tarif        = filter_var($_POST['tarif_per_jam'] ?? null, FILTER_VALIDATE_FLOAT);

            if (!$id || $mulaiInput === '' || $tarif === false || $tarif < 0) {
                throw new RuntimeException('Data sesi tidak valid. Periksa waktu mulai dan tarif.');
            }

            $mulai = str_replace('T', ' ', $mulaiInput);
            if (strlen($mulai) === 16) $mulai .= ':00';

            $selesai = null;
            if ($selesaiInput !== '') {
                $selesai = str_replace('T', ' ', $selesaiInput);
                if (strlen($selesai) === 16) $selesai .= ':00';
            }

            if ($selesai !== null && $selesai < $mulai) {
                throw new RuntimeException('Waktu selesai tidak boleh lebih awal dari waktu mulai.');
            }

            $stmt = $conn->prepare(
                "SELECT b.perangkat_id, p.jenis, p.nama
                 FROM billing_sesi b
                 LEFT JOIN perangkat p ON p.id = b.perangkat_id
                 WHERE b.id = ?"
            );
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $rowSesi = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$rowSesi) {
                throw new RuntimeException('Sesi billing tidak ditemukan.');
            }

            $kategori = kategoriPerangkat($rowSesi['jenis'], $rowSesi['nama']);
            if ($kategori === null && $tarif <= 0) {
                throw new RuntimeException(
                    'Perangkat ini tidak punya kategori harga. Isi tarif dasar per jam.'
                );
            }

            $biaya      = hitungBiayaSesi($kategori, $mulai, $selesai, $tarif);
            $statusSesi = $selesai === null ? 'Berjalan' : 'Selesai';

            $stmt = $conn->prepare(
                "UPDATE billing_sesi
                 SET waktu_mulai = ?, waktu_selesai = ?,
                     tarif_per_jam = ?, total_biaya = ?, status = ?
                 WHERE id = ?"
            );
            $stmt->bind_param('ssddsi', $mulai, $selesai, $tarif, $biaya, $statusSesi, $id);
            $stmt->execute();
            $stmt->close();

            // Sinkronkan status perangkat
            $perangkatId = (int)$rowSesi['perangkat_id'];
            if ($statusSesi === 'Selesai') {
                $stmt = $conn->prepare(
                    "UPDATE perangkat SET status = 'Tersedia'
                     WHERE id = ? AND status = 'Digunakan'"
                );
            } else {
                $stmt = $conn->prepare(
                    "UPDATE perangkat SET status = 'Digunakan'
                     WHERE id = ? AND status = 'Tersedia'"
                );
            }
            $stmt->bind_param('i', $perangkatId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_pesan'] = 'Sesi #' . $id . ' diperbarui. Total baru: '
                . rupiah($biaya) . ' (' . labelKategori($kategori) . ').';

        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// ===================== AMBIL DATA =====================
$perangkatResult = $conn->query(
    "SELECT id, kode, nama, jenis, status, tarif_per_jam
     FROM perangkat ORDER BY jenis, kode, id"
);

$perangkatList = [];
while ($p = $perangkatResult->fetch_assoc()) {
    $perangkatList[] = $p;
}

// Kelompokkan per jenis (urutan tetap: PC → PS4 → VIP PS5 → jenis lain)
$perJenis = [];
foreach (JENIS_PERANGKAT_VALID as $j) $perJenis[$j] = [];
foreach ($perangkatList as $p) {
    $j = $p['jenis'];
    if (!isset($perJenis[$j])) $perJenis[$j] = []; // fallback untuk jenis legacy
    $perJenis[$j][] = $p;
}

// Ringkasan per jenis
$ringkasJenis = [];
foreach ($perJenis as $jenis => $list) {
    $total = count($list);
    $dipakai = 0;
    $tersedia = 0;
    $perawatan = 0;
    foreach ($list as $p) {
        if ($p['status'] === 'Tersedia')     $tersedia++;
        elseif ($p['status'] === 'Perawatan') $perawatan++;
        else                                  $dipakai++;
    }
    $ringkasJenis[$jenis] = compact('total', 'tersedia', 'dipakai', 'perawatan');
}

// Sesi billing terbaru
$sesiResult = $conn->query(
    "SELECT b.id, b.perangkat_id, p.kode, p.nama, p.jenis,
            b.waktu_mulai, b.waktu_selesai, b.tarif_per_jam,
            b.total_biaya, b.status
     FROM billing_sesi b
     LEFT JOIN perangkat p ON p.id = b.perangkat_id
     ORDER BY b.id DESC LIMIT 100"
);

$sesiList = [];
while ($s = $sesiResult->fetch_assoc()) $sesiList[] = $s;

// ✅ VARIABEL UNTUK MENANDAI MENU AKTIF DI SIDEBAR
$activePage = 'edit_billing';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Billing &amp; Perangkat | Brave Gaming Space</title>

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

    <!-- ✅ SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <!-- Mobile Header -->
    <header class="md:hidden flex items-center justify-between bg-[#15181e] border-b border-[#303541] p-4 sticky top-0 z-30">
        <div class="text-lg font-black tracking-widest"><span class="text-[#ff8a24]">BRAVE</span> ADMIN</div>
        <button id="btn-toggle-sidebar" class="p-2 text-gray-400 hover:text-white bg-[#252932] rounded-lg focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
    </header>

    <main class="md:ml-64 p-4 md:p-8 transition-all duration-300">

        <!-- Page Header -->
        <div class="mb-6 md:mb-8">
            <h1 class="text-2xl md:text-3xl font-bold mb-2">Edit Billing &amp; Perangkat</h1>
            <p class="text-gray-400 text-sm md:text-base">
                Ubah data perangkat dan catatan sesi billing. Harga otomatis dihitung dari
                <code class="bg-[#252932] text-[#ff8a24] px-1.5 py-0.5 rounded text-xs">admin/harga.php</code>
                berdasarkan jenis perangkat.
            </p>
        </div>

        <!-- Quick Actions -->
        <div class="flex flex-col sm:flex-row gap-3 mb-6">
            <a href="billing.php" class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-bold py-2.5 px-5 rounded-xl shadow-lg shadow-brand-accent/20 transition-all text-sm">
                ← Billing
            </a>
            <a href="booking_vip.php" class="inline-flex items-center justify-center gap-2 bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white font-semibold py-2.5 px-5 rounded-xl transition-all text-sm">
                Booking VIP
            </a>
            <a href="dashboard.php" class="inline-flex items-center justify-center gap-2 bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white font-semibold py-2.5 px-5 rounded-xl transition-all text-sm">
                Dashboard
            </a>
        </div>

        <!-- Flash Messages -->
        <?php if ($pesan): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#0e1f15] border border-[#2c7a45] text-[#4ade80] text-sm"><?= h($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm"><?= h($error) ?></div>
        <?php endif; ?>

        <!-- ================= EDIT PERANGKAT ================= -->
        <div class="mb-6">
            <h2 class="text-lg font-bold mb-1">Edit Perangkat</h2>
            <p class="text-gray-400 text-sm mb-4">
                Jenis perangkat terbatas pada <strong class="text-white">PC / PS4 / VIP PS5</strong> (sesuai ENUM database).
                Tarif dasar hanya dipakai jika kategori tidak dikenali.
            </p>
        </div>

        <?php if (empty($perangkatList)): ?>
            <div class="p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm">
                Belum ada perangkat. Tambahkan lewat <a href="billing.php" class="underline">halaman Billing</a>.
            </div>
        <?php else: ?>

            <?php foreach ($perJenis as $jenis => $list):
                if (empty($list)) continue;
                $r = $ringkasJenis[$jenis];

                // Warna icon per jenis
                $iconBg = [
                    'PC'      => 'bg-[#2563eb]',
                    'PS4'     => 'bg-[#16834a]',
                    'VIP PS5' => 'bg-[#a855f7]',
                ];
                $iconCls = $iconBg[$jenis] ?? 'bg-[#252932]';
            ?>
            <section class="bg-[#1a1d25] border border-[#303541] rounded-xl p-5 md:p-6 mb-6">
                <div class="flex justify-between items-center gap-3 flex-wrap pb-4 mb-4 border-b border-[#303541]">
                    <h2 class="text-lg font-bold flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-sm font-bold text-white <?= $iconCls ?>">
                            <?= h(strtoupper(substr($jenis, 0, 2))) ?>
                        </span>
                        <?= h($jenis) ?>
                    </h2>
                    <div class="flex gap-1.5 flex-wrap">
                        <span class="text-xs px-2.5 py-1 rounded-full bg-[#252932] text-gray-300 font-semibold">Total: <?= (int)$r['total'] ?></span>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-[#0e1f15] text-[#4ade80] border border-[#2c7a45] font-semibold">Tersedia: <?= (int)$r['tersedia'] ?></span>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-[#2b2414] text-[#ffce80] border border-[#f0a52b] font-semibold">Digunakan: <?= (int)$r['dipakai'] ?></span>
                        <?php if ($r['perawatan'] > 0): ?>
                            <span class="text-xs px-2.5 py-1 rounded-full bg-[#2b1216] text-[#ff9b9b] border border-[#c93636] font-semibold">Perawatan: <?= (int)$r['perawatan'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($list as $p):
                    $kat = kategoriPerangkat($p['jenis'], $p['nama']);
                    // Daftar opsi jenis: valid + current (kalau legacy)
                    $opsiJenis = JENIS_PERANGKAT_VALID;
                    if (!in_array($p['jenis'], $opsiJenis, true)) {
                        $opsiJenis[] = $p['jenis'];
                    }
                ?>
                    <article class="bg-[#14171d] border border-[#303541] rounded-xl p-4 hover:border-[#4b5261] transition-colors">
                        <div class="flex justify-between items-center gap-2 mb-3 flex-wrap">
                            <span class="font-semibold text-white"><?= h($p['nama'] ?: $p['kode']) ?></span>
                            <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#252932] text-gray-300 font-semibold">ID <?= (int)$p['id'] ?></span>
                        </div>

                        <form method="post" onsubmit="return confirm('Simpan perubahan perangkat ini?')" class="space-y-3">
                            <input type="hidden" name="aksi" value="edit_perangkat">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Kode</label>
                                <input name="kode" required maxlength="20" value="<?= h($p['kode']) ?>" class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Nama tampilan</label>
                                <input name="nama" required maxlength="100" value="<?= h($p['nama']) ?>" class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Jenis</label>
                                <select name="jenis" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                                    <?php foreach ($opsiJenis as $opt): ?>
                                        <option value="<?= h($opt) ?>" <?= $p['jenis'] === $opt ? 'selected' : '' ?>>
                                            <?= h($opt) ?><?= in_array($opt, JENIS_PERANGKAT_VALID, true) ? '' : ' (legacy ⚠)' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Status</label>
                                <select name="status" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                                    <?php foreach (STATUS_PERANGKAT_VALID as $st): ?>
                                        <option value="<?= h($st) ?>" <?= $p['status'] === $st ? 'selected' : '' ?>>
                                            <?= h($st) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Tarif dasar (Rp/jam)</label>
                                <input type="number" name="tarif_per_jam" min="0" step="500"
                                       required value="<?= h($p['tarif_per_jam']) ?>" class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            </div>

                            <div class="flex justify-between items-center gap-2 flex-wrap text-xs text-gray-400">
                                <span>Kategori harga:</span>
                                <?php if ($kat === null): ?>
                                    <span class="px-2 py-1 rounded-full bg-[#2b2414] text-[#ffce80] border border-[#f0a52b] font-semibold"><?= h(labelKategori($kat)) ?></span>
                                <?php else: ?>
                                    <span class="px-2 py-1 rounded-full bg-[#0e1f15] text-[#4ade80] border border-[#2c7a45] font-semibold"><?= h(labelKategori($kat)) ?></span>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="w-full bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-bold py-2.5 px-4 rounded-lg transition-all text-sm">Simpan</button>
                        </form>
                    </article>
                <?php endforeach; ?>
                </div>
            </section>
            <?php endforeach; ?>

        <?php endif; ?>

    </main>

</body>
</html>