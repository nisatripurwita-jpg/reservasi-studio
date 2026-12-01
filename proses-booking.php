<?php
require_once __DIR__ . '/config/koneksi.php';

function tampilkanPesan($judul, $pesan, $berhasil = false) {
    $warna = $berhasil ? '#198754' : '#dc3545';
    echo "
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Hasil Booking</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f8f5f7;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
            }
            .box {
                background: white;
                padding: 30px;
                border-radius: 14px;
                max-width: 420px;
                width: 90%;
                text-align: center;
                box-shadow: 0 5px 20px rgba(0,0,0,.08);
            }
            h2 { color: $warna; }
            a {
                display: inline-block;
                margin-top: 15px;
                padding: 10px 18px;
                background: #272627;
                color: white;
                text-decoration: none;
                border-radius: 8px;
            }
        </style>
    </head>
    <body>
        <div class='box'>
            <h2>$judul</h2>
            <p>$pesan</p>
            <a href='index.php'>Kembali ke Halaman Utama</a>
        </div>
    </body>
    </html>
    ";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id_layanan = (int) ($_POST['id_layanan'] ?? 0);
$nama       = trim($_POST['nama_pelanggan'] ?? '');
$no_wa      = preg_replace('/\D/', '', $_POST['no_wa'] ?? '');
$tanggal    = trim($_POST['tanggal_booking'] ?? '');
$jam_mulai  = trim($_POST['jam_mulai'] ?? '');
$catatan    = trim($_POST['catatan'] ?? '');

if (
    $id_layanan <= 0 ||
    $nama === '' ||
    strlen($nama) > 100 ||
    strlen($no_wa) < 10 ||
    strlen($no_wa) > 20 ||
    $tanggal === '' ||
    $jam_mulai === ''
) {
    tampilkanPesan('Booking Tidak Valid', 'Periksa kembali data yang kamu masukkan.');
}

$date = DateTime::createFromFormat('!Y-m-d', $tanggal);
if (!$date || $date->format('Y-m-d') !== $tanggal) {
    tampilkanPesan('Tanggal Tidak Valid', 'Format tanggal tidak benar.');
}

if ($tanggal < date('Y-m-d')) {
    tampilkanPesan('Tanggal Tidak Valid', 'Tanggal sudah berlalu.');
}

if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jam_mulai)) {
    tampilkanPesan('Jam Tidak Valid', 'Format jam tidak benar.');
}

if ($tanggal === date('Y-m-d') && $jam_mulai <= date('H:i')) {
    tampilkanPesan('Jam Tidak Valid', 'Jam reservasi sudah berlalu.');
}

$sql_layanan = "SELECT nama_layanan, harga, durasi_menit FROM layanan WHERE id_layanan = ?";
$stmt = mysqli_prepare($conn, $sql_layanan);
mysqli_stmt_bind_param($stmt, "i", $id_layanan);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$layanan = mysqli_fetch_assoc($result);

if (!$layanan) {
    tampilkanPesan('Layanan Tidak Ditemukan', 'Silakan pilih layanan lain.');
}

$harga  = (int) $layanan['harga'];
$durasi = (int) $layanan['durasi_menit'];

$mulai = new DateTime("$tanggal $jam_mulai:00");
$selesai = clone $mulai;
$selesai->modify("+$durasi minutes");

if ($selesai->format('Y-m-d') !== $tanggal) {
    tampilkanPesan('Jadwal Tidak Valid', 'Durasi layanan melewati batas hari.');
}

$jam_selesai = $selesai->format('H:i:s');
$lockName = substr('nailart_booking_' . $tanggal, 0, 64);
$lockResult = null;

try {
    $stmtLock = mysqli_prepare($conn, "SELECT GET_LOCK(?, 5)");
    mysqli_stmt_bind_param($stmtLock, "s", $lockName);
    mysqli_stmt_execute($stmtLock);
    $lockResult = mysqli_stmt_get_result($stmtLock);
    $lockRow = mysqli_fetch_row($lockResult);

    if ((int) $lockRow[0] !== 1) {
        tampilkanPesan('Sistem Sibuk', 'Silakan coba melakukan booking kembali.');
    }

    mysqli_begin_transaction($conn);

    $sql_cek = "
        SELECT id_booking
        FROM booking
        WHERE tanggal_booking = ?
        AND status_booking != 'dibatalkan'
        AND jam_mulai < ?
        AND jam_selesai > ?
        LIMIT 1
    ";
    $stmt = mysqli_prepare($conn, $sql_cek);
    mysqli_stmt_bind_param($stmt, "sss", $tanggal, $jam_selesai, $jam_mulai);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        mysqli_rollback($conn);
        tampilkanPesan(
            'Jadwal Sudah Terisi',
            'Maaf, jadwal tersebut baru saja dipesan pelanggan lain. Silakan pilih jam berbeda.'
        );
    }

    $kode_booking = 'VN' . date('Ymd') . strtoupper(bin2hex(random_bytes(4)));

    $sql_insert = "
        INSERT INTO booking (
            kode_booking, nama_pelanggan, no_wa, id_layanan,
            tanggal_booking, jam_mulai, jam_selesai, harga_total, catatan, status_booking
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')
    ";
    $stmt = mysqli_prepare($conn, $sql_insert);
    mysqli_stmt_bind_param(
        $stmt,
        "sssisssis",
        $kode_booking,
        $nama,
        $no_wa,
        $id_layanan,
        $tanggal,
        $jam_mulai,
        $jam_selesai,
        $harga,
        $catatan
    );
    mysqli_stmt_execute($stmt);

    mysqli_commit($conn);

    tampilkanPesan(
        'Booking Berhasil!',
        'Kode Booking: ' . htmlspecialchars($kode_booking) .
        '<br>Silakan simpan kode booking kamu untuk keperluan reservasi.',
        true
    );
} catch (Throwable $e) {
    try {
        mysqli_rollback($conn);
    } catch (Throwable $ignored) {}

    error_log("Booking Error: " . $e->getMessage());
    tampilkanPesan('Booking Gagal', 'Terjadi kesalahan saat menyimpan reservasi. Silakan coba kembali.');
} finally {
    if ($lockResult !== null && isset($lockRow) && (int) $lockRow[0] === 1) {
        $stmtUnlock = mysqli_prepare($conn, "SELECT RELEASE_LOCK(?)");
        mysqli_stmt_bind_param($stmtUnlock, "s", $lockName);
        mysqli_stmt_execute($stmtUnlock);
    }
}