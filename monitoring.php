<?php
require_once __DIR__ . '/config/koneksi.php';

date_default_timezone_set('Asia/Jakarta');

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiahMonitoring($value) {
    return 'Rp' . number_format((float)$value, 0, ',', '.');
}

$kategori = [
    'PC' => 'PC Gaming',
    'PS4' => 'PlayStation 4',
    'VIP PS5' => 'Ruang VIP PS5',
];

$perangkat = [];
$ringkasan = [];

foreach ($kategori as $jenis => $label) {
    $perangkat[$jenis] = [];
    $ringkasan[$jenis] = [
        'Tersedia' => 0,
        'Digunakan' => 0,
        'Perawatan' => 0,
        'Lainnya' => 0,
    ];
}

$sql = "SELECT id, kode, nama, jenis, status, tarif_per_jam
        FROM perangkat
        ORDER BY
            CASE jenis
                WHEN 'PC' THEN 1
                WHEN 'PS4' THEN 2
                WHEN 'VIP PS5' THEN 3
                ELSE 4
            END,
            kode, id";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $jenis = $row['jenis'];
        $status = $row['status'];

        if (!isset($perangkat[$jenis])) {
            $perangkat[$jenis] = [];
            $ringkasan[$jenis] = [
                'Tersedia' => 0,
                'Digunakan' => 0,
                'Perawatan' => 0,
                'Lainnya' => 0,
            ];
            $kategori[$jenis] = $jenis;
        }

        $perangkat[$jenis][] = $row;

        if (isset($ringkasan[$jenis][$status]) &&
            $status !== 'Lainnya') {
            $ringkasan[$jenis][$status]++;
        } else {
            $ringkasan[$jenis]['Lainnya']++;
        }
    }
}

$totalSemua = 0;
$totalTersedia = 0;
$totalDigunakan = 0;
$totalPerawatan = 0;

foreach ($ringkasan as $angka) {
    $totalSemua += array_sum($angka);
    $totalTersedia += $angka['Tersedia'];
    $totalDigunakan += $angka['Digunakan'];
    $totalPerawatan += $angka['Perawatan'];
}

