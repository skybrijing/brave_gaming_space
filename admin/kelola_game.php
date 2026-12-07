<?php
session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

// ===================== SETUP DATABASE =====================
$conn->query("
    CREATE TABLE IF NOT EXISTS katalog_game (
        id INT AUTO_INCREMENT PRIMARY KEY,
        platform ENUM('PC', 'PS4', 'PS5') NOT NULL,
        kategori VARCHAR(50) NOT NULL,
        nama VARCHAR(100) NOT NULL,
        tipe VARCHAR(50) NOT NULL,
        gambar VARCHAR(255) NOT NULL DEFAULT 'https://placehold.co/100x100?text=Game',
        dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB
");

function h($v) {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pesan = $_SESSION['flash_pesan'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_pesan'], $_SESSION['flash_error']);

// Ambil data untuk mode edit jika parameter ?edit=ID tersedia
$editData = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmtEdit = $conn->prepare("SELECT * FROM katalog_game WHERE id = ?");
    $stmtEdit->bind_param('i', $editId);
    $stmtEdit->execute();
    $editData = $stmtEdit->get_result()->fetch_assoc();
    $stmtEdit->close();
}

// ===================== PROSES FORM (TAMBAH, EDIT, HAPUS) =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
            throw new Exception('Sesi tidak valid. Muat ulang halaman.');
        }

        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah' || $aksi === 'edit') {
            $platform = $_POST['platform'] ?? '';
            $kategori = trim($_POST['kategori'] ?? '');
            $nama     = trim($_POST['nama'] ?? '');
            $tipe     = trim($_POST['tipe'] ?? '');
            $gambar   = trim($_POST['gambar'] ?? '');

            if (!in_array($platform, ['PC', 'PS4', 'PS5'])) throw new Exception('Platform tidak valid.');
            if ($nama === '' || $kategori === '' || $tipe === '') throw new Exception('Semua kolom teks wajib diisi.');

            if ($gambar === '') {
                $gambar = 'https://placehold.co/100x100/252932/ff8a24?text=' . urlencode(substr($nama, 0, 3));
            }

            if ($aksi === 'tambah') {
                $stmt = $conn->prepare("INSERT INTO katalog_game (platform, kategori, nama, tipe, gambar) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('sssss', $platform, $kategori, $nama, $tipe, $gambar);
                $stmt->execute();
                $_SESSION['flash_pesan'] = "Game '$nama' berhasil ditambahkan.";
                $stmt->close();
            } else {
                $idEdit = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                $stmt = $conn->prepare("UPDATE katalog_game SET platform = ?, kategori = ?, nama = ?, tipe = ?, gambar = ? WHERE id = ?");
                $stmt->bind_param('sssssi', $platform, $kategori, $nama, $tipe, $gambar, $idEdit);
                $stmt->execute();
                $_SESSION['flash_pesan'] = "Game '$nama' berhasil diperbarui.";
                $stmt->close();
            }

        } elseif ($aksi === 'hapus') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $conn->prepare("DELETE FROM katalog_game WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $_SESSION['flash_pesan'] = "Game berhasil dihapus.";
                $stmt->close();
            }
        }
    } catch (Exception $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    header('Location: kelola_game.php');
    exit;
}

$qGames = $conn->query("SELECT * FROM katalog_game ORDER BY platform, kategori, nama");

