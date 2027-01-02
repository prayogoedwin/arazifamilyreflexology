<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Diskon;
use App\Models\Layanan\Layanan;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Pelanggan\PelangganPoin;
use App\Models\Penjualan\Penjualan;
use App\Models\Penjualan\PenjualanPembayaran;
use App\Models\Setting;
use App\Models\Task;
use App\Services\DiskonPenerapanService;
use App\Services\PoinRedeemService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Pdf;
use Yajra\DataTables\Facades\DataTables;

class PenjualanController extends Controller
{
    protected Penjualan $model;

    public function __construct()
    {
        $this->model = new Penjualan;
    }

    public function index(Request $request)
    {

        // Cek session
        if (session()->has('selected_cabang_id')) {

            // validasi session caban
            // $user = auth()->user();
            // if ($user->hasRole('kasir') && ! $user->cabangs()->where('id', session('selected_cabang_id'))->exists()) {
            //     return redirect()->route('penjualans.pilihCabang')->with('error', 'Anda tidak memiliki akses ke cabang ini.');
            // }

            // hanya owner, admin dan super-admin yang bisa exit cabang
            $user = auth()->user();
            $canExitCabang = $user->hasRoles(['owner', 'admin', 'super-admin']);

            $structure = (new Penjualan)->structure();

            $startDate = Carbon::now()->startOfDay();
            $endDate = Carbon::now()->endOfDay();

            return view('penjualans.index', $structure, ['canExitCabang' => $canExitCabang, 'startDate' => $startDate, 'endDate' => $endDate]);
        }

        return redirect()->route('penjualans.pilihCabang');
    }

    public function pilihCabang()
    {
        $cabangs = Cabang::all();

        return view('penjualans.pilihcabang', compact('cabangs'));
    }

    // Proses simpan pilihan toko ke session
    public function simpanPilihanCabang(Request $request)
    {
        $request->validate([
            'cabang_id' => 'required|exists:cabangs,id',
            'kode_cabang' => 'nullable|string',
        ]);

        $cabang = Cabang::find($request->cabang_id);
        if ($cabang->kode_cabang && $request->kode_cabang !== $cabang->kode_cabang) {
            return back()->with('error', 'Kode cabang tidak valid.');
        }

        // Simpan ke session
        session([
            'selected_cabang_id' => $cabang->id,
            'selected_cabang_nama' => $cabang->name,
            'selected_cabang_data' => $cabang,
        ]);

        return to_route('penjualans.index')->with('status', 'Berhasil memilih cabang: ' . $cabang->name);
    }

    public function exitCabang()
    {
        session()->forget(['selected_cabang_id', 'selected_cabang_nama', 'selected_cabang_data']);

        return to_route('penjualans.pilihCabang')->with('status', 'Berhasil keluar dari cabang.');
    }

