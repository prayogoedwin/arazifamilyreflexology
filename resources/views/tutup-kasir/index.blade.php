<x-layouts.app>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Transaksi Harian</h1>
            <p class="mt-1 text-sm text-gray-500">Modal harian dan pendapatan per metode pembayaran</p>
        </div>

        @if(session('success'))
        <div class="rounded-lg bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if($errors->any())
        <div class="rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <form method="GET" action="{{ route('tutup-kasir.index') }}" class="flex flex-col gap-4 md:flex-row md:items-end">
                <div class="flex-1">
                    <label for="tanggal" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ $selectedDate }}"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                </div>

                @if($bisaPilihCabang)
                <div class="flex-1">
                    <label for="cabang" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-500">Cabang</label>
                    <select id="cabang" name="cabang" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <option value="">Pilih cabang</option>
                        @foreach($cabangs as $cabang)
                        <option value="{{ $cabang->id }}" {{ (string) $selectedCabangId === (string) $cabang->id ? 'selected' : '' }}>{{ $cabang->name }}</option>
                        @endforeach
                    </select>
                </div>
                @elseif($ringkasan)
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Cabang: <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $ringkasan['cabang']->name }}</span>
                </p>
                @endif

                <button type="submit" class="inline-flex h-[38px] items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white hover:bg-blue-700">
                    Tampilkan
                </button>
            </form>
        </div>

        @if($bisaIsiModal && $selectedCabangId)
        <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Modal Harian</h2>
            <form method="POST" action="{{ route('tutup-kasir.modal') }}" class="mt-4 flex flex-col gap-4 md:flex-row md:items-end">
                @csrf
                <input type="hidden" name="tanggal" value="{{ $selectedDate }}">
                @if($bisaPilihCabang)
                <input type="hidden" name="cabang" value="{{ $selectedCabangId }}">
                @endif
                <div class="flex-1">
                    <x-forms.input label="Modal" name="modal" type="number" :value="old('modal', $ringkasan['modal'] ?? 0)" />
                </div>
                <button type="submit" class="inline-flex h-[38px] items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white hover:bg-blue-700">
                    Simpan Modal
                </button>
            </form>
        </div>
        @endif

        @if($ringkasan)
        <div id="rekapKasir" class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $ringkasan['cabang']->name }}</h2>
                    <p class="text-sm text-gray-500">{{ \Carbon\Carbon::parse($ringkasan['tanggal'])->format('d F Y') }}</p>
                </div>
                <div class="flex w-full flex-col gap-3">
                    <button type="button" id="salinRekap" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">Salin untuk WA</button>
                    @php
                        $laporanQuery = array_filter([
                            'tanggal' => $selectedDate,
                            'cabang' => $bisaPilihCabang ? $selectedCabangId : null,
                        ]);
                    @endphp
                    <div class="flex flex-col gap-2 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-gray-600 dark:text-gray-300">Cetak</span>
                            <a href="{{ route('tutup-kasir.cetak', $laporanQuery + ['mode' => 'rekap']) }}" target="_blank" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Rekap</a>
                            <a href="{{ route('tutup-kasir.cetak', $laporanQuery + ['mode' => 'simple']) }}" target="_blank" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Rekap + detail</a>
                            <a href="{{ route('tutup-kasir.cetak', $laporanQuery + ['mode' => 'lengkap']) }}" target="_blank" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Rekap + detail lengkap</a>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-gray-600 dark:text-gray-300">PDF</span>
                            <a href="{{ route('tutup-kasir.pdf', $laporanQuery + ['mode' => 'rekap']) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100">Rekap</a>
                            <a href="{{ route('tutup-kasir.pdf', $laporanQuery + ['mode' => 'simple']) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100">Rekap + detail</a>
                            <a href="{{ route('tutup-kasir.pdf', $laporanQuery + ['mode' => 'lengkap']) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100">Rekap + detail lengkap</a>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-gray-600 dark:text-gray-300">Excel</span>
                            <a href="{{ route('tutup-kasir.excel', $laporanQuery + ['mode' => 'rekap']) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100">Rekap</a>
                            <a href="{{ route('tutup-kasir.excel', $laporanQuery + ['mode' => 'simple']) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100">Rekap + detail</a>
                            <a href="{{ route('tutup-kasir.excel', $laporanQuery + ['mode' => 'lengkap']) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100">Rekap + detail lengkap</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach([
                    'Modal' => $ringkasan['modal'],
                    'Cash' => $ringkasan['cash'],
                    'Transfer' => $ringkasan['transfer'],
                    'QRIS' => $ringkasan['qris'],
                    'Debit' => $ringkasan['debit'],
                    'Total Pendapatan' => $ringkasan['total_pendapatan'],
                    'Kas Tunai' => $ringkasan['kas_tunai'],
                ] as $label => $nilai)
                <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900/50">
                    <p class="text-xs font-medium uppercase text-gray-500">{{ $label }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">Rp {{ number_format($nilai, 0, ',', '.') }}</p>
                </div>
                @endforeach
            </div>

            <p class="mt-3 text-xs text-gray-500">Kas tunai = modal + pembayaran cash. Transfer, QRIS, dan debit tidak masuk laci.</p>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Jam</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Order</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Pelanggan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">No HP</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Layanan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Terapis</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Metode</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($ringkasan['pembayarans'] as $pembayaran)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $pembayaran->created_at->format('H:i') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $pembayaran->penjualan?->no_invoice }}</td>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $pembayaran->penjualan?->pelanggan?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $tutupKasir->telepon($pembayaran) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $tutupKasir->layanan($pembayaran) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $tutupKasir->terapis($pembayaran) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $metodeOptions[$pembayaran->metode] ?? 'Cash' }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-800 dark:text-gray-100">Rp {{ number_format($pembayaran->nominal, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-4 py-4 text-sm text-gray-500">Belum ada pembayaran.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <textarea id="teksRekap" class="sr-only" readonly>{{ $teksRingkasan }}</textarea>
        </div>
        @elseif($bisaPilihCabang)
        <p class="text-sm text-gray-500">Pilih cabang untuk melihat transaksi harian.</p>
        @endif
    </div>

    <script>
        document.getElementById('salinRekap')?.addEventListener('click', async function () {
            const text = document.getElementById('teksRekap')?.value ?? '';
            try {
                await navigator.clipboard.writeText(text);
                this.textContent = 'Tersalin';
            } catch (error) {
                const area = document.getElementById('teksRekap');
                area.classList.remove('sr-only');
                area.select();
                document.execCommand('copy');
                area.classList.add('sr-only');
                this.textContent = 'Tersalin';
            }
        });
    </script>
</x-layouts.app>
