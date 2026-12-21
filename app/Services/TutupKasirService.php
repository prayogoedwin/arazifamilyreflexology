<?php

namespace App\Services;

use App\Models\Cabang;
use App\Models\ModalHarian;
use App\Models\Penjualan\PenjualanPembayaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TutupKasirService
{
    public const MODE_REKAP = 'rekap';

    public const MODE_SIMPLE = 'simple';

    public const MODE_LENGKAP = 'lengkap';

    /**
     * @return list<string>
     */
    public static function modes(): array
    {
        return [self::MODE_REKAP, self::MODE_SIMPLE, self::MODE_LENGKAP];
    }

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
            ->with([
                'penjualan:id,no_invoice,cabang_id,pelanggan_id',
                'penjualan.pelanggan:id,name,no_telp',
                'penjualan.details:id,penjualan_id,layanan_id',
                'penjualan.details.layanan:id,name',
                'penjualan.tasks:id,penjualan_id',
                'penjualan.tasks.terapis:id,name',
            ])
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
                    .($pembayaran->penjualan?->pelanggan?->name ?? '-').' '
                    .$this->telepon($pembayaran).' '
                    .$this->layanan($pembayaran).' '
                    .$this->terapis($pembayaran).' '
                    .$metode.' '.$this->rupiah((float) $pembayaran->nominal);
            }
        }

        return implode("\n", $lines);
    }

    public function telepon(PenjualanPembayaran $pembayaran): string
    {
        $telepon = trim((string) ($pembayaran->penjualan?->pelanggan?->no_telp ?? ''));

        return $telepon !== '' ? $telepon : '-';
    }

    public function layanan(PenjualanPembayaran $pembayaran): string
    {
        $nama = $pembayaran->penjualan?->details
            ?->map(fn ($detail) => $detail->layanan?->name)
            ->filter()
            ->unique()
            ->implode(', ');

        return $nama !== null && $nama !== '' ? $nama : '-';
    }

    public function terapis(PenjualanPembayaran $pembayaran): string
    {
        $nama = $pembayaran->penjualan?->tasks
            ?->flatMap(fn ($task) => $task->terapis)
            ->pluck('name')
            ->filter()
            ->unique()
            ->implode(', ');

        return $nama !== null && $nama !== '' ? $nama : 'Belum ada terapis';
    }

    public function metode(PenjualanPembayaran $pembayaran): string
    {
        return PenjualanPembayaran::METODE[$pembayaran->metode] ?? 'Cash';
    }

    public function namaBerkas(array $ringkasan, string $mode, string $extension): string
    {
        $cabang = str($ringkasan['cabang']->name)->slug()->toString();

        return 'transaksi-harian-'.$cabang.'-'.$ringkasan['tanggal'].'-'.$mode.'.'.$extension;
    }

    public function rupiah(float $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }
}
