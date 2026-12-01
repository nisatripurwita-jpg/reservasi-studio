<?php
require_once __DIR__ . '/config/koneksi.php';

$layanan_result = mysqli_query($conn, "SELECT * FROM layanan ORDER BY id_layanan ASC");
$daftar_layanan = [];
if ($layanan_result) {
    while ($row = mysqli_fetch_assoc($layanan_result)) {
        $daftar_layanan[] = $row;
    }
}

$kelompok_mode = [
    'Remove & Extension' => [],
    'Nail Art Tangan'    => [],
    'Nail Art Kaki'      => [],
];

foreach ($daftar_layanan as $item) {
    $kat = trim($item['kategori'] ?? '');
    if (array_key_exists($kat, $kelompok_mode)) {
        $kelompok_mode[$kat][] = $item;
    } else {
        $kelompok_mode['Nail Art Tangan'][] = $item;
    }
}

$ada_logo = file_exists(__DIR__ . '/assets/img/logo.jpeg');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservasi Vania Nails Studio</title>
    <?php if ($ada_logo): ?>
        <link rel="icon" type="image/jpeg" href="assets/img/logo.jpeg">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="hero">
        <div class="container hero-brand">
            <?php if ($ada_logo): ?>
                <img src="assets/img/logo.jpeg" alt="Logo Vania Nails Studio" class="brand-logo">
            <?php endif; ?>
            <div class="hero-copy">
                <span class="badge">Nail Art Studio Booking</span>
                <h1>Reservasi Vania Nails Studio</h1>
                <p>Pilih layanan berdasarkan kategori, cek estimasi durasi dan total biaya, lalu tentukan jadwal kunjungan tanpa bentrok.</p>
                <div style="margin-top: 12px;">
                    <a href="login.php" style="display:inline-block; background:#ffffff; color:#963660; text-decoration:none; padding:8px 14px; border-radius:8px; font-size:0.88rem; font-weight:700;">
                        Login Pengelola / Rekap Jadwal
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="container main-grid">
        <section class="katalog-section">
            <div class="section-header">
                <h2>Katalog Layanan</h2>
                <input type="text" id="searchLayanan" placeholder="Cari layanan (misal: gel, extension, kaki)...">
            </div>

            <div class="mode-tabs" role="tablist" aria-label="Filter Kelompok Layanan">
                <button type="button" class="mode-btn aktif" data-mode="all">Semua</button>
                <button type="button" class="mode-btn" data-mode="Remove & Extension">Remove & Extension</button>
                <button type="button" class="mode-btn" data-mode="Nail Art Tangan">Nail Art Tangan</button>
                <button type="button" class="mode-btn" data-mode="Nail Art Kaki">Nail Art Kaki</button>
            </div>

            <?php foreach ($kelompok_mode as $nama_kelompok => $items): ?>
                <div class="kelompok-blok" data-kelompok="<?= htmlspecialchars($nama_kelompok) ?>">
                    <h3 class="kelompok-judul"><?= htmlspecialchars($nama_kelompok) ?></h3>
                    <div class="layanan-list">
                        <?php if (empty($items)): ?>
                            <p class="kosong-info">Belum ada layanan pada kelompok <?= htmlspecialchars($nama_kelompok) ?>.</p>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <article class="card-layanan"
                                         data-id="<?= (int) $item['id_layanan'] ?>"
                                         data-nama="<?= htmlspecialchars($item['nama_layanan']) ?>"
                                         data-harga="<?= (int) $item['harga'] ?>"
                                         data-durasi="<?= (int) $item['durasi_menit'] ?>">
                                    <div class="card-top">
                                        <span class="kategori"><?= htmlspecialchars($item['kategori']) ?></span>
                                        <span class="durasi"><?= (int) $item['durasi_menit'] ?> menit</span>
                                    </div>
                                    <h4><?= htmlspecialchars($item['nama_layanan']) ?></h4>
                                    <p><?= htmlspecialchars($item['deskripsi']) ?></p>
                                    <div class="card-footer">
                                        <strong class="harga">Rp <?= number_format((int) $item['harga'], 0, ',', '.') ?></strong>
                                        <button type="button" class="btn-pilih">Pilih Layanan</button>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <aside class="booking-section">
            <div class="form-card">
                <h2>Formulir Booking</h2>
                <form action="proses-booking.php" method="POST" id="formBooking">
                    <div class="form-group">
                        <label for="id_layanan">Pilih Layanan</label>
                        <select name="id_layanan" id="id_layanan" required>
                            <option value="">-- Pilih Layanan --</option>
                            <?php foreach ($daftar_layanan as $item): ?>
                                <option value="<?= (int) $item['id_layanan'] ?>"
                                        data-harga="<?= (int) $item['harga'] ?>"
                                        data-durasi="<?= (int) $item['durasi_menit'] ?>">
                                    <?= htmlspecialchars($item['nama_layanan']) ?> (<?= (int) $item['durasi_menit'] ?> mnt - Rp <?= number_format((int) $item['harga'], 0, ',', '.') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_booking">Tanggal</label>
                            <input type="date" name="tanggal_booking" id="tanggal_booking" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="jam_mulai">Jam Mulai</label>
                            <input type="time" name="jam_mulai" id="jam_mulai" min="09:00" max="20:00" required>
                        </div>
                    </div>

                    <div id="statusSlot" class="status-slot info">
                        Pilih layanan, tanggal, dan jam untuk mengecek ketersediaan slot.
                    </div>

                    <div class="ringkasan-box">
                        <h3>Ringkasan Reservasi</h3>
                        <div class="ringkasan-item">
                            <span>Estimasi Durasi</span>
                            <strong id="ringkasanDurasi">-</strong>
                        </div>
                        <div class="ringkasan-item">
                            <span>Perkiraan Selesai</span>
                            <strong id="ringkasanSelesai">-</strong>
                        </div>
                        <div class="ringkasan-item total">
                            <span>Total Biaya</span>
                            <strong id="ringkasanHarga">Rp 0</strong>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nama_pelanggan">Nama Lengkap</label>
                        <input type="text" name="nama_pelanggan" id="nama_pelanggan" placeholder="Contoh: Nisa Putri" required>
                    </div>

                    <div class="form-group">
                        <label for="no_wa">Nomor WhatsApp Aktif</label>
                        <input type="tel" name="no_wa" id="no_wa" placeholder="Contoh: 081234567890" required>
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan Referensi Desain (Opsional)</label>
                        <textarea name="catatan" id="catatan" rows="2" placeholder="Contoh: Mau warna soft pink, bentuk almond"></textarea>
                    </div>

                    <button type="submit" class="btn-submit" id="btnSubmit">Konfirmasi Booking</button>
                </form>
            </div>
        </aside>
    </main>

    <script src="assets/js/booking.js"></script>
</body>
</html>