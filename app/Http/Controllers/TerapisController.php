<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Role;
use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class TerapisController extends Controller
{
    protected Terapis $model;

    public function __construct()
    {
        $this->model = new Terapis;
    }

    public function index()
    {
        $structure = (new Terapis)->structure();

        //jika dia kasir, batasi akses ke cabang tertentu
        if (auth()->user()->hasRole('kasir')) {
            $cabangId = auth()->user()->cabangs()->pluck('id')->first() ?? null;
            if ($cabangId) {
                $structure['columns'][1]['options'] = Cabang::where('id', $cabangId)->pluck('name', 'id')->toArray();
            }
        }

        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {
            //jika dia kasir, batasi akses ke cabang tertentu
            if (auth()->user()->hasRole('kasir')) {
                $cabangId = auth()->user()->cabangs()->pluck('id')->first() ?? null;
                if ($cabangId) {
                    $request->merge(['cabang_id' => $cabangId]);
                }
            }

            $objects = Terapis::query()
                ->select('terapis.*')
                ->with('cabang');

            if ($request->filled('cabang_id')) {
                $objects->where('cabang_id', $request->cabang_id);
            }

            return DataTables::of($objects)
                ->addIndexColumn()

                ->addColumn('actions', function ($row) {
                    $actions = '';

                    if (auth()->user()->hasPermission('show-terapis')) {
                        $actions .= '<a href="' . route('terapis.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-terapis')) {
                        $actions .= '<a href="' . route('terapis.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }

                    if (auth()->user()->hasPermission('delete-terapis')) {
                        $actions .= '<form action="' . route('terapis.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }

                    return $actions;
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
    }

    public function show(Terapis $object)
    {
        // dd($terapis, $object);
        // validasi auth
        // jika user hasrole terapis, pastikan terapis yang diakses adalah miliknya
        if (auth()->user()->hasRole('terapis')) {
            $terapis = auth()->user()->terapiss()->first();

            if ($terapis && $terapis->id !== $object->id) {
                abort(403, 'Unauthorized action.');
            }
        }

        $structure = $object->structure();
        $data = $object;

        $countBooking = $object->tasks()
            ->whereHas('penjualan', function ($query) {
                $query->where('status', 'booking');
            })
            ->count();
        $countInProgress = $object->tasks()
            ->whereHas('penjualan', function ($query) {
                $query->where('status', 'in_progress');
            })
            ->count();
        $countCompleted = $object->tasks()
            ->whereHas('penjualan', function ($query) {
                $query->where('status', 'completed');
            })
            ->count();
        $countCancelled = $object->tasks()
            ->whereHas('penjualan', function ($query) {
                $query->where('status', 'cancelled');
            })
            ->count();

        return view('terapis.show', array_merge($structure, ['terapis' => $data, 'countBooking' => $countBooking, 'countInProgress' => $countInProgress, 'countCompleted' => $countCompleted, 'countCancelled' => $countCancelled]));
    }

    public function timeline(Request $request, Terapis $object)
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::parse($request->date);

        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $ruangs = Ruang::query();

        $ruangs->where('cabang_id', $object->cabang_id);

        $ruangs = $ruangs->orderBy('name')->get();

        $tasks = Task::with([
            'taskRuangs.ruang:id,name',
            'taskTerapis.terapis:id,name',
            'ruangs:id,name',
            'terapis:id,name',
        ])
            ->where('cabang_id', $object->cabang_id)
            ->whereHas('taskTerapis', function ($query) use ($object, $start, $end) {
                $query->where('terapis_id', $object->id)
                    ->where(function ($timeQuery) use ($start, $end) {
                        $timeQuery->where(function ($pivotTime) use ($start, $end) {
                            $pivotTime->whereNotNull('start_at')
                                ->whereNotNull('end_at')
                                ->where('start_at', '<=', $end)
                                ->where('end_at', '>=', $start);
                        })->orWhere(function ($fallbackTime) use ($start, $end) {
                            $fallbackTime->whereNull('start_at')
                                ->whereHas('task', fn ($tq) => $tq->where('start_at', '<=', $end)->where('end_at', '>=', $start));
                        });
                    });
            })
            ->get();

        $timelineTasks = $tasks->flatMap(function ($task) use ($object, $start, $end) {
            return $task->taskTerapis
                ->where('terapis_id', $object->id)
                ->map(function ($tt) use ($task, $start, $end) {
                    $slotStart = $tt->start_at ?? $task->start_at;
                    $slotEnd = $tt->end_at ?? $task->end_at;

                    if (! $slotStart || ! $slotEnd || $slotStart->gt($end) || $slotEnd->lt($start)) {
                        return null;
                    }

                    $rooms = $task->taskRuangs
                        ->filter(function ($tr) use ($task, $slotStart, $slotEnd) {
                            $rStart = $tr->start_at ?? $task->start_at;
                            $rEnd = $tr->end_at ?? $task->end_at;

                            if (! $rStart || ! $rEnd) {
                                return true;
                            }

                            return $rStart->lt($slotEnd) && $rEnd->gt($slotStart);
                        })
                        ->map(fn ($tr) => [
                            'id' => $tr->ruang_id,
                            'name' => $tr->ruang?->name ?? '-',
                        ])
                        ->values();

                    if ($rooms->isEmpty()) {
                        $rooms = $task->ruangs->map(fn ($ruang) => [
                            'id' => $ruang->id,
                            'name' => $ruang->name,
                        ])->values();
                    }

                    return [
                        'id' => $task->id,
                        'title' => $task->title,
                        'keterangan' => $task->keterangan,
                        'start_at' => $slotStart,
                        'end_at' => $slotEnd,
                        'rooms' => $rooms,
                    ];
                })
                ->filter();
        })->values();

        return response()->json([
            'date' => $date->toDateString(),

            'rooms' => $ruangs->map(fn ($ruang) => [
                'id' => $ruang->id,
                'name' => $ruang->name,
            ]),

            'tasks' => $timelineTasks,
        ]);
    }

    public function create()
    {
        $structure = (new Terapis)->structure();

        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
        ]);

        // image handling
        if ($request->has('foto_url')) {
            // dd('masuk sini');

            // format file = terapis_cabangid_#name.apk

            $file = $request->file('foto_url');
            $filename = 'terapis_' . $validatedData['cabang_id'] . '_#' . ($validatedData['name']) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('foto_terapis', $filename, 'public');
            $validatedData['foto_url'] = $filename;
        }

        $object = Terapis::create($validatedData);

        return redirect()->route('terapis.index')->with('success', 'Terapis created successfully.');
    }

    public function createAkun(Terapis $object)
    {
        return view('terapis.buatakun', ['data' => $object]);
    }

    public function storeAkun(Terapis $object, Request $request)
    {
        $validatedData = $request->validate([
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // dd($validatedData);

        DB::transaction(function () use ($validatedData, $object) {

            $user = User::create([
                'name' => $object->name,
                'email' => $validatedData['email'],
                'password' => bcrypt($validatedData['password']),
            ]);

            $roleTerapis = Role::where('name', 'terapis')->first();

            $user->roles()->sync([$roleTerapis->id]);
            $user->forgetAccessCache();

            $object->user_id = $user->id;
            $object->save();
        });

        return redirect()->route('terapis.index')->with('success', 'Terapis account created successfully.');
    }

    public function edit(Terapis $object)
    {
        $structure = $object->structure();
        $data = $object;

        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, Terapis $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
        ]);

        // image handling
        if ($request->has('foto_url')) {
            // dd('masuk sini');

            // delete old image if exists
            if ($object->foto_url) {
                Storage::disk('public')->delete('foto_terapis/' . $object->foto_url);
            }

            // format file = terapis_cabangid_slug(name).apk

            $file = $request->file('foto_url');
            $filename = 'terapis_' . $validatedData['cabang_id'] . '_' . Str::slug($validatedData['name']) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('foto_terapis', $filename, 'public');
            // full link
            $validatedData['foto_url'] = Storage::url('foto_terapis/' . $filename);
        }

        $object->update($validatedData);

        return redirect()->route('terapis.index')->with('success', 'Terapis updated successfully.');
    }

    public function destroy(Terapis $object)
    {
        $object->delete();

        return redirect()->route('terapis.index')->with('success', 'Terapis deleted successfully.');
    }
}
