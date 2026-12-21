<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Penjualan\Penjualan;
use App\Models\Ruang;
use App\Models\Terapis;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // dd($request->all(), session()->all());
        // hanya owner, admin dan super-admin yang bisa masuk dashboard tanpa ada session
        if (! session()->has('selected_cabang_id') && ! auth()->user()->hasRoles(['owner', 'admin', 'super-admin'])) {
            // redirect ke penjualan untuk pilih cabang
            return redirect()->route('penjualans.index');
        }

        $bisaPilihCabang = auth()->user()->hasRoles(['owner', 'admin', 'super-admin']);

        $selectedCabangId = null;
        if (session()->has('selected_cabang_id')) {
            // kalau bisa pilih cabang, jangan ambil dari session, tunggu input dari request
            if (! $bisaPilihCabang) {
                $selectedCabangId = session('selected_cabang_id');
            }
        }
        if ($bisaPilihCabang && $request->has('cabang') && $request->input('cabang') != '') {
            $selectedCabangId = $request->input('cabang');
        }

        $orders = Penjualan::query();
        $cabangs = Cabang::query()->orderBy('name')->get(['id', 'name']);

        if ($selectedCabangId) {
            $orders->where('cabang_id', $selectedCabangId);
        }

        $selectedDate = now()->format('Y-m-d');
        if ($request->has('tanggal') && $request->input('tanggal') != '') {
            $selectedDate = $request->input('tanggal');
            $orders->whereDate('created_at', $selectedDate);
        }

        $totalOrders = (clone $orders)->count();
        $countComplete = (clone $orders)->where('status', 'completed')->count();
        $countCancelled = (clone $orders)->where('status', 'cancelled')->count();
        $countProgress = (clone $orders)->where('status', 'in_progress')->count();
        $countBooking = (clone $orders)->where('status', 'booking')->count();

        // dd($selectedCabangId, $selectedDate, session()->all());

        return view('dashboard', compact('totalOrders', 'countComplete', 'countCancelled', 'countProgress', 'countBooking', 'selectedDate', 'cabangs', 'selectedCabangId', 'bisaPilihCabang'));
    }

    public function ruangTable(Request $request)
    {
        $cabangId = $request->input('cabangId');
        $now = now();
        $query = Ruang::query()->with(['tasks' => function ($taskQuery) use ($now) {
            $taskQuery->where('start_at', '<=', $now)->where('end_at', '>=', $now);
        }]);
        if ($request->has('cabangId') && $cabangId != '') {
            $query->where('cabang_id', $cabangId);
        }

        return DataTables::of($query)
            ->addColumn('status', function ($row) {
                return $row->tasks->isNotEmpty() ? 'busy' : 'available';
            })
            ->addColumn('mulai', function ($row) {
                return $row->tasks->first()?->start_at ?? '-';
            })
            ->addColumn('selesai', function ($row) {
                return $row->tasks->first()?->end_at ?? '-';
            })
            ->rawColumns(['status', 'mulai', 'selesai'])
            ->make(true);
    }

    public function terapisTable(Request $request)
    {
        $cabangId = $request->input('cabangId');
        $query = Terapis::query()->withCount([
            'tasks as booking_count' => fn ($taskQuery) => $taskQuery->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'booking')),
            'tasks as progress_count' => fn ($taskQuery) => $taskQuery->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'in_progress')),
            'tasks as completed_count' => fn ($taskQuery) => $taskQuery->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'completed')),
            'tasks as cancelled_count' => fn ($taskQuery) => $taskQuery->whereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', 'cancelled')),
        ]);
        if ($request->has('cabangId') && $cabangId != '') {
            $query->where('cabang_id', $cabangId);
        }

        return DataTables::of($query)
            ->addColumn('booking', fn ($row) => $row->booking_count)
            ->addColumn('progress', fn ($row) => $row->progress_count)
            ->addColumn('completed', fn ($row) => $row->completed_count)
            ->addColumn('cancelled', fn ($row) => $row->cancelled_count)
            ->make(true);
    }
}
