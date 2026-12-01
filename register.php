<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

$pesan_error = '';
$pesan_sukses = '';
$nama_terisi = '';
$username_terisi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_terisi     = trim($_POST['nama_lengkap'] ?? '');
    $username_terisi = trim($_POST['username'] ?? '');
    $password_input  = $_POST['password'] ?? '';
    $konfirmasi_pass = $_POST['konfirmasi_password'] ?? '';

    if ($nama_terisi === '' || $username_terisi === '' || $password_input === '') {
        $pesan_error = 'Nama lengkap, username, dan password wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username_terisi)) {
        $pesan_error = 'Username 3-30 karakter (hanya huruf, angka, atau underscore).';
    } elseif (strlen($password_input) < 5) {
        $pesan_error = 'Password minimal 5 karakter.';
    } elseif ($password_input !== $konfirmasi_pass) {
        $pesan_error = 'Konfirmasi password tidak sama.';
    } else {
        $stmtCek = mysqli_prepare($conn, "SELECT id_admin FROM admin WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtCek, "s", $username_terisi);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);

        if (mysqli_num_rows($resCek) > 0) {
            $pesan_error = 'Username tersebut sudah terdaftar. Silakan gunakan username lain.';
        } else {
            $password_hash = password_hash($password_input, PASSWORD_DEFAULT);

            $stmtInsert = mysqli_prepare(
                $conn,
                "INSERT INTO admin (nama_lengkap, username, password) VALUES (?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtInsert, "sss", $nama_terisi, $username_terisi, $password_hash);

            if (mysqli_stmt_execute($stmtInsert)) {
                $pesan_sukses = 'Akun pengelola berhasil didaftarkan. Silakan login.';
                $nama_terisi = '';
                $username_terisi = '';
            } else {
                $pesan_error = 'Gagal menyimpan akun pengelola ke database.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pengelola - Vania Nails Studio</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-wrap {
            width: min(440px, 92%);
            margin: 50px auto;
        }
        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px 24px;
            box-shadow: 0 6px 20px rgba(59, 28, 46, 0.06);
        }
        .auth-card h1 {
            font-size: 1.4rem;
            color: var(--primary-dark);
            margin-bottom: 6px;
        }
        .auth-card p.sub {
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
        .alert-ok {
            background: var(--ok-bg);
            color: var(--ok-text);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 14px;
        }
        .auth-links {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 16px;
            font-size: 0.88rem;
        }
        .auth-links a {
            color: var(--primary-dark);
            text-decoration: none;
            font-weight: 600;
        }
        .auth-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <main class="auth-wrap">
        <div class="auth-card">
            <span class="badge">Registrasi Pengelola</span>
            <h1>Daftar Akun Pengelola</h1>
            <p class="sub">Buat akun pengelola untuk mengakses dashboard rekap jadwal Vania Nails Studio.</p>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert-err"><?= htmlspecialchars($pesan_error) ?></div>
            <?php endif; ?>

            <?php if ($pesan_sukses !== ''): ?>
                <div class="alert-ok"><?= htmlspecialchars($pesan_sukses) ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input
                        type="text"
                        name="nama_lengkap"
                        id="nama_lengkap"
                        value="<?= htmlspecialchars($nama_terisi) ?>"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        name="username"
                        id="username"
                        value="<?= htmlspecialchars($username_terisi) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi Password</label>
                    <input type="password" name="konfirmasi_password" id="konfirmasi_password" required>
                </div>

                <button type="submit" class="btn-submit">Daftar Pengelola</button>
            </form>

            <div class="auth-links">
                <a href="login.php">&larr; Sudah punya akun? Login</a>
                <a href="index.php">Halaman Reservasi</a>
            </div>
        </div>
    </main>
</body>
</html>