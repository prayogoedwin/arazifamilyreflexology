<?php

namespace App\Http\Controllers;

use App\Models\Terapis;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;


class TerapisController extends Controller
{
    protected Terapis $model;


    public function __construct()
    {
        $this->model = new Terapis();
    }


    public function index()
    {
        $structure = (new Terapis())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Terapis::with('cabang');
            
            return DataTables::of($objects)
                ->addIndexColumn()
                
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-terapis')) {
                        $actions .= '<a href="' . route('terapis.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-terapis')) {
                        $actions .= '<a href="' . route('terapis.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-terapis')) {
                        $actions .= '<form action="' . route('terapis.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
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

    public function show(Terapis $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new Terapis())->structure();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object = Terapis::create($validatedData);

        return redirect()->route('terapis.index')->with('success', 'Terapis created successfully.');
    }

    public function edit(Terapis $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, Terapis $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object->update($validatedData);

        return redirect()->route('terapis.index')->with('success', 'Terapis updated successfully.');
    }

    public function destroy(Terapis $object)
    {
        $object->delete();
        return redirect()->route('terapis.index')->with('success', 'Terapis deleted successfully.');
    }
}
