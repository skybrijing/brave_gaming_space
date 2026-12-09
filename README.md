## 📋 Persyaratan Sistem

| Komponen | Versi Minimum | Rekomendasi |
|---|---|---|
| **PHP** | 7.4+ | **8.1 / 8.2** |
| **MySQL / MariaDB** | 5.7 / 10.3+ | **MySQL 8 / MariaDB 10.5+** |
| **Web Server** | Apache / Nginx | **Laragon (Apache)** |
| **Browser** | Chrome 90+, Firefox 88+, Edge 90+ | Terbaru |
| **Koneksi Internet** | Untuk CDN (Tailwind, Iconify) | Wajib |

> ⚠️ **PHP Extension wajib aktif**: `mysqli`, `mbstring`, `json`, `openssl`

---

## 🚀 Langkah Instalasi (Laragon)

### 1️⃣ Install Laragon

1. Download **Laragon Full** dari [laragon.org/download](https://laragon.org/download/)
2. Jalankan installer, pilih:
   - ✅ **Full** (sudah termasuk Apache, MySQL, PHP)
   - ✅ PHP **8.1** atau **8.2**
   - ✅ MySQL **8.x**
3. Klik **Start All** di Laragon untuk menyalakan Apache & MySQL

### 2️⃣ Clone Project ke Folder Laragon

Buka **Command Prompt / Git Bash**, lalu jalankan:

```bash
cd C:\laragon\www
git clone https://github.com/skybrijing/brave-gaming-space.git
cd brave-gaming-space
```

Atau jika belum ada di GitHub — download ZIP → ekstrak ke `C:\laragon\www\brave-gaming-space\`

### 3️⃣ Buat Database

1. Klik kanan ikon Laragon di tray → **MySQL** → **HeidiSQL** (atau **phpMyAdmin**)
2. Buat database baru dengan nama: **`brave_gaming`**
3. Pilih collation: **`utf8mb4_general_ci`**
4. Klik **OK** / **Create**

Atau via terminal MySQL:

```sql
CREATE DATABASE brave_gaming CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

### 4️⃣ Import Struktur Database

Buka HeidiSQL → pilih database `brave_gaming` → klik **File → Run SQL File** → pilih file `database/brave_gaming.sql`.

Atau : 
Buka phpMyAdmin: Akses lewat http://localhost/phpmyadmin atau melalui menu phpMyAdmin di panel kontrol hosting.
Pilih database tujuan: Klik nama database pada panel sebelah kiri agar posisi aktif berada di dalam database tersebut.
Buka tab Import: Klik tab Import (atau Impor) di menu navigasi bagian atas.
Pilih file database: Klik tombol Choose File / Browse, cari file .sql di komputer kamu, lalu pilih.
Jalankan proses: Gulir ke bawah dan klik Go (atau Kirim), lalu tunggu hingga muncul notifikasi impor berhasil.


Atau via terminal:

```bash
# Ganti path sesuai lokasi mysql Laragon Anda
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql -u root brave_gaming < database/brave_gaming.sql
```


## 🔒 Keamanan (Catatan Penting)

- ✅ Semua query pakai **prepared statement** (anti SQL injection)
- ✅ Semua output pakai `htmlspecialchars()` (anti XSS)
- ✅ CSRF token pada form booking VIP publik
- ⚠️ **Ganti password default admin** sebelum production
- ⚠️ **Aktifkan HTTPS** di production (Let's Encrypt / Cloudflare)
- ⚠️ **Jangan commit** `config/koneksi.php` dengan kredensial production ke GitHub
- ⚠️ Tambahkan file `.gitignore` untuk `config/koneksi.php` jika berisi password sensitif

Contoh `.gitignore`:

```
# Konfigurasi lokal
config/koneksi.php

# Cache & log
*.log
.DS_Store
Thumbs.db
.vscode/
node_modules/
```



## 🛠️ Teknologi

- **Backend** — PHP 8.x (native, tanpa framework)
- **Database** — MySQL 8 / MariaDB 10.5+
- **Frontend** — Tailwind CSS 3 (CDN) + CSS kustom
- **JavaScript** — Vanilla JS (tanpa jQuery)
- **Icons** — Iconify API + Simple Icons fallback
- **Font** — System font (Arial, sans-serif)
- **Development** — Laragon (Apache + MySQL + PHP)

---
