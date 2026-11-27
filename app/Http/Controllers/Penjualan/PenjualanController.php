<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Layanan\Layanan;
use App\Models\Penjualan\Penjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Writer\Pdf;
use Yajra\DataTables\Facades\DataTables;


class PenjualanController extends Controller
{
    protected Penjualan $model;


    public function __construct()
    {
        $this->model = new Penjualan();
    }


    public function index()
    {
        $structure = (new Penjualan())->structure();

        return view('dynamiccrud.index', $structure);
    }

    

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {


            $penjualans = Penjualan::query()->with('pelanggan');

            return DataTables::of($penjualans)
                ->addIndexColumn()
                ->editColumn('start_at', function ($penjualan) {
                    return $penjualan->start_at ? $penjualan->start_at->format('Y-m-d H:i') : '';
                })
                ->editColumn('end_at', function ($penjualan) {
                    return $penjualan->end_at ? $penjualan->end_at->format('Y-m-d H:i') : '';
                })
                ->addColumn('actions', function ($penjualan) {
                    $actions = '';

                    if (auth()->user()->hasPermission('show-penjualans')) {
                        $actions .= '<a href="' . route('penjualans.show', $penjualan) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-penjualans')) {
                        $actions .= '<a href="' . route('penjualans.edit', $penjualan) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }

                    if (auth()->user()->hasPermission('delete-penjualans')) {
                        $actions .= '<form action="' . route('penjualans.destroy', $penjualan) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }

                    return $actions;
                })
                ->editColumn('created_at', function ($penjualan) {
                    return $penjualan->created_at ? $penjualan->created_at->format('Y-m-d H:i:s') : '';
                })
                ->rawColumns(['actions',])
                ->make(true);
        }
    }

    public function show(Penjualan $object)
    {
        $penjualan = $object;

        $pdf = Pdf::loadView('exports.nota', compact('penjualan'))
            ->setPaper('a4', 'portrait');

        // Stream untuk melihat di browser, atau download() untuk langsung unduh
        return $pdf->download('Nota-' . $penjualan->no_invoice . '.pdf');
    }

    public function cetak(Penjualan $object)
    {
        $structure = $object->structure();
        $data = $object;
        return view('penjualans.cetak', array_merge($structure, ['data' => $data, 'penjualan' => $object]));
    }

    public function create()
    {
        $structure = (new Penjualan())->structure();
        $layanans = Layanan::query()->with('layananKategori')->get();
        $layanan_options = [];
        foreach ($layanans as $layanan) {
            $layanan_options[$layanan->id] = $layanan->layananKategori->name . ' ' . $layanan->name;
        }
        $layanan_data = [];

        foreach ($layanans as $layanan) {
            $layanan_data[$layanan->id] = [
                'name' => $layanan->name,
                'keterangan' => $layanan->keterangan,
                'harga' => $layanan->harga,
            ];
        }


        return view('penjualans.create', array_merge($structure, ['layanan_options' => $layanan_options, 'layanan_data' => $layanan_data]));
    }

    public function store(Request $request)
    {

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'details' => ['required', 'array', 'min:1'],
            
        ]);

        // dd($validatedData);


        DB::transaction(function () use ($validatedData) {

            // Simpan data pembelian
            $penjualan = Penjualan::create(
                collect($validatedData)->except('details')->toArray()
            );

            // Simpan semua detail pembelian
            $penjualan->details()->createMany(
                $validatedData['details']
            );


            
        });

        return redirect()->route('penjualans.index')->with('success', 'Penjualan created successfully.');
    }

    public function edit(Penjualan $penjualan)
    {
        $structure = (new Penjualan())->structure();
        $layanans = Layanan::query()->with('layananKategori')->get();
        $layanan_options = [];
        foreach ($layanans as $layanan) {
            $layanan_options[$layanan->id] = $layanan->layananKategori->name . ' ' . $layanan->name;
        }
        $layanan_data = [];

        foreach ($layanans as $layanan) {
            $layanan_data[$layanan->id] = [
                'name' => $layanan->name,
                'keterangan' => $layanan->keterangan,
                'harga' => $layanan->harga,
            ];
        }


        return view('penjualans.edit', array_merge($structure, ['layanan_options' => $layanan_options, 'layanan_data' => $layanan_data, 'penjualan' => $penjualan]));
    }

    public function update(Request $request, Penjualan $penjualan)
    {

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
            'details' => ['required', 'array', 'min:1'],

        ]);


        DB::transaction(function () use ($validatedData, $penjualan) {



            // Simpan data pembelian
            $penjualan->update(
                collect($validatedData)->except('details')->toArray()
            );
            $penjualan = $penjualan->fresh();

            //hapus detail pembelian lama jika ada
            $penjualan->details()->delete();

            // Simpan semua detail pembelian
            $penjualan->details()->createMany(
                $validatedData['details']
            );

            
        });

        return redirect()->route('penjualans.index')->with('success', 'Penjualan updated successfully.');
    }

    public function destroy(Penjualan $penjualan)
    {
        $penjualan->delete();
        return redirect()->route('penjualans.index')->with('success', 'Penjualan deleted successfully.');
    }
}
