<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Penjualan\Penjualan;
use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use App\Support\CabangScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $bisaPilihCabang = CabangScope::canSelectCabang($user);
        $selectedCabangId = CabangScope::resolveSelectedCabangId($request, $user);

        if (! $bisaPilihCabang && ! $selectedCabangId) {
            return redirect()->route('penjualans.pilihCabang');
        }

        $selectedDate = now()->toDateString();
        if ($request->filled('tanggal')) {
            $selectedDate = $request->input('tanggal');
        }

        $orders = Penjualan::query()->whereDate('start_at', $selectedDate);

        if ($selectedCabangId) {
            $orders->where('cabang_id', $selectedCabangId);
        }

        $cabangs = Cabang::query()->orderBy('name')->get(['id', 'name']);
        $selectedCabangNama = $selectedCabangId
            ? optional($cabangs->firstWhere('id', $selectedCabangId))->name
            : null;
        $ruangs = Ruang::query()
            ->when($selectedCabangId, fn ($query) => $query->where('cabang_id', $selectedCabangId))
            ->orderBy('name')
            ->get(['id', 'name']);
        $terapisList = Terapis::query()
            ->when($selectedCabangId, fn ($query) => $query->where('cabang_id', $selectedCabangId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalOrders = (clone $orders)->count();
        $countComplete = (clone $orders)->where('status', 'completed')->count();
        $countCancelled = (clone $orders)->where('status', 'cancelled')->count();
        $countProgress = (clone $orders)->where('status', 'in_progress')->count();
        $countBooking = (clone $orders)->where('status', 'booking')->count();

        $dayStart = Carbon::parse($selectedDate)->startOfDay();
        $dayEnd = Carbon::parse($selectedDate)->endOfDay();
        $jadwal = Task::query()
            ->with(['ruangs:id,name', 'terapis:id,name', 'penjualan:id,status,no_invoice'])
            ->where('start_at', '<=', $dayEnd)
            ->where('end_at', '>=', $dayStart)
            ->where(function ($statusQuery) {
                $statusQuery->whereNull('penjualan_id')
                    ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
            })
            ->when($selectedCabangId, fn ($query) => $query->where('cabang_id', $selectedCabangId))
            ->orderBy('start_at')
            ->get();

        return view('dashboard', compact(
            'totalOrders',
            'countComplete',
            'countCancelled',
            'countProgress',
            'countBooking',
            'selectedDate',
            'cabangs',
            'selectedCabangId',
            'selectedCabangNama',
            'bisaPilihCabang',
            'jadwal',
            'ruangs',
            'terapisList'
        ));
    }

    public function ruangTable(Request $request)
    {
        $cabangId = CabangScope::resolveSelectedCabangId($request, auth()->user());
        $date = $request->input('tanggal', now()->toDateString());
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();
        $now = now();
        $isToday = $dayStart->isSameDay($now);

        $taskFilter = $this->makeTaskFilter($dayStart, $dayEnd);

        $query = Ruang::query()->with(['tasks' => function ($taskQuery) use ($taskFilter) {
            $taskFilter($taskQuery);
            $taskQuery->orderBy('start_at');
        }]);

        $this->applyCabangFilter($query, $cabangId);

        if ($request->filled('ruang_id')) {
            $query->where('id', $request->input('ruang_id'));
        }

        $status = $request->input('status');
        if ($status === 'available') {
            $query->whereDoesntHave('tasks', $taskFilter);
        } elseif ($status === 'busy') {
            if (! $isToday) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('tasks', function ($q) use ($taskFilter, $now) {
                    $taskFilter($q);
                    $q->where('start_at', '<=', $now)->where('end_at', '>=', $now);
                });
            }
        } elseif ($status === 'booked') {
            $query->whereHas('tasks', $taskFilter);
            if ($isToday) {
                $query->whereDoesntHave('tasks', function ($q) use ($taskFilter, $now) {
                    $taskFilter($q);
                    $q->where('start_at', '<=', $now)->where('end_at', '>=', $now);
                });
            }
        }

        return DataTables::of($query)
            ->addColumn('status', fn ($row) => $this->ruangScheduleStatus($row->tasks, $now, $isToday))
            ->addColumn('mulai', fn ($row) => $this->scheduleTimes($row->tasks, 'start_at'))
            ->addColumn('selesai', fn ($row) => $this->scheduleTimes($row->tasks, 'end_at'))
            ->rawColumns(['mulai', 'selesai'])
            ->make(true);
    }

    public function terapisTable(Request $request)
    {
        $cabangId = CabangScope::resolveSelectedCabangId($request, auth()->user());
        $date = $request->input('tanggal', now()->toDateString());
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();
        $now = now();
        $isToday = $dayStart->isSameDay($now);

        $taskFilter = $this->makeTaskFilter($dayStart, $dayEnd);

        $query = Terapis::query()->with(['tasks' => function ($taskQuery) use ($taskFilter) {
            $taskFilter($taskQuery);
            $taskQuery->orderBy('start_at');
        }]);

        $this->applyCabangFilter($query, $cabangId);

        if ($request->filled('terapis_id')) {
            $query->where('id', $request->input('terapis_id'));
        }

        $status = $request->input('status');
        if (in_array($status, ['not_ready', 'not ready'], true)) {
            $query->where('status', '!=', 'Ready');
        } elseif ($status === 'available') {
            $query->where('status', 'Ready');
            if ($isToday) {
                $query->whereDoesntHave('tasks', function ($q) use ($taskFilter, $now) {
                    $taskFilter($q);
                    $q->where('end_at', '>=', $now);
                });
            } else {
                $query->whereDoesntHave('tasks', $taskFilter);
            }
        } elseif ($status === 'busy') {
            if (! $isToday) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('status', 'Ready')
                    ->whereHas('tasks', function ($q) use ($taskFilter, $now) {
                        $taskFilter($q);
                        $q->where('start_at', '<=', $now)->where('end_at', '>=', $now);
                    });
            }
        } elseif ($status === 'booked') {
            $query->where('status', 'Ready');
            if ($isToday) {
                $query->whereHas('tasks', function ($q) use ($taskFilter, $now) {
                    $taskFilter($q);
                    $q->where('start_at', '>', $now);
                })->whereDoesntHave('tasks', function ($q) use ($taskFilter, $now) {
                    $taskFilter($q);
                    $q->where('start_at', '<=', $now)->where('end_at', '>=', $now);
                });
            } else {
                $query->whereHas('tasks', $taskFilter);
            }
        }

        return DataTables::of($query)
            ->addColumn('status', fn ($row) => $this->terapisScheduleStatus($row, $now, $isToday))
            ->addColumn('mulai', fn ($row) => $this->scheduleTimes($row->tasks, 'start_at'))
            ->addColumn('selesai', fn ($row) => $this->scheduleTimes($row->tasks, 'end_at'))
            ->rawColumns(['mulai', 'selesai'])
            ->make(true);
    }

    private function makeTaskFilter(Carbon $dayStart, Carbon $dayEnd): \Closure
    {
        return function ($taskQuery) use ($dayStart, $dayEnd) {
            $taskQuery->where('start_at', '<=', $dayEnd)
                ->where('end_at', '>=', $dayStart)
                ->where(function ($statusQuery) {
                    $statusQuery->whereNull('penjualan_id')
                        ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
                });
        };
    }

    private function applyCabangFilter($query, ?int $cabangId): void
    {
        if ($cabangId) {
            $query->where('cabang_id', $cabangId);
        } elseif (! CabangScope::canSelectCabang(auth()->user())) {
            $query->whereRaw('1 = 0');
        }
    }

    private function ruangScheduleStatus($tasks, Carbon $now, bool $isToday): string
    {
        if ($tasks->isEmpty()) {
            return 'available';
        }

        if ($isToday && $tasks->contains(fn ($task) => $task->start_at <= $now && $task->end_at >= $now)) {
            return 'busy';
        }

        return 'booked';
    }

    private function terapisScheduleStatus(Terapis $terapis, Carbon $now, bool $isToday): string
    {
        if ($terapis->status !== 'Ready') {
            return 'not ready';
        }

        $tasks = $terapis->tasks;

        if ($isToday) {
            if ($tasks->contains(fn ($task) => $task->start_at <= $now && $task->end_at >= $now)) {
                return 'busy';
            }

            if ($tasks->contains(fn ($task) => $task->start_at > $now)) {
                return 'booked';
            }

            return 'available';
        }

        return $tasks->isEmpty() ? 'available' : 'booked';
    }

    private function scheduleTimes($tasks, string $field): string
    {
        if ($tasks->isEmpty()) {
            return '-';
        }

        return $tasks
            ->map(fn ($task) => e($task->{$field}?->format('H:i') ?? '-'))
            ->implode('<br>');
    }
}
