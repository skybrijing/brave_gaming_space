<?php
session_start();

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/booking_init.php';
require_once __DIR__ . '/admin/harga.php';   // rupiah(), hitungBiayaSesi()
require_once __DIR__ . '/config/pengaturan_vip.php';

date_default_timezone_set('Asia/Jakarta');

// ====== PENGATURAN ======
const WA_ADMIN = '6281234567890';
const MAKS_DURASI = 6;
const RENTANG_HARI = 7;
const JEDA_MINIMAL = 1800;
const MAKS_MENUNGGU_PER_HP = 2;

// ====== VARIABEL NAVBAR ======
$navActive = 'booking';
$navBase   = '';

siapkanTabelBooking($conn);

// ====== STATUS AKTIF/NONAKTIF BOOKING VIP ======
siapkanTabelPengaturanVip($conn);
$pengaturanVip  = getPengaturanVip($conn);
$vipAktif       = (int) $pengaturanVip['booking_vip_aktif'] === 1;
$pesanNonaktif  = trim((string)($pengaturanVip['pesan_nonaktif'] ?? ''))
                  ?: 'Booking VIP akan segera tersedia kembali. Silakan cek halaman ini beberapa saat lagi.';

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

$NAMA_HARI  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$NAMA_BULAN = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
function tglIndo($ymd) {
    global $NAMA_HARI, $NAMA_BULAN;
    $t = strtotime($ymd);
    return $NAMA_HARI[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . $NAMA_BULAN[(int)date('n', $t)];
}

// Ruang VIP = perangkat yang jenis/namanya mengandung "VIP"
$vipList = [];
$res = $conn->query("SELECT id, kode, nama, jenis FROM perangkat ORDER BY kode, id");
while ($r = $res->fetch_assoc()) {
    if (preg_match('/VIP/i', $r['jenis'] . ' ' . $r['nama'])) $vipList[(int)$r['id']] = $r;
}
$kapasitas = count($vipList);

if (empty($_SESSION['csrf_user'])) $_SESSION['csrf_user'] = bin2hex(random_bytes(32));

$sukses = $_SESSION['bk_sukses'] ?? null;
$error  = $_SESSION['bk_error'] ?? '';
$lama   = $_SESSION['bk_lama'] ?? [];
unset($_SESSION['bk_sukses'], $_SESSION['bk_error'], $_SESSION['bk_lama']);

$hariList = [];
for ($i = 0; $i < RENTANG_HARI; $i++) $hariList[] = date('Y-m-d', strtotime("today +$i day"));

// ===================== PROSES BOOKING =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kapasitas > 0) {
    // ✅ BLOKIR POST KETIKA VIP DINONAKTIFKAN (server-side guard)
    if (!$vipAktif) {
        $_SESSION['bk_error'] = 'Booking VIP sedang dinonaktifkan sementara. ' . $pesanNonaktif;
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    $dalamTransaksi = false;
    try {
        if (!hash_equals($_SESSION['csrf_user'], $_POST['csrf'] ?? '')) {
            throw new Exception('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
        }
        if (!empty($_POST['website'])) {
            throw new Exception('Permintaan ditolak.');
        }
        if (isset($_SESSION['bk_terakhir']) && time() - $_SESSION['bk_terakhir'] < 20) {
            throw new Exception('Mohon tunggu sebentar sebelum mengirim booking lagi.');
        }

        $nama    = trim($_POST['nama_pelanggan'] ?? '');
        $hp      = trim($_POST['no_hp'] ?? '');
        $tanggal = $_POST['tanggal'] ?? '';
        $jam     = filter_input(INPUT_POST, 'jam', FILTER_VALIDATE_INT);
        $durasi  = filter_input(INPUT_POST, 'durasi', FILTER_VALIDATE_INT);
        $catatan = trim($_POST['catatan'] ?? '');

        $lama = ['nama_pelanggan' => $nama, 'no_hp' => $hp, 'catatan' => $catatan];

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) throw new Exception('Nama harus 2–100 karakter.');
        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $hp)) throw new Exception('Nomor HP tidak valid.');
        if (!in_array($tanggal, $hariList, true)) throw new Exception('Tanggal tidak valid.');
        if ($jam === false || $jam === null || $jam < 0 || $jam > 23) throw new Exception('Pilih jam mulai terlebih dahulu.');
        if (!$durasi || $durasi < 1 || $durasi > MAKS_DURASI) throw new Exception('Durasi harus 1–' . MAKS_DURASI . ' jam.');
        if (mb_strlen($catatan) > 255) throw new Exception('Catatan maksimal 255 karakter.');

        $tsMulai   = strtotime($tanggal . ' ' . sprintf('%02d:00:00', $jam));
        $tsSelesai = $tsMulai + $durasi * 3600;

        if ($tsMulai < time() + JEDA_MINIMAL) throw new Exception('Jam tersebut sudah terlalu dekat atau lewat. Pilih jam berikutnya.');
        if ($tsSelesai > strtotime('today +' . (RENTANG_HARI + 1) . ' day')) throw new Exception('Booking melewati batas jadwal yang tersedia.');

        $mulai   = date('Y-m-d H:i:s', $tsMulai);
        $selesai = date('Y-m-d H:i:s', $tsSelesai);
        $hpBersih = preg_replace('/\D/', '', $hp);

        $conn->begin_transaction();
        $dalamTransaksi = true;

        $ruang = reset($vipList);
        $perangkatId = (int)$ruang['id'];
        $stmt = $conn->prepare("SELECT id FROM perangkat WHERE id = ? FOR UPDATE");
        $stmt->bind_param('i', $perangkatId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS n FROM booking_vip
             WHERE status = 'Menunggu' AND waktu_selesai > NOW()
               AND REPLACE(REPLACE(REPLACE(no_hp,'-',''),' ',''),'+','') = ?"
        );
        $stmt->bind_param('s', $hpBersih);
        $stmt->execute();
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
        if ($jumlah >= MAKS_MENUNGGU_PER_HP) {
            throw new Exception('Nomor ini masih punya ' . MAKS_MENUNGGU_PER_HP . ' booking yang menunggu konfirmasi. Mohon tunggu konfirmasi admin.');
        }

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS n FROM booking_vip
             WHERE status IN ('Menunggu','Dipesan')
               AND waktu_mulai < ? AND waktu_selesai > ?"
        );
        $stmt->bind_param('ss', $selesai, $mulai);
        $stmt->execute();
        $bentrok = (int)$stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
        if ($bentrok >= $kapasitas) {
            throw new Exception('Maaf, jadwal tersebut baru saja dipesan orang lain. Silakan pilih jam lain.');
        }

        $estimasi  = hitungBiayaSesi('PS5', $mulai, $selesai, 0);
        $catatanDb = $catatan === '' ? null : $catatan;

        $stmt = $conn->prepare(
            "INSERT INTO booking_vip
             (perangkat_id, nama_pelanggan, no_hp, waktu_mulai, waktu_selesai,
              durasi_jam, estimasi_biaya, catatan, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
        );
        $stmt->bind_param('issssids', $perangkatId, $nama, $hp, $mulai, $selesai,
                          $durasi, $estimasi, $catatanDb);
        $stmt->execute();
        $idBaru = $stmt->insert_id;
        $stmt->close();

        $conn->commit();
        $dalamTransaksi = false;

        $ringkas = tglIndo($tanggal) . ', ' . sprintf('%02d.00', $jam) . '–' . date('H.i', $tsSelesai)
                 . ' (' . $durasi . ' jam)';
        $pesanWA = "Halo Brave Gaming Space, saya $nama ingin konfirmasi booking VIP "
                 . "dengan kode BVIP-$idBaru: $ringkas.";

        $_SESSION['bk_terakhir'] = time();
        $_SESSION['bk_sukses'] = [
            'kode'     => 'BVIP-' . $idBaru,
            'ringkas'  => $ringkas,
            'estimasi' => rupiah($estimasi),
            'wa'       => 'https://wa.me/' . WA_ADMIN . '?text=' . rawurlencode($pesanWA),
        ];
        $lama = [];
    } catch (Throwable $e) {
        if (!empty($dalamTransaksi)) @$conn->rollback();
        $_SESSION['bk_error'] = $e->getMessage();
        $_SESSION['bk_lama']  = $lama;
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// ===================== DATA KETERSEDIAAN =====================
$awal  = date('Y-m-d 00:00:00');
$akhir = date('Y-m-d 00:00:00', strtotime('today +' . RENTANG_HARI . ' day'));

$terisi = [];
if ($kapasitas > 0) {
    $stmt = $conn->prepare(
        "SELECT waktu_mulai, waktu_selesai FROM booking_vip
         WHERE status IN ('Menunggu','Dipesan')
           AND waktu_selesai > ? AND waktu_mulai < ?"
    );
    $stmt->bind_param('ss', $awal, $akhir);
    $stmt->execute();
    $rs = $stmt->get_result();
    while ($b = $rs->fetch_assoc()) {
        for ($t = strtotime($b['waktu_mulai']); $t < strtotime($b['waktu_selesai']); $t += 3600) {
            $k = date('Y-m-d H', $t);
            $terisi[$k] = ($terisi[$k] ?? 0) + 1;
        }
    }
    $stmt->close();
}

$slot = [];
$batasLewat = time() + JEDA_MINIMAL;
foreach ($hariList as $tgl) {
    for ($j = 0; $j < 24; $j++) {
        $ts = strtotime($tgl . ' ' . sprintf('%02d:00:00', $j));
        $penuh = (($terisi[$tgl . ' ' . sprintf('%02d', $j)] ?? 0) >= max(1, $kapasitas));
        $slot[] = ($ts >= $batasLewat && !$penuh) ? 1 : 0;
    }
}
$labelHari = array_map('tglIndo', $hariList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Booking Ruang VIP | Brave Gaming Space</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#111318;color:#f4f4f5;font-family:Arial,sans-serif;line-height:1.6}
a{color:inherit}

.bk-wrap{max-width:980px;margin:0 auto;padding:24px 18px 60px}
h1{font-size:clamp(28px,4vw,40px);margin-bottom:6px}
.bk-sub{color:#b9bec9;margin-bottom:22px}
.bk-info{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px}
.bk-info span{padding:6px 14px;border-radius:20px;background:#1c2029;border:1px solid #303541;font-size:14px}
.bk-card{background:#1c2029;border:1px solid #303541;border-radius:16px;padding:24px;margin-bottom:22px}
.bk-card h2{font-size:20px;margin-bottom:14px;color:#ff9b45}
.bk-alert{padding:14px 16px;border-radius:10px;margin-bottom:20px}
.bk-alert.err{background:#3a1d20;color:#ffb3b3;border:1px solid #7a2c33}
.bk-ok{background:#16301f;border:1px solid #2c7a45;border-radius:14px;padding:22px;margin-bottom:22px}
.bk-ok h2{color:#4ade80;margin-bottom:8px}
.bk-kode{display:inline-block;margin:6px 0;padding:6px 14px;border-radius:8px;background:#0e1f15;font-size:20px;font-weight:bold;letter-spacing:.06em}

.bk-days{display:flex;gap:8px;overflow-x:auto;padding-bottom:6px}
.bk-day{flex:0 0 auto;min-width:92px;padding:10px 12px;border-radius:10px;border:1px solid #303541;background:#151820;color:#f4f4f5;cursor:pointer;text-align:center;font:inherit;font-size:13px; transition: all 0.2s;}
.bk-day strong{display:block;font-size:15px}
.bk-day.aktif{background:#ff8a24;color:#171717;border-color:#ff8a24}

.bk-hours{display:grid;grid-template-columns:repeat(auto-fill,minmax(78px,1fr));gap:8px;margin-top:14px}
.bk-hour{padding:10px 0;border-radius:8px;border:1px solid #303541;background:#151820;color:#f4f4f5;cursor:pointer;font:inherit;font-size:14px; transition: all 0.2s;}
.bk-hour:hover:not(:disabled){border-color:#ff8a24}
.bk-hour.dipilih{background:#ff8a24;color:#171717;border-color:#ff8a24;font-weight:bold}
.bk-hour:disabled{opacity:.3;cursor:not-allowed;text-decoration:line-through}
.bk-legend{display:flex;gap:16px;flex-wrap:wrap;font-size:12px;color:#b9bec9;margin-top:12px}
.bk-legend i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:5px;vertical-align:-1px}

.bk-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-top:10px}
.bk-form .penuh{grid-column:1/-1}
label{display:block;font-size:13px;font-weight:bold;margin-bottom:8px; color:#e4e4e7;}
input,select,textarea{width:100%;padding:12px;border-radius:8px;border:1px solid #303541;background:#151820;color:#f4f4f5;font:inherit; transition: border-color 0.2s, box-shadow 0.2s;}
input:focus,select:focus,textarea:focus{outline:none; border-color:#ff8a24; box-shadow:0 0 0 1px #ff8a24;}
input:-webkit-autofill,
input:-webkit-autofill:hover, 
input:-webkit-autofill:focus, 
input:-webkit-autofill:active{
    -webkit-box-shadow: 0 0 0 30px #151820 inset !important;
    -webkit-text-fill-color: #f4f4f5 !important;
    transition: background-color 5000s ease-in-out 0s;
}
input::placeholder, textarea::placeholder { color: #6b7280; }

.hp{position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden}
.bk-ringkas{margin-top:18px;padding:14px 16px;border-radius:10px;background:#151820;border:1px dashed #ff8a24;font-size:15px; color:#e4e4e7;}
.bk-btn{display:inline-block;margin-top:18px;padding:13px 24px;border:0;border-radius:8px;background:#ff8a24;color:#171717;font-weight:bold;font-size:16px;cursor:pointer;text-decoration:none; transition: background 0.2s;}
.bk-btn:hover{background:#ffab60}
.bk-btn:disabled{opacity:.45;cursor:not-allowed}
.bk-btn.wa{background:#25D366}
.bk-harga{list-style:none;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
.bk-harga li{display:flex;justify-content:space-between;gap:10px;padding:10px 14px;border-radius:8px;background:#151820;border:1px solid #303541;font-size:14px}
.bk-note{color:#b9bec9;font-size:13px;margin-top:14px}
</style>
</head>
<body>

<?php include __DIR__ . '/navbar.php'; ?>

<div class="bk-wrap">
    <h1>Booking Ruang VIP</h1>
    <p class="bk-sub">TV 50 inci, sofa 3 tempat duduk, dan Netflix. Pesan jadwalmu untuk <?= RENTANG_HARI ?> hari ke depan.</p>

    <div class="bk-info">
        <span>PS5 · Ruang Privat</span>
        <span>Durasi 1–<?= MAKS_DURASI ?> jam</span>
        <span>Konfirmasi via WhatsApp</span>
    </div>

    <?php if ($sukses): ?>
        <div class="bk-ok">
            <h2>Booking terkirim!</h2>
            <p>Kode booking kamu:</p>
            <div class="bk-kode"><?= h($sukses['kode']) ?></div>
            <p><?= h($sukses['ringkas']) ?> · Estimasi <?= h($sukses['estimasi']) ?></p>
            <p class="bk-note" style="color:#bfe9cd">
                Status: <strong>menunggu konfirmasi admin</strong>. Jadwal sudah ditahan untukmu.
                Kirim kode ini lewat WhatsApp agar bookingmu segera dikonfirmasi.
            </p>
            <a class="bk-btn wa" href="<?= h($sukses['wa']) ?>" target="_blank" rel="noopener">Konfirmasi via WhatsApp</a>
        </div>
    <?php endif; ?>

    <?php if ($error): ?><div class="bk-alert err"><?= h($error) ?></div><?php endif; ?>

    <?php if ($kapasitas === 0): ?>
        <div class="bk-alert err">Booking online belum tersedia. Silakan hubungi kami lewat WhatsApp.</div>
    <?php elseif (!$vipAktif): ?>
        <!-- ✅ Peringatan saat Booking VIP dinonaktifkan admin -->
        <div class="bk-alert err" style="background:#3a1d20;border:1px solid #7a2c33;color:#ffb3b3;border-radius:10px;padding:18px;margin-bottom:20px;">
            <h2 style="margin:0 0 8px;color:#ff9b9b;font-size:19px;">⚠️ Booking VIP Sementara Dinonaktifkan</h2>
            <p style="margin:0;"><?= h($pesanNonaktif) ?></p>
        </div>
    <?php else: ?>

    <form method="post" id="formBooking" autocomplete="on">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_user']) ?>">
        <input type="hidden" name="tanggal" id="inTanggal" value="<?= h($hariList[0]) ?>">
        <input type="hidden" name="jam" id="inJam" value="">
        <div class="hp" aria-hidden="true">
            <label>Website</label>
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="bk-card">
            <h2>1. Pilih tanggal &amp; jam mulai</h2>
            <div class="bk-days" id="barisHari"></div>
            <div class="bk-hours" id="gridJam"></div>
            <div class="bk-legend">
                <span><i style="background:#151820;border:1px solid #303541"></i>Tersedia</span>
                <span><i style="background:#ff8a24"></i>Dipilih</span>
                <span><i style="background:#151820;opacity:.3"></i>Terisi / lewat</span>
            </div>
        </div>

        <div class="bk-card">
            <h2>2. Durasi &amp; data diri</h2>
            <div class="bk-form">
                <div>
                    <label for="durasi">Durasi</label>
                    <select name="durasi" id="durasi">
                        <?php for ($d = 1; $d <= MAKS_DURASI; $d++): ?>
                            <option value="<?= $d ?>"><?= $d ?> jam</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label for="nama">Nama</label>
                    <input id="nama" name="nama_pelanggan" maxlength="100" required value="<?= h($lama['nama_pelanggan'] ?? '') ?>" placeholder="Masukkan nama">
                </div>
                <div>
                    <label for="hp">No. HP / WhatsApp</label>
                    <input id="hp" name="no_hp" inputmode="tel" maxlength="20" placeholder="08xxxxxxxxxx" required value="<?= h($lama['no_hp'] ?? '') ?>">
                </div>
            </div>

            <div class="bk-ringkas" id="ringkas">Pilih jam mulai terlebih dahulu.</div>
            <button class="bk-btn" id="btnKirim" type="submit" disabled>Kirim Booking</button>
            <p class="bk-note">Booking baru berstatus <strong>Menunggu</strong> sampai dikonfirmasi admin. Pembayaran dilakukan di tempat.</p>
        </div>
    </form>

    <?php endif; ?>

    <!-- Daftar harga tetap tampil sebagai info, baik aktif maupun nonaktif -->
    <?php if ($kapasitas > 0): ?>
    <div class="bk-card">
        <h2>Daftar harga PS5 VIP</h2>
        <ul class="bk-harga">
            <?php foreach (paketReguler('PS5') as $jam => $harga): ?>
                <li><span><?= (int)$jam ?> jam</span><strong><?= rupiah($harga) ?></strong></li>
            <?php endforeach; ?>
            <li><span>After Work (16.00–19.00)</span><strong><?= rupiah(hargaAfterWork('PS5')) ?>/jam</strong></li>
            <li><span>Late Night (22.00–06.00)</span><strong><?= rupiah(hargaLateNight('PS5')) ?>/jam</strong></li>
        </ul>
        <p class="bk-note">Total akhir dihitung saat sesi selesai, sesuai promo yang berlaku.</p>
    </div>
    <?php endif; ?>
</div>

<?php if ($kapasitas > 0 && $vipAktif): ?>
<script>
(function () {
    var HARI    = <?= json_encode($hariList) ?>;
    var LABEL   = <?= json_encode($labelHari) ?>;
    var SLOT    = <?= json_encode($slot) ?>;
    var MAKS    = <?= (int)MAKS_DURASI ?>;

    var hariAktif = 0, jamDipilih = null;

    var barisHari = document.getElementById('barisHari');
    var gridJam   = document.getElementById('gridJam');
    var inTanggal = document.getElementById('inTanggal');
    var inJam     = document.getElementById('inJam');
    var selDurasi = document.getElementById('durasi');
    var ringkas   = document.getElementById('ringkas');
    var btnKirim  = document.getElementById('btnKirim');

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tersedia(idx) { return idx >= 0 && idx < SLOT.length && SLOT[idx] === 1; }

    function durasiMaks(idx) {
        var n = 0;
        while (n < MAKS && tersedia(idx + n)) n++;
        return n;
    }

    function gambarHari() {
        barisHari.innerHTML = '';
        HARI.forEach(function (tgl, i) {
            var parts = LABEL[i].split(', ');
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'bk-day' + (i === hariAktif ? ' aktif' : '');
            b.innerHTML = '<strong></strong><span></span>';
            b.querySelector('strong').textContent = parts[0] + (i === 0 ? ' (hari ini)' : '');
            b.querySelector('span').textContent = parts[1];
            b.addEventListener('click', function () {
                hariAktif = i; jamDipilih = null;
                gambarHari(); gambarJam(); perbarui();
            });
            barisHari.appendChild(b);
        });
    }

    function gambarJam() {
        gridJam.innerHTML = '';
        for (var j = 0; j < 24; j++) {
            (function (j) {
                var idx = hariAktif * 24 + j;
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'bk-hour' + (jamDipilih === j ? ' dipilih' : '');
                b.textContent = pad(j) + '.00';
                b.disabled = !tersedia(idx);
                b.addEventListener('click', function () {
                    jamDipilih = j;
                    gambarJam(); perbarui();
                });
                gridJam.appendChild(b);
            })(j);
        }
    }

    function perbarui() {
        inTanggal.value = HARI[hariAktif];
        inJam.value = jamDipilih === null ? '' : jamDipilih;

        if (jamDipilih === null) {
            Array.prototype.forEach.call(selDurasi.options, function (o) { o.disabled = false; });
            ringkas.textContent = 'Pilih jam mulai terlebih dahulu.';
            btnKirim.disabled = true;
            return;
        }

        var maks = durasiMaks(hariAktif * 24 + jamDipilih);
        Array.prototype.forEach.call(selDurasi.options, function (o) {
            o.disabled = parseInt(o.value, 10) > maks;
        });
        if (parseInt(selDurasi.value, 10) > maks) selDurasi.value = String(Math.max(1, maks));

        var d = parseInt(selDurasi.value, 10);
        var akhir = (jamDipilih + d) % 24;
        var lintas = (jamDipilih + d) >= 24;
        ringkas.textContent = LABEL[hariAktif] + ' · ' + pad(jamDipilih) + '.00–' + pad(akhir) + '.00'
            + (lintas ? ' (hari berikutnya)' : '') + ' · ' + d + ' jam';
        btnKirim.disabled = false;
    }

    selDurasi.addEventListener('change', perbarui);

    gambarHari(); gambarJam(); perbarui();
})();
</script>
<?php endif; ?>
</body>
</html>