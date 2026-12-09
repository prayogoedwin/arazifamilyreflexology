<?php

namespace App\Http\Controllers\Pelanggan;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan\Pelanggan;
use Yajra\DataTables\Facades\DataTables;


class PelangganController extends Controller
{
    protected Pelanggan $model;


    public function __construct()
    {
        $this->model = new Pelanggan();
    }


    public function index()
    {
        $structure = (new Pelanggan())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $objects = Pelanggan::query()->with('kabKota');
            
            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('foreign_id', function ($row) {
                    return $row->foreign ? $row->foreign->name : '';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-pelanggans')) {
                        $actions .= '<a href="' . route('pelanggans.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-pelanggans')) {
                        $actions .= '<a href="' . route('pelanggans.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-pelanggans')) {
                        $actions .= '<form action="' . route('pelanggans.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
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

    public function show(Pelanggan $object)
    {
        //validasi auth
        //jika user hasrole pelanggan, pastikan pelanggan yang diakses adalah miliknya
        if (auth()->user()->hasRole('customer')) {
            $pelanggan = auth()->user()->pelanggans()->first();
            if ($pelanggan && $pelanggan->id !== $object->id) {
                abort(403, 'Unauthorized action.');
            }
        }
        $structure = $object->structure();
        $data = $object;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new Pelanggan())->structure();
        // dd($structure);
        return view('pelanggans.create', $structure);
    }

    public function store(Request $request)
    {
        //fix value on off dari checkbox
        if ($request->has('is_member')) {
            $request->merge(['is_member' => $request->input('is_member') ? true : false]);
        }


        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object = Pelanggan::create($validatedData);

        return redirect()->route('pelanggans.index')->with('success', 'Pelanggan created successfully.');
    }

    public function edit(Pelanggan $object)
    {
        $object->load('kabKota.provinsi');
        // dd($object);

        $structure = $object->structure();
        $data = $object;
        return view('pelanggans.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, Pelanggan $object)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $object->update($validatedData);

        return redirect()->route('pelanggans.index')->with('success', 'Pelanggan updated successfully.');
    }

    public function destroy(Pelanggan $object)
    {
        $object->delete();
        return redirect()->route('pelanggans.index')->with('success', 'Pelanggan deleted successfully.');
    }
}
