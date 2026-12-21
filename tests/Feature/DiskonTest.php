<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Diskon;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Penjualan\Penjualan;
use App\Models\Penjualan\PenjualanDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiskonTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_open_discount_menu(): void
    {
        [$owner] = $this->makeUser('owner', [
            'view-diskons',
            'create-diskons',
            'edit-diskons',
            'delete-diskons',
        ]);
        [$kasir] = $this->makeUser('kasir', [
            'view-penjualans',
            'create-penjualans',
            'edit-penjualans',
        ]);

        $this->actingAs($owner)
            ->get(route('diskons.index'))
            ->assertOk()
            ->assertSee('Diskon');

        $this->actingAs($kasir)
            ->get(route('diskons.index'))
            ->assertForbidden();

        $this->actingAs($kasir)
            ->get(route('diskons.create'))
            ->assertForbidden();
    }

    public function test_owner_can_create_percent_and_nominal_discounts(): void
    {
        [$owner] = $this->makeUser('owner', [
            'view-diskons',
            'create-diskons',
        ]);

        $this->actingAs($owner)
            ->post(route('diskons.store'), [
                'name' => 'Member 10%',
                'tipe' => 'persen',
                'nilai' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect(route('diskons.index'));

        $this->actingAs($owner)
            ->post(route('diskons.store'), [
                'name' => 'Potongan 20rb',
                'tipe' => 'nominal',
                'nilai' => 20000,
                'is_active' => 1,
            ])
            ->assertRedirect(route('diskons.index'));

        $this->assertDatabaseHas('diskons', [
            'name' => 'Member 10%',
            'tipe' => 'persen',
            'nilai' => 10,
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('diskons', [
            'name' => 'Potongan 20rb',
            'tipe' => 'nominal',
            'nilai' => 20000,
        ]);
    }

    public function test_percent_discount_rejects_value_above_100(): void
    {
        [$owner] = $this->makeUser('owner', ['create-diskons']);

        $this->actingAs($owner)
            ->post(route('diskons.store'), [
                'name' => 'Terlalu besar',
                'tipe' => 'persen',
                'nilai' => 150,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('nilai');
    }

    public function test_kasir_sees_only_active_discounts_and_can_apply_them(): void
    {
        [$kasir, $cabang] = $this->makeUser('kasir', [
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
        ], true);

        $aktif = Diskon::create([
            'name' => 'Promo Aktif',
            'tipe' => 'persen',
            'nilai' => 10,
            'is_active' => true,
        ]);
        Diskon::create([
            'name' => 'Promo Mati',
            'tipe' => 'nominal',
            'nilai' => 15000,
            'is_active' => false,
        ]);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('penjualans.create'))
            ->assertOk()
            ->assertSee('Promo Aktif')
            ->assertDontSee('Promo Mati');

        $layanan = $this->makeLayanan($kasir, 100000);
        $pelanggan = $this->makePelanggan($kasir);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'booking',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
                'diskon_id' => $aktif->id,
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();

        $this->assertSame($aktif->id, $penjualan->diskon_id);
        $this->assertEquals(10000, $penjualan->diskon_nominal);
        $this->assertEquals(90000, $penjualan->fresh(['details.layanan'])->totalHarga());

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Promo Aktif')
            ->assertSee('Rp 90.000')
            ->assertDontSee('Promo Mati');
    }

    public function test_kasir_cannot_apply_inactive_discount(): void
    {
        [$kasir, $cabang] = $this->makeUser('kasir', [
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
        ], true);

        $mati = Diskon::create([
            'name' => 'Sudah Tutup',
            'tipe' => 'nominal',
            'nilai' => 10000,
            'is_active' => false,
        ]);
        $penjualan = $this->makeOrder($kasir, $cabang, 100000);

        $this->actingAs($kasir)
            ->post(route('penjualans.storeDiskon', $penjualan), [
                'diskon_id' => $mati->id,
            ])
            ->assertSessionHasErrors('diskon_id');

        $this->assertNull($penjualan->fresh()->diskon_id);
    }

    public function test_first_payment_cannot_exceed_total_after_discount(): void
    {
        [$kasir, $cabang] = $this->makeUser('kasir', [
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
        ], true);

        $diskon = Diskon::create([
            'name' => 'Member 10%',
            'tipe' => 'persen',
            'nilai' => 10,
            'is_active' => true,
        ]);
        $layanan = $this->makeLayanan($kasir, 100000);
        $pelanggan = $this->makePelanggan($kasir);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->from(route('penjualans.create'))
            ->post(route('penjualans.store'), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'booking',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
                'diskon_id' => $diskon->id,
                'pembayaran_pertama' => 100000,
                'metode_pembayaran' => 'cash',
            ])
            ->assertSessionHasErrors('pembayaran_pertama');

        $this->assertSame(0, Penjualan::query()->count());
    }

    public function test_admin_cannot_create_discount(): void
    {
        [$admin] = $this->makeUser('admin', [
            'view-penjualans',
            'create-penjualans',
        ]);

        $this->actingAs($admin)
            ->get(route('diskons.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('diskons.store'), [
                'name' => 'Admin Diskon',
                'tipe' => 'persen',
                'nilai' => 5,
                'is_active' => 1,
            ])
            ->assertForbidden();
    }

    public function test_nominal_discount_reduces_bill_on_existing_order(): void
    {
        [$kasir, $cabang] = $this->makeUser('kasir', [
            'view-penjualans',
            'show-penjualans',
            'edit-penjualans',
        ], true);

        $diskon = Diskon::create([
            'name' => 'Cashback',
            'tipe' => 'nominal',
            'nilai' => 25000,
            'is_active' => true,
        ]);
        $penjualan = $this->makeOrder($kasir, $cabang, 100000);

        $this->actingAs($kasir)
            ->post(route('penjualans.storeDiskon', $penjualan), [
                'diskon_id' => $diskon->id,
            ])
            ->assertRedirect(route('penjualans.show', $penjualan));

        $penjualan->refresh()->load('details.layanan');

        $this->assertEquals(25000, $penjualan->diskon_nominal);
        $this->assertEquals(75000, $penjualan->totalHarga());
        $this->assertSame('Belum Dibayar', $penjualan->statusPembayaran());
    }

    /**
     * @param  list<string>  $permissions
     * @return array{0: User, 1: Cabang}
     */
    private function makeUser(string $roleName, array $permissions, bool $assignCabang = false): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => $roleName]);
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

        if ($assignCabang) {
            $user->cabangs()->attach($cabang->id);
        }

        return [$user, $cabang];
    }

    private function makeLayanan(User $user, int $harga): Layanan
    {
        $kategori = LayananKategori::create([
            'name' => 'REFLEXOLOGY',
            'created_by' => $user->id,
        ]);

        return Layanan::create([
            'name' => 'Refleksi 90',
            'layanan_kategori_id' => $kategori->id,
            'harga' => $harga,
            'created_by' => $user->id,
        ]);
    }

    private function makePelanggan(User $user): Pelanggan
    {
        return Pelanggan::create([
            'name' => 'Ahmad',
            'no_telp' => '08111111111',
            'created_by' => $user->id,
        ]);
    }

    private function makeOrder(User $user, Cabang $cabang, int $harga): Penjualan
    {
        $this->actingAs($user);
        $layanan = $this->makeLayanan($user, $harga);
        $pelanggan = $this->makePelanggan($user);

        $penjualan = Penjualan::create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
            'status' => 'booking',
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'created_by' => $user->id,
        ]);

        PenjualanDetail::create([
            'penjualan_id' => $penjualan->id,
            'layanan_id' => $layanan->id,
            'created_by' => $user->id,
        ]);

        return $penjualan->fresh(['details.layanan']);
    }
}
