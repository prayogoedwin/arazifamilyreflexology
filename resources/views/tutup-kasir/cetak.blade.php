<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Harian {{ $ringkasan['cabang']->name }}</title>
    <style>
        html, body { background: #fff; color: #111; color-scheme: light; }
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 24px; font-size: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px; color: #111; }
        p { margin: 0 0 16px; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border-bottom: 1px solid #ddd; padding: 8px 6px; text-align: left; color: #111; vertical-align: top; }
        td.amount, th.amount { text-align: right; }
        .actions { margin-bottom: 16px; }
        button { padding: 8px 12px; background: #1d4ed8; color: #fff; border: 0; border-radius: 6px; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    @unless($untukPdf)
    <div class="actions">
        <button type="button" onclick="window.print()">Cetak</button>
    </div>
    @endunless

    <h1>Transaksi Harian {{ $ringkasan['cabang']->name }}</h1>
    <p>{{ \Carbon\Carbon::parse($ringkasan['tanggal'])->format('d F Y') }}</p>

    <table>
        <tbody>
            <tr><td>Modal</td><td class="amount">Rp {{ number_format($ringkasan['modal'], 0, ',', '.') }}</td></tr>
            <tr><td>Cash</td><td class="amount">Rp {{ number_format($ringkasan['cash'], 0, ',', '.') }}</td></tr>
            <tr><td>Transfer</td><td class="amount">Rp {{ number_format($ringkasan['transfer'], 0, ',', '.') }}</td></tr>
            <tr><td>QRIS</td><td class="amount">Rp {{ number_format($ringkasan['qris'], 0, ',', '.') }}</td></tr>
            <tr><td>Debit</td><td class="amount">Rp {{ number_format($ringkasan['debit'], 0, ',', '.') }}</td></tr>
            <tr><td>Total Pendapatan</td><td class="amount">Rp {{ number_format($ringkasan['total_pendapatan'], 0, ',', '.') }}</td></tr>
            <tr><td>Kas Tunai</td><td class="amount">Rp {{ number_format($ringkasan['kas_tunai'], 0, ',', '.') }}</td></tr>
        </tbody>
    </table>

    @if($mode !== 'rekap')
    <table>
        <thead>
            <tr>
                <th>Jam</th>
                <th>Order</th>
                @if($mode === 'lengkap')
                <th>Pelanggan</th>
                <th>No HP</th>
                <th>Layanan</th>
                <th>Terapis</th>
                @endif
                <th>Metode</th>
                <th class="amount">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ringkasan['pembayarans'] as $pembayaran)
            <tr>
                <td>{{ $pembayaran->created_at->format('H:i') }}</td>
                <td>{{ $pembayaran->penjualan?->no_invoice }}</td>
                @if($mode === 'lengkap')
                <td>{{ $pembayaran->penjualan?->pelanggan?->name ?? '-' }}</td>
                <td>{{ $tutupKasir->telepon($pembayaran) }}</td>
                <td>{{ $tutupKasir->layanan($pembayaran) }}</td>
                <td>{{ $tutupKasir->terapis($pembayaran) }}</td>
                @endif
                <td>{{ $metodeOptions[$pembayaran->metode] ?? 'Cash' }}</td>
                <td class="amount">Rp {{ number_format($pembayaran->nominal, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="{{ $mode === 'lengkap' ? 8 : 4 }}">Belum ada pembayaran.</td></tr>
            @endforelse
        </tbody>
    </table>
    @endif
</body>
</html>
