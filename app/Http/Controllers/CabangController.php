<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\User;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;


class CabangController extends Controller
{
    protected Cabang $model;


    public function __construct()
    {
        $this->model = new Cabang();
    }


    public function index()
    {
        $structure = (new Cabang())->structure();
        // dd($structure);
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Cabang::query();
            
            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-cabangs')) {
                        $actions .= '<a href="' . route('cabangs.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-cabangs')) {
                        $actions .= '<a href="' . route('cabangs.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-cabangs')) {
                        $actions .= '<form action="' . route('cabangs.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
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

    public function show(Cabang $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new Cabang())->structure();
        

        $kasir_options = User::whereHas('roles', function ($query) {
            $query->where('name', 'kasir');
        })->pluck('name', 'id');

        



        return view('cabangs.create', array_merge($structure, ['kasir_options' => $kasir_options]));
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
            'kasirs' => 'array',
            'kasirs.*.kasir_id' => 'required|exists:users,id',
        ]);

        $object = Cabang::create($validatedData);

        if (isset($validatedData['kasirs'])) {
            foreach ($validatedData['kasirs'] as $kasir) {
                $object->kasirs()->attach($kasir['kasir_id']);
            }
        }

        return redirect()->route('cabangs.index')->with('success', 'Cabang created successfully.');
    }

    public function edit(Cabang $object)
    {
        $structure = $object->structure();
        $data = $object;

        $kasir_options = User::whereHas('roles', function ($query) {
            $query->where('name', 'kasir');
        })->pluck('name', 'id');

        return view('cabangs.edit', array_merge($structure, ['data' => $data, 'kasir_options' => $kasir_options]));
    }

    public function update(Request $request, Cabang $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'kasirs' => 'array',
            'kasirs.*.kasir_id' => 'required|exists:users,id',
        ]);

        $object->update($validatedData);

        if (isset($validatedData['kasirs'])) {
            $object->kasirs()->sync(array_column($validatedData['kasirs'], 'kasir_id'));
        } else {
            $object->kasirs()->detach();
        }

        return redirect()->route('cabangs.index')->with('success', 'Cabang updated successfully.');
    }

    public function destroy(Cabang $object)
    {
        $object->delete();
        return redirect()->route('cabangs.index')->with('success', 'Cabang deleted successfully.');
    }
}
