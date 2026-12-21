<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Pelanggan\PelangganPoin;
use App\Models\Penjualan\Penjualan;
use App\Models\Penjualan\PenjualanDetail;
use App\Models\Penjualan\PenjualanPembayaran;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenjualanCompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_button_hidden_when_payment_is_not_lunas(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $penjualan = $this->makeOrder($kasir, $cabang);
        $this->bayar($penjualan, 50000);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Kurang')
            ->assertDontSee(route('penjualans.complete', $penjualan), false);
    }

    public function test_complete_button_visible_when_payment_is_lunas(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $penjualan = $this->makeOrder($kasir, $cabang);
        $this->bayar($penjualan, 100000);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee(route('penjualans.complete', $penjualan), false)
            ->assertSee('Complete');
    }

    public function test_complete_button_hidden_after_order_is_completed(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $penjualan = $this->makeOrder($kasir, $cabang, 'completed');
        $this->bayar($penjualan, 100000);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee(route('penjualans.complete', $penjualan), false);
    }

    public function test_complete_rejected_when_payment_is_not_lunas(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $penjualan = $this->makeOrder($kasir, $cabang);
        $this->bayar($penjualan, 50000);

        $this->actingAs($kasir)
            ->post(route('penjualans.complete', $penjualan))
            ->assertRedirect(route('penjualans.show', $penjualan).'#pembayaran')
            ->assertSessionHas('error');

        $this->assertSame('booking', $penjualan->fresh()->status);
    }

    public function test_complete_sets_status_and_awards_points_once(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $penjualan = $this->makeOrder($kasir, $cabang);
        $this->bayar($penjualan, 100000);

        $this->actingAs($kasir)
            ->post(route('penjualans.complete', $penjualan))
            ->assertRedirect(route('penjualans.show', $penjualan).'#pembayaran')
            ->assertSessionHas('success');

        $this->assertSame('completed', $penjualan->fresh()->status);
        $this->assertDatabaseHas('pelanggan_poins', [
            'pelanggan_id' => $penjualan->pelanggan_id,
            'penjualan_id' => $penjualan->id,
            'poin' => 11,
            'keterangan' => 'Poin dari order '.$penjualan->fresh()->no_invoice,
        ]);

        $this->actingAs($kasir)
            ->post(route('penjualans.complete', $penjualan->fresh()))
            ->assertRedirect(route('penjualans.show', $penjualan).'#pembayaran');

        $this->assertSame(1, PelangganPoin::query()->where('penjualan_id', $penjualan->id)->count());
    }

    public function test_complete_rejected_for_cancelled_order(): void
    {
        [$kasir, $cabang] = $this->makeUser();
        $penjualan = $this->makeOrder($kasir, $cabang, 'cancelled');
        $this->bayar($penjualan, 100000);

        $this->actingAs($kasir)
            ->post(route('penjualans.complete', $penjualan))
            ->assertRedirect(route('penjualans.show', $penjualan).'#pembayaran')
            ->assertSessionHas('error');

        $this->assertSame('cancelled', $penjualan->fresh()->status);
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

    private function makeOrder(User $user, Cabang $cabang, string $status = 'booking'): Penjualan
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
            'poin' => 11,
            'created_by' => $user->id,
        ]);

        $pelanggan = Pelanggan::create([
            'name' => 'Agus Setiawan',
            'no_telp' => '08123456789',
            'created_by' => $user->id,
        ]);

        $penjualan = Penjualan::create([
            'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id,
            'status' => $status,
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

    private function bayar(Penjualan $penjualan, int $nominal): void
    {
        PenjualanPembayaran::create([
            'penjualan_id' => $penjualan->id,
            'nominal' => $nominal,
            'metode' => 'cash',
        ]);
    }
}
