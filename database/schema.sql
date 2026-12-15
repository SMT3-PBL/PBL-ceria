-- ============================================================
-- Sistem Pemesanan Multi-Tenant Berbasis QR Code Meja
-- Database: pbl-ceria (PostgreSQL / Neon)
-- Sesuai ERD terbaru: 6 tabel
-- ============================================================

BEGIN;

-- Bersihkan kalau dijalankan ulang (HAPUS blok ini kalau database sudah berisi data tim)
DROP TABLE IF EXISTS detail_pesanan CASCADE;
DROP TABLE IF EXISTS pesanan        CASCADE;
DROP TABLE IF EXISTS sesi_pembeli   CASCADE;
DROP TABLE IF EXISTS menu           CASCADE;
DROP TABLE IF EXISTS tenant         CASCADE;
DROP TABLE IF EXISTS pengguna       CASCADE;

-- ------------------------------------------------------------
-- 1. pengguna (akun penjual / admin)
-- ------------------------------------------------------------
CREATE TABLE pengguna (
    id_pengguna    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama           VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,            -- hasil password_hash() PHP
    role           VARCHAR(10)  NOT NULL DEFAULT 'seller'
                   CHECK (role IN ('seller', 'admin'))
);

-- ------------------------------------------------------------
-- 2. tenant
-- ------------------------------------------------------------
CREATE TABLE tenant (
    id_tenant      INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_tenant    VARCHAR(100) NOT NULL,
    deskripsi      TEXT,
    status_tenant  VARCHAR(10)  NOT NULL DEFAULT 'tutup'
                   CHECK (status_tenant IN ('buka', 'tutup')),
    qr_pembayaran  VARCHAR(255),                     -- path gambar QRIS statis
    id_pengguna    INT NOT NULL
                   REFERENCES pengguna (id_pengguna)
                   ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE INDEX idx_tenant_pengguna ON tenant (id_pengguna);

-- ------------------------------------------------------------
-- 3. menu (tanpa stok)
-- ------------------------------------------------------------
CREATE TABLE menu (
    id_menu      INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_menu    VARCHAR(100) NOT NULL,
    deskripsi    TEXT,
    harga        NUMERIC(12,2) NOT NULL CHECK (harga >= 0),
    kategori     VARCHAR(20) NOT NULL
                 CHECK (kategori IN ('Makanan', 'Snack', 'Minuman')),
    status_menu  VARCHAR(10) NOT NULL DEFAULT 'tersedia'
                 CHECK (status_menu IN ('tersedia', 'habis')),
    id_tenant    INT NOT NULL
                 REFERENCES tenant (id_tenant)
                 ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE INDEX idx_menu_tenant   ON menu (id_tenant);
CREATE INDEX idx_menu_kategori ON menu (kategori);

-- ------------------------------------------------------------
-- 4. sesi_pembeli
-- ------------------------------------------------------------
CREATE TABLE sesi_pembeli (
    id_sesi           INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    token_sesi_hash   VARCHAR(64) NOT NULL UNIQUE,   -- hash (mis. SHA-256 hex) dari token sesi
    dibuat_pada       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    kadaluwarsa_pada  TIMESTAMPTZ NOT NULL,
    status_sesi       VARCHAR(15) NOT NULL DEFAULT 'aktif'
                      CHECK (status_sesi IN ('aktif', 'selesai', 'kadaluwarsa')),
    no_meja           VARCHAR(10) NOT NULL,
    nama              VARCHAR(100) NOT NULL
);

CREATE INDEX idx_sesi_status ON sesi_pembeli (status_sesi, kadaluwarsa_pada);

-- ------------------------------------------------------------
-- 5. pesanan (checkout per tenant, pembayaran ikut di sini)
-- ------------------------------------------------------------
CREATE TABLE pesanan (
    id_pesanan         INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    tanggal_pesanan    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    no_antrean         INT CHECK (no_antrean > 0),   -- boleh NULL sampai antrean diberikan
    tanggal_antrean    DATE,                         -- nomor antrean reset tiap hari per tenant
    status_pesanan     VARCHAR(15) NOT NULL DEFAULT 'menunggu'
                       CHECK (status_pesanan IN
                              ('menunggu', 'diproses', 'siap', 'selesai', 'dibatalkan')),
    id_tenant          INT NOT NULL
                       REFERENCES tenant (id_tenant)
                       ON UPDATE CASCADE ON DELETE RESTRICT,
    id_sesi            INT NOT NULL
                       REFERENCES sesi_pembeli (id_sesi)
                       ON UPDATE CASCADE ON DELETE CASCADE,
    catatan            TEXT,
    metode_bayar       VARCHAR(10) NOT NULL
                       CHECK (metode_bayar IN ('qris', 'tunai')),
    jumlah_bayar       NUMERIC(12,2) CHECK (jumlah_bayar >= 0),
    bukti_bayar        VARCHAR(255),                 -- path unggahan bukti QRIS
    status_pembayaran  VARCHAR(25) NOT NULL DEFAULT 'belum_bayar'
                       CHECK (status_pembayaran IN
                              ('belum_bayar', 'menunggu_konfirmasi', 'lunas', 'ditolak')),
    waktu_konfirmasi   TIMESTAMPTZ,
    -- satu nomor antrean hanya sekali per tenant per hari
    CONSTRAINT uq_antrean_per_hari UNIQUE (id_tenant, tanggal_antrean, no_antrean)
);

CREATE INDEX idx_pesanan_sesi   ON pesanan (id_sesi);
CREATE INDEX idx_pesanan_tenant ON pesanan (id_tenant, status_pesanan);

-- ------------------------------------------------------------
-- 6. detail_pesanan (nama_menu & harga_satuan = snapshot saat checkout)
-- ------------------------------------------------------------
CREATE TABLE detail_pesanan (
    id_detail     INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_menu     VARCHAR(100) NOT NULL,
    harga_satuan  NUMERIC(12,2) NOT NULL CHECK (harga_satuan >= 0),
    jumlah        INT NOT NULL CHECK (jumlah > 0),
    subtotal      NUMERIC(12,2) NOT NULL,
    id_pesanan    INT NOT NULL
                  REFERENCES pesanan (id_pesanan)
                  ON UPDATE CASCADE ON DELETE CASCADE,
    id_menu       INT
                  REFERENCES menu (id_menu)
                  ON UPDATE CASCADE ON DELETE SET NULL,
    catatan       TEXT,
    CONSTRAINT chk_subtotal CHECK (subtotal = jumlah * harga_satuan)
);

CREATE INDEX idx_detail_pesanan ON detail_pesanan (id_pesanan);
CREATE INDEX idx_detail_menu    ON detail_pesanan (id_menu);

COMMIT;