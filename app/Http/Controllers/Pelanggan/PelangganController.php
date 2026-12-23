<?php

namespace App\Http\Controllers\Pelanggan;

use App\Exports\PelangganExport;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class PelangganController extends Controller
{
    protected Pelanggan $model;

    public function __construct()
    {
        $this->model = new Pelanggan;
    }

    public function index()
    {
        $structure = (new Pelanggan)->structure();

        return view('dynamiccrud.index', $structure);
    }

    public function export(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->hasRoles(['super-admin', 'owner']), 403);

        return Excel::download(new PelangganExport, 'pelanggan-'.now()->format('Y-m-d').'.xlsx');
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
                        $actions .= '<a href="'.route('pelanggans.show', $row).'" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-pelanggans')) {
                        $actions .= '<a href="'.route('pelanggans.edit', $row).'" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }

                    if (auth()->user()->hasPermission('delete-pelanggans')) {
                        $actions .= '<form action="'.route('pelanggans.destroy', $row).'" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            '.csrf_field().method_field('DELETE').'
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }

                    return $actions;
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
    }

    public function show(Pelanggan $object)
    {
        // validasi auth
        // jika user hasrole pelanggan, pastikan pelanggan yang diakses adalah miliknya
        if (auth()->user()->hasRole('customer')) {
            $pelanggan = auth()->user()->pelanggans()->first();
            if ($pelanggan && $pelanggan->id !== $object->id) {
                abort(403, 'Unauthorized action.');
            }
        }
        $structure = $object->structure();
        $data = $object->load(['pelangganPoin' => fn ($query) => $query->latest('tanggal_dapat')->latest('id')]);

        return view('pelanggans.show', array_merge($structure, ['data' => $data]));
    }

    public function historyTable(Pelanggan $object)
    {
        if (request()->ajax()) {

            $objects = $object->orders();

            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('layanan', function ($row) {
                    $layananNames = $row->details->map(function ($detail) {
                        return $detail->layanan->name.' - '.($this->formatRupiah($detail->layanan->harga));
                    })->toArray();
                    $content = implode('<br>', $layananNames);

                    return '<div style="max-height: 100px; overflow-y: auto; white-space: nowrap;">'.$content.'</div>';
                })
                ->addColumn('tanggal', function ($row) {
                    return $row->created_at ? $row->created_at->translatedFormat('Y-m-d') : '';
                })
                ->addColumn('total', function ($row) {
                    return $this->formatRupiah($row->totalHarga()) ? $this->formatRupiah($row->totalHarga()) : '';
                })
                ->addColumn('totalPoin', function ($row) {
                    return $row->totalPoin();
                })
                ->addColumn('terbayar', function ($row) {
                    return $row->totalPembayaran();
                })

                ->rawColumns(['actions', 'layanan', 'tanggal', 'total', 'totalPoin', 'terbayar'])
                ->make(true);
        }
    }

    public function create()
    {
        $structure = (new Pelanggan)->structure();

        // dd($structure);
        return view('pelanggans.create', $structure);
    }

    public function store(Request $request)
    {
        // fix value on off dari checkbox
        if ($request->has('is_member')) {
            $request->merge(['is_member' => $request->input('is_member') ? true : false]);
        }

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
        ]);

        $object = Pelanggan::create($validatedData);

        return redirect()->route('pelanggans.index')->with('success', 'Pelanggan created successfully.');
    }

    public function createAkun(Pelanggan $object)
    {
        return view('pelanggans.buatakun', ['data' => $object]);
    }

    public function storeAkun(Pelanggan $object, Request $request)
    {
        $validatedData = $request->validate([
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // dd($validatedData);

        DB::transaction(function () use ($validatedData, $object) {

            $user = User::create([
                'name' => $object->name,
                'email' => $validatedData['email'],
                'password' => bcrypt($validatedData['password']),
            ]);

            $rolePelanggan = Role::where('name', 'customer')->first();

            $user->roles()->sync([$rolePelanggan->id]);
            $user->forgetAccessCache();

            $object->user_id = $user->id;
            $object->save();
        });

        return redirect()->route('pelanggans.index')->with('success', 'Pelanggan account created successfully.');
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
            ...$this->model->getValidationRules(),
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
