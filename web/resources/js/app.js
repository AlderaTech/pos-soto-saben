import Chart from 'chart.js/auto';
import QRCode from 'qrcode';
import Swal from 'sweetalert2';

const formatRupiah = (nilai) =>
    new Intl.NumberFormat('id-ID', {
        currency: 'IDR',
        maximumFractionDigits: 0,
        style: 'currency',
    }).format(Number(nilai) || 0);

const bacaJson = (id) => {
    const elemen = document.getElementById(id);

    if (!elemen) {
        return null;
    }

    try {
        return JSON.parse(elemen.textContent);
    } catch {
        return null;
    }
};

const hanyaDigit = (nilai) => String(nilai || '').replace(/\D/g, '');

const kunciPenyimpananPercobaanPos = (cashierId) => `soto-saben-pos-attempt-v1:${cashierId}`;

const bacaPercobaanPos = (cashierId) => {
    if (!cashierId) return null;
    try {
        const value = localStorage.getItem(kunciPenyimpananPercobaanPos(cashierId));
        return value ? JSON.parse(value) : null;
    } catch {
        return null;
    }
};

const simpanPercobaanPos = (cashierId, attempt) => {
    if (!cashierId) return false;
    try {
        localStorage.setItem(kunciPenyimpananPercobaanPos(cashierId), JSON.stringify(attempt));
        return true;
    } catch {
        return false;
    }
};

const hapusPercobaanPos = (cashierId) => {
    if (!cashierId) return;
    try {
        localStorage.removeItem(kunciPenyimpananPercobaanPos(cashierId));
    } catch {
        // If storage is unavailable, a later identical submission remains safe through the server key.
    }
};

const tanganiStatusTerminalPercobaanPos = (panel, status) => {
    if (!['success', 'failed', 'expired'].includes(status)) return;
    const cashierId = panel?.dataset.posCashierId;
    const attempt = bacaPercobaanPos(cashierId);
    if (!attempt) return;
    const paymentId = String(panel.dataset.posPaymentId || '');
    const paymentKey = String(panel.dataset.posPaymentKey || '');
    if ((paymentKey && paymentKey === attempt.idempotency_key)
        || (paymentId && String(attempt.payment_id || '') === paymentId)) {
        hapusPercobaanPos(cashierId);
    } else if (String(attempt.blocked_payment_id || '') === paymentId) {
        delete attempt.blocked_payment_id;
        simpanPercobaanPos(cashierId, attempt);
    }
};

const initHapusPercobaanPosTerkonfirmasi = () => {
    const marker = document.querySelector('[data-pos-attempt-clear-key]');
    if (!marker) return;
    const attempt = bacaPercobaanPos(marker.dataset.posCashierId);
    if (attempt?.idempotency_key === marker.dataset.posAttemptClearKey) {
        hapusPercobaanPos(marker.dataset.posCashierId);
    }
};

const initRekeyPercobaanPos = () => {
    const marker = document.querySelector('[data-pos-attempt-rekey-from]');
    if (!marker) return;

    const attempt = bacaPercobaanPos(marker.dataset.posCashierId);
    if (!attempt || attempt.idempotency_key !== marker.dataset.posAttemptRekeyFrom) return;

    attempt.idempotency_key = marker.dataset.posAttemptRekeyTo;
    attempt.payment_id = marker.dataset.posAttemptRekeyPaymentId;
    delete attempt.blocked_payment_id;
    simpanPercobaanPos(marker.dataset.posCashierId, attempt);
};

const formatAngkaIndonesia = (nilai) => {
    const digit = hanyaDigit(nilai);

    if (!digit) {
        return '';
    }

    return new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 0,
    }).format(Number(digit));
};

const initFieldUang = () => {
    document.querySelectorAll('[data-uang-field]').forEach((field) => {
        const inputTampil = field.querySelector('[data-uang-display]');
        const inputNilai = field.querySelector('[data-uang-value]');

        if (!(inputTampil instanceof HTMLInputElement) || !(inputNilai instanceof HTMLInputElement)) {
            return;
        }

        const sinkronkan = () => {
            const digit = hanyaDigit(inputTampil.value);
            inputTampil.value = formatAngkaIndonesia(digit);
            inputNilai.value = digit || '0';
            inputNilai.dispatchEvent(new Event('input', { bubbles: true }));
        };

        inputTampil.addEventListener('input', sinkronkan);
        inputTampil.addEventListener('blur', sinkronkan);
        inputTampil.value = formatAngkaIndonesia(
            inputTampil.value || (field.dataset.uangHasValue === '1' ? inputNilai.value : ''),
        );
        inputNilai.value = hanyaDigit(inputNilai.value) || '0';
    });
};

const initSweetAlertAdmin = () => {
    const toastMarker = document.querySelector('[data-admin-toast]');
    const toastMessage = toastMarker?.dataset.adminToast?.trim();

    if (toastMessage) {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            iconColor: '#047857',
            showConfirmButton: false,
            showCloseButton: true,
            timer: 5000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            },
        });

        toastMarker.hidden = true;
        Toast.fire({
            icon: 'success',
            title: toastMessage,
        });
    }

    document.querySelectorAll('form[data-confirm-title]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (form.dataset.confirmApproved === 'true') {
                delete form.dataset.confirmApproved;
                return;
            }

            event.preventDefault();
            if (form.dataset.confirmPending === 'true') return;
            form.dataset.confirmPending = 'true';

            const isDanger = form.dataset.confirmVariant === 'danger';
            const submitter = event.submitter;
            let result;
            try {
                result = await Swal.fire({
                    target: form.closest('dialog[open]') || document.body,
                    title: form.dataset.confirmTitle || 'Konfirmasi tindakan',
                    text: form.dataset.confirmText || 'Lanjutkan tindakan ini?',
                    icon: isDanger ? 'warning' : 'question',
                    showCancelButton: true,
                    focusCancel: true,
                    reverseButtons: true,
                    confirmButtonText: form.dataset.confirmButton || 'Lanjutkan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: isDanger ? '#dc2626' : '#047857',
                    cancelButtonColor: '#71717a',
                });
            } catch {
                return;
            } finally {
                form.dataset.confirmPending = 'false';
            }

            if (!result.isConfirmed) return;

            form.dataset.confirmApproved = 'true';
            if ((submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement)
                && submitter.form === form) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        });
    });
};

const initGrafikDashboard = () => {
    const data = bacaJson('data-grafik-dashboard');
    const grafikPenjualan = document.getElementById('grafik-penjualan-mingguan');
    const grafikMetode = document.getElementById('grafik-metode-pembayaran');

    if (!data || (!grafikPenjualan && !grafikMetode)) {
        return;
    }

    Chart.defaults.font.family = 'Inter, Plus Jakarta Sans, Instrument Sans, system-ui, sans-serif';
    Chart.defaults.color = '#71717a';

    if (grafikPenjualan) {
        new Chart(grafikPenjualan, {
            data: {
                datasets: [
                    {
                        backgroundColor: 'rgba(21, 128, 76, 0.14)',
                        borderColor: '#15804c',
                        borderRadius: 6,
                        data: data.penjualanMingguan.penjualan,
                        label: 'Penjualan',
                        order: 2,
                        type: 'bar',
                        yAxisID: 'rupiah',
                    },
                    {
                        backgroundColor: '#d19537',
                        borderColor: '#d19537',
                        data: data.penjualanMingguan.transaksi,
                        label: 'Transaksi',
                        tension: 0.35,
                        type: 'line',
                        yAxisID: 'transaksi',
                    },
                ],
                labels: data.penjualanMingguan.labels,
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            boxWidth: 12,
                            usePointStyle: true,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) =>
                                context.dataset.yAxisID === 'rupiah'
                                    ? `Penjualan: ${formatRupiah(context.raw)}`
                                    : `Transaksi: ${context.raw}`,
                        },
                    },
                },
                responsive: true,
                scales: {
                    rupiah: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(190, 207, 193, 0.58)',
                        },
                        ticks: {
                            callback: (value) => formatRupiah(value),
                        },
                        type: 'linear',
                    },
                    transaksi: {
                        beginAtZero: true,
                        grid: {
                            drawOnChartArea: false,
                        },
                        position: 'right',
                        ticks: {
                            precision: 0,
                        },
                        type: 'linear',
                    },
                },
            },
        });
    }

    if (grafikMetode) {
        new Chart(grafikMetode, {
            data: {
                datasets: [
                    {
                        backgroundColor: ['#15804c', '#d19537', '#d77c66'],
                        borderColor: '#ffffff',
                        borderWidth: 4,
                        data: data.metodePembayaran.jumlah,
                    },
                ],
                labels: data.metodePembayaran.labels,
            },
            options: {
                cutout: '62%',
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const total = data.metodePembayaran.total[context.dataIndex] ?? 0;

                                return `${context.label}: ${context.raw} transaksi (${formatRupiah(total)})`;
                            },
                        },
                    },
                },
                responsive: true,
            },
            type: 'doughnut',
        });
    }
};

