<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/koneksi.php';

$tanggal_pilih = trim($_GET['tanggal'] ?? date('Y-m-d'));
$date = DateTime::createFromFormat('!Y-m-d', $tanggal_pilih);
if (!$date || $date->format('Y-m-d') !== $tanggal_pilih) {
    $tanggal_pilih = date('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_booking      = (int) ($_POST['id_booking'] ?? 0);
    $status_baru     = trim($_POST['status_baru'] ?? '');
    $tanggal_kembali = trim($_POST['tanggal_kembali'] ?? $tanggal_pilih);

    $status_diizinkan = ['terkonfirmasi', 'selesai', 'dibatalkan'];

    $tanggalValid = DateTime::createFromFormat('!Y-m-d', $tanggal_kembali);
    if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $tanggal_kembali) {
        $tanggal_kembali = $tanggal_pilih;
    }

    if ($id_booking > 0 && in_array($status_baru, $status_diizinkan, true)) {
        $sql_update = "UPDATE booking SET status_booking = ? WHERE id_booking = ?";
        $stmt = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_booking);
        mysqli_stmt_execute($stmt);
    }

    header("Location: rekap-jadwal.php?tanggal=" . urlencode($tanggal_kembali));
    exit;
}

$sql = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.nama_pelanggan,
        b.no_wa,
        b.tanggal_booking,
        b.jam_mulai,
        b.jam_selesai,
        b.harga_total,
        b.catatan,
        b.status_booking,
        l.nama_layanan,
        l.kategori,
        l.durasi_menit,
        r.reminder_1jam,
        r.reminder_15menit
    FROM booking b
    JOIN layanan l ON b.id_layanan = l.id_layanan
    LEFT JOIN (
        SELECT
            id_booking,
            MAX(CASE WHEN tipe_reminder = 'H_1_JAM' AND tujuan = 'PELANGGAN' THEN waktu_pengingat END) AS reminder_1jam,
            MAX(CASE WHEN tipe_reminder = 'H_15_MENIT' AND tujuan = 'PELANGGAN' THEN waktu_pengingat END) AS reminder_15menit
        FROM reminder_log
        GROUP BY id_booking
    ) r ON b.id_booking = r.id_booking
    WHERE b.tanggal_booking = ?
    ORDER BY b.jam_mulai ASC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $tanggal_pilih);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$daftar_booking = [];
