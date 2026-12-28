<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Ruang;
use App\Models\Task;
use App\Services\TaskAssignmentService;
use App\Support\CabangScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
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
            'ruangs',
            'terapis',
        ])
            ->where('cabang')
            ->where('start_at', '<=', $endOfDay)
            ->where('end_at', '>=', $startOfDay)
            ->orderBy('start_at')
            ->get();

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
            ->where('start_at', '<=', $end)
            ->where('end_at', '>=', $start)
            ->get(['id', 'start_at', 'end_at']);

        $days = [];

        foreach ($tasks as $task) {
            $taskStart = Carbon::parse($task->start_at)
                ->startOfDay()
                ->max($start);

            $taskEnd = Carbon::parse($task->end_at)
                ->startOfDay()
                ->min($end);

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
            'ruangs:id,name',
            'terapis:id,name',
            'penjualan:id,status',
        ])
            ->where('start_at', '<=', $end)
            ->where('end_at', '>=', $start)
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
        $tasks = $tasks->orderBy('start_at')->get();

        $rooms = $ruangs->map(fn ($ruang) => [
            'id' => $ruang->id,
            'name' => $ruang->name,
        ])->values();

        if ($tasks->contains(fn ($task) => $task->ruangs->isEmpty())) {
            $rooms->push([
                'id' => 'unassigned',
                'name' => 'Belum ada ruang',
            ]);
        }

        return response()->json([
            'date' => $date->toDateString(),

            'rooms' => $rooms,

            'tasks' => $tasks->map(function ($task) {
                $rooms = $task->ruangs->map(fn ($ruang) => [
                    'id' => $ruang->id,
                    'name' => $ruang->name,
                ])->values();

                if ($rooms->isEmpty()) {
                    $rooms = collect([[
                        'id' => 'unassigned',
                        'name' => 'Belum ada ruang',
                    ]]);
                }

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'keterangan' => $task->keterangan,
                    'start_at' => $task->start_at?->toIso8601String(),
                    'end_at' => $task->end_at?->toIso8601String(),
                    'url' => route('tasks.edit', $task),
                    'rooms' => $rooms,
                    'terapis' => $task->terapis->pluck('name'),
                ];
            }),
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
                    'penjualan.details.layanan',
                    'penjualan.penjualanPembayarans',
                ])
                ->withCount(['ruangs', 'terapis'])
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
                $objects->whereDate('start_at', $tanggal);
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
                        if ($this->canEditTask($row->penjualan)) {
                            $actions .= '<a href="'.route('tasks.edit', $row).'" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                        }
                    }

                    if (auth()->user()->hasPermission('delete-tasks')) {
                        if ($this->canEditTask($row->penjualan)) {
                            $actions .= '<form action="'.route('tasks.destroy', $row).'" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                            </form>';
                        }
                    }

                    return $actions;
                })
                ->editColumn('start_at', function ($row) {
                    return $row->start_at ? $row->start_at->format('Y-m-d H:i') : '';
                })
                ->editColumn('end_at', function ($row) {
                    return $row->end_at ? $row->end_at->format('Y-m-d H:i') : '';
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
        $object->load(['penjualan.details.layanan', 'penjualan.penjualanPembayarans', 'penjualan.pelanggan']);
        $structure = $object->structure();
        $data = $object;

        return view('tasks.show', array_merge($structure, ['data' => $data, 'task' => $data]));
    }

    public function create()
    {
        $structure = (new Task)->structure();

        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...(new Task)->getValidationRules(),
            'ruangs' => 'array',
            'ruangs.*.id' => 'required|exists:ruangs,id',

            'terapis' => 'array',
            'terapis.*.id' => 'required|exists:terapis,id',
        ]);

        DB::transaction(function () use ($validatedData) {

            $ruangIds = collect($validatedData['ruangs'] ?? [])->pluck('id')->unique()->values();
            $terapisIds = collect($validatedData['terapis'] ?? [])->pluck('id')->unique()->values();

            $object = Task::create($validatedData);
            $this->assignment->assertRoomsAvailable($object, $ruangIds, $validatedData['start_at'], $validatedData['end_at']);
            $this->assignment->assertTherapistsAvailable($object, $terapisIds, $validatedData['start_at'], $validatedData['end_at']);
            $object->ruangs()->sync($ruangIds);
            $object->terapis()->sync($terapisIds);
        });

        return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
    }

    public function edit(Task $object)
    {
        $this->assertTaskVisible($object);
        $object->load(['ruangs:id,name', 'terapis:id,name']);
        $structure = $object->structure();
        $availability = $this->assignment->snapshot($object, $object->start_at, $object->end_at);

        return view('tasks.edit', array_merge($structure, [
            'data' => $object,
            'availability' => $availability,
            'canEdit' => $this->canEditTask($object),
        ]));
    }

    public function availability(Request $request, Task $object)
    {
        $this->assertTaskVisible($object);
        $validated = $request->validate([
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'room_count' => ['nullable', 'integer', 'min:0'],
        ]);

        $snapshot = $this->assignment->snapshot($object, $validated['start_at'], $validated['end_at']);
        $needed = max(1, (int) ($validated['room_count'] ?? 0));

        try {
            $rotated = $this->assignment->pickRotated($object, $validated['start_at'], $validated['end_at'], $needed);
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
        // dd($request->all());
        $validatedData = $request->validate([
            ...(new Task)->getValidationRules(),
            'ruangs' => 'array',
            'ruangs.*.id' => 'required|exists:ruangs,id',

            'terapis' => 'array',
            'terapis.*.id' => 'required|exists:terapis,id',
            'rotasikan' => 'sometimes|boolean',
        ]);

        DB::transaction(function () use ($object, $validatedData) {
            $ruangIds = collect($validatedData['ruangs'] ?? [])->pluck('id')->unique()->values();
            $terapisIds = collect($validatedData['terapis'] ?? [])->pluck('id')->unique()->values();

            $this->assignment->assertRoomsAvailable($object, $ruangIds, $validatedData['start_at'], $validatedData['end_at']);

            if (! empty($validatedData['rotasikan'])) {
                $terapisIds = $this->assignment
                    ->pickRotated($object, $validatedData['start_at'], $validatedData['end_at'], max(1, $ruangIds->count()))
                    ->pluck('id');
            } else {
                $this->assignment->assertTherapistsAvailable($object, $terapisIds, $validatedData['start_at'], $validatedData['end_at']);
            }

            $object->update(collect($validatedData)->except(['ruangs', 'terapis', 'rotasikan'])->all());
            $object->ruangs()->sync($ruangIds);
            $object->terapis()->sync($terapisIds);
        });

        return redirect()->route('tasks.index')->with('success', 'Task updated successfully.');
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
        if ($task->penjualan?->status !== 'in_progress' || ! $task->end_at) {
            return '-';
        }

        $endAt = $task->end_at->toIso8601String();

        return '<span class="font-mono whitespace-nowrap" data-sisa-end="'.e($endAt).'">'
            .e($this->formatSisaWaktu($task->end_at))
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

    private function canEditTask($penjualan): bool
    {
        // jika user adalah owner, admin, atau super-admin, bisa edit penjualan apapun
        if (auth()->user()->hasRoles(['owner', 'admin', 'super-admin'])) {
            return true;
        }

        //jika status penjualan completed, tidak bisa di edit
        return $penjualan->status !== 'completed';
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
        if (! $this->canEditTask($task->penjualan)) {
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
