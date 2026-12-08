<?php
require __DIR__ . '/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Pemulihan hanya dapat dijalankan dari localhost.');
}
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $pdo = db();
        $pdo->beginTransaction();
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('SELECT id_user FROM users WHERE username = ? FOR UPDATE');
        $stmt->execute(['admin']);
        $id = $stmt->fetchColumn();
        if ($id) {
            $stmt = $pdo->prepare('UPDATE users SET nama=?, password=?, role=? WHERE id_user=?');
            $stmt->execute(['Pemilik IJA', $password, 'pemilik', $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (nama,username,password,role) VALUES (?,?,?,?)');
            $stmt->execute(['Pemilik IJA', 'admin', $password, 'pemilik']);
        }
        $pdo->commit();
        $success = 'Akun admin berhasil dipulihkan. Username: admin, password sementara: admin123. Hapus reset_admin.php segera setelah login.';
    } catch (Throwable $ex) {
        if (isset($pdo) && $pdo->inTransaction())
            $pdo->rollBack();
        $error = 'Pemulihan gagal: ' . $ex->getMessage();
    }
}
?><!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pulihkan Admin - Fotocopy IJA</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="auth-bg">
    <main class="auth-card">
        <div class="brand big">▣ <span>Fotocopy IJA</span></div>
        <h1>Pemulihan login admin</h1>
        <p class="muted">Hanya untuk Laragon localhost. Tidak menghapus pesanan, transaksi, layanan, atau pelanggan.
            Akun admin yang sudah ada akan direset password-nya.</p><?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div><?php endif; ?><?php if ($success): ?>
            <div class="notice success"><?= e($success) ?></div><a class="btn primary full" href="login.php">Ke halaman login
                →</a><?php else: ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button type="submit"
                    class="btn primary full">Pulihkan akun admin</button></form><?php endif; ?>
        <p class="small muted">Setelah digunakan, hapus reset_admin.php serta installer/repair lama agar tidak bisa
            disalahgunakan.</p>
    </main>
</body>

</html>