const initRingkasanPos = () => {
    const form = document.querySelector('[data-pos-form]');
    if (!form) return;

    const ringkasan = form.querySelector('[data-pos-ringkasan]');
    const totalItem = form.querySelector('[data-pos-total-item]');
    const subtotalElemen = form.querySelector('[data-pos-subtotal]');
    const totalBayarElemen = form.querySelector('[data-pos-total-bayar]');
    const kembaliElemen = form.querySelector('[data-pos-kembali]');
    const inputDiskon = form.querySelector('[name="diskon"]');
    const inputUangDiterima = form.querySelector('[name="uang_diterima"]');
    const inputCari = form.querySelector('[data-pos-filter-cari]');
    const inputKategori = form.querySelector('[data-pos-filter-kategori]');
    const categoryChips = [...form.querySelectorAll('[data-pos-category-chip]')];
    const tombolResetFilter = form.querySelector('[data-pos-filter-reset]');
    const tombolHapusFilter = form.querySelector('[data-pos-filter-clear]');
    const tombolKosongkan = form.querySelector('[data-pos-kosongkan]');
    const tombolSubmit = form.querySelector('[data-pos-submit]');
    const labelSubmit = form.querySelector('[data-pos-submit-label]');
    const statusSubmit = form.querySelector('[data-pos-submit-status]');
    const metodePembayaran = form.querySelector('[data-pos-payment-method]');
    const pesanFilterKosong = form.querySelector('[data-pos-filter-empty]');
    const statusFetch = form.querySelector('[data-pos-fetch-status]');
    const loadingCatalog = form.querySelector('[data-pos-loading]');
    const errorCatalog = form.querySelector('[data-pos-load-error]');
    const tombolMuatUlang = form.querySelector('[data-pos-retry]');
    const katalog = form.querySelector('[data-pos-catalog]');
    const pembungkusMuatLagi = form.querySelector('[data-pos-more-wrap]');
    const tombolMuatLagi = form.querySelector('[data-pos-load-more]');
    const kontainerInputSubmit = form.querySelector('[data-pos-selection-inputs]');
    const inputIdempotency = form.querySelector('[name="idempotency_key"]');
    const inputCatatan = form.querySelector('[name="catatan"]');
    const templatKartu = document.getElementById('template-pos-menu-card');
    const templatKeranjangKosong = document.getElementById('template-pos-cart-empty');
    const templatTanpaMenu = document.getElementById('template-pos-no-menu');
    const urlMenu = form.dataset.posMenuUrl;
    const perHalaman = Number(form.dataset.posPerPage || 24);
    const pilihan = new Map();
    const cashierId = form.dataset.posCashierId;
    let attemptSnapshot = null;
    let sedangMemulihkan = false;
    let reservasiSubmitBerjalan = false;
    let halaman = Number(form.dataset.posPage || 1);
    let adaMenuLanjutan = form.dataset.posHasMore === 'true';
    let sedangMemuat = false;
    let requestId = 0;
    let controllerRequest = null;
    let timerCari = null;
    let permintaanTerakhir = { page: 1, replace: true };
    let selectedChipCategory = inputKategori?.value || '';

    const bacaAngka = (elemen) => Math.max(Number(elemen?.value || 0), 0);
    const normalisasiProduk = (item) => ({
        id: String(item.id ?? item.menu_id ?? ''),
        nama: String(item.nama ?? 'Menu'),
        kategori: String(item.kategori?.nama ?? item.kategori ?? 'Tanpa kategori'),
        kategoriId: String(item.kategori_menu_id ?? item.kategori_id ?? ''),
        harga: Number(item.harga_jual ?? item.harga ?? 0),
        stok: Math.max(Number(item.stok_menu ?? item.stok ?? 0), 0),
        gambar: item.gambar_url ?? item.gambar ?? null,
    });
    const produkDariKartu = (kartu) => normalisasiProduk({
        id: kartu.dataset.menuId,
        nama: kartu.dataset.nama,
        kategori: kartu.dataset.kategori,
        kategori_menu_id: kartu.dataset.kategoriId,
        harga_jual: kartu.dataset.harga,
        stok_menu: kartu.dataset.stok,
        gambar_url: kartu.dataset.gambar,
    });

    const perbaruiTombolKategori = () => {
        categoryChips.forEach((chip) => {
            const aktif = (chip.dataset.posCategoryValue || '') === selectedChipCategory;
            chip.setAttribute('aria-pressed', String(aktif));
            chip.classList.toggle('pos-category-chip-aktif', aktif);
        });
    };

    const isiRingkasan = () => {
        const terpilih = [...pilihan.values()].filter((item) => item.jumlah > 0);
        const subtotal = terpilih.reduce((total, item) => total + item.harga * item.jumlah, 0);
        const diskon = Math.min(bacaAngka(inputDiskon), subtotal);
        const totalBayar = Math.max(subtotal - diskon, 0);
        const kembali = Math.max(bacaAngka(inputUangDiterima) - totalBayar, 0);

        ringkasan.replaceChildren();
        if (!terpilih.length) {
            if (templatKeranjangKosong) {
                ringkasan.append(templatKeranjangKosong.content.cloneNode(true));
            } else {
                const kosong = document.createElement('p');
                kosong.className = 'text-sm text-zinc-500';
                kosong.textContent = 'Keranjang masih kosong.';
                ringkasan.append(kosong);
            }
        } else {
            terpilih.forEach((item) => {
                const baris = document.createElement('div');
                baris.className = 'grid w-full grid-cols-[minmax(0,1fr)_5.5rem_auto] items-center gap-x-2.5 text-sm';
                const nama = document.createElement('span');
                nama.className = 'min-w-0 truncate text-zinc-700';
                nama.textContent = item.nama + ' × ' + item.jumlah;
                const nilai = document.createElement('span');
                nilai.className = 'whitespace-nowrap text-right font-semibold text-zinc-950';
                nilai.textContent = formatRupiah(item.harga * item.jumlah);
                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'shrink-0 text-xs font-semibold text-red-700 hover:text-red-800';
                hapus.textContent = 'Hapus';
                hapus.setAttribute('aria-label', 'Hapus ' + item.nama + ' dari keranjang');
                hapus.addEventListener('click', () => {
                    pilihan.delete(item.id);
                    katalog.querySelectorAll('[data-pos-item]').forEach((kartu) => {
                        if (kartu.dataset.menuId === item.id) {
                            const input = kartu.querySelector('[data-pos-jumlah]');
                            if (input) input.value = '0';
                            kartu.classList.remove('pos-menu-card-terpilih');
                        }
                    });
                    isiRingkasan();
                });
                baris.append(nama, nilai, hapus);
                ringkasan.append(baris);
            });
        }

        totalItem.textContent = terpilih.reduce((total, item) => total + item.jumlah, 0);
        subtotalElemen.textContent = formatRupiah(subtotal);
        totalBayarElemen.textContent = formatRupiah(totalBayar);
        kembaliElemen.textContent = formatRupiah(kembali);
    };

    const pasangKartu = (kartu, produk) => {
        const input = kartu.querySelector('[data-pos-jumlah]');
        const label = kartu.querySelector('[data-pos-menu-quantity-label]');
        const idInput = 'jumlah-pos-' + produk.id;
        kartu.dataset.menuId = produk.id;
        kartu.dataset.nama = produk.nama;
        kartu.dataset.kategori = produk.kategori;
        kartu.dataset.kategoriId = produk.kategoriId;
        kartu.dataset.harga = String(produk.harga);
        kartu.dataset.stok = String(produk.stok);
        kartu.dataset.gambar = produk.gambar || '';
        kartu.classList.toggle('opacity-70', produk.stok <= 0);

        const nama = kartu.querySelector('[data-pos-menu-name]');
        const harga = kartu.querySelector('[data-pos-menu-price]');
        const stok = kartu.querySelector('[data-pos-menu-stock]');
        const gambar = kartu.querySelector('[data-pos-menu-image]');
        const tanpaGambar = kartu.querySelector('[data-pos-menu-no-image]');
        if (nama) {
            nama.textContent = produk.nama;
            nama.title = produk.nama;
        }
        if (harga) harga.textContent = formatRupiah(produk.harga);
        if (stok) {
            stok.textContent = produk.stok <= 0 ? 'Stok habis' : 'Stok tersedia: ' + produk.stok;
            stok.classList.toggle('font-semibold', produk.stok <= 0);
            stok.classList.toggle('text-red-700', produk.stok <= 0);
        }
        if (gambar && produk.gambar) {
            gambar.src = produk.gambar;
            gambar.alt = produk.nama;
            gambar.classList.remove('hidden');
            tanpaGambar?.classList.add('hidden');
        } else {
            gambar?.classList.add('hidden');
            tanpaGambar?.classList.remove('hidden');
        }
        if (input) {
            input.id = idInput;
            input.max = String(produk.stok);
            input.disabled = produk.stok <= 0;
            input.value = String(pilihan.get(produk.id)?.jumlah ?? 0);
            input.setAttribute('aria-label', 'Jumlah ' + produk.nama);
            if (label) label.htmlFor = idInput;
            input.addEventListener('input', () => {
                const jumlah = Math.min(Math.max(parseInt(input.value || '0', 10), 0), produk.stok);
                input.value = String(jumlah);
                if (jumlah > 0) pilihan.set(produk.id, { ...produk, jumlah });
                else pilihan.delete(produk.id);
                kartu.classList.toggle('pos-menu-card-terpilih', jumlah > 0);
                isiRingkasan();
            });
        }
        kartu.classList.toggle('pos-menu-card-terpilih', pilihan.has(produk.id));
    };

    const buatBagianKategori = (produk) => {
        const bagian = document.createElement('section');
        bagian.dataset.posSection = '';
        bagian.dataset.kategoriId = produk.kategoriId;
        const header = document.createElement('div');
        header.className = 'mb-3 flex items-center justify-between gap-3';
        const judul = document.createElement('h3');
        judul.className = 'text-sm font-bold text-zinc-800';
        judul.textContent = produk.kategori;
        const hitung = document.createElement('span');
        hitung.className = 'text-xs font-medium text-zinc-400';
        hitung.dataset.posSectionCount = '';
        header.append(judul, hitung);
        const grid = document.createElement('div');
        grid.className = 'pos-menu-grid grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4';
        bagian.append(header, grid);
        katalog.append(bagian);
        return bagian;
    };

    const tampilkanMenu = (daftarMenu, tambah = false) => {
        if (!tambah) katalog.replaceChildren();
        daftarMenu.forEach((menu) => {
            const produk = normalisasiProduk(menu);
            if (!produk.id) return;
            const sudahAda = [...katalog.querySelectorAll('[data-pos-item]')].some((kartu) => kartu.dataset.menuId === produk.id);
            if (sudahAda) return;

            let bagian = [...katalog.querySelectorAll('[data-pos-section]')]
                .find((el) => (el.dataset.kategoriId || '') === produk.kategoriId);
            if (!bagian) bagian = buatBagianKategori(produk);
            const grid = bagian.lastElementChild;
            const kartu = templatKartu?.content.firstElementChild.cloneNode(true);
            if (!kartu) return;
            pasangKartu(kartu, produk);
            grid.append(kartu);
            const jumlahBagian = bagian.querySelector('[data-pos-section-count]');
            if (jumlahBagian) jumlahBagian.textContent = grid.querySelectorAll('[data-pos-item]').length + ' menu';
        });

        const jumlah = katalog.querySelectorAll('[data-pos-item]').length;
        const filterAktif = selectedChipCategory !== '' || Boolean(inputCari?.value.trim());
        if (jumlah === 0 && !filterAktif && !tambah && templatTanpaMenu) {
            katalog.append(templatTanpaMenu.content.cloneNode(true));
        }
        pesanFilterKosong?.classList.toggle('hidden', jumlah > 0 || !filterAktif);
        const labelJumlah = form.querySelector('[data-pos-menu-count]');
        if (labelJumlah) labelJumlah.textContent = String(jumlah);
    };

    const sinkronkanPaginasi = () => {
        pembungkusMuatLagi?.classList.toggle('hidden', !adaMenuLanjutan);
        if (tombolMuatLagi) {
            tombolMuatLagi.disabled = sedangMemuat;
            tombolMuatLagi.textContent = sedangMemuat ? 'Memuat menu…' : 'Tampilkan menu lainnya';
        }
    };

    const ambilMenu = async (opsi = {}) => {
        const page = opsi.page || 1;
        const replace = opsi.replace !== false;
        if (!urlMenu || (!replace && sedangMemuat)) return;

        permintaanTerakhir = { page, replace };
        controllerRequest?.abort();
        controllerRequest = new AbortController();
        const idSaatIni = ++requestId;
        sedangMemuat = true;
        katalog.setAttribute('aria-busy', 'true');
        loadingCatalog?.classList.remove('hidden');
        errorCatalog?.classList.add('hidden');
        sinkronkanPaginasi();

        const url = new URL(urlMenu, window.location.href);
        url.searchParams.set('page', String(page));
        url.searchParams.set('per_page', String(perHalaman));
        if (inputCari?.value.trim()) url.searchParams.set('cari', inputCari.value.trim());
        if (selectedChipCategory) url.searchParams.set('kategori_id', selectedChipCategory);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controllerRequest.signal,
            });
            if (!response.ok) throw new Error('Permintaan menu gagal.');
            const hasil = await response.json();
            if (idSaatIni !== requestId) return;

            tampilkanMenu(Array.isArray(hasil.data) ? hasil.data : [], !replace);
            halaman = Number(hasil.meta?.current_page || page);
            adaMenuLanjutan = Boolean(hasil.meta?.has_more);
            form.dataset.posPage = String(halaman);
            form.dataset.posHasMore = String(adaMenuLanjutan);
            statusFetch.textContent = katalog.querySelectorAll('[data-pos-item]').length + ' menu ditampilkan.';
        } catch (error) {
            if (error.name !== 'AbortError' && idSaatIni === requestId) {
                errorCatalog?.classList.remove('hidden');
                statusFetch.textContent = 'Menu belum dapat dimuat. Pilihan di keranjang tetap tersimpan.';
            }
        } finally {
            if (idSaatIni === requestId) {
                sedangMemuat = false;
                katalog.setAttribute('aria-busy', 'false');
                loadingCatalog?.classList.add('hidden');
                sinkronkanPaginasi();
            }
        }
    };

    const setelFilterKategori = (kategori) => {
        selectedChipCategory = kategori;
        if (inputKategori) inputKategori.value = kategori;
        perbaruiTombolKategori();
        halaman = 1;
        adaMenuLanjutan = false;
        ambilMenu({ page: 1, replace: true });
    };

    const dataAwal = document.getElementById('pos-selected-state');
    if (dataAwal) {
        try {
            JSON.parse(dataAwal.textContent || '[]').forEach((menu) => {
                const produk = normalisasiProduk(menu);
                const jumlah = Math.min(Math.max(parseInt(menu.jumlah || 0, 10), 0), produk.stok);
                if (produk.id && jumlah > 0) pilihan.set(produk.id, { ...produk, jumlah });
            });
        } catch {
            statusFetch.textContent = 'Pilihan lama tidak dapat dipulihkan. Silakan pilih menu kembali.';
        }
    }

    if (form.dataset.posClearAttempt === 'true') {
        hapusPercobaanPos(cashierId);
    } else {
        attemptSnapshot = bacaPercobaanPos(cashierId);
    }

    const panelPembayaran = document.querySelector('[data-pos-payment]');
    if (attemptSnapshot) {
        const pembayaranTersimpan = [...document.querySelectorAll('[data-pos-committed-payment-id]')]
            .some((marker) => {
                const paymentId = String(marker.dataset.posCommittedPaymentId || '');
                let paymentKeys = [];
                try {
                    paymentKeys = JSON.parse(marker.dataset.posCommittedPaymentKeys || '[]');
                } catch {
                    paymentKeys = [];
                }
                if (!Array.isArray(paymentKeys)) paymentKeys = [];

                return (paymentId && paymentId === String(attemptSnapshot.payment_id || ''))
                    || paymentKeys.includes(attemptSnapshot.idempotency_key);
            });
        if (pembayaranTersimpan) {
            hapusPercobaanPos(cashierId);
            attemptSnapshot = null;
        }
    }

    if (attemptSnapshot && panelPembayaran) {
        const paymentId = String(panelPembayaran.dataset.posPaymentId || '');
        const paymentKey = String(panelPembayaran.dataset.posPaymentKey || '');
        const isSameAttempt = ['qris', 'duitku'].includes(attemptSnapshot.metode_pembayaran)
            && ((paymentKey && paymentKey === attemptSnapshot.idempotency_key)
                || (paymentId && paymentId === String(attemptSnapshot.payment_id || '')));
        if (isSameAttempt) {
            attemptSnapshot.payment_id = paymentId;
            simpanPercobaanPos(cashierId, attemptSnapshot);
            if (['success', 'failed', 'expired'].includes(panelPembayaran.dataset.status)) {
                hapusPercobaanPos(cashierId);
                attemptSnapshot = null;
            }
        }
    }

    const paymentToRecover = attemptSnapshot?.payment_id;
    if (paymentToRecover && !panelPembayaran) {
        const urlStatus = new URL(window.location.href);
        urlStatus.searchParams.set('pembayaran', String(paymentToRecover));
        window.location.replace(urlStatus);
        return;
    }

    if (attemptSnapshot?.idempotency_key && Array.isArray(attemptSnapshot.items)) {
        sedangMemulihkan = true;
        inputIdempotency.value = attemptSnapshot.idempotency_key;
        pilihan.clear();
        attemptSnapshot.items.forEach((item) => {
            const id = String(item.id || '');
            const jumlah = Math.max(parseInt(item.jumlah || 0, 10), 0);
            if (!id || jumlah < 1) return;
            pilihan.set(id, {
                id,
                nama: String(item.nama || `Menu ${id}`),
                kategori: String(item.kategori || 'Menu sebelumnya'),
                kategoriId: String(item.kategoriId || ''),
                harga: Number(item.harga || 0),
                stok: Math.max(Number(item.stok || jumlah), jumlah),
                gambar: item.gambar || null,
                jumlah,
            });
        });
        if (metodePembayaran && attemptSnapshot.metode_pembayaran) {
            if (attemptSnapshot.metode_pembayaran === 'qris') attemptSnapshot.metode_pembayaran = 'duitku';
            metodePembayaran.value = attemptSnapshot.metode_pembayaran;
        }
        const pulihkanUang = (name, value) => {
            const hidden = form.querySelector(`[name="${name}"]`);
            if (!hidden) return;
            hidden.value = String(Number(value || 0));
            const display = hidden.closest('[data-uang-field]')?.querySelector('[data-uang-display]');
            if (display instanceof HTMLInputElement) {
                display.value = formatAngkaIndonesia(value);
                display.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };
        pulihkanUang('diskon', attemptSnapshot.diskon);
        pulihkanUang('uang_diterima', attemptSnapshot.uang_diterima);
        if (inputCatatan) inputCatatan.value = String(attemptSnapshot.catatan || '');
        statusFetch.textContent = 'Percobaan pembayaran sebelumnya dipulihkan. Kirim ulang tanpa mengubah detail untuk memeriksa atau menyelesaikannya.';
        form.dataset.posRecoveredAttempt = 'true';
    }

    katalog.querySelectorAll('[data-pos-item]').forEach((kartu) => {
        const produk = produkDariKartu(kartu);
        const jumlahLama = Math.max(parseInt(kartu.querySelector('[data-pos-jumlah]')?.value || '0', 10), 0);
        if (jumlahLama > 0 && !pilihan.has(produk.id)) {
            pilihan.set(produk.id, { ...produk, jumlah: Math.min(jumlahLama, produk.stok) });
        }
        pasangKartu(kartu, produk);
    });
    perbaruiTombolKategori();

    inputDiskon?.addEventListener('input', isiRingkasan);
    inputUangDiterima?.addEventListener('input', isiRingkasan);
    inputCari?.addEventListener('input', () => {
        window.clearTimeout(timerCari);
        timerCari = window.setTimeout(() => {
            halaman = 1;
            adaMenuLanjutan = false;
            ambilMenu({ page: 1, replace: true });
        }, 250);
    });
    categoryChips.forEach((chip) => chip.addEventListener('click', () => {
        setelFilterKategori(chip.dataset.posCategoryValue || '');
    }));
    inputKategori?.addEventListener('change', () => setelFilterKategori(inputKategori.value));
    tombolResetFilter?.addEventListener('click', () => {
        if (inputCari) inputCari.value = '';
        setelFilterKategori('');
    });
    tombolHapusFilter?.addEventListener('click', () => {
        if (inputCari) inputCari.value = '';
        setelFilterKategori('');
        inputCari?.focus();
    });
    tombolMuatLagi?.addEventListener('click', () => {
        if (adaMenuLanjutan && !sedangMemuat) ambilMenu({ page: halaman + 1, replace: false });
    });
    tombolMuatUlang?.addEventListener('click', () => ambilMenu(permintaanTerakhir));
    tombolKosongkan?.addEventListener('click', () => {
        pilihan.clear();
        katalog.querySelectorAll('[data-pos-jumlah]').forEach((input) => { input.value = '0'; });
        katalog.querySelectorAll('[data-pos-item]').forEach((kartu) => kartu.classList.remove('pos-menu-card-terpilih'));
        isiRingkasan();
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (reservasiSubmitBerjalan) return;
        if (!navigator.locks?.request) {
            if (statusSubmit) statusSubmit.textContent = 'Browser ini tidak mendukung penguncian transaksi yang aman antar tab. Buka POS di browser terbaru sebelum menyimpan pembayaran.';
            return;
        }

        reservasiSubmitBerjalan = true;
        form.inert = true;
        form.setAttribute('aria-busy', 'true');
        kontainerInputSubmit.replaceChildren();
        pilihan.forEach((produk) => {
            if (produk.jumlah <= 0) return;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'jumlah[' + produk.id + ']';
            input.value = String(produk.jumlah);
            kontainerInputSubmit.append(input);
        });

        const attempt = {
            version: 1,
            idempotency_key: inputIdempotency?.value || '',
            metode_pembayaran: metodePembayaran?.value || 'tunai',
            diskon: Number(inputDiskon?.value || 0),
            uang_diterima: Number(inputUangDiterima?.value || 0),
            catatan: inputCatatan?.value || '',
            items: [...pilihan.values()].filter((item) => item.jumlah > 0).map((item) => ({
                id: item.id,
                jumlah: item.jumlah,
                nama: item.nama,
                kategori: item.kategori,
                kategoriId: item.kategoriId,
                harga: item.harga,
                stok: item.stok,
            })),
            payment_id: attemptSnapshot?.payment_id || null,
        };
        navigator.locks.request(`soto-saben-pos-submit:${cashierId}`, { mode: 'exclusive' }, () => {
            const attemptTersimpan = bacaPercobaanPos(cashierId);
            if (attemptTersimpan?.idempotency_key
                && attemptTersimpan.idempotency_key !== attempt.idempotency_key) {
                form.inert = false;
                form.removeAttribute('aria-busy');
                if (statusSubmit) statusSubmit.textContent = 'Ada percobaan pembayaran lain yang belum direkonsiliasi di tab ini. Muat ulang halaman untuk memulihkan percobaan tersimpan sebelum membuat transaksi baru.';
                reservasiSubmitBerjalan = false;
                return;
            }
            if (!attempt.idempotency_key || !simpanPercobaanPos(cashierId, attempt)) {
                form.inert = false;
                form.removeAttribute('aria-busy');
                if (statusSubmit) statusSubmit.textContent = 'Penyimpanan percobaan pembayaran tidak tersedia. Aktifkan penyimpanan situs lalu muat ulang halaman sebelum membayar.';
                reservasiSubmitBerjalan = false;
                return;
            }

            attemptSnapshot = attempt;
            form.setAttribute('aria-busy', 'true');
            if (tombolSubmit) {
                tombolSubmit.disabled = true;
                if (labelSubmit) labelSubmit.textContent = metodePembayaran?.value === 'duitku' ? 'Membuka checkout Duitku…' : 'Menyimpan transaksi…';
            }
            if (statusSubmit) statusSubmit.textContent = 'Transaksi sedang disimpan.';
            form.submit();
        }).catch(() => {
            reservasiSubmitBerjalan = false;
            form.inert = false;
            form.removeAttribute('aria-busy');
            if (statusSubmit) statusSubmit.textContent = 'Browser gagal mengunci percobaan pembayaran antar tab. Muat ulang halaman dan coba kembali; transaksi belum dikirim.';
        });
    });

    if (sedangMemulihkan) {
        if (metodePembayaran) {
            const metodePulih = document.createElement('input');
            metodePulih.type = 'hidden';
            metodePulih.name = 'metode_pembayaran';
            metodePulih.value = metodePembayaran.value;
            form.append(metodePulih);
            metodePembayaran.disabled = true;
        }
        form.querySelectorAll('input:not([type="hidden"]), textarea').forEach((control) => {
            if ('readOnly' in control) control.readOnly = true;
        });
        form.querySelectorAll('select, button[type="button"]').forEach((control) => { control.disabled = true; });
        if (tombolSubmit) tombolSubmit.setAttribute('aria-label', 'Kirim ulang percobaan pembayaran yang dipulihkan');
    }

    isiRingkasan();
    sinkronkanPaginasi();
};

