<?php

namespace App\Services;

use App\Models\Diskon;
use App\Models\Penjualan\Penjualan;
use Illuminate\Validation\ValidationException;

class DiskonPenerapanService
{
    public function terapkan(Penjualan $penjualan, ?int $diskonId): void
    {
        $penjualan->loadMissing(['details.layanan', 'penjualanPembayarans']);

        if (! $diskonId) {
            $this->hapus($penjualan);

            return;
        }

        $diskon = Diskon::withTrashed()->find($diskonId);

        if (! $diskon) {
            throw ValidationException::withMessages([
                'diskon_id' => 'Diskon tidak ditemukan.',
            ]);
        }

        $sudahDipakai = (int) $penjualan->diskon_id === (int) $diskon->id;

        if (! $diskon->is_active && ! $sudahDipakai) {
            throw ValidationException::withMessages([
                'diskon_id' => 'Diskon ini sudah tidak aktif.',
            ]);
        }

        $subtotal = $penjualan->subtotalHarga();
        $potongan = $sudahDipakai && $penjualan->diskon_tipe
            ? $this->hitungDariSnapshot($penjualan, $subtotal)
            : $diskon->hitungPotongan($subtotal);

        $this->pastikanPembayaranTidakMelebihi($penjualan, $subtotal - $potongan - (float) ($penjualan->poin_nominal ?? 0));

        $penjualan->update([
            'diskon_id' => $diskon->id,
            'diskon_nama' => $sudahDipakai && $penjualan->diskon_nama ? $penjualan->diskon_nama : $diskon->name,
            'diskon_tipe' => $sudahDipakai && $penjualan->diskon_tipe ? $penjualan->diskon_tipe : $diskon->tipe,
            'diskon_nilai' => $sudahDipakai && $penjualan->diskon_nilai !== null ? $penjualan->diskon_nilai : $diskon->nilai,
            'diskon_nominal' => $potongan,
        ]);
    }

    public function hitungUlang(Penjualan $penjualan): void
    {
        $penjualan->loadMissing(['details.layanan', 'penjualanPembayarans']);

        if (! $penjualan->diskon_tipe) {
            return;
        }

        $subtotal = $penjualan->subtotalHarga();
        $potongan = $this->hitungDariSnapshot($penjualan, $subtotal);

        $this->pastikanPembayaranTidakMelebihi($penjualan, $subtotal - $potongan - (float) ($penjualan->poin_nominal ?? 0));

        $penjualan->update([
            'diskon_nominal' => $potongan,
        ]);
    }

    public function hapus(Penjualan $penjualan): void
    {
        $penjualan->loadMissing(['details.layanan', 'penjualanPembayarans']);
        $this->pastikanPembayaranTidakMelebihi(
            $penjualan,
            $penjualan->subtotalHarga() - (float) ($penjualan->poin_nominal ?? 0)
        );

        $penjualan->update([
            'diskon_id' => null,
            'diskon_nama' => null,
            'diskon_tipe' => null,
            'diskon_nilai' => null,
            'diskon_nominal' => 0,
        ]);
    }

    private function hitungDariSnapshot(Penjualan $penjualan, float $subtotal): float
    {
        $diskon = new Diskon([
            'tipe' => $penjualan->diskon_tipe,
            'nilai' => $penjualan->diskon_nilai,
        ]);

        return $diskon->hitungPotongan($subtotal);
    }

    private function pastikanPembayaranTidakMelebihi(Penjualan $penjualan, float $totalBaru): void
    {
        if ($penjualan->totalPembayaran() > max($totalBaru, 0)) {
            throw ValidationException::withMessages([
                'diskon_id' => 'Diskon tidak bisa diubah karena pembayaran sudah melebihi total baru.',
            ]);
        }
    }
}
