<?php

namespace App\Http\Controllers\Layanan;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Layanan\LayananKategori;
use Yajra\DataTables\Facades\DataTables;


class LayananKategoriController extends Controller
{
    protected LayananKategori $model;


    public function __construct()
    {
        $this->model = new LayananKategori();
    }


    public function index()
    {
        $structure = (new LayananKategori())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = LayananKategori::query();
            
            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-layanan-kategoris')) {
                        $actions .= '<a href="' . route('layanan-kategoris.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-layanan-kategoris')) {
                        $actions .= '<a href="' . route('layanan-kategoris.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-layanan-kategoris')) {
                        $actions .= '<form action="' . route('layanan-kategoris.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }
                    
                    return $actions;
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->rawColumns(['actions',])
                ->make(true);
        }
    }

    public function show(LayananKategori $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new LayananKategori())->structure();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object = LayananKategori::create($validatedData);

        return redirect()->route('layanan-kategoris.index')->with('success', 'Layanan Kategori created successfully.');
    }

    public function edit(LayananKategori $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, LayananKategori $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object->update($validatedData);

        return redirect()->route('layanan-kategoris.index')->with('success', 'Layanan Kategori updated successfully.');
    }

    public function destroy(LayananKategori $object)
    {
        $object->delete();
        return redirect()->route('layanan-kategoris.index')->with('success', 'Layanan Kategori deleted successfully.');
    }
}
