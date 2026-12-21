<?php

namespace App\Http\Controllers;

use App\Exports\TransaksiHarianExport;
use App\Models\Cabang;
use App\Models\ModalHarian;
use App\Models\Penjualan\PenjualanPembayaran;
use App\Services\TutupKasirService;
use App\Support\CabangScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TutupKasirController extends Controller
{
    public function __construct(private TutupKasirService $tutupKasir) {}

    public function index(Request $request): View|RedirectResponse
    {
        $context = $this->resolveContext($request);

        if ($context instanceof RedirectResponse) {
            return $context;
        }

        return view('tutup-kasir.index', $context);
    }

    public function simpanModal(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasPermission('edit-tutup-kasir')) {
            abort(403);
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'modal' => ['required', 'numeric', 'min:0'],
            'cabang' => ['nullable', 'integer', 'exists:cabangs,id'],
        ]);

        $cabangId = $this->resolveCabangId($request);

        if (! $cabangId) {
            return redirect()
                ->route('tutup-kasir.index', ['tanggal' => $validated['tanggal']])
                ->with('error', 'Pilih cabang dulu sebelum menyimpan modal.');
        }

        ModalHarian::query()->updateOrCreate(
            [
                'cabang_id' => $cabangId,
                'tanggal' => $validated['tanggal'],
            ],
            [
                'modal' => $validated['modal'],
            ]
        );

        return redirect()
            ->route('tutup-kasir.index', array_filter([
                'tanggal' => $validated['tanggal'],
                'cabang' => CabangScope::canSelectCabang($user) ? $cabangId : null,
            ]))
            ->with('success', 'Modal harian berhasil disimpan.');
    }

    public function cetak(Request $request): View|RedirectResponse
    {
        $context = $this->laporanContext($request);

        if ($context instanceof RedirectResponse) {
            return $context;
        }

        return view('tutup-kasir.cetak', $context);
    }

    public function pdf(Request $request): Response|RedirectResponse
    {
        $context = $this->laporanContext($request);

        if ($context instanceof RedirectResponse) {
            return $context;
        }

        $pdf = Pdf::loadView('tutup-kasir.cetak', $context + ['untukPdf' => true])
            ->setPaper('a4', $context['mode'] === TutupKasirService::MODE_LENGKAP ? 'landscape' : 'portrait');

        return $pdf->download($this->tutupKasir->namaBerkas($context['ringkasan'], $context['mode'], 'pdf'));
    }

    public function excel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $context = $this->laporanContext($request);

        if ($context instanceof RedirectResponse) {
            return $context;
        }

        return Excel::download(
            new TransaksiHarianExport($context['ringkasan'], $context['mode'], $this->tutupKasir),
            $this->tutupKasir->namaBerkas($context['ringkasan'], $context['mode'], 'xlsx')
        );
    }

    private function laporanContext(Request $request): array|RedirectResponse
    {
        $request->validate([
            'mode' => ['nullable', Rule::in(TutupKasirService::modes())],
        ]);

        $context = $this->resolveContext($request);

        if ($context instanceof RedirectResponse) {
            return $context;
        }

        if (! $context['ringkasan']) {
            return redirect()->route('tutup-kasir.index', $request->query());
        }

        $context['mode'] = $request->input('mode', TutupKasirService::MODE_SIMPLE);
        $context['untukPdf'] = false;

        return $context;
    }

    private function resolveContext(Request $request): array|RedirectResponse
    {
        $user = $request->user();
        $bisaPilihCabang = CabangScope::canSelectCabang($user);
        $selectedCabangId = $this->resolveCabangId($request);

        if (! $bisaPilihCabang && ! $selectedCabangId) {
            return redirect()->route('penjualans.pilihCabang');
        }

        $selectedDate = $request->filled('tanggal')
            ? $request->input('tanggal')
            : now()->toDateString();

        $ringkasan = $selectedCabangId
            ? $this->tutupKasir->ringkasan($selectedCabangId, $selectedDate)
            : null;

        return [
            'bisaPilihCabang' => $bisaPilihCabang,
            'bisaIsiModal' => $user->hasPermission('edit-tutup-kasir'),
            'cabangs' => Cabang::query()->orderBy('name')->get(['id', 'name']),
            'selectedCabangId' => $selectedCabangId,
            'selectedDate' => $selectedDate,
            'ringkasan' => $ringkasan,
            'teksRingkasan' => $ringkasan ? $this->tutupKasir->teksRingkasan($ringkasan) : '',
            'metodeOptions' => PenjualanPembayaran::METODE,
            'tutupKasir' => $this->tutupKasir,
        ];
    }

    private function resolveCabangId(Request $request): ?int
    {
        $cabangId = CabangScope::resolveSelectedCabangId($request, $request->user());

        if ($cabangId && ! Cabang::query()->whereKey($cabangId)->exists()) {
            abort(404);
        }

        $allowed = CabangScope::allowedCabangIds($request->user());

        if ($allowed !== null && $cabangId && ! in_array($cabangId, $allowed, true)) {
            abort(403);
        }

        return $cabangId;
    }
}
