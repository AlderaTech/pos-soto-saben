<!doctype html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Struk {{ $transaksi->kode_transaksi }}</title>
    <style>
        @page { margin: 4mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #18181b;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8pt;
            line-height: 1.4;
        }
        .receipt { width: 100%; }
        .center { text-align: center; }
        .muted { color: #52525b; }
        .store-name { margin: 0; font-size: 14pt; line-height: 1.2; }
        .store-line { margin: 2px 0 0; overflow-wrap: break-word; }
        .separator { border: 0; border-top: 1px dashed #71717a; margin: 9px 0; }
        .metadata { width: 100%; border-collapse: collapse; }
        .metadata td { padding: 1px 0; vertical-align: top; }
        .metadata td:first-child { width: 34%; color: #52525b; }
        .metadata td:last-child { text-align: right; overflow-wrap: break-word; }
        .items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th {
            padding: 4px 0;
            border-top: 1px dashed #71717a;
            border-bottom: 1px dashed #71717a;
            font-size: 7pt;
            font-weight: bold;
            text-align: left;
        }
        .items td { padding: 5px 0; vertical-align: top; overflow-wrap: break-word; }
        .items tr { page-break-inside: avoid; }
        .items .qty { width: 11%; text-align: center; }
        .items .amount { width: 29%; text-align: right; white-space: nowrap; }
        .item-name { font-weight: bold; }
        .item-price { display: block; color: #52525b; font-size: 7pt; }
        .totals { width: 100%; border-collapse: collapse; }
        .totals td { padding: 2px 0; vertical-align: top; }
        .totals td:last-child { text-align: right; white-space: nowrap; }
        .grand-total td { padding-top: 6px; border-top: 1px dashed #71717a; font-size: 10pt; font-weight: bold; }
        .note { margin: 7px 0 0; overflow-wrap: break-word; }
        .thanks { margin: 10px 0 0; font-weight: bold; }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="center">
            <h1 class="store-name">{{ $pengaturanToko->nama_toko ?? 'Soto Saben' }}</h1>
            @if (filled($pengaturanToko->alamat ?? null))
                <p class="store-line muted">{{ $pengaturanToko->alamat }}</p>
            @endif
            @if (filled($pengaturanToko->nomor_telepon ?? null))
                <p class="store-line muted">{{ $pengaturanToko->nomor_telepon }}</p>
            @endif
        </header>

        <hr class="separator">

        <table class="metadata">
            <tbody>
                <tr><td>No. transaksi</td><td>{{ $transaksi->kode_transaksi }}</td></tr>
                <tr><td>Tanggal</td><td>{{ $transaksi->tanggal_transaksi->format('d/m/Y H:i') }}</td></tr>
                @if ($namaPelanggan)
                    <tr><td>Pelanggan</td><td>{{ $namaPelanggan }}</td></tr>
                @endif
                <tr><td>Kasir</td><td>{{ $transaksi->nama_kasir }}</td></tr>
                <tr><td>Pembayaran</td><td>{{ $transaksi->metode_pembayaran === 'tunai' ? 'TUNAI' : (in_array($transaksi->metode_pembayaran, ['qris', 'duitku', 'debit'], true) ? 'PEMBAYARAN DIGITAL' : strtoupper($transaksi->metode_pembayaran)) }}</td></tr>
            </tbody>
        </table>

        <hr class="separator">

        <table class="items">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th class="qty">Qty</th>
                    <th class="amount">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi->rincian as $rincian)
                    <tr>
                        <td>
                            <span class="item-name">{{ $rincian->nama_menu }}</span>
                            <span class="item-price">Rp {{ number_format($rincian->harga_jual, 0, ',', '.') }} / item</span>
                        </td>
                        <td class="qty">{{ $rincian->jumlah }}</td>
                        <td class="amount">Rp {{ number_format($rincian->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="center muted">Rincian menu tidak tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>

        <hr class="separator">

        <table class="totals">
            <tbody>
                <tr><td>Subtotal</td><td>Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</td></tr>
                <tr><td>Diskon</td><td>Rp {{ number_format($transaksi->diskon, 0, ',', '.') }}</td></tr>
                <tr class="grand-total"><td>Total</td><td>Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</td></tr>
                <tr><td>Uang diterima</td><td>Rp {{ number_format($transaksi->uang_diterima, 0, ',', '.') }}</td></tr>
                <tr><td>Kembalian</td><td>Rp {{ number_format($transaksi->uang_kembali, 0, ',', '.') }}</td></tr>
            </tbody>
        </table>

        @if (filled($transaksi->catatan))
            <p class="note"><strong>Catatan:</strong> {{ $transaksi->catatan }}</p>
        @endif

        <hr class="separator">
        <p class="thanks center">{{ $pengaturanToko->teks_struk ?? 'Terima kasih.' }}</p>
    </main>
</body>
</html>
