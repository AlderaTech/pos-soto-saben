<?php

namespace App\Http\Controllers;

use App\Services\AuditAktivitasService;
use App\Services\KonflikPembayaranQrisKasir;
use App\Services\TransaksiService;
use App\Services\PembayaranDuitkuService;
use App\Services\GambarMenuService;
use App\Models\AktivitasAdmin;
use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PengaturanToko;
use App\Models\Pengguna;
use App\Models\PembayaranDuitkuIdempotensi;
use App\Models\PembayaranDuitku;
use App\Models\ResepMenu;
use App\Models\RincianPesananOnline;
use App\Models\RincianTransaksi;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dasbor(): View
    {
        $awalGrafik = today()->subDays(6)->startOfDay();
        $akhirGrafik = today()->addDay()->startOfDay();
        $transaksiMingguan = Transaksi::query()
            ->selectRaw('DATE(tanggal_transaksi) as tanggal, SUM(total_bayar) as total_penjualan, COUNT(*) as jumlah_transaksi')
            ->where('status', 'selesai')
            ->where('tanggal_transaksi', '>=', $awalGrafik)
            ->where('tanggal_transaksi', '<', $akhirGrafik)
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
        $awalBulan = now()->startOfMonth();
        $awalBulanBerikutnya = $awalBulan->copy()->addMonth();
        $dataMetodePembayaran = Transaksi::query()
            ->selectRaw('metode_pembayaran, COUNT(*) as jumlah_transaksi, SUM(total_bayar) as total_penjualan')
            ->where('status', 'selesai')
            ->where('tanggal_transaksi', '>=', $awalBulan)
            ->where('tanggal_transaksi', '<', $awalBulanBerikutnya)
            ->groupBy('metode_pembayaran')
            ->get()
            ->keyBy('metode_pembayaran');
        $grafikMetodePembayaran = collect([
            ['label' => 'Tunai', 'metode' => ['tunai']],
            ['label' => 'Pembayaran Digital', 'metode' => ['qris', 'duitku', 'debit']],
        ])->map(function (array $kelompok) use ($dataMetodePembayaran): array {
            $baris = collect($kelompok['metode'])
                ->map(fn (string $metode) => $dataMetodePembayaran->get($metode))
                ->filter();

            return [
                'label' => $kelompok['label'],
                'jumlah_transaksi' => (int) $baris->sum('jumlah_transaksi'),
                'total_penjualan' => (float) $baris->sum('total_penjualan'),
            ];
        });

        return view('admin.dasbor', [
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
            'daftarMenu' => $queryMenu->paginate(9, ['*'], 'halaman_menu')->withQueryString(),
            'daftarBahan' => $queryBahan->paginate(12, ['*'], 'halaman_bahan')->withQueryString(),
            'daftarBahanAktif' => collect(),
            'bahanApiUrl' => route('menu.bahan.opsi'),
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

    public function simpanMenu(Request $request, GambarMenuService $pengelolaGambarMenu, AuditAktivitasService $audit): RedirectResponse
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

    public function perbaruiMenu(Request $request, Menu $menu, GambarMenuService $pengelolaGambarMenu, AuditAktivitasService $audit): RedirectResponse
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

    public function hapusMenu(Request $request, Menu $menu, GambarMenuService $pengelolaGambarMenu, AuditAktivitasService $audit): RedirectResponse
    {
        $memilikiReservasi = RincianPesananOnline::query()
            ->where('menu_id', $menu->id)
            ->whereHas('pesanan', fn (Builder $pesanan) => $pesanan->where('status', 'diterima'))
            ->exists();

        if ($memilikiReservasi) {
            return back()->withErrors([
                'menu' => 'Menu tidak dapat dihapus selama masih ada pesanan online yang diterima dan belum dibayar.',
            ]);
        }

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

    public function simpanResepMenu(Request $request, AuditAktivitasService $audit): RedirectResponse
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

    public function hapusResepMenu(Request $request, ResepMenu $resepMenu, AuditAktivitasService $audit): RedirectResponse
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

    public function simpanPengguna(Request $request, AuditAktivitasService $audit): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:50', 'unique:pengguna,email'],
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

    public function perbaruiPengguna(Request $request, Pengguna $pengguna, AuditAktivitasService $audit): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:50', Rule::unique('pengguna', 'email')->ignore($pengguna->id)],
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

    public function pos(Request $request, PembayaranDuitkuService $layananPembayaranDuitku): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:120'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_menu,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
            'pembayaran' => ['nullable', 'integer', 'min:1'],
            'transaksi_terakhir' => ['nullable', 'integer', 'min:1'],
        ]);
        $menuFilter = [
            'cari' => $filter['cari'] ?? old('filter_cari', ''),
            'kategori_id' => $filter['kategori_id'] ?? old('filter_kategori', ''),
        ];
        $perPage = (int) ($filter['per_page'] ?? 24);
        $page = (int) ($filter['page'] ?? 1);
        $filterQuery = array_merge($menuFilter, ['per_page' => $perPage, 'page' => $page]);
        $daftarMenuHalaman = $this->queryMenuPos($filterQuery)
            ->simplePaginate($perPage, ['*'], 'page', $page);
        $daftarMenu = collect($daftarMenuHalaman->items());
        $jumlahDipilih = collect(old('jumlah', []))
            ->map(fn ($jumlah): int => (int) $jumlah)
            ->filter(fn (int $jumlah): bool => $jumlah > 0)
            ->all();
        $idMenuDipilih = array_map('intval', array_keys($jumlahDipilih));
        $menuDipilih = $idMenuDipilih === []
            ? collect()
            : Menu::query()->with('kategori:id,nama')->whereIn('id', $idMenuDipilih)->get()->keyBy('id');
        $daftarKategori = KategoriMenu::query()
            ->where('status_aktif', true)
            ->whereHas('menu', fn ($menu) => $menu->where('status_aktif', true))
            ->orderBy('nama')
            ->get(['id', 'nama']);
        $pembayaranKasir = null;
        $idPembayaranPos = $filter['pembayaran'] ?? PembayaranDuitku::query()
            ->where('jenis', 'transaksi')
            ->where('status', 'pending')
            ->whereHas('transaksi', fn (Builder $transaksi) => $transaksi->where('pengguna_id', $request->user()->id))
            ->latest('id')
            ->value('id');
        if ($idPembayaranPos) {
            $queryPembayaran = PembayaranDuitku::query()
                ->with('transaksi.rincian')
                ->whereKey($idPembayaranPos);
            if ($request->user()->adalahKasir()) {
                $queryPembayaran->whereHas('transaksi', fn (Builder $transaksi) => $transaksi->where('pengguna_id', $request->user()->id));
            }
            $recordPembayaran = $layananPembayaranDuitku->status($queryPembayaran->firstOrFail());
            $pembayaranKasir = (object) [
                'id' => $recordPembayaran->id,
                'status' => $recordPembayaran->status === 'paid' ? 'success' : $recordPembayaran->status,
                'metode' => $recordPembayaran->metode,
                'idempotency_key' => $this->kunciPercobaanPosPembayaran($request, $recordPembayaran->id, $request->user()),
                'status_url' => route('pos.pembayaran.status', ['pembayaran' => $recordPembayaran->id]),
                'kode_transaksi' => $recordPembayaran->transaksi?->kode_transaksi ?? '—',
                'total' => (float) $recordPembayaran->amount,
                'payment_url' => $recordPembayaran->payment_url,
                'expires_at' => $recordPembayaran->expires_at,
            ];
        }

        $pembayaranPosMenunggu = PembayaranDuitku::query()
            ->with('transaksi:id,kode_transaksi,pengguna_id')
            ->where('jenis', 'transaksi')
            ->where('status', 'pending')
            ->whereHas('transaksi', fn (Builder $transaksi) => $transaksi->where('pengguna_id', $request->user()->id))
            ->orderByDesc('id')
            ->get();
        $pembayaranPosTerminal = PembayaranDuitku::query()
            ->where('jenis', 'transaksi')
            ->whereIn('status', ['paid', 'failed', 'expired'])
            ->whereHas('transaksi', fn (Builder $transaksi) => $transaksi->where('pengguna_id', $request->user()->id))
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'status', 'idempotency_key']);
        $pembayaranPosUntukRekonsiliasi = $pembayaranPosMenunggu
            ->concat($pembayaranPosTerminal)
            ->unique('id')
            ->values();
        $kunciPembayaranPos = PembayaranDuitkuIdempotensi::query()
            ->where('kasir_id', $request->user()->id)
            ->whereIn('pembayaran_duitku_id', $pembayaranPosUntukRekonsiliasi->modelKeys())
            ->get(['pembayaran_duitku_id', 'idempotency_key'])
            ->groupBy('pembayaran_duitku_id');
        $pembayaranPosUntukRekonsiliasi = $pembayaranPosUntukRekonsiliasi->map(fn (PembayaranDuitku $record) => (object) [
            'id' => $record->id,
            'status' => $record->status,
            'idempotency_keys' => collect([$record->idempotency_key])
                ->merge($kunciPembayaranPos->get($record->id, collect())->pluck('idempotency_key'))
                ->filter()
                ->unique()
                ->values(),
        ]);
        $pembayaranPosMenunggu = $pembayaranPosMenunggu->map(fn (PembayaranDuitku $record) => (object) [
            'id' => $record->id,
            'kode_transaksi' => $record->transaksi?->kode_transaksi ?? '—',
            'total' => (float) $record->amount,
            'payment_url' => $record->payment_url,
            'expires_at' => $record->expires_at,
            'status_url' => route('pos', ['pembayaran' => $record->id]),
        ]);

        $idTransaksiTerbaru = $filter['transaksi_terakhir'] ?? session('pos_transaksi_id');
        $transaksiTerbaru = null;
        if ($idTransaksiTerbaru) {
            $queryTransaksiTerbaru = Transaksi::query()
                ->with('rincian')
                ->whereKey((int) $idTransaksiTerbaru);
            if ($request->user()->adalahKasir()) {
                $queryTransaksiTerbaru->where('pengguna_id', $request->user()->id);
            }
            $transaksiTerbaru = $queryTransaksiTerbaru->first();
        }
        $kunciPercobaanTunaiTerakhir = Transaksi::query()
            ->where('pengguna_id', $request->user()->id)
            ->where('metode_pembayaran', 'tunai')
            ->whereNotNull('idempotency_key')
            ->latest('id')
            ->value('idempotency_key');

        return view('admin.pos', [
            'daftarMenu' => $daftarMenu,
            'menuPerKategori' => $daftarMenu->groupBy(fn (Menu $menu): string => $menu->kategori->nama ?? 'Tanpa Kategori'),
            'daftarKategori' => $daftarKategori,
            'menuDipilih' => $menuDipilih,
            'jumlahDipilih' => $jumlahDipilih,
            'menuHasMore' => $daftarMenuHalaman->hasMorePages(),
            'menuApiUrl' => route('pos.menu'),
            'menuFilter' => $menuFilter,
            'pembayaran' => $pembayaranKasir,
            'pembayaranPosMenunggu' => $pembayaranPosMenunggu,
            'pembayaranPosUntukRekonsiliasi' => $pembayaranPosUntukRekonsiliasi,
            'transaksiTerbaru' => $transaksiTerbaru,
            'kunciPercobaanTunaiTerakhir' => $kunciPercobaanTunaiTerakhir,
            'idempotencyKey' => bin2hex(random_bytes(16)),
        ]);
    }

    private function kunciPercobaanPosPembayaran(Request $request, int $pembayaranId, Pengguna $kasir): ?string
    {
        $kunciDiminta = (string) $request->query('percobaan', '');
        if ($kunciDiminta !== '' && preg_match('/\A[a-f0-9]{32}\z/', $kunciDiminta)) {
            $aliasCocok = PembayaranDuitkuIdempotensi::query()
                ->where('kasir_id', $kasir->id)
                ->where('pembayaran_duitku_id', $pembayaranId)
                ->where('idempotency_key', $kunciDiminta)
                ->exists();
            if ($aliasCocok) {
                return $kunciDiminta;
            }
        }

        return \App\Models\PembayaranDuitku::query()
            ->whereKey($pembayaranId)
            ->value('idempotency_key');
    }

    public function menuPos(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:120'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_menu,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);
        $perPage = (int) ($filter['per_page'] ?? 24);
        $page = (int) ($filter['page'] ?? 1);
        $menus = $this->queryMenuPos($filter)
            ->simplePaginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $menus->items(),
            'meta' => [
                'current_page' => $menus->currentPage(),
                'per_page' => $menus->perPage(),
                'has_more' => $menus->hasMorePages(),
            ],
        ]);
    }

    public function opsiBahan(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
            'ids' => ['sometimes', 'array', 'max:50'],
            'ids.*' => ['integer', 'min:1'],
        ]);
        $query = Bahan::query();
        $idsTerpilih = $filter['ids'] ?? [];

        $query->where('status_aktif', true);
        if (($filter['cari'] ?? '') !== '') {
            $query->where(function (Builder $query) use ($filter): void {
                $query
                    ->where('nama', 'like', '%'.$filter['cari'].'%')
                    ->orWhere('satuan', 'like', '%'.$filter['cari'].'%');
            });
        }

        $bahan = $query
            ->orderBy('nama')
            ->orderBy('id')
            ->simplePaginate((int) ($filter['per_page'] ?? 30), ['id', 'nama', 'satuan', 'status_aktif'], 'page', (int) ($filter['page'] ?? 1));
        $barisBahan = collect($bahan->items());
        if ($idsTerpilih !== []) {
            $idSudahAda = $barisBahan->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $barisTambahan = Bahan::query()
                ->whereIn('id', $idsTerpilih)
                ->whereNotIn('id', $idSudahAda)
                ->orderBy('nama')
                ->orderBy('id')
                ->get(['id', 'nama', 'satuan', 'status_aktif']);
            $barisBahan = $barisBahan->concat($barisTambahan)->values();
        }

        return response()->json([
            'data' => $barisBahan,
            'meta' => [
                'current_page' => $bahan->currentPage(),
                'per_page' => $bahan->perPage(),
                'has_more' => $bahan->hasMorePages(),
            ],
        ]);
    }

    public function simpanTransaksi(
        Request $request,
        TransaksiService $layananTransaksi,
        PembayaranDuitkuService $layananPembayaranDuitku,
    ): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'array'],
            'uang_diterima' => ['required', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'duitku'])],
            'catatan' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
        ]);

        $rincian = collect($data['jumlah'])
            ->map(fn ($jumlah, $menuId) => ['menu_id' => (int) $menuId, 'jumlah' => (int) $jumlah])
            ->values()
            ->all();

        if ($data['metode_pembayaran'] === 'duitku') {
            if ((float) $data['uang_diterima'] !== 0.0) {
                return back()->withErrors(['uang_diterima' => 'Untuk pembayaran digital, nominal diterima harus nol; nilai transaksi dihitung dari keranjang.'])->withInput();
            }

            try {
                $pembayaran = $layananPembayaranDuitku->buatPopKasir(
                    $rincian,
                    (float) ($data['diskon'] ?? 0),
                    $request->user(),
                    $data['idempotency_key'],
                    $data['catatan'] ?? null,
                );
            } catch (KonflikPembayaranQrisKasir $exception) {
                return redirect()
                    ->route('pos', ['pembayaran' => $exception->paymentId])
                    ->withErrors(['pembayaran' => $exception->getMessage()])
                    ->withInput();
            }

            if ($pembayaran->status === 'pending' && filled($pembayaran->payment_url)) {
                return redirect()->away($pembayaran->payment_url);
            }

            return redirect()
                ->route('pos', ['pembayaran' => $pembayaran->id, 'percobaan' => $data['idempotency_key']])
                ->with('status', $pembayaran->status === 'pending'
                    ? 'Halaman pembayaran Duitku sedang disiapkan. Periksa status sebelum mencoba kembali.'
                    : 'Status pembayaran sudah berubah. Periksa ringkasan transaksi.');
        }

        try {
            $transaksi = $layananTransaksi->buat(
                $rincian,
                (float) $data['uang_diterima'],
                $data['metode_pembayaran'],
                (float) ($data['diskon'] ?? 0),
                $request->user(),
                $data['idempotency_key'],
                $data['catatan'] ?? null,
                true,
            );
        } catch (KonflikPembayaranQrisKasir $exception) {
            return redirect()
                ->route('pos', ['pembayaran' => $exception->paymentId])
                ->withErrors(['pembayaran' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('pos', ['transaksi_terakhir' => $transaksi->id])
            ->with('status', 'Pembayaran tunai berhasil. Form POS siap untuk transaksi berikutnya.')
            ->with('pos_attempt_clear_key', $data['idempotency_key']);
    }

    public function transaksi(Request $request): View
    {
        $query = $this->queryTransaksiTersaring($request)->with('pengguna');

        return view('admin.transaksi', [
            'daftarTransaksi' => $query->latest('tanggal_transaksi')->orderByDesc('id')->paginate(25)->withQueryString(),
            'daftarKasir' => $this->daftarKasirTransaksi(),
            'filter' => $this->filterTransaksi($request),
        ]);
    }

    public function detailTransaksi(Transaksi $transaksi): View
    {
        return view('admin.detail-transaksi', [
            'transaksi' => $transaksi->load('rincian', 'pemakaianBahan', 'pembayaranDuitku', 'pesananOnline.pembayaranDuitku'),
            'pengaturanToko' => PengaturanToko::query()->first(),
        ]);
    }

    public function batalkanTransaksi(
        Request $request,
        Transaksi $transaksi,
        TransaksiService $layananTransaksi,
        AuditAktivitasService $audit,
        PembayaranDuitkuService $layananPembayaranDuitku,
    ): RedirectResponse
    {
        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $this->batalkanTransaksiDenganAlasan($request, $transaksi, $data['alasan_pembatalan'], $layananTransaksi, $layananPembayaranDuitku, $audit);

        return back()->with('status', 'Transaksi berhasil dibatalkan dan stok dikembalikan.');
    }

    public function batalkanTransaksiPos(
        Request $request,
        Transaksi $transaksi,
        TransaksiService $layananTransaksi,
        AuditAktivitasService $audit,
        PembayaranDuitkuService $layananPembayaranDuitku,
    ): RedirectResponse {
        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $this->batalkanTransaksiDenganAlasan($request, $transaksi, $data['alasan_pembatalan'], $layananTransaksi, $layananPembayaranDuitku, $audit);

        return redirect()->route('pos', ['transaksi_terakhir' => $transaksi->id])
            ->with('status', 'Transaksi berhasil dibatalkan dan stok dikembalikan.');
    }

    public function batalkanPembayaranPos(
        Request $request,
        int $pembayaran,
        TransaksiService $layananTransaksi,
        PembayaranDuitkuService $layananPembayaranDuitku,
        AuditAktivitasService $audit,
    ): RedirectResponse {
        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $pengguna = $request->user();
        $record = PembayaranDuitku::query()->with('transaksi')->findOrFail($pembayaran);
        abort_unless($record->transaksi && in_array($record->metode, ['qris', 'pop'], true), 404);
        if ($pengguna->adalahKasir() && (int) $record->transaksi->pengguna_id !== (int) $pengguna->id) {
            abort(403);
        }

        $statusSebelum = $record->status;
        $record = $layananPembayaranDuitku->status($record, true, true, true, $pengguna, $data['alasan_pembatalan']);
        $transaksi = $record->transaksi;

        if ($record->status === 'pending') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'pembayaran' => 'Pembayaran masih aktif dan masih dapat dibayar. Transaksi belum dibatalkan; tunggu sampai Duitku menyatakan pembayaran gagal atau kedaluwarsa.',
            ]);
        }

        if ($record->status === 'paid') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'pembayaran' => 'Pembayaran digital sudah berhasil. Proses pengembalian dana melalui Duitku sebelum membatalkan transaksi.',
            ]);
        }

        $transaksi = $transaksi
            ? $layananTransaksi->batalkan($transaksi, $pengguna, $data['alasan_pembatalan'])
            : null;

        if ($statusSebelum === 'pending' && $transaksi?->status === 'dibatalkan') {
            $audit->catat($pengguna, 'transaksi.dibatalkan', "Membatalkan transaksi {$transaksi->kode_transaksi} setelah verifikasi Duitku.", $transaksi, [
                'alasan_pembatalan' => $transaksi->alasan_pembatalan,
                'status_pembayaran' => $record->status,
            ]);
        }

        return redirect()->route('pos', [
            'pembayaran' => $record->id,
            'percobaan' => $record->idempotency_key,
        ])->with('status', 'Pembayaran digital sudah tidak dapat dilanjutkan. Transaksi dibatalkan dan stok dikembalikan.');
    }

    private function batalkanTransaksiDenganAlasan(
        Request $request,
        Transaksi $transaksi,
        string $alasan,
        TransaksiService $layananTransaksi,
        PembayaranDuitkuService $layananPembayaranDuitku,
        AuditAktivitasService $audit,
    ): Transaksi {
        $statusSebelum = $transaksi->status;
        $idPesananOnline = $transaksi->pesananOnline()->value('id');
        $pembayaran = PembayaranDuitku::query()
            ->where('status', 'pending')
            ->where(function ($query) use ($transaksi, $idPesananOnline): void {
                $query->where('transaksi_id', $transaksi->id);
                if ($idPesananOnline) {
                    $query->orWhere('pesanan_online_id', $idPesananOnline);
                }
            })
            ->first();
        if ($pembayaran) {
            $pembayaran = $layananPembayaranDuitku->status($pembayaran, true, true, true, $request->user(), $alasan);
            if ($pembayaran->status === 'pending') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'transaksi' => 'Pembayaran masih aktif dan masih dapat dibayar. Tunggu sampai Duitku menyatakan gagal atau kedaluwarsa sebelum membatalkan.',
                ]);
            }
            if ($pembayaran->status === 'paid') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'transaksi' => 'Pembayaran digital sudah berhasil. Proses pengembalian dana melalui Duitku sebelum membatalkan transaksi.',
                ]);
            }
        }

        $transaksi = $layananTransaksi->batalkan($transaksi, $request->user(), $alasan);
        if ($statusSebelum !== 'dibatalkan') {
            $audit->catat($request->user(), 'transaksi.dibatalkan', "Membatalkan transaksi {$transaksi->kode_transaksi}.", $transaksi, [
                'alasan_pembatalan' => $transaksi->alasan_pembatalan,
            ]);
        }

        return $transaksi;
    }

    public function laporanHarian(Request $request): View
    {
        $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $tanggal = $request->date('tanggal')?->toDateString() ?? today()->toDateString();
        $mulai = CarbonImmutable::createFromFormat('!Y-m-d', $tanggal);
        $selesai = $mulai->addDay();
        $queryTransaksi = $this->queryTransaksiTersaring($request)
            ->where('tanggal_transaksi', '>=', $mulai)
            ->where('tanggal_transaksi', '<', $selesai);

        $daftarTransaksi = (clone $queryTransaksi)
            ->latest('tanggal_transaksi')
            ->orderByDesc('id')
            ->simplePaginate(25)
            ->withQueryString();

        return view('admin.laporan', [
            'judul' => 'Laporan Harian',
            'mode' => 'harian',
            'tanggal' => $tanggal,
            'daftarTransaksi' => $daftarTransaksi,
            'daftarKasir' => $this->daftarKasirTransaksi(),
            'filter' => $this->filterTransaksi($request),
            'ringkasan' => $this->ringkasanTransaksi($queryTransaksi),
            'penjualanPerMenu' => $this->penjualanPerMenu($queryTransaksi),
        ]);
    }

    public function laporanBulanan(Request $request): View
    {
        $request->validate([
            'bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);
        $bulan = $request->filled('bulan') ? $request->input('bulan') : now()->format('Y-m');
        $mulai = CarbonImmutable::createFromFormat('!Y-m-d', $bulan.'-01');
        $selesai = $mulai->addMonth();
        $queryTransaksi = $this->queryTransaksiTersaring($request)
            ->where('tanggal_transaksi', '>=', $mulai)
            ->where('tanggal_transaksi', '<', $selesai);

        $daftarTransaksi = (clone $queryTransaksi)
            ->latest('tanggal_transaksi')
            ->orderByDesc('id')
            ->simplePaginate(25)
            ->withQueryString();

        return view('admin.laporan', [
            'judul' => 'Laporan Bulanan',
            'mode' => 'bulanan',
            'bulan' => $bulan,
            'daftarTransaksi' => $daftarTransaksi,
            'daftarKasir' => $this->daftarKasirTransaksi(),
            'filter' => $this->filterTransaksi($request),
            'ringkasan' => $this->ringkasanTransaksi($queryTransaksi),
            'penjualanPerMenu' => $this->penjualanPerMenu($queryTransaksi),
        ]);
    }

    public function exportLaporan(Request $request): StreamedResponse
    {
        $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);
        $query = $this->queryTransaksiTersaring($request);
        $namaFile = 'laporan-transaksi.csv';

        if ($request->filled('tanggal')) {
            $mulai = CarbonImmutable::createFromFormat('!Y-m-d', $request->input('tanggal'));
            $query->where('tanggal_transaksi', '>=', $mulai)->where('tanggal_transaksi', '<', $mulai->addDay());
            $namaFile = 'laporan-harian-'.$request->input('tanggal').'.csv';
        }

        if ($request->filled('bulan')) {
            $mulai = CarbonImmutable::createFromFormat('!Y-m-d', $request->input('bulan').'-01');
            $query->where('tanggal_transaksi', '>=', $mulai)->where('tanggal_transaksi', '<', $mulai->addMonth());
            $namaFile = 'laporan-bulanan-'.$request->input('bulan').'.csv';
        }

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Kode', 'Tanggal', 'Kasir', 'Metode', 'Subtotal', 'Diskon', 'Total', 'Status', 'Alasan Pembatalan'], ',', '"', '', "\n");
            $tanggalTerakhir = null;
            $idTerakhir = null;

            do {
                $batchQuery = (clone $query)
                    ->select(['id', 'kode_transaksi', 'tanggal_transaksi', 'nama_kasir', 'metode_pembayaran', 'subtotal', 'diskon', 'total_bayar', 'status', 'alasan_pembatalan']);

                if ($tanggalTerakhir !== null && $idTerakhir !== null) {
                    $batchQuery->where(function (Builder $query) use ($tanggalTerakhir, $idTerakhir): void {
                        $query
                            ->where('tanggal_transaksi', '<', $tanggalTerakhir)
                            ->orWhere(function (Builder $query) use ($tanggalTerakhir, $idTerakhir): void {
                                $query
                                    ->where('tanggal_transaksi', '=', $tanggalTerakhir)
                                    ->where('id', '<', $idTerakhir);
                            });
                    });
                }

                $barisTransaksi = $batchQuery
                    ->orderByDesc('tanggal_transaksi')
                    ->orderByDesc('id')
                    ->limit(500)
                    ->get();

                foreach ($barisTransaksi as $transaksi) {
                    fputcsv($stream, [
                        $transaksi->kode_transaksi,
                        $transaksi->tanggal_transaksi->format('Y-m-d H:i:s'),
                        $transaksi->nama_kasir,
                        $transaksi->metode_pembayaran === 'tunai' ? 'Tunai' : (in_array($transaksi->metode_pembayaran, ['qris', 'duitku', 'debit'], true) ? 'Pembayaran Digital' : $transaksi->metode_pembayaran),
                        $transaksi->subtotal,
                        $transaksi->diskon,
                        $transaksi->total_bayar,
                        $transaksi->status,
                        $transaksi->alasan_pembatalan,
                    ], ',', '"', '', "\n");
                }

                if ($barisTransaksi->count() < 500) {
                    break;
                }

                $terakhir = $barisTransaksi->last();
                $tanggalTerakhir = $terakhir->tanggal_transaksi;
                $idTerakhir = $terakhir->id;
            } while (true);

            fclose($stream);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pengaturan(): View
    {
        return view('admin.pengaturan', [
            'pengaturanToko' => PengaturanToko::query()->firstOrCreate(['nama_toko' => 'Soto Saben']),
        ]);
    }

    public function qrMenu(): View
    {
        $urlPesan = rtrim((string) config('app.url'), '/').route('pesan', [], false);

        return view('admin.qr-menu', ['urlPesan' => $urlPesan]);
    }

    public function simpanPengaturan(Request $request, AuditAktivitasService $audit): RedirectResponse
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

    private function queryTransaksiTersaring(Request $request): Builder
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

        if (in_array($filter['status'], ['selesai', 'dibatalkan', 'menunggu_pembayaran'], true)) {
            $query->where('status', $filter['status']);
        }

        if ($filter['metode_pembayaran'] === 'tunai') {
            $query->where('metode_pembayaran', $filter['metode_pembayaran']);
        } elseif ($filter['metode_pembayaran'] === 'digital') {
            $query->whereIn('metode_pembayaran', ['qris', 'duitku', 'debit']);
        }

        if ($filter['kasir'] !== '') {
            $query->where('pengguna_id', (int) $filter['kasir']);
        }

        if ($filter['tanggal_dari'] !== '') {
            $query->where('tanggal_transaksi', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $filter['tanggal_dari']));
        }

        if ($filter['tanggal_sampai'] !== '') {
            $batasEksklusif = CarbonImmutable::createFromFormat('!Y-m-d', $filter['tanggal_sampai'])->addDay();
            $query->where('tanggal_transaksi', '<', $batasEksklusif);
        }

        return $query;
    }

    /** @param array{cari?:string,kategori_id?:int|string} $filter */
    private function queryMenuPos(array $filter): Builder
    {
        $query = Menu::query()
            ->with('kategori:id,nama')
            ->where('status_aktif', true);

        if (($filter['cari'] ?? '') !== '') {
            $query->where('nama', 'like', '%'.$filter['cari'].'%');
        }

        if (! empty($filter['kategori_id'])) {
            $query->where('kategori_menu_id', $filter['kategori_id']);
        }

        return $query
            ->orderBy('kategori_menu_id')
            ->orderBy('nama')
            ->orderBy('id');
    }

    /** @return Collection<int, Pengguna> */
    private function daftarKasirTransaksi(): Collection
    {
        $penggunaDenganTransaksi = Transaksi::query()
            ->select('pengguna_id')
            ->whereNotNull('pengguna_id')
            ->distinct();

        return Pengguna::query()
            ->whereIn('peran', ['pemilik', 'admin', 'kasir'])
            ->whereIn('id', $penggunaDenganTransaksi)
            ->orderBy('nama')
            ->get();
    }

    /**
     * @return array{cari:string,status:string,metode_pembayaran:string,kasir:string,tanggal_dari:string,tanggal_sampai:string}
     */
    private function filterTransaksi(Request $request): array
    {
        $request->validate([
            'cari' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['semua', 'selesai', 'dibatalkan', 'menunggu_pembayaran'])],
            'metode_pembayaran' => ['nullable', Rule::in(['semua', 'tunai', 'digital'])],
            'kasir' => ['nullable', 'integer', 'exists:pengguna,id'],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ]);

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
    private function ringkasanTransaksi(Builder $queryTransaksi): array
    {
        $ringkasan = (clone $queryTransaksi)
            ->selectRaw("SUM(CASE WHEN status != 'menunggu_pembayaran' THEN 1 ELSE 0 END) as jumlah_transaksi, SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as jumlah_selesai, SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) as jumlah_dibatalkan, COALESCE(SUM(CASE WHEN status = 'selesai' THEN subtotal ELSE 0 END), 0) as total_bruto, COALESCE(SUM(CASE WHEN status = 'selesai' THEN diskon ELSE 0 END), 0) as total_diskon, COALESCE(SUM(CASE WHEN status = 'selesai' THEN total_bayar ELSE 0 END), 0) as total_bersih")
            ->first();

        return [
            'jumlah_transaksi' => (int) $ringkasan->jumlah_transaksi,
            'jumlah_selesai' => (int) $ringkasan->jumlah_selesai,
            'jumlah_dibatalkan' => (int) $ringkasan->jumlah_dibatalkan,
            'total_bruto' => (float) $ringkasan->total_bruto,
            'total_diskon' => (float) $ringkasan->total_diskon,
            'total_bersih' => (float) $ringkasan->total_bersih,
        ];
    }

    /**
     * @param  Builder<Transaksi>  $queryTransaksi
     */
    private function penjualanPerMenu(Builder $queryTransaksi): Collection
    {
        $idsSelesai = (clone $queryTransaksi)
            ->where('status', 'selesai')
            ->select('transaksi.id');

        return RincianTransaksi::query()
            ->selectRaw('nama_menu, SUM(jumlah) as jumlah_terjual, SUM(subtotal) as total_penjualan')
            ->whereIn('transaksi_id', $idsSelesai)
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
