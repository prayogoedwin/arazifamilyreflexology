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

class TaskPivotScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_supports_switching_rooms_and_therapists_per_service_window(): void
    {
        [$user, $cabang] = $this->makeAdmin();
        $this->actingAs($user);

        $roomA = $this->makeRoom($user, $cabang, 'Ruang A');
        $roomB = $this->makeRoom($user, $cabang, 'Ruang B');
        $terapisA = $this->makeTerapis($user, $cabang, 'Sari');
        $terapisB = $this->makeTerapis($user, $cabang, 'Dewi');

        $order = $this->makeOrder($user, $cabang, 'in_progress', '2026-12-21 10:00:00', '2026-12-21 12:00:00');
        $task = Task::create([
            'title' => 'Order Multi Layanan',
            'keterangan' => '2 layanan beda ruang & terapis',
            'penjualan_id' => $order->id,
            'cabang_id' => $cabang->id,
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 12:00:00',
            'created_by' => $user->id,
        ]);

        // Update task with room & therapist switching:
        // 10:00-11:00 Ruang A + Sari, 11:00-12:00 Ruang B + Dewi
        $this->put(route('tasks.update', $task), [
            'title' => $task->title,
            'keterangan' => $task->keterangan,
            'ruangs' => [
                ['id' => $roomA->id, 'start_at' => '2026-12-21T10:00', 'end_at' => '2026-12-21T11:00'],
                ['id' => $roomB->id, 'start_at' => '2026-12-21T11:00', 'end_at' => '2026-12-21T12:00'],
            ],
            'terapis' => [
                ['id' => $terapisA->id, 'start_at' => '2026-12-21T10:00', 'end_at' => '2026-12-21T11:00'],
                ['id' => $terapisB->id, 'start_at' => '2026-12-21T11:00', 'end_at' => '2026-12-21T12:00'],
            ],
        ])->assertRedirect(route('tasks.index'));

        $task->refresh()->load(['taskRuangs', 'taskTerapis']);
        $this->assertCount(2, $task->taskRuangs);
        $this->assertCount(2, $task->taskTerapis);

        // Another task CAN book Ruang A and Sari from 11:00 to 12:00 because they are only used 10:00-11:00!
        $secondTask = Task::create([
            'title' => 'Order Kedua',
            'keterangan' => 'Pakai Ruang A setelah pindah',
            'cabang_id' => $cabang->id,
            'start_at' => '2026-12-21 11:00:00',
            'end_at' => '2026-12-21 12:00:00',
            'created_by' => $user->id,
        ]);

        $this->put(route('tasks.update', $secondTask), [
            'title' => $secondTask->title,
            'keterangan' => $secondTask->keterangan,
            'ruangs' => [
                ['id' => $roomA->id, 'start_at' => '2026-12-21T11:00', 'end_at' => '2026-12-21T12:00'],
            ],
            'terapis' => [
                ['id' => $terapisA->id, 'start_at' => '2026-12-21T11:00', 'end_at' => '2026-12-21T12:00'],
            ],
        ])->assertRedirect(route('tasks.index'));

        // A third task CANNOT book Ruang A from 10:30 to 11:00 (overlaps first task's Ruang A slot)
        $thirdTask = Task::create([
            'title' => 'Order Bentrok',
            'keterangan' => 'Bentrok',
            'cabang_id' => $cabang->id,
            'created_by' => $user->id,
        ]);

        $this->from(route('tasks.edit', $thirdTask))
            ->put(route('tasks.update', $thirdTask), [
                'title' => $thirdTask->title,
                'keterangan' => $thirdTask->keterangan,
                'ruangs' => [
                    ['id' => $roomA->id, 'start_at' => '2026-12-21T10:30', 'end_at' => '2026-12-21T11:00'],
                ],
                'terapis' => [],
            ])
            ->assertRedirect(route('tasks.edit', $thirdTask))
            ->assertSessionHasErrors(['ruangs']);

        // Check dashboard at 11:30 -> Ruang A & Sari are busy on secondTask (11:00-12:00), Ruang B & Dewi busy on first task (11:00-12:00)
        // Check timelineData -> Ruang A has 2 separate bars (10:00-11:00 and 11:00-12:00), Ruang B has 1 bar (11:00-12:00)
        $timeline = $this->getJson(route('tasks-dashboard.timeline-data', [
            'date' => '2026-12-21',
            'cabang_id' => $cabang->id,
        ]))->assertOk()->json();

        $this->assertCount(3, $timeline['tasks']);
        $roomATasks = collect($timeline['tasks'])->filter(fn ($t) => $t['rooms'][0]['id'] === $roomA->id)->values();
        $roomBTasks = collect($timeline['tasks'])->filter(fn ($t) => $t['rooms'][0]['id'] === $roomB->id)->values();
        $this->assertCount(2, $roomATasks);
        $this->assertCount(1, $roomBTasks);
        $this->assertSame(['Sari'], $roomATasks[0]['terapis']);
        $this->assertSame(['Dewi'], $roomBTasks[0]['terapis']);

        // Check show page displays pivot start_at & end_at
        $this->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Ruang A')
            ->assertSee('Ruang B')
            ->assertSee('Sari')
            ->assertSee('Dewi')
            ->assertSee('2026-12-21 10:00')
            ->assertSee('2026-12-21 11:00')
            ->assertSee('2026-12-21 12:00');
    }

    public function test_create_and_edit_views_hide_main_task_time_inputs_and_render_pivot_time_inputs(): void
    {
        [$user, $cabang] = $this->makeAdmin();
        $this->actingAs($user);

        $task = Task::create([
            'title' => 'Task UI Check',
            'keterangan' => 'Cek view',
            'cabang_id' => $cabang->id,
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 11:00:00',
            'created_by' => $user->id,
        ]);

        $this->get(route('tasks.create'))
            ->assertOk()
            ->assertDontSee('name="start_at"', false)
            ->assertDontSee('name="end_at"', false)
            ->assertSee('ruangs[${index}][start_at]', false)
            ->assertSee('terapis[${index}][start_at]', false);

        $this->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertDontSee('name="start_at"', false)
            ->assertDontSee('name="end_at"', false)
            ->assertSee('ruangs[${index}][start_at]', false)
            ->assertSee('terapis[${index}][start_at]', false);
    }

    public function test_dashboard_room_and_therapist_tables_use_pivot_schedule_times(): void
    {
        [$user, $cabang] = $this->makeAdmin();
        $this->actingAs($user);

        $roomA = $this->makeRoom($user, $cabang, 'Ruang A');
        $roomB = $this->makeRoom($user, $cabang, 'Ruang B');
        $terapisA = $this->makeTerapis($user, $cabang, 'Sari');
        $terapisB = $this->makeTerapis($user, $cabang, 'Dewi');

        $order = $this->makeOrder($user, $cabang, 'in_progress', '2026-12-21 10:00:00', '2026-12-21 12:00:00');
        $task = Task::create([
            'title' => 'Order Pindah Ruang',
            'keterangan' => 'Pindah ruang',
            'penjualan_id' => $order->id,
            'cabang_id' => $cabang->id,
            'start_at' => '2026-12-21 10:00:00',
            'end_at' => '2026-12-21 12:00:00',
            'created_by' => $user->id,
        ]);

        $task->taskRuangs()->createMany([
            ['ruang_id' => $roomA->id, 'start_at' => '2026-12-21 10:00:00', 'end_at' => '2026-12-21 11:00:00'],
            ['ruang_id' => $roomB->id, 'start_at' => '2026-12-21 11:00:00', 'end_at' => '2026-12-21 12:00:00'],
        ]);
        $task->taskTerapis()->createMany([
            ['terapis_id' => $terapisA->id, 'start_at' => '2026-12-21 10:00:00', 'end_at' => '2026-12-21 11:00:00'],
            ['terapis_id' => $terapisB->id, 'start_at' => '2026-12-21 11:00:00', 'end_at' => '2026-12-21 12:00:00'],
        ]);

        // At 11:30:
        // Ruang A (10:00-11:00) -> booked (not busy!), Ruang B (11:00-12:00) -> busy
        // Sari (10:00-11:00) -> available (finished!), Dewi (11:00-12:00) -> busy
        $this->travelTo('2026-12-21 11:30:00');

        $roomRows = collect($this->getJson(route('dashboard.ruang-table', [
            'tanggal' => '2026-12-21',
            'cabangId' => $cabang->id,
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('data'));

        $this->assertSame('booked', $roomRows->firstWhere('id', $roomA->id)['status']);
        $this->assertSame('10:00', $roomRows->firstWhere('id', $roomA->id)['mulai']);
        $this->assertSame('11:00', $roomRows->firstWhere('id', $roomA->id)['selesai']);

        $this->assertSame('busy', $roomRows->firstWhere('id', $roomB->id)['status']);
        $this->assertSame('11:00', $roomRows->firstWhere('id', $roomB->id)['mulai']);
        $this->assertSame('12:00', $roomRows->firstWhere('id', $roomB->id)['selesai']);

        $terapisRows = collect($this->getJson(route('dashboard.terapis-table', [
            'tanggal' => '2026-12-21',
            'cabangId' => $cabang->id,
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('data'));

        $this->assertSame('available', $terapisRows->firstWhere('id', $terapisA->id)['status']);
        $this->assertSame('10:00', $terapisRows->firstWhere('id', $terapisA->id)['mulai']);
        $this->assertSame('11:00', $terapisRows->firstWhere('id', $terapisA->id)['selesai']);

        $this->assertSame('busy', $terapisRows->firstWhere('id', $terapisB->id)['status']);
        $this->assertSame('11:00', $terapisRows->firstWhere('id', $terapisB->id)['mulai']);
        $this->assertSame('12:00', $terapisRows->firstWhere('id', $terapisB->id)['selesai']);
    }

    /**
     * @return array{0: User, 1: Cabang}
     */
    private function makeAdmin(): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'owner']);
        foreach (['view-dashboard', 'view-tasks', 'create-tasks', 'edit-tasks', 'show-tasks'] as $permissionName) {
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

    private function makeOrder(User $user, Cabang $cabang, string $status, string $start, string $end): Penjualan
    {
        return Penjualan::create([
            'cabang_id' => $cabang->id,
            'no_invoice' => 'INV-'.$start,
            'status' => $status,
            'start_at' => $start,
            'end_at' => $end,
            'created_by' => $user->id,
        ]);
    }
}
