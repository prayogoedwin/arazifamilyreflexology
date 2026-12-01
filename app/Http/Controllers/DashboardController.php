<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {

        $visitorCount = \App\Models\Visitor::count();

        $totalRevenue = \App\Models\Penjualan\Penjualan::get()
            ->sum(fn ($penjualan) => $penjualan->totalPembayaran());



        $totalOrders = \App\Models\Penjualan\Penjualan::count();
        $totalCustomers = \App\Models\Pelanggan\Pelanggan::count();


        return view('dashboard', compact('visitorCount', 'totalRevenue', 'totalOrders', 'totalCustomers'));
    }
}
