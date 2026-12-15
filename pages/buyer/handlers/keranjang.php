<?php
require_once __DIR__ . '/../../../includes/init.php';
require_once __DIR__ . '/../../../models/Menu.php';

$menuModel = new Menu($pdo);

if (!isset($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

$id_menu   = (int)($_POST['id_menu'] ?? 0);
$id_tenant = (int)($_POST['id_tenant'] ?? 0);
$kategori  = $_POST['kategori'] ?? 'Semua Menu';
$action    = $_POST['action'] ?? '';

if ($action === 'add') {
  $menu = $menuModel->getMenuById((string)$id_menu);

  if ($menu) {
    if (isset($_SESSION['cart'][$id_menu])) {
      $_SESSION['cart'][$id_menu]['jumlah']++;
    } else {
      $_SESSION['cart'][$id_menu] = [
        'nama_menu' => $menu['nama_menu'],
        'harga'     => $menu['harga'],
        'id_tenant' => (int)$menu['id_tenant'],
        'jumlah'    => 1,
        'catatan'   => '',
      ];
    }
  }
} elseif ($action === 'lanjut' && $id_tenant > 0) {
  // Tombol Lanjut Pembayaran: simpan catatan tiap menu (maks. 200 karakter), lalu ke checkout
  foreach ((array)($_POST['catatan'] ?? []) as $idItem => $teks) {
    if (!is_string($teks) || (int)($_SESSION['cart'][$idItem]['id_tenant'] ?? 0) !== $id_tenant) {
      continue;
    }
    $teks = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $teks) ?? '';
    $_SESSION['cart'][$idItem]['catatan'] = mb_substr(trim($teks), 0, 200);
  }

  // Hanya lanjut kalau keranjang tenant ini ada isinya
  $adaItem = false;
  foreach ($_SESSION['cart'] as $item) {
    if ((int)($item['id_tenant'] ?? 0) === $id_tenant) {
      $adaItem = true;
      break;
    }
  }

  if ($adaItem) {
    header('Location: ../checkout.php?id_tenant=' . $id_tenant);
    exit;
  }
} elseif ($action === 'decrease' && isset($_SESSION['cart'][$id_menu])) {
  $_SESSION['cart'][$id_menu]['jumlah']--;
  if ($_SESSION['cart'][$id_menu]['jumlah'] <= 0) {
    unset($_SESSION['cart'][$id_menu]);
  }
}

header('Location: ../pilih_menu.php?tenant=' . $id_tenant . '&kategori=' . urlencode($kategori));
exit;