    private function canEditPenjualan($penjualan): bool
    {
        // jika user adalah owner, admin, atau super-admin, bisa edit penjualan apapun
        if (auth()->user()->hasRoles(['owner', 'admin', 'super-admin'])) {
            return true;
        }

        //jika status penjualan completed, tidak bisa di edit
        return $penjualan->status !== 'completed';
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $selectedCabangId = session('selected_cabang_id');

            $penjualans = Penjualan::query()->with('pelanggan')->where('cabang_id', $selectedCabangId);

            // apply filters based on request parameters
            if ($request->filled(['startdate', 'enddate'])) {
                $start = Carbon::parse($request->startdate)->startOfDay();
                $end = Carbon::parse($request->enddate)->endOfDay();

                $penjualans->whereBetween('created_at', [$start, $end]);
            }

            if ($request->filled('status')) {
                $penjualans->where('status', $request->status);
            }

            return DataTables::of($penjualans)
                ->addIndexColumn()
                ->editColumn('start_at', function ($penjualan) {
                    return $penjualan->start_at ? $penjualan->start_at->format('Y-m-d H:i') : '';
                })
                ->editColumn('end_at', function ($penjualan) {
                    return $penjualan->end_at ? $penjualan->end_at->format('Y-m-d H:i') : '';
                })
                ->editColumn('status_pembayaran', function ($penjualan) {
                    return $penjualan->statusPembayaran();
                })
                ->addColumn('actions', function ($penjualan) {
                    $actions = '';

                    if (auth()->user()->hasPermission('show-penjualans')) {
                        $actions .= '<a href="' . route('penjualans.show', $penjualan) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-penjualans')) {
                        if ($this->canEditPenjualan($penjualan)) {
                            $actions .= '<a href="' . route('penjualans.edit', $penjualan) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                        }
                    }

                    if (auth()->user()->hasPermission('delete-penjualans')) {
                        if ($this->canEditPenjualan($penjualan)) {
                            $actions .= '<form action="' . route('penjualans.destroy', $penjualan) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                            </form>';
                        }
                    }

                    return $actions;
                })
                ->editColumn('created_at', function ($penjualan) {
                    return $penjualan->created_at ? $penjualan->created_at->format('Y-m-d H:i:s') : '';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
    }

    public function show(Penjualan $object)
    {
        $structure = $object->structure();
        $data = $object->load('pelanggan', 'layanans', 'details.layanan', 'penjualanPembayarans');
        // dd($data);

        $printWA = $this->generateWaUrl($object);
        $poinTerkumpul = $object->pelanggan ? (int) $object->pelanggan->totalPoin() : null;
        $diskons = Diskon::query()->aktif()->orderBy('name')->get();

        if ($object->diskon_id && ! $diskons->contains('id', $object->diskon_id)) {
            $terpasang = Diskon::withTrashed()->find($object->diskon_id);
            if ($terpasang) {
                $diskons->prepend($terpasang);
            }
        }

        return view('penjualans.show', array_merge($structure, [
            'data' => $data,
            'penjualan' => $object,
            'printWA' => $printWA,
            'diskons' => $diskons,
            'poinTerkumpul' => $poinTerkumpul,
            'canEdit' => $this->canEditPenjualan($object)
        ]));
    }

    public function printOrder(Penjualan $object)
    {
        $data = $object->load('pelanggan', 'layanans', 'details', 'cabang');
        if ($data->pelanggan) {
            $data->pelanggan->setAttribute('total_poin', (int) $data->pelanggan->totalPoin());
        }
        $setting = Setting::allAsObject();

        return response()->json(['data' => $data, 'setting' => $setting]);
    }

    private function generateWaUrl(Penjualan $penjualan)
    {
        $penjualan->loadMissing('pelanggan', 'layanans', 'details', 'cabang');

        $noTelp = $penjualan->pelanggan ? $penjualan->pelanggan->no_telp : '';

        // Normalisasi nomor telepon ke format internasional 62
        $noTelp = preg_replace('/[^0-9]/', '', $noTelp);

        if (str_starts_with($noTelp, '0')) {
            $noTelp = '62' . substr($noTelp, 1);
        } elseif (str_starts_with($noTelp, '8')) {
            $noTelp = '62' . $noTelp;
        }

        $setting = Setting::allAsObject();
        $printTitle = $setting->print_title ?? null;
        $width = max((int) ($setting->width ?? 32), 20);
        $timezone = $setting->timezone ?? 'Asia/Jakarta';
        $showPoin = $setting->show_poin ?? true;
        $footer = $setting->footer ?? ['Terima kasih', 'Sampai jumpa kembali'];

        $cabang = $penjualan->cabang;
        $pelanggan = $penjualan->pelanggan;

        $rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $lineLR = function (string $left, string $right) use ($width): string {
            $space = $width - mb_strlen($left) - mb_strlen($right);
            if ($space <= 0) {
                return $left . ' ' . $right;
            }

            return $left . str_repeat(' ', $space) . $right;
        };
        $wrapText = function (?string $text) use ($width): array {
            $words = preg_split('/\s+/', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
            if (empty($words)) {
                return [];
            }
            $lines = [];
            $cur = '';
            foreach ($words as $w) {
                $candidate = trim($cur . ' ' . $w);
                if (mb_strlen($candidate) > $width) {
                    if ($cur !== '') {
                        $lines[] = $cur;
                    }
                    $cur = $w;
                } else {
                    $cur = $candidate;
                }
            }
            if ($cur !== '') {
                $lines[] = $cur;
            }

            return $lines;
        };
        $centerLine = function (string $text) use ($width): string {
            $pad = max(0, (int) floor(($width - mb_strlen($text)) / 2));

            return str_repeat(' ', $pad) . $text;
        };

        $qtyMap = [];
        foreach ($penjualan->details as $detail) {
            $qtyMap[$detail->layanan_id] = ($qtyMap[$detail->layanan_id] ?? 0) + 1;
        }

        $items = [];
        foreach ($penjualan->layanans as $layanan) {
            $qty = $qtyMap[$layanan->id] ?? 1;
            $harga = (float) $layanan->harga;
            $items[] = [
                'name' => $layanan->name,
                'qty' => $qty,
                'harga' => $harga,
                'poin' => (int) ($layanan->poin ?? 0),
                'subtotal' => $qty * $harga,
            ];
        }

        $subtotal = array_reduce($items, fn($sum, $i) => $sum + $i['subtotal'], 0);
        $diskonNominal = (float) ($penjualan->diskon_nominal ?? 0);
        $poinDigunakan = (int) ($penjualan->poin_digunakan ?? 0);
        $total = max($subtotal - $diskonNominal, 0);
        $totalPoin = array_reduce($items, fn($sum, $i) => $sum + ($i['poin'] * $i['qty']), 0);

        $fmtDate = function ($dt) use ($timezone): array {
            if (! $dt) {
                return ['tgl' => '-', 'jam' => '-'];
            }
            $c = Carbon::parse($dt)->timezone($timezone)->locale('id');

            return [
                'tgl' => $c->translatedFormat('d M Y'),
                'jam' => $c->format('H:i'),
            ];
        };

        $mulai = $fmtDate($penjualan->start_at);
        $selesai = $fmtDate($penjualan->end_at);
        $dicetak = $fmtDate(now());

        $lines = [];

        // ----- Header -----
        $headerTitle = $printTitle ?: ($cabang?->name ?? '');
        if ($headerTitle !== '') {
            $lines[] = $centerLine($headerTitle);
        }
        if ($printTitle && $cabang?->name) {
            $lines[] = $centerLine($cabang->name);
        }
        if ($cabang?->alamat) {
            foreach ($wrapText($cabang->alamat) as $alamatLine) {
                $lines[] = $centerLine($alamatLine);
            }
        }
        if ($cabang?->no_telp) {
            $lines[] = $centerLine('Telp: ' . $cabang->no_telp);
        }
        $lines[] = str_repeat('=', $width);

        // ----- Info transaksi -----
        $lines[] = $lineLR('No', $penjualan->no_invoice ?: '-');
        $lines[] = $lineLR('Status', strtoupper((string) ($penjualan->status ?: '-')));
        $lines[] = $lineLR('Tgl', $mulai['tgl']);
        // $lines[] = $lineLR('Jam', $mulai['jam'].' - '.$selesai['jam']);
        $lines[] = str_repeat('-', $width);

        // ----- Pelanggan -----
        $lines[] = $lineLR('Pelanggan', $pelanggan?->name ?: '-');
        if ($pelanggan?->no_telp) {
            $lines[] = $lineLR('Telp', $pelanggan->no_telp);
        }
        if ($pelanggan?->is_member) {
            $lines[] = $lineLR('Member', 'Ya');
        }
        if ($pelanggan?->name) {
            $lines[] = $lineLR('Poin terkumpul', (string) ((int) $pelanggan->totalPoin()));
        }
        $lines[] = str_repeat('-', $width);

        // ----- Items -----
        foreach ($items as $it) {
            foreach ($wrapText($it['name']) as $nameLine) {
                $lines[] = $nameLine;
            }
            $lines[] = $lineLR(
                '  ' . $it['qty'] . ' x ' . number_format($it['harga'], 0, ',', '.'),
                number_format($it['subtotal'], 0, ',', '.')
            );
        }
        $lines[] = str_repeat('-', $width);

        // ----- Total -----
        if ($diskonNominal > 0) {
            $lines[] = $lineLR('SUBTOTAL', $rp($subtotal));
            $lines[] = $lineLR('DISKON', '-' . $rp($diskonNominal));
        }
        if ($poinDigunakan > 0) {
            $lines[] = $lineLR('POIN DIGUNAKAN', (string) $poinDigunakan);
        }
        $lines[] = $lineLR('TOTAL', $rp($total));

        if ($showPoin && $pelanggan?->is_member && $totalPoin > 0) {
            $lines[] = $lineLR('Poin didapat', (string) $totalPoin);
        }
        $lines[] = str_repeat('=', $width);

        // ----- Footer -----
        $footerLines = is_array($footer) ? $footer : [$footer];
        foreach ($footerLines as $f) {
            $lines[] = $centerLine((string) $f);
        }
        $lines[] = $centerLine("Di kirim pesan: {$dicetak['tgl']} {$dicetak['jam']}");

        $pesan = "```\n" . implode("\n", $lines) . "\n```";

        return "https://wa.me/{$noTelp}?text=" . urlencode($pesan);
    }

    public function cetak(Penjualan $object)
    {
        $penjualan = $object;

        $pdf = Pdf::loadView('exports.nota', compact('penjualan'))
            ->setPaper('a4', 'portrait');

        // Stream untuk melihat di browser, atau download() untuk langsung unduh
        return $pdf->download('Nota-' . $penjualan->no_invoice . '.pdf');
    }

    public function storePembayaran(Request $request, $object)
    {
        $request->validate([
            'nominal' => 'required|numeric|min:1',
            'metode' => ['required', 'in:' . implode(',', array_keys(PenjualanPembayaran::METODE))],
        ]);

        $penjualan = Penjualan::findOrFail($object);

        // tidak boleh melebihi total kekurangan
        $totalKekurangan = $penjualan->totalKekurangan();
        if ($request->nominal > $totalKekurangan) {
            return redirect()
                ->back()
                ->with('error', 'Nominal pembayaran tidak boleh melebihi kekurangan.');
        }

        $penjualan->penjualanPembayarans()->create([
            'nominal' => $request->nominal,
            'metode' => $request->metode,
        ]);

        //jika sudah lunas, sekaligus ubah status menjadi completed
        // if ($penjualan->totalKekurangan() === 0 && $penjualan->status !== 'completed') {
        //     $penjualan->update(['status' => 'completed']);
        // }

        return redirect()
            ->back()
            ->with('success', 'Pembayaran berhasil ditambahkan.');
    }

    public function complete(Penjualan $object): RedirectResponse
    {
        $object->load(['details.layanan', 'penjualanPembayarans', 'pelanggan']);
        $showUrl = route('penjualans.show', $object) . '#pembayaran';

        if ($object->status === 'cancelled') {
            return redirect()
                ->to($showUrl)
                ->with('error', 'Order yang dibatalkan tidak bisa di-complete.');
        }

        if ($object->status === 'completed') {
            return redirect()
                ->to($showUrl)
                ->with('success', 'Order sudah complete.');
        }

        if (! $object->sudahLunas()) {
            return redirect()
                ->to($showUrl)
                ->with('error', 'Order harus lunas dulu sebelum di-complete.');
        }

        DB::transaction(function () use ($object) {
            $object->update(['status' => 'completed']);
            $this->beriPoinSelesai($object->fresh(['details.layanan', 'pelanggan']));
        });

        return redirect()
            ->to($showUrl)
            ->with('success', 'Order berhasil di-complete.');
    }

    public function storeDiskon(Request $request, Penjualan $object): RedirectResponse
    {
        $validated = $request->validate([
            'diskon_id' => ['nullable', 'integer'],
        ]);

        app(DiskonPenerapanService::class)->terapkan(
            $object,
            isset($validated['diskon_id']) ? (int) $validated['diskon_id'] : null
        );

        return redirect()
            ->route('penjualans.show', $object)
            ->with('success', 'Diskon order berhasil diperbarui.');
    }

    public function create()
    {
        $structure = (new Penjualan)->structure();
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

        $diskons = Diskon::query()->aktif()->orderBy('name')->get();
        $poinPelanggan = Pelanggan::query()
            ->withSum('pelangganPoin as total_poin', 'poin')
            ->get(['id'])
            ->mapWithKeys(fn(Pelanggan $pelanggan) => [(string) $pelanggan->id => (int) ($pelanggan->total_poin ?? 0)])
            ->all();

        return view('penjualans.create', array_merge($structure, [
            'layanan_options' => $layanan_options,
            'layanan_data' => $layanan_data,
            'diskons' => $diskons,
            'poinPelanggan' => $poinPelanggan,
        ]));
    }

    public function store(Request $request)
    {
        $selectedCabangId = session('selected_cabang_id');
        $request->merge(['cabang_id' => $selectedCabangId]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'details' => ['required', 'array', 'min:1'],
            'pembayaran_pertama' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['nullable', Rule::requiredIf(fn() => (float) $request->pembayaran_pertama > 0), 'in:' . implode(',', array_keys(PenjualanPembayaran::METODE))],
            'diskon_id' => ['nullable', 'integer'],
            'poin_digunakan' => ['nullable', 'integer', 'min:0'],

        ]);

        // dd($validatedData);

        $task = DB::transaction(function () use ($validatedData, $request) {

            // Simpan data pembelian
            $penjualan = Penjualan::create(
                collect($validatedData)->except(['details', 'diskon_id', 'poin_digunakan', 'pembayaran_pertama', 'metode_pembayaran'])->toArray()
            );

            // Simpan semua detail pembelian
            $penjualan->details()->createMany(
                $validatedData['details']
            );

            $penjualan = $penjualan->fresh(['details.layanan', 'penjualanPembayarans']);

            app(DiskonPenerapanService::class)->terapkan(
                $penjualan,
                isset($validatedData['diskon_id']) ? (int) $validatedData['diskon_id'] : null
            );

            $penjualan->refresh()->load(['details.layanan', 'penjualanPembayarans']);

            app(PoinRedeemService::class)->terapkan(
                $penjualan,
                (int) ($validatedData['poin_digunakan'] ?? 0)
            );

            $penjualan->refresh()->load(['details.layanan', 'penjualanPembayarans']);

            if ($request->filled('pembayaran_pertama') && (float) $request->pembayaran_pertama > $penjualan->totalKekurangan()) {
                throw ValidationException::withMessages([
                    'pembayaran_pertama' => 'Pembayaran pertama tidak boleh melebihi total setelah diskon.',
                ]);
            }

            // jika status sudah completed
            if ($penjualan->status === 'completed') {

                // pelanggan mendapatkan poin dari layanan yang dibeli
                for ($i = 0; $i < count($validatedData['details']); $i++) {
                    $detail = $validatedData['details'][$i];
                    $layanan = Layanan::find($detail['layanan_id']);
                    if ($layanan) {
                        $poin = $layanan->poin ?? 0;
                        $pelanggan = $penjualan->pelanggan ?? null;
                        if ($pelanggan) {
                            PelangganPoin::create([
                                'pelanggan_id' => $pelanggan->id,
                                'penjualan_id' => $penjualan->id,
                                'poin' => $poin,
                                'tanggal_dapat' => now(),
                                'keterangan' => 'Poin dari order ' . $penjualan->no_invoice,
                            ]);
                        }
                    }
                }
            }

            // pembayaran pertama bisa langsung lunas atau sebagian dulu
            if ($request->filled('pembayaran_pertama') && $request->pembayaran_pertama > 0) {
                $penjualan->penjualanPembayarans()->create([
                    'nominal' => $request->pembayaran_pertama,
                    'metode' => $request->metode_pembayaran,
                ]);
            }

            // buat task
            $task = Task::create([
                'title' => $penjualan->no_invoice . ' #' . $penjualan->pelanggan->name,
                'keterangan' => 'Task untuk Order #' . $penjualan->no_invoice,
                'penjualan_id' => $penjualan->id,
                'cabang_id' => $penjualan->cabang_id,
                'start_at' => $penjualan->start_at,
                'end_at' => $penjualan->end_at,
            ]);

            return $task;
        });

        return redirect()->route('tasks.edit', $task->id)->with('success', 'Penjualan created successfully.');
    }

    public function edit(Penjualan $object)
    {
        $structure = (new Penjualan)->structure();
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

        return view('penjualans.edit', array_merge($structure, ['layanan_options' => $layanan_options, 'layanan_data' => $layanan_data, 'data' => $object]));
    }

    public function update(Request $request, Penjualan $object)
    {
        $selectedCabangId = session('selected_cabang_id');
        $request->merge(['cabang_id' => $selectedCabangId]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
            'details' => ['required', 'array', 'min:1'],

        ]);

        DB::transaction(function () use ($validatedData, $object) {
            if (
                (int) $object->poin_digunakan > 0
                && (int) ($validatedData['pelanggan_id'] ?? 0) !== (int) $object->pelanggan_id
            ) {
                throw ValidationException::withMessages([
                    'pelanggan_id' => 'Pelanggan tidak bisa diganti karena poin sudah dipakai di order ini.',
                ]);
            }

            // Simpan data pembelian
            $object->update(
                collect($validatedData)->except('details')->toArray()
            );
            $object = $object->fresh();

            // hapus detail pembelian lama jika ada
            $object->details()->delete();

            // Simpan semua detail pembelian
            $object->details()->createMany(
                $validatedData['details']
            );

            $object = $object->fresh(['details.layanan', 'penjualanPembayarans']);

            app(DiskonPenerapanService::class)->hitungUlang($object);

            if ($object->status === 'cancelled') {
                app(PoinRedeemService::class)->kembalikan($object);
            }

            $object->tasks()->update([
                'cabang_id' => $object->cabang_id,
            ]);

            $object->tasks()
                ->whereDoesntHave('taskRuangs')
                ->whereDoesntHave('taskTerapis')
                ->update([
                    'start_at' => $object->start_at,
                    'end_at' => $object->end_at,
                ]);

            // jika status sudah completed
            if ($object->status === 'completed') {

                // pelanggan mendapatkan poin dari layanan yang dibeli
                for ($i = 0; $i < count($validatedData['details']); $i++) {
                    $detail = $validatedData['details'][$i];
                    $layanan = Layanan::find($detail['layanan_id']);
                    if ($layanan) {
                        $poin = $layanan->poin ?? 0;
                        $pelanggan = $object->pelanggan ?? null;
                        if ($pelanggan) {
                            PelangganPoin::create([
                                'pelanggan_id' => $pelanggan->id,
                                'penjualan_id' => $object->id,
                                'poin' => $poin,
                                'tanggal_dapat' => now(),
                                'keterangan' => 'Poin dari order ' . $object->no_invoice,
                            ]);
                        }
                    }
                }
            }
        });

        return redirect()->route('penjualans.show', $object->id)->with('success', 'Penjualan updated successfully.');
    }

    public function destroy(Penjualan $object)
    {
        DB::transaction(function () use ($object) {
            app(PoinRedeemService::class)->kembalikan($object);
            $object->delete();
        });

        return redirect()->route('penjualans.index')->with('success', 'Penjualan deleted successfully.');
    }

    private function beriPoinSelesai(Penjualan $penjualan): void
    {
        $pelanggan = $penjualan->pelanggan;
        if (! $pelanggan) {
            return;
        }

        $sudahDapat = PelangganPoin::query()
            ->where('penjualan_id', $penjualan->id)
            ->where('keterangan', 'Poin dari order ' . $penjualan->no_invoice)
            ->exists();

        if ($sudahDapat) {
            return;
        }

        foreach ($penjualan->details as $detail) {
            $layanan = $detail->layanan;
            if (! $layanan) {
                continue;
            }

            PelangganPoin::create([
                'pelanggan_id' => $pelanggan->id,
                'penjualan_id' => $penjualan->id,
                'poin' => $layanan->poin ?? 0,
                'tanggal_dapat' => now(),
                'keterangan' => 'Poin dari order ' . $penjualan->no_invoice,
            ]);
        }
    }
}
