document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('searchLayanan');
    const modeButtons = document.querySelectorAll('.mode-btn');
    const kelompokBloks = document.querySelectorAll('.kelompok-blok');
    const cards = document.querySelectorAll('.card-layanan');
    const pilihButtons = document.querySelectorAll('.btn-pilih');

    const selectLayanan = document.getElementById('id_layanan');
    const inputTanggal = document.getElementById('tanggal_booking');
    const inputJam = document.getElementById('jam_mulai');
    const statusSlot = document.getElementById('statusSlot');
    const ringkasanDurasi = document.getElementById('ringkasanDurasi');
    const ringkasanSelesai = document.getElementById('ringkasanSelesai');
    const ringkasanHarga = document.getElementById('ringkasanHarga');
    const btnSubmit = document.getElementById('btnSubmit');
    const formBooking = document.getElementById('formBooking');

    let activeMode = 'all';
    let slotTersedia = false;

    const formatRupiah = (angka) =>
        'Rp ' + Number(angka || 0).toLocaleString('id-ID');

    const filterKatalog = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();

        kelompokBloks.forEach((blok) => {
            const namaKelompok = blok.dataset.kelompok || '';
            const cocokMode = activeMode === 'all' || activeMode === namaKelompok;

            if (!cocokMode) {
                blok.style.display = 'none';
                return;
            }

            blok.style.display = '';
            const cardDiBlok = blok.querySelectorAll('.card-layanan');
            let jumlahTampil = 0;

            cardDiBlok.forEach((card) => {
                const teks = card.textContent.toLowerCase();
                const cocokCari = keyword === '' || teks.includes(keyword);
                card.style.display = cocokCari ? '' : 'none';
                if (cocokCari) jumlahTampil++;
            });

            const infoKosong = blok.querySelector('.kosong-info');
            if (infoKosong) {
                infoKosong.style.display = jumlahTampil === 0 ? '' : 'none';
            }
        });
    };

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            modeButtons.forEach((b) => b.classList.remove('aktif'));
            btn.classList.add('aktif');
            activeMode = btn.dataset.mode || 'all';
            filterKatalog();
        });
    });

    searchInput?.addEventListener('input', filterKatalog);

    const tandaiCardAktif = (idLayanan) => {
        cards.forEach((card) => {
            card.classList.toggle('aktif', String(card.dataset.id) === String(idLayanan));
        });
    };

    const updateRingkasan = () => {
        const opt = selectLayanan?.options[selectLayanan.selectedIndex];
        const harga = Number(opt?.dataset.harga || 0);
        const durasi = Number(opt?.dataset.durasi || 0);
        const jamVal = inputJam?.value || '';

        ringkasanDurasi.textContent = durasi > 0 ? `${durasi} menit` : '-';
        ringkasanHarga.textContent = formatRupiah(harga);

        if (durasi > 0 && jamVal && /^\d{2}:\d{2}$/.test(jamVal)) {
            const [jam, menit] = jamVal.split(':').map(Number);
            const totalMenit = jam * 60 + menit + durasi;
            const jamSelesai = String(Math.floor((totalMenit % 1440) / 60)).padStart(2, '0');
            const mntSelesai = String(totalMenit % 60).padStart(2, '0');
            ringkasanSelesai.textContent = `${jamSelesai}:${mntSelesai} WIB`;
        } else {
            ringkasanSelesai.textContent = '-';
        }
    };

    const cekKetersediaanSlot = async () => {
        updateRingkasan();

        const idLayanan = selectLayanan?.value || '';
        const tanggal = inputTanggal?.value || '';
        const jamMulai = inputJam?.value || '';

        slotTersedia = false;
        if (btnSubmit) btnSubmit.disabled = true;

        if (!idLayanan || !tanggal || !jamMulai) {
            statusSlot.className = 'status-slot info';
            statusSlot.textContent = 'Pilih layanan, tanggal, dan jam untuk mengecek ketersediaan slot.';
            return;
        }

        statusSlot.className = 'status-slot info';
        statusSlot.textContent = 'Mengecek ketersediaan slot...';

        try {
            const params = new URLSearchParams({
                id_layanan: idLayanan,
                tanggal,
                jam_mulai: jamMulai
            });
            const res = await fetch(`cek-slot.php?${params.toString()}`);
            const data = await res.json();

            statusSlot.className = `status-slot ${data.status || 'info'}`;
            statusSlot.textContent = data.pesan || 'Tidak dapat memeriksa slot.';
            slotTersedia = Boolean(data.tersedia);
            if (btnSubmit) btnSubmit.disabled = !slotTersedia;
        } catch (err) {
            statusSlot.className = 'status-slot err';
            statusSlot.textContent = 'Gagal memeriksa slot. Coba pilih ulang layanan, tanggal, atau jam.';
        }
    };

    pilihButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.card-layanan');
            if (!card) return;
            selectLayanan.value = card.dataset.id;
            tandaiCardAktif(card.dataset.id);
            cekKetersediaanSlot();
            selectLayanan.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    selectLayanan?.addEventListener('change', () => {
        tandaiCardAktif(selectLayanan.value);
        cekKetersediaanSlot();
    });

    inputTanggal?.addEventListener('change', cekKetersediaanSlot);
    inputJam?.addEventListener('change', cekKetersediaanSlot);

    formBooking?.addEventListener('submit', (e) => {
        if (!slotTersedia) {
            e.preventDefault();
            statusSlot.className = 'status-slot err';
            statusSlot.textContent = 'Slot belum tersedia atau belum tervalidasi. Silakan pilih layanan, tanggal, atau jam lain.';
            inputJam?.focus();
        }
    });

    if (btnSubmit) btnSubmit.disabled = true;
});