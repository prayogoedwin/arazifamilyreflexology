<?php

namespace App\Http\Controllers;

use App\Models\Diskon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiskonController extends Controller
{
    public function index(): View
    {
        $diskons = Diskon::query()->latest()->get();

        return view('diskons.index', compact('diskons'));
    }

    public function create(): View
    {
        return view('diskons.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Diskon::query()->create($this->validated($request));

        return redirect()->route('diskons.index')->with('success', 'Diskon berhasil dibuat.');
    }

    public function edit(Diskon $diskon): View
    {
        return view('diskons.edit', compact('diskon'));
    }

    public function update(Request $request, Diskon $diskon): RedirectResponse
    {
        $diskon->update($this->validated($request));

        return redirect()->route('diskons.index')->with('success', 'Diskon berhasil diperbarui.');
    }

    public function destroy(Diskon $diskon): RedirectResponse
    {
        $diskon->delete();

        return redirect()->route('diskons.index')->with('success', 'Diskon berhasil dihapus.');
    }

    /**
     * @return array{name: string, tipe: string, nilai: float, is_active: bool}
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tipe' => ['required', Rule::in([Diskon::TIPE_PERSEN, Diskon::TIPE_NOMINAL])],
            'nilai' => [
                'required',
                'numeric',
                'gt:0',
                Rule::when($request->input('tipe') === Diskon::TIPE_PERSEN, ['max:100']),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'tipe' => $validated['tipe'],
            'nilai' => (float) $validated['nilai'],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
