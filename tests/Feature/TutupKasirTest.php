<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\ModalHarian;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Penjualan\Penjualan;
use App\Models\Penjualan\PenjualanDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\Terapis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class TutupKasirTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_requires_method_and_shows_status(): void
    {
        [$kasir, $cabang] = $this->makeKasir();
        $penjualan = $this->makeOrder($kasir, $cabang, 100000);

        $this->actingAs($kasir)
            ->post(route('penjualans.storePembayaran', $penjualan), [
                'nominal' => 50000,
            ])
            ->assertSessionHasErrors('metode');

        $this->actingAs($kasir)
            ->post(route('penjualans.storePembayaran', $penjualan), [
                'nominal' => 50000,
                'metode' => 'qris',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penjualan_pembayarans', [
            'penjualan_id' => $penjualan->id,
            'nominal' => 50000,
            'metode' => 'qris',
        ]);

        $this->actingAs($kasir)
            ->get(route('penjualans.show', $penjualan))
            ->assertOk()
            ->assertSee('Kurang')
            ->assertSee('QRIS')
            ->assertSee('Metode Pembayaran');
    }

    public function test_first_payment_on_order_requires_method(): void
    {
        [$kasir, $cabang] = $this->makeKasir();
        $layanan = $this->makeLayanan($kasir, 100000);
        $pelanggan = $this->makePelanggan($kasir);

        $payload = [
            'pelanggan_id' => $pelanggan->id,
            'status' => 'booking',
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 11:00:00',
            'details' => [
                ['layanan_id' => $layanan->id],
            ],
            'pembayaran_pertama' => 40000,
        ];

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), $payload)
            ->assertSessionHasErrors('metode_pembayaran');

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('penjualans.store'), $payload + ['metode_pembayaran' => 'debit'])
            ->assertRedirect();

        $this->assertDatabaseHas('penjualan_pembayarans', [
            'nominal' => 40000,
            'metode' => 'debit',
        ]);
    }

    public function test_kasir_can_save_modal_and_see_close_totals(): void
    {
        [$kasir, $cabang] = $this->makeKasir();
        $penjualan = $this->makeOrder($kasir, $cabang, 110000);

        $this->actingAs($kasir);
        $penjualan->penjualanPembayarans()->create(['nominal' => 50000, 'metode' => 'cash']);
        $penjualan->penjualanPembayarans()->create(['nominal' => 60000, 'metode' => 'transfer']);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->post(route('tutup-kasir.modal'), [
                'tanggal' => now()->toDateString(),
                'modal' => 200000,
            ])
            ->assertRedirect(route('tutup-kasir.index', ['tanggal' => now()->toDateString()]));

        $this->assertDatabaseHas('modal_harians', [
            'cabang_id' => $cabang->id,
            'modal' => 200000,
        ]);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.index'))
            ->assertOk()
            ->assertSee('Transaksi Harian')
            ->assertSee('Cabang A')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 60.000')
            ->assertSee('Rp 110.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Salin untuk WA')
            ->assertSee('Rekap + detail lengkap')
            ->assertSee('No HP')
            ->assertSee('08111111111')
            ->assertSee('Refleksi 90')
            ->assertSee('Belum ada terapis')
            ->assertDontSee('Pilih cabang');

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.cetak'))
            ->assertOk()
            ->assertSee('Kas Tunai')
            ->assertSee('Rp 250.000')
            ->assertDontSee('No HP');
    }

    public function test_print_pdf_and_excel_support_recap_modes(): void
    {
        [$kasir, $cabang] = $this->makeKasir();
        $penjualan = $this->makeOrder($kasir, $cabang, 110000);
        $terapis = Terapis::create([
            'cabang_id' => $cabang->id,
            'name' => 'Siti Aminah',
            'nik' => '3374010101010001',
            'alamat' => 'Jl. Terapis',
            'status' => 'active',
        ]);
        $task = Task::create([
            'title' => 'Refleksi',
            'penjualan_id' => $penjualan->id,
            'cabang_id' => $cabang->id,
            'start_at' => now(),
            'end_at' => now()->addHour(),
        ]);
        $task->terapis()->attach($terapis->id);

        $this->actingAs($kasir);
        $penjualan->penjualanPembayarans()->create(['nominal' => 50000, 'metode' => 'cash']);

        $query = ['tanggal' => now()->toDateString()];

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.index'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('08111111111')
            ->assertSee('Refleksi 90');

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.cetak', $query + ['mode' => 'rekap']))
            ->assertOk()
            ->assertSee('Total Pendapatan')
            ->assertDontSee($penjualan->no_invoice)
            ->assertDontSee('Siti Aminah');

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.cetak', $query + ['mode' => 'simple']))
            ->assertOk()
            ->assertSee($penjualan->no_invoice)
            ->assertDontSee('Siti Aminah');

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.cetak', $query + ['mode' => 'lengkap']))
            ->assertOk()
            ->assertSee('No HP')
            ->assertSee('08111111111')
            ->assertSee('Refleksi 90')
            ->assertSee('Siti Aminah');

        $pdf = $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.pdf', $query + ['mode' => 'lengkap']));

        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.excel', $query + ['mode' => 'lengkap']));

        $excel->assertOk();
        $sheet = IOFactory::load($excel->getFile()->getPathname())->getActiveSheet()->toArray();
        $flat = collect($sheet)->flatten()->filter()->implode(' ');
        $this->assertStringContainsString('Siti Aminah', $flat);
        $this->assertStringContainsString('08111111111', $flat);
        $this->assertStringContainsString('Refleksi 90', $flat);
        $this->assertEquals(0, $sheet[5][1]);

        $excelRekap = $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabang->id])
            ->get(route('tutup-kasir.excel', $query + ['mode' => 'rekap']));
        $rekapSheet = IOFactory::load($excelRekap->getFile()->getPathname())->getActiveSheet()->toArray();
        $rekapFlat = collect($rekapSheet)->flatten()->filter()->implode(' ');
        $this->assertStringContainsString('Kas Tunai', $rekapFlat);
        $this->assertStringNotContainsString('Siti Aminah', $rekapFlat);
    }

    public function test_owner_must_select_branch_and_sees_only_that_branch(): void
    {
        [$owner, $cabangA, $cabangB] = $this->makeOwner();
        $orderA = $this->makeOrder($owner, $cabangA, 100000);
        $orderB = $this->makeOrder($owner, $cabangB, 80000);

        $this->actingAs($owner);
        $orderA->penjualanPembayarans()->create(['nominal' => 100000, 'metode' => 'cash']);
        $orderB->penjualanPembayarans()->create(['nominal' => 80000, 'metode' => 'qris']);

        ModalHarian::create([
            'cabang_id' => $cabangA->id,
            'tanggal' => now()->toDateString(),
            'modal' => 150000,
        ]);

        $this->actingAs($owner)
            ->get(route('tutup-kasir.index'))
            ->assertOk()
            ->assertSee('Pilih cabang untuk melihat transaksi harian.')
            ->assertDontSee('Rp 100.000');

        $this->actingAs($owner)
            ->get(route('tutup-kasir.index', ['cabang' => $cabangA->id]))
            ->assertOk()
            ->assertSee('Cabang A')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 100.000')
            ->assertDontSee('Rp 80.000');
    }

    public function test_kasir_cannot_see_another_branch_payments(): void
    {
        [$kasir, $cabangA, $cabangB] = $this->makeKasir();
        $other = $this->makeOrder($kasir, $cabangB, 70000);

        $this->actingAs($kasir);
        $other->penjualanPembayarans()->create(['nominal' => 70000, 'metode' => 'debit']);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->get(route('tutup-kasir.index', ['cabang' => $cabangB->id]))
            ->assertOk()
            ->assertSee('Cabang A')
            ->assertDontSee('Cabang B')
            ->assertDontSee('Rp 70.000');
    }

    /**
     * @return array{0: User, 1: Cabang, 2: Cabang}
     */
    private function makeKasir(): array
    {
        return $this->makeUser('kasir', [
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
            'view-tutup-kasir',
            'edit-tutup-kasir',
            'view-tasks',
        ], true);
    }

    /**
     * @return array{0: User, 1: Cabang, 2: Cabang}
     */
    private function makeOwner(): array
    {
        return $this->makeUser('owner', [
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
            'view-tutup-kasir',
            'edit-tutup-kasir',
            'view-tasks',
        ], false);
    }

    /**
     * @param  list<string>  $permissions
     * @return array{0: User, 1: Cabang, 2: Cabang}
     */
    private function makeUser(string $roleName, array $permissions, bool $assignCabang): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => $roleName]);
        foreach ($permissions as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }
        $user->roles()->attach($role->id);

        $cabangA = $this->makeCabang($user, 'Cabang A', 'TGA');
        $cabangB = $this->makeCabang($user, 'Cabang B', 'SLW');

        if ($assignCabang) {
            $user->cabangs()->attach($cabangA->id);
        }

        return [$user, $cabangA, $cabangB];
    }

    private function makeCabang(User $user, string $name, string $code): Cabang
    {
        return Cabang::create([
            'name' => $name,
            'no_telp' => '08123456789',
            'kota' => 'Tegal',
            'alamat' => 'Jl. Contoh',
            'latitude' => -6.87,
            'longitude' => 109.12,
            'link_google_maps' => 'https://maps.example',
            'kode_cabang' => $code,
            'created_by' => $user->id,
        ]);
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
