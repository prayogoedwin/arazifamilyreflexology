<?php

namespace App\Services;

use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskAssignmentService
{
    public function snapshot(Task $task, mixed $startAt, mixed $endAt): array
    {
        $cabangId = (int) $task->cabang_id;
        $start = $startAt ? Carbon::parse($startAt) : null;
        $end = $endAt ? Carbon::parse($endAt) : null;

        $busyRoomIds = ($start && $end) ? $this->busyRoomIds($cabangId, $start, $end, $task->id) : [];
        $busyTerapisIds = ($start && $end) ? $this->busyTerapisIds($cabangId, $start, $end, $task->id) : [];
        $dailyCounts = $start ? $this->dailyAssignmentCounts($cabangId, $start, $task->id) : [];

        $rooms = Ruang::query()
            ->where('cabang_id', $cabangId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Ruang $ruang) => [
                'id' => $ruang->id,
                'name' => $ruang->name,
                'busy' => in_array($ruang->id, $busyRoomIds, true),
            ])
            ->values();

        $therapists = Terapis::query()
            ->where('cabang_id', $cabangId)
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->map(fn (Terapis $terapis) => [
                'id' => $terapis->id,
                'name' => $terapis->name,
                'status' => $terapis->status,
                'busy' => in_array($terapis->id, $busyTerapisIds, true),
                'daily_count' => (int) ($dailyCounts[$terapis->id] ?? 0),
            ])
            ->values();

        return [
            'rooms' => $rooms,
            'therapists' => $therapists,
        ];
    }

    public function pickRotated(Task $task, mixed $startAt, mixed $endAt, int $needed): Collection
    {
        $needed = max(1, $needed);
        $snapshot = $this->snapshot($task, $startAt, $endAt);
        $start = $startAt ? Carbon::parse($startAt) : null;
        $end = $endAt ? Carbon::parse($endAt) : null;

        $picked = collect($snapshot['therapists'])
            ->filter(fn (array $terapis) => ! $terapis['busy'] && $this->isAssignable($terapis['status']))
            ->sortBy([
                ['daily_count', 'asc'],
                ['name', 'asc'],
            ])
            ->take($needed)
            ->map(fn (array $terapis) => array_merge($terapis, [
                'start_at' => $start?->format('Y-m-d\TH:i'),
                'end_at' => $end?->format('Y-m-d\TH:i'),
            ]))
            ->values();

        if ($picked->count() < $needed) {
            throw ValidationException::withMessages([
                'terapis' => 'Terapis yang tersedia di jam ini tidak cukup untuk rotasi.',
            ]);
        }

        return $picked;
    }

    /**
     * Pick 1 rotated therapist per time slot, avoiding overlaps across slots in the same rotation.
     *
     * @param  Collection<int, array{start_at: Carbon|string, end_at: Carbon|string}>  $slots
     */
    public function pickRotatedForSlots(Task $task, Collection $slots): Collection
    {
        $cabangId = (int) $task->cabang_id;
        $allTherapists = Terapis::query()
            ->where('cabang_id', $cabangId)
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->filter(fn (Terapis $terapis) => $this->isAssignable($terapis->status))
            ->values();

        $results = collect();
        $extraCounts = [];

        foreach ($slots as $slot) {
            $start = Carbon::parse($slot['start_at']);
            $end = Carbon::parse($slot['end_at']);
            $dayKey = $start->toDateString();

            $busyIds = $this->busyTerapisIds($cabangId, $start, $end, $task->id);
            $dailyCounts = $this->dailyAssignmentCounts($cabangId, $start, $task->id);

            // Also exclude therapists already picked in an overlapping slot of this batch
            $selfBusyIds = $results
                ->filter(fn (array $item) => $item['_start'] < $end && $item['_end'] > $start)
                ->pluck('id')
                ->all();

            $excludedIds = array_unique(array_merge($busyIds, $selfBusyIds));

            $candidate = $allTherapists
                ->reject(fn (Terapis $terapis) => in_array($terapis->id, $excludedIds, true))
                ->sortBy([
                    fn (Terapis $a, Terapis $b) => ((int) ($dailyCounts[$a->id] ?? 0) + (int) ($extraCounts[$dayKey][$a->id] ?? 0))
                        <=> ((int) ($dailyCounts[$b->id] ?? 0) + (int) ($extraCounts[$dayKey][$b->id] ?? 0)),
                    fn (Terapis $a, Terapis $b) => strcmp($a->name, $b->name),
                ])
                ->first();

            if (! $candidate) {
                throw ValidationException::withMessages([
                    'terapis' => 'Terapis yang tersedia di jam ini tidak cukup untuk rotasi.',
                ]);
            }

            $extraCounts[$dayKey][$candidate->id] = ($extraCounts[$dayKey][$candidate->id] ?? 0) + 1;

            $results->push([
                'id' => $candidate->id,
                'name' => $candidate->name,
                'status' => $candidate->status,
                'start_at' => $start->format('Y-m-d\TH:i'),
                'end_at' => $end->format('Y-m-d\TH:i'),
                '_start' => $start,
                '_end' => $end,
            ]);
        }

        return $results->map(fn (array $item) => collect($item)->except(['_start', '_end'])->all())->values();
    }

    /**
     * @param  Collection<int, array{id: int, start_at: Carbon, end_at: Carbon}>  $assignments
     */
    public function assertRoomAssignmentsAvailable(Task $task, Collection $assignments): void
    {
        if ($assignments->isEmpty()) {
            return;
        }

        $ruangIds = $assignments->pluck('id')->unique()->values();

        $invalid = Ruang::query()
            ->whereIn('id', $ruangIds)
            ->where('cabang_id', '!=', $task->cabang_id)
            ->pluck('name');

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ruangs' => 'Ruang harus berasal dari cabang task ini: '.$invalid->implode(', '),
            ]);
        }

        $this->assertNoSelfOverlap($assignments, 'ruangs', 'Ruang memiliki jadwal bentrok di task yang sama.');

        $busyIds = collect();
        foreach ($assignments as $item) {
            $overlapping = $this->busyRoomIds((int) $task->cabang_id, $item['start_at'], $item['end_at'], $task->id);
            if (in_array((int) $item['id'], $overlapping, true)) {
                $busyIds->push((int) $item['id']);
            }
        }

        if ($busyIds->isNotEmpty()) {
            $busyNames = Ruang::query()
                ->whereIn('id', $busyIds->unique())
                ->pluck('name');

            throw ValidationException::withMessages([
                'ruangs' => 'Ruang sudah terpakai pada jam tersebut: '.$busyNames->implode(', '),
            ]);
        }
    }

    /**
     * @param  Collection<int, array{id: int, start_at: Carbon, end_at: Carbon}>  $assignments
     */
    public function assertTherapistAssignmentsAvailable(Task $task, Collection $assignments): void
    {
        if ($assignments->isEmpty()) {
            return;
        }

        $terapisIds = $assignments->pluck('id')->unique()->values();

        $invalid = Terapis::query()
            ->whereIn('id', $terapisIds)
            ->where('cabang_id', '!=', $task->cabang_id)
            ->pluck('name');

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'terapis' => 'Terapis harus berasal dari cabang task ini: '.$invalid->implode(', '),
            ]);
        }

        $this->assertNoSelfOverlap($assignments, 'terapis', 'Terapis memiliki jadwal bentrok di task yang sama.');

        $busyIds = collect();
        foreach ($assignments as $item) {
            $overlapping = $this->busyTerapisIds((int) $task->cabang_id, $item['start_at'], $item['end_at'], $task->id);
            if (in_array((int) $item['id'], $overlapping, true)) {
                $busyIds->push((int) $item['id']);
            }
        }

        if ($busyIds->isNotEmpty()) {
            $busyNames = Terapis::query()
                ->whereIn('id', $busyIds->unique())
                ->pluck('name');

            throw ValidationException::withMessages([
                'terapis' => 'Terapis sudah ada jadwal di cabang ini pada jam tersebut: '.$busyNames->implode(', '),
            ]);
        }
    }

    public function assertRoomsAvailable(Task $task, Collection $ruangIds, mixed $startAt, mixed $endAt): void
    {
        $start = Carbon::parse($startAt);
        $end = Carbon::parse($endAt);

        $this->assertRoomAssignmentsAvailable(
            $task,
            $ruangIds->map(fn ($id) => ['id' => (int) $id, 'start_at' => $start, 'end_at' => $end])
        );
    }

    public function assertTherapistsAvailable(Task $task, Collection $terapisIds, mixed $startAt, mixed $endAt): void
    {
        $start = Carbon::parse($startAt);
        $end = Carbon::parse($endAt);

        $this->assertTherapistAssignmentsAvailable(
            $task,
            $terapisIds->map(fn ($id) => ['id' => (int) $id, 'start_at' => $start, 'end_at' => $end])
        );
    }

    /**
     * @param  Collection<int, array{id: int, start_at: Carbon, end_at: Carbon}>  $assignments
     */
    private function assertNoSelfOverlap(Collection $assignments, string $field, string $message): void
    {
        $grouped = $assignments->groupBy('id');

        foreach ($grouped as $items) {
            if ($items->count() < 2) {
                continue;
            }

            $sorted = $items->sortBy(fn (array $item) => $item['start_at']->getTimestamp())->values();

            for ($i = 1; $i < $sorted->count(); $i++) {
                if ($sorted[$i]['start_at']->lt($sorted[$i - 1]['end_at'])) {
                    throw ValidationException::withMessages([$field => $message]);
                }
            }
        }
    }

    private function busyRoomIds(int $cabangId, Carbon $start, Carbon $end, ?int $exceptTaskId): array
    {
        return $this->overlappingAssignments('task_ruangs', 'ruang_id', $cabangId, $start, $end, $exceptTaskId);
    }

    private function busyTerapisIds(int $cabangId, Carbon $start, Carbon $end, ?int $exceptTaskId): array
    {
        return $this->overlappingAssignments('task_terapis', 'terapis_id', $cabangId, $start, $end, $exceptTaskId);
    }

    private function overlappingAssignments(
        string $pivotTable,
        string $foreignKey,
        int $cabangId,
        Carbon $start,
        Carbon $end,
        ?int $exceptTaskId
    ): array {
        $resourceTable = $foreignKey === 'ruang_id' ? 'ruangs' : 'terapis';

        return DB::table($pivotTable)
            ->join('tasks', 'tasks.id', '=', $pivotTable.'.task_id')
            ->join($resourceTable, $resourceTable.'.id', '=', $pivotTable.'.'.$foreignKey)
            ->leftJoin('penjualans', 'penjualans.id', '=', 'tasks.penjualan_id')
            ->where('tasks.cabang_id', $cabangId)
            ->where($resourceTable.'.cabang_id', $cabangId)
            ->whereNull('tasks.deleted_at')
            ->whereRaw("COALESCE({$pivotTable}.start_at, tasks.start_at) < ?", [$end])
            ->whereRaw("COALESCE({$pivotTable}.end_at, tasks.end_at) > ?", [$start])
            ->when($exceptTaskId, fn ($query) => $query->where('tasks.id', '!=', $exceptTaskId))
            ->where(function ($query) {
                $query->whereNull('tasks.penjualan_id')
                    ->orWhereNull('penjualans.status')
                    ->orWhere('penjualans.status', '!=', 'cancelled');
            })
            ->distinct()
            ->pluck($pivotTable.'.'.$foreignKey)
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function dailyAssignmentCounts(int $cabangId, Carbon $day, ?int $exceptTaskId): array
    {
        $start = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();

        return DB::table('task_terapis')
            ->join('tasks', 'tasks.id', '=', 'task_terapis.task_id')
            ->join('terapis', 'terapis.id', '=', 'task_terapis.terapis_id')
            ->leftJoin('penjualans', 'penjualans.id', '=', 'tasks.penjualan_id')
            ->where('tasks.cabang_id', $cabangId)
            ->where('terapis.cabang_id', $cabangId)
            ->whereNull('tasks.deleted_at')
            ->whereRaw('COALESCE(task_terapis.start_at, tasks.start_at) <= ?', [$end])
            ->whereRaw('COALESCE(task_terapis.end_at, tasks.end_at) >= ?', [$start])
            ->when($exceptTaskId, fn ($query) => $query->where('tasks.id', '!=', $exceptTaskId))
            ->where(function ($query) {
                $query->whereNull('tasks.penjualan_id')
                    ->orWhereNull('penjualans.status')
                    ->orWhere('penjualans.status', '!=', 'cancelled');
            })
            ->groupBy('task_terapis.terapis_id')
            ->selectRaw('task_terapis.terapis_id, COUNT(*) as total')
            ->pluck('total', 'terapis_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    private function isAssignable(?string $status): bool
    {
        return ! in_array(strtolower((string) $status), ['not ready', 'inactive'], true);
    }
}
