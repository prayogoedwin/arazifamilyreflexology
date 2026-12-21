<?php

namespace App\Exports;

use App\Services\TutupKasirService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

class TransaksiHarianExport implements FromArray, WithStrictNullComparison, WithTitle
{
    /**
     * @param  array<string, mixed>  $ringkasan
     */
    public function __construct(
        private array $ringkasan,
        private string $mode,
        private TutupKasirService $tutupKasir,
    ) {}

    public function array(): array
    {
        $rows = [
            ['Transaksi Harian', $this->ringkasan['cabang']->name],
            ['Tanggal', $this->ringkasan['tanggal']],
            [],
            ['Modal', $this->ringkasan['modal']],
            ['Cash', $this->ringkasan['cash']],
            ['Transfer', $this->ringkasan['transfer']],
            ['QRIS', $this->ringkasan['qris']],
            ['Debit', $this->ringkasan['debit']],
            ['Total Pendapatan', $this->ringkasan['total_pendapatan']],
            ['Kas Tunai', $this->ringkasan['kas_tunai']],
        ];

        if ($this->mode === TutupKasirService::MODE_REKAP) {
            return $rows;
        }

        $rows[] = [];
        $rows[] = $this->mode === TutupKasirService::MODE_LENGKAP
            ? ['Jam', 'Order', 'Pelanggan', 'No HP', 'Layanan', 'Terapis', 'Metode', 'Jumlah']
            : ['Jam', 'Order', 'Pelanggan', 'Metode', 'Jumlah'];

        foreach ($this->ringkasan['pembayarans'] as $pembayaran) {
            $base = [
                $pembayaran->created_at->format('H:i'),
                $pembayaran->penjualan?->no_invoice ?? '-',
                $pembayaran->penjualan?->pelanggan?->name ?? '-',
            ];

            if ($this->mode === TutupKasirService::MODE_LENGKAP) {
                $rows[] = [
                    ...$base,
                    $this->tutupKasir->telepon($pembayaran),
                    $this->tutupKasir->layanan($pembayaran),
                    $this->tutupKasir->terapis($pembayaran),
                    $this->tutupKasir->metode($pembayaran),
                    (float) $pembayaran->nominal,
                ];

                continue;
            }

            $rows[] = [
                ...$base,
                $this->tutupKasir->metode($pembayaran),
                (float) $pembayaran->nominal,
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Transaksi Harian';
    }
}
