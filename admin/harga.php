<?php
date_default_timezone_set('Asia/Jakarta');

/*
 * Pengaturan harga Brave Gaming Space.
 * Ubah PROMO_AKTIF menjadi false untuk memakai harga normal (non-promo)
 * pada PS4 Pro dan PS5 VIP.
 */
const PROMO_AKTIF = true;

const HARGA_PC_PAGI  = 33000; // 07.00-12.00
const HARGA_PC_MALAM = 50000; // 22.00-06.00

function rupiah($nilai) {
    return 'Rp' . number_format((float)$nilai, 0, ',', '.');
}

/**
 * Menentukan kategori harga dari kolom jenis/nama perangkat.
 * Mengembalikan 'PC', 'PS4', 'PS5', atau null jika tidak dikenali.
 */
function kategoriPerangkat($jenis, $nama = '') {
    $teks = strtoupper(trim(($jenis ?? '') . ' ' . ($nama ?? '')));

    if (preg_match('/PS\s?5|VIP/', $teks)) return 'PS5';
    if (preg_match('/PS\s?4/', $teks))     return 'PS4';
    if (preg_match('/\bPC\b/', $teks))     return 'PC';

    return null;
}

function labelKategori($kategori) {
    switch ($kategori) {
        case 'PC':  return 'PC Gaming';
        case 'PS4': return 'PS4 Pro';
        case 'PS5': return 'PS5 VIP Room';
        default:    return 'Tarif manual';
    }
}

/** Paket reguler: [durasi jam => harga]. */
function paketReguler($kategori) {
    switch ($kategori) {
        case 'PC':
            return [1 => 10000, 3 => 29000, 5 => 43000, 10 => 75000];
        case 'PS4':
            return PROMO_AKTIF
                ? [1 => 10000, 3 => 25000]
                : [1 => 10000, 3 => 30000];
        case 'PS5':
            return PROMO_AKTIF
                ? [1 => 20000, 3 => 45000]
                : [1 => 30000, 3 => 90000];
    }
    return [];
}

function hargaAfterWork($kategori) {
    return $kategori === 'PS4' ? 7000 : 15000;
}

function hargaLateNight($kategori) {
    return $kategori === 'PS4' ? 5000 : 10000;
}

function paketLateNight($kategori) {
    return [
        1 => hargaLateNight($kategori),
        6 => $kategori === 'PS4' ? 25000 : 50000,
    ];
}

/**
 * Biaya termurah untuk menutup minimal $jam jam memakai kombinasi paket.
 * Paket boleh melebihi kebutuhan jika memang lebih murah.
 */
function biayaPaket($jam, array $paket) {
    if ($jam <= 0 || !$paket) return 0.0;

    $dp = [0 => 0.0];
    for ($i = 1; $i <= $jam; $i++) {
        $terbaik = INF;
        foreach ($paket as $durasi => $harga) {
            $biaya = $dp[max(0, $i - $durasi)] + $harga;
            if ($biaya < $terbaik) $terbaik = $biaya;
        }
        $dp[$i] = $terbaik;
    }
    return (float)$dp[$jam];
}

function biayaPC($awal, $jam) {
    $reguler  = biayaPaket($jam, paketReguler('PC'));
    $terbaik  = $reguler;

    $h     = (int)date('G', $awal);
    $menit = (int)date('i', $awal);
    $desimal = $h + $menit / 60;

    $akhirJendela = null;
    $hargaJendela = 0;

    $y = (int)date('Y', $awal);
    $m = (int)date('n', $awal);
    $d = (int)date('j', $awal);

    if ($desimal >= 7 && $desimal < 12) {            // Paket Pagi
        $akhirJendela = mktime(12, 0, 0, $m, $d, $y);
        $hargaJendela = HARGA_PC_PAGI;
    } elseif ($h >= 22) {                            // Paket Malam (sebelum tengah malam)
        $akhirJendela = mktime(6, 0, 0, $m, $d + 1, $y);
        $hargaJendela = HARGA_PC_MALAM;
    } elseif ($h < 6) {                              // Paket Malam (setelah tengah malam)
        $akhirJendela = mktime(6, 0, 0, $m, $d, $y);
        $hargaJendela = HARGA_PC_MALAM;
    }

    if ($akhirJendela !== null) {
        $jamTercakup = (int)ceil(($akhirJendela - $awal) / 3600);
        $sisa        = max(0, $jam - $jamTercakup);
        $opsiPaket   = $hargaJendela + biayaPaket($sisa, paketReguler('PC'));
        $terbaik     = min($terbaik, $opsiPaket);
    }

    return $terbaik;
}

function biayaKonsol($kategori, $awal, $jam) {
    $reguler = 0;
    $afterWork = 0;
    $lateNight = 0;

    // Setiap blok 1 jam diklasifikasikan berdasarkan jam mulainya.
    for ($i = 0; $i < $jam; $i++) {
        $h = (int)date('G', $awal + $i * 3600);

        if ($h >= 16 && $h < 19)        $afterWork++;
        elseif ($h >= 22 || $h < 6)     $lateNight++;
        else                            $reguler++;
    }

    return biayaPaket($reguler, paketReguler($kategori))
         + $afterWork * hargaAfterWork($kategori)
         + biayaPaket($lateNight, paketLateNight($kategori));
}

/**
 * Hitung biaya sesi.
 * $selesai = null berarti sesi masih berjalan (dihitung sampai sekarang).
 * $tarifDasar dipakai hanya jika kategori perangkat tidak dikenali.
 */
function hitungBiayaSesi($kategori, $mulai, $selesai, $tarifDasar) {
    $awal  = strtotime($mulai);
    $akhir = $selesai ? strtotime($selesai) : time();

    if (!$awal || !$akhir) {
        throw new RuntimeException('Format waktu tidak valid.');
    }

    if ($selesai === null && $akhir < $awal) {
        $akhir = $awal; // sesi berjalan yang mulai di masa depan
    }

    if ($akhir < $awal) {
        throw new RuntimeException('Waktu selesai harus sama dengan atau setelah waktu mulai.');
    }

    $jam = max(1, (int)ceil(($akhir - $awal) / 3600));

    if ($kategori === 'PC')                      return biayaPC($awal, $jam);
    if ($kategori === 'PS4' || $kategori === 'PS5') return biayaKonsol($kategori, $awal, $jam);

    return $jam * (float)$tarifDasar; // kategori tidak dikenali
}

/** Baris ringkasan daftar harga untuk ditampilkan di kartu perangkat. */
function ringkasanHarga($kategori) {
    if ($kategori === null) return [];

    $paket = [];
    foreach (paketReguler($kategori) as $jam => $harga) {
        $paket[] = $jam . ' jam ' . rupiah($harga);
    }
    $baris = [implode(' · ', $paket)];

    if ($kategori === 'PC') {
        $baris[] = 'Pagi (07.00–12.00): ' . rupiah(HARGA_PC_PAGI);
        $baris[] = 'Malam (22.00–06.00): ' . rupiah(HARGA_PC_MALAM);
    } else {
        $late = paketLateNight($kategori);
        $baris[] = 'After Work (16.00–19.00): ' . rupiah(hargaAfterWork($kategori)) . '/jam';
        $baris[] = 'Late Night (22.00–06.00): ' . rupiah($late[1]) . '/jam, 6 jam ' . rupiah($late[6]);
    }

    return $baris;
}