const initPembayaranPos = () => {
    const form = document.querySelector('[data-pos-form]');
    if (form) {
        const metode = form.querySelector('[data-pos-payment-method]');
        const pembungkusTunai = form.querySelector('[data-pos-cash-field]');
        const inputTampil = pembungkusTunai?.querySelector('[data-uang-display]');
        const inputNilai = pembungkusTunai?.querySelector('[data-uang-value]');
        const labelSubmit = form.querySelector('[data-pos-submit-label]');
        const bantuanTunai = form.querySelector('[data-pos-payment-help-cash]');
        const bantuanDigital = form.querySelector('[data-pos-payment-help-digital]');

        const sinkronkanMetode = () => {
            const digital = metode?.value === 'duitku';
            pembungkusTunai?.classList.toggle('hidden', digital);
            bantuanTunai?.classList.toggle('hidden', digital);
            bantuanDigital?.classList.toggle('hidden', !digital);
            if (inputTampil) inputTampil.required = !digital;
            if (digital && inputNilai instanceof HTMLInputElement) {
                inputNilai.value = '0';
                inputNilai.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (labelSubmit) labelSubmit.textContent = digital ? 'Pilih Metode Pembayaran' : 'Simpan Transaksi';
        };

        metode?.addEventListener('change', sinkronkanMetode);
        sinkronkanMetode();
    }

    const panel = document.querySelector('[data-pos-payment]');
    if (!panel) return;

    const statusUrl = panel.dataset.statusUrl;
    const badge = panel.querySelector('[data-pos-payment-badge]');
    const judul = panel.querySelector('#judul-pembayaran-pos');
    const pesan = panel.querySelector('[data-pos-payment-message]');
    const tombolMuatUlang = panel.querySelector('[data-pos-payment-refresh]');
    const tautanCheckout = panel.querySelector('[data-pos-payment-checkout]');
    const tindakanMenunggu = panel.querySelector('[data-pos-payment-pending-actions]');
    const catatanPembatalan = panel.querySelector('[data-pos-payment-cancel-note]');
    const lanjutKePos = panel.querySelector('[data-pos-payment-continue-wrap]');
    const tautanPos = panel.querySelector('[data-pos-payment-continue]');
    let statusSaatIni = panel.dataset.status || 'pending';
    let polling = null;
    let sedangMemeriksa = false;

    const statusTerminal = (status) => ['success', 'failed', 'expired'].includes(status);
    tanganiStatusTerminalPercobaanPos(panel, statusSaatIni);
    const tampilkanStatus = (status) => {
        statusSaatIni = status;
        panel.dataset.status = status;
        tanganiStatusTerminalPercobaanPos(panel, status);
        if (status === 'success') {
            if (badge) {
                badge.textContent = 'Pembayaran berhasil';
                badge.className = 'rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-900';
            }
            if (judul) judul.textContent = 'Pembayaran berhasil';
            if (pesan) pesan.textContent = 'Pembayaran telah dikonfirmasi Duitku dan transaksi tersimpan.';
            if (tautanPos) tautanPos.textContent = 'Transaksi baru';
        } else if (status === 'failed' || status === 'expired') {
            if (badge) {
                badge.textContent = status === 'expired' ? 'Pembayaran kedaluwarsa' : 'Pembayaran gagal';
                badge.className = 'rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-bold text-zinc-800';
            }
            if (judul) judul.textContent = status === 'expired' ? 'Pembayaran kedaluwarsa' : 'Pembayaran gagal';
            if (pesan) pesan.textContent = 'Pembayaran digital tidak selesai dan transaksi telah dibatalkan. Anda dapat mencoba transaksi kembali.';
            if (tautanPos) tautanPos.textContent = 'Kembali ke POS';
        }
        if (statusTerminal(status)) {
            window.clearInterval(polling);
            tindakanMenunggu?.classList.add('hidden');
            catatanPembatalan?.classList.add('hidden');
            lanjutKePos?.classList.remove('hidden');
        }
    };

    const periksaStatus = async () => {
        if (!statusUrl || sedangMemeriksa || statusTerminal(statusSaatIni)) return;
        sedangMemeriksa = true;
        try {
            const response = await fetch(statusUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Status pembayaran belum dapat dimuat.');
            const hasil = await response.json();
            const status = String(hasil?.data?.status || 'pending').toLowerCase();
            if (statusTerminal(status)) tampilkanStatus(status);
            else if (pesan) pesan.textContent = 'Menunggu konfirmasi Duitku. Status diperiksa otomatis.';
        } catch {
            if (pesan) pesan.textContent = 'Status belum dapat diperbarui. Kami akan mencoba kembali secara otomatis.';
        } finally {
            sedangMemeriksa = false;
        }
    };

    if (!statusTerminal(statusSaatIni)) {
        tombolMuatUlang?.addEventListener('click', periksaStatus);
        polling = window.setInterval(periksaStatus, 5000);
        window.setTimeout(periksaStatus, 1200);
    }
};

const initBahanLookup = (lookup) => {
    if (!lookup || lookup.dataset.lookupReady === 'true') return;

    const inputCari = lookup.querySelector('[data-bahan-search]');
    const selectBahan = lookup.querySelector('[data-resep-bahan-select]');
    const status = lookup.querySelector('[data-bahan-status]');
    const pesanKosong = lookup.querySelector('[data-bahan-empty]');
    const tombolMuatLagi = lookup.querySelector('[data-bahan-load-more]');
    const tombolUlang = lookup.querySelector('[data-bahan-retry]');
    const urlOptions = lookup.dataset.bahanApiUrl;
    let halaman = 1;
    let adaLanjutan = false;
    let sedangMemuat = false;
    let timer = null;
    let requestId = 0;
    let controller = null;

    const muatOpsi = async ({ page = 1, replace = true } = {}) => {
        if (!urlOptions || (!replace && sedangMemuat)) return;

        controller?.abort();
        controller = new AbortController();
        const currentRequest = ++requestId;
        sedangMemuat = true;
        lookup.setAttribute('aria-busy', 'true');
        tombolMuatLagi?.classList.add('hidden');
        tombolUlang?.classList.add('hidden');
        status.textContent = 'Sedang memuat daftar bahan.';
        pesanKosong?.classList.add('hidden');

        const selectedValue = selectBahan.value || selectBahan.dataset.selectedValue || '';
        const url = new URL(urlOptions, window.location.href);
        url.searchParams.set('page', String(page));
        url.searchParams.set('per_page', '30');
        if (inputCari?.value.trim()) url.searchParams.set('cari', inputCari.value.trim());
        if (selectedValue) url.searchParams.append('ids[]', selectedValue);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Daftar bahan tidak dapat dimuat.');
            const result = await response.json();
            if (currentRequest !== requestId) return;

            if (replace) {
                const existingSelected = selectedValue
                    ? [...selectBahan.options].find((option) => option.value === selectedValue)?.cloneNode(true)
                    : null;
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih bahan';
                selectBahan.replaceChildren(placeholder);
                if (existingSelected) selectBahan.append(existingSelected);
            }

            (Array.isArray(result.data) ? result.data : []).forEach((bahan) => {
                const value = String(bahan.id);
                let option = [...selectBahan.options].find((item) => item.value === value);
                if (!option) {
                    option = document.createElement('option');
                    option.value = value;
                    selectBahan.append(option);
                }
                option.textContent = bahan.nama + ' (' + bahan.satuan + ')' + (bahan.status_aktif ? '' : ' · nonaktif');
            });

            if (selectedValue) selectBahan.value = selectedValue;
            selectBahan.dataset.selectedValue = selectBahan.value;
            halaman = Number(result.meta?.current_page || page);
            adaLanjutan = Boolean(result.meta?.has_more);
            tombolMuatLagi?.classList.toggle('hidden', !adaLanjutan);
            pesanKosong?.classList.toggle('hidden', selectBahan.options.length > 1);
            status.textContent = (result.data?.length || 0) + ' bahan dimuat.';
            lookup.dataset.optionsLoaded = 'true';
        } catch (error) {
            if (error.name !== 'AbortError' && currentRequest === requestId) {
                tombolUlang?.classList.remove('hidden');
                status.textContent = 'Bahan belum dapat dimuat. Coba lagi atau periksa koneksi.';
            }
        } finally {
            if (currentRequest === requestId) {
                sedangMemuat = false;
                lookup.setAttribute('aria-busy', 'false');
            }
        }
    };

    selectBahan?.addEventListener('change', () => {
        selectBahan.dataset.selectedValue = selectBahan.value;
    });
    inputCari?.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => muatOpsi({ page: 1, replace: true }), 250);
    });
    tombolMuatLagi?.addEventListener('click', () => {
        if (adaLanjutan && !sedangMemuat) muatOpsi({ page: halaman + 1, replace: false });
    });
    tombolUlang?.addEventListener('click', () => muatOpsi({ page: 1, replace: true }));
    lookup.dataset.lookupReady = 'true';
    if (lookup.dataset.optionsLoaded !== 'true') muatOpsi({ page: 1, replace: true });
};

