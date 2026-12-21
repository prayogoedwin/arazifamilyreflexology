<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Penjualan\Penjualan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenjualanPelangganSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_order_page_lists_customer_name_and_phone(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('penjualans.create'))
            ->assertOk()
            ->assertSee('Cari nama atau nomor HP...')
            ->assertSee($pelanggan->name.' - '.$pelanggan->no_telp)
            ->assertSee('dropdownParent', false);
    }

    public function test_edit_order_page_lists_customer_name_and_phone(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $penjualan = $this->makeOrder($kasir, $cabang, $pelanggan);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('penjualans.edit', $penjualan))
            ->assertOk()
            ->assertSee('Cari nama atau nomor HP...')
            ->assertSee($pelanggan->name.' - '.$pelanggan->no_telp);
    }

    /**
     * @return array{0: User, 1: Cabang}
     */
    private function makeUser(): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'kasir']);
        $permissions = [
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
        ];

        foreach ($permissions as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }

        $user->roles()->attach($role->id);

        $cabang = Cabang::create([
            'name' => 'Cabang A',
            'no_telp' => '08123456789',
            'kota' => 'Tegal',
            'alamat' => 'Jl. Contoh',
            'latitude' => -6.87,
            'longitude' => 109.12,
            'link_google_maps' => 'https://maps.example',
            'kode_cabang' => 'TGA',
            'created_by' => $user->id,
        ]);
        $user->cabangs()->attach($cabang->id);

        return [$user, $cabang];
    }

    private function makePelanggan(User $user): Pelanggan
    {
        return Pelanggan::create([
            'name' => 'Agus Setiawan',
            'no_telp' => '08129876111',
            'created_by' => $user->id,
        ]);
    }

    private function makeOrder(User $user, Cabang $cabang, Pelanggan $pelanggan): Penjualan
    {
        $this->actingAs($user);

        $kategori = LayananKategori::create([
            'name' => 'REFLEXOLOGY',
            'created_by' => $user->id,
        ]);

        $layanan = Layanan::create([
            'name' => 'Refleksi 90',
            'layanan_kategori_id' => $kategori->id,
            'harga' => 100000,
            'created_by' => $user->id,
        ]);

        $penjualan = Penjualan::create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
            'status' => 'booking',
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'created_by' => $user->id,
        ]);

        $penjualan->details()->create([
            'layanan_id' => $layanan->id,
            'created_by' => $user->id,
        ]);

        return $penjualan;
    }
}
