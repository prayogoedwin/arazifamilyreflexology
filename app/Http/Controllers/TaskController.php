<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Ruang;
use App\Models\Terapis;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class TaskController extends Controller
{
    protected Task $model;


    public function __construct()
    {
        $this->model = new Task();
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

        $ruangs = Ruang::query();


        if ($request->has('cabang_id') && $request->input('cabang_id') != '') {
            $ruangs->where('cabang_id', $request->input('cabang_id'));
        }
        $ruangs = $ruangs->orderBy('name')->get();


        $tasks = Task::with([
            'ruangs:id,name',
            'terapis:id,name',
        ])
            ->where('start_at', '<=', $end)
            ->where('end_at', '>=', $start);

        if ($request->has('cabang_id') && $request->input('cabang_id') != '') {
            $tasks->where('cabang_id', $request->input('cabang_id'));
        }
        $tasks = $tasks->get();

        return response()->json([
            'date' => $date->toDateString(),

            'rooms' => $ruangs->map(fn($ruang) => [
                'id' => $ruang->id,
                'name' => $ruang->name,
            ]),

            'tasks' => $tasks->map(fn($task) => [
                'id' => $task->id,
                'title' => $task->title,
                'keterangan' => $task->keterangan,
                'start_at' => $task->start_at,
                'end_at' => $task->end_at,

                'rooms' => $task->ruangs->map(fn($ruang) => [
                    'id' => $ruang->id,
                    'name' => $ruang->name,
                ]),

                'terapis' => $task->terapis->pluck('name'),
            ]),
        ]);
    }


    public function index()
    {
        $structure = (new Task())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Task::query();

            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '';

                    if (auth()->user()->hasPermission('show-tasks')) {
                        $actions .= '<a href="' . route('tasks.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-tasks')) {
                        $actions .= '<a href="' . route('tasks.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }

                    if (auth()->user()->hasPermission('delete-tasks')) {
                        $actions .= '<form action="' . route('tasks.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }

                    return $actions;
                })
                ->editColumn('start_at', function ($row) {
                    return $row->start_at ? $row->start_at->format('Y-m-d H:i') : '';
                })
                ->editColumn('end_at', function ($row) {
                    return $row->end_at ? $row->end_at->format('Y-m-d H:i') : '';
                })
                ->rawColumns(['actions',])
                ->make(true);
        }
    }

    public function show(Task $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('tasks.show', array_merge($structure, ['data' => $data, 'task' => $data]));
    }

    public function create()
    {
        $structure = (new Task())->structure();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...(new Task())->getValidationRules(),
            'ruangs' => 'array',
            'ruangs.*.id' => 'required|exists:ruangs,id',

            'terapis' => 'array',
            'terapis.*.id' => 'required|exists:terapis,id'
        ]);

        DB::transaction(function () use ($validatedData) {

            $ruangIds   = collect($validatedData['ruangs'] ?? [])->pluck('id')->unique()->values();
            $terapisIds = collect($validatedData['terapis'] ?? [])->pluck('id')->unique()->values();

            // Cek bentrok ruang
            if ($ruangIds->isNotEmpty()) {
                $ruangBentrok = Ruang::whereIn('id', $ruangIds)
                    ->whereHas('tasks', function ($q) use ($validatedData) {
                        $q->overlapping($validatedData['start_at'], $validatedData['end_at']);
                    })
                    ->pluck('name');

                if ($ruangBentrok->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'ruangs' => 'Ruang sudah terpakai pada waktu tersebut: ' . $ruangBentrok->implode(', '),
                    ]);
                }
            }

            // Cek bentrok terapis
            if ($terapisIds->isNotEmpty()) {
                $terapisBentrok = Terapis::whereIn('id', $terapisIds)
                    ->whereHas('tasks', function ($q) use ($validatedData) {
                        $q->overlapping($validatedData['start_at'], $validatedData['end_at']);
                    })
                    ->pluck('name');

                if ($terapisBentrok->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'terapis' => 'Terapis sudah ada jadwal pada waktu tersebut: ' . $terapisBentrok->implode(', '),
                    ]);
                }
            }

            $object = Task::create($validatedData);
            $object->ruangs()->sync($ruangIds);
            $object->terapis()->sync($terapisIds);
        });

        return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
    }

    public function edit(Task $object)
    {
        $structure = $object->structure();
        $data = $object;
        // dd($structure, $data);

        $ruang_options = Ruang::where('cabang_id', $data->cabang_id)->pluck('name', 'id')->toArray();
        $terapis_options = Terapis::where('cabang_id', $data->cabang_id)->pluck('name', 'id')->toArray();

        return view('tasks.edit', array_merge($structure, ['data' => $data, 'ruang_options' => $ruang_options, 'terapis_options' => $terapis_options]));
    }

    public function update(Request $request, Task $object)
    {
        // dd($request->all());
        $validatedData = $request->validate([
            ...(new Task())->getValidationRules(),
            'ruangs' => 'array',
            'ruangs.*.id' => 'required|exists:ruangs,id',

            'terapis' => 'array',
            'terapis.*.id' => 'required|exists:terapis,id'
        ]);

        DB::transaction(function () use ($object, $validatedData) {
            $ruangIds   = collect($validatedData['ruangs'] ?? [])->pluck('id')->unique()->values();
            $terapisIds = collect($validatedData['terapis'] ?? [])->pluck('id')->unique()->values();

            // Cek bentrok ruang
            if ($ruangIds->isNotEmpty()) {
                $taskBentrok = Task::overlapping($validatedData['start_at'], $validatedData['end_at'], $object->id)
                    ->whereHas('ruangs', fn($q) => $q->whereIn('ruangs.id', $ruangIds))
                    ->with(['ruangs' => fn($q) => $q->whereIn('ruangs.id', $ruangIds)])
                    ->orderBy('start_at')
                    ->get();

                if ($taskBentrok->isNotEmpty()) {
                    $pesan = [];

                    foreach ($taskBentrok as $task) {
                        foreach ($task->ruangs as $ruang) {
                            $pesan[] = "{$ruang->name} sibuk pada "
                                . $this->formatRentang($task->start_at, $task->end_at);
                        }
                    }

                    throw ValidationException::withMessages([
                        'ruangs' => $pesan,
                    ]);
                }
            }

            // Cek bentrok terapis
            if ($terapisIds->isNotEmpty()) {
                $taskBentrok = Task::overlapping($validatedData['start_at'], $validatedData['end_at'], $object->id)
                    ->whereHas('terapis', fn($q) => $q->whereIn('terapis.id', $terapisIds))
                    ->with(['terapis' => fn($q) => $q->whereIn('terapis.id', $terapisIds)])
                    ->orderBy('start_at')
                    ->get();

                if ($taskBentrok->isNotEmpty()) {
                    $pesan = [];

                    foreach ($taskBentrok as $task) {
                        foreach ($task->terapis as $terapis) {
                            $pesan[] = "{$terapis->name} sibuk pada "
                                . $this->formatRentang($task->start_at, $task->end_at);
                        }
                    }

                    throw ValidationException::withMessages([
                        'terapis' => $pesan,
                    ]);
                }
            }

            $object->update($validatedData);
            $object->ruangs()->sync($ruangIds);
            $object->terapis()->sync($terapisIds);
        });

        return redirect()->route('tasks.index')->with('success', 'Task updated successfully.');
    }

    private function formatRentang(Carbon $start, Carbon $end): string
    {
        // Kalau masih di hari yang sama: "09 Des 2026 10:00 sampai 11:30"
        if ($start->isSameDay($end)) {
            return $start->translatedFormat('d M Y H:i') . ' sampai ' . $end->format('H:i');
        }

        // Beda hari: tampilkan tanggal di kedua sisi
        return $start->translatedFormat('d M Y H:i') . ' sampai ' . $end->translatedFormat('d M Y H:i');
    }

    public function destroy(Task $object)
    {
        $object->delete();
        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully.');
    }
}