const initBahanLookups = (dialog) => {
    dialog?.querySelectorAll('[data-bahan-lookup]').forEach(initBahanLookup);
};

const initModalAdmin = () => {

    const bukaDialog = (dialog) => {
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            initBahanLookups(dialog);
            dialog.showModal();
        }
    };

    document.querySelectorAll('[data-modal-target]').forEach((pemicu) => {
        pemicu.addEventListener('click', () => {
            const dialog = document.querySelector(pemicu.dataset.modalTarget);

            bukaDialog(dialog);
        });
    });

    document.querySelectorAll('.dialog-admin').forEach((dialog) => {
        if (dialog.hasAttribute('data-modal-open-on-load')) initBahanLookups(dialog);
        dialog.querySelectorAll('[data-modal-close]').forEach((penutup) => {
            penutup.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    document.querySelectorAll('[data-modal-open-on-load]').forEach(bukaDialog);
};

const initResepDinamis = () => {
    const buatPesanKosong = () => {
        const pesan = document.createElement('p');
        pesan.className = 'text-sm text-zinc-500';
        pesan.dataset.resepEmpty = '';
        pesan.textContent = 'Belum ada bahan ditambahkan.';

        return pesan;
    };

    document.querySelectorAll('[data-resep-add]').forEach((pemicu) => {
        pemicu.addEventListener('click', () => {
            const template = document.querySelector(pemicu.dataset.resepTemplate);
            const container = document.querySelector(pemicu.dataset.resepContainer);

            if (!(template instanceof HTMLTemplateElement) || !container) {
                return;
            }

            const index = Number(container.dataset.resepIndex || 0);
            const pembungkus = document.createElement('div');
            pembungkus.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(index)).trim();
            container.querySelector('[data-resep-empty]')?.remove();
            container.append(pembungkus.firstElementChild);
            container.dataset.resepIndex = String(index + 1);
            initBahanLookup(container.lastElementChild?.querySelector('[data-bahan-lookup]'));
        });
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const pemicu = event.target.closest('[data-resep-remove]');

        if (!pemicu) {
            return;
        }

        const baris = pemicu.closest('[data-resep-row]');
        const container = baris?.parentElement;
        baris?.remove();

        if (container?.matches('[data-resep-container]') && !container.querySelector('[data-resep-row]')) {
            container.append(buatPesanKosong());
        }
    });
};

const initBantuanField = () => {
    const tutupSemuaBantuan = (kecuali = null) => {
        document.querySelectorAll('[data-help-toggle]').forEach((pemicu) => {
            const panel = document.getElementById(pemicu.dataset.helpToggle);

            if (!panel || panel === kecuali) {
                return;
            }

            panel.hidden = true;
            pemicu.setAttribute('aria-expanded', 'false');
        });
    };

    document.querySelectorAll('[data-help-toggle]').forEach((pemicu) => {
        pemicu.addEventListener('click', (event) => {
            event.stopPropagation();

            const panel = document.getElementById(pemicu.dataset.helpToggle);

            if (!panel) {
                return;
            }

            const akanDibuka = panel.hidden;
            tutupSemuaBantuan(panel);
            panel.hidden = !akanDibuka;
            pemicu.setAttribute('aria-expanded', String(akanDibuka));
        });
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('[data-help-toggle], .panel-bantuan-field')) {
            return;
        }

        tutupSemuaBantuan();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            tutupSemuaBantuan();
        }
    });
};

