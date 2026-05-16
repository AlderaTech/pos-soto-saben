<?php

namespace App\Http\Controllers;

use App\Layanan\LayananAuditAktivitas;
use App\Layanan\LayananTransaksi;
use App\Layanan\PengelolaGambarMenu;
use App\Models\AktivitasAdmin;
use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PengaturanToko;
use App\Models\Pengguna;
use App\Models\ResepMenu;
use App\Models\RincianTransaksi;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengendaliAdmin extends Controller
{
    public function dasbor(): View
    {
        $hariIni = today();
        $awalGrafik = today()->subDays(6);
        $transaksiMingguan = Transaksi::query()
            ->selectRaw('DATE(tanggal_transaksi) as tanggal, SUM(total_bayar) as total_penjualan, COUNT(*) as jumlah_transaksi')
            ->where('status', 'selesai')
            ->whereDate('tanggal_transaksi', '>=', $awalGrafik->toDateString())
            ->groupBy('tanggal')
            ->get()
            ->keyBy('tanggal');
        $grafikPenjualanMingguan = collect(range(0, 6))->map(function (int $index) use ($awalGrafik, $transaksiMingguan): array {
            $tanggal = $awalGrafik->copy()->addDays($index);
            $dataTanggal = $transaksiMingguan->get($tanggal->toDateString());

            return [
                'label' => $tanggal->translatedFormat('d M'),
                'total_penjualan' => (float) ($dataTanggal->total_penjualan ?? 0),
                'jumlah_transaksi' => (int) ($dataTanggal->jumlah_transaksi ?? 0),
            ];
        });
        $dataMetodePembayaran = Transaksi::query()
            ->selectRaw('metode_pembayaran, COUNT(*) as jumlah_transaksi, SUM(total_bayar) as total_penjualan')
            ->where('status', 'selesai')
            ->whereYear('tanggal_transaksi', now()->year)
            ->whereMonth('tanggal_transaksi', now()->month)
            ->groupBy('metode_pembayaran')
            ->get()
            ->keyBy('metode_pembayaran');
        $grafikMetodePembayaran = collect([
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'debit' => 'Debit',
        ])->map(function (string $label, string $metode) use ($dataMetodePembayaran): array {
            $dataMetode = $dataMetodePembayaran->get($metode);

            return [
                'label' => $label,
                'jumlah_transaksi' => (int) ($dataMetode->jumlah_transaksi ?? 0),
                'total_penjualan' => (float) ($dataMetode->total_penjualan ?? 0),
            ];
        })->values();

        return view('admin.dasbor', [
            'penjualanHariIni' => Transaksi::query()->where('status', 'selesai')->whereDate('tanggal_transaksi', $hariIni)->sum('total_bayar'),
            'jumlahTransaksiHariIni' => Transaksi::query()->whereDate('tanggal_transaksi', $hariIni)->count(),
            'menuHabis' => Menu::query()->where('stok_menu', '<=', 0)->orderBy('nama')->limit(5)->get(),
            'bahanAktif' => Bahan::query()->where('status_aktif', true)->orderBy('nama')->limit(5)->get(),
            'transaksiTerbaru' => Transaksi::query()->latest('tanggal_transaksi')->limit(8)->get(),
            'grafikPenjualanMingguan' => $grafikPenjualanMingguan,
            'grafikMetodePembayaran' => $grafikMetodePembayaran,
        ]);
    }

    public function kategoriMenu(): View
    {
        return view('admin.kategori-menu', [
            'daftarKategori' => KategoriMenu::query()->latest('id')->paginate(20),
        ]);
    }

    public function simpanKategoriMenu(Request $request): RedirectResponse
    {
        KategoriMenu::query()->create($request->validate([
            'nama' => ['required', 'string', 'max:255', 'unique:kategori_menu,nama'],
            'deskripsi' => ['nullable', 'string'],
            'status_aktif' => ['nullable', 'boolean'],
        ]) + ['status_aktif' => $request->boolean('status_aktif')]);

        return back()->with('status', 'Kategori menu berhasil disimpan.');
    }

    public function perbaruiKategoriMenu(Request $request, KategoriMenu $kategoriMenu): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('kategori_menu', 'nama')->ignore($kategoriMenu->id)],
            'deskripsi' => ['nullable', 'string'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);
        $data['status_aktif'] = $request->boolean('status_aktif');
        $kategoriMenu->update($data);

        return back()->with('status', 'Kategori menu berhasil diperbarui.');
    }

    public function hapusKategoriMenu(KategoriMenu $kategoriMenu): RedirectResponse
    {
        $kategoriMenu->delete();

        return back()->with('status', 'Kategori menu berhasil dihapus.');
    }

    public function menu(Request $request): View
    {
        $statusMenu = $request->input('status_menu', 'semua');
        $statusBahan = $request->input('status_bahan', 'semua');
        $queryMenu = Menu::query()
            ->with(['kategori', 'resep.bahan'])
            ->withCount('resep')
            ->latest('id');
        $queryBahan = Bahan::query()
            ->withCount('resepMenu')
            ->latest('id');

        if ($request->filled('cari_menu')) {
            $queryMenu->where(function ($query) use ($request): void {
                $query
                    ->where('nama', 'like', '%'.$request->input('cari_menu').'%')
                    ->orWhere('deskripsi', 'like', '%'.$request->input('cari_menu').'%');
            });
        }

        if ($request->filled('kategori')) {
            $queryMenu->where('kategori_menu_id', $request->integer('kategori'));
        }

        if (in_array($statusMenu, ['aktif', 'nonaktif'], true)) {
            $queryMenu->where('status_aktif', $statusMenu === 'aktif');
        }

        if ($request->filled('cari_bahan')) {
            $queryBahan->where(function ($query) use ($request): void {
                $query
                    ->where('nama', 'like', '%'.$request->input('cari_bahan').'%')
                    ->orWhere('satuan', 'like', '%'.$request->input('cari_bahan').'%');
            });
        }

        if (in_array($statusBahan, ['aktif', 'nonaktif'], true)) {
            $queryBahan->where('status_aktif', $statusBahan === 'aktif');
        }

        $queryHitungMenu = clone $queryMenu;
        $queryHitungBahan = clone $queryBahan;

        return view('admin.menu', [
            'daftarMenu' => $queryMenu->paginate(20, ['*'], 'halaman_menu')->withQueryString(),
            'daftarBahan' => $queryBahan->paginate(12, ['*'], 'halaman_bahan')->withQueryString(),
            'daftarBahanAktif' => Bahan::query()->where('status_aktif', true)->orderBy('nama')->get(),
            'daftarKategori' => KategoriMenu::query()->orderBy('nama')->get(),
            'jumlahMenuAktif' => $queryHitungMenu->where('status_aktif', true)->count(),
            'jumlahBahanAktif' => $queryHitungBahan->where('status_aktif', true)->count(),
            'filter' => [
                'cari_menu' => $request->input('cari_menu', ''),
                'kategori' => $request->input('kategori', ''),
                'status_menu' => $statusMenu,
                'cari_bahan' => $request->input('cari_bahan', ''),
                'status_bahan' => $statusBahan,
            ],
        ]);
    }

    public function simpanMenu(Request $request, PengelolaGambarMenu $pengelolaGambarMenu, LayananAuditAktivitas $audit): RedirectResponse
    {
        $data = $this->validasiMenu($request);
        $dataResep = $request->validate([
            'resep' => ['nullable', 'array'],
            'resep.*.bahan_id' => ['nullable', 'integer', 'exists:bahan,id', 'distinct', 'required_with:resep.*.jumlah_bahan'],
            'resep.*.jumlah_bahan' => ['nullable', 'numeric', 'min:0.001', 'required_with:resep.*.bahan_id'],
        ]);
        if ($request->hasFile('gambar_menu')) {
            $data['gambar_menu'] = $pengelolaGambarMenu->simpanDariUpload($request->file('gambar_menu'), $data['nama']);
        }
        $daftarResep = collect($dataResep['resep'] ?? [])
            ->filter(fn (array $resep): bool => ! empty($resep['bahan_id']) && ! empty($resep['jumlah_bahan']))
            ->values();

        $menu = DB::transaction(function () use ($data, $daftarResep): Menu {
            $menu = Menu::query()->create($data);

            foreach ($daftarResep as $resep) {
                ResepMenu::query()->create([
                    'menu_id' => $menu->id,
                    'bahan_id' => $resep['bahan_id'],
                    'jumlah_bahan' => $resep['jumlah_bahan'],
                ]);
            }

            return $menu;
        });
        $audit->catat($request->user(), 'menu.dibuat', "Membuat menu {$menu->nama}.", $menu, [
            'jumlah_resep' => $daftarResep->count(),
            'gambar_menu' => ! empty($data['gambar_menu']),
        ]);

        return back()->with('status', 'Menu berhasil disimpan.');
    }

    public function perbaruiMenu(Request $request, Menu $menu, PengelolaGambarMenu $pengelolaGambarMenu, LayananAuditAktivitas $audit): RedirectResponse
    {
        $hargaLama = $menu->harga_jual;
        $data = $this->validasiMenu($request);
        if ($request->hasFile('gambar_menu')) {
            $data['gambar_menu'] = $pengelolaGambarMenu->simpanDariUpload($request->file('gambar_menu'), $data['nama'], $menu->gambar_menu);
        }

        $menu->update($data);
        $audit->catat($request->user(), 'menu.diperbarui', "Memperbarui menu {$menu->nama}.", $menu, [
            'harga_lama' => $hargaLama,
            'harga_baru' => $menu->harga_jual,
            'gambar_diganti' => $request->hasFile('gambar_menu'),
        ]);

        return back()->with('status', 'Menu berhasil diperbarui.');
    }

    public function hapusMenu(Request $request, Menu $menu, PengelolaGambarMenu $pengelolaGambarMenu, LayananAuditAktivitas $audit): RedirectResponse
    {
        $namaMenu = $menu->nama;
        $audit->catat($request->user(), 'menu.dihapus', "Menghapus menu {$namaMenu}.", $menu);
        $pengelolaGambarMenu->hapus($menu->gambar_menu);
        $menu->delete();

        return back()->with('status', 'Menu berhasil dihapus.');
    }

    public function simpanBahan(Request $request): RedirectResponse
    {
        Bahan::query()->create($this->validasiBahan($request));

        return back()->with('status', 'Bahan berhasil disimpan.');
    }

    public function perbaruiBahan(Request $request, Bahan $bahan): RedirectResponse
    {
        $bahan->update($this->validasiBahan($request, $bahan));

        return back()->with('status', 'Bahan berhasil diperbarui.');
    }

    public function hapusBahan(Bahan $bahan): RedirectResponse
    {
        $bahan->delete();

        return back()->with('status', 'Bahan berhasil dihapus.');
    }

    public function simpanResepMenu(Request $request, LayananAuditAktivitas $audit): RedirectResponse
    {
        $data = $request->validate([
            'menu_id' => ['required', 'exists:menu,id'],
            'bahan_id' => ['required', 'exists:bahan,id'],
            'jumlah_bahan' => ['required', 'numeric', 'min:0.001'],
        ]);

        $resep = ResepMenu::query()->updateOrCreate([
            'menu_id' => $data['menu_id'],
            'bahan_id' => $data['bahan_id'],
        ], [
            'jumlah_bahan' => $data['jumlah_bahan'],
        ]);
        $audit->catat($request->user(), 'resep.diperbarui', 'Memperbarui resep menu.', $resep, [
            'menu_id' => $data['menu_id'],
            'bahan_id' => $data['bahan_id'],
            'jumlah_bahan' => $data['jumlah_bahan'],
        ]);

        return back()->with('status', 'Resep menu berhasil disimpan.');
    }

    public function hapusResepMenu(Request $request, ResepMenu $resepMenu, LayananAuditAktivitas $audit): RedirectResponse
    {
        $audit->catat($request->user(), 'resep.dihapus', 'Menghapus bahan dari resep menu.', $resepMenu, [
            'menu_id' => $resepMenu->menu_id,
            'bahan_id' => $resepMenu->bahan_id,
        ]);
        $resepMenu->delete();

        return back()->with('status', 'Resep menu berhasil dihapus.');
    }

    public function pengguna(): View
    {
        return view('admin.pengguna', [
            'daftarPengguna' => Pengguna::query()->latest('id')->paginate(20),
        ]);
    }

    public function simpanPengguna(Request $request, LayananAuditAktivitas $audit): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:6'],
            'peran' => ['required', Rule::in(['pemilik', 'admin', 'kasir'])],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $pengguna = Pengguna::query()->create([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'kata_sandi' => Hash::make($data['password']),
            'peran' => $data['peran'],
            'status_aktif' => $request->boolean('status_aktif'),
        ]);
        $audit->catat($request->user(), 'pengguna.dibuat', "Membuat pengguna {$pengguna->nama}.", $pengguna, [
            'peran' => $pengguna->peran,
        ]);

        return back()->with('status', 'Pengguna berhasil disimpan.');
    }

    public function perbaruiPengguna(Request $request, Pengguna $pengguna, LayananAuditAktivitas $audit): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('pengguna', 'email')->ignore($pengguna->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'peran' => ['required', Rule::in(['pemilik', 'admin', 'kasir'])],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $pengguna->fill([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'peran' => $data['peran'],
            'status_aktif' => $request->boolean('status_aktif'),
        ]);

        if (! empty($data['password'])) {
            $pengguna->kata_sandi = Hash::make($data['password']);
        }

        $pengguna->save();
        $audit->catat($request->user(), 'pengguna.diperbarui', "Memperbarui pengguna {$pengguna->nama}.", $pengguna, [
            'peran' => $pengguna->peran,
            'status_aktif' => $pengguna->status_aktif,
            'kata_sandi_diubah' => ! empty($data['password']),
        ]);

        return back()->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function pos(): View
    {
        $daftarMenu = Menu::query()
            ->with('kategori')
            ->where('menu.status_aktif', true)
            ->leftJoin('kategori_menu', 'kategori_menu.id', '=', 'menu.kategori_menu_id')
            ->orderByRaw('kategori_menu.nama IS NULL')
            ->orderBy('kategori_menu.nama')
            ->orderBy('menu.nama')
            ->select('menu.*')
            ->get();

        return view('admin.pos', [
            'daftarMenu' => $daftarMenu,
            'menuPerKategori' => $daftarMenu->groupBy(fn (Menu $menu): string => $menu->kategori->nama ?? 'Tanpa Kategori'),
        ]);
    }

    public function simpanTransaksi(Request $request, LayananTransaksi $layananTransaksi): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'array'],
            'uang_diterima' => ['required', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'qris', 'debit'])],
            'catatan' => ['nullable', 'string'],
        ]);

        $rincian = collect($data['jumlah'])
            ->map(fn ($jumlah, $menuId) => ['menu_id' => (int) $menuId, 'jumlah' => (int) $jumlah])
            ->values()
            ->all();

        $transaksi = $layananTransaksi->buat(
            $rincian,
            (float) $data['uang_diterima'],
            $data['metode_pembayaran'],
            (float) ($data['diskon'] ?? 0),
            $request->user(),
            $data['catatan'] ?? null,
        );

        return redirect()->route('transaksi.detail', $transaksi)->with('status', 'Transaksi berhasil disimpan.');
    }

    public function transaksi(Request $request): View
    {
        $query = $this->queryTransaksiTersaring($request)->with('pengguna');

        return view('admin.transaksi', [
            'daftarTransaksi' => $query->latest('tanggal_transaksi')->paginate(25)->withQueryString(),
            'daftarKasir' => Pengguna::query()->whereIn('peran', ['pemilik', 'admin', 'kasir'])->orderBy('nama')->get(),
            'filter' => $this->filterTransaksi($request),
        ]);
    }

    public function detailTransaksi(Transaksi $transaksi): View
    {
        return view('admin.detail-transaksi', [
            'transaksi' => $transaksi->load('rincian', 'pemakaianBahan'),
            'pengaturanToko' => PengaturanToko::query()->first(),
        ]);
    }

    public function batalkanTransaksi(Request $request, Transaksi $transaksi, LayananTransaksi $layananTransaksi, LayananAuditAktivitas $audit): RedirectResponse
    {
        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $transaksi = $layananTransaksi->batalkan($transaksi, $request->user(), $data['alasan_pembatalan']);
        $audit->catat($request->user(), 'transaksi.dibatalkan', "Membatalkan transaksi {$transaksi->kode_transaksi}.", $transaksi, [
            'alasan_pembatalan' => $data['alasan_pembatalan'],
        ]);

        return back()->with('status', 'Transaksi berhasil dibatalkan dan stok dikembalikan.');
    }

    public function laporanHarian(Request $request): View
    {
        $tanggal = $request->date('tanggal')?->toDateString() ?? today()->toDateString();

        $daftarTransaksi = $this->queryTransaksiTersaring($request)
            ->whereDate('tanggal_transaksi', $tanggal)
            ->latest('tanggal_transaksi')
            ->get();

        return view('admin.laporan', [
            'judul' => 'Laporan Harian',
            'mode' => 'harian',
            'tanggal' => $tanggal,
            'daftarTransaksi' => $daftarTransaksi,
            'daftarKasir' => Pengguna::query()->whereIn('peran', ['pemilik', 'admin', 'kasir'])->orderBy('nama')->get(),
            'filter' => $this->filterTransaksi($request),
            'ringkasan' => $this->ringkasanTransaksi($daftarTransaksi),
            'penjualanPerMenu' => $this->penjualanPerMenu($daftarTransaksi),
        ]);
    }

    public function laporanBulanan(Request $request): View
    {
        $bulan = $request->input('bulan', now()->format('Y-m'));
        [$tahun, $nomorBulan] = explode('-', $bulan);

        $daftarTransaksi = $this->queryTransaksiTersaring($request)
            ->whereYear('tanggal_transaksi', (int) $tahun)
            ->whereMonth('tanggal_transaksi', (int) $nomorBulan)
            ->latest('tanggal_transaksi')
            ->get();

        return view('admin.laporan', [
            'judul' => 'Laporan Bulanan',
            'mode' => 'bulanan',
            'bulan' => $bulan,
            'daftarTransaksi' => $daftarTransaksi,
            'daftarKasir' => Pengguna::query()->whereIn('peran', ['pemilik', 'admin', 'kasir'])->orderBy('nama')->get(),
            'filter' => $this->filterTransaksi($request),
            'ringkasan' => $this->ringkasanTransaksi($daftarTransaksi),
            'penjualanPerMenu' => $this->penjualanPerMenu($daftarTransaksi),
        ]);
    }

    public function exportLaporan(Request $request): Response
    {
        $query = $this->queryTransaksiTersaring($request)->latest('tanggal_transaksi');
        $namaFile = 'laporan-transaksi.csv';

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_transaksi', $request->input('tanggal'));
            $namaFile = 'laporan-harian-'.$request->input('tanggal').'.csv';
        }

        if ($request->filled('bulan')) {
            [$tahun, $bulan] = explode('-', $request->input('bulan'));
            $query->whereYear('tanggal_transaksi', (int) $tahun)->whereMonth('tanggal_transaksi', (int) $bulan);
            $namaFile = 'laporan-bulanan-'.$request->input('bulan').'.csv';
        }

        $isi = "Kode,Tanggal,Kasir,Metode,Subtotal,Diskon,Total,Status,Alasan Pembatalan\n";
        foreach ($query->get() as $transaksi) {
            $isi .= implode(',', [
                $transaksi->kode_transaksi,
                $transaksi->tanggal_transaksi->format('Y-m-d H:i:s'),
                '"'.str_replace('"', '""', $transaksi->nama_kasir).'"',
                $transaksi->metode_pembayaran,
                $transaksi->subtotal,
                $transaksi->diskon,
                $transaksi->total_bayar,
                $transaksi->status,
                '"'.str_replace('"', '""', (string) $transaksi->alasan_pembatalan).'"',
            ])."\n";
        }

        return response($isi, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$namaFile}\"",
        ]);
    }

    public function pengaturan(): View
    {
        return view('admin.pengaturan', [
            'pengaturanToko' => PengaturanToko::query()->firstOrCreate(['nama_toko' => 'Soto Saben']),
        ]);
    }

    public function simpanPengaturan(Request $request, LayananAuditAktivitas $audit): RedirectResponse
    {
        $data = $request->validate([
            'nama_toko' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'nomor_telepon' => ['nullable', 'string', 'max:50'],
            'teks_struk' => ['nullable', 'string', 'max:255'],
        ]);

        $pengaturan = PengaturanToko::query()->first();
        if ($pengaturan) {
            $pengaturan->update($data);
        } else {
            $pengaturan = PengaturanToko::query()->create($data);
        }
        $audit->catat($request->user(), 'pengaturan.diperbarui', 'Memperbarui pengaturan toko.', $pengaturan);

        return back()->with('status', 'Pengaturan toko berhasil disimpan.');
    }

    public function aktivitas(): View
    {
        return view('admin.aktivitas', [
            'daftarAktivitas' => AktivitasAdmin::query()->with('pengguna')->latest('dibuat_pada')->paginate(30),
        ]);
    }

    private function queryTransaksiTersaring(Request $request)
    {
        $query = Transaksi::query();
        $filter = $this->filterTransaksi($request);

        if ($filter['cari'] !== '') {
            $query->where(function ($query) use ($filter): void {
                $query
                    ->where('kode_transaksi', 'like', '%'.$filter['cari'].'%')
                    ->orWhere('nama_kasir', 'like', '%'.$filter['cari'].'%')
                    ->orWhere('catatan', 'like', '%'.$filter['cari'].'%');
            });
        }

        if (in_array($filter['status'], ['selesai', 'dibatalkan'], true)) {
            $query->where('status', $filter['status']);
        }

        if (in_array($filter['metode_pembayaran'], ['tunai', 'qris', 'debit'], true)) {
            $query->where('metode_pembayaran', $filter['metode_pembayaran']);
        }

        if ($filter['kasir'] !== '') {
            $query->where('pengguna_id', (int) $filter['kasir']);
        }

        if ($filter['tanggal_dari'] !== '') {
            $query->whereDate('tanggal_transaksi', '>=', $filter['tanggal_dari']);
        }

        if ($filter['tanggal_sampai'] !== '') {
            $query->whereDate('tanggal_transaksi', '<=', $filter['tanggal_sampai']);
        }

        return $query;
    }

    /**
     * @return array{cari:string,status:string,metode_pembayaran:string,kasir:string,tanggal_dari:string,tanggal_sampai:string}
     */
    private function filterTransaksi(Request $request): array
    {
        return [
            'cari' => $request->input('cari', ''),
            'status' => $request->input('status', 'semua'),
            'metode_pembayaran' => $request->input('metode_pembayaran', 'semua'),
            'kasir' => $request->input('kasir', ''),
            'tanggal_dari' => $request->input('tanggal_dari', ''),
            'tanggal_sampai' => $request->input('tanggal_sampai', ''),
        ];
    }

    /**
     * @param  Collection<int, Transaksi>  $daftarTransaksi
     * @return array{jumlah_transaksi:int,jumlah_selesai:int,jumlah_dibatalkan:int,total_bruto:float,total_diskon:float,total_bersih:float}
     */
    private function ringkasanTransaksi(Collection $daftarTransaksi): array
    {
        $transaksiSelesai = $daftarTransaksi->where('status', 'selesai');

        return [
            'jumlah_transaksi' => $daftarTransaksi->count(),
            'jumlah_selesai' => $transaksiSelesai->count(),
            'jumlah_dibatalkan' => $daftarTransaksi->where('status', 'dibatalkan')->count(),
            'total_bruto' => (float) $transaksiSelesai->sum('subtotal'),
            'total_diskon' => (float) $transaksiSelesai->sum('diskon'),
            'total_bersih' => (float) $transaksiSelesai->sum('total_bayar'),
        ];
    }

    /**
     * @param  Collection<int, Transaksi>  $daftarTransaksi
     */
    private function penjualanPerMenu(Collection $daftarTransaksi): Collection
    {
        $ids = $daftarTransaksi->where('status', 'selesai')->pluck('id');

        if ($ids->isEmpty()) {
            return collect();
        }

        return RincianTransaksi::query()
            ->selectRaw('nama_menu, SUM(jumlah) as jumlah_terjual, SUM(subtotal) as total_penjualan')
            ->whereIn('transaksi_id', $ids)
            ->groupBy('nama_menu')
            ->orderByDesc('jumlah_terjual')
            ->limit(10)
            ->get();
    }

    private function validasiMenu(Request $request): array
    {
        $data = $request->validate([
            'kategori_menu_id' => ['nullable', 'exists:kategori_menu,id'],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'gambar_menu' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_menu' => ['required', 'integer', 'min:0'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);
        unset($data['gambar_menu']);
        $data['status_aktif'] = $request->boolean('status_aktif');

        return $data;
    }

    private function validasiBahan(Request $request, ?Bahan $bahan = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('bahan', 'nama')->ignore($bahan?->id)],
            'satuan' => ['required', 'string', 'max:30'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);
        $data['status_aktif'] = $request->boolean('status_aktif');

        return $data;
    }
}