$total_booking = 0;
$total_pendapatan = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $daftar_booking[] = $row;
    $total_booking++;
    if ($row['status_booking'] !== 'dibatalkan') {
        $total_pendapatan += (int) $row['harga_total'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Jadwal & Transaksi - Vania Nails Studio</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .rekap-wrapper {
            width: min(1160px, 92%);
            margin: 0 auto 60px;
        }
        .rekap-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }
        .filter-tanggal {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-tanggal input[type="date"] {
            padding: 9px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--surface);
            color: var(--text);
        }
        .btn-link,
        .btn-aksi {
            display: inline-block;
            text-decoration: none;
            border: none;
            border-radius: 8px;
            padding: 9px 14px;
            font-size: 0.86rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-link {
            background: var(--primary);
            color: #ffffff;
        }
        .btn-link:hover {
            background: var(--primary-dark);
        }
        .btn-logout {
            background: #be123c;
            color: #ffffff;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .summary-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
        }
        .summary-card span {
            display: block;
            font-size: 0.85rem;
            color: var(--muted);
            margin-bottom: 6px;
        }
        .summary-card strong {
            font-size: 1.35rem;
            color: var(--primary-dark);
        }
        .table-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 820px;
            font-size: 0.9rem;
        }
        th, td {
            text-align: left;
            padding: 12px 10px;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
        }
        th {
            color: var(--muted);
            font-weight: 700;
            font-size: 0.82rem;
            text-transform: uppercase;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .st-terkonfirmasi {
            background: #eef4ff;
            color: #1d4ed8;
        }
        .st-menunggu {
            background: #fff7ed;
            color: #c2410c;
        }
        .st-selesai {
            background: var(--ok-bg);
            color: var(--ok-text);
        }
        .st-dibatalkan {
            background: var(--err-bg);
            color: var(--err-text);
        }
        .aksi-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .btn-wa {
            background: #16a34a;
            color: #ffffff;
            text-align: center;
        }
        .btn-selesai {
            background: #0f766e;
            color: #ffffff;
        }
        .btn-batal {
            background: #be123c;
            color: #ffffff;
        }
        .btn-konfirmasi {
            background: #2563eb;
            color: #ffffff;
        }
        .reminder-text {
            font-size: 0.8rem;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <header class="hero">
        <div class="container">
            <span class="badge">Manajemen Studio</span>
            <h1>Rekap Jadwal & Transaksi Harian</h1>
            <p>Pantau jadwal kunjungan pelanggan, estimasi pemasukan harian, serta waktu pengingat 1 jam dan 15 menit sebelum sesi dimulai.</p>
        </div>
    </header>

    <main class="rekap-wrapper">
        <div class="rekap-top">
            <form method="GET" action="rekap-jadwal.php" class="filter-tanggal">
                <label for="tanggal"><strong>Pilih Tanggal:</strong></label>
                <input type="date" name="tanggal" id="tanggal" value="<?= htmlspecialchars($tanggal_pilih) ?>">
                <button type="submit" class="btn-link">Tampilkan</button>
            </form>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="index.php" class="btn-link">+ Tambah Booking Baru</a>
                <a href="logout.php" class="btn-link btn-logout">Logout</a>
            </div>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <span>Tanggal Rekap</span>
                <strong><?= htmlspecialchars($tanggal_pilih) ?></strong>
            </div>
            <div class="summary-card">
                <span>Total Jadwal Masuk</span>
                <strong><?= (int) $total_booking ?> Reservasi</strong>
            </div>
            <div class="summary-card">
                <span>Estimasi Pendapatan (Aktif/Selesai)</span>
                <strong>Rp <?= number_format((int) $total_pendapatan, 0, ',', '.') ?></strong>
            </div>
        </div>

        <div class="table-card">
            <?php if (empty($daftar_booking)): ?>
                <p style="color: var(--muted); padding: 12px 0;">Belum ada jadwal reservasi pada tanggal <?= htmlspecialchars($tanggal_pilih) ?>.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Pelanggan & WA</th>
                            <th>Layanan</th>
                            <th>Pengingat</th>
                            <th>Biaya</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar_booking as $b): ?>
                            <?php
                            $jam_m = substr($b['jam_mulai'], 0, 5);
                            $jam_s = substr($b['jam_selesai'], 0, 5);
                            $r_1j  = $b['reminder_1jam'] ? date('H:i', strtotime($b['reminder_1jam'])) : '-';
                            $r_15m = $b['reminder_15menit'] ? date('H:i', strtotime($b['reminder_15menit'])) : '-';

                            $pesan_wa = "Halo Kak " . $b['nama_pelanggan'] . ", pengingat jadwal di Vania Nails Studio pada tanggal " .
                                        $b['tanggal_booking'] . " pukul " . $jam_m . " WIB untuk layanan " . $b['nama_layanan'] .
                                        ". Terima kasih!";
                            $no_wa_bersih = preg_replace('/[^0-9]/', '', $b['no_wa']);
                            if (substr($no_wa_bersih, 0, 1) === '0') {
                                $no_wa_bersih = '62' . substr($no_wa_bersih, 1);
                            }
                            $link_wa = "https://wa.me/" . $no_wa_bersih . "?text=" . urlencode($pesan_wa);
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($jam_m) ?> - <?= htmlspecialchars($jam_s) ?></strong><br>
                                    <span class="reminder-text"><?= (int) $b['durasi_menit'] ?> menit</span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($b['nama_pelanggan']) ?></strong><br>
                                    <span class="reminder-text"><?= htmlspecialchars($b['no_wa']) ?></span>
                                    <?php if (!empty($b['catatan'])): ?>
                                        <br><span class="reminder-text">Catatan: <?= htmlspecialchars($b['catatan']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($b['nama_layanan']) ?></strong><br>
                                    <span class="reminder-text"><?= htmlspecialchars($b['kategori']) ?></span>
                                </td>
                                <td>
                                    <div class="reminder-text">1 jam sblm: <strong><?= htmlspecialchars($r_1j) ?></strong></div>
                                    <div class="reminder-text">15 mnt sblm: <strong><?= htmlspecialchars($r_15m) ?></strong></div>
                                </td>
                                <td><strong>Rp <?= number_format((int) $b['harga_total'], 0, ',', '.') ?></strong></td>
                                <td>
                                    <span class="status-badge st-<?= htmlspecialchars($b['status_booking']) ?>">
                                        <?= htmlspecialchars(ucfirst($b['status_booking'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="aksi-group">
                                        <a href="<?= htmlspecialchars($link_wa) ?>" target="_blank" rel="noopener" class="btn-aksi btn-wa">Kirim WA</a>

                                        <?php if ($b['status_booking'] === 'menunggu'): ?>
                                            <form method="POST" action="rekap-jadwal.php?tanggal=<?= urlencode($tanggal_pilih) ?>">
                                                <input type="hidden" name="id_booking" value="<?= (int) $b['id_booking'] ?>">
                                                <input type="hidden" name="status_baru" value="terkonfirmasi">
                                                <input type="hidden" name="tanggal_kembali" value="<?= htmlspecialchars($tanggal_pilih) ?>">
                                                <button type="submit" class="btn-aksi btn-konfirmasi" style="width:100%;">Konfirmasi Booking</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (!in_array($b['status_booking'], ['selesai', 'dibatalkan'], true)): ?>
                                            <form method="POST" action="rekap-jadwal.php?tanggal=<?= urlencode($tanggal_pilih) ?>">
                                                <input type="hidden" name="id_booking" value="<?= (int) $b['id_booking'] ?>">
                                                <input type="hidden" name="status_baru" value="selesai">
                                                <input type="hidden" name="tanggal_kembali" value="<?= htmlspecialchars($tanggal_pilih) ?>">
                                                <button type="submit" class="btn-aksi btn-selesai" style="width:100%;">Tandai Selesai</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($b['status_booking'] !== 'dibatalkan'): ?>
                                            <form method="POST" action="rekap-jadwal.php?tanggal=<?= urlencode($tanggal_pilih) ?>">
                                                <input type="hidden" name="id_booking" value="<?= (int) $b['id_booking'] ?>">
                                                <input type="hidden" name="status_baru" value="dibatalkan">
                                                <input type="hidden" name="tanggal_kembali" value="<?= htmlspecialchars($tanggal_pilih) ?>">
                                                <button type="submit" class="btn-aksi btn-batal" style="width:100%;">Batalkan</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>