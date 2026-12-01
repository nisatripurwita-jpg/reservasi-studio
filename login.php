<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: rekap-jadwal.php");
    exit;
}

$pesan_error = '';
$username_terisi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_terisi = trim($_POST['username'] ?? '');
    $pass_input      = $_POST['password'] ?? '';

    if ($username_terisi === '' || $pass_input === '') {
        $pesan_error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_admin, nama_lengkap, username, password FROM admin WHERE username = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, "s", $username_terisi);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($res);

        if ($admin && password_verify($pass_input, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id']        = (int) $admin['id_admin'];
            $_SESSION['admin_username']  = $admin['username'];
            $_SESSION['admin_nama']      = $admin['nama_lengkap'];
            header("Location: rekap-jadwal.php");
            exit;
        } else {
            $pesan_error = 'Data tidak valid. Silakan periksa kembali username dan password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Pengelola - Vania Nails Studio</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-wrap {
            width: min(420px, 92%);
            margin: 60px auto;
        }
        .login-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px 24px;
            box-shadow: 0 6px 20px rgba(59, 28, 46, 0.06);
        }
        .login-card h1 {
            font-size: 1.4rem;
            color: var(--primary-dark);
            margin-bottom: 6px;
        }
        .login-card p.sub {
            font-size: 0.9rem;
            color: var(--muted);
            margin-bottom: 18px;
        }
        .alert-err {
            background: var(--err-bg);
            color: var(--err-text);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 14px;
        }
        .login-links {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 16px;
            font-size: 0.88rem;
        }
        .login-links a {
            color: var(--primary-dark);
            text-decoration: none;
            font-weight: 600;
        }
        .login-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <main class="login-wrap">
        <div class="login-card">
            <span class="badge">Area Pengelola</span>
            <h1>Login Vania Nails Studio</h1>
            <p class="sub">Masukkan username dan password untuk masuk ke dashboard rekap jadwal.</p>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert-err"><?= htmlspecialchars($pesan_error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="formLogin">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        name="username"
                        id="username"
                        value="<?= htmlspecialchars($username_terisi) ?>"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>

                <button type="submit" class="btn-submit">Masuk</button>
            </form>

            <div class="login-links">
                <a href="register.php">Daftar Pengelola Baru</a>
                <a href="index.php">&larr; Kembali ke Reservasi</a>
            </div>
        </div>
    </main>

    <?php if ($pesan_error !== ''): ?>
    <script>
        document.getElementById('username').focus();
    </script>
    <?php endif; ?>
</body>
</html>