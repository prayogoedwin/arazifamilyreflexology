<?php

namespace App\Http\Controllers\Pelanggan;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan\PelangganPoin;
use Yajra\DataTables\Facades\DataTables;


class PelangganPoinController extends Controller
{
    protected PelangganPoin $model;


    public function __construct()
    {
        $this->model = new PelangganPoin();
    }


    public function index()
    {
        $structure = (new PelangganPoin())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = PelangganPoin::query()->with('pelanggan');
            
            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-pelanggan-poins')) {
                        $actions .= '<a href="' . route('pelanggan-poins.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-pelanggan-poins')) {
                        $actions .= '<a href="' . route('pelanggan-poins.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-pelanggan-poins')) {
                        $actions .= '<form action="' . route('pelanggan-poins.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }
                    
                    return $actions;
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->editColumn('tanggal_dapat', function ($row) {
                    return $row->tanggal_dapat ? $row->tanggal_dapat->format('Y-m-d H:i') : '';
                })
                ->rawColumns(['actions',])
                ->make(true);
        }
    }

    public function show(PelangganPoin $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new PelangganPoin())->structure();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object = PelangganPoin::create($validatedData);

        return redirect()->route('pelanggan-poins.index')->with('success', 'Pelanggan Poin created successfully.');
    }

    public function edit(PelangganPoin $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, PelangganPoin $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object->update($validatedData);

        return redirect()->route('pelanggan-poins.index')->with('success', 'Pelanggan Poin updated successfully.');
    }

    public function destroy(PelangganPoin $object)
    {
        $object->delete();
        return redirect()->route('pelanggan-poins.index')->with('success', 'Pelanggan Poin deleted successfully.');
    }
}
