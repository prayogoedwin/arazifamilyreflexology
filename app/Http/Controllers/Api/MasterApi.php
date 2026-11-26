<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Master\Provinsi;
use App\Models\Master\KabKota;


class MasterApi extends Controller
{
    public function getProvinsi()
    {
        $provinsi = Provinsi::all();
        return response()->json($provinsi);
    }
    
    public function getKabKota(Request $request)
    {
        $kabKota = KabKota::when($request->provinsi_id, function ($query) use ($request) {
            $query->where('provinsi_id', $request->provinsi_id);
        })->get();
        return response()->json($kabKota);
    }
}
