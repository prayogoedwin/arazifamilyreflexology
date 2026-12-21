<?php

namespace App\Services;

use App\Models\Pelanggan\Pelanggan;
use App\Models\Pelanggan\PelangganPoin;
use App\Models\Penjualan\Penjualan;
use Illuminate\Validation\ValidationException;

class PoinRedeemService
{
    public function terapkan(Penjualan $penjualan, int $poinDigunakan): void
    {
        if ($poinDigunakan <= 0) {
            return;
        }

        if (! $penjualan->pelanggan_id) {
            throw ValidationException::withMessages([
                'poin_digunakan' => 'Pilih pelanggan terlebih dahulu untuk memakai poin.',
            ]);
        }

        $pelanggan = Pelanggan::query()->whereKey($penjualan->pelanggan_id)->lockForUpdate()->first();

        if (! $pelanggan) {
            throw ValidationException::withMessages([
                'pelanggan_id' => 'Pelanggan tidak ditemukan.',
            ]);
        }

        $saldo = (int) $pelanggan->totalPoin();

        if ($poinDigunakan > $saldo) {
            throw ValidationException::withMessages([
                'poin_digunakan' => 'Poin yang digunakan melebihi poin yang dimiliki ('.$saldo.').',
            ]);
        }

        $penjualan->update([
            'poin_digunakan' => $poinDigunakan,
            'nilai_poin' => null,
            'poin_nominal' => 0,
        ]);

        PelangganPoin::create([
            'pelanggan_id' => $pelanggan->id,
            'penjualan_id' => $penjualan->id,
            'poin' => -$poinDigunakan,
            'tanggal_dapat' => now(),
            'keterangan' => 'Pakai poin order '.$penjualan->no_invoice,
        ]);
    }

    public function kembalikan(Penjualan $penjualan): void
    {
        $poinDigunakan = (int) $penjualan->poin_digunakan;

        if ($poinDigunakan <= 0 || ! $penjualan->pelanggan_id) {
            return;
        }

        $sudahDikembalikan = PelangganPoin::query()
            ->where('penjualan_id', $penjualan->id)
            ->where('poin', '>', 0)
            ->where('keterangan', 'like', 'Pengembalian poin order%')
            ->exists();

        if ($sudahDikembalikan) {
            return;
        }

        PelangganPoin::create([
            'pelanggan_id' => $penjualan->pelanggan_id,
            'penjualan_id' => $penjualan->id,
            'poin' => $poinDigunakan,
            'tanggal_dapat' => now(),
            'keterangan' => 'Pengembalian poin order '.$penjualan->no_invoice,
        ]);
    }
}
