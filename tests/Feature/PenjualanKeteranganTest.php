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

class PenjualanKeteranganTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_order_page_shows_keterangan_field(): void
    {
        [$kasir, $cabang] = $this->makeUser();

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('penjualans.create'))
            ->assertOk()
            ->assertSee('Keterangan')
            ->assertSee('name="keterangan"', false);
    }

    public function test_kasir_can_save_keterangan_on_create_and_see_it_on_detail(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'booking',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'keterangan' => 'Minta ruang lantai 2',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();

        $this->assertSame('Minta ruang lantai 2', $penjualan->keterangan);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Minta ruang lantai 2');
    }

    public function test_kasir_can_update_keterangan_on_edit(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'booking',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'keterangan' => 'Catatan lama',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('penjualans.edit', $penjualan))
            ->assertOk()
            ->assertSee('Catatan lama');

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->put(route('penjualans.update', $penjualan), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'booking',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'keterangan' => 'Catatan baru',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('Catatan baru', $penjualan->fresh()->keterangan);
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

    private function makeLayanan(User $user): Layanan
    {
        $kategori = LayananKategori::create([
            'name' => 'REFLEXOLOGY',
            'created_by' => $user->id,
        ]);

        return Layanan::create([
            'name' => 'Refleksi 90',
            'layanan_kategori_id' => $kategori->id,
            'harga' => 100000,
            'poin' => 11,
            'created_by' => $user->id,
        ]);
    }

    private function makePelanggan(User $user): Pelanggan
    {
        return Pelanggan::create([
            'name' => 'Agus Setiawan',
            'no_telp' => '08123456789',
            'created_by' => $user->id,
        ]);
    }
}
