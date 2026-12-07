<?php
require_once __DIR__ . "/config/koneksi.php";
require_once __DIR__ . "/config/pengaturan_vip.php";
require_once __DIR__ . '/config/pengaturan_perawatan.php';


$infoPerawatan = getInfoPerawatanPelanggan($conn);

/* ===== Variabel untuk navbar ===== */
$navActive = 'beranda';
$navBase   = '';

siapkanTabelPengaturanVip($conn);
$pengaturanVip = getPengaturanVip($conn);
$vipAktif      = (int) $pengaturanVip['booking_vip_aktif'] === 1;
$pesanNonaktif = trim((string)($pengaturanVip['pesan_nonaktif'] ?? ''))
                 ?: 'Booking VIP akan segera tersedia kembali.';

$sql = "SELECT jenis, status, COUNT(*) AS jumlah
        FROM perangkat
        GROUP BY jenis, status";
$result = $conn->query($sql);
$ringkasan = [];
while ($row = $result->fetch_assoc()) {
    $ringkasan[$row['jenis']][$row['status']] = (int) $row['jumlah'];
}

if (!function_exists('jumlahStatus')) {
    function jumlahStatus($data, $jenis, $status) {
        return $data[$jenis][$status] ?? 0;
    }
}
if (!function_exists('h')) {
    function h($v) {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$daftarGameDb = ['PC' => [], 'PS4' => [], 'PS5' => []];
$checkTabel = $conn->query("SHOW TABLES LIKE 'katalog_game'");
if ($checkTabel && $checkTabel->num_rows > 0) {
    $qKatalog = $conn->query("SELECT * FROM katalog_game ORDER BY platform, kategori, nama");
    if ($qKatalog) {
        while ($row = $qKatalog->fetch_assoc()) {
            $p = $row['platform'];
            $kat = $row['kategori'];
            if (isset($daftarGameDb[$p])) {
                $daftarGameDb[$p][$kat][] = [
                    $row['nama'],
                    $row['tipe'],
                    $row['gambar']
                ];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Brave Gaming Space | Warnet & Rental PS</title>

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

    <link rel="stylesheet" href="style.css?v=20261016">
    <style>

        *, *::before, *::after{box-sizing:border-box}
        html{-webkit-text-size-adjust:100%}
        body{overflow-x:hidden; margin:0; font-family:Arial,sans-serif; background-color: #14171d; color: #fff;}
        img{max-width:100%;height:auto}

        .section { padding: 60px 5%; }
        .section h2 { margin-bottom: 10px; }
        .section-desc { margin-bottom: 30px; color: #b9bec9; }

        .hg-lane-title { margin-top: 40px; margin-bottom: 20px; }
        .hg-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        .hg-card { padding: 24px; border-radius: 16px; display: flex; flex-direction: column; }
        .hg-rows { list-style: none; padding: 0; margin: 15px 0; }
        .hg-rows li { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,.08); }
        .hg-rows li:last-child { border-bottom: none; }
        .hg-hemat { display: inline-block; font-size: 12px; padding: 4px 10px; border-radius: 20px; margin-top: auto; text-align: center; }

        .hg-promo {
            position: relative;
            background: #1a1a2e !important;
            border: 1px dashed #f0a52b !important;
            padding: 24px !important;
        }
        .hg-promo .hg-label {
            color: #f0a52b; font-weight: bold; font-size: 12px;
            margin-bottom: 10px; display: inline-block; padding: 3px 10px;
            background: rgba(240, 165, 43, 0.12); border-radius: 20px;
            letter-spacing: 0.05em;
        }
        .hg-promo .hg-nama { margin: 0 0 8px !important; font-size: 20px !important; line-height: 1.3; color: #f4f4f5; }
        .hg-promo .hg-jam { color: #b9bec9; font-size: 13px; margin: 0 0 14px !important; padding-bottom: 14px; border-bottom: 1px solid rgba(255,255,255,.08); }
        .hg-promo .hg-rows { margin: 0 !important; }
        .hg-promo .hg-rows li { padding: 10px 0; font-size: 14px; align-items: center; }
        .hg-promo .hg-rows li:last-child { border-bottom: none; }
        .hg-promo .hg-rows li span { color: #d8dde8; }
        .hg-promo .hg-rows li strong { color: #4ade80; font-size: 15px; white-space: nowrap; }
        .hg-promo .hg-rows li strong small { font-size: 11px; color: #b9bec9; font-weight: 400; margin-left: 2px; }

        .hero#beranda {
            display: grid !important;
            grid-template-columns: 1.2fr 1fr !important;
            gap: 40px !important;
            align-items: center !important;
            text-align: left !important;
            padding: 60px 5% !important;
            max-width: 1200px;
            margin: 0 auto;
        }
        .hero#beranda .hero-content { min-width: 0; }
        .hero#beranda .hero-content h1,
        .hero#beranda .hero-content p { text-align: left; }
        .hero#beranda .hero-content h1 { font-size: 48px; line-height: 1.15; margin: 0 0 20px; letter-spacing: -0.02em; }
        .hero#beranda .hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
        .hero#beranda .hero-actions .btn { margin: 0; }
        .hero#beranda .hero-logo { display: flex; justify-content: center; align-items: center; }
        .hero#beranda .hero-logo img { width: 100%; max-width: 350px; height: auto; filter: drop-shadow(0 10px 30px rgba(255,138,36,.35)); }

        .btn-detail{position:relative;z-index:5;pointer-events:auto !important;cursor:pointer; margin-top: auto;}
        .modal-fasilitas{display:none !important;position:fixed !important;inset:0 !important;z-index:99999 !important;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.75);opacity:1 !important;visibility:visible !important;}
        .modal-fasilitas.show{display:flex !important}
        .modal-box{position:relative;width:100%;max-width:460px;max-height:90vh;overflow-y:auto;padding:28px 24px;border-radius:14px;background:#1a1a2e;color:#fff;box-shadow:0 10px 40px rgba(0,0,0,.5);}
        .modal-box h2{margin:0 0 12px}
        .modal-box ul{margin:12px 0 0;padding-left:20px;line-height:1.8}

        .modal-close{
            position:absolute; top:6px; right:6px; background:none; border:0;
            color:inherit; font-size:28px; line-height:1; cursor:pointer;
            padding:12px; min-width:44px; min-height:44px;
            display:flex; align-items:center; justify-content:center;
            border-radius:10px; transition:background .2s ease;
        }
        .modal-close:hover, .modal-close:focus-visible{background:rgba(255,255,255,.1);}

        .game-search{display:block;width:100%;max-width:100%; padding: 12px 14px; border-radius: 8px; border: none; background: #252932; color: #fff; margin-bottom: 20px;}

        .game-accordion{display:flex;flex-direction:column;gap:12px;margin-top:18px;}
        .game-acc-item{background:#1a1a2e;border:1px solid rgba(255,255,255,.12);border-radius:12px;overflow:hidden;transition:border-color .2s, box-shadow .2s;}
        .game-acc-item:hover{border-color:rgba(255,255,255,.25)}
        .game-acc-item[open]{border-color:#16834a;box-shadow:0 4px 20px rgba(22,131,74,.15);}
        .game-acc-item summary{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;cursor:pointer;font-weight:bold;font-size:16px;list-style:none;user-select:none;}
        .game-acc-item summary::-webkit-details-marker{display:none}
        .game-acc-item summary::marker{display:none;content:''}
        .game-acc-title{display:flex;align-items:center;gap:10px;}
        .game-acc-icon{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#16834a;color:#fff;font-size:11px;font-weight:bold;line-height:1;transition:transform .3s ease, background .3s ease;flex-shrink:0;}
        .game-acc-item[open] .game-acc-icon{transform:rotate(180deg);background:#c93636;}
        .game-acc-item .game-list{padding:0 20px 16px;margin:0; list-style: none;}
        .game-acc-item .game-item{border-bottom:1px solid rgba(255,255,255,.06);}
        .game-acc-item .game-item:last-child{border-bottom:0}

        .game-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; }
        .game-group h3 { margin-bottom: 15px; }
        .game-list { list-style: none; padding: 0; }

        .game-item { display: flex !important; align-items: center !important; gap: 12px; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,.06); }
        .game-img { width: 45px; height: 45px; object-fit: cover; border-radius: 6px; background-color: #2a2d35; flex-shrink: 0; border: 1px solid rgba(255,255,255,.1); }
        .game-info { display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 0; }
        .game-nama { font-weight: bold; font-size: 14px; color: #f4f4f5; }
        .game-tipe { font-size: 12px; color: #8892a4; }
        .game-kosong { color: #8892a4; font-style: italic; padding: 12px 0; }

        .btn:focus-visible,
        .btn-detail:focus-visible,
        .menu-cta-btn:focus-visible,
        .kontak-card:focus-visible {
            outline: 2px solid #f59e0b;
            outline-offset: 3px;
        }

        /* ===== MENU VISUAL (EMOJI ONLY, BESAR & CENTER) ===== */
        .menu-section { background: transparent; }

        .highlight-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 32px;
        }

        .highlight-card {
            position: relative;
            aspect-ratio: 4 / 5;
            border-radius: 20px;
            overflow: hidden;
            cursor: pointer;
            border: 1px solid #303541;
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            gap: 16px;
            text-align: center;
        }

        .menu-item-1 { background: linear-gradient(160deg, #3a1f0a 0%, #2a1530 100%); }
        .menu-item-2 { background: linear-gradient(160deg, #1a2a15 0%, #0f1e3a 100%); }
        .menu-item-3 { background: linear-gradient(160deg, #3a2a0a 0%, #1a1a2e 100%); }
        .menu-item-4 { background: linear-gradient(160deg, #2a1530 0%, #0f1e3a 100%); }

        .highlight-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.6);
            border-color: #ff8a24;
        }

        /* ✅ Emoji BESAR & CENTER */
        .menu-emoji {
            font-size: 140px;
            line-height: 1;
            filter: drop-shadow(0 12px 32px rgba(0, 0, 0, 0.6));
            transition: transform 0.4s ease;
            user-select: none;
        }

        .highlight-card:hover .menu-emoji {
            transform: scale(1.1) rotate(-5deg);
        }

        .highlight-tag {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 3;
            background: #c93636;
            color: #fff;
            font-size: 11px;
            font-weight: bold;
            padding: 5px 12px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.4);
        }

        /* ✅ Teks di bawah emoji, tetap center */
        .highlight-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            width: 100%;
        }

        .highlight-content h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 900;
            color: #ffffff;
            line-height: 1.25;
            letter-spacing: -0.01em;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.6);
        }

        .highlight-price {
            display: inline-block;
            font-size: 15px;
            font-weight: 900;
            color: #ff8a24;
            background: rgba(255, 138, 36, 0.15);
            border: 1px solid rgba(255, 138, 36, 0.4);
            padding: 5px 14px;
            border-radius: 20px;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        /* ===== TOMBOL CTA ===== */
        .menu-cta-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            margin: 40px auto 20px auto;
            padding: 0 16px;
            text-align: center;
        }
        .menu-cta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 16px 36px;
            border-radius: 12px;
            background: linear-gradient(135deg, #ff8a24, #ffab60);
            color: #171717;
            font-weight: 900;
            font-size: 16px;
            letter-spacing: 0.02em;
            text-decoration: none;
            border: 0;
            cursor: pointer;
            box-shadow: 0 8px 24px rgba(255, 138, 36, 0.3);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            margin: 0 auto;
        }
        .menu-cta-btn:hover {
            filter: brightness(1.1);
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(255, 138, 36, 0.45);
        }
        .menu-cta-btn:active { transform: translateY(-1px); }
        .menu-cta-btn svg { width: 20px; height: 20px; transition: transform 0.25s ease; }
        .menu-cta-btn:hover svg { transform: translateX(6px); }

        /* ===== FADE-IN ===== */
        .fade-in-section {
            opacity: 0;
            transform: translateY(40px);
            transition: opacity 0.7s ease-out, transform 0.7s ease-out;
            will-change: opacity, transform;
        }
        .fade-in-section.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ===== KONTAK ===== */
        .kontak-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            max-width: 1100px;
            margin: 0 auto;
        }
        .kontak-card {
            background: #1a1a2e;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            color: white;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s, border-color 0.3s, box-shadow 0.3s;
            border: 1px solid transparent;
        }
        .kontak-card:hover {
            transform: translateY(-5px);
            border-color: var(--warna);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        }
        .kontak-card img {
            width: 48px; height: 48px; margin-bottom: 15px;
            object-fit: contain; display: block;
            transition: transform 0.25s ease;
        }
        .kontak-card:hover img { transform: scale(1.12); }
        .kontak-card strong { display: block; margin-bottom: 5px; font-size: 16px; }
        .kontak-card span { font-size: 13px; color: #b9bec9; }

        /* ===== HARGA CARD COLORS ===== */
        .hg-card-pc { background: linear-gradient(160deg, #0f1e3a 0%, #162a52 100%) !important; border: 1px solid #2563eb !important; box-shadow: 0 4px 24px rgba(37, 99, 235, 0.18) !important; }
        .hg-card-pc .hg-nama { color: #60a5fa !important; text-shadow: 0 0 20px rgba(96, 165, 250, 0.3); }
        .hg-card-ps4 { background: linear-gradient(160deg, #0a2418 0%, #103622 100%) !important; border: 1px solid #16834a !important; box-shadow: 0 4px 24px rgba(22, 131, 74, 0.18) !important; }
        .hg-card-ps4 .hg-nama { color: #4ade80 !important; text-shadow: 0 0 20px rgba(74, 222, 128, 0.3); }
        .hg-card-ps5 { background: linear-gradient(160deg, #1e0e3a 0%, #30165c 100%) !important; border: 1px solid #a855f7 !important; box-shadow: 0 4px 24px rgba(168, 85, 247, 0.18) !important; }
        .hg-card-ps5 .hg-nama { color: #c084fc !important; text-shadow: 0 0 20px rgba(192, 132, 252, 0.3); }
        .hg-card-pc .hg-rows li, .hg-card-ps4 .hg-rows li, .hg-card-ps5 .hg-rows li { color: #d8dde8 !important; border-bottom-color: rgba(255, 255, 255, 0.08) !important; }
        .hg-card-pc .hg-rows li strong, .hg-card-ps4 .hg-rows li strong, .hg-card-ps5 .hg-rows li strong { color: #ffffff !important; }
        .hg-card-pc .hg-sub, .hg-card-ps4 .hg-sub, .hg-card-ps5 .hg-sub { color: #ffce80 !important; }
        .hg-card-pc .hg-fasilitas, .hg-card-ps4 .hg-fasilitas, .hg-card-ps5 .hg-fasilitas { color: #b9bec9 !important; opacity: 1 !important; }
        .hg-card-pc:hover, .hg-card-ps4:hover, .hg-card-ps5:hover { transform: translateY(-3px); transition: transform 0.25s ease, box-shadow 0.25s ease; }
        .hg-card-pc .hg-hemat { background: #172d4f; color: #60a5fa; }
        .hg-card-ps4 .hg-hemat { background: #0d2e1e; color: #4ade80; }
        .hg-card-ps5 .hg-hemat { background: #2a1547; color: #c084fc; }

        /* ============================================================
           TABLET (<= 900px)
           ============================================================ */
        @media (max-width:900px){
            .section{padding-left:20px !important;padding-right:20px !important}

            .highlight-grid{ grid-template-columns: repeat(2, 1fr) !important; gap: 14px !important; }
            .highlight-card{ aspect-ratio: 3 / 4 !important; padding: 20px 14px !important; gap: 14px !important; }
            .menu-emoji{ font-size: 120px !important; }

            .hg-grid{display:grid !important;grid-template-columns:repeat(2,1fr) !important;gap:16px !important;}
            .hg-grid-2{grid-template-columns:repeat(2,1fr) !important}
            .game-grid{display:grid !important;grid-template-columns:repeat(2,1fr) !important;gap:16px !important;}

            .kontak-grid{
                display: flex !important; flex-wrap: wrap !important;
                justify-content: center !important; gap: 14px !important;
                max-width: 620px !important; margin: 0 auto !important;
            }
            .kontak-card{ flex: 0 0 calc(33.333% - 10px) !important; }

            .hero#beranda { grid-template-columns: 1fr !important; text-align: center !important; gap: 28px !important; padding: 48px 18px 40px !important; }
            .hero#beranda .hero-content h1, .hero#beranda .hero-content p { text-align: center; }
            .hero#beranda .hero-content h1 { font-size: 36px; }
            .hero#beranda .hero-logo { order: -1; }
            .hero#beranda .hero-logo img { max-width: 220px; }
            .hero#beranda .hero-actions { justify-content: center; }
        }

        /* ============================================================
           MOBILE (<= 768px)
           ============================================================ */
        @media (max-width:768px){
            .hero#beranda { padding: 32px 16px 28px !important; gap: 22px !important; }
            .hero#beranda .hero-content h1 { font-size: 30px; line-height: 1.2; margin-bottom: 14px; }
            .hero#beranda .hero-content > p { font-size: 14px; line-height: 1.7; }
            .hero#beranda .hero-logo img { max-width: 170px; }
            .hero#beranda .hero-actions { flex-direction: column; align-items: stretch; gap: 10px; margin-top: 18px; width: 100%; }
            .hero#beranda .hero-actions .btn { width: 100%; max-width: 100%; min-height: 50px; padding: 14px 20px; font-size: 15px; }

            .section{padding:36px 14px !important;}
            .section h2{font-size:22px !important; line-height:1.3; margin-bottom:12px;}
            .section-desc{font-size:13px !important; line-height:1.6; margin-bottom:22px;}

            /* ✅ MENU MOBILE: 2 KOLOM, emoji besar & center */
            .highlight-grid{
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 10px !important;
                margin-top: 20px !important;
            }
            .highlight-card{
                aspect-ratio: 3 / 4 !important;
                border-radius: 14px !important;
                padding: 16px 10px !important;
                gap: 10px !important;
            }
            .menu-emoji{ font-size: 90px !important; }
            .highlight-tag{ font-size: 8px !important; padding: 3px 8px !important; top: 8px !important; left: 8px !important; }
            .highlight-content{ gap: 6px !important; }
            .highlight-content h3{ font-size: 13px !important; line-height: 1.2 !important; }
            .highlight-price{ font-size: 11px !important; padding: 3px 10px !important; }

            .hg-grid{ grid-template-columns: repeat(3, 1fr) !important; gap: 8px !important; }
            .hg-card{ padding: 10px 8px !important; border-radius: 10px; }
            .hg-card-pc .hg-nama, .hg-card-ps4 .hg-nama, .hg-card-ps5 .hg-nama{ font-size: 12px !important; margin-bottom: 6px !important; line-height: 1.2; }
            .hg-fasilitas{ font-size: 9px !important; line-height: 1.3 !important; margin-bottom: 6px; }
            .hg-rows{ margin: 8px 0 !important; }
            .hg-rows li{ flex-direction: column; align-items: flex-start !important; gap: 2px !important; font-size: 9px !important; padding: 5px 0 !important; line-height: 1.2; }
            .hg-rows li span{ font-size: 9px !important; color: #b9bec9; }
            .hg-rows li strong{ font-size: 11px !important; align-self: flex-end; }
            .hg-rows li strong small{ font-size: 8px !important; }
            .hg-sub{ font-size: 9px !important; margin: 6px 0 4px !important; }
            .hg-hemat{ font-size: 8px !important; padding: 3px 6px !important; line-height: 1.3; margin-top: 4px !important; }
            .hg-lane-title{ font-size: 16px !important; margin-top: 22px !important; margin-bottom: 12px !important; }
            .hg-note{ font-size: 11px !important; line-height: 1.5; margin-top: 20px !important; }

            .hg-lane-promo .hg-grid-2{ grid-template-columns: 1fr !important; gap: 12px !important; }
            .hg-lane-promo .hg-card{ padding: 16px 18px !important; border-radius: 12px; }
            .hg-lane-promo .hg-label{ font-size: 10px !important; padding: 3px 10px !important; margin-bottom: 8px !important; }
            .hg-lane-promo .hg-nama{ font-size: 17px !important; margin-bottom: 6px !important; }
            .hg-lane-promo .hg-jam{ font-size: 12px !important; margin-bottom: 10px !important; padding-bottom: 10px !important; }
            .hg-lane-promo .hg-rows{ margin: 0 !important; }
            .hg-lane-promo .hg-rows li{ flex-direction: row !important; justify-content: space-between !important; align-items: center !important; gap: 10px !important; padding: 10px 0 !important; font-size: 13px !important; }
            .hg-lane-promo .hg-rows li span{ font-size: 13px !important; color: #d8dde8 !important; }
            .hg-lane-promo .hg-rows li strong{ font-size: 14px !important; color: #4ade80 !important; align-self: auto !important; white-space: nowrap; }
            .hg-lane-promo .hg-rows li strong small{ font-size: 10px !important; color: #b9bec9 !important; }

            .game-grid{ grid-template-columns: 1fr !important; gap: 14px !important; }
            .game-search{ font-size: 16px !important; padding: 12px 14px !important; border-radius: 8px; margin-bottom: 16px; }
            .game-acc-item{border-radius: 10px;}
            .game-acc-item summary{ padding: 14px !important; min-height: 50px; font-size: 15px !important; }
            .game-acc-item .game-list{padding: 0 16px 14px !important;}
            .game-group h3{ font-size: 16px !important; margin-bottom: 12px !important; }
            .game-count{ font-size: 11px !important; padding: 2px 8px !important; background: #252932; color: #b9bec9; border-radius: 20px; font-weight: 600; display: inline-block; margin-left: 6px; }
            .game-item{ flex-direction: row !important; align-items: center !important; gap: 12px !important; padding: 10px 0 !important; min-height: 58px; }
            .game-img{ width: 42px !important; height: 42px !important; border-radius: 6px; }
            .game-nama{ font-size: 13px !important; white-space: normal; }
            .game-tipe{ font-size: 11px !important; white-space: normal; }

            .kontak-grid{
                display: flex !important; flex-wrap: nowrap !important;
                justify-content: center !important; gap: 6px !important;
                max-width: 100% !important; margin: 0 auto !important;
                padding: 0 !important; overflow-x: visible !important;
            }
            .kontak-card{ flex: 1 1 0 !important; min-width: 0 !important; padding: 10px 3px !important; border-radius: 8px !important; min-height: 95px !important; justify-content: center !important; text-align: center !important; }
            .kontak-card img{ width: 26px !important; height: 26px !important; margin-bottom: 6px !important; }
            .kontak-card strong{ font-size: 10px !important; margin-bottom: 2px !important; line-height: 1.2 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 100%; }
            .kontak-card span{ font-size: 8px !important; line-height: 1.2 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 100%; }

            .menu-cta-wrap{ margin: 24px auto 12px auto !important; }
            .menu-cta-btn{ width: 100%; max-width: 100%; min-height: 48px; padding: 12px 18px !important; font-size: 14px; }

            .modal-fasilitas{padding: 16px;}
            .modal-box{ padding: 22px 18px; max-height: 88vh; border-radius: 14px; }
            .modal-box h2{ font-size: 19px; padding-right: 40px; margin-bottom: 12px; line-height: 1.3; }
            .modal-box ul{font-size: 14px; line-height: 1.9; padding-left: 18px;}

            footer{ text-align: center; padding: 22px 14px !important; font-size: 12px; border-top: 1px solid #303541; margin-top: 28px !important; }
        }

        /* ============================================================
           EXTRA SMALL (<= 480px)
           ============================================================ */
        @media (max-width:480px){
            .hero#beranda{padding: 26px 12px 22px !important; gap: 18px !important;}
            .hero#beranda .hero-content h1{font-size: 24px; margin-bottom: 10px;}
            .hero#beranda .hero-content > p{font-size: 12px;}
            .hero#beranda .hero-logo img{max-width: 130px;}
            .hero#beranda .hero-actions .btn{min-height: 46px; font-size: 13px; padding: 12px 16px;}

            .section{padding: 30px 10px !important;}
            .section h2{font-size: 19px !important;}
            .section-desc{font-size: 12px !important;}

            /* ✅ Menu emoji 2 kolom, tetap besar & center */
            .highlight-grid{ gap: 8px !important; }
            .highlight-card{
                aspect-ratio: 3 / 4 !important;
                padding: 12px 8px !important;
                border-radius: 12px !important;
                gap: 8px !important;
            }
            .menu-emoji{ font-size: 76px !important; }
            .highlight-content{ gap: 5px !important; }
            .highlight-content h3{ font-size: 11px !important; }
            .highlight-price{ font-size: 10px !important; padding: 2px 8px !important; }
            .highlight-tag{ font-size: 7px !important; padding: 2px 6px !important; top: 6px !important; left: 6px !important; }

            .hg-grid{gap: 6px !important;}
            .hg-card{padding: 8px 6px !important; border-radius: 8px;}
            .hg-nama{font-size: 10px !important;}
            .hg-rows li{font-size: 8px !important; padding: 4px 0 !important;}
            .hg-rows li span{font-size: 8px !important;}
            .hg-rows li strong{font-size: 9px !important;}
            .hg-hemat{font-size: 7px !important; padding: 2px 4px !important;}
            .hg-fasilitas{font-size: 8px !important;}
            .hg-sub{font-size: 8px !important;}

            .hg-lane-promo .hg-card{padding: 14px 16px !important;}
            .hg-lane-promo .hg-nama{font-size: 15px !important;}
            .hg-lane-promo .hg-rows li{font-size: 12px !important; padding: 8px 0 !important;}
            .hg-lane-promo .hg-rows li span{font-size: 12px !important;}
            .hg-lane-promo .hg-rows li strong{font-size: 13px !important;}

            .game-img{width: 36px !important; height: 36px !important;}
            .game-nama{font-size: 12px !important;}
            .game-tipe{font-size: 10px !important;}
            .game-item{min-height: 52px;}

            .kontak-grid{ gap: 4px !important; }
            .kontak-card{ padding: 8px 2px !important; min-height: 85px !important; }
            .kontak-card img{ width: 22px !important; height: 22px !important; margin-bottom: 4px !important; }
            .kontak-card strong{ font-size: 9px !important; }
            .kontak-card span{ font-size: 7px !important; }
        }

        /* ============================================================
           EXTRA EXTRA SMALL (<= 380px)
           ============================================================ */
        @media (max-width:380px){
            .hero#beranda .hero-content h1{font-size: 22px;}
            .hero#beranda .hero-logo img{max-width: 110px;}
            .hero#beranda .hero-actions .btn{font-size: 12px; padding: 11px 14px;}

            .section{padding: 26px 10px !important;}
            .section h2{font-size: 17px !important;}

            /* Menu emoji bahkan lebih kecil di 380px */
            .menu-emoji{ font-size: 68px !important; }
            .highlight-card{ padding: 10px 6px !important; gap: 6px !important; }
            .highlight-content h3{ font-size: 10px !important; }
            .highlight-price{ font-size: 9px !important; padding: 2px 6px !important; }

            .kontak-grid{ gap: 3px !important; }
            .kontak-card{ padding: 6px 2px !important; min-height: 75px !important; }
            .kontak-card img{ width: 20px !important; height: 20px !important; margin-bottom: 3px !important; }
            .kontak-card strong{ font-size: 8px !important; }
            .kontak-card span{ font-size: 6px !important; }
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/navbar.php'; ?>


<?php if (!$vipAktif): ?>
<section class="max-w-[1200px] mx-auto mt-4 px-4">
    <div class="p-4 rounded-xl bg-[#2b1216] border border-[#c93636] text-[#ff9b9b] text-sm text-center">
        ⚠️ <strong>Booking VIP sedang dinonaktifkan.</strong>
        <?= h($pesanNonaktif) ?>
    </div>
</section>
<?php endif; ?>

<section class="hero" id="beranda">
    <div class="hero-content">
        <p class="label" style="color:#ff8a24; font-weight:bold; letter-spacing:1px; margin-bottom:10px;">WARNET &amp; RENTAL PLAYSTATION</p>
        <h1>Main Nyaman,<br>Gaming Lebih Seru.</h1>
        <p style="font-size: 16px; color: #b9bec9; line-height: 1.6;">Nikmati pengalaman gaming bersama teman,
            mulai dari PC, PS4, hingga VIP PS5.</p>
        <div class="hero-actions">
            <a href="ketersediaan.php" class="btn">Lihat Ketersediaan</a>
            <?php if ($vipAktif): ?>
                <a href="booking.php" class="btn" onclick="event.stopPropagation()">Booking Sekarang</a>
            <?php else: ?>
                <a href="booking.php" class="btn" onclick="event.stopPropagation()"
                   style="opacity:.55;pointer-events:none;cursor:not-allowed;"
                   title="Booking VIP sedang dinonaktifkan">Booking VIP (Tutup)</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-logo">
        <img src="assets/icon/logo.webp" alt="Brave Gaming Space Logo" width="400" height="400" style="border-radius:15px">
    </div>
</section>

<!-- FASILITAS -->
<section id="fasilitas" class="py-12 md:py-16 px-4 md:px-8 max-w-[1200px] mx-auto fade-in-section">
    <h2 class="text-2xl md:text-3xl font-bold mb-3 text-white">Fasilitas Kami</h2>
    <p class="text-sm md:text-base text-gray-400 mb-8 md:mb-10">
        Pilih fasilitas gaming favoritmu untuk melihat gambar, spesifikasi, dan informasi lengkapnya.
    </p>

    <div class="grid grid-cols-3 md:grid-cols-3 gap-2 md:gap-6">

        <article class="bg-[#1a1a2e] p-2 md:p-5 rounded-xl flex flex-col border border-white/5 hover:border-[#ff8a24]/50 transition-colors">
            <div class="relative w-full aspect-square md:aspect-[4/3] lg:h-56 rounded-lg overflow-hidden mb-2 md:mb-4 bg-[#252932]">
                <img src="assets/foto/pc.webp" alt="PC Gaming" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
            </div>
            <span class="inline-block bg-[#ff8a24]/20 text-[#ff8a24] px-2 md:px-3 py-1 rounded-full text-[8px] md:text-xs font-bold mb-1 md:mb-3 self-start">10 Unit</span>
            <h3 class="text-[11px] md:text-xl font-bold text-white mb-1 md:mb-2 leading-tight">PC Gaming</h3>
            <p class="text-[9px] md:text-sm text-gray-400 mb-3 md:mb-6 flex-grow line-clamp-3 md:line-clamp-none">Nikmati pengalaman bermain game PC dengan perangkat gaming dan perlengkapan pendukung.</p>
            <button type="button" class="mt-auto w-full py-1.5 md:py-3 bg-gradient-to-r from-[#ff8a24] to-[#ffab60] text-black font-extrabold text-[10px] md:text-base rounded-md md:rounded-lg hover:brightness-110 transition-all" data-modal="modalPC">Lihat Detail</button>
        </article>

        <article class="bg-[#1a1a2e] p-2 md:p-5 rounded-xl flex flex-col border border-white/5 hover:border-[#ff8a24]/50 transition-colors">
            <div class="relative w-full aspect-square md:aspect-[4/3] lg:h-56 rounded-lg overflow-hidden mb-2 md:mb-4 bg-[#252932]">
                <img src="assets/foto/PS4(1).webp" alt="Konsol PlayStation dan controller" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
            </div>
            <span class="inline-block bg-[#ff8a24]/20 text-[#ff8a24] px-2 md:px-3 py-1 rounded-full text-[8px] md:text-xs font-bold mb-1 md:mb-3 self-start">10 Unit</span>
            <h3 class="text-[11px] md:text-xl font-bold text-white mb-1 md:mb-2 leading-tight">PlayStation 4 Pro</h3>
            <p class="text-[9px] md:text-sm text-gray-400 mb-3 md:mb-6 flex-grow line-clamp-3 md:line-clamp-none">Bermain bersama teman dengan TV 43 inci dan sofa yang nyaman.</p>
            <button type="button" class="mt-auto w-full py-1.5 md:py-3 bg-gradient-to-r from-[#ff8a24] to-[#ffab60] text-black font-extrabold text-[10px] md:text-base rounded-md md:rounded-lg hover:brightness-110 transition-all" data-modal="modalPS4">Lihat Detail</button>
        </article>

        <article class="bg-[#1a1a2e] p-2 md:p-5 rounded-xl flex flex-col border border-white/5 hover:border-[#ff8a24]/50 transition-colors">
            <div class="relative w-full aspect-square md:aspect-[4/3] lg:h-56 rounded-lg overflow-hidden mb-2 md:mb-4 bg-[#252932]">
                <img src="assets/foto/vip.webp" alt="Ruang gaming" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
            </div>
            <span class="inline-block bg-[#ff8a24]/20 text-[#ff8a24] px-2 md:px-3 py-1 rounded-full text-[8px] md:text-xs font-bold mb-1 md:mb-3 self-start">3 Ruang VIP</span>
            <?php if (!$vipAktif): ?>
                <span class="inline-block bg-[#c93636]/20 text-[#ff9b9b] border border-[#c93636]/40 px-2 md:px-3 py-1 rounded-full text-[8px] md:text-xs font-bold mb-1 md:mb-3 self-start">
                    Sementara Tidak Tersedia
                </span>
            <?php endif; ?>
            <h3 class="text-[11px] md:text-xl font-bold text-white mb-1 md:mb-2 leading-tight">VIP PS5</h3>
            <p class="text-[9px] md:text-sm text-gray-400 mb-3 md:mb-6 flex-grow line-clamp-3 md:line-clamp-none">Nikmati pengalaman bermain di ruang privat dengan fasilitas yang lebih eksklusif.</p>
            <button type="button" class="mt-auto w-full py-1.5 md:py-3 bg-gradient-to-r from-[#ff8a24] to-[#ffab60] text-black font-extrabold text-[10px] md:text-base rounded-md md:rounded-lg hover:brightness-110 transition-all" data-modal="modalPS5">Lihat Detail</button>
        </article>

    </div>
</section>

<!-- ✅ MENU VISUAL (EMOJI BESAR & CENTER, NO IMAGE) -->
<section id="menu" class="section menu-section fade-in-section">
    <h2>Menu Andalan Kami</h2>
    <p class="section-desc">
        Temani sesi gaming kamu dengan camilan dan hidangan favorit para gamer.
        Pesan langsung ke kru kami di lokasi!
    </p>

    <div class="highlight-grid">

        <article class="highlight-card menu-item-1">
            <div class="menu-emoji">🍛</div>
            <div class="highlight-content">
                <h3>Nasi Goreng Special</h3>
                <span class="highlight-price">Rp 20.000</span>
            </div>
        </article>

        <article class="highlight-card menu-item-2">
            <div class="menu-emoji">🍜</div>
            <div class="highlight-content">
                <h3>Mie Nyemek</h3>
                <span class="highlight-price">Rp 16.000</span>
            </div>
        </article>

        <article class="highlight-card menu-item-3">
            <div class="menu-emoji">🍟</div>
            <div class="highlight-content">
                <h3>Mix Platter</h3>
                <span class="highlight-price">Rp 27.000</span>
            </div>
        </article>

        <article class="highlight-card menu-item-4">
            <div class="menu-emoji">☕</div>
            <div class="highlight-content">
                <h3>Kopsu Aren</h3>
                <span class="highlight-price">Rp 16.000</span>
            </div>
        </article>

    </div>

    <div class="menu-cta-wrap">
       <a href="menu.php" class="menu-cta-btn">
            <span>Lihat Semua Menu</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
</section>

<!-- HARGA -->
<section id="harga" class="section fade-in-section">
    <h2>Informasi Harga</h2>

    <div class="hg-lane">
        <h3 class="hg-lane-title">Harga Reguler</h3>
        <div class="hg-grid">
            <article class="hg-card hg-card-pc">
                <h4 class="hg-nama">PC Gaming</h4>
                <ul class="hg-rows">
                    <li><span>1 jam</span><strong>Rp10.000</strong></li>
                    <li><span>3 jam</span><strong>Rp29.000</strong></li>
                    <li><span>5 jam</span><strong>Rp43.000</strong></li>
                    <li><span>10 jam</span><strong>Rp75.000</strong></li>
                </ul>
                <p class="hg-sub">Paket Waktu Bermain</p>
                <ul class="hg-rows">
                    <li><span>Pagi (07.00–12.00)</span><strong>Rp33.000</strong></li>
                    <li><span>Malam (22.00–06.00)</span><strong>Rp50.000</strong></li>
                </ul>
            </article>

            <article class="hg-card hg-card-ps4">
                <h4 class="hg-nama">PS4 Pro</h4>
                <p class="hg-fasilitas">TV 43 inci dan sofa 2 tempat duduk</p>
                <ul class="hg-rows">
                    <li><span>1 jam</span><strong>Rp10.000</strong></li>
                    <li><span>3 jam</span><strong>Rp25.000</strong></li>
                </ul>
                <span class="hg-hemat">Hemat Rp5.000 untuk paket 3 jam</span>
            </article>

            <article class="hg-card hg-card-ps5">
                <h4 class="hg-nama">PS5 – VIP Room</h4>
                <p class="hg-fasilitas">TV 50 inci, sofa 3 tempat duduk, dan Netflix</p>
                <ul class="hg-rows">
                    <li><span>1 jam</span><strong>Rp20.000</strong></li>
                    <li><span>3 jam</span><strong>Rp45.000</strong></li>
                </ul>
                <span class="hg-hemat">1 jam hemat Rp10.000</span>
                <span class="hg-hemat">3 jam hemat Rp45.000</span>
            </article>
        </div>
    </div>

    <div class="hg-lane hg-lane-promo">
        <h3 class="hg-lane-title" style="color: #4ade80;">🔥 Promo Spesial</h3>
        <div class="hg-grid hg-grid-2">
            <article class="hg-card hg-promo">
                <span class="hg-label">PROMO</span>
                <h4 class="hg-nama">After Work Deal</h4>
                <p class="hg-jam">Jam promo: 16.00–19.00</p>
                <ul class="hg-rows">
                    <li><span class="hg-jenis">PS4</span><strong>Rp7.000<small>/jam</small></strong></li>
                    <li><span class="hg-jenis">PS5</span><strong>Rp15.000<small>/jam</small></strong></li>
                </ul>
            </article>

            <article class="hg-card hg-promo">
                <span class="hg-label">PROMO</span>
                <h4 class="hg-nama">Late Night Deal</h4>
                <p class="hg-jam">Jam promo: 22.00–06.00</p>
                <ul class="hg-rows">
                    <li><span class="hg-jenis">PS4</span><strong>Rp5.000<small>/jam</small></strong></li>
                    <li><span class="hg-jenis">PS4 · Paket 6 jam</span><strong>Rp25.000</strong></li>
                    <li><span class="hg-jenis">PS5</span><strong>Rp10.000<small>/jam</small></strong></li>
                    <li><span class="hg-jenis">PS5 · Paket 6 jam</span><strong>Rp50.000</strong></li>
                </ul>
            </article>
        </div>
    </div>

    <p class="hg-note" style="margin-top:20px; font-size:14px; color:#b9bec9;">
        Harga dan promo dapat berubah sewaktu-waktu. Pemakaian dibulatkan ke atas per jam.
    </p>
</section>

<?php
if (!function_exists('tampilkanGame')) {
    function tampilkanGame($id, $judul, array $kategori, bool $accordion = false) {
        ?>
        <section id="<?= htmlspecialchars($id) ?>" class="section game-section fade-in-section">
            <h2><?= htmlspecialchars($judul) ?></h2>
            <input type="search" class="game-search" data-section="<?= htmlspecialchars($id) ?>"
                   placeholder="Cari game <?= htmlspecialchars($judul) ?>..." aria-label="Cari game <?= htmlspecialchars($judul) ?>">

            <?php if (empty($kategori)): ?>
                <p class="game-kosong">Daftar game segera hadir.</p>
            <?php elseif ($accordion): ?>
                <div class="game-accordion">
                    <?php $isFirst = true; foreach ($kategori as $namaKategori => $games):
                        if (empty($games)) continue;
                    ?>
                        <details class="game-acc-item" <?= $isFirst ? 'open' : '' ?>>
                            <summary>
                                <span class="game-acc-title">
                                    <?= htmlspecialchars($namaKategori) ?>
                                    <span class="game-count"><?= count($games) ?></span>
                                </span>
                                <span class="game-acc-icon">▼</span>
                            </summary>
                            <ul class="game-list">
                                <?php foreach ($games as $game):
                                    $nama = $game[0];
                                    $tipe = $game[1];
                                    $img  = $game[2] ?? 'https://placehold.co/100x100?text=Game';
                                ?>
                                    <li class="game-item" data-nama="<?= htmlspecialchars(strtolower($nama . ' ' . $tipe)) ?>">
                                        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($nama) ?>" class="game-img" loading="lazy">
                                        <div class="game-info">
                                            <span class="game-nama"><?= htmlspecialchars($nama) ?></span>
                                            <span class="game-tipe"><?= htmlspecialchars($tipe) ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php $isFirst = false; endforeach; ?>
                </div>
                <p class="game-kosong game-tidak-ada" hidden>Game tidak ditemukan.</p>
            <?php else: ?>
                <div class="game-grid">
                <?php foreach ($kategori as $namaKategori => $games):
                    if (empty($games)) continue;
                ?>
                    <div class="game-group">
                        <h3><?= htmlspecialchars($namaKategori) ?> <span class="game-count"><?= count($games) ?></span></h3>
                        <ul class="game-list">
                            <?php foreach ($games as $game):
                                $nama = $game[0];
                                $tipe = $game[1];
                                $img  = $game[2] ?? 'https://placehold.co/100x100?text=Game';
                            ?>
                                <li class="game-item" data-nama="<?= htmlspecialchars(strtolower($nama . ' ' . $tipe)) ?>">
                                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($nama) ?>" class="game-img" loading="lazy">
                                    <div class="game-info">
                                        <span class="game-nama"><?= htmlspecialchars($nama) ?></span>
                                        <span class="game-tipe"><?= htmlspecialchars($tipe) ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                </div>
                <p class="game-kosong game-tidak-ada" hidden>Game tidak ditemukan.</p>
            <?php endif; ?>
        </section>
        <?php
    }
}

tampilkanGame('game-pc',  'Game PC',             $daftarGameDb['PC'],  true);
tampilkanGame('game-ps4', 'Game PlayStation 4',  $daftarGameDb['PS4'], true);
tampilkanGame('game-ps5', 'Game PlayStation 5',  $daftarGameDb['PS5'], true);
?>

<!-- KONTAK -->
<section id="kontak" class="section fade-in-section">
    <h2 style="text-align:center;">Hubungi Kami</h2>
    <p class="section-desc" style="text-align:center;">Terhubung dengan kami lewat platform favoritmu.</p>

    <div class="kontak-grid">

        <a href="https://chat.whatsapp.com/IVvdwdS6u3B6rcE2dRnEfB" target="_blank" rel="noopener"
           class="kontak-card" style="--warna:#25D366" aria-label="WhatsApp">
            <img src="https://api.iconify.design/mdi/whatsapp.svg?color=%2325D366"
                 alt="WhatsApp" loading="lazy" width="48" height="48"
                 onerror="this.src='https://cdn.simpleicons.org/whatsapp/25D366'">
            <strong>WhatsApp</strong>
            <span>Gabung Grup Kami</span>
        </a>

        <a href="https://www.instagram.com/be.brave.coo?utm_source=ig_web_button_share_sheet&lqvp=ZDNlZDc0MzIxNw==" target="_blank" rel="noopener"
           class="kontak-card" style="--warna:#E1306C" aria-label="Instagram">
            <img src="https://api.iconify.design/mdi/instagram.svg?color=%23E1306C"
                 alt="Instagram" loading="lazy" width="48" height="48"
                 onerror="this.src='https://cdn.simpleicons.org/instagram/E1306C'">
            <strong>Instagram</strong>
            <span>@be.brave.coo</span>
        </a>

        <a href="https://www.tiktok.com/@be.brave.coo?is_from_webapp=1&sender_device=pc" target="_blank" rel="noopener"
           class="kontak-card" style="--warna:#ffffff" aria-label="TikTok">
            <img src="https://api.iconify.design/simple-icons/tiktok.svg?color=%23ffffff"
                 alt="TikTok" loading="lazy" width="48" height="48"
                 onerror="this.src='https://cdn.simpleicons.org/tiktok/ffffff'">
            <strong>TikTok</strong>
            <span>@Brave - Gaming Space</span>
        </a>

        <a href="https://discord.gg/bravegaming" target="_blank" rel="noopener"
           class="kontak-card" style="--warna:#5865F2" aria-label="Discord">
            <img src="https://api.iconify.design/mdi/discord.svg?color=%235865F2"
                 alt="Discord" loading="lazy" width="48" height="48"
                 onerror="this.src='https://cdn.simpleicons.org/discord/5865F2'">
            <strong>Discord</strong>
            <span>Join server</span>
        </a>

        <a href="https://maps.app.goo.gl/PXdVBJgQpKdEHbod8" target="_blank" rel="noopener"
           class="kontak-card" style="--warna:#4285F4" aria-label="Google Maps">
            <img src="https://api.iconify.design/mdi/google-maps.svg?color=%234285F4"
                 alt="Google Maps" loading="lazy" width="48" height="48"
                 onerror="this.src='https://cdn.simpleicons.org/googlemaps/4285F4'">
            <strong>Lokasi</strong>
            <span>Buka Maps</span>
        </a>

    </div>
</section>

<!-- MODAL FASILITAS -->
<div class="modal-fasilitas" id="modalPC" role="dialog" aria-modal="true" aria-labelledby="modalPC-title">
    <div class="modal-box">
        <button class="modal-close" type="button" data-close aria-label="Tutup">×</button>
        <h2 id="modalPC-title">PC Gaming</h2>
        <p style="color:#b9bec9;font-size:14px;margin-bottom:10px;">Total 10 unit workstation gaming siap pakai.</p>
        <ul>
            <li>Prosesor Intel Core i5 / Ryzen 5</li>
            <li>RAM 16 GB DDR4</li>
            <li>GPU RTX 3060 / setara</li>
            <li>Monitor 24" 144 Hz</li>
            <li>Headset gaming + keyboard mekanik</li>
            <li>Koneksi internet fiber</li>
        </ul>
    </div>
</div>

<div class="modal-fasilitas" id="modalPS4" role="dialog" aria-modal="true" aria-labelledby="modalPS4-title">
    <div class="modal-box">
        <button class="modal-close" type="button" data-close aria-label="Tutup">×</button>
        <h2 id="modalPS4-title">PlayStation 4 Pro</h2>
        <p style="color:#b9bec9;font-size:14px;margin-bottom:10px;">Total 10 unit, cocok untuk mabar bareng teman.</p>
        <ul>
            <li>Konsol PS4 Pro 1 TB</li>
            <li>2 DualShock 4 (bisa tambah)</li>
            <li>TV LED 43 inci</li>
            <li>Sofa 2 tempat duduk</li>
            <li>Koleksi game fisik &amp; digital</li>
            <li>Ruangan ber-AC</li>
        </ul>
    </div>
</div>

<div class="modal-fasilitas" id="modalPS5" role="dialog" aria-modal="true" aria-labelledby="modalPS5-title">
    <div class="modal-box">
        <button class="modal-close" type="button" data-close aria-label="Tutup">×</button>
        <h2 id="modalPS5-title">VIP PS5 Room</h2>
        <p style="color:#b9bec9;font-size:14px;margin-bottom:10px;">3 ruang privat dengan fasilitas premium.</p>
        <ul>
            <li>Konsol PlayStation 5</li>
            <li>TV LED 50 inci</li>
            <li>2 DualSense (bisa tambah)</li>
            <li>Sofa 3 tempat duduk</li>
            <li>Akses Netflix</li>
            <li>Ruangan ber-AC &amp; privat</li>
        </ul>
        <p style="margin-top:14px;color:#ff8a24;font-size:13px;font-weight:bold;">
            Booking VIP <?= $vipAktif ? 'tersedia — pesan sekarang via halaman Booking.' : 'sedang dinonaktifkan sementara. Silakan cek kembali nanti.' ?>
        </p>
    </div>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> Brave Gaming Space. Semua hak dilindungi.</p>
</footer>

<!-- JS -->
<script>
(function () {
    var searches = document.querySelectorAll('.game-search');
    searches.forEach(function (input) {
        var sectionId = input.getAttribute('data-section');
        var section = document.getElementById(sectionId);
        if (!section) return;
        var items = section.querySelectorAll('.game-item');
        var emptyMsg = section.querySelector('.game-tidak-ada');

        input.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            var found = 0;
            items.forEach(function (li) {
                var name = (li.getAttribute('data-nama') || '').toLowerCase();
                var match = q === '' || name.indexOf(q) !== -1;
                li.style.display = match ? '' : 'none';
                if (match) found++;
            });
            section.querySelectorAll('.game-acc-item').forEach(function (d) {
                if (q !== '') d.setAttribute('open', '');
            });
            if (emptyMsg) emptyMsg.hidden = found !== 0;
        });
    });

    document.querySelectorAll('[data-modal]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var id = btn.getAttribute('data-modal');
            var modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        });
    });

    document.querySelectorAll('.modal-fasilitas').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal(modal);
        });
        modal.querySelectorAll('[data-close]').forEach(function (btn) {
            btn.addEventListener('click', function () { closeModal(modal); });
        });
    });

    function closeModal(modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-fasilitas.show').forEach(closeModal);
        }
    });

    if ('IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('.fade-in-section').forEach(function (el) {
            obs.observe(el);
        });
    } else {
        document.querySelectorAll('.fade-in-section').forEach(function (el) {
            el.classList.add('is-visible');
        });
    }
})();
</script>

</body>
</html>