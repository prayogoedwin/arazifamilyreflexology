<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_page_marks_busy_room_and_therapist(): void
    {
        [$user, $cabang] = $this->makeEditor();
        $this->actingAs($user);
        $roomA = $this->makeRoom($user, $cabang, 'Ruang A');
        $roomB = $this->makeRoom($user, $cabang, 'Ruang B');
        $terapisA = $this->makeTerapis($user, $cabang, 'Sari');
        $terapisB = $this->makeTerapis($user, $cabang, 'Dewi');

        $busyTask = $this->makeTask($user, $cabang, '2026-12-21 18:00:00', '2026-12-21 19:00:00');
        $busyTask->ruangs()->sync([$roomA->id]);
        $busyTask->terapis()->sync([$terapisA->id]);

        $task = $this->makeTask($user, $cabang, '2026-12-21 18:30:00', '2026-12-21 19:30:00');

        $this->actingAs($user)
            ->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee('Ruang A')
            ->assertSee('Sari');

        $this->actingAs($user)
            ->getJson(route('tasks.availability', [
                'object' => $task->id,
                'start_at' => '2026-12-21 18:30:00',
                'end_at' => '2026-12-21 19:30:00',
                'room_count' => 1,
            ]))
            ->assertOk()
            ->assertJsonFragment(['id' => $roomA->id, 'busy' => true])
            ->assertJsonFragment(['id' => $roomB->id, 'busy' => false])
            ->assertJsonFragment(['id' => $terapisA->id, 'busy' => true])
            ->assertJsonFragment(['id' => $terapisB->id, 'busy' => false]);
    }

    public function test_update_rejects_busy_room_and_therapist(): void
    {
        [$user, $cabang] = $this->makeEditor();
        $this->actingAs($user);
        $room = $this->makeRoom($user, $cabang, 'Ruang A');
        $terapis = $this->makeTerapis($user, $cabang, 'Sari');

        $busyTask = $this->makeTask($user, $cabang, '2026-12-21 18:00:00', '2026-12-21 19:00:00');
        $busyTask->ruangs()->sync([$room->id]);
        $busyTask->terapis()->sync([$terapis->id]);

        $task = $this->makeTask($user, $cabang, '2026-12-21 18:30:00', '2026-12-21 19:30:00');

        $this->actingAs($user)
            ->from(route('tasks.edit', $task))
            ->put(route('tasks.update', $task), [
                'title' => $task->title,
                'keterangan' => $task->keterangan,
                'start_at' => '2026-12-21 18:30:00',
                'end_at' => '2026-12-21 19:30:00',
                'ruangs' => [['id' => $room->id]],
                'terapis' => [['id' => $terapis->id]],
            ])
            ->assertRedirect(route('tasks.edit', $task))
            ->assertSessionHasErrors(['ruangs']);
    }

    public function test_rotation_picks_therapist_with_fewest_assignments_today(): void
    {
        [$user, $cabang] = $this->makeEditor();
        $this->actingAs($user);
        $room = $this->makeRoom($user, $cabang, 'Ruang A');
        $busyLater = $this->makeTerapis($user, $cabang, 'Sari');
        $light = $this->makeTerapis($user, $cabang, 'Dewi');
        $heavy = $this->makeTerapis($user, $cabang, 'Rina');

        $morning = $this->makeTask($user, $cabang, '2026-12-21 09:00:00', '2026-12-21 10:00:00');
        $morning->terapis()->sync([$heavy->id]);

        $noon = $this->makeTask($user, $cabang, '2026-12-21 11:00:00', '2026-12-21 12:00:00');
        $noon->terapis()->sync([$heavy->id]);

        $overlap = $this->makeTask($user, $cabang, '2026-12-21 18:00:00', '2026-12-21 19:00:00');
        $overlap->terapis()->sync([$busyLater->id]);

        $task = $this->makeTask($user, $cabang, '2026-12-21 18:30:00', '2026-12-21 19:30:00');

        $this->actingAs($user)
            ->put(route('tasks.update', $task), [
                'title' => $task->title,
                'keterangan' => $task->keterangan,
                'start_at' => '2026-12-21 18:30:00',
                'end_at' => '2026-12-21 19:30:00',
                'ruangs' => [['id' => $room->id]],
                'rotasikan' => '1',
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertEquals([$light->id], $task->fresh()->terapis()->pluck('terapis.id')->all());
        $this->assertEquals([$room->id], $task->fresh()->ruangs()->pluck('ruangs.id')->all());
    }

    public function test_task_index_lists_newest_first_with_assignment_status(): void
    {
        [$user, $cabang] = $this->makeEditor();
        $this->actingAs($user);

        $room = $this->makeRoom($user, $cabang, 'Ruang A');
        $terapis = $this->makeTerapis($user, $cabang, 'Sari');

        $older = $this->makeTask($user, $cabang, '2026-12-21 09:00:00', '2026-12-21 10:00:00');
        $newer = $this->makeTask($user, $cabang, '2026-12-21 18:00:00', '2026-12-21 19:00:00');
        $newer->ruangs()->sync([$room->id]);
        $newer->terapis()->sync([$terapis->id]);

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Ruang')
            ->assertSee('Terapis')
            ->assertSee('Status')
            ->assertSee('Pembayaran')
            ->assertSee("[0, 'desc']", false);

        $response = $this->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk();

        $rows = collect($response->json('data'));
        $this->assertSame($newer->id, $rows->first()['id']);
        $readyRoom = $rows->firstWhere('id', $newer->id)['ruang_status'];
        $readyTherapist = $rows->firstWhere('id', $newer->id)['terapis_status'];
        $missingRoom = $rows->firstWhere('id', $older->id)['ruang_status'];
        $missingTherapist = $rows->firstWhere('id', $older->id)['terapis_status'];

        $this->assertStringContainsString('aria-label="1 ruang"', $readyRoom);
        $this->assertSame('1', trim(strip_tags($readyRoom)));
        $this->assertStringNotContainsString('1 ruang', strip_tags($readyRoom));
        $this->assertStringContainsString('aria-label="1 terapis, tiap ruang sudah ada terapis"', $readyTherapist);
        $this->assertStringNotContainsString('Tiap ruang sudah ada terapis', strip_tags($readyTherapist));
        $this->assertStringContainsString('aria-label="Belum ada ruang"', $missingRoom);
        $this->assertStringNotContainsString('Belum ada ruang', strip_tags($missingRoom));
        $this->assertStringContainsString('aria-label="Belum ada terapis"', $missingTherapist);
        $this->assertStringNotContainsString('Belum ada terapis', strip_tags($missingTherapist));
        $this->assertStringContainsString('M6 18L18 6M6 6l12 12', $missingRoom);
        $this->assertStringContainsString('M6 18L18 6M6 6l12 12', $missingTherapist);
    }

    public function test_task_list_shows_therapist_count_when_room_is_missing(): void
    {
        [$user, $cabang] = $this->makeEditor();
        $this->actingAs($user);
        $terapis = $this->makeTerapis($user, $cabang, 'Hulk');

        $task = $this->makeTask($user, $cabang, '2026-12-21 20:00:00', '2026-12-21 21:30:00');
        $task->terapis()->sync([$terapis->id]);

        $response = $this->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk();

        $row = collect($response->json('data'))->firstWhere('id', $task->id);

        $this->assertStringContainsString('aria-label="Belum ada ruang"', $row['ruang_status']);
        $this->assertStringContainsString('aria-label="1 terapis, belum ada ruang"', $row['terapis_status']);
        $this->assertSame('1', trim(strip_tags($row['terapis_status'])));
        $this->assertStringNotContainsString('M6 18L18 6M6 6l12 12', $row['terapis_status']);
    }

    public function test_room_and_therapist_locks_stay_inside_their_own_branch(): void
    {
        [$user, $cabangA] = $this->makeEditor();
        $this->actingAs($user);

        $cabangB = Cabang::create([
            'name' => 'Arazi Slawi',
            'no_telp' => '08123456780',
            'kota' => 'Slawi',
            'alamat' => 'Jl. Contoh 2',
            'latitude' => -6.98,
            'longitude' => 109.13,
            'link_google_maps' => 'https://maps.example/slawi',
            'kode_cabang' => 'SLW',
            'created_by' => $user->id,
        ]);

        $roomA = $this->makeRoom($user, $cabangA, 'Ruang A');
        $roomB = $this->makeRoom($user, $cabangB, 'Ruang B');
        $terapisA = $this->makeTerapis($user, $cabangA, 'Sari');
        $terapisB = $this->makeTerapis($user, $cabangB, 'Bima');

        $busyA = $this->makeTask($user, $cabangA, '2026-12-21 18:00:00', '2026-12-21 19:00:00');
        $busyA->ruangs()->sync([$roomA->id]);
        $busyA->terapis()->sync([$terapisA->id]);

        $taskA = $this->makeTask($user, $cabangA, '2026-12-21 18:30:00', '2026-12-21 19:30:00');
        $taskB = $this->makeTask($user, $cabangB, '2026-12-21 18:30:00', '2026-12-21 19:30:00');

        $availabilityA = $this->getJson(route('tasks.availability', $taskA).'?start_at=2026-12-21 18:30:00&end_at=2026-12-21 19:30:00')
            ->assertOk()
            ->json();
        $availabilityB = $this->getJson(route('tasks.availability', $taskB).'?start_at=2026-12-21 18:30:00&end_at=2026-12-21 19:30:00')
            ->assertOk()
            ->json();

        $this->assertSame([$roomA->id], collect($availabilityA['rooms'])->pluck('id')->all());
        $this->assertTrue(collect($availabilityA['rooms'])->firstWhere('id', $roomA->id)['busy']);
        $this->assertSame([$terapisA->id], collect($availabilityA['therapists'])->pluck('id')->all());
        $this->assertTrue(collect($availabilityA['therapists'])->firstWhere('id', $terapisA->id)['busy']);

        $this->assertSame([$roomB->id], collect($availabilityB['rooms'])->pluck('id')->all());
        $this->assertFalse(collect($availabilityB['rooms'])->firstWhere('id', $roomB->id)['busy']);
        $this->assertSame([$terapisB->id], collect($availabilityB['therapists'])->pluck('id')->all());
        $this->assertFalse(collect($availabilityB['therapists'])->firstWhere('id', $terapisB->id)['busy']);
    }

    public function test_kasir_only_sees_tasks_from_their_branch(): void
    {
        [$admin, $cabangA] = $this->makeEditor();
        $cabangB = Cabang::create([
            'name' => 'Arazi Slawi',
            'no_telp' => '08123456780',
            'kota' => 'Slawi',
            'alamat' => 'Jl. Contoh 2',
            'latitude' => -6.98,
            'longitude' => 109.13,
            'link_google_maps' => 'https://maps.example/slawi',
            'kode_cabang' => 'SLW',
            'created_by' => $admin->id,
        ]);

        $kasir = User::factory()->create();
        $role = Role::create(['name' => 'kasir']);
        foreach (['view-tasks', 'edit-tasks', 'show-tasks'] as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }
        $kasir->roles()->attach($role->id);
        $kasir->cabangs()->attach($cabangA->id);

        $taskA = $this->makeTask($admin, $cabangA, '2026-12-21 10:00:00', '2026-12-21 11:00:00');
        $taskB = $this->makeTask($admin, $cabangB, '2026-12-21 10:00:00', '2026-12-21 11:00:00');

        $this->actingAs($kasir)
            ->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk();

        $visibleIds = collect($this->actingAs($kasir)->getJson(route('tasks.indexTable', ['tanggal' => 'semua']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->json('data'))->pluck('id');

        $this->assertTrue($visibleIds->contains($taskA->id));
        $this->assertFalse($visibleIds->contains($taskB->id));

        $this->actingAs($kasir)
            ->get(route('tasks.edit', $taskB))
            ->assertForbidden();
    }

    private function makeEditor(): array
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'admin']);
        foreach (['edit-tasks', 'view-tasks'] as $permissionName) {
            $permission = Permission::create(['name' => $permissionName]);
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

    private function makeTask(User $user, Cabang $cabang, string $start, string $end): Task
    {
        return Task::create([
            'title' => 'Task '.$start,
            'keterangan' => 'Keterangan',
            'cabang_id' => $cabang->id,
            'start_at' => $start,
            'end_at' => $end,
            'created_by' => $user->id,
        ]);
    }
}
