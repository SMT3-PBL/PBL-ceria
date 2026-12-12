-- =====================================================================
-- Migrasi: lebur tabel pembayaran ke tabel pesanan (PostgreSQL / Neon)
-- Jalankan per LANGKAH, jangan sekaligus.
-- =====================================================================


-- ---------------------------------------------------------------------
-- LANGKAH 0: PENGECEKAN (hanya SELECT, aman dijalankan kapan saja)
-- ---------------------------------------------------------------------

-- 0a. Harus kosong. Kalau ada hasil, berarti satu pesanan punya lebih dari
--     satu baris pembayaran dan tidak bisa dilebur begitu saja.
SELECT id_pesanan, COUNT(*) AS jumlah
  FROM pembayaran
 GROUP BY id_pesanan
HAVING COUNT(*) > 1;

-- 0b. Samakan tipe kolom waktu_konfirmasi di LANGKAH 1 dengan hasil ini
--     ("timestamp without time zone" atau "timestamp with time zone").
SELECT column_name, data_type
  FROM information_schema.columns
 WHERE table_name = 'pembayaran' AND column_name = 'waktu_konfirmasi';

-- 0c. Nilai yang dipakai sekarang (pastikan cocok dengan CHECK di LANGKAH 3).
SELECT DISTINCT metode_bayar, status_pembayaran FROM pembayaran;


-- ---------------------------------------------------------------------
-- LANGKAH 1 + 2: TAMBAH KOLOM DAN PINDAHKAN DATA (satu transaksi)
-- ---------------------------------------------------------------------
BEGIN;

ALTER TABLE pesanan
  ADD COLUMN metode_bayar       varchar(10),
  ADD COLUMN jumlah_bayar       numeric(12,2),
  ADD COLUMN bukti_bayar        text,
  ADD COLUMN status_pembayaran  varchar(15) NOT NULL DEFAULT 'belum_lunas',
  ADD COLUMN waktu_konfirmasi   timestamptz;  -- sama dengan skema (TIMESTAMPTZ)

UPDATE pesanan p
   SET metode_bayar      = b.metode_bayar,
       jumlah_bayar      = b.jumlah_bayar,
       bukti_bayar       = b.bukti_bayar,
       status_pembayaran = b.status_pembayaran,
       waktu_konfirmasi  = b.waktu_konfirmasi
  FROM pembayaran b
 WHERE b.id_pesanan = p.id_pesanan;

-- Verifikasi sebelum COMMIT: dua angka ini harus sama dengan jumlah baris pembayaran.
SELECT (SELECT COUNT(*) FROM pembayaran)                       AS baris_pembayaran,
       (SELECT COUNT(*) FROM pesanan WHERE metode_bayar IS NOT NULL) AS pesanan_terisi;

-- Kalau sama: COMMIT;   Kalau beda: ROLLBACK;
COMMIT;


-- ---------------------------------------------------------------------
-- LANGKAH 3 (opsional tapi disarankan): BATASAN NILAI
-- ---------------------------------------------------------------------
ALTER TABLE pesanan
  ADD CONSTRAINT chk_pesanan_metode_bayar
      CHECK (metode_bayar IN ('qris', 'tunai')),          -- NULL tetap lolos
  ADD CONSTRAINT chk_pesanan_status_pembayaran
      CHECK (status_pembayaran IN ('belum_lunas', 'lunas'));


-- ---------------------------------------------------------------------
-- LANGKAH 3b: SAMAKAN DENGAN skema.sql (metode_bayar & jumlah_bayar NOT NULL)
-- Pesanan lama yang tidak punya baris pembayaran masih NULL di dua kolom ini.
-- Cek dulu:
--   SELECT id_pesanan FROM pesanan WHERE metode_bayar IS NULL;
-- Kalau itu cuma data uji, hapus saja:
--   DELETE FROM pesanan WHERE metode_bayar IS NULL;
-- (detail_pesanan ikut terhapus karena ON DELETE CASCADE)
-- Atau isi manual, misalnya:
--   UPDATE pesanan p SET metode_bayar = 'tunai',
--          jumlah_bayar = COALESCE((SELECT SUM(subtotal) FROM detail_pesanan d
--                                   WHERE d.id_pesanan = p.id_pesanan), 0)
--    WHERE metode_bayar IS NULL;
-- Setelah tidak ada yang NULL:
-- ALTER TABLE pesanan
--   ALTER COLUMN metode_bayar SET NOT NULL,
--   ALTER COLUMN jumlah_bayar SET NOT NULL;


-- ---------------------------------------------------------------------
-- LANGKAH 4: HAPUS TABEL LAMA
-- Jalankan HANYA setelah Pesanan.php, checkout_process.php, dan
-- Laporan.php sudah diubah dan dites (checkout QRIS, tunai, konfirmasi seller).
-- ---------------------------------------------------------------------
-- DROP TABLE pembayaran;