<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDateCabangFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_page_defaults_to_today_and_owner_can_filter_branch(): void
    {
        $this->travelTo('2026-12-26 09:00:00');
        [$owner, $cabangA, $cabangB] = $this->makeOwnerWithBranches();

        $this->actingAs($owner)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('value="2026-12-26"', false)
            ->assertSee('Semua tanggal')
            ->assertSee('Semua Cabang')
            ->assertSee($cabangA->name)
            ->assertSee($cabangB->name);
    }

    public function test_task_table_defaults_to_today_and_can_show_all_dates(): void
    {
        $this->travelTo('2026-12-26 09:00:00');
        [$owner, $cabang] = $this->makeOwnerWithBranches();

        $today = $this->makeTask($owner, $cabang, 'Hari ini', '2026-12-26 10:00:00');
        $yesterday = $this->makeTask($owner, $cabang, 'Kemarin', '2026-12-25 10:00:00');

        $defaultIds = $this->taskIds($owner);
        $this->assertSame([$today->id], $defaultIds);

        $allIds = $this->taskIds($owner, ['tanggal' => 'semua']);
        $this->assertEqualsCanonicalizing([$today->id, $yesterday->id], $allIds);

        $yesterdayIds = $this->taskIds($owner, ['tanggal' => '2026-12-25']);
        $this->assertSame([$yesterday->id], $yesterdayIds);
    }

    public function test_owner_can_filter_tasks_by_branch(): void
    {
        $this->travelTo('2026-12-26 09:00:00');
        [$owner, $cabangA, $cabangB] = $this->makeOwnerWithBranches();

        $taskA = $this->makeTask($owner, $cabangA, 'Cabang A', '2026-12-26 10:00:00');
        $taskB = $this->makeTask($owner, $cabangB, 'Cabang B', '2026-12-26 11:00:00');

        $this->assertEqualsCanonicalizing([$taskA->id, $taskB->id], $this->taskIds($owner));
        $this->assertSame([$taskA->id], $this->taskIds($owner, ['cabang_id' => $cabangA->id]));
        $this->assertSame([$taskB->id], $this->taskIds($owner, ['cabang_id' => $cabangB->id]));
    }

    public function test_kasir_is_locked_to_their_branch(): void
    {
        $this->travelTo('2026-12-26 09:00:00');
        [$owner, $cabangA, $cabangB] = $this->makeOwnerWithBranches();
        $kasir = $this->makeKasir($cabangA);

        $taskA = $this->makeTask($owner, $cabangA, 'Cabang A', '2026-12-26 10:00:00');
        $this->makeTask($owner, $cabangB, 'Cabang B', '2026-12-26 11:00:00');

        $this->actingAs($kasir)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee($cabangA->name)
            ->assertDontSee('Semua Cabang')
            ->assertDontSee('id="cabang_id"', false);

        $this->assertSame([$taskA->id], $this->taskIds($kasir, ['cabang_id' => $cabangB->id]));
    }

    /**
     * @return array{0: User, 1: Cabang, 2: Cabang}
     */
    private function makeOwnerWithBranches(): array
    {
        $owner = User::factory()->create();
        $role = Role::create(['name' => 'owner']);
        foreach (['view-tasks', 'show-tasks'] as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }
        $owner->roles()->attach($role->id);

        return [$owner, $this->makeCabang($owner, 'Arazi Tegal', 'TGL'), $this->makeCabang($owner, 'Arazi Slawi', 'SLW')];
    }

    private function makeKasir(Cabang $cabang): User
    {
        $kasir = User::factory()->create();
        $role = Role::create(['name' => 'kasir']);
        $permission = Permission::query()->firstOrCreate(['name' => 'view-tasks']);
        $role->permissions()->attach($permission->id);
        $kasir->roles()->attach($role->id);
        $kasir->cabangs()->attach($cabang->id);

        return $kasir;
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

    private function makeTask(User $user, Cabang $cabang, string $title, string $startAt): Task
    {
        return Task::create([
            'title' => $title,
            'keterangan' => 'Keterangan',
            'cabang_id' => $cabang->id,
            'start_at' => $startAt,
            'end_at' => date('Y-m-d H:i:s', strtotime($startAt.' +1 hour')),
            'created_by' => $user->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    private function taskIds(User $user, array $filters = []): array
    {
        return collect($this->actingAs($user)->getJson(route('tasks.indexTable', $filters), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->json('data'))->pluck('id')->all();
    }
}
