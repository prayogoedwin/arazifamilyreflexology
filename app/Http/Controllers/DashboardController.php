<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Penjualan\Penjualan;
use App\Models\Ruang;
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
            'bisaPilihCabang'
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
            ->addColumn('status', function ($row) use ($now, $isToday) {
                $current = $this->currentRoomTask($row, $now, $isToday);

                if ($current) {
                    return 'busy';
                }

                return $row->tasks->isNotEmpty() ? 'booked' : 'available';
            })
            ->addColumn('mulai', function ($row) use ($now, $isToday) {
                return $this->shownRoomTask($row, $now, $isToday)?->start_at?->format('Y-m-d H:i') ?? '-';
            })
            ->addColumn('selesai', function ($row) use ($now, $isToday) {
                return $this->shownRoomTask($row, $now, $isToday)?->end_at?->format('Y-m-d H:i') ?? '-';
            })
            ->rawColumns(['status', 'mulai', 'selesai'])
            ->make(true);
    }

    public function terapisTable(Request $request)
    {
        $cabangId = CabangScope::resolveSelectedCabangId($request, auth()->user());
        $date = $request->input('tanggal', now()->toDateString());
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();

        $dayTask = function ($taskQuery) use ($dayStart, $dayEnd) {
            $taskQuery->where('start_at', '<=', $dayEnd)->where('end_at', '>=', $dayStart);
        };

        $query = Terapis::query()->withCount([
            'tasks as booking_count' => fn ($taskQuery) => $dayTask($taskQuery)->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'booking')),
            'tasks as progress_count' => fn ($taskQuery) => $dayTask($taskQuery)->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'in_progress')),
            'tasks as completed_count' => fn ($taskQuery) => $dayTask($taskQuery)->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'completed')),
            'tasks as cancelled_count' => fn ($taskQuery) => $dayTask($taskQuery)->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'cancelled')),
        ]);

        if ($cabangId) {
            $query->where('cabang_id', $cabangId);
        } elseif (! CabangScope::canSelectCabang(auth()->user())) {
            $query->whereRaw('1 = 0');
        }

        return DataTables::of($query)
            ->addColumn('booking', fn ($row) => $row->booking_count)
            ->addColumn('progress', fn ($row) => $row->progress_count)
            ->addColumn('completed', fn ($row) => $row->completed_count)
            ->addColumn('cancelled', fn ($row) => $row->cancelled_count)
            ->make(true);
    }

    private function currentRoomTask(Ruang $row, Carbon $now, bool $isToday)
    {
        if (! $isToday) {
            return null;
        }

        return $row->tasks->first(fn ($task) => $task->start_at <= $now && $task->end_at >= $now);
    }

    private function shownRoomTask(Ruang $row, Carbon $now, bool $isToday)
    {
        $current = $this->currentRoomTask($row, $now, $isToday);

        if ($current) {
            return $current;
        }

        if ($isToday) {
            $upcoming = $row->tasks->first(fn ($task) => $task->start_at > $now);

            if ($upcoming) {
                return $upcoming;
            }
        }

        return $row->tasks->first();
    }
}
