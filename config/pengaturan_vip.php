<?php
/**
 * config/pengaturan_vip.php
 * Helper status aktif/nonaktif Booking VIP (global, dipakai admin & publik)
 */

if (!function_exists('siapkanTabelPengaturanVip')) {
    function siapkanTabelPengaturanVip($conn) {
        static $sudah = false;
        if ($sudah) return;

        $conn->query("
            CREATE TABLE IF NOT EXISTS pengaturan_vip (
                id TINYINT PRIMARY KEY DEFAULT 1,
                booking_vip_aktif TINYINT(1) NOT NULL DEFAULT 1,
                pesan_nonaktif VARCHAR(255) DEFAULT NULL,
                diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");
        $conn->query("INSERT IGNORE INTO pengaturan_vip (id, booking_vip_aktif) VALUES (1, 1)");
        $sudah = true;
    }
}

if (!function_exists('getPengaturanVip')) {
    function getPengaturanVip($conn) {
        siapkanTabelPengaturanVip($conn);
        $res = $conn->query("SELECT booking_vip_aktif, pesan_nonaktif, diperbarui_pada
                             FROM pengaturan_vip WHERE id = 1");
        $row = $res ? $res->fetch_assoc() : null;
        return $row ?: [
            'booking_vip_aktif' => 1,
            'pesan_nonaktif'    => null,
            'diperbarui_pada'   => null,
        ];
    }
}

if (!function_exists('bookingVipAktif')) {
    function bookingVipAktif($conn) {
        return (int) getPengaturanVip($conn)['booking_vip_aktif'] === 1;
    }
}

if (!function_exists('setBookingVipAktif')) {
    function setBookingVipAktif($conn, $aktif, $pesan = null) {
        siapkanTabelPengaturanVip($conn);
        $aktif = $aktif ? 1 : 0;
        $pesan = ($pesan === '' || $pesan === null) ? null : $pesan;

        $stmt = $conn->prepare(
            "UPDATE pengaturan_vip SET booking_vip_aktif = ?, pesan_nonaktif = ? WHERE id = 1"
        );
        $stmt->bind_param('is', $aktif, $pesan);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}