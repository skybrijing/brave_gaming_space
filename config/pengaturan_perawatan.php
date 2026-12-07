<?php
/**
 * config/pengaturan_perawatan.php
 * Helper catatan perawatan global — ditampilkan ke pelanggan
 */

if (!function_exists('siapkanTabelPengaturanPerawatan')) {
    function siapkanTabelPengaturanPerawatan($conn) {
        static $sudah = false;
        if ($sudah) return;

        $conn->query("
            CREATE TABLE IF NOT EXISTS pengaturan_perawatan (
                id TINYINT PRIMARY KEY DEFAULT 1,
                catatan VARCHAR(500) DEFAULT NULL,
                diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");
        $conn->query("INSERT IGNORE INTO pengaturan_perawatan (id, catatan) VALUES (1, NULL)");
        $sudah = true;
    }
}

if (!function_exists('getCatatanPerawatan')) {
    function getCatatanPerawatan($conn) {
        siapkanTabelPengaturanPerawatan($conn);
        $res = $conn->query("SELECT catatan, diperbarui_pada FROM pengaturan_perawatan WHERE id = 1");
        $row = $res ? $res->fetch_assoc() : null;
        return $row ?: ['catatan' => null, 'diperbarui_pada' => null];
    }
}

if (!function_exists('setCatatanPerawatan')) {
    function setCatatanPerawatan($conn, $catatan) {
        siapkanTabelPengaturanPerawatan($conn);
        $catatan = trim((string)$catatan);
        if ($catatan === '') $catatan = null;

        $stmt = $conn->prepare("UPDATE pengaturan_perawatan SET catatan = ? WHERE id = 1");
        $stmt->bind_param('s', $catatan);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('hitungPerangkatPerawatan')) {
    function hitungPerangkatPerawatan($conn) {
        $res = $conn->query("SELECT COUNT(*) AS n FROM perangkat WHERE status = 'Perawatan'");
        return $res ? (int)$res->fetch_assoc()['n'] : 0;
    }
}

/**
 * Ambil data perawatan siap-tampil untuk pelanggan.
 * Return: ['tampil' => bool, 'catatan' => string, 'jumlah' => int]
 */
if (!function_exists('getInfoPerawatanPelanggan')) {
    function getInfoPerawatanPelanggan($conn) {
        $jumlah = hitungPerangkatPerawatan($conn);
        $data   = getCatatanPerawatan($conn);
        $catatan = trim((string)($data['catatan'] ?? ''));

        return [
            'tampil'  => ($jumlah > 0),
            'catatan' => $catatan,
            'jumlah'  => $jumlah,
        ];
    }
}