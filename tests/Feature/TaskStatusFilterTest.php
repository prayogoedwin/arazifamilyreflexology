<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Layanan\Layanan;
use App\Models\Layanan\LayananKategori;
use App\Models\Penjualan\Penjualan;
use App\Models\Penjualan\PenjualanDetail;
use App\Models\Penjualan\PenjualanPembayaran;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskStatusFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_index_shows_status_and_payment_filters(): void
    {
        [$user] = $this->makeViewer();

        $this->actingAs($user)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Status')
            ->assertSee('Pembayaran')
            ->assertSee('Semua Status')
            ->assertSee('Tanggal')
            ->assertSee('Semua tanggal')
            ->assertSee('Semua Cabang')
            ->assertSee('Belum Lunas')
            ->assertSee('In Progress')
            ->assertSee('Sisa Waktu')
            ->assertSee('Refresh');
    }

    public function test_task_table_shows_order_status_and_payment_state(): void
    {
        [$user, $cabang] = $this->makeViewer();
        $this->actingAs($user);

        $booking = $this->makeOrder($user, $cabang, 'booking', 100000);
        $progress = $this->makeOrder($user, $cabang, 'in_progress', 100000);
        $this->pay($user, $progress, 100000);

        $bookingTask = $this->makeTask($user, $cabang, $booking, 'Booking task');
        $progressTask = $this->makeTask($user, $cabang, $progress, 'Progress task');

        $rows = collect($this->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->json('data'));

        $bookingRow = $rows->firstWhere('id', $bookingTask->id);
        $progressRow = $rows->firstWhere('id', $progressTask->id);

        $this->assertStringContainsString('Booking', $bookingRow['status_order']);
        $this->assertStringContainsString('Belum Lunas', $bookingRow['status_bayar']);
        $this->assertStringContainsString('In Progress', $progressRow['status_order']);
        $this->assertStringContainsString('Lunas', $progressRow['status_bayar']);
        $this->assertStringNotContainsString('Belum Lunas', $progressRow['status_bayar']);
        $this->assertStringContainsString(route('penjualans.show', $booking).'#pembayaran', $bookingRow['status_bayar']);
        // $this->assertStringContainsString('target="_blank"', $bookingRow['status_bayar']); //sekarang tidak perlu ke tab baru
        $this->assertStringContainsString(route('penjualans.show', $progress).'#pembayaran', $progressRow['status_bayar']);
    }

    public function test_task_table_counts_remaining_time_only_for_in_progress_orders(): void
    {
        [$user, $cabang] = $this->makeViewer();
        $this->actingAs($user);
        $this->travelTo('2026-12-21 10:15:00');

        $booking = $this->makeOrder($user, $cabang, 'booking', 100000);
        $progress = $this->makeOrder($user, $cabang, 'in_progress', 100000);
        $completed = $this->makeOrder($user, $cabang, 'completed', 100000);

        $bookingTask = $this->makeTask($user, $cabang, $booking, 'Booking task');
        $progressTask = $this->makeTask($user, $cabang, $progress, 'Progress task');
        $completedTask = $this->makeTask($user, $cabang, $completed, 'Completed task');

        $rows = collect($this->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->json('data'));

        $this->assertSame('-', $rows->firstWhere('id', $bookingTask->id)['sisa_waktu']);
        $this->assertSame('-', $rows->firstWhere('id', $completedTask->id)['sisa_waktu']);
        $this->assertStringContainsString('00:45:00', $rows->firstWhere('id', $progressTask->id)['sisa_waktu']);
        $this->assertStringContainsString('data-sisa-end=', $rows->firstWhere('id', $progressTask->id)['sisa_waktu']);
    }

    public function test_task_table_shows_order_keterangan_for_every_task_of_the_same_order(): void
    {
        [$user, $cabang] = $this->makeViewer();
        $this->actingAs($user);

        $order = $this->makeOrder($user, $cabang, 'booking', 70000);
        $order->update(['keterangan' => 'Minta ruang lantai 2']);

        $first = $this->makeTask($user, $cabang, $order, 'Task ruang 1');
        $second = $this->makeTask($user, $cabang, $order, 'Task ruang 2');
        $first->update(['keterangan' => 'Task untuk Order #'.$order->no_invoice]);
        $second->update(['keterangan' => 'Task untuk Order #'.$order->no_invoice]);

        $rows = collect($this->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->json('data'));

        $this->assertSame('Minta ruang lantai 2', $rows->firstWhere('id', $first->id)['keterangan']);
        $this->assertSame('Minta ruang lantai 2', $rows->firstWhere('id', $second->id)['keterangan']);
        $this->assertStringNotContainsString('Task untuk Order', $rows->firstWhere('id', $first->id)['keterangan']);
    }

    public function test_order_show_page_has_payment_section_anchor(): void
    {
        [$user, $cabang] = $this->makeViewer();
        $this->actingAs($user);
        $order = $this->makeOrder($user, $cabang, 'booking', 50000);

        $this->get(route('penjualans.show', $order))
            ->assertOk()
            ->assertSee('id="pembayaran"', false)
            ->assertSee('Status Pembayaran');
    }

    public function test_task_table_filters_by_status_and_payment(): void
    {
        [$user, $cabang] = $this->makeViewer();
        $this->actingAs($user);

        $booking = $this->makeOrder($user, $cabang, 'booking', 80000);
        $completed = $this->makeOrder($user, $cabang, 'completed', 80000);
        $this->pay($user, $completed, 80000);
        $partial = $this->makeOrder($user, $cabang, 'in_progress', 80000);
        $this->pay($user, $partial, 20000);

        $bookingTask = $this->makeTask($user, $cabang, $booking, 'Booking');
        $completedTask = $this->makeTask($user, $cabang, $completed, 'Completed');
        $partialTask = $this->makeTask($user, $cabang, $partial, 'Partial');

        $bookingIds = $this->taskIds(['status' => 'booking']);
        $this->assertSame([$bookingTask->id], $bookingIds);

        $lunasIds = $this->taskIds(['pembayaran' => 'lunas']);
        $this->assertSame([$completedTask->id], $lunasIds);

        $belumIds = $this->taskIds(['pembayaran' => 'belum_lunas']);
        $this->assertEqualsCanonicalizing([$bookingTask->id, $partialTask->id], $belumIds);

        $combined = $this->taskIds([
            'status' => 'in_progress',
            'pembayaran' => 'belum_lunas',
        ]);
        $this->assertSame([$partialTask->id], $combined);
    }

    public function test_task_show_displays_status_and_payment(): void
    {
        [$user, $cabang] = $this->makeViewer();
        $this->actingAs($user);

        $order = $this->makeOrder($user, $cabang, 'completed', 50000);
        $task = $this->makeTask($user, $cabang, $order, 'Show task');

        $this->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Completed')
            ->assertSee('Belum Lunas');
    }

    /**
     * @return list<int>
     */
    private function taskIds(array $filters): array
    {
        return collect($this->getJson(route('tasks.indexTable', array_merge(['tanggal' => 'semua'], $filters)), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->json('data'))->pluck('id')->all();
    }

    /**
     * @return array{0: User, 1: Cabang}
     */
    private function makeViewer(): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'admin']);
        foreach (['view-tasks', 'show-tasks', 'show-penjualans'] as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }
        $user->roles()->attach($role->id);

        $cabang = Cabang::create([
            'name' => 'Arazi Tegal',
            'no_telp' => '08123456789',
            'kota' => 'Tegal',
            'alamat' => 'Jl. Contoh',
            'latitude' => -6.87,
            'longitude' => 109.12,
            'link_google_maps' => 'https://maps.example',
            'kode_cabang' => 'TGL',
            'created_by' => $user->id,
        ]);

        return [$user, $cabang];
    }

    private function makeOrder(User $user, Cabang $cabang, string $status, int $harga): Penjualan
    {
        $kategori = LayananKategori::create([
            'name' => 'REFLEXOLOGY '.$status.' '.$harga,
            'created_by' => $user->id,
        ]);
        $layanan = Layanan::create([
            'name' => 'Refleksi '.$status,
            'layanan_kategori_id' => $kategori->id,
            'harga' => $harga,
            'created_by' => $user->id,
        ]);

        $penjualan = Penjualan::create([
            'cabang_id' => $cabang->id,
            'status' => $status,
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 11:00:00',
            'created_by' => $user->id,
        ]);

        PenjualanDetail::create([
            'penjualan_id' => $penjualan->id,
            'layanan_id' => $layanan->id,
            'created_by' => $user->id,
        ]);

        return $penjualan->fresh(['details.layanan', 'penjualanPembayarans']);
    }

    private function pay(User $user, Penjualan $penjualan, int $nominal): void
    {
        PenjualanPembayaran::create([
            'penjualan_id' => $penjualan->id,
            'nominal' => $nominal,
            'metode' => 'cash',
            'created_by' => $user->id,
        ]);
    }

    private function makeTask(User $user, Cabang $cabang, Penjualan $penjualan, string $title): Task
    {
        return Task::create([
            'title' => $title,
            'keterangan' => 'Keterangan',
            'penjualan_id' => $penjualan->id,
            'cabang_id' => $cabang->id,
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 11:00:00',
            'created_by' => $user->id,
        ]);
    }
}
