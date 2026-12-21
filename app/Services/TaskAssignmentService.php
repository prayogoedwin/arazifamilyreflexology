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

        $picked = collect($snapshot['therapists'])
            ->filter(fn (array $terapis) => ! $terapis['busy'] && $this->isAssignable($terapis['status']))
            ->sortBy([
                ['daily_count', 'asc'],
                ['name', 'asc'],
            ])
            ->take($needed)
            ->values();

        if ($picked->count() < $needed) {
            throw ValidationException::withMessages([
                'terapis' => 'Terapis yang tersedia di jam ini tidak cukup untuk rotasi.',
            ]);
        }

        return $picked;
    }

    public function assertRoomsAvailable(Task $task, Collection $ruangIds, mixed $startAt, mixed $endAt): void
    {
        if ($ruangIds->isEmpty()) {
            return;
        }

        $invalid = Ruang::query()
            ->whereIn('id', $ruangIds)
            ->where('cabang_id', '!=', $task->cabang_id)
            ->pluck('name');

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ruangs' => 'Ruang harus berasal dari cabang task ini: '.$invalid->implode(', '),
            ]);
        }

        $busyNames = Ruang::query()
            ->whereIn('id', $ruangIds)
            ->whereIn('id', $this->busyRoomIds((int) $task->cabang_id, Carbon::parse($startAt), Carbon::parse($endAt), $task->id))
            ->pluck('name');

        if ($busyNames->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ruangs' => 'Ruang sudah terpakai pada jam tersebut: '.$busyNames->implode(', '),
            ]);
        }
    }

    public function assertTherapistsAvailable(Task $task, Collection $terapisIds, mixed $startAt, mixed $endAt): void
    {
        if ($terapisIds->isEmpty()) {
            return;
        }

        $invalid = Terapis::query()
            ->whereIn('id', $terapisIds)
            ->where('cabang_id', '!=', $task->cabang_id)
            ->pluck('name');

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'terapis' => 'Terapis harus berasal dari cabang task ini: '.$invalid->implode(', '),
            ]);
        }

        $busyNames = Terapis::query()
            ->whereIn('id', $terapisIds)
            ->whereIn('id', $this->busyTerapisIds((int) $task->cabang_id, Carbon::parse($startAt), Carbon::parse($endAt), $task->id))
            ->pluck('name');

        if ($busyNames->isNotEmpty()) {
            throw ValidationException::withMessages([
                'terapis' => 'Terapis sudah ada jadwal di cabang ini pada jam tersebut: '.$busyNames->implode(', '),
            ]);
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
            ->where('tasks.start_at', '<', $end)
            ->where('tasks.end_at', '>', $start)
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
            ->where('tasks.start_at', '<=', $end)
            ->where('tasks.end_at', '>=', $start)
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
