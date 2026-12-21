<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Diskon;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Pelanggan\PelangganPoin;
use App\Models\Penjualan\Penjualan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoinRedeemTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_order_page_shows_customer_points_and_max_input(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $this->beriPoin($kasir, $pelanggan, 18);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('penjualans.create'))
            ->assertOk()
            ->assertSee('Poin dimiliki')
            ->assertSee('Maksimal bisa dipakai')
            ->assertSee('poin_digunakan', false)
            ->assertDontSee('1 poin = Rp')
            ->assertSee('\u0022'.$pelanggan->id.'\u0022:18', false);
    }

    public function test_kasir_can_redeem_points_on_create_order(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir, 100000);
        $this->beriPoin($kasir, $pelanggan, 18);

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
                'poin_digunakan' => 8,
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();

        $this->assertSame(8, (int) $penjualan->poin_digunakan);
        $this->assertEquals(0, $penjualan->poin_nominal);
        $this->assertEquals(100000, $penjualan->fresh(['details.layanan'])->totalHarga());
        $this->assertSame(10, (int) $pelanggan->fresh()->totalPoin());
        $this->assertDatabaseHas('pelanggan_poins', [
            'pelanggan_id' => $pelanggan->id,
            'penjualan_id' => $penjualan->id,
            'poin' => -8,
            'keterangan' => 'Pakai poin order '.$penjualan->no_invoice,
        ]);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Poin digunakan')
            ->assertSee('Rp 100.000')
            ->assertDontSee('- Rp 8.000')
            ->assertSee(urlencode('Poin digunakan: 8'));

        $this->actingAs($kasir)
            ->get(route('penjualans.printOrder', $penjualan))
            ->assertOk()
            ->assertJsonPath('data.poin_digunakan', 8)
            ->assertJsonPath('data.pelanggan.total_poin', 10);
    }

    public function test_redeem_cannot_exceed_owned_points(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir, 100000);
        $this->beriPoin($kasir, $pelanggan, 5);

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
                'poin_digunakan' => 9,
            ])
            ->assertRedirect(route('penjualans.create'))
            ->assertSessionHasErrors('poin_digunakan');

        $this->assertSame(0, Penjualan::query()->count());
        $this->assertSame(5, (int) $pelanggan->fresh()->totalPoin());
    }

    public function test_redeem_with_discount_only_discount_reduces_bill(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir, 10000);
        $this->beriPoin($kasir, $pelanggan, 20);
        $diskon = Diskon::create([
            'name' => 'Potongan 2rb',
            'tipe' => 'nominal',
            'nilai' => 2000,
            'is_active' => true,
        ]);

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
                'diskon_id' => $diskon->id,
                'poin_digunakan' => 8,
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();
        $this->assertEquals(2000, $penjualan->diskon_nominal);
        $this->assertEquals(0, $penjualan->poin_nominal);
        $this->assertEquals(8000, $penjualan->fresh(['details.layanan'])->totalHarga());
        $this->assertSame(12, (int) $pelanggan->fresh()->totalPoin());

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'booking',
                'start_at' => '2026-12-21 12:00:00',
                'end_at' => '2026-12-21 13:00:00',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
                'diskon_id' => $diskon->id,
                'poin_digunakan' => 9,
            ])
            ->assertRedirect();

        $this->assertSame(3, (int) $pelanggan->fresh()->totalPoin());
        $this->assertSame(2, Penjualan::query()->count());
    }

    public function test_completed_order_records_earned_and_used_points(): void
    {
        [$kasir, $cabang] = $this->makeUser(['show-pelanggans']);
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir, 100000);
        $this->beriPoin($kasir, $pelanggan, 18);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'completed',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
                'poin_digunakan' => 8,
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();

        $this->assertSame(21, (int) $pelanggan->fresh()->totalPoin());
        $this->assertDatabaseHas('pelanggan_poins', [
            'pelanggan_id' => $pelanggan->id,
            'penjualan_id' => $penjualan->id,
            'poin' => -8,
            'keterangan' => 'Pakai poin order '.$penjualan->no_invoice,
        ]);
        $this->assertDatabaseHas('pelanggan_poins', [
            'pelanggan_id' => $pelanggan->id,
            'penjualan_id' => $penjualan->id,
            'poin' => 11,
            'keterangan' => 'Poin dari order '.$penjualan->no_invoice,
        ]);

        $this->actingAs($kasir)
            ->get(route('pelanggans.show', $pelanggan))
            ->assertOk()
            ->assertSee('Riwayat Poin')
            ->assertSee('Pakai poin order '.$penjualan->no_invoice)
            ->assertSee('Poin dari order '.$penjualan->no_invoice)
            ->assertSee('-8')
            ->assertSee('+11');
    }

    public function test_cancelled_or_deleted_order_returns_points(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $pelanggan = $this->makePelanggan($kasir);
        $layanan = $this->makeLayanan($kasir, 100000);
        $this->beriPoin($kasir, $pelanggan, 10);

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
                'poin_digunakan' => 4,
            ])
            ->assertRedirect();

        $penjualan = Penjualan::query()->latest('id')->first();
        $this->assertSame(6, (int) $pelanggan->fresh()->totalPoin());

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->put(route('penjualans.update', $penjualan), [
                'pelanggan_id' => $pelanggan->id,
                'status' => 'cancelled',
                'start_at' => '2026-12-21 10:00:00',
                'end_at' => '2026-12-21 11:00:00',
                'details' => [
                    ['layanan_id' => $layanan->id],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(10, (int) $pelanggan->fresh()->totalPoin());
        $this->assertDatabaseHas('pelanggan_poins', [
            'pelanggan_id' => $pelanggan->id,
            'penjualan_id' => $penjualan->id,
            'poin' => 4,
            'keterangan' => 'Pengembalian poin order '.$penjualan->no_invoice,
        ]);
    }

    public function test_customer_page_shows_point_history(): void
    {
        [$kasir] = $this->makeUser(['show-pelanggans']);
        $pelanggan = $this->makePelanggan($kasir);
        $this->beriPoin($kasir, $pelanggan, 7);

        $this->actingAs($kasir)
            ->get(route('pelanggans.show', $pelanggan))
            ->assertOk()
            ->assertSee('Riwayat Poin')
            ->assertSee('+7')
            ->assertSee('Poin masuk');
    }

    /**
     * @param  list<string>  $extraPermissions
     * @return array{0: User, 1: Cabang}
     */
    private function makeUser(array $extraPermissions = []): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'kasir']);
        $permissions = array_merge([
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
            'delete-penjualans',
        ], $extraPermissions);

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

    private function beriPoin(User $user, Pelanggan $pelanggan, int $poin): void
    {
        $this->actingAs($user);

        PelangganPoin::create([
            'pelanggan_id' => $pelanggan->id,
            'poin' => $poin,
            'tanggal_dapat' => now(),
            'created_by' => $user->id,
        ]);
    }
}
