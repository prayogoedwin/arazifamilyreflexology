<x-layouts.app>
    @php
    $effectiveStart = $task->effectiveStartAt();
    $effectiveEnd = $task->effectiveEndAt();
    @endphp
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
            <a href="{{ route($table . '.edit', ['object' => $task->id]) }}">
                <x-button type="primary">{{ __('Edit '. $title) }}</x-button>
            </a>
            @endif
            @endif

            <a href="{{ route($table . '.index') }}">
                <x-button type="secondary">{{ __('Kembali') }}</x-button>
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 border-b border-gray-100 dark:border-gray-700 pb-6">
                <div>
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Informasi Tasks</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Task ID</label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $task->id }}</div>
                        </div>
                        @if($task->penjualan)
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Order</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100"><a class="text-blue-600 dark:text-blue-400 hover:underline" href="{{ route('penjualans.show', ['object' => $task->penjualan->id]) }}">{{ $task->penjualan->no_invoice }}</a></div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. HP</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $task->penjualan->pelanggan ? $task->penjualan->pelanggan->no_telp : '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tanggal Order</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $task->penjualan->created_at?->format('d F Y') ?? '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $task->penjualan->labelStatus() }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Pembayaran</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $task->penjualan->labelLunas() }}</div>
                        </div>
                        @endif
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Waktu Pelaksanaan</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $effectiveStart ? $effectiveStart->format('d M Y H:i') : '-' }}
                                @if($effectiveEnd)
                                    s/d {{ $effectiveStart && $effectiveStart->isSameDay($effectiveEnd) ? $effectiveEnd->format('H:i') : $effectiveEnd->format('d M Y H:i') }}
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Keterangan</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $task->penjualan?->keterangan ?? $task->keterangan ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Daftar Terapis</h3>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Terapis</th>
                                <th class="px-4 py-3">Mulai Pada</th>
                                <th class="px-4 py-3">Selesai Pada</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($task->taskTerapis as $item)
                            @php
                                $itemStart = $item->start_at ?? $task->start_at;
                                $itemEnd = $item->end_at ?? $task->end_at;
                            @endphp
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $item->terapis?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                    {{ $itemStart ? $itemStart->format('Y-m-d H:i') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                    {{ $itemEnd ? $itemEnd->format('Y-m-d H:i') : '-' }}
                                </td>
                            </tr>
                            @empty
                            <tr class="bg-white dark:bg-gray-800">
                                <td colspan="3" class="px-4 py-4 text-center text-gray-500">Belum ada terapis.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Daftar Ruang</h3>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Ruang</th>
                                <th class="px-4 py-3">Mulai Pada</th>
                                <th class="px-4 py-3">Selesai Pada</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($task->taskRuangs as $item)
                            @php
                                $itemStart = $item->start_at ?? $task->start_at;
                                $itemEnd = $item->end_at ?? $task->end_at;
                            @endphp
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $item->ruang?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                    {{ $itemStart ? $itemStart->format('Y-m-d H:i') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                    {{ $itemEnd ? $itemEnd->format('Y-m-d H:i') : '-' }}
                                </td>
                            </tr>
                            @empty
                            <tr class="bg-white dark:bg-gray-800">
                                <td colspan="3" class="px-4 py-4 text-center text-gray-500">Belum ada ruang.</td>
                            </tr>
                            @endforelse
                        </tbody>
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
</x-layouts.app>
