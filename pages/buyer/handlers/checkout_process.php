<?php
// handlers/checkout_process
require_once __DIR__ . '/../../../includes/init.php';
require_once __DIR__ . '/../../../models/Menu.php';
require_once __DIR__ . '/../../../models/Pesanan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  die('DEBUG: request bukan POST.');
}

$sesi      = sesi_pembeli();
$idTenant  = (int)($_POST['id_tenant'] ?? 0);
$metode    = $_POST['metode_bayar'] ?? '';
$menuModel = new Menu($pdo);

if (!in_array($metode, ['qris', 'tunai'], true)) {
  die('DEBUG: metode pembayaran tidak valid: ' . htmlspecialchars($metode));
}

// pesanan.id_sesi wajib diisi
if (empty($sesi['id_sesi'])) {
  echo '<pre>DEBUG: sesi pembeli tidak punya id_sesi. Isi $sesi:' . "\n";
  var_dump($sesi);
  echo '</pre>';
  exit;
}

// 1. Item keranjang milik tenant ini
$itemCheckout = array_filter(
  $_SESSION['cart'] ?? [],
  fn($i) => (int)($i['id_tenant'] ?? 0) === $idTenant
);
if (empty($itemCheckout)) {
  echo '<pre>DEBUG: keranjang kosong untuk tenant ' . $idTenant . "\n";
  var_dump($_SESSION['cart'] ?? null);
  echo '</pre>';
  exit;
}

// 2. Hitung ulang dari database
$baris = [];
$total = 0;
foreach ($itemCheckout as $idMenu => $item) {
  $menu = $menuModel->getMenuById((string)$idMenu);
  if (!$menu) {
    die("DEBUG: menu $idMenu tidak ada di database.");
  }
  if ((int)$menu['id_tenant'] !== $idTenant) {
    die("DEBUG: menu $idMenu bukan milik tenant $idTenant.");
  }
  if ($menu['status_menu'] !== 'tersedia') {
    die("DEBUG: status_menu menu $idMenu adalah '" . htmlspecialchars($menu['status_menu']) . "', bukan 'tersedia'.");
  }

  $jumlah   = max(1, (int)$item['jumlah']);
  $subtotal = $menu['harga'] * $jumlah;
  $total   += $subtotal;
  $baris[]  = [
    'id_menu'   => (int)$idMenu,
    'nama_menu' => $menu['nama_menu'],
    'harga'     => $menu['harga'],
    'jumlah'    => $jumlah,
    'subtotal'  => $subtotal,
  ];
}

// Catatan untuk pesanan ini (satu catatan per tenant, opsional; kosong = NULL)
$catatanPesanan = mb_substr(trim((string)($_SESSION['cart_catatan'][$idTenant] ?? '')), 0, 200);
$catatanPesanan = $catatanPesanan !== '' ? $catatanPesanan : null;

// 3. Validasi & simpan bukti bayar (hanya QRIS)
$namaFileBukti = null;
$folder = __DIR__ . '/../../../uploads/bukti/';
if ($metode === 'qris') {
  $f = $_FILES['bukti_bayar'] ?? null;
  if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
    die('Bukti bayar wajib diunggah.');
  }
  if ($f['size'] > 2 * 1024 * 1024) {
    die('Ukuran bukti bayar maksimal 2MB.');
  }
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
  if (!$ekstensi) {
    die('Format harus JPG, PNG, atau WEBP.');
  }
  if (!is_dir($folder)) mkdir($folder, 0775, true);

  $namaFileBukti = 'bukti_' . bin2hex(random_bytes(8)) . '.' . $ekstensi;
  if (!move_uploaded_file($f['tmp_name'], $folder . $namaFileBukti)) {
    die('Gagal menyimpan bukti bayar.');
  }
}

// 4. Simpan lewat model (transaksi diurus di dalam Pesanan::buat)
try {
  $idPesanan = Pesanan::buat(
    $pdo,
    $idTenant,
    (int)$sesi['id_sesi'],
    $catatanPesanan,
    $metode,
    (float)$total,
    $namaFileBukti,
    $baris
  );
} catch (Throwable $e) {
  if ($namaFileBukti) @unlink($folder . $namaFileBukti);
  die('DEBUG: ' . htmlspecialchars($e->getMessage()));
}

// 5. Kosongkan item tenant ini dari keranjang
foreach (array_keys($itemCheckout) as $idMenu) {
  unset($_SESSION['cart'][$idMenu]);
}
unset($_SESSION['cart_catatan'][$idTenant]);

header('Location: ' . url('pages/buyer/status.php?id_pesanan=' . $idPesanan));
exit;