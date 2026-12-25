# Sistem Pemesanan Multi-Tenant Berbasis QR Code Meja

Aplikasi berbasis web untuk mempermudah pemesanan makanan dan minuman pada lingkungan usaha/food court dengan banyak stan (*multi-tenant*). Pembeli memindai QR Code meja tanpa perlu membuat akun (*guest checkout*), memilih tenant dan menu, melakukan pembayaran Tunai atau QRIS (unggah bukti bayar), serta memantau status antrean pesanan. Penjual mengelola menu, mengonfirmasi pembayaran, dan memperbarui status dapur melalui portal tenant.

## Tim Pengembang (Kelompok 2 — SIB 2C)
- **Aqillah Zakky Ramadana** (`254107060021`) — Ketua Tim & Lead Backend Developer
- **Abdullah Faqih Khumaini** (`254107060067`) — Analis & Backend Developer
- **Angela Salma** (`254107060006`) — Database Admin & QA/Penguji
- **Lukman Wibowo** (`254107060139`) — UI/UX Designer & Dokumentator
- **Rochiszigma Fich Kinara** (`254107060057`) — Frontend Developer

## Mata Kuliah Terintegrasi
- **Pemrograman Web** — Milyun Ni’ma Shoumi, S.Kom., M.Kom.
- **Basis Data Lanjut** — Moch Zawaruddin Abdullah, S.ST., M.Kom.
- **UI/UX** — Anugrah Nur Rahmanto, S.Sn., M.Ds.

Program Studi D-IV Sistem Informasi Bisnis, Jurusan Teknologi Informasi, Politeknik Negeri Malang (2026).

## Fitur Utama
- **Pembeli:** Scan QR Code meja, sesi pembeli sementara (`sesi_pembeli`), katalog tenant & menu, keranjang terpisah per tenant, catatan per transaksi, pembayaran Tunai & QRIS (unggah bukti transfer), pelacakan status pesanan.
- **Penjual (Tenant):** Login portal penjual, dashboard **Pesanan Masuk** (statistik harian, filter & pencarian antrean), verifikasi pembayaran (`belum_lunas` → `lunas`), pembaruan status berurutan (`menunggu_pembayaran` → `diterima` → `diproses` → `siap_diambil` → `selesai` / `dibatalkan`), kelola menu (CRUD), laporan penjualan.
- **Administrator:** Pengelolaan akun penjual dan data tenant.

## Teknologi
- **Backend:** PHP Native 8.1+ (Arsitektur MVC, PDO PostgreSQL)
- **Database:** PostgreSQL (`pengguna`, `tenant`, `menu`, `sesi_pembeli`, `pesanan`, `detail_pesanan`, `pembayaran`)
- **Frontend:** HTML5, Tailwind CSS, JavaScript
- **Tools Lokal:** Laragon, DBeaver, Git

## Struktur Direktori Utama
```text
├── includes/                 # Inisialisasi sesi, koneksi DB, helper, header/layout
├── models/                   # Lapisan query database (mis. Pesanan.php)
├── pages/
│   ├── login.php             # Halaman masuk penjual & admin
│   ├── handlers/             # Pemroses autentikasi
│   └── seller/dashboard/
│       ├── pesanan_masuk.php # Tampilan antrean & detail pesanan penjual
│       └── handlers/         # pesanan_process.php (POST handler + CSRF + PRG)
├── .env.example              # Template variabel lingkungan (tanpa kredensial asli)
└── README.md
```

## Cara Menjalankan di Lokal
1. Clone repositori dan pindah ke tag `milestone-3`:
   ```bash
   git clone <url-repositori>
   git checkout milestone-3
   ```
2. Pastikan PostgreSQL dan ekstensi PHP `pdo_pgsql` sudah aktif (misalnya melalui Laragon).
3. Buat database PostgreSQL baru (default: `pbl-ceria`) lalu impor skema tabel/migrasi SQL yang tersedia di repositori.
4. Salin `.env.example` menjadi `.env`, kemudian isi kredensial database lokal Anda:
   ```bash
   cp .env.example .env
   ```
5. Jalankan aplikasi melalui server lokal (`http://localhost/...`) atau `php -S localhost:8000` sesuai konfigurasi `APP_URL` di `.env`.

## Keamanan & Konfigurasi
- Repositori tidak menyimpan file `.env`, kata sandi database, kunci API, maupun berkas bukti pembayaran pengguna.
- Form aksi `POST` dilindungi token CSRF, query database menggunakan *PDO Prepared Statements*, pembaruan aksi memakai pola *Post-Redirect-Get (PRG)*, dan akses data pesanan dibatasi per `id_tenant`.
- Kredensial akun uji coba untuk penilaian dosen tidak dicantumkan di repositori ini dan disampaikan melalui kanal pengumpulan tugas kelas.
