<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Pelanggan\PelangganPoin;
use App\Models\Penjualan\Penjualan;
use App\Models\Penjualan\PenjualanDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePoinTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_invoice_shows_customer_accumulated_points(): void
    {
        $kasir = User::factory()->create();
        $role = Role::create(['name' => 'kasir']);
        $permission = Permission::query()->firstOrCreate(['name' => 'show-penjualans']);
        $role->permissions()->attach($permission->id);
        $kasir->roles()->attach($role->id);

        $cabang = Cabang::create([
            'name' => 'Cabang A',
            'no_telp' => '08123456789',
            'kota' => 'Tegal',
            'alamat' => 'Jl. Contoh',
            'latitude' => -6.87,
            'longitude' => 109.12,
            'link_google_maps' => 'https://maps.example',
            'kode_cabang' => 'TGA',
            'created_by' => $kasir->id,
        ]);

        $kategori = LayananKategori::create([
            'name' => 'REFLEXOLOGY',
            'created_by' => $kasir->id,
        ]);
        $layanan = Layanan::create([
            'name' => 'Refleksi 90',
            'layanan_kategori_id' => $kategori->id,
            'harga' => 110000,
            'poin' => 11,
            'created_by' => $kasir->id,
        ]);
        $pelanggan = Pelanggan::create([
            'name' => 'Agus Setiawan',
            'no_telp' => '08123456789',
            'created_by' => $kasir->id,
        ]);

        PelangganPoin::create([
            'pelanggan_id' => $pelanggan->id,
            'poin' => 11,
            'tanggal_dapat' => now(),
            'created_by' => $kasir->id,
        ]);
        PelangganPoin::create([
            'pelanggan_id' => $pelanggan->id,
            'poin' => 7,
            'tanggal_dapat' => now(),
            'created_by' => $kasir->id,
        ]);

        $this->actingAs($kasir);
        $penjualan = Penjualan::create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
            'status' => 'booking',
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'created_by' => $kasir->id,
        ]);
        PenjualanDetail::create([
            'penjualan_id' => $penjualan->id,
            'layanan_id' => $layanan->id,
            'created_by' => $kasir->id,
        ]);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Poin Terkumpul')
            ->assertSee('18')
            ->assertSee(urlencode('Poin terkumpul: 18'));

        $this->actingAs($kasir)
            ->get(route('penjualans.printOrder', $penjualan))
            ->assertOk()
            ->assertJsonPath('data.pelanggan.total_poin', 18);
    }
}
