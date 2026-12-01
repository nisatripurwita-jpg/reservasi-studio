<?php
require_once __DIR__ . '/config/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

$id_layanan = (int) ($_GET['id_layanan'] ?? 0);
$tanggal    = trim($_GET['tanggal'] ?? '');
$jam_mulai  = trim($_GET['jam_mulai'] ?? '');

if ($id_layanan <= 0 || $tanggal === '' || $jam_mulai === '') {
    echo json_encode([
        'tersedia' => false,
        'status'   => 'info',
        'pesan'    => 'Pilih layanan, tanggal, dan jam untuk mengecek ketersediaan slot.'
    ]);
    exit;
}

$date = DateTime::createFromFormat('!Y-m-d', $tanggal);
if (!$date || $date->format('Y-m-d') !== $tanggal) {
    echo json_encode([
        'tersedia' => false,
        'status'   => 'err',
        'pesan'    => 'Format tanggal tidak valid.'
    ]);
    exit;
}

if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jam_mulai)) {
    echo json_encode([
        'tersedia' => false,
        'status'   => 'err',
        'pesan'    => 'Format jam tidak valid.'
    ]);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT durasi_menit FROM layanan WHERE id_layanan = ?");
mysqli_stmt_bind_param($stmt, "i", $id_layanan);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$layanan = mysqli_fetch_assoc($res);

if (!$layanan) {
    echo json_encode([
        'tersedia' => false,
        'status'   => 'err',
        'pesan'    => 'Layanan tidak ditemukan.'
    ]);
    exit;
}

$durasi = (int) $layanan['durasi_menit'];
$mulai = new DateTime("$tanggal $jam_mulai:00");
$selesai = clone $mulai;
$selesai->modify("+$durasi minutes");

if ($selesai->format('Y-m-d') !== $tanggal) {
    echo json_encode([
        'tersedia' => false,
        'status'   => 'err',
        'pesan'    => 'Slot tidak tersedia: durasi layanan melewati batas hari. Silakan pilih jam lebih awal.'
    ]);
    exit;
}

$jam_selesai = $selesai->format('H:i:s');

$stmtCek = mysqli_prepare($conn, "
    SELECT id_booking
    FROM booking
    WHERE tanggal_booking = ?
      AND status_booking != 'dibatalkan'
      AND jam_mulai < ?
      AND jam_selesai > ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmtCek, "sss", $tanggal, $jam_selesai, $jam_mulai);
mysqli_stmt_execute($stmtCek);
$cekRes = mysqli_stmt_get_result($stmtCek);

if (mysqli_num_rows($cekRes) > 0) {
    echo json_encode([
        'tersedia'    => false,
        'status'      => 'err',
        'jam_selesai' => $selesai->format('H:i'),
        'pesan'       => 'Slot tidak tersedia (bentrok jadwal). Silakan pilih layanan, tanggal, atau jam lain.'
    ]);
    exit;
}

echo json_encode([
    'tersedia'    => true,
    'status'      => 'ok',
    'jam_selesai' => $selesai->format('H:i'),
    'pesan'       => 'Slot tersedia! Perkiraan selesai pukul ' . $selesai->format('H:i') . ' WIB. Silakan isi nama dan nomor WhatsApp.'
]);

$stmtCek = mysqli_prepare($conn, "
    SELECT id_booking
    FROM booking
    WHERE tanggal_booking = ?
      AND status_booking != 'dibatalkan'
      AND jam_mulai < ?
      AND jam_selesai > ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmtCek, "sss", $tanggal, $jam_selesai, $jam_mulai);
mysqli_stmt_execute($stmtCek);
$cekRes = mysqli_stmt_get_result($cekRes ?? $stmtCek);