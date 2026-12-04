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
            @if($penjualan->status !== 'completed')
            <a href="{{ route($table . '.edit', ['object' => $penjualan->id]) }}">
                <x-button type="primary">{{ __('Edit Order') }}</x-button>
            </a>
            @endif
            @endif

            <a href="{{ route($table . '.cetak', ['object' => $penjualan->id]) }}">
                <x-button type="primary">{{ __('Cetak Order') }}</x-button>
            </a>

            <a href="{{ $printWA }}" target="_blank" rel="noopener noreferrer">
                <x-button type="primary">{{ __('Cetak WA') }}</x-button>
            </a>

            <a href="{{ route($table . '.index') }}">
                <x-button type="secondary">{{ __('Kembali') }}</x-button>
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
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
            <div class="mt-8">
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
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Sisa Pembayaran</label>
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
                                <td class="px-4 py-3 text-right" colspan="2">Total Dibayar:</td>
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
                    <x-button type="primary">Kembali ke Daftar</x-button>
                </a>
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
                    <div>
                        <x-forms.input :label="'Nominal Pembayaran'" :name="'nominal'" type="number"
                            :value="old('nominal')" :required="false" />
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
            console.log('Opening modal');
            document.getElementById('modalPembayaran').style.display = 'flex';
        }

        function closeModalPembayaran() {
            document.getElementById('modalPembayaran').style.display = 'none';
        }
    </script>

</x-layouts.app>