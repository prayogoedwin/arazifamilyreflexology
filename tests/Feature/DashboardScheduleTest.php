<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Penjualan\Penjualan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_dashboard_uses_their_branch_and_shows_booking_without_room(): void
    {
        [$kasir, $cabangA, $cabangB] = $this->makeBranchUsers();
        $this->actingAs($kasir);
        $roomA = $this->makeRoom($kasir, $cabangA, 'Ruang A');
        $this->makeRoom($kasir, $cabangB, 'Ruang B');
        $terapis = $this->makeTerapis($kasir, $cabangA, 'Hulk');

        $booking = $this->makeBooking($kasir, $cabangA, 'booking', '2026-12-21 20:00:00', '2026-12-21 21:30:00');
        $task = Task::create([
            'title' => 'P202612#5 #Ahmad Subhan',
            'keterangan' => 'Booking tanpa ruang',
            'penjualan_id' => $booking->id,
            'cabang_id' => $cabangA->id,
            'start_at' => '2026-12-21 20:00:00',
            'end_at' => '2026-12-21 21:30:00',
            'created_by' => $kasir->id,
        ]);
        $task->terapis()->sync([$terapis->id]);

        $other = $this->makeBooking($kasir, $cabangB, 'booking', '2026-12-21 10:00:00', '2026-12-21 11:00:00');
        Task::create([
            'title' => 'Cabang lain',
            'cabang_id' => $cabangB->id,
            'penjualan_id' => $other->id,
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 11:00:00',
            'created_by' => $kasir->id,
        ]);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->get(route('dashboard', ['tanggal' => '2026-12-21']))
            ->assertOk()
            ->assertSee('Cabang A')
            ->assertDontSee('Semua Cabang');

        $timeline = $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->getJson(route('tasks-dashboard.timeline-data', [
                'date' => '2026-12-21',
                'cabang_id' => $cabangB->id,
            ]))
            ->assertOk()
            ->json();

        $this->assertSame(['Ruang A', 'Belum ada ruang'], collect($timeline['rooms'])->pluck('name')->all());
        $this->assertCount(1, $timeline['tasks']);
        $this->assertSame('P202612#5 #Ahmad Subhan', $timeline['tasks'][0]['title']);
        $this->assertSame('unassigned', $timeline['tasks'][0]['rooms'][0]['id']);
        $this->assertSame(['Hulk'], $timeline['tasks'][0]['terapis']);
        $this->assertFalse(collect($timeline['rooms'])->contains(fn ($room) => $room['name'] === 'Ruang B'));
        $this->assertSame($roomA->id, $timeline['rooms'][0]['id']);
    }

    public function test_owner_can_filter_dashboard_by_branch(): void
    {
        [$owner, $cabangA, $cabangB] = $this->makeBranchUsers('owner');
        $this->makeRoom($owner, $cabangA, 'Ruang A');
        $this->makeRoom($owner, $cabangB, 'Ruang B');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Semua Cabang')
            ->assertSee('Cabang A')
            ->assertSee('Cabang B');

        $timeline = $this->actingAs($owner)
            ->getJson(route('tasks-dashboard.timeline-data', [
                'date' => '2026-12-21',
                'cabang_id' => $cabangB->id,
            ]))
            ->assertOk()
            ->json();

        $this->assertSame(['Ruang B'], collect($timeline['rooms'])->pluck('name')->all());
    }

    public function test_admin_cabang_dashboard_is_locked_to_assigned_branch(): void
    {
        [$admin, $cabangA] = $this->makeBranchUsers('admin');

        $this->actingAs($admin)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cabang A')
            ->assertDontSee('Semua Cabang');
    }

    public function test_therapist_table_counts_bookings_for_the_selected_date(): void
    {
        [$kasir, $cabangA] = $this->makeBranchUsers();
        $this->actingAs($kasir);
        $terapis = $this->makeTerapis($kasir, $cabangA, 'Hulk');
        $booking = $this->makeBooking($kasir, $cabangA, 'booking', '2026-12-21 20:00:00', '2026-12-21 21:30:00');
        $task = Task::create([
            'title' => 'Booking terapis',
            'penjualan_id' => $booking->id,
            'cabang_id' => $cabangA->id,
            'start_at' => '2026-12-21 20:00:00',
            'end_at' => '2026-12-21 21:30:00',
            'created_by' => $kasir->id,
        ]);
        $task->terapis()->sync([$terapis->id]);

        $this->travelTo('2026-12-21 19:30:00');

        $row = collect($this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->getJson(route('dashboard.terapis-table', [
                'tanggal' => '2026-12-21',
                'cabangId' => $cabangA->id,
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->json('data'))->firstWhere('id', $terapis->id);

        $this->assertSame('booked', $row['status']);
        $this->assertSame('20:00', $row['mulai']);
        $this->assertSame('21:30', $row['selesai']);

        $this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->get(route('dashboard', ['tanggal' => '2026-12-21']))
            ->assertOk()
            ->assertSee('Hulk')
            ->assertSee('20:00')
            ->assertSee('21:30')
            ->assertSee('Belum ada ruang');
    }

    public function test_room_table_shows_upcoming_booking_on_selected_date(): void
    {
        [$kasir, $cabangA] = $this->makeBranchUsers();
        $room = $this->makeRoom($kasir, $cabangA, 'Ruang A');
        $booking = $this->makeBooking($kasir, $cabangA, 'booking', '2026-12-21 20:00:00', '2026-12-21 21:30:00');
        $task = Task::create([
            'title' => 'Booking ruang',
            'penjualan_id' => $booking->id,
            'cabang_id' => $cabangA->id,
            'start_at' => '2026-12-21 20:00:00',
            'end_at' => '2026-12-21 21:30:00',
            'created_by' => $kasir->id,
        ]);
        $task->ruangs()->sync([$room->id]);

        $this->travelTo('2026-12-21 19:30:00');

        $row = collect($this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->getJson(route('dashboard.ruang-table', [
                'tanggal' => '2026-12-21',
                'cabangId' => $cabangA->id,
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->json('data'))->firstWhere('id', $room->id);

        $this->assertSame('booked', $row['status']);
        $this->assertSame('20:00', $row['mulai']);
        $this->assertSame('21:30', $row['selesai']);
    }

    /**
     * @return array{0: User, 1: Cabang, 2?: Cabang}
     */
    private function makeBranchUsers(string $roleName = 'kasir'): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => $roleName]);
        foreach (['view-dashboard', 'view-tasks'] as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }
        $user->roles()->attach($role->id);

        $cabangA = Cabang::create([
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
        $cabangB = Cabang::create([
            'name' => 'Cabang B',
            'no_telp' => '08123456780',
            'kota' => 'Slawi',
            'alamat' => 'Jl. Contoh 2',
            'latitude' => -6.98,
            'longitude' => 109.13,
            'link_google_maps' => 'https://maps.example/slawi',
            'kode_cabang' => 'SLW',
            'created_by' => $user->id,
        ]);

        if ($roleName !== 'owner') {
            $user->cabangs()->attach($cabangA->id);
        }

        return [$user, $cabangA, $cabangB];
    }

    public function test_therapist_table_statuses_and_filters(): void
    {
        [$kasir, $cabangA] = $this->makeBranchUsers();
        $this->actingAs($kasir);

        $available = $this->makeTerapis($kasir, $cabangA, 'Ready Free');
        $busy = $this->makeTerapis($kasir, $cabangA, 'Ready Busy');
        $booked = $this->makeTerapis($kasir, $cabangA, 'Ready Booked');
        $notReady = Terapis::create([
            'cabang_id' => $cabangA->id,
            'name' => 'Off Duty',
            'nik' => fake()->numerify('############'),
            'alamat' => 'Jl. Contoh',
            'status' => 'Not Ready',
            'created_by' => $kasir->id,
        ]);

        // Past task earlier today should still make Ready Free "available"
        $pastBooking = $this->makeBooking($kasir, $cabangA, 'completed', '2026-12-21 09:00:00', '2026-12-21 10:00:00');
        $pastTask = Task::create([
            'title' => 'Past task',
            'penjualan_id' => $pastBooking->id,
            'cabang_id' => $cabangA->id,
            'start_at' => '2026-12-21 09:00:00',
            'end_at' => '2026-12-21 10:00:00',
            'created_by' => $kasir->id,
        ]);
        $pastTask->terapis()->sync([$available->id]);

        // Active task now -> "busy"
        $activeBooking = $this->makeBooking($kasir, $cabangA, 'in_progress', '2026-12-21 13:00:00', '2026-12-21 14:30:00');
        $activeTask = Task::create([
            'title' => 'Active task',
            'penjualan_id' => $activeBooking->id,
            'cabang_id' => $cabangA->id,
            'start_at' => '2026-12-21 13:00:00',
            'end_at' => '2026-12-21 14:30:00',
            'created_by' => $kasir->id,
        ]);
        $activeTask->terapis()->sync([$busy->id]);

        // Upcoming task later today -> "booked"
        $upcomingBooking = $this->makeBooking($kasir, $cabangA, 'booking', '2026-12-21 16:00:00', '2026-12-21 17:00:00');
        $upcomingTask = Task::create([
            'title' => 'Upcoming task',
            'penjualan_id' => $upcomingBooking->id,
            'cabang_id' => $cabangA->id,
            'start_at' => '2026-12-21 16:00:00',
            'end_at' => '2026-12-21 17:00:00',
            'created_by' => $kasir->id,
        ]);
        $upcomingTask->terapis()->sync([$booked->id]);

        $this->travelTo('2026-12-21 13:30:00');

        $rows = collect($this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->getJson(route('dashboard.terapis-table', [
                'tanggal' => '2026-12-21',
                'cabangId' => $cabangA->id,
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->json('data'));

        $this->assertSame('available', $rows->firstWhere('id', $available->id)['status']);
        $this->assertSame('busy', $rows->firstWhere('id', $busy->id)['status']);
        $this->assertSame('booked', $rows->firstWhere('id', $booked->id)['status']);
        $this->assertSame('not ready', $rows->firstWhere('id', $notReady->id)['status']);

        foreach ([
            'available' => [$available->id],
            'busy' => [$busy->id],
            'booked' => [$booked->id],
            'not_ready' => [$notReady->id],
        ] as $filter => $expectedIds) {
            $filteredIds = collect($this->actingAs($kasir)
                ->withSession(['selected_cabang_id' => $cabangA->id])
                ->getJson(route('dashboard.terapis-table', [
                    'tanggal' => '2026-12-21',
                    'cabangId' => $cabangA->id,
                    'status' => $filter,
                ]), [
                    'X-Requested-With' => 'XMLHttpRequest',
                ])
                ->assertOk()
                ->json('data'))
                ->pluck('id')
                ->all();

            $this->assertSame($expectedIds, $filteredIds);
        }

        $filteredByTerapis = collect($this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->getJson(route('dashboard.terapis-table', [
                'tanggal' => '2026-12-21',
                'cabangId' => $cabangA->id,
                'terapis_id' => $booked->id,
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->json('data'))
            ->pluck('id')
            ->all();

        $this->assertSame([$booked->id], $filteredByTerapis);

        $roomA = $this->makeRoom($kasir, $cabangA, 'Ruang Satu');
        $this->makeRoom($kasir, $cabangA, 'Ruang Dua');

        $filteredByRuang = collect($this->actingAs($kasir)
            ->withSession(['selected_cabang_id' => $cabangA->id])
            ->getJson(route('dashboard.ruang-table', [
                'tanggal' => '2026-12-21',
                'cabangId' => $cabangA->id,
                'ruang_id' => $roomA->id,
            ]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->json('data'))
            ->pluck('id')
            ->all();

        $this->assertSame([$roomA->id], $filteredByRuang);
    }

    private function makeRoom(User $user, Cabang $cabang, string $name): Ruang
    {
        return Ruang::create([
            'cabang_id' => $cabang->id,
            'name' => $name,
            'kelas' => 'Regular',
            'created_by' => $user->id,
        ]);
    }

    private function makeTerapis(User $user, Cabang $cabang, string $name): Terapis
    {
        return Terapis::create([
            'cabang_id' => $cabang->id,
            'name' => $name,
            'nik' => fake()->numerify('############'),
            'alamat' => 'Jl. Contoh',
            'status' => 'Ready',
            'created_by' => $user->id,
        ]);
    }

    private function makeBooking(User $user, Cabang $cabang, string $status, string $start, string $end): Penjualan
    {
        return Penjualan::create([
            'cabang_id' => $cabang->id,
            'no_invoice' => 'P'.$cabang->id.$start,
            'status' => $status,
            'start_at' => $start,
            'end_at' => $end,
            'created_by' => $user->id,
        ]);
    }
}
