<?php
// pages/seller/handlers/pesanan_poll.php
require_once __DIR__ . '/../../../includes/init.php';
require_once __DIR__ . '/../../../models/Pesanan.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$idTenant = (int) (tenant_aktif()['id_tenant'] ?? 0);
if ($idTenant <= 0 && !empty($_SESSION['user_id'])) {
  $idTenant = Pesanan::idTenantByPengguna($pdo, (int) $_SESSION['user_id']);
}
// Lepas lock session supaya polling tidak menghambat request lain
session_write_close();

if ($idTenant <= 0) {
  http_response_code(401);
  echo json_encode(['error' => 'auth']);
  exit;
}

$rows = Pesanan::daftar($pdo, $idTenant, 'semua', '');
$sidik = md5(json_encode(array_map(
  static fn(array $r): array => [
    $r['id_pesanan'],
    $r['status_pesanan'],
    $r['status_pembayaran'] ?? null,
    $r['bukti_bayar'] ?? null,
  ],
  $rows
)));

$maksId = $rows ? max(array_map(static fn(array $r): int => (int) $r['id_pesanan'], $rows)) : 0;

echo json_encode(['sidik' => $sidik, 'maks_id' => $maksId]);