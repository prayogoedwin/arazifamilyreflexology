<x-layouts.app>
    @php
    $showColumns = collect($columns)->filter(fn($c) => ($c['inShowPage'] ?? false) && ($c['type'] ?? 'string') !== 'password');
    @endphp

    {{-- Breadcrumb --}}
    <div class="mb-6 flex items-center text-sm">
        <a href="{{ route('dashboard') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ __('Dashboard') }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        @if (!empty($parent))
        <span class="text-gray-500 dark:text-gray-400">{{ $parent }}</span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        @endif
        <a href="{{ route($table . '.index') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ $title }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-500 dark:text-gray-400">{{ __('Detail') }}</span>
    </div>

    {{-- Header --}}
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $title }} {{ __('Detail') }}</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ __('View') }} {{ $title }} {{ __('details') }}</p>
        </div>
        <div class="flex gap-2">
            @if(auth()->user()->hasPermission('create-pelanggans'))
            @if(!$data->user_id)
            <a href="{{ route('pelanggans.createAkun', ['object' => $data->id]) }}">
                <x-button type="primary">{{ __('Buat Akun') }}</x-button>
            </a>
            @endif
            @endif

            @if (auth()->user()->hasPermission('edit-' . $table) && ($canEdit ?? true) !== false)
            <a href="{{ route($table . '.edit', $data) }}">
                <x-button type="primary">{{ __('Edit') }}</x-button>
            </a>
            @endif

            <a href="{{ route($table . '.index') }}">
                <x-button type="secondary">{{ __('Back') }}</x-button>
            </a>


        </div>
    </div>

    {{-- Detail --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 border-b border-gray-100 dark:border-gray-700 pb-6">
                <div>
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Informasi Pelanggan</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Nama</label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $data->name }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. Telp</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $data->no_telp }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Email</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $data->email ?? '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Alamat</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{!! filled($data->alamat) ? nl2br(e($data->alamat)) : '-' !!}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Kota</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $data->kabKota?->name ?? '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Member</label>
                            <div class="mt-1">
                                @if($data->is_member)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                    Ya
                                </span>
                                @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    Tidak
                                </span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Poin</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $data->totalPoin() ?? '-' }}</div>
                        </div>


                    </div>
                </div>

                <div>

                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Akun Pelanggan</h3>
                    @if($data->user)
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Email</label>
                    <div class="text-md text-gray-900 dark:text-gray-100">{{ $data->user->email ?? '-' }}</div>
                    @else
                    <p class="text-gray-500 dark:text-gray-400">Belum ada akun</p>
                    @endif
                </div>
            </div>

            <div class="mb-6">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Riwayat Poin</h3>
                <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-900">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Poin</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($data->pelangganPoin as $riwayatPoin)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $riwayatPoin->tanggal_dapat?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-3 font-semibold {{ $riwayatPoin->poin < 0 ? 'text-red-600' : 'text-green-600' }}">{{ $riwayatPoin->poin > 0 ? '+'.$riwayatPoin->poin : $riwayatPoin->poin }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $riwayatPoin->keterangan ?: ($riwayatPoin->poin < 0 ? 'Pakai poin' : 'Poin masuk') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="px-4 py-5 text-center text-gray-500">Belum ada riwayat poin.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mb-6">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Riwayat Order</h3>
                <div class="p-4 overflow-x-auto">
                    <table id="history-table" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Tanggal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Layanan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Harga</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Terbayar</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Poin</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.tailwindcss.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function() {



            $('#history-table').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ajax: "{{ route('pelanggans.historyTable', $data->id) }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'tanggal',
                        name: 'tanggal'
                    },
                    {
                        data: 'layanan',
                        name: 'layanan'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'total',
                        name: 'total'
                    },
                    {
                        data: 'terbayar',
                        name: 'terbayar'
                    },
                    {
                        data: 'totalPoin',
                        name: 'totalPoin'
                    }
                ],
                order: [
                    [0, 'desc']
                ],

                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"lf>rt<"flex flex-col md:flex-row justify-between items-center mt-4"ip>',
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ],
                stripeClasses: ['bg-white dark:bg-gray-800', 'bg-gray-50 dark:bg-gray-900']
            });
        });
    </script>

    <style>
        #history-table {
            border-collapse: separate !important;
            border-spacing: 0;
        }

        #history-table thead th {
            border-bottom: 2px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            background-color: #f9fafb;
        }

        .dark #history-table thead th {
            border-bottom-color: #374151;
            border-right-color: #374151;
            background-color: #1f2937;
        }

        #history-table thead th:last-child {
            border-right: none;
        }

        #history-table tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }

        .dark #history-table tbody tr {
            border-bottom-color: #374151;
        }

        #history-table tbody tr.odd {
            background-color: #ffffff;
        }

        #history-table tbody tr.even {
            background-color: #f9fafb;
        }

        .dark #history-table tbody tr.odd {
            background-color: #1f2937;
        }

        .dark #history-table tbody tr.even {
            background-color: #111827;
        }

        #history-table tbody tr:hover {
            background-color: #e5e7eb !important;
        }

        .dark #history-table tbody tr:hover {
            background-color: #374151 !important;
        }

        #history-table tbody td {
            border-right: 1px solid #e5e7eb;
            padding: 12px 24px;
        }

        .dark #history-table tbody td {
            border-right-color: #374151;
        }

        #history-table tbody td:last-child {
            border-right: none;
        }

        #history-table tbody td a,
        #history-table tbody td form {
            display: inline;
            white-space: nowrap;
        }
    </style>
</x-layouts.app>