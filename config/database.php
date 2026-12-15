<?php
$host = "ep-dark-river-bitbocw2-pooler.c-5.ap-southeast-1.aws.neon.tech";
$port = 5432;
$db   = "pbl-ceria";
$user = "neondb_owner";
$pass = "npg_vlUTY3V0GDSs";

// Endpoint ID = subdomain paling depan, tanpa "-pooler"
$endpointId = "ep-dark-river-bitbocw2-pooler";

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require;options='endpoint=$endpointId'";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
    ]);
    $pdo->exec('SET search_path TO public');
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}