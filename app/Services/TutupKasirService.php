<?php

namespace App\Services;

use App\Models\Cabang;
use App\Models\ModalHarian;
use App\Models\Penjualan\PenjualanPembayaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TutupKasirService
{
    /**
     * @return array{
     *     cabang: Cabang,
     *     tanggal: string,
     *     modal: float,
     *     cash: float,
     *     transfer: float,
     *     qris: float,
     *     debit: float,
     *     total_pendapatan: float,
     *     kas_tunai: float,
     *     pembayarans: Collection<int, PenjualanPembayaran>
     * }
     */
    public function ringkasan(int $cabangId, string $tanggal): array
    {
        $cabang = Cabang::query()->findOrFail($cabangId);
        $day = Carbon::parse($tanggal)->toDateString();

        $modal = (float) (ModalHarian::query()
            ->where('cabang_id', $cabangId)
            ->whereDate('tanggal', $day)
            ->value('modal') ?? 0);

        $pembayarans = PenjualanPembayaran::query()
            ->with(['penjualan:id,no_invoice,cabang_id,pelanggan_id', 'penjualan.pelanggan:id,name'])
            ->whereDate('created_at', $day)
            ->whereHas('penjualan', fn ($query) => $query->where('cabang_id', $cabangId))
            ->orderBy('created_at')
            ->get();

        $totals = [
            'cash' => 0.0,
            'transfer' => 0.0,
            'qris' => 0.0,
            'debit' => 0.0,
        ];

        foreach ($pembayarans as $pembayaran) {
            $metode = $pembayaran->metode ?: 'cash';
            if (! array_key_exists($metode, $totals)) {
                $metode = 'cash';
            }
            $totals[$metode] += (float) $pembayaran->nominal;
        }

        $totalPendapatan = array_sum($totals);

        return [
            'cabang' => $cabang,
            'tanggal' => $day,
            'modal' => $modal,
            'cash' => $totals['cash'],
            'transfer' => $totals['transfer'],
            'qris' => $totals['qris'],
            'debit' => $totals['debit'],
            'total_pendapatan' => $totalPendapatan,
            'kas_tunai' => $modal + $totals['cash'],
            'pembayarans' => $pembayarans,
        ];
    }

    public function teksRingkasan(array $ringkasan): string
    {
        $tanggal = Carbon::parse($ringkasan['tanggal'])->format('d F Y');

        $lines = [
            'Transaksi Harian '.$ringkasan['cabang']->name,
            $tanggal,
            'Modal: '.$this->rupiah($ringkasan['modal']),
            'Cash: '.$this->rupiah($ringkasan['cash']),
            'Transfer: '.$this->rupiah($ringkasan['transfer']),
            'QRIS: '.$this->rupiah($ringkasan['qris']),
            'Debit: '.$this->rupiah($ringkasan['debit']),
            'Total Pendapatan: '.$this->rupiah($ringkasan['total_pendapatan']),
            'Kas Tunai: '.$this->rupiah($ringkasan['kas_tunai']),
        ];

        if ($ringkasan['pembayarans']->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'Rincian:';
            foreach ($ringkasan['pembayarans'] as $pembayaran) {
                $metode = PenjualanPembayaran::METODE[$pembayaran->metode] ?? 'Cash';
                $lines[] = $pembayaran->created_at->format('H:i').' '
                    .($pembayaran->penjualan?->no_invoice ?? '-').' '
                    .$metode.' '.$this->rupiah((float) $pembayaran->nominal);
            }
        }

        return implode("\n", $lines);
    }

    public function rupiah(float $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }
}