const initPreviewGambar = () => {
    document.querySelectorAll('[data-image-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const preview = input.dataset.imagePreviewTarget
                ? document.querySelector(input.dataset.imagePreviewTarget)
                : input.closest('label')?.querySelector('[data-image-preview]');
            const file = input.files?.[0];

            if (!preview) {
                return;
            }

            if (!file) {
                preview.removeAttribute('src');
                preview.classList.add('hidden');
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        });
    });
};

const initFormLoadingFeedback = () => {
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || form.hasAttribute('data-pos-form')) return;

            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');

            const submitter = event.submitter;
            if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                submitter.dataset.processing = 'true';
                submitter.setAttribute('aria-disabled', 'true');
                const label = submitter.textContent?.trim() || submitter.value || 'Simpan';
                submitter.setAttribute('aria-label', label + ', sedang diproses');
            }

            let status = form.querySelector('[data-form-submit-status]');
            if (!status) {
                status = document.createElement('span');
                status.className = 'sr-only';
                status.dataset.formSubmitStatus = '';
                status.setAttribute('role', 'status');
                status.setAttribute('aria-live', 'polite');
                form.append(status);
            }
            status.textContent = 'Permintaan sedang diproses.';
        });
    });
};

const initPublicOrderForm = () => {
    const form = document.querySelector('[data-public-order-form]');

    if (document.body.dataset.clearPublicCart === 'true') {
        try { sessionStorage.removeItem('soto-saben-public-cart-v1'); } catch { /* Storage may be unavailable. */ }
    }
    if (!form) return;

    const quantities = [...form.querySelectorAll('[data-public-qty]')];
    const itemLists = [...document.querySelectorAll('[data-public-cart-items]')];
    const totalLabels = [...document.querySelectorAll('[data-public-cart-total]')];
    const countLabels = [...document.querySelectorAll('[data-public-cart-count]')];
    const hiddenCart = form.querySelector('[data-public-hidden-cart]');
    const submit = form.querySelector('[data-public-order-submit]');
    const status = form.querySelector('[data-public-order-status]');
    const storageKey = 'soto-saben-public-cart-v1';
    const cart = new Map();

    try {
        const savedCart = JSON.parse(sessionStorage.getItem(storageKey) || '{}');
        Object.entries(savedCart).forEach(([id, product]) => {
            const quantity = Math.max(0, Math.min(50, Number.parseInt(product?.quantity || '0', 10) || 0));
            if (quantity > 0 && /^\d+$/.test(id)) {
                cart.set(id, {
                    id,
                    name: String(product?.name || 'Menu'),
                    price: Number(product?.price) || 0,
                    quantity,
                });
            }
        });
    } catch { /* Ignore malformed or unavailable session storage. */ }

    quantities.forEach((input) => {
        const previous = cart.get(input.dataset.productId);
        if (previous && input.dataset.productAvailable === '1') input.value = String(previous.quantity);
    });

    const update = () => {
        quantities.forEach((input) => {
            const quantity = Math.max(0, Math.min(50, Number.parseInt(input.value || '0', 10) || 0));
            input.value = String(quantity);
            const id = input.dataset.productId;
            if (quantity > 0 && input.dataset.productAvailable === '1') {
                cart.set(id, {
                    id,
                    name: input.dataset.productName || 'Menu',
                    price: Number(input.dataset.productPrice) || 0,
                    quantity,
                });
            } else {
                cart.delete(id);
            }
        });
        const selected = [...cart.values()];
        const count = selected.reduce((sum, item) => sum + item.quantity, 0);
        const total = selected.reduce((sum, item) => sum + item.price * item.quantity, 0);

        if (hiddenCart) {
            hiddenCart.replaceChildren();
            const visibleIds = new Set(quantities.map((input) => input.dataset.productId));
            selected.filter((item) => !visibleIds.has(item.id)).forEach((item) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'rincian[' + item.id + ']';
                hidden.value = String(item.quantity);
                hiddenCart.append(hidden);
            });
        }

        itemLists.forEach((list) => {
            list.replaceChildren();
            if (!selected.length) {
                const empty = document.createElement('p');
                empty.className = 'py-5 text-center text-sm text-zinc-500';
                empty.textContent = 'Pilih menu dan jumlahnya untuk mulai memesan.';
                list.append(empty);
                return;
            }

            selected.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'grid grid-cols-[minmax(0,1fr)_max-content_1.25rem] items-start gap-2 border-b border-zinc-100 py-2.5 last:border-0';
                const name = document.createElement('span');
                name.className = 'min-w-0 break-words text-sm font-medium text-zinc-800';
                name.textContent = item.name + ' × ' + item.quantity;
                const price = document.createElement('strong');
                price.className = 'whitespace-nowrap text-right text-sm tabular-nums text-zinc-800';
                price.textContent = formatRupiah(item.price * item.quantity);
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'justify-self-end rounded-md p-1 text-zinc-400 hover:bg-red-50 hover:text-red-700';
                remove.setAttribute('aria-label', 'Hapus ' + item.name + ' dari keranjang');
                remove.dataset.publicCartRemove = item.id;
                remove.textContent = '×';
                row.append(name, price, remove);
                list.append(row);
            });
        });
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(Object.fromEntries(cart)));
        } catch { /* Keep current cart in memory when storage is full or disabled. */ }
        totalLabels.forEach((label) => { label.textContent = formatRupiah(total); });
        countLabels.forEach((label) => { label.textContent = String(count); });
        if (submit) submit.disabled = count < 1;
        if (status) status.textContent = count > 0
            ? count + (count === 1 ? ' item dipilih. Perkiraan total ' : ' item dipilih. Perkiraan total ') + formatRupiah(total) + '.'
            : 'Pilih setidaknya satu menu untuk melanjutkan.';
    };

    quantities.forEach((input) => {
        input.addEventListener('input', update);
        input.closest('article')?.querySelectorAll('[data-public-qty-change]').forEach((button) => {
            button.addEventListener('click', () => {
                const direction = Number(button.dataset.publicQtyChange) || 0;
                input.value = String(Math.max(0, Math.min(50, (Number.parseInt(input.value || '0', 10) || 0) + direction)));
                update();
            });
        });
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const remove = event.target.closest('[data-public-cart-remove]');
        if (!remove) return;
        const id = remove.dataset.publicCartRemove;
        cart.delete(id);
        const matchingInput = quantities.find((input) => input.dataset.productId === id);
        if (matchingInput) matchingInput.value = '0';
        update();
    });

    form.addEventListener('submit', (event) => {
        const hasSelection = cart.size > 0;
        if (!hasSelection) {
            event.preventDefault();
            status && (status.textContent = 'Pilih setidaknya satu menu sebelum mengirim pesanan.');
            document.querySelector('#menu-publik')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Mengirim pesanan…';
        }
        if (status) status.textContent = 'Pesanan sedang dikirim. Mohon tunggu.';
    });

    update();
};

