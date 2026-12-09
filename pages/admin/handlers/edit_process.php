<?php
session_start();
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../models/Tenant.php';

// Hanya admin
if (($_SESSION['user_role'] ?? null) !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard.php");
    exit;
}

// Tangkap data
$id_tenant    = trim($_POST['id_tenant'] ?? '');
$id_pengguna  = trim($_POST['id_pengguna'] ?? '');
$nama_tenant  = trim($_POST['nama_tenant'] ?? '');
$nama_penjual = trim($_POST['nama_penjual'] ?? '');
$email        = trim($_POST['email'] ?? '');
$password     = $_POST['password'] ?? '';          // bisa kosong, jangan di-trim
$qris_lama    = basename(trim($_POST['qris_lama'] ?? ''));  // basename: cegah path traversal

$tenantModel = new Tenant($pdo);

// 1. Validasi email
if ($tenantModel->emailTerpakaiKecuali($email, $id_pengguna)) {
    $_SESSION['error'] = "Email sudah digunakan oleh akun lain.";
    header("Location: ../edit.php?id=" . $id_tenant);
    exit;
}

$namaFileQris = null;
$uploadDir = __DIR__ . '/../../../uploads/qris/';   // <-- pakai "/" di akhir

// 2. Upload gambar baru (opsional)
if (isset($_FILES['gambar_qris']) && $_FILES['gambar_qris']['error'] === UPLOAD_ERR_OK) {
    $f = $_FILES['gambar_qris'];

    // Cek tipe dari ISI file, bukan ekstensi
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;

    if (!$ext) {
        $_SESSION['error'] = "Format gambar harus JPG, PNG, atau WEBP.";
        header("Location: ../edit.php?id=" . $id_tenant);
        exit;
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = "Ukuran gambar maksimal 2 MB.";
        header("Location: ../edit.php?id=" . $id_tenant);
        exit;
    }

    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);

    $namaFileQris = 'qris_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

    if (!move_uploaded_file($f['tmp_name'], $uploadDir . $namaFileQris)) {
        $namaFileQris = null;   // gagal pindah: gambar tidak diubah
    }
}

// 3. Simpan ke database
try {
    $tenantModel->update($id_tenant, $id_pengguna, $nama_tenant, $nama_penjual, $email, $password, $namaFileQris);

    // Hapus gambar lama HANYA setelah database sukses
    if ($namaFileQris && $qris_lama !== '' && is_file($uploadDir . $qris_lama)) {
        @unlink($uploadDir . $qris_lama);
    }

    $_SESSION['success'] = "Data tenant berhasil diperbarui.";
    header("Location: ../dashboard.php");
    exit;
} catch (Exception $e) {
    // Database gagal: hapus gambar baru
    if ($namaFileQris && is_file($uploadDir . $namaFileQris)) {
        @unlink($uploadDir . $namaFileQris);
    }
    error_log('edit_process: ' . $e->getMessage());
    $_SESSION['error'] = "Gagal memperbarui data tenant.";
    header("Location: ../edit.php?id=" . $id_tenant);
    exit;
}
