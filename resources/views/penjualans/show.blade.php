<x-layouts.app>
    <div class="mb-6 flex items-center text-sm">
        <a href="{{ route('dashboard') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ __('Dashboard') }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <a href="{{ route($table . '.index') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ $title }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-500 dark:text-gray-400">{{ __('View') }}</span>
    </div>

    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">View {{ $title }}</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $title }} details</p>
        </div>
        <div class="flex gap-2">
            @if(auth()->user()->hasPermission('edit-' . $table))
            @if($canEdit)
            <a href="{{ route($table . '.edit', ['object' => $penjualan->id]) }}">
                <x-button type="primary">{{ __('Edit Order') }}</x-button>
            </a>
            @endif
            @endif

            <a href="{{ route($table . '.index') }}">
                <x-button type="secondary">{{ __('Kembali') }}</x-button>
            </a>

        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        @if ($errors->any())
        <div class="bg-red-50 dark:bg-red-900 text-red-700 dark:text-red-300 p-4">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 border-b border-gray-100 dark:border-gray-700 pb-6">
                <div>
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Informasi Order</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. Invoice</label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $penjualan->no_invoice }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Customer</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $penjualan->pelanggan ? $penjualan->pelanggan->name : '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. HP</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $penjualan->pelanggan ? $penjualan->pelanggan->no_telp : '-' }}</div>
                        </div>
                        @if($penjualan->pelanggan)
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Poin Terkumpul</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $poinTerkumpul }}</div>
                        </div>
                        @endif

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tanggal Order</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $penjualan->created_at->format('d F Y') }}</div>
                        </div>



                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Keterangan</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $penjualan->keterangan ?? '-' }}</div>
                        </div>
                    </div>
                </div>


                <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase mb-4">
                        Informasi Booking
                    </h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Status
                            </label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">
                                {{ ($penjualan->status ?? '-') }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Waktu Mulai
                            </label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $penjualan->start_at->format('d F Y H:i') ?? '-' }}
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Waktu Selesai
                            </label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $penjualan->end_at->format('d F Y H:i') ?? '-' }}
                            </div>
                        </div>




                    </div>
                </div>

            </div>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Daftar Layanan</h3>
                @if(auth()->user()->hasPermission('edit-penjualans') && $penjualan->status !== 'cancelled')
                @php
                    $isDiskonDisabled = $penjualan->statusPembayaran() === 'Lunas' || $penjualan->status === 'completed';
                @endphp
                <form method="POST" action="{{ route('penjualans.storeDiskon', $penjualan) }}" class="mb-4 flex flex-col gap-3 rounded-lg border border-gray-200 p-4 dark:border-gray-700 md:flex-row md:items-end">
                    @csrf
                    <div class="flex-1">
                        <x-forms.select label="Diskon" name="diskon_id"
                            :options="['' => 'Tanpa diskon'] + $diskons->mapWithKeys(fn ($diskon) => [$diskon->id => $diskon->name.' - '.$diskon->labelNilai().($diskon->is_active ? '' : ' (nonaktif)')])->all()"
                            :currentvalue="old('diskon_id', $penjualan->diskon_id)"
                            :disabled="$isDiskonDisabled"
                            :class="$isDiskonDisabled ? 'opacity-60 cursor-not-allowed' : ''" />
                    </div>
                    <button type="submit"
                        @disabled($isDiskonDisabled)
                        class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-blue-600">
                        Terapkan Diskon
                    </button>
                </form>
                @endif
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Nama Layanan</th>
                                <th class="px-4 py-3 text-center">Harga</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($penjualan->details as $detail)
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $detail->layanan?->layananKategori?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $detail->layanan?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $detail->layanan?->harga ?? '-' }}
                                </td>

                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr class="font-semibold text-gray-900 dark:text-white">
                                <td class="px-4 py-3 text-right" colspan="2">Subtotal:</td>
                                <td class="px-4 py-3 text-center font-bold">
                                    Rp {{ number_format($penjualan->subtotalHarga(), 0, ',', '.') }}
                                </td>
                            </tr>
                            @if((float) $penjualan->diskon_nominal > 0)
                            <tr class="text-gray-900 dark:text-white">
                                <td class="px-4 py-3 text-right" colspan="2">Diskon {{ $penjualan->labelDiskon() }}:</td>
                                <td class="px-4 py-3 text-center font-bold">
                                    - Rp {{ number_format($penjualan->diskon_nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @if((int) $penjualan->poin_digunakan > 0)
                            <tr class="text-gray-900 dark:text-white">
                                <td class="px-4 py-3 text-right" colspan="2">Poin digunakan:</td>
                                <td class="px-4 py-3 text-center font-bold">
                                    {{ (int) $penjualan->poin_digunakan }}
                                </td>
                            </tr>
                            @endif
                            <tr class="font-semibold text-gray-900 dark:text-white">
                                <td class="px-4 py-3 text-right" colspan="2">Total:</td>
                                <td class="px-4 py-3 text-center font-bold">
                                    Rp {{ number_format($penjualan->totalHarga(), 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Status Pembayaran --}}
            <div id="pembayaran" class="mt-8">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                        Status Pembayaran
                    </h3>
                    <div class="flex items-center gap-3">
                        @php
                        $status = $penjualan->statusPembayaran();
                        $statusClass = match ($status) {
                        'Lunas' => 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300',
                        'Kurang' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300',
                        default => 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300',
                        };
                        @endphp
                        <span class="px-3 py-1 text-xs font-bold rounded-full {{ $statusClass }}">
                            {{ $status }}
                        </span>

                        @if($status !== 'Lunas')
                        <button type="button" class="text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors flex items-center justify-center cursor-pointer bg-blue-600 hover:bg-blue-700 focus:ring-blue-500" onclick="openModalPembayaran()">
                            {{ __('Tambah Pembayaran') }}
                        </button>
                        @elseif(auth()->user()->hasPermission('edit-penjualans') && ! in_array($penjualan->status, ['completed', 'cancelled'], true))
                        <form method="POST" action="{{ route('penjualans.complete', $penjualan) }}" onsubmit="return confirm('Tandai order ini sebagai complete?')">
                            @csrf
                            <button type="submit" class="text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors flex items-center justify-center cursor-pointer bg-green-600 hover:bg-green-700 focus:ring-green-500">
                                {{ __('Complete') }}
                            </button>
                        </form>
                        @endif
                    </div>
                </div>

                @php
                $totalPembayaran = $penjualan->totalPembayaran();
                $sisaPembayaran = $penjualan->totalHarga() - $totalPembayaran;
                @endphp

                

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Tagihan</label>
                        <div class="text-lg font-bold text-gray-900 dark:text-gray-100">
                            Rp {{ number_format($penjualan->totalHarga(), 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Dibayar</label>
                        <div class="text-lg font-bold text-green-600 dark:text-green-400">
                            Rp {{ number_format($totalPembayaran, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Kekurangan</label>
                        <div class="text-lg font-bold {{ $sisaPembayaran > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                            Rp {{ number_format(max($sisaPembayaran, 0), 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Tanggal Pembayaran</th>
                                <th class="px-4 py-3">Metode</th>
                                <th class="px-4 py-3 text-center">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($penjualan->penjualanPembayarans as $index => $pembayaran)
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $pembayaran->created_at->format('d F Y H:i') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ \App\Models\Penjualan\PenjualanPembayaran::METODE[$pembayaran->metode] ?? 'Cash' }}
                                </td>

                                <td class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($pembayaran->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr class="bg-white dark:bg-gray-800">
                                <td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada pembayaran.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr class="font-semibold text-gray-900 dark:text-white">
                                <td class="px-4 py-3 text-right" colspan="3">Total Dibayar:</td>
                                <td class="px-4 py-3 text-center font-bold">
                                    Rp {{ number_format($totalPembayaran, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="mt-8 flex gap-3">
                <a href="{{ route($table . '.index') }}">
                    <x-button type="secondary">Kembali ke Daftar</x-button>
                </a>
                <x-button id="btnPrint" type="primary">{{ __('Cetak Order') }}</x-button>

                <a href="{{ $printWA }}" target="_blank" rel="noopener noreferrer">
                    <x-button type="primary">{{ __('Cetak WA') }}</x-button>
                </a>


            </div>
        </div>
    </div>

    {{-- Modal Preview Struk --}}
    <div id="modalPrintPreview" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display: none;">
        <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-lg p-6 flex flex-col max-h-[90vh]">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Preview Struk</h3>
                <button type="button" onclick="closeModalPrintPreview()"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="overflow-y-auto flex-1 bg-gray-100 dark:bg-gray-900 rounded-lg p-4 flex justify-center">
                <div id="printPreviewContent"
                    class="bg-white text-gray-900 font-mono text-xs leading-relaxed p-4 shadow border border-gray-200 whitespace-pre">
                    Memuat preview...
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-button type="secondary" onclick="closeModalPrintPreview()">{{ __('Batal') }}</x-button>
                <x-button id="btnConfirmPrint" type="primary">{{ __('Cetak Sekarang') }}</x-button>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Pembayaran --}}
    <div id="modalPembayaran" class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">

        {{-- Dialog --}}
        <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-md p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Tambah Pembayaran</h3>
                <button type="button" onclick="closeModalPembayaran()"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route($table . '.storePembayaran', ['object' => $penjualan->id]) }}">
                @csrf

                <div class="space-y-4">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Status pembayaran: <span class="font-semibold">{{ $penjualan->statusPembayaran() }}</span>
                    </p>
                    <div>
                        <x-forms.input :label="'Nominal Pembayaran'" :name="'nominal'" type="number"
                            :value="old('nominal', (int) $penjualan->totalKekurangan())" :required="false" />
                    </div>
                    <div>
                        <x-forms.select :label="'Metode Pembayaran'" :name="'metode'"
                            :options="\App\Models\Penjualan\PenjualanPembayaran::METODE"
                            :currentvalue="old('metode')" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeModalPembayaran()">
                        <x-button type="secondary">{{ __('Batal') }}</x-button>
                    </button>
                    <button type="submit">
                        <x-button type="primary">{{ __('Simpan') }}</x-button>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModalPembayaran() {
            document.getElementById('modalPembayaran').style.display = 'flex';
        }

        function closeModalPembayaran() {
            document.getElementById('modalPembayaran').style.display = 'none';
        }

        @if($errors->has('nominal') || $errors->has('metode') || old('nominal') || old('metode'))
        openModalPembayaran();
        @endif

        if (window.location.hash === '#pembayaran') {
            document.getElementById('pembayaran')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    </script>


    <script src="https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.min.js"></script>
    <input type="hidden" id="dataId" value="{{ $penjualan->id }}">
    <input type="hidden" id="urlPrintOrder" value="{{ route('penjualans.printOrder', ['object' => $penjualan->id]) }}">


    <script>
        // ============ ESC/POS Commands ============
        const ESC = 0x1B;
        const GS = 0x1D;
        const LF = 0x0A;
        const CR = 0x0D;

        const ESCPOS = {
            init: [ESC, 0x40], // Initialize
            alignLeft: [ESC, 0x61, 0x00],
            alignCenter: [ESC, 0x61, 0x01],
            alignRight: [ESC, 0x61, 0x02],
            boldOn: [ESC, 0x45, 0x01],
            boldOff: [ESC, 0x45, 0x00],
            doubleOn: [ESC, 0x21, 0x30], // Double width + height
            doubleOff: [ESC, 0x21, 0x00],
            underlineOn: [ESC, 0x2D, 0x01],
            underlineOff: [ESC, 0x2D, 0x00],
            feed: [LF],
            feedLines: (n) => [ESC, 0x64, n], // Feed n lines
            cut: [GS, 0x56, 0x42, 0x00], // Full cut
            cutPartial: [GS, 0x56, 0x01], // Partial cut
            // Font size (58mm: 32 chars, 80mm: 48 chars)
        };

        // ============ Serial Port Manager ============


        const btnPrint = document.getElementById('btnPrint');
        const btnConfirmPrint = document.getElementById('btnConfirmPrint');
        const modalPrintPreview = document.getElementById('modalPrintPreview');
        const printPreviewContent = document.getElementById('printPreviewContent');

        const urlPrintOrder = document.getElementById('urlPrintOrder').value;
        const dataId = document.getElementById('dataId').value;

        let device = null;
        let epOut = null;
        let ifaceNum = null;
        let cachedPrintPayload = null;

        function openModalPrintPreview() {
            modalPrintPreview.style.display = 'flex';
        }

        function closeModalPrintPreview() {
            modalPrintPreview.style.display = 'none';
        }

        modalPrintPreview.addEventListener('click', (e) => {
            if (e.target === modalPrintPreview) {
                closeModalPrintPreview();
            }
        });


        // ============ Helper: Text to Uint8Array ============
        function textBytes(text) {
            // Encode UTF-8 ke bytes
            return new TextEncoder().encode(text);
        }

        function concatBytes(...arrays) {
            const total = arrays.reduce((sum, a) => sum + a.length, 0);
            const out = new Uint8Array(total);
            let off = 0;
            for (const a of arrays) {
                out.set(a, off);
                off += a.length;
            }
            return out;
        }

        // ============ Format Line (kiri-kanan) ============
        // width: 32 untuk 58mm, 48 untuk 80mm
        function lineLR(left, right, width = 32) {
            const space = width - left.length - right.length;
            if (space <= 0) return left + ' ' + right + '\n';
            return left + ' '.repeat(space) + right + '\n';
        }

        function divider(char = '-', width = 32) {
            return char.repeat(width) + '\n';
        }

        // ============ Kirim Bytes ke Printer ============
        async function sendBytes(bytes) {
            if (!device || epOut === null) throw new Error('Printer belum connect');
            const CHUNK = 512;
            for (let i = 0; i < bytes.length; i += CHUNK) {
                await device.transferOut(epOut, bytes.slice(i, i + CHUNK));
            }
        }
        // ============ Build Struk ============
        // ============ Setting default (bisa di-override dari API: response.setting) ============
        const DEFAULT_SETTING = {
            print_title: null, // null = pakai nama cabang
            width: 32, // 58mm = 32, 80mm = 48
            timezone: 'Asia/Jakarta',
            show_poin: true, // tampilkan poin (hanya untuk member)
            footer: ['Terima kasih', 'Sampai jumpa kembali'],
        };

        // ============ Helper ============
        const rp = (n) => 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');

        // Printer thermal tidak bisa emoji / karakter non-ASCII
        const ascii = (s) => String(s ?? '').replace(/[^\x20-\x7E\n]/g, '');

        function fmtDate(iso, tz) {
            const d = new Date(iso);
            const tgl = d.toLocaleDateString('id-ID', {
                timeZone: tz,
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
            const jam = d.toLocaleTimeString('id-ID', {
                timeZone: tz,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).replace('.', ':');
            return {
                tgl,
                jam
            };
        }

        function wrapText(text, width) {
            const words = ascii(text).split(/\s+/).filter(Boolean);
            const lines = [];
            let cur = '';
            for (const w of words) {
                if ((cur + ' ' + w).trim().length > width) {
                    if (cur) lines.push(cur);
                    cur = w;
                } else {
                    cur = (cur + ' ' + w).trim();
                }
            }
            if (cur) lines.push(cur);
            return lines.join('\n') + '\n';
        }

        // ============ Build Struk ============
        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function prepareReceiptModel(data, setting = {}) {
            const S = {
                ...DEFAULT_SETTING,
                ...setting
            };
            const W = S.width;
            const cabang = data.cabang || {};
            const pelanggan = data.pelanggan || {};

            // Hitung qty per layanan dari details (1 baris detail = 1 qty)
            const qtyMap = {};
            (data.details || []).forEach(d => {
                qtyMap[d.layanan_id] = (qtyMap[d.layanan_id] || 0) + 1;
            });

            const items = (data.layanans || []).map(l => {
                const qty = qtyMap[l.id] || 1;
                return {
                    name: l.name,
                    qty,
                    harga: l.harga,
                    poin: l.poin || 0,
                    subtotal: qty * l.harga
                };
            });

            const subtotal = items.reduce((s, i) => s + i.subtotal, 0);
            const diskonNominal = Number(data.diskon_nominal || 0);
            const poinDigunakan = Number(data.poin_digunakan || 0);
            const total = Math.max(subtotal - diskonNominal, 0);
            const totalPoin = items.reduce((s, i) => s + i.poin * i.qty, 0);

            const mulai = fmtDate(data.start_at, S.timezone);
            const selesai = fmtDate(data.end_at, S.timezone);
            const dicetak = fmtDate(new Date().toISOString(), S.timezone);

            return {
                S,
                W,
                cabang,
                pelanggan,
                items,
                subtotal,
                diskonNominal,
                poinDigunakan,
                total,
                totalPoin,
                mulai,
                selesai,
                dicetak,
            };
        }

        function renderReceiptPreview(data, setting = {}) {
            const m = prepareReceiptModel(data, setting);
            const { S, W, cabang, pelanggan, items, subtotal, diskonNominal, poinDigunakan, total, totalPoin, mulai, selesai, dicetak } = m;
            const line = (str) => escapeHtml(ascii(str));

            let html = '';
            // ----- Header -----
            html += `<div class="text-center font-bold text-sm leading-tight">${line(S.print_title || cabang.name || '')}</div>`;
            if (S.print_title && cabang.name) {
                html += `<div class="text-center">${line(cabang.name)}</div>`;
            }
            if (cabang.alamat) {
                html += `<div class="text-center">${line(wrapText(cabang.alamat, W).trimEnd())}</div>`;
            }
            if (cabang.no_telp) {
                html += `<div class="text-center">Telp: ${line(cabang.no_telp)}</div>`;
            }
            html += `<div>${line(divider('=', W).trimEnd())}</div>`;

            // ----- Info transaksi -----
            html += `<div>${line(lineLR('No', data.no_invoice || '-', W).trimEnd())}</div>`;
            html += `<div>${line(lineLR('Status', String(data.status || '-').toUpperCase(), W).trimEnd())}</div>`;
            html += `<div>${line(lineLR('Tgl', mulai.tgl, W).trimEnd())}</div>`;
            html += `<div>${line(lineLR('Jam', `${mulai.jam} - ${selesai.jam}`, W).trimEnd())}</div>`;
            html += `<div>${line(divider('-', W).trimEnd())}</div>`;

            // ----- Pelanggan -----
            html += `<div>${line(lineLR('Pelanggan', pelanggan.name || '-', W).trimEnd())}</div>`;
            if (pelanggan.no_telp) html += `<div>${line(lineLR('Telp', pelanggan.no_telp, W).trimEnd())}</div>`;
            if (pelanggan.is_member) html += `<div>${line(lineLR('Member', 'Ya', W).trimEnd())}</div>`;
            if (pelanggan.name) html += `<div>${line(lineLR('Poin terkumpul', String(pelanggan.total_poin ?? 0), W).trimEnd())}</div>`;
            html += `<div>${line(divider('-', W).trimEnd())}</div>`;

            // ----- Items -----
            for (const it of items) {
                html += `<div>${line(wrapText(it.name, W).trimEnd())}</div>`;
                html += `<div>${line(lineLR(`  ${it.qty} x ${it.harga.toLocaleString('id-ID')}`, it.subtotal.toLocaleString('id-ID'), W).trimEnd())}</div>`;
            }
            html += `<div>${line(divider('-', W).trimEnd())}</div>`;

            // ----- Total -----
            if (diskonNominal > 0) {
                html += `<div>${line(lineLR('SUBTOTAL', rp(subtotal), W).trimEnd())}</div>`;
                html += `<div>${line(lineLR('DISKON', '-' + rp(diskonNominal), W).trimEnd())}</div>`;
            }
            if (poinDigunakan > 0) {
                html += `<div>${line(lineLR('POIN DIGUNAKAN', String(poinDigunakan), W).trimEnd())}</div>`;
            }
            html += `<div class="font-bold">${line(lineLR('TOTAL', rp(total), W).trimEnd())}</div>`;

            if (S.show_poin && pelanggan.is_member && totalPoin > 0) {
                html += `<div>${line(lineLR('Poin didapat', String(totalPoin), W).trimEnd())}</div>`;
            }
            html += `<div>${line(divider('=', W).trimEnd())}</div>`;

            // ----- Footer -----
            const footerLines = Array.isArray(S.footer) ? S.footer : [S.footer];
            footerLines.forEach(f => {
                html += `<div class="text-center">${line(f)}</div>`;
            });
            html += `<div class="text-center">${line(`Dicetak: ${dicetak.tgl} ${dicetak.jam}`)}</div>`;

            printPreviewContent.style.minWidth = `${W}ch`;
            printPreviewContent.innerHTML = html;
        }

        function buildReceipt(data, setting = {}) {
            const m = prepareReceiptModel(data, setting);
            const { S, W, cabang, pelanggan, items, subtotal, diskonNominal, poinDigunakan, total, totalPoin, mulai, selesai, dicetak } = m;
            const t = (s) => textBytes(ascii(s));

            const p = [];
            const push = (...a) => p.push(...a);

            push(new Uint8Array(ESCPOS.init));

            // ----- Header -----
            push(new Uint8Array(ESCPOS.alignCenter), new Uint8Array(ESCPOS.boldOn), new Uint8Array(ESCPOS.doubleOn));
            push(t((S.print_title || cabang.name || '') + '\n'));
            push(new Uint8Array(ESCPOS.doubleOff), new Uint8Array(ESCPOS.boldOff));
            if (S.print_title && cabang.name) push(t(cabang.name + '\n'));
            if (cabang.alamat) push(t(wrapText(cabang.alamat, W)));
            if (cabang.no_telp) push(t('Telp: ' + cabang.no_telp + '\n'));
            push(t(divider('=', W)));

            // ----- Info transaksi -----
            push(new Uint8Array(ESCPOS.alignLeft));
            push(t(lineLR('No', data.no_invoice || '-', W)));
            push(t(lineLR('Status', String(data.status || '-').toUpperCase(), W)));
            push(t(lineLR('Tgl', mulai.tgl, W)));
            push(t(lineLR('Jam', `${mulai.jam} - ${selesai.jam}`, W)));
            push(t(divider('-', W)));

            // ----- Pelanggan -----
            push(t(lineLR('Pelanggan', pelanggan.name || '-', W)));
            if (pelanggan.no_telp) push(t(lineLR('Telp', pelanggan.no_telp, W)));
            if (pelanggan.is_member) push(t(lineLR('Member', 'Ya', W)));
            if (pelanggan.name) push(t(lineLR('Poin terkumpul', String(pelanggan.total_poin ?? 0), W)));
            push(t(divider('-', W)));

            // ----- Items -----
            for (const it of items) {
                push(t(wrapText(it.name, W)));
                push(t(lineLR(`  ${it.qty} x ${it.harga.toLocaleString('id-ID')}`,
                    it.subtotal.toLocaleString('id-ID'), W)));
            }
            push(t(divider('-', W)));

            // ----- Total -----
            if (diskonNominal > 0) {
                push(t(lineLR('SUBTOTAL', rp(subtotal), W)));
                push(t(lineLR('DISKON', '-' + rp(diskonNominal), W)));
            }
            if (poinDigunakan > 0) {
                push(t(lineLR('POIN DIGUNAKAN', String(poinDigunakan), W)));
            }
            push(new Uint8Array(ESCPOS.boldOn));
            push(t(lineLR('TOTAL', rp(total), W)));
            push(new Uint8Array(ESCPOS.boldOff));

            if (S.show_poin && pelanggan.is_member && totalPoin > 0) {
                push(t(lineLR('Poin didapat', String(totalPoin), W)));
            }
            push(t(divider('=', W)));

            // ----- Footer -----
            push(new Uint8Array(ESCPOS.alignCenter));
            (Array.isArray(S.footer) ? S.footer : [S.footer]).forEach(f => push(t(f + '\n')));
            push(t(`Dicetak: ${dicetak.tgl} ${dicetak.jam}\n`));

            push(new Uint8Array(ESCPOS.feedLines(4)));
            push(new Uint8Array(ESCPOS.cut));

            return concatBytes(...p);
        }

        async function fetchPrintOrderData() {
            const res = await fetch(`${urlPrintOrder}`, {
                headers: {
                    Accept: 'application/json'
                }
            });
            if (!res.ok) {
                throw new Error(`Gagal memuat data struk (HTTP ${res.status})`);
            }
            return await res.json();
        }

        // ============ Preview & Print ============
        btnPrint.addEventListener('click', async () => {
            try {
                cachedPrintPayload = null;
                printPreviewContent.style.minWidth = '';
                printPreviewContent.textContent = 'Memuat preview...';
                btnConfirmPrint.disabled = true;
                openModalPrintPreview();

                const json = await fetchPrintOrderData();
                cachedPrintPayload = json;
                renderReceiptPreview(json.data, json.setting);
                btnConfirmPrint.disabled = false;
            } catch (err) {
                console.error(err);
                closeModalPrintPreview();
                alert('❌ Gagal memuat preview struk: ' + err.message);
            }
        });

        btnConfirmPrint.addEventListener('click', async () => {
            if (!('usb' in navigator)) {
                alert('Browser tidak mendukung Web usb API. Gunakan Chrome/Edge terbaru untuk mencetak order dengan printer Thermal.');
                return;
            }

            try {
                btnConfirmPrint.disabled = true;
                const json = cachedPrintPayload || await fetchPrintOrderData();
                await connectPrinter();
                const bytes = buildReceipt(json.data, json.setting);
                await sendBytes(bytes);
                closeModalPrintPreview();
                alert('✅ Struk berhasil dicetak!');
            } catch (err) {
                console.error(err);
                alert('❌ Gagal print: ' + err.message);
            } finally {
                btnConfirmPrint.disabled = false;
            }
        });

        async function connectPrinter() {
            try {
                device = await navigator.usb.requestDevice({
                    filters: []
                });
                await device.open();
                if (device.configuration === null) await device.selectConfiguration(1);

                // Cari interface yang punya endpoint bulk OUT (prioritas class 7 = printer)
                let found = null;
                for (const iface of device.configuration.interfaces) {
                    for (const alt of iface.alternates) {
                        const ep = alt.endpoints.find(e => e.direction === 'out' && e.type === 'bulk');
                        if (ep && (!found || alt.interfaceClass === 7)) {
                            found = {
                                num: iface.interfaceNumber,
                                alt: alt.alternateSetting,
                                ep: ep.endpointNumber
                            };
                        }
                    }
                }
                if (!found) throw new Error('Endpoint OUT tidak ditemukan');

                await device.claimInterface(found.num);
                if (found.alt !== 0) await device.selectAlternateInterface(found.num, found.alt);

                ifaceNum = found.num;
                epOut = found.ep;
            } catch (err) {
                console.error(err);
                alert('Gagal connect: ' + err.message);
                try {
                    await device?.close();
                } catch {}
                device = null;
            }
        }
    </script>

</x-layouts.app>