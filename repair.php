<?php
require __DIR__ . '/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Hanya boleh dijalankan dari komputer lokal.');
}
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $server = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $sql = file_get_contents(__DIR__ . '/database.sql');
        // Ensure base schema exists; existing tables are preserved.
        foreach (explode(';', $sql) as $statement)
            if (trim($statement) !== '')
                $server->exec($statement);
        $pdo = db();
        $needed = [
            'pesanan' => [
                'id_pelanggan' => 'INT NULL',
                'status_pesanan' => "ENUM('menunggu','diproses','selesai') NOT NULL DEFAULT 'menunggu'",
                'catatan' => 'VARCHAR(255) NULL',
            ],
            'detail_pesanan' => [
                'jumlah' => 'INT NOT NULL DEFAULT 1',
                'harga_satuan' => 'INT NOT NULL DEFAULT 0',
                'subtotal' => 'INT NOT NULL DEFAULT 0',
            ],
        ];
        $altered = [];
        $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');
        foreach ($needed as $table => $columns)
            foreach ($columns as $column => $definition) {
                $exists->execute([DB_NAME, $table, $column]);
                if (!(int) $exists->fetchColumn()) {
                    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                    $altered[] = "$table.$column";
                }
            }
        $fkCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=? AND TABLE_NAME='pesanan' AND COLUMN_NAME='id_pelanggan' AND REFERENCED_TABLE_NAME='pelanggan'");
        $fkCheck->execute([DB_NAME]);
        if (!(int) $fkCheck->fetchColumn()) {
            $pdo->exec('ALTER TABLE pesanan ADD CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE SET NULL');
            $altered[] = 'Relasi pesanan → pelanggan';
        }
        $success = 'Struktur database berhasil diperbaiki tanpa menghapus data. Penyesuaian: ' . ($altered ? implode(', ', $altered) : 'semua kolom sudah sesuai') . '.';
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}
?><!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Perbaikan Database · Fotocopy IJA</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="auth-bg">
    <main class="auth-card">
        <div class="brand big">▣ <span>Fotocopy IJA</span></div>
        <h1>Perbaikan struktur database</h1>
        <p class="muted">Memperbaiki tabel yang terlanjur dibuat dari Modul 5. Data lama tidak dihapus.</p>
        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div><?php endif; ?><?php if ($success): ?>
            <div class="notice success"><?= e($success) ?></div><a class="btn primary full" href="login.php">Lanjut ke Login
                →</a>
            <p class="small muted">Jika belum ada akun, jalankan install.php setelah halaman ini.</p><?php else: ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button class="btn primary full"
                    type="submit">Perbaiki database tanpa menghapus data</button></form><?php endif; ?>
        <p class="small muted">Hapus repair.php dan install.php setelah selesai.</p>
    </main>
</body>

</html>