// ✅ VARIABEL UNTUK MENANDAI MENU AKTIF DI SIDEBAR
$activePage = 'game';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Game | Brave Gaming Space</title>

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
            <h1 class="text-2xl md:text-3xl font-bold mb-2">Kelola Daftar Game</h1>
            <p class="text-gray-400 text-sm md:text-base">Tambahkan, ubah, atau hapus katalog game untuk PC, PS4, dan PS5.</p>
        </div>

        <!-- Flash Messages -->
        <?php if ($pesan): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#0e1f15] border border-[#2c7a45] text-[#4ade80] text-sm"><?= h($pesan) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm"><?= h($error) ?></div>
        <?php endif; ?>

        <!-- FORM TAMBAH / EDIT GAME -->
        <div class="bg-[#1a1d25] border border-[#303541] rounded-xl p-5 md:p-6 mb-8">
            <h2 class="text-base font-bold mb-4 pb-3 border-b border-[#303541] flex items-center gap-2">
                <?php if ($editData): ?>
                    <span class="text-[#ff8a24]">✏️</span> Edit Game: <span class="text-[#ff8a24]"><?= h($editData['nama']) ?></span>
                <?php else: ?>
                    <span class="text-[#ff8a24]">+</span> Tambah Game Baru
                <?php endif; ?>
            </h2>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="<?= $editData ? 'edit' : 'tambah' ?>">
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Platform / Konsol</label>
                        <select name="platform" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                            <option value="PC" <?= ($editData && $editData['platform'] === 'PC') ? 'selected' : '' ?>>PC Gaming</option>
                            <option value="PS4" <?= ($editData && $editData['platform'] === 'PS4') ? 'selected' : '' ?>>PlayStation 4</option>
                            <option value="PS5" <?= ($editData && $editData['platform'] === 'PS5') ? 'selected' : '' ?>>VIP PlayStation 5</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Kategori (Grup Game)</label>
                        <input type="text" name="kategori" value="<?= h($editData['kategori'] ?? '') ?>" placeholder="Contoh: Steam, Game House" required list="list-kategori" class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                        <datalist id="list-kategori">
                            <option value="Steam">
                            <option value="Game Online">
                            <option value="Game House">
                            <option value="Semua Game">
                            <option value="tools">
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Nama Game</label>
                        <input type="text" name="nama" value="<?= h($editData['nama'] ?? '') ?>" placeholder="Contoh: Valorant" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Tipe / Genre</label>
                        <input type="text" name="tipe" value="<?= h($editData['tipe'] ?? '') ?>" placeholder="Contoh: FPS / Online" required class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Path/URL Gambar</label>
                        <input type="text" name="gambar" value="<?= h($editData['gambar'] ?? '') ?>" placeholder="assets/gameonline/valorant.jpg" class="w-full bg-[#0f1218] border border-[#303541] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff8a24]">
                    </div>
                </div>

                <div class="flex gap-3 items-center mt-5">
                    <button type="submit" class="inline-flex items-center gap-2 bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-bold py-3 px-6 rounded-xl shadow-lg shadow-brand-accent/20 transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <?= $editData ? 'Perbarui Game' : 'Simpan Game' ?>
                    </button>
                    <?php if ($editData): ?>
                        <a href="kelola_game.php" class="inline-flex items-center gap-2 bg-[#252932] hover:bg-[#303541] border border-[#303541] text-white font-semibold py-3 px-6 rounded-xl transition-all">
                            Batal Edit
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- TABEL DAFTAR GAME -->
        <div class="bg-[#1a1d25] border border-[#303541] rounded-xl p-5 md:p-6">
            <h2 class="text-base font-bold mb-4 pb-3 border-b border-[#303541]">Daftar Katalog Game</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-sm">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-gray-400 border-b border-[#303541]">
                            <th class="text-left py-3 px-3 font-semibold" width="60">Gambar</th>
                            <th class="text-left py-3 px-3 font-semibold">Platform</th>
                            <th class="text-left py-3 px-3 font-semibold">Kategori</th>
                            <th class="text-left py-3 px-3 font-semibold">Nama Game</th>
                            <th class="text-left py-3 px-3 font-semibold">Tipe</th>
                            <th class="text-left py-3 px-3 font-semibold" width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($qGames->num_rows === 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-gray-500 italic py-10">Belum ada game yang ditambahkan.</td>
                            </tr>
                        <?php else: ?>
                            <?php while ($g = $qGames->fetch_assoc()):
                                $platformBadge = [
                                    'PC'  => 'bg-[#0e1a2b] text-[#7cb3ff] border border-[#2b5a9c]',
                                    'PS4' => 'bg-[#0e1f15] text-[#4ade80] border border-[#2c7a45]',
                                    'PS5' => 'bg-[#2a1530] text-[#e0aaff] border border-[#8b3a9c]',
                                ];
                                $badgeCls = $platformBadge[$g['platform']] ?? 'bg-[#252932] text-gray-300 border border-[#303541]';
                            ?>
                                <tr class="border-b border-[#252932] hover:bg-[#14171d] transition-colors">
                                    <td class="py-3 px-3">
                                        <img src="<?= h($g['gambar']) ?>" alt="" class="w-10 h-10 object-cover rounded-md border border-[#303541] bg-[#0f1218]">
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold <?= $badgeCls ?>"><?= h($g['platform']) ?></span>
                                    </td>
                                    <td class="py-3 px-3 text-gray-300"><?= h($g['kategori']) ?></td>
                                    <td class="py-3 px-3 font-semibold text-white"><?= h($g['nama']) ?></td>
                                    <td class="py-3 px-3 text-gray-400"><?= h($g['tipe']) ?></td>
                                    <td class="py-3 px-3">
                                        <div class="flex gap-2 items-center">
                                            <a href="kelola_game.php?edit=<?= (int)$g['id'] ?>" class="bg-[#0e1a2b] hover:bg-[#122540] text-[#7cb3ff] border border-[#2b5a9c] px-3 py-1.5 rounded-md text-xs font-bold transition-colors">Edit</a>
                                            <form method="post" onsubmit="return confirm('Yakin ingin menghapus game ini?');" class="m-0">
                                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                                <button type="submit" class="bg-[#2b1216] hover:bg-[#3a1a1e] text-[#ff9b9b] border border-[#c93636] px-3 py-1.5 rounded-md text-xs font-bold transition-colors cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

</body>
</html>