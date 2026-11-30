<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use Yajra\DataTables\Facades\DataTables;

class MaintenanceController extends Controller
{
    protected Maintenance $model;


    public function __construct()
    {
        $this->model = new Maintenance();
    }


    public function index()
    {
        $structure = (new Maintenance())->structure();

        $currentStatus = Maintenance::latest()->first()?->status ?? 'normal';

        return view('maintenances.index', array_merge($structure, [
            'currentStatus' => $currentStatus
        ]));
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Maintenance::query();
            
            return DataTables::of($objects)
                ->addIndexColumn()
                
                ->make(true);
        }
    }


    public function setMaintenance(Request $request)
    {
        $validatedData = $request->validate([
            'perkiraan_selesai' => 'required|date'
        ]);

        $object = Maintenance::create([
            'perkiraan_selesai' => $validatedData['perkiraan_selesai'],
            'status' => 'maintenance'
        ]);

        return redirect()->route('maintenances.index')->with('success', 'Maintenance created successfully.');
    }

    public function setNormal(Request $request)
    {
        

        $object = Maintenance::create([
            'status' => 'normal'
        ]);

        return redirect()->route('maintenances.index')->with('success', 'Maintenance created successfully.');
    }

    
}
