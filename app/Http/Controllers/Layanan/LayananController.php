<?php

namespace App\Http\Controllers\Layanan;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Layanan\Layanan;
use Yajra\DataTables\Facades\DataTables;

class LayananController extends Controller
{
    protected Layanan $model;


    public function __construct()
    {
        $this->model = new Layanan();
    }


    public function index()
    {
        $structure = (new Layanan())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Layanan::query()
            ->select('layanans.*')
            ->with('layananKategori');
            
            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-layanans')) {
                        $actions .= '<a href="' . route('layanans.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-layanans')) {
                        $actions .= '<a href="' . route('layanans.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-layanans')) {
                        $actions .= '<form action="' . route('layanans.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }
                    
                    return $actions;
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->editColumn('harga', function ($row) {
                    return $row->harga ? $this->formatRupiah($row->harga) : '';
                })
                ->rawColumns(['actions',])
                ->make(true);
        }
    }

    public function show(Layanan $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new Layanan())->structure();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object = Layanan::create($validatedData);

        return redirect()->route('layanans.index')->with('success', 'Layanan created successfully.');
    }

    public function edit(Layanan $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, Layanan $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object->update($validatedData);

        return redirect()->route('layanans.index')->with('success', 'Layanan updated successfully.');
    }

    public function destroy(Layanan $object)
    {
        $object->delete();
        return redirect()->route('layanans.index')->with('success', 'Layanan deleted successfully.');
    }
}
