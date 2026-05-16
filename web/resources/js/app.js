import Chart from 'chart.js/auto';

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
                        backgroundColor: 'rgba(4, 120, 87, 0.14)',
                        borderColor: '#047857',
                        borderRadius: 6,
                        data: data.penjualanMingguan.penjualan,
                        label: 'Penjualan',
                        order: 2,
                        type: 'bar',
                        yAxisID: 'rupiah',
                    },
                    {
                        backgroundColor: '#0284c7',
                        borderColor: '#0284c7',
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
                            color: 'rgba(212, 212, 216, 0.55)',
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
                        backgroundColor: ['#047857', '#0284c7', '#f59e0b'],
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

    if (!form) {
        return;
    }

    const daftarItem = [...form.querySelectorAll('[data-pos-item]')];
    const ringkasan = form.querySelector('[data-pos-ringkasan]');
    const totalItem = form.querySelector('[data-pos-total-item]');
    const subtotalElemen = form.querySelector('[data-pos-subtotal]');
    const totalBayarElemen = form.querySelector('[data-pos-total-bayar]');
    const kembaliElemen = form.querySelector('[data-pos-kembali]');
    const inputDiskon = form.querySelector('[name="diskon"]');
    const inputUangDiterima = form.querySelector('[name="uang_diterima"]');
    const inputCari = form.querySelector('[data-pos-filter-cari]');
    const inputKategori = form.querySelector('[data-pos-filter-kategori]');
    const tombolResetFilter = form.querySelector('[data-pos-filter-reset]');
    const tombolKosongkan = form.querySelector('[data-pos-kosongkan]');
    const tombolSubmit = form.querySelector('[data-pos-submit]');
    const pesanFilterKosong = form.querySelector('[data-pos-filter-empty]');
    const daftarSection = [...form.querySelectorAll('[data-pos-section]')];

    const bacaAngka = (elemen) => Math.max(Number(elemen?.value || 0), 0);

    const render = () => {
        const terpilih = daftarItem
            .map((item) => {
                const inputJumlah = item.querySelector('[data-pos-jumlah]');
                const stok = Math.max(Number(item.dataset.stok || inputJumlah?.max || 0), 0);
                let jumlah = Math.max(parseInt(inputJumlah?.value || 0, 10), 0);

                if (stok > 0) {
                    jumlah = Math.min(jumlah, stok);
                }

                if (inputJumlah && inputJumlah.value !== '' && Number(inputJumlah.value) !== jumlah) {
                    inputJumlah.value = jumlah;
                }

                item.classList.toggle('pos-menu-card-terpilih', jumlah > 0);

                return {
                    harga: Number(item.dataset.harga || 0),
                    inputJumlah,
                    jumlah,
                    nama: item.dataset.nama || 'Menu',
                };
            })
            .filter((item) => item.jumlah > 0);
        const subtotal = terpilih.reduce((total, item) => total + item.harga * item.jumlah, 0);
        const diskon = Math.min(bacaAngka(inputDiskon), subtotal);
        const totalBayar = Math.max(subtotal - diskon, 0);
        const kembali = Math.max(bacaAngka(inputUangDiterima) - totalBayar, 0);

        ringkasan.replaceChildren();

        if (terpilih.length === 0) {
            const kosong = document.createElement('p');
            kosong.className = 'text-sm text-zinc-500';
            kosong.textContent = 'Belum ada menu dipilih.';
            ringkasan.append(kosong);
        } else {
            terpilih.forEach((item) => {
                const baris = document.createElement('div');
                baris.className = 'flex items-center justify-between gap-3 text-sm';

                const nama = document.createElement('span');
                nama.className = 'min-w-0 truncate text-zinc-700';
                nama.textContent = `${item.nama} x${item.jumlah}`;

                const nilai = document.createElement('span');
                nilai.className = 'shrink-0 font-semibold text-zinc-950';
                nilai.textContent = formatRupiah(item.harga * item.jumlah);

                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'shrink-0 text-xs font-semibold text-red-700 hover:text-red-800';
                hapus.textContent = 'Hapus';
                hapus.addEventListener('click', () => {
                    item.inputJumlah.value = 0;
                    render();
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

    const filterMenu = () => {
        const kataKunci = (inputCari?.value || '').trim().toLowerCase();
        const kategori = inputKategori?.value || '';
        let jumlahTampil = 0;

        daftarItem.forEach((item) => {
            const cocokKataKunci = !kataKunci || (item.dataset.nama || '').toLowerCase().includes(kataKunci);
            const cocokKategori = !kategori || item.dataset.kategori === kategori;
            const tampil = cocokKataKunci && cocokKategori;
            item.classList.toggle('hidden', !tampil);
            if (tampil) {
                jumlahTampil += 1;
            }
        });

        daftarSection.forEach((section) => {
            const punyaItemTampil = [...section.querySelectorAll('[data-pos-item]')].some((item) => !item.classList.contains('hidden'));
            section.classList.toggle('hidden', !punyaItemTampil);
        });

        pesanFilterKosong?.classList.toggle('hidden', jumlahTampil > 0);
    };

    daftarItem.forEach((item) => item.querySelector('[data-pos-jumlah]')?.addEventListener('input', render));
    inputDiskon?.addEventListener('input', render);
    inputUangDiterima?.addEventListener('input', render);
    inputCari?.addEventListener('input', filterMenu);
    inputKategori?.addEventListener('change', filterMenu);
    tombolResetFilter?.addEventListener('click', () => {
        if (inputCari) inputCari.value = '';
        if (inputKategori) inputKategori.value = '';
        filterMenu();
    });
    tombolKosongkan?.addEventListener('click', () => {
        daftarItem.forEach((item) => {
            const inputJumlah = item.querySelector('[data-pos-jumlah]');
            if (inputJumlah) {
                inputJumlah.value = 0;
            }
        });
        render();
    });
    form.addEventListener('submit', () => {
        if (tombolSubmit) {
            tombolSubmit.disabled = true;
            tombolSubmit.textContent = 'Menyimpan...';
        }
    });
    filterMenu();
    render();
};

const initModalAdmin = () => {
    const bukaDialog = (dialog) => {
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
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

document.addEventListener('DOMContentLoaded', () => {
    initGrafikDashboard();
    initModalAdmin();
    initFieldUang();
    initRingkasanPos();
    initResepDinamis();
    initBantuanField();
    initPreviewGambar();
});
