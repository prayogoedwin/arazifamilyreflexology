<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use App\Services\TaskAssignmentService;
use App\Support\CabangScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class TaskController extends Controller
{
    protected Task $model;

    public function __construct(private TaskAssignmentService $assignment)
    {
        $this->model = new Task;
    }

    public function dashboard(Request $request)
    {
        $date = $request->input('date', now()->toDateString());

        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $tasks = Task::with([
            'taskRuangs.ruang',
            'taskTerapis.terapis',
            'ruangs',
            'terapis',
        ])
            ->where(function ($q) use ($startOfDay, $endOfDay) {
                $this->applyDateOverlapFilter($q, $startOfDay, $endOfDay);
            })
            ->get()
            ->sortBy(fn (Task $task) => $task->effectiveStartAt()?->getTimestamp() ?? PHP_INT_MAX)
            ->values();

        $ruangs = Ruang::orderBy('name')->get();

        return view('tasks.dashboard', compact(
            'tasks',
            'ruangs',
            'date'
        ));
    }

    public function calendarData(Request $request)
    {
        $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $start = Carbon::createFromFormat('Y-m', $request->month)
            ->startOfMonth();

        $end = $start->copy()->endOfMonth();

        $tasks = Task::query()
            ->with(['taskRuangs:id,task_id,start_at,end_at', 'taskTerapis:id,task_id,start_at,end_at'])
            ->where(function ($q) use ($start, $end) {
                $this->applyDateOverlapFilter($q, $start, $end);
            })
            ->get(['id', 'start_at', 'end_at']);

        $days = [];

        foreach ($tasks as $task) {
            $effectiveStart = $task->effectiveStartAt();
            $effectiveEnd = $task->effectiveEndAt();
            if (! $effectiveStart || ! $effectiveEnd) {
                continue;
            }

            $taskStart = $effectiveStart->copy()->startOfDay()->max($start);
            $taskEnd = $effectiveEnd->copy()->startOfDay()->min($end);

            for (
                $date = $taskStart->copy();
                $date->lte($taskEnd);
                $date->addDay()
            ) {
                $key = $date->toDateString();

                $days[$key] = ($days[$key] ?? 0) + 1;
            }
        }

        return response()->json([
            'days' => $days,
        ]);
    }

    public function timelineData(Request $request)
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'cabang_id' => ['nullable', 'integer'],
        ]);

        $date = Carbon::parse($request->date);

        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $cabangId = CabangScope::resolveSelectedCabangId($request, auth()->user());
        $canSelectCabang = CabangScope::canSelectCabang(auth()->user());

        $ruangs = Ruang::query();
        $tasks = Task::with([
            'taskRuangs.ruang:id,name',
            'taskTerapis.terapis:id,name',
            'penjualan:id,status',
        ])
            ->where(function ($q) use ($start, $end) {
                $this->applyDateOverlapFilter($q, $start, $end);
            })
            ->where(function ($statusQuery) {
                $statusQuery->whereNull('penjualan_id')
                    ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
            });

        if ($cabangId) {
            $ruangs->where('cabang_id', $cabangId);
            $tasks->where('cabang_id', $cabangId);
        } elseif (! $canSelectCabang) {
            $ruangs->whereRaw('1 = 0');
            $tasks->whereRaw('1 = 0');
        }

        $ruangs = $ruangs->orderBy('name')->get();
        $tasks = $tasks->get();

        $rooms = $ruangs->map(fn ($ruang) => [
            'id' => $ruang->id,
            'name' => $ruang->name,
        ])->values();

        $timelineItems = collect();
        $hasUnassigned = false;

        foreach ($tasks as $task) {
            if ($task->taskRuangs->isNotEmpty()) {
                foreach ($task->taskRuangs as $tr) {
                    $slotStart = $tr->start_at ?? $task->start_at;
                    $slotEnd = $tr->end_at ?? $task->end_at;

                    if (! $slotStart || ! $slotEnd || $slotStart->gt($end) || $slotEnd->lt($start)) {
                        continue;
                    }

                    $matchingTerapis = $task->taskTerapis
                        ->filter(function ($tt) use ($task, $slotStart, $slotEnd) {
                            $tStart = $tt->start_at ?? $task->start_at;
                            $tEnd = $tt->end_at ?? $task->end_at;

                            if (! $tStart || ! $tEnd) {
                                return true;
                            }

                            return $tStart->lt($slotEnd) && $tEnd->gt($slotStart);
                        })
                        ->map(fn ($tt) => $tt->terapis?->name)
                        ->filter()
                        ->unique()
                        ->values();

                    if ($matchingTerapis->isEmpty()) {
                        $matchingTerapis = $task->taskTerapis
                            ->map(fn ($tt) => $tt->terapis?->name)
                            ->filter()
                            ->unique()
                            ->values();
                    }

                    $timelineItems->push([
                        'id' => $task->id,
                        'title' => $task->title,
                        'keterangan' => $task->keterangan,
                        'start_at' => $slotStart->toIso8601String(),
                        'end_at' => $slotEnd->toIso8601String(),
                        'url' => route('tasks.edit', $task),
                        'rooms' => [[
                            'id' => $tr->ruang_id,
                            'name' => $tr->ruang?->name ?? '-',
                        ]],
                        'terapis' => $matchingTerapis->all(),
                        '_sort' => $slotStart->getTimestamp(),
                    ]);
                }
            } else {
                $slotStart = $task->effectiveStartAt();
                $slotEnd = $task->effectiveEndAt();

                if (! $slotStart || ! $slotEnd || $slotStart->gt($end) || $slotEnd->lt($start)) {
                    continue;
                }

                $hasUnassigned = true;

                $timelineItems->push([
                    'id' => $task->id,
                    'title' => $task->title,
                    'keterangan' => $task->keterangan,
                    'start_at' => $slotStart->toIso8601String(),
                    'end_at' => $slotEnd->toIso8601String(),
                    'url' => route('tasks.edit', $task),
                    'rooms' => [[
                        'id' => 'unassigned',
                        'name' => 'Belum ada ruang',
                    ]],
                    'terapis' => $task->taskTerapis
                        ->map(fn ($tt) => $tt->terapis?->name)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                    '_sort' => $slotStart->getTimestamp(),
                ]);
            }
        }

        if ($hasUnassigned) {
            $rooms->push([
                'id' => 'unassigned',
                'name' => 'Belum ada ruang',
            ]);
        }

        return response()->json([
            'date' => $date->toDateString(),
            'rooms' => $rooms,
            'tasks' => $timelineItems
                ->sortBy('_sort')
                ->map(fn ($item) => collect($item)->except('_sort')->all())
                ->values(),
        ]);
    }

    public function index()
    {
        $structure = (new Task)->structure();
        $user = auth()->user();
        $canSelectCabang = $this->canSelectCabang($user);
        $lockedCabangIds = $canSelectCabang ? [] : ($this->visibleCabangIds() ?? []);

        return view('tasks.index', array_merge($structure, [
            'tanggal' => now()->toDateString(),
            'canSelectCabang' => $canSelectCabang,
            'cabangs' => $canSelectCabang
                ? Cabang::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'lockedCabangNama' => $lockedCabangIds === []
                ? null
                : Cabang::query()->whereIn('id', $lockedCabangIds)->orderBy('name')->pluck('name')->implode(', '),
        ]));
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = $this->visibleTasks()
                ->with([
                    'taskRuangs.ruang',
                    'taskTerapis.terapis',
                    'penjualan.details.layanan',
                    'penjualan.penjualanPembayarans',
                ])
                ->withCount(['taskRuangs as ruangs_count', 'taskTerapis as terapis_count'])
                ->orderByDesc('id');

            $status = $request->input('status');
            if (in_array($status, ['booking', 'in_progress', 'completed', 'cancelled'], true)) {
                $objects->whereHas('penjualan', fn ($penjualan) => $penjualan->where('status', $status));
            }

            $pembayaran = $request->input('pembayaran');
            if ($pembayaran === 'lunas') {
                $objects->whereHas('penjualan', fn ($penjualan) => $penjualan->pembayaranLunas());
            } elseif ($pembayaran === 'belum_lunas') {
                $objects->whereHas('penjualan', fn ($penjualan) => $penjualan->pembayaranBelumLunas());
            }

            $tanggal = $request->input('tanggal', now()->toDateString());
            if (is_string($tanggal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) === 1) {
                $dayStart = Carbon::parse($tanggal)->startOfDay();
                $dayEnd = Carbon::parse($tanggal)->endOfDay();
                $objects->where(function ($q) use ($dayStart, $dayEnd) {
                    $this->applyDateOverlapFilter($q, $dayStart, $dayEnd);
                });
            }

            if ($this->canSelectCabang(auth()->user())) {
                $cabangId = $request->input('cabang_id');
                if (filled($cabangId)) {
                    $objects->where('cabang_id', (int) $cabangId);
                }
            }

            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('status_order', function ($row) {
                    return $this->statusBadge($row);
                })
                ->addColumn('status_bayar', function ($row) {
                    return $this->pembayaranBadge($row);
                })
                ->editColumn('keterangan', function ($row) {
                    $keterangan = trim((string) ($row->penjualan?->keterangan ?? ''));

                    return $keterangan !== '' ? $keterangan : '-';
                })
                ->filterColumn('keterangan', function ($query, $keyword) {
                    $query->whereHas('penjualan', function ($penjualan) use ($keyword) {
                        $penjualan->where('keterangan', 'like', '%'.$keyword.'%');
                    });
                })
                ->addColumn('ruang_status', function ($row) {
                    return view('tasks.assignment-status', [
                        'rooms' => (int) $row->ruangs_count,
                        'therapists' => (int) $row->terapis_count,
                        'kind' => 'ruang',
                    ])->render();
                })
                ->addColumn('terapis_status', function ($row) {
                    return view('tasks.assignment-status', [
                        'rooms' => (int) $row->ruangs_count,
                        'therapists' => (int) $row->terapis_count,
                        'kind' => 'terapis',
                    ])->render();
                })
                ->orderColumn('ruang_status', 'ruangs_count $1')
                ->orderColumn('terapis_status', 'terapis_count $1')
                ->filterColumn('ruang_status', function () {})
                ->filterColumn('terapis_status', function () {})
                ->addColumn('actions', function ($row) {
                    $actions = '';

                    if (auth()->user()->hasPermission('show-tasks')) {
                        $actions .= '<a href="'.route('tasks.show', $row).'" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-tasks')) {
                        if ($this->canEditTask($row)) {
                            $actions .= '<a href="'.route('tasks.edit', $row).'" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                        }
                    }

                    if (auth()->user()->hasPermission('delete-tasks')) {
                        if ($this->canEditTask($row)) {
                            $actions .= '<form action="'.route('tasks.destroy', $row).'" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                            </form>';
                        }
                    }

                    return $actions;
                })
                ->editColumn('start_at', function ($row) {
                    $start = $row->effectiveStartAt();

                    return $start ? $start->format('Y-m-d H:i') : '';
                })
                ->editColumn('end_at', function ($row) {
                    $end = $row->effectiveEndAt();

                    return $end ? $end->format('Y-m-d H:i') : '';
                })
                ->addColumn('sisa_waktu', function ($row) {
                    return $this->sisaWaktuCell($row);
                })
                ->filterColumn('sisa_waktu', function () {})
                ->rawColumns(['actions', 'ruang_status', 'terapis_status', 'status_order', 'status_bayar', 'sisa_waktu'])
                ->make(true);
        }
    }

    public function show(Task $object)
    {
        $this->assertTaskVisible($object);
        $object->load([
            'taskRuangs.ruang',
            'taskTerapis.terapis',
            'ruangs',
            'terapis',
            'penjualan.details.layanan',
            'penjualan.penjualanPembayarans',
            'penjualan.pelanggan',
        ]);
        $structure = $object->structure();
        $data = $object;

        return view('tasks.show', array_merge($structure, ['data' => $data, 'task' => $data, 'canEdit' => $this->canEditTask($object)]));
    }

    public function create()
    {
        $structure = (new Task)->structure();
        $cabangIds = $this->visibleCabangIds();

        $ruangsQuery = Ruang::query()->orderBy('name');
        $terapisQuery = Terapis::query()->orderBy('name');

        if ($cabangIds !== null) {
            $ruangsQuery->whereIn('cabang_id', $cabangIds);
            $terapisQuery->whereIn('cabang_id', $cabangIds);
        }

        return view('tasks.create', array_merge($structure, [
            'ruang_options' => $ruangsQuery->pluck('name', 'id')->toArray(),
            'terapis_options' => $terapisQuery->pluck('name', 'id')->toArray(),
            'defaultStartAt' => now()->format('Y-m-d\TH:i'),
            'defaultEndAt' => now()->addHour()->format('Y-m-d\TH:i'),
        ]));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...(new Task)->getValidationRules(),
            'ruangs' => 'nullable|array',
            'ruangs.*.id' => 'required|exists:ruangs,id',
            'ruangs.*.start_at' => 'nullable|date',
            'ruangs.*.end_at' => 'nullable|date',

            'terapis' => 'nullable|array',
            'terapis.*.id' => 'required|exists:terapis,id',
            'terapis.*.start_at' => 'nullable|date',
            'terapis.*.end_at' => 'nullable|date',
        ]);

        DB::transaction(function () use ($validatedData) {
            $fallbackStart = isset($validatedData['start_at']) ? Carbon::parse($validatedData['start_at']) : null;
            $fallbackEnd = isset($validatedData['end_at']) ? Carbon::parse($validatedData['end_at']) : null;

            $roomAssignments = $this->normalizeAssignments($validatedData['ruangs'] ?? [], 'ruangs', $fallbackStart, $fallbackEnd);
            $therapistAssignments = $this->normalizeAssignments($validatedData['terapis'] ?? [], 'terapis', $fallbackStart, $fallbackEnd);

            $taskData = collect($validatedData)->except(['ruangs', 'terapis'])->all();
            if (empty($taskData['cabang_id'])) {
                $taskData['cabang_id'] = CabangScope::resolveSelectedCabangId(request(), auth()->user())
                    ?? ($this->visibleCabangIds()[0] ?? null);
            }

            $object = Task::create($taskData);

            $this->assignment->assertRoomAssignmentsAvailable($object, $roomAssignments);
            $this->assignment->assertTherapistAssignmentsAvailable($object, $therapistAssignments);

            $this->replaceTaskRuangs($object, $roomAssignments);
            $this->replaceTaskTerapis($object, $therapistAssignments);
            $object->syncScheduleBounds();
        });

        return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
    }

    public function edit(Task $object)
    {
        $this->assertTaskVisible($object);
        $object->load(['taskRuangs.ruang:id,name', 'taskTerapis.terapis:id,name', 'ruangs:id,name', 'terapis:id,name', 'penjualan']);
        $structure = $object->structure();

        $defaultStart = $object->effectiveStartAt() ?? $object->penjualan?->start_at ?? now();
        $defaultEnd = $object->effectiveEndAt() ?? $object->penjualan?->end_at ?? $defaultStart->copy()->addHour();
        $availability = $this->assignment->snapshot($object, $defaultStart, $defaultEnd);

        return view('tasks.edit', array_merge($structure, [
            'data' => $object,
            'availability' => $availability,
            'defaultStartAt' => $defaultStart->format('Y-m-d\TH:i'),
            'defaultEndAt' => $defaultEnd->format('Y-m-d\TH:i'),
        ]));
    }

    public function availability(Request $request, Task $object)
    {
        $this->assertTaskVisible($object);
        $validated = $request->validate([
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'room_count' => ['nullable', 'integer', 'min:0'],
            'slots' => ['nullable', 'array'],
            'slots.*.start_at' => ['required_with:slots', 'date'],
            'slots.*.end_at' => ['required_with:slots', 'date'],
        ]);

        $snapshot = $this->assignment->snapshot($object, $validated['start_at'], $validated['end_at']);
        $needed = max(1, (int) ($validated['room_count'] ?? 0));

        try {
            if (! empty($validated['slots'])) {
                $validSlots = collect($validated['slots'])->filter(function (array $slot) {
                    return Carbon::parse($slot['end_at'])->gt(Carbon::parse($slot['start_at']));
                })->values();

                $rotated = $validSlots->isNotEmpty()
                    ? $this->assignment->pickRotatedForSlots($object, $validSlots)
                    : $this->assignment->pickRotated($object, $validated['start_at'], $validated['end_at'], $needed);
            } else {
                $rotated = $this->assignment->pickRotated($object, $validated['start_at'], $validated['end_at'], $needed);
            }
        } catch (ValidationException) {
            $rotated = collect();
        }

        return response()->json([
            'rooms' => $snapshot['rooms'],
            'therapists' => $snapshot['therapists'],
            'rotated' => $rotated,
        ]);
    }

    public function update(Request $request, Task $object)
    {
        $this->assertTaskVisible($object);
        $validatedData = $request->validate([
            ...(new Task)->getValidationRules(),
            'ruangs' => 'nullable|array',
            'ruangs.*.id' => 'required|exists:ruangs,id',
            'ruangs.*.start_at' => 'nullable|date',
            'ruangs.*.end_at' => 'nullable|date',

            'terapis' => 'nullable|array',
            'terapis.*.id' => 'required|exists:terapis,id',
            'terapis.*.start_at' => 'nullable|date',
            'terapis.*.end_at' => 'nullable|date',
            'rotasikan' => 'sometimes|boolean',
        ]);

        DB::transaction(function () use ($object, $validatedData) {
            $fallbackStart = isset($validatedData['start_at'])
                ? Carbon::parse($validatedData['start_at'])
                : ($object->effectiveStartAt() ?? $object->penjualan?->start_at);
            $fallbackEnd = isset($validatedData['end_at'])
                ? Carbon::parse($validatedData['end_at'])
                : ($object->effectiveEndAt() ?? $object->penjualan?->end_at);

            $roomAssignments = $this->normalizeAssignments($validatedData['ruangs'] ?? [], 'ruangs', $fallbackStart, $fallbackEnd);

            $this->assignment->assertRoomAssignmentsAvailable($object, $roomAssignments);

            if (! empty($validatedData['rotasikan'])) {
                $slots = $roomAssignments->isNotEmpty()
                    ? $roomAssignments->map(fn (array $item) => [
                        'start_at' => $item['start_at'],
                        'end_at' => $item['end_at'],
                    ])
                    : collect([[
                        'start_at' => $fallbackStart ?? now(),
                        'end_at' => $fallbackEnd ?? now()->addHour(),
                    ]]);

                $therapistAssignments = $this->assignment
                    ->pickRotatedForSlots($object, $slots)
                    ->map(fn (array $item) => [
                        'id' => (int) $item['id'],
                        'start_at' => Carbon::parse($item['start_at']),
                        'end_at' => Carbon::parse($item['end_at']),
                    ]);
            } else {
                $therapistAssignments = $this->normalizeAssignments($validatedData['terapis'] ?? [], 'terapis', $fallbackStart, $fallbackEnd);
                $this->assignment->assertTherapistAssignmentsAvailable($object, $therapistAssignments);
            }

            $object->update(collect($validatedData)->except(['ruangs', 'terapis', 'rotasikan', 'start_at', 'end_at'])->all());
            $this->replaceTaskRuangs($object, $roomAssignments);
            $this->replaceTaskTerapis($object, $therapistAssignments);
            $object->syncScheduleBounds();
        });

        return redirect()->route('tasks.index')->with('success', 'Task updated successfully.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, array{id: int, start_at: Carbon, end_at: Carbon}>
     */
    private function normalizeAssignments(array $items, string $field, ?Carbon $fallbackStart, ?Carbon $fallbackEnd): Collection
    {
        $normalized = collect();

        foreach ($items as $index => $item) {
            $start = ! empty($item['start_at']) ? Carbon::parse($item['start_at']) : $fallbackStart?->copy();
            $end = ! empty($item['end_at']) ? Carbon::parse($item['end_at']) : $fallbackEnd?->copy();

            if (! $start || ! $end) {
                throw ValidationException::withMessages([
                    "{$field}.{$index}.start_at" => 'Waktu mulai dan selesai wajib diisi.',
                ]);
            }

            if ($end->lte($start)) {
                throw ValidationException::withMessages([
                    "{$field}.{$index}.end_at" => 'Waktu selesai harus lebih besar dari waktu mulai.',
                ]);
            }

            $normalized->push([
                'id' => (int) $item['id'],
                'start_at' => $start,
                'end_at' => $end,
            ]);
        }

        return $normalized;
    }

    /**
     * @param  Collection<int, array{id: int, start_at: Carbon, end_at: Carbon}>  $assignments
     */
    private function replaceTaskRuangs(Task $task, Collection $assignments): void
    {
        $task->taskRuangs()->delete();

        if ($assignments->isNotEmpty()) {
            $task->taskRuangs()->createMany(
                $assignments->map(fn (array $item) => [
                    'ruang_id' => $item['id'],
                    'start_at' => $item['start_at'],
                    'end_at' => $item['end_at'],
                ])->all()
            );
        }
    }

    /**
     * @param  Collection<int, array{id: int, start_at: Carbon, end_at: Carbon}>  $assignments
     */
    private function replaceTaskTerapis(Task $task, Collection $assignments): void
    {
        $task->taskTerapis()->delete();

        if ($assignments->isNotEmpty()) {
            $task->taskTerapis()->createMany(
                $assignments->map(fn (array $item) => [
                    'terapis_id' => $item['id'],
                    'start_at' => $item['start_at'],
                    'end_at' => $item['end_at'],
                ])->all()
            );
        }
    }

    private function applyDateOverlapFilter($query, Carbon $start, Carbon $end): void
    {
        $query->whereHas('taskRuangs', function ($rq) use ($start, $end) {
            $rq->where('start_at', '<=', $end)->where('end_at', '>=', $start);
        })->orWhereHas('taskTerapis', function ($tq) use ($start, $end) {
            $tq->where('start_at', '<=', $end)->where('end_at', '>=', $start);
        })->orWhere(function ($fallback) use ($start, $end) {
            $fallback->whereDoesntHave('taskRuangs', fn ($rq) => $rq->whereNotNull('start_at'))
                ->whereDoesntHave('taskTerapis', fn ($tq) => $tq->whereNotNull('start_at'))
                ->where('start_at', '<=', $end)
                ->where('end_at', '>=', $start);
        });
    }

    private function visibleTasks()
    {
        $query = Task::query();
        $cabangIds = $this->visibleCabangIds();

        if ($cabangIds !== null) {
            $query->whereIn('cabang_id', $cabangIds);
        }

        return $query;
    }

    private function assertTaskVisible(Task $task): void
    {
        $cabangIds = $this->visibleCabangIds();

        if ($cabangIds !== null && ! in_array((int) $task->cabang_id, $cabangIds, true)) {
            abort(403);
        }
    }

    private function canSelectCabang($user): bool
    {
        return $user && $user->hasRoles(['owner', 'admin', 'super-admin']);
    }

    private function visibleCabangIds(): ?array
    {
        $user = auth()->user();

        if ($this->canSelectCabang($user)) {
            return null;
        }

        return $user->cabangs()
            ->pluck('cabangs.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function sisaWaktuCell(Task $task): string
    {
        $endAtCarbon = $task->effectiveEndAt();

        if ($task->penjualan?->status !== 'in_progress' || ! $endAtCarbon) {
            return '-';
        }

        $endAt = $endAtCarbon->toIso8601String();

        return '<span class="font-mono whitespace-nowrap" data-sisa-end="'.e($endAt).'">'
            .e($this->formatSisaWaktu($endAtCarbon))
            .'</span>';
    }

    private function formatSisaWaktu(Carbon $endAt): string
    {
        $seconds = max(0, (int) now()->diffInSeconds($endAt, false));
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remain = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $remain);
    }

    private function canEditTask(Task $task): bool
    {
        // jika user adalah owner, admin, atau super-admin, bisa edit penjualan apapun
        if (auth()->user()->hasRoles(['owner', 'admin', 'super-admin'])) {
            return true;
        }

        // jika status penjualan completed, tidak bisa di edit
        return $task->penjualan?->status !== 'completed';
    }

    private function statusBadge(Task $task): string
    {
        if (! $task->penjualan) {
            return '-';
        }

        $label = e($task->penjualan->labelStatus());
        $class = match ($task->penjualan->status) {
            'booking' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300',
            'in_progress' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300',
            'completed' => 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300',
            'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300',
            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
        };

        $badge = '<span class="inline-flex whitespace-nowrap px-3 py-1 text-xs font-bold rounded-full '.$class.'">'.$label.'</span>';

        if (! auth()->user()?->hasPermission('edit-penjualans')) {
            return $badge;
        }
        if (! $this->canEditTask($task)) {
            return $badge;
        }

        $url = e(route('penjualans.edit', $task->penjualan));

        return '<a href="'.$url.'" rel="noopener noreferrer" class="cursor-pointer">'.$badge.'</a>';
    }

    private function pembayaranBadge(Task $task): string
    {
        if (! $task->penjualan) {
            return '-';
        }

        $lunas = $task->penjualan->sudahLunas();
        $label = e($task->penjualan->labelLunas());
        $class = $lunas
            ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300'
            : 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300';
        $badge = '<span class="inline-flex whitespace-nowrap px-3 py-1 text-xs font-bold rounded-full '.$class.'">'.$label.'</span>';

        if (! auth()->user()?->hasPermission('show-penjualans')) {
            return $badge;
        }

        $url = e(route('penjualans.show', $task->penjualan).'#pembayaran');

        return '<a href="'.$url.'" rel="noopener noreferrer" class="cursor-pointer">'.$badge.'</a>';
    }

    private function formatRentang(Carbon $start, Carbon $end): string
    {
        // Kalau masih di hari yang sama: "09 Des 2026 10:00 sampai 11:30"
        if ($start->isSameDay($end)) {
            return $start->translatedFormat('d M Y H:i').' sampai '.$end->format('H:i');
        }

        // Beda hari: tampilkan tanggal di kedua sisi
        return $start->translatedFormat('d M Y H:i').' sampai '.$end->translatedFormat('d M Y H:i');
    }

    public function destroy(Task $object)
    {
        $this->assertTaskVisible($object);
        $object->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully.');
    }
}