function kelasStatus($status) {
    if ($status === 'Tersedia') return 'available';
    if ($status === 'Digunakan') return 'occupied';
    if ($status === 'Perawatan') return 'maintenance';
    return 'unknown';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="10">
    <title>Monitoring Perangkat | Brave Gaming Space</title>
    <style>
        :root {
            --bg: #f4f6fa;
            --surface: #ffffff;
            --ink: #20242d;
            --muted: #687386;
            --line: #e4e8ef;
            --accent: #f29d25;
            --green: #167545;
            --red: #b83232;
            --amber: #956100;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--bg);
            color: var(--ink);
        }
        .topbar {
            background: #20242d;
            color: #fff;
            padding: 18px clamp(16px, 4vw, 54px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .brand { font-weight: 800; letter-spacing: .6px; }
        .topbar nav { display: flex; flex-wrap: wrap; gap: 14px; }
        .topbar a { color: #fff; text-decoration: none; font-size: 14px; }
        .topbar a:hover { color: var(--accent); }
        main { max-width: 1240px; margin: 0 auto; padding: 30px 18px 50px; }
        .heading {
            display: flex; justify-content: space-between; align-items: end;
            gap: 16px; flex-wrap: wrap; margin-bottom: 22px;
        }
        h1 { font-size: clamp(26px, 4vw, 36px); margin: 0 0 8px; }
        .muted { color: var(--muted); line-height: 1.6; margin: 0; }
        .refresh { font-size: 12px; color: var(--muted); }
        .summary {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px; margin-bottom: 30px;
        }
        .summary-card {
            background: var(--surface); border: 1px solid var(--line);
            border-radius: 13px; padding: 18px;
        }
        .summary-card span { display: block; color: var(--muted); font-size: 13px; }
        .summary-card strong { display: block; font-size: 29px; margin-top: 8px; }
        .section-title {
            display: flex; justify-content: space-between; align-items: center;
            gap: 12px; margin: 30px 0 14px;
        }
        .section-title h2 { font-size: 21px; margin: 0; }
        .count { color: var(--muted); font-size: 13px; }
        .devices {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
        }
        .device {
            background: var(--surface); border: 1px solid var(--line);
            border-radius: 12px; padding: 17px; min-width: 0;
            box-shadow: 0 4px 14px rgba(25, 35, 55, .035);
        }
        .device-head { display: flex; justify-content: space-between; gap: 10px; align-items: start; }
        .device h3 { margin: 0 0 7px; font-size: 17px; overflow-wrap: anywhere; }
        .code { font-size: 12px; color: var(--muted); }
        .badge {
            flex-shrink: 0; border-radius: 20px; padding: 6px 9px;
            font-size: 11px; font-weight: 700;
        }
        .available { background: #e2f5e9; color: var(--green); }
        .occupied { background: #ffe8e8; color: var(--red); }
        .maintenance { background: #fff0d2; color: var(--amber); }
        .unknown { background: #eceff3; color: #505b6c; }
        .device-foot {
            display: flex; justify-content: space-between; align-items: center;
            gap: 8px; margin-top: 19px; padding-top: 13px;
            border-top: 1px solid var(--line);
        }
        .price-label { font-size: 12px; color: var(--muted); }
        .price { font-weight: 800; font-size: 15px; }
        .empty {
            grid-column: 1 / -1; background: white; border: 1px dashed #cbd2dd;
            padding: 24px; border-radius: 12px; color: var(--muted);
        }
        .legend { display: flex; flex-wrap: wrap; gap: 12px; margin: 20px 0; }
        .legend span { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); }
        .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
        footer { text-align: center; color: var(--muted); padding: 22px 12px; font-size: 12px; }
        @media (max-width: 850px) {
            .summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .devices { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 540px) {
            .devices { grid-template-columns: 1fr; }
            .summary-card { padding: 14px; }
            .summary-card strong { font-size: 24px; }
            .topbar nav { gap: 10px; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">BRAVE GAMING SPACE</div>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="monitoring.php">Monitoring</a>
        <a href="admin/login.php">Admin</a>
    </nav>
</header>

<main>
    <div class="heading">
        <div>
            <h1>Monitoring Perangkat</h1>
            <p class="muted">Pantau ketersediaan PC, PS4, dan ruang VIP PS5 secara langsung dari data sistem.</p>
        </div>
        <div class="refresh">Pembaruan otomatis setiap 10 detik</div>
    </div>

    <section class="summary" aria-label="Ringkasan status perangkat">
        <div class="summary-card">
            <span>Total perangkat</span>
            <strong><?= $totalSemua ?></strong>
        </div>
        <div class="summary-card">
            <span>Tersedia</span>
            <strong><?= $totalTersedia ?></strong>
        </div>
        <div class="summary-card">
            <span>Sedang digunakan</span>
            <strong><?= $totalDigunakan ?></strong>
        </div>
        <div class="summary-card">
            <span>Perawatan</span>
            <strong><?= $totalPerawatan ?></strong>
        </div>
    </section>

    <div class="legend">
        <span><i class="dot" style="background:#21854f"></i>Tersedia</span>
        <span><i class="dot" style="background:#c83b3b"></i>Digunakan</span>
        <span><i class="dot" style="background:#e5a126"></i>Perawatan</span>
    </div>

    <?php foreach ($kategori as $jenis => $label): ?>
        <?php $items = $perangkat[$jenis] ?? []; ?>
        <section>
            <div class="section-title">
                <h2><?= h($label) ?></h2>
                <span class="count"><?= count($items) ?> perangkat</span>
            </div>

            <div class="devices">
                <?php if (!$items): ?>
                    <div class="empty">
                        Belum ada data perangkat untuk kategori <?= h($label) ?>.
                        Periksa nilai kolom <code>jenis</code> di tabel perangkat.
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                            $status = (string)$item['status'];
                            $kelas = kelasStatus($status);
                            $nama = trim((string)($item['nama'] ?? ''));
                            if ($nama === '') {
                                $nama = $item['kode'] ?: ($label . ' #' . $item['id']);
                            }
                        ?>
                        <article class="device">
                            <div class="device-head">
                                <div>
                                    <h3><?= h($nama) ?></h3>
                                    <div class="code">Kode: <?= h($item['kode'] ?: '-') ?></div>
                                </div>
                                <span class="badge <?= h($kelas) ?>"><?= h($status) ?></span>
                            </div>
                            <div class="device-foot">
                                <div class="price-label">Tarif per jam</div>
                                <div class="price"><?= rupiahMonitoring($item['tarif_per_jam']) ?></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</main>

<footer>
    &copy; <?= date('Y') ?> Brave Gaming Space · Monitoring perangkat
</footer>
</body>
</html>
