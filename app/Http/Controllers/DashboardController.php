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
            'jadwal'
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

        $query = Ruang::query()->with(['tasks' => function ($taskQuery) use ($dayStart, $dayEnd) {
            $taskQuery->where('start_at', '<=', $dayEnd)
                ->where('end_at', '>=', $dayStart)
                ->where(function ($statusQuery) {
                    $statusQuery->whereNull('penjualan_id')
                        ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
                })
                ->orderBy('start_at');
        }]);

        if ($cabangId) {
            $query->where('cabang_id', $cabangId);
        } elseif (! CabangScope::canSelectCabang(auth()->user())) {
            $query->whereRaw('1 = 0');
        }

        return DataTables::of($query)
            ->addColumn('status', fn ($row) => $this->scheduleStatus($row->tasks, $now, $isToday))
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

        $query = Terapis::query()->with(['tasks' => function ($taskQuery) use ($dayStart, $dayEnd) {
            $taskQuery->where('start_at', '<=', $dayEnd)
                ->where('end_at', '>=', $dayStart)
                ->where(function ($statusQuery) {
                    $statusQuery->whereNull('penjualan_id')
                        ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
                })
                ->orderBy('start_at');
        }]);

        if ($cabangId) {
            $query->where('cabang_id', $cabangId);
        } elseif (! CabangScope::canSelectCabang(auth()->user())) {
            $query->whereRaw('1 = 0');
        }

        return DataTables::of($query)
            ->addColumn('status', fn ($row) => $this->scheduleStatus($row->tasks, $now, $isToday))
            ->addColumn('mulai', fn ($row) => $this->scheduleTimes($row->tasks, 'start_at'))
            ->addColumn('selesai', fn ($row) => $this->scheduleTimes($row->tasks, 'end_at'))
            ->rawColumns(['mulai', 'selesai'])
            ->make(true);
    }

    private function scheduleStatus($tasks, Carbon $now, bool $isToday): string
    {
        if ($tasks->isEmpty()) {
            return 'available';
        }

        if ($isToday && $tasks->contains(fn ($task) => $task->start_at <= $now && $task->end_at >= $now)) {
            return 'busy';
        }

        return 'booked';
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
