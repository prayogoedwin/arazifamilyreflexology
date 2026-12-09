<?php

namespace App\Http\Controllers;

use App\Models\Ruang;
use Illuminate\Http\Request;
use App\Models\Penjualan\Penjualan;
use App\Models\Cabang;
use App\Models\Task;
use App\Models\Terapis;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // dd($request->all(), session()->all());
        //hanya owner, admin dan super-admin yang bisa masuk dashboard tanpa ada session
        if (!session()->has('selected_cabang_id') && !auth()->user()->hasRoles(['owner', 'admin', 'super-admin'])) {
            //redirect ke penjualan untuk pilih cabang
            return redirect()->route('penjualans.index');
        }

        $bisaPilihCabang = auth()->user()->hasRoles(['owner', 'admin', 'super-admin']);

        $selectedCabangId = null;
        if (session()->has('selected_cabang_id')) {
            //kalau bisa pilih cabang, jangan ambil dari session, tunggu input dari request
            if (!$bisaPilihCabang) {
                $selectedCabangId = session('selected_cabang_id');
            }
        }
        if ($bisaPilihCabang && $request->has('cabang') && $request->input('cabang') != '') {
            $selectedCabangId = $request->input('cabang');
        }


        $orders = Penjualan::query();
        $cabangs = Cabang::get();

        if ($selectedCabangId) {
            $orders->where('cabang_id', $selectedCabangId);
        }

        $selectedDate = now()->format('Y-m-d');
        if ($request->has('tanggal') && $request->input('tanggal') != '') {
            $selectedDate = $request->input('tanggal');
            $orders->whereDate('created_at', $selectedDate);
        }

        $totalOrders = $orders->count();
        $countComplete = $orders->where('status', 'completed')->count();
        $countCancelled = $orders->where('status', 'cancelled')->count();
        $countProgress = $orders->where('status', 'in_progress')->count();
        $countBooking = $orders->where('status', 'booking')->count();

        // dd($selectedCabangId, $selectedDate, session()->all());


        return view('dashboard', compact('totalOrders', 'countComplete', 'countCancelled', 'countProgress', 'countBooking', 'selectedDate', 'cabangs', 'selectedCabangId', 'bisaPilihCabang'));
    }

    public function ruangTable(Request $request)
    {
        $cabangId = $request->input('cabangId');
        $query = Ruang::query();
        if ($request->has('cabangId') && $cabangId != '') {
            $query->where('cabang_id', $cabangId);
        }

        return DataTables::of($query)
            ->addColumn('status', function ($row) {
                return $row->status() ?? '-';
            })
            ->addColumn('mulai', function ($row) {
                return $row->currentTask()->start_at ?? '-';
            })
            ->addColumn('selesai', function ($row) {
                return $row->currentTask()->end_at ?? '-';
            })
            ->rawColumns(['status', 'mulai', 'selesai'])
            ->make(true);
    }

    public function terapisTable(Request $request)
    {
        $cabangId = $request->input('cabangId');
        $query = Terapis::query();
        if ($request->has('cabangId') && $cabangId != '') {
            $query->where('cabang_id', $cabangId);
        }

        return DataTables::of($query)

            ->addColumn('booking', function ($row) {
                $bookingCount = $row->tasks()
                    ->whereHas('penjualan', function ($query) {
                        $query->where('status', 'booking');
                    })
                    ->count();

                return $bookingCount;
            })
            ->addColumn('progress', function ($row) {
                $progressCount = $row->tasks()
                    ->whereHas('penjualan', function ($query) {
                        $query->where('status', 'in_progress');
                    })
                    ->count();

                return $progressCount;
            })
            ->addColumn('completed', function ($row) {
                $completedCount = $row->tasks()
                    ->whereHas('penjualan', function ($query) {
                        $query->where('status', 'completed');
                    })
                    ->count();

                return $completedCount;
            })
            ->addColumn('cancelled', function ($row) {
                $cancelledCount = $row->tasks()
                    ->whereHas('penjualan', function ($query) {
                        $query->where('status', 'cancelled');
                    })
                    ->count();

                return $cancelledCount;
            })
            ->make(true);
    }
}
