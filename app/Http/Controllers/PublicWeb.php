<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\Cabang;
use App\Models\layanan\Layanan;

class PublicWeb extends Controller
{
    public function index()
    {
        $settings = Setting::allAsObject();
        $cabangs  = Cabang::get();
        $layanans  = Layanan::get();
        
        return view('public.index', compact('settings', 'cabangs', 'layanans'));
    }
}
