<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\Cabang;
use App\Models\Layanan\Layanan;
use App\Models\Visitor;

class PublicWeb extends Controller
{
    public function index()
    {
        $settings = Setting::allAsObject();
        $cabangs  = Cabang::get();
        $layanans  = Layanan::get();

        // hitung pengunjung situs web
        if (!session()->has('visited')) {
            Visitor::create([
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            session()->put('visited', true);
        }
        return view('public.index', compact('settings', 'cabangs', 'layanans'));
    }
}
