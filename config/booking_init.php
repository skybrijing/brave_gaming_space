<?php
function siapkanTabelBooking(mysqli $conn): void
{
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
            status ENUM('Menunggu','Dipesan','Selesai','Dibatalkan') NOT NULL DEFAULT 'Dipesan',
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (perangkat_id),
            INDEX (waktu_mulai),
            INDEX (status)
        ) ENGINE=InnoDB
    ");

    // Tabel lama belum punya status 'Menunggu' -> tambahkan.
    $col = $conn->query("SHOW COLUMNS FROM booking_vip LIKE 'status'");
    $row = $col ? $col->fetch_assoc() : null;
    if ($row && strpos($row['Type'], 'Menunggu') === false) {
        $conn->query("
            ALTER TABLE booking_vip
            MODIFY status ENUM('Menunggu','Dipesan','Selesai','Dibatalkan')
            NOT NULL DEFAULT 'Dipesan'
        ");
    }
}