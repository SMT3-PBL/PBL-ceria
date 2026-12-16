<?php
// pages/buyer/handlers/keranjang_ajax.php
// Endpoint JSON untuk keranjang, dipanggil lewat fetch dari pilih_menu.php.
// Aksi: add, decrease, catatan, state. Aksi 'lanjut' tetap lewat handlers/keranjang.php.
require_once __DIR__ . '/../../../includes/init.php';
require_once __DIR__ . '/../../../models/Tenant.php';
require_once __DIR__ . '/../../../models/Menu.php';

function kirim_json(array $data, int $kode = 200) {
  http_response_code($kode);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

/** Keadaan keranjang terkini untuk satu tenant (dikirim balik ke browser). */
function state_keranjang(PDO $pdo, int $idTenant): array {
  $cart = $_SESSION['cart'] ?? [];
  $itemKeranjang = array_filter($cart, fn($i) => (int)($i['id_tenant'] ?? 0) === $idTenant);

  $qty = [];
  $menuTersedia = [];
  foreach ((new Menu($pdo))->getMenusByTenant((string)$idTenant) as $menu) {
    $menuTersedia[(int)$menu['id_menu']] = $menu['status_menu'] === 'tersedia';
  }

  $total = 0;
  foreach ($itemKeranjang as $id => $i) {
    $qty[(int)$id] = (int)$i['jumlah'];
    $total += $i['harga'] * $i['jumlah'];
  }

  // Jumlah item per tenant (badge di daftar tenant)
  $badges = [];
  foreach ($cart as $i) {
    $tid = (int)($i['id_tenant'] ?? 0);
    if ($tid) {
      $badges[$tid] = ($badges[$tid] ?? 0) + (int)$i['jumlah'];
    }
  }

  ob_start();
  require __DIR__ . '/../../../includes/keranjang_isi.php';
  $html = ob_get_clean();

  return [
    'id_tenant'  => $idTenant,
    'qty'        => (object)$qty,
    'jenis'      => count($itemKeranjang),
    'total'      => $total,
    'total_text' => 'Rp' . number_format($total, 0, ',', '.'),
    'badges'     => (object)$badges,
    'menu_tersedia' => (object)$menuTersedia,
    'html'       => $html,
  ];
}

function gagal(int $idTenant, string $pesan, int $kode = 422) {
  global $pdo;
  kirim_json(state_keranjang($pdo, $idTenant) + ['ok' => false, 'pesan' => $pesan], $kode);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  kirim_json(['ok' => false, 'pesan' => 'Metode tidak valid.'], 405);
}
if (empty($_SESSION['sesi']['id_sesi'])) {
  kirim_json(['ok' => false, 'pesan' => 'Sesi berakhir, silakan scan ulang QR meja.'], 401);
}

$action   = $_POST['action'] ?? '';
$idTenant = (int)($_POST['id_tenant'] ?? 0);
$idMenu   = (int)($_POST['id_menu'] ?? 0);

if (!in_array($action, ['add', 'decrease', 'catatan', 'state'], true) || $idTenant <= 0) {
  kirim_json(['ok' => false, 'pesan' => 'Permintaan tidak valid.'], 400);
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

if ($action === 'add') {
  // Tenant harus buka (cara pengecekan sama dengan pilih_menu.php)
  $tenantModel = new Tenant($pdo);
  $idBuka = array_map(
    'intval',
    array_column(array_filter($tenantModel->semua(), fn($t) => $t['status_tenant'] === 'buka'), 'id_tenant')
  );
  if (!in_array($idTenant, $idBuka, true)) {
    gagal($idTenant, 'Tenant sedang tutup.');
  }

  $menu = (new Menu($pdo))->getMenuById((string)$idMenu);
  if (!$menu || (int)$menu['id_tenant'] !== $idTenant) {
    gagal($idTenant, 'Menu tidak ditemukan.');
  }
  if ($menu['status_menu'] !== 'tersedia') {
    gagal($idTenant, 'Menu sedang habis.');
  }

  if (isset($_SESSION['cart'][$idMenu])) {
    if ((int)$_SESSION['cart'][$idMenu]['jumlah'] >= 99) {
      gagal($idTenant, 'Jumlah maksimal 99 per menu.');
    }
    $_SESSION['cart'][$idMenu]['jumlah']++;
  } else {
    $_SESSION['cart'][$idMenu] = [
      'id_tenant' => $idTenant,
      'nama_menu' => $menu['nama_menu'],
      'harga'     => $menu['harga'],
      'jumlah'    => 1,
      'catatan'   => '',
    ];
  }
}

if ($action === 'decrease') {
  if (isset($_SESSION['cart'][$idMenu]) && (int)$_SESSION['cart'][$idMenu]['id_tenant'] === $idTenant) {
    $_SESSION['cart'][$idMenu]['jumlah']--;
    if ($_SESSION['cart'][$idMenu]['jumlah'] <= 0) {
      unset($_SESSION['cart'][$idMenu]);
    }
  }
}

if ($action === 'catatan') {
  // Catatan disimpan di item menu itu sendiri
  if (isset($_SESSION['cart'][$idMenu]) && (int)$_SESSION['cart'][$idMenu]['id_tenant'] === $idTenant) {
    $catatan = preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)($_POST['catatan'] ?? '')) ?? '';
    $_SESSION['cart'][$idMenu]['catatan'] = mb_substr(trim($catatan), 0, 200);
  }
}

kirim_json(state_keranjang($pdo, $idTenant) + ['ok' => true]);