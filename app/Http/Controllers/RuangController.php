<?php

namespace App\Http\Controllers;

use App\Models\Ruang;
use Illuminate\Http\Request;

use Yajra\DataTables\Facades\DataTables;


class RuangController extends Controller
{
    protected Ruang $model;


    public function __construct()
    {
        $this->model = new Ruang();
    }


    public function index()
    {
        $structure = (new Ruang())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Ruang::query()
            ->select('ruangs.*')
            ->with('cabang');
            
            return DataTables::of($objects)
                ->addIndexColumn()
                
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-ruangs')) {
                        $actions .= '<a href="' . route('ruangs.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-ruangs')) {
                        $actions .= '<a href="' . route('ruangs.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-ruangs')) {
                        $actions .= '<form action="' . route('ruangs.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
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

    public function show(Ruang $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new Ruang())->structure();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object = Ruang::create($validatedData);

        return redirect()->route('ruangs.index')->with('success', 'Ruang created successfully.');
    }

    public function edit(Ruang $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, Ruang $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object->update($validatedData);

        return redirect()->route('ruangs.index')->with('success', 'Ruang updated successfully.');
    }

    public function destroy(Ruang $object)
    {
        $object->delete();
        return redirect()->route('ruangs.index')->with('success', 'Ruang deleted successfully.');
    }
}
