<x-layouts.app>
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
        <span class="text-gray-500 dark:text-gray-400">{{ $title }}</span>
    </div>

    {{-- Header --}}
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $title }}</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Manage System {{ $title }}</p>
        </div>
        <div class="flex gap-2">
            @if (auth()->user()->hasPermission('download-' . $table) && ($index_has_download ?? true) !== false)
            <a href="{{ route($table . '.export') }}">
                <x-button type="secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    {{ __('Download Excel') }}
                </x-button>
            </a>
            @endif

            @if (auth()->user()->hasPermission('create-' . $table) && ($canCreate ?? true) !== false)
            <a href="{{ route($table . '.create') }}">
                <x-button type="primary">{{ __('Create ' . $title) }}</x-button>
            </a>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30">
            <div class="flex flex-col sm:flex-row sm:items-end gap-4 mb-4">
                <div class="flex-1">
                    <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Tanggal
                    </label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}"
                        class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                    <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                        <input type="checkbox" id="semua-tanggal" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        Semua tanggal
                    </label>
                </div>

                @if ($canSelectCabang)
                <div class="flex-1">
                    <label for="cabang_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cabang
                    </label>
                    <select id="cabang_id" name="cabang_id" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                        <option value="">Semua Cabang</option>
                        @foreach ($cabangs as $cabang)
                        <option value="{{ $cabang->id }}">{{ $cabang->name }}</option>
                        @endforeach
                    </select>
                </div>
                @elseif ($lockedCabangNama)
                <div class="flex-1">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Cabang
                    </label>
                    <p class="px-3 py-2 text-sm font-medium text-gray-800 dark:text-gray-100">{{ $lockedCabangNama }}</p>
                </div>
                @endif

                <div class="flex-1">
                    <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Status
                    </label>
                    <select id="status" name="status" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                        <option value="">Semua Status</option>
                        <option value="booking">Booking</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="flex-1">
                    <label for="pembayaran" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                        Pembayaran
                    </label>
                    <select id="pembayaran" name="pembayaran" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                        <option value="">Semua Pembayaran</option>
                        <option value="lunas">Lunas</option>
                        <option value="belum_lunas">Belum Lunas</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                <div class="flex items-center gap-2 pt-2 sm:pt-0">
                    <button type="button" onclick="tableReload()"
                        class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm transition-all cursor-pointer h-[38px]">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 8.293A1 1 0 013 7.586V4z" />
                        </svg>
                        Filter
                    </button>

                    <a href="{{ route($table . '.index') }}"
                        class="items-center justify-center px-3 py-2 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 dark:hover:bg-gray-500 focus:outline-none transition-all h-[38px]"
                        id="reset-filter-button" style="display: none;">
                        Reset
                    </a>

                    <button type="button" onclick="tableRefresh()"
                        class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm transition-all cursor-pointer h-[38px]">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v6h6M20 20v-6h-6M5 19a9 9 0 0014.32-3.032M19 5A9 9 0 004.68 8.032" />
                        </svg>
                        Refresh
                    </button>
                </div>
            </div>
        </div>

        <div class="p-4 overflow-x-auto">
            <table id="dynamic-table" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">ID</th>
                        @foreach ($columns as $column)
                        @if ($column['inTable'] ?? false)
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __($column['label']) }}</th>
                        @endif
                        @endforeach

                        @if ($table_has_actions ?? false)
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.tailwindcss.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    <input type="hidden" id="table" value="{{ $table }}">
    <input type="hidden" id="title" value="{{ $title }}">
    <input type="hidden" id="actions" value="{{ $table_has_actions ?? false }}">
    <input type="hidden" id="columns" value="{{ collect($columns) }}">

    <script>
        $(document).ready(function() {
            const columnscollect = JSON.parse($('#columns').val())
            const columns = [{
                'name': 'id',
                'data': 'id',
                defaultContent: '-'
            }]

            for (let c of columnscollect) {
                if (c.inTable) columns.push({
                    data: c.data,
                    name: c.display_value,
                    defaultContent: '-',
                    searchable: c.searchable !== false,
                    orderable: c.orderable !== false
                });
            }

            if ($('#actions').val() == '1') {
                columns.push({
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false,
                    className: 'text-right'
                });
            }

            $('#dynamic-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route($table . '.indexTable') }}",
                    data: function(d) {
                        d.status = $('#status').val();
                        d.pembayaran = $('#pembayaran').val();
                        d.tanggal = $('#semua-tanggal').is(':checked') ? 'semua' : $('#tanggal').val();
                        d.cabang_id = $('#cabang_id').val() || '';
                    }
                },
                drawCallback: function() {
                    tickSisaWaktu();
                },
                columns: columns,
                order: [
                    [{{ (int) ($table_order_column ?? 0) }}, '{{ ($table_order_dir ?? 'asc') === 'desc' ? 'desc' : 'asc' }}']
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search  {{ strtolower($title) }}",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ {{ strtolower($title) }}",
                    infoEmpty: "No {{ strtolower($title) }} found",
                    infoFiltered: "(filtered from _MAX_ total {{ strtolower($title) }})",
                    zeroRecords: "No matching {{ strtolower($title) }} found",
                    emptyTable: "No {{ strtolower($title) }} available"
                },
                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"lf>rt<"flex flex-col md:flex-row justify-between items-center mt-4"ip>',
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ],
                stripeClasses: ['bg-white dark:bg-gray-800', 'bg-gray-50 dark:bg-gray-900']
            });
        });

        function tableReload() {
            $('#dynamic-table').DataTable().ajax.reload();
            document.getElementById('reset-filter-button').style.display = 'inline-flex';
        }

        document.getElementById('semua-tanggal').addEventListener('change', function() {
            document.getElementById('tanggal').disabled = this.checked;
        });

        function tableRefresh() {
            $('#dynamic-table').DataTable().ajax.reload(null, false);
        }

        function formatSisaWaktu(ms) {
            const total = Math.max(0, Math.floor(ms / 1000));
            const hours = String(Math.floor(total / 3600)).padStart(2, '0');
            const minutes = String(Math.floor((total % 3600) / 60)).padStart(2, '0');
            const seconds = String(total % 60).padStart(2, '0');

            return hours + ':' + minutes + ':' + seconds;
        }

        function tickSisaWaktu() {
            document.querySelectorAll('[data-sisa-end]').forEach(function(el) {
                const end = Date.parse(el.getAttribute('data-sisa-end'));
                el.textContent = Number.isNaN(end) ? '-' : formatSisaWaktu(end - Date.now());
            });
        }

        setInterval(tickSisaWaktu, 1000);
    </script>

    <style>
        #dynamic-table {
            border-collapse: separate !important;
            border-spacing: 0;
        }

        #dynamic-table thead th {
            border-bottom: 2px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            background-color: #f9fafb;
        }

        .dark #dynamic-table thead th {
            border-bottom-color: #374151;
            border-right-color: #374151;
            background-color: #1f2937;
        }

        #dynamic-table thead th:last-child {
            border-right: none;
        }

        #dynamic-table tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }

        .dark #dynamic-table tbody tr {
            border-bottom-color: #374151;
        }

        #dynamic-table tbody tr.odd {
            background-color: #ffffff;
        }

        #dynamic-table tbody tr.even {
            background-color: #f9fafb;
        }

        .dark #dynamic-table tbody tr.odd {
            background-color: #1f2937;
        }

        .dark #dynamic-table tbody tr.even {
            background-color: #111827;
        }

        #dynamic-table tbody tr:hover {
            background-color: #e5e7eb !important;
        }

        .dark #dynamic-table tbody tr:hover {
            background-color: #374151 !important;
        }

        #dynamic-table tbody td {
            border-right: 1px solid #e5e7eb;
            padding: 12px 24px;
        }

        .dark #dynamic-table tbody td {
            border-right-color: #374151;
        }

        #dynamic-table tbody td:last-child {
            border-right: none;
        }

        #dynamic-table tbody td a,
        #dynamic-table tbody td form {
            display: inline;
            white-space: nowrap;
        }
    </style>
</x-layouts.app>