const initMenuQr = () => {
    const canvas = document.querySelector('[data-menu-qr-canvas]');
    if (!(canvas instanceof HTMLCanvasElement)) return;

    const url = canvas.dataset.url;
    const logo = document.querySelector('[data-menu-qr-logo]');
    const status = document.querySelector('[data-menu-qr-status]');
    const message = document.querySelector('[data-menu-qr-message]');
    const download = document.querySelector('[data-menu-qr-download]');
    const print = document.querySelector('[data-menu-qr-print]');
    const copy = document.querySelector('[data-menu-qr-copy]');
    const urlInput = document.querySelector('[data-menu-qr-url]');

    if (!url) {
        if (status) status.textContent = 'Tautan menu publik belum tersedia.';
        if (message) message.textContent = 'Tautan menu publik belum tersedia.';
        return;
    }

    QRCode.toCanvas(canvas, url, {
        errorCorrectionLevel: 'H',
        margin: 2,
        width: 480,
        color: { dark: '#10261c', light: '#ffffff' },
    }).then(() => {
        if (status) status.textContent = 'QR menu siap dipindai.';
        if (download) download.disabled = false;
        if (print) print.disabled = false;
    }).catch(() => {
        if (status) status.textContent = 'QR menu gagal dibuat. Muat ulang halaman untuk mencoba kembali.';
        if (message) message.textContent = 'QR tidak dapat dibuat. Periksa alamat situs dan muat ulang halaman.';
    });

    const sudutMembulat = (context, x, y, width, height, radius) => {
        const r = Math.min(radius, width / 2, height / 2);
        context.beginPath();
        context.moveTo(x + r, y);
        context.arcTo(x + width, y, x + width, y + height, r);
        context.arcTo(x + width, y + height, x, y + height, r);
        context.arcTo(x, y + height, x, y, r);
        context.arcTo(x, y, x + width, y, r);
        context.closePath();
    };

    const buatArtworkQr = () => {
        if (!(logo instanceof HTMLImageElement) || !logo.complete || logo.naturalWidth === 0 || !canvas.width) {
            return null;
        }

        const artwork = document.createElement('canvas');
        artwork.width = 1200;
        artwork.height = 1700;
        const context = artwork.getContext('2d');
        if (!context) return null;

        context.fillStyle = '#edf4ef';
        context.fillRect(0, 0, artwork.width, artwork.height);

        const kartu = { x: 70, y: 70, width: 1060, height: 1560, radius: 48 };
        context.save();
        context.shadowColor = 'rgba(16, 38, 28, 0.12)';
        context.shadowBlur = 28;
        context.shadowOffsetY = 12;
        sudutMembulat(context, kartu.x, kartu.y, kartu.width, kartu.height, kartu.radius);
        context.fillStyle = '#ffffff';
        context.fill();
        context.restore();

        context.save();
        sudutMembulat(context, kartu.x, kartu.y, kartu.width, kartu.height, kartu.radius);
        context.clip();
        context.fillStyle = '#00664b';
        context.fillRect(kartu.x, kartu.y, kartu.width, 270);
        context.restore();

        context.strokeStyle = '#dbe7de';
        context.lineWidth = 3;
        sudutMembulat(context, kartu.x, kartu.y, kartu.width, kartu.height, kartu.radius);
        context.stroke();

        sudutMembulat(context, 130, 140, 112, 112, 26);
        context.fillStyle = '#ffffff';
        context.fill();
        context.drawImage(logo, 140, 150, 92, 92);

        context.textBaseline = 'middle';
        context.textAlign = 'left';
        context.fillStyle = '#ffffff';
        context.font = '700 32px Arial, sans-serif';
        context.fillText('SOTO SABEN', 280, 178);
        context.fillStyle = '#d1fae5';
        context.font = '500 20px Arial, sans-serif';
        context.fillText('MENU DIGITAL & PEMESANAN', 280, 222);

        context.textAlign = 'center';
        context.fillStyle = '#10261c';
        context.font = '700 42px Arial, sans-serif';
        context.fillText('Lihat menu dan pesan', 600, 405);
        context.fillStyle = '#647067';
        context.font = '400 23px Arial, sans-serif';
        context.fillText('Pindai kode untuk membuka katalog Soto Saben', 600, 452);

        sudutMembulat(context, 220, 510, 760, 760, 36);
        context.fillStyle = '#f8faf8';
        context.fill();
        context.strokeStyle = '#dbe7de';
        context.lineWidth = 3;
        context.stroke();
        context.imageSmoothingEnabled = false;
        context.drawImage(canvas, 260, 550, 680, 680);

        sudutMembulat(context, 150, 1320, 900, 88, 24);
        context.fillStyle = '#f2f7f3';
        context.fill();
        context.strokeStyle = '#e0e9e2';
        context.lineWidth = 2;
        context.stroke();
        context.fillStyle = '#34443a';
        context.textAlign = 'center';
        let ukuranUrl = 25;
        context.font = `600 ${ukuranUrl}px Arial, sans-serif`;
        while (context.measureText(url).width > 820 && ukuranUrl > 15) {
            ukuranUrl -= 1;
            context.font = `600 ${ukuranUrl}px Arial, sans-serif`;
        }
        context.fillText(url, 600, 1364, 820);

        context.fillStyle = '#34443a';
        context.font = '600 24px Arial, sans-serif';
        context.fillText('Pindai QR untuk melihat menu dan mengirim pesanan.', 600, 1470);
        context.fillStyle = '#68736b';
        context.font = '400 21px Arial, sans-serif';
        context.fillText('Pesanan akan dikonfirmasi oleh tim kasir.', 600, 1512);
        context.fillStyle = '#047857';
        context.font = '700 18px Arial, sans-serif';
        context.fillText('SOTO SABEN  ·  HANGAT, SEGAR, DAN BERSAHABAT', 600, 1570);

        return artwork;
    };

    const dataArtwork = () => {
        const artwork = buatArtworkQr();
        if (!artwork) {
            if (message) message.textContent = 'Artwork QR belum siap. Muat ulang halaman lalu coba kembali.';
            return null;
        }
        return artwork.toDataURL('image/png');
    };

    copy?.addEventListener('click', async () => {
        const value = urlInput?.value || url;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(value);
            } else if (urlInput instanceof HTMLInputElement) {
                urlInput.focus();
                urlInput.select();
                if (!document.execCommand('copy')) throw new Error('copy failed');
            }
            if (message) message.textContent = 'Tautan menu berhasil disalin.';
        } catch {
            if (message) message.textContent = 'Tautan belum dapat disalin. Pilih dan salin tautan secara manual.';
            urlInput?.focus();
            urlInput?.select();
        }
    });

    download?.addEventListener('click', () => {
        if (download.disabled) return;
        const imageUrl = dataArtwork();
        if (!imageUrl) return;
        const link = document.createElement('a');
        link.href = imageUrl;
        link.download = 'qr-menu-soto-saben.png';
        link.click();
        if (message) message.textContent = 'Artwork QR berhasil diunduh sebagai PNG.';
    });

    print?.addEventListener('click', () => {
        if (print.disabled) return;
        const imageUrl = dataArtwork();
        if (!imageUrl) return;

        const printWindow = window.open('', '_blank', 'popup=yes,width=760,height=1020');
        if (!printWindow) {
            if (message) message.textContent = 'Izinkan pop-up untuk membuka pratinjau cetak QR.';
            return;
        }

        printWindow.document.open();
        printWindow.document.write(`<!doctype html>
            <html lang="id">
                <head>
                    <meta charset="utf-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <title>QR Menu Soto Saben</title>
                    <style>
                        @page { size: A5 portrait; margin: 0; }
                        * { box-sizing: border-box; }
                        html, body { width: 148mm; height: 210mm; margin: 0; padding: 0; }
                        body { display: grid; place-items: center; background: #edf4ef; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                        img { display: block; width: 148mm; height: 210mm; object-fit: contain; }
                        @media screen { body { width: min(100vw, 148mm); height: min(100vh, 210mm); margin: 0 auto; } img { width: 100%; height: 100%; } }
                    </style>
                </head>
                <body><img id="qr-artwork" alt="QR Menu Soto Saben"></body>
            </html>`);
        printWindow.document.close();

        const image = printWindow.document.getElementById('qr-artwork');
        if (!image || image.tagName !== 'IMG') {
            printWindow.close();
            if (message) message.textContent = 'Pratinjau cetak QR gagal disiapkan.';
            return;
        }
        image.addEventListener('load', () => {
            printWindow.addEventListener('afterprint', () => printWindow.close(), { once: true });
            printWindow.focus();
            printWindow.print();
        }, { once: true });
        image.src = imageUrl;
    });
};

document.addEventListener('DOMContentLoaded', () => {
    initHapusPercobaanPosTerkonfirmasi();
    initRekeyPercobaanPos();
    initSweetAlertAdmin();
    initGrafikDashboard();
    initModalAdmin();
    initFieldUang();
    initRingkasanPos();
    initPembayaranPos();
    initResepDinamis();
    initBantuanField();
    initPreviewGambar();
    initFormLoadingFeedback();
    initPublicOrderForm();
    initMenuQr();
});
