<x-layouts.app>

    <div class="space-y-6">

        {{-- HEADER --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                    Task Scheduling
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Jadwal Tugas, Ruang, dan Terapis
                </p>
            </div>

        </div>

        <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30">
            <form method="GET" action="{{ route('dashboard') }}">
                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl mb-4">
                    <!-- Filter Tanggal -->
                    <div class="flex-1">
                        <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Tanggal
                        </label>
                        <div class="relative">
                            <input type="date" id="tanggal" name="tanggal" value="{{ $selectedDate }}" 
                                class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                        </div>
                    </div>


                </div>

                @if($bisaPilihCabang)
                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl mb-4">
                    <!-- Type Select Group -->
                    <div class="flex-1">
                        <label for="cabang" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Cabang
                        </label>
                        <div class="relative">
                            <select id="cabang" name="cabang" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                                <option value="">Semua Cabang</option>

                                @foreach($cabangs as $cabang)
                                <option value="{{ $cabang->id }}" {{ (string) $selectedCabangId === (string) $cabang->id ? 'selected' : '' }}>
                                    {{ $cabang->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                @elseif($selectedCabangNama)
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                    Cabang: <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $selectedCabangNama }}</span>
                </p>
                @endif

                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl">

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2 pt-2 sm:pt-0">
                        <button type="submit"
                            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm transition-all cursor-pointer h-[38px]">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 8.293A1 1 0 013 7.586V4z" />
                            </svg>
                            GO
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Total Order') }}</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $totalOrders ?? '-' }}</p>
                        <p class="text-xs text-gray-500 flex items-center mt-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            {{ __('Since last update') }}
                        </p>
                    </div>
                    <div class="bg-blue-100 dark:bg-blue-900 p-3 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500 dark:text-blue-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Booking Card -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Booking') }}</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $countBooking ?? '--' }}</p>
                        <p class="text-xs text-gray-500 flex items-center mt-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            {{ __('Since last update') }}
                        </p>
                    </div>
                    <div class="bg-green-100 dark:bg-green-900 p-3 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500 dark:text-green-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Progress Card -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Progress') }}</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $countProgress ?? '--' }}</p>
                        <p class="text-xs text-gray-500 flex items-center mt-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                            {{ __('Since last update') }}
                        </p>
                    </div>
                    <div class="bg-purple-100 dark:bg-purple-900 p-3 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500 dark:text-purple-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Complete Card -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Complete') }}</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $countComplete ?? '--' }}</p>
                        <p class="text-xs text-gray-500 flex items-center mt-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            {{ __('Since last update') }}
                        </p>
                    </div>
                    <div class="bg-orange-100 dark:bg-orange-900 p-3 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-500 dark:text-orange-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Cancelled Card -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Cancelled') }}</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $countCancelled ?? '--' }}</p>
                        <p class="text-xs text-gray-500 flex items-center mt-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            {{ __('Since last update') }}
                        </p>
                    </div>
                    <div class="bg-orange-100 dark:bg-orange-900 p-3 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-500 dark:text-orange-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <h2 class="px-4 pt-4 text-lg font-semibold text-gray-800 dark:text-gray-100">Jadwal Hari Ini</h2>
            <div class="p-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mulai</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Selesai</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ruang</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Terapis</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Order</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($jadwal as $item)
                        @php
                            $itemStart = $item->effectiveStartAt();
                            $itemEnd = $item->effectiveEndAt();
                            $ruangLabels = $item->taskRuangs->map(function ($tr) use ($item) {
                                $s = $tr->start_at ?? $item->start_at;
                                $e = $tr->end_at ?? $item->end_at;
                                $time = ($s && $e) ? ' (' . $s->format('H:i') . '-' . $e->format('H:i') . ')' : '';
                                return ($tr->ruang?->name ?? '-') . $time;
                            });
                            $terapisLabels = $item->taskTerapis->map(function ($tt) use ($item) {
                                $s = $tt->start_at ?? $item->start_at;
                                $e = $tt->end_at ?? $item->end_at;
                                $time = ($s && $e) ? ' (' . $s->format('H:i') . '-' . $e->format('H:i') . ')' : '';
                                return ($tt->terapis?->name ?? '-') . $time;
                            });
                        @endphp
                        <tr>
                            <td class="px-6 py-3 text-sm text-gray-800 dark:text-gray-100 whitespace-nowrap">{{ $itemStart?->format('H:i') ?? '-' }}</td>
                            <td class="px-6 py-3 text-sm text-gray-800 dark:text-gray-100 whitespace-nowrap">{{ $itemEnd?->format('H:i') ?? '-' }}</td>
                            <td class="px-6 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $ruangLabels->implode(', ') ?: 'Belum ada ruang' }}</td>
                            <td class="px-6 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $terapisLabels->implode(', ') ?: 'Belum ada terapis' }}</td>
                            <td class="px-6 py-3 text-sm text-gray-800 dark:text-gray-100">
                                <a href="{{ route('tasks.edit', $item) }}" class="text-blue-600 dark:text-blue-400 hover:underline">{{ $item->title }}</a>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $item->penjualan?->status ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-sm text-gray-500">Belum ada jadwal.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <h2 class="px-4 py-4 text-lg font-semibold text-gray-800 dark:text-gray-100">Statistik Ruang</h2>
            <div class="p-5 border-t border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30">
                <!-- FILTERS -->
                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl mb-4">
                    <div class="flex-1">
                        <label for="filter_ruang_status" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Status
                        </label>
                        <div class="relative">
                            <select id="filter_ruang_status" name="filter_ruang_status" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                                <option value="">Semua Status</option>
                                <option value="available">Available</option>
                                <option value="booked">Booked</option>
                                <option value="busy">Busy</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex-1">
                        <label for="filter_ruang_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Ruang
                        </label>
                        <div class="relative">
                            <select id="filter_ruang_id" name="filter_ruang_id" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                                <option value="">Semua Ruang</option>
                                @foreach ($ruangs as $ruang)
                                    <option value="{{ $ruang->id }}">{{ $ruang->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl">
                    <div class="flex items-center gap-2 pt-2 sm:pt-0">
                        <button type="button" onclick="reloadRuangTable()"
                            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm transition-all cursor-pointer h-[38px]">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 8.293A1 1 0 013 7.586V4z" />
                            </svg>
                            Filter
                        </button>

                        <button type="button" onclick="resetRuangFilter()"
                            class="inline-flex items-center justify-center px-3 py-2 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 dark:hover:bg-gray-500 focus:outline-none transition-all cursor-pointer h-[38px] hidden" id="reset-ruang-filter-button">
                            Reset
                        </button>
                    </div>
                </div>
            </div>
            <div class="p-4 overflow-x-auto">
                <table id="ruang_table" class="table-styling min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>

                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ruang</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mulai</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Selesai</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>



        {{-- TIMELINE --}}
        <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

            <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                <h2 id="selectedDateTitle"
                    class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                </h2>

                <p id="selectedDateSubtitle"
                    class="mt-1 text-sm text-gray-500">
                    Loading...
                </p>
            </div>

            {{-- TIMELINE --}}
            <div id="timelineScroll" class="max-h-[50vh] overflow-auto">

                <div id="timeline" class="w-max min-w-full">

                    <div class="min-w-full p-10 text-center text-sm text-gray-500">
                        Loading timeline...
                    </div>

                </div>

            </div>

        </section>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <h2 class="px-4 py-4 text-lg font-semibold text-gray-800 dark:text-gray-100">Statistik Terapis</h2>
            <div class="p-5 border-t border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30">
                <!-- FILTERS -->
                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl mb-4">
                    <div class="flex-1">
                        <label for="filter_terapis_status" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Status
                        </label>
                        <div class="relative">
                            <select id="filter_terapis_status" name="filter_terapis_status" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                                <option value="">Semua Status</option>
                                <option value="available">Available</option>
                                <option value="booked">Booked</option>
                                <option value="busy">Busy</option>
                                <option value="not_ready">Not Ready</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex-1">
                        <label for="filter_terapis_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Terapis
                        </label>
                        <div class="relative">
                            <select id="filter_terapis_id" name="filter_terapis_id" class="block w-full px-3 py-2 text-sm text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-500 transition-colors">
                                <option value="">Semua Terapis</option>
                                @foreach ($terapisList as $terapis)
                                    <option value="{{ $terapis->id }}">{{ $terapis->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-3xl">
                    <div class="flex items-center gap-2 pt-2 sm:pt-0">
                        <button type="button" onclick="reloadTerapisTable()"
                            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm transition-all cursor-pointer h-[38px]">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 8.293A1 1 0 013 7.586V4z" />
                            </svg>
                            Filter
                        </button>

                        <button type="button" onclick="resetTerapisFilter()"
                            class="inline-flex items-center justify-center px-3 py-2 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 dark:hover:bg-gray-500 focus:outline-none transition-all cursor-pointer h-[38px] hidden" id="reset-terapis-filter-button">
                            Reset
                        </button>
                    </div>
                </div>
            </div>
            <div class="p-4 overflow-x-auto">
                <table id="terapis_table" class="table-styling min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>

                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mulai</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Selesai</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>

    </div>

    <!-- hidden input untuk js -->
    <input type="hidden" id="selectedDate" value="{{ $selectedDate }}">
    <input type="hidden" id="selectedCabangId" value="{{ $selectedCabangId ?? '' }}">
    <input type="hidden" id="timelineUrl" value="{{ route('tasks-dashboard.timeline-data') }}">

    <script>
        (() => {

            // ===== KONFIGURASI TIMELINE =====
            const START_HOUR = 7; // jam mulai tampil (00–23)
            const END_HOUR = 22; // jam selesai tampil (1–24, eksklusif di sisi kanan)
            const HOUR_WIDTH = 90; // px per jam

            const TOTAL_HOURS = END_HOUR - START_HOUR;
            const DAY_WIDTH = TOTAL_HOURS * HOUR_WIDTH;

            const timelineUrl = document.getElementById('timelineUrl').value;
            const selectedDate = document.getElementById('selectedDate').value;
            const selectedCabangId = document.getElementById('selectedCabangId').value;

            const timeline = document.getElementById('timeline');
            const timelineScroll = document.getElementById('timelineScroll');

            const dateFormatter = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            const colors = [
                'bg-blue-500',
                'bg-emerald-500',
                'bg-purple-500',
                'bg-amber-500',
                'bg-pink-500',
                'bg-cyan-500'
            ];

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                })[char]);
            }

            function formatTime(value) {
                return new Date(value).toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });
            }

            function isToday() {
                const now = new Date();
                const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                return today === selectedDate;
            }

            // Batas absolut rentang timeline dalam epoch ms
            function getRangeBounds() {
                const dayStart = new Date(`${selectedDate}T00:00:00`);
                return {
                    dayStartMs: dayStart.getTime(),
                    rangeStartMs: dayStart.getTime() + START_HOUR * 60 * 60 * 1000,
                    rangeEndMs: dayStart.getTime() + END_HOUR * 60 * 60 * 1000
                };
            }

            function getTaskPosition(task) {

                const {
                    rangeStartMs,
                    rangeEndMs
                } = getRangeBounds();

                const start = Math.max(
                    new Date(task.start_at).getTime(),
                    rangeStartMs
                );

                const end = Math.min(
                    new Date(task.end_at).getTime(),
                    rangeEndMs
                );

                if (end <= start) {
                    return {
                        left: 0,
                        width: 0,
                        start,
                        end
                    };
                }

                const startHoursFromRange = (start - rangeStartMs) / (60 * 60 * 1000);
                const endHoursFromRange = (end - rangeStartMs) / (60 * 60 * 1000);

                return {
                    left: startHoursFromRange * HOUR_WIDTH,
                    width: (endHoursFromRange - startHoursFromRange) * HOUR_WIDTH,
                    start: start,
                    end: end
                };
            }

            function nowLineHtml() {

                if (!isToday()) return '';

                const {
                    rangeStartMs,
                    rangeEndMs
                } = getRangeBounds();
                const now = Date.now();

                if (now < rangeStartMs || now > rangeEndMs) return '';

                const minutesFromRange = (now - rangeStartMs) / 60000;

                return `
                    <div class="pointer-events-none absolute inset-y-0 z-20 w-px bg-red-500"
                        style="left:${minutesFromRange / 60 * HOUR_WIDTH}px">
                    </div>
                `;
            }

            function renderTimeline(data) {

                const rooms = data.rooms || [];
                const tasks = data.tasks || [];

                document.getElementById('selectedDateTitle').textContent =
                    dateFormatter.format(
                        new Date(`${selectedDate}T12:00:00`)
                    );

                document.getElementById('selectedDateSubtitle').textContent =
                    `${tasks.length} tasks · ${rooms.length} rooms · ` +
                    `${String(START_HOUR).padStart(2, '0')}:00–${String(END_HOUR).padStart(2, '0')}:00`;

                // ===== HEADER =====
                let html = `
            <div class="sticky top-0 z-30 flex border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">

                <div class="sticky left-0 z-40 flex w-40 shrink-0 items-center border-r border-gray-200 bg-gray-50 px-4 text-xs font-semibold text-gray-500 dark:border-gray-700 dark:bg-gray-900">
                    ROOM
                </div>

                <div class="relative h-12 shrink-0" style="width:${DAY_WIDTH}px">
        `;

                for (let hour = START_HOUR; hour <= END_HOUR; hour++) {

                    const left = (hour - START_HOUR) * HOUR_WIDTH;

                    html += `
                <div class="pointer-events-none absolute inset-y-0 border-l border-gray-200 dark:border-gray-700"
                    style="left:${left}px">
                </div>
            `;

                    if (hour < END_HOUR) {
                        html += `
                <div class="pointer-events-none absolute top-1/2 -translate-y-1/2 pl-1 text-[10px] text-gray-500"
                    style="left:${left}px">
                    ${String(hour).padStart(2, '0')}:00
                </div>
            `;
                    }
                }

                html += `
                </div>
            </div>
        `;

                // ===== ROWS =====
                rooms.forEach(room => {

                    const roomTasks = tasks.filter(task =>
                        task.rooms.some(item => String(item.id) === String(room.id))
                    );

                    // Arrange overlapping tasks into separate vertical lanes.
                    const arranged = [];

                    roomTasks.forEach(task => {

                        const pos = getTaskPosition(task);

                        if (pos.width <= 0) return;

                        let lane = 0;

                        while (arranged.some(item =>
                                item.lane === lane &&
                                pos.start < item.end &&
                                pos.end > item.start
                            )) {
                            lane++;
                        }

                        arranged.push({
                            task,
                            lane,
                            ...pos
                        });
                    });

                    const laneCount = Math.max(
                        1,
                        ...arranged.map(item => item.lane + 1)
                    );

                    const rowHeight = Math.max(76, laneCount * 58 + 16);

                    html += `
                <div class="flex border-b border-gray-100 dark:border-gray-700">

                    <div class="sticky left-0 z-20 flex w-40 shrink-0 flex-col justify-center border-r border-gray-200 bg-white px-4 dark:border-gray-700 dark:bg-gray-800">

                        <span class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">
                            ${escapeHtml(room.name)}
                        </span>

                        <span class="text-xs text-gray-400">
                            ${roomTasks.length} tasks
                        </span>

                    </div>

                    <div class="relative shrink-0 bg-white dark:bg-gray-800"
                        style="width:${DAY_WIDTH}px;height:${rowHeight}px">
            `;

                    // grid per jam
                    for (let hour = START_HOUR; hour <= END_HOUR; hour++) {
                        html += `
                    <div class="pointer-events-none absolute inset-y-0 border-l border-gray-100 dark:border-gray-700/70"
                        style="left:${(hour - START_HOUR) * HOUR_WIDTH}px">
                    </div>
                `;
                    }

                    // grid per 30 menit (lebih tipis)
                    for (let hour = START_HOUR; hour < END_HOUR; hour++) {
                        html += `
                    <div class="pointer-events-none absolute inset-y-0 border-l border-dashed border-gray-50 dark:border-gray-700/30"
                        style="left:${(hour - START_HOUR + 0.5) * HOUR_WIDTH}px">
                    </div>
                `;
                    }

                    // tasks
                    arranged.forEach(item => {

                        const task = item.task;
                        const color = colors[Number(task.id) % colors.length];

                        const visibleStart = new Date(item.start);
                        const visibleEnd = new Date(item.end);

                        const therapists = (task.terapis || []).join(', ');

                        // >>> URL tujuan saat task diklik
                        const taskUrl = task.url ?? `/tasks/${task.id}`;

                        html += `
                    <a
                        href="${escapeHtml(taskUrl)}"
                        class="group absolute z-10 block overflow-hidden rounded-md px-2 py-1.5 text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-white/60 ${color}"
                        style="
                            left:${item.left}px;
                            width:${item.width}px;
                            top:${8 + item.lane * 58}px;
                            height:52px;
                            min-width:6px;
                        "
                        title="${escapeHtml(task.title)}"
                    >
                        <p class="truncate text-xs font-semibold">
                            ${escapeHtml(task.title)}
                        </p>

                        <p class="truncate text-[10px]">
                            ${formatTime(visibleStart)} - ${formatTime(visibleEnd)}
                        </p>

                        <p class="truncate text-[10px] opacity-80">
                            ${escapeHtml(therapists)}
                        </p>
                    </a>
                `;
                    });

                    // garis "sekarang"
                    html += nowLineHtml();

                    html += `
                    </div>
                </div>
            `;
                });

                if (!rooms.length) {
                    html += `
                <div class="min-w-full p-10 text-center text-sm text-gray-500">
                    No rooms available.
                </div>
            `;
                }

                timeline.innerHTML = html;

                scrollToRelevantTime(tasks);
            }

            function scrollToRelevantTime(tasks) {

                if (!timelineScroll) return;

                const {
                    dayStartMs,
                    rangeStartMs
                } = getRangeBounds();

                let focusMinutesFromRange = 0; // default: mulai dari START_HOUR

                if (isToday()) {
                    const now = Date.now();
                    const mins = (now - rangeStartMs) / 60000 - 60; // 1 jam sebelum sekarang
                    focusMinutesFromRange = Math.max(0, mins);
                } else if (tasks.length) {
                    const earliest = Math.min(
                        ...tasks.map(task =>
                            (new Date(task.start_at).getTime() - rangeStartMs) / 60000
                        )
                    );
                    focusMinutesFromRange = Math.max(0, earliest - 30);
                }

                const maxScrollMinutes = TOTAL_HOURS * 60 - 60;
                focusMinutesFromRange = Math.min(focusMinutesFromRange, maxScrollMinutes);

                timelineScroll.scrollLeft = (focusMinutesFromRange / 60) * HOUR_WIDTH;
            }

            

            let timelineRequest = 0;

            async function loadTimeline() {

                const requestId = ++timelineRequest;

                timeline.innerHTML = `
            <div class="min-w-full p-10 text-center text-sm text-gray-500">
                Loading room timeline...
            </div>
        `;


                document.getElementById('selectedDateTitle').textContent =
                    dateFormatter.format(new Date(`${selectedDate}T12:00:00`));

                document.getElementById('selectedDateSubtitle').textContent =
                    'Loading...';

                const cabangId = selectedCabangId;

                
                    const params = new URLSearchParams({
                        date: selectedDate
                    });
                    if (cabangId != null) {
                        params.set('cabang_id', cabangId);
                    }

                    const response = await fetch(
                        `${timelineUrl}?${params.toString()}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    if (!response.ok) throw new Error();

                    const data = await response.json();

                    if (requestId !== timelineRequest) return;

                    renderTimeline(data);

                
            }

            loadTimeline();

        })();
    </script>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.tailwindcss.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function() {

            const columnRuangs = [{
                    data: 'name',
                    name: 'name',
                    defaultContent: '-'
                },
                {
                    data: 'status',
                    name: 'status',
                    defaultContent: '-'
                },
                {
                    data: 'mulai',
                    name: 'mulai',
                    defaultContent: '-',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'selesai',
                    name: 'selesai',
                    defaultContent: '-',
                    orderable: false,
                    searchable: false
                }
            ]




            $('#ruang_table').DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                ajax: {
                    url: "{{ route('dashboard.ruang-table', ) }}",
                    data: function(d) {
                        d.cabangId = "{{$selectedCabangId ?? ''}}"
                        d.tanggal = "{{ $selectedDate }}"
                        d.status = $('#filter_ruang_status').val();
                        d.ruang_id = $('#filter_ruang_id').val();
                    }
                },
                columns: columnRuangs,
                order: [
                    [0, 'asc']
                ],

                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"lf>rt<"flex flex-col md:flex-row justify-between items-center mt-4"ip>',
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ]
            });

            const columnTerapis = [
                {
                    data: 'name',
                    name: 'name',
                    defaultContent: '-'
                },
                {
                    data: 'status',
                    name: 'status',
                    defaultContent: '-',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'mulai',
                    name: 'mulai',
                    defaultContent: '-',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'selesai',
                    name: 'selesai',
                    defaultContent: '-',
                    orderable: false,
                    searchable: false
                }
            ];

            $('#terapis_table').DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                ajax: {
                    url: "{{ route('dashboard.terapis-table', ) }}",
                    data: function(d) {
                        d.cabangId = "{{$selectedCabangId ?? ''}}"
                        d.tanggal = "{{ $selectedDate }}"
                        d.status = $('#filter_terapis_status').val();
                        d.terapis_id = $('#filter_terapis_id').val();
                    }
                },
                columns: columnTerapis,
                order: [
                    [0, 'asc']
                ],

                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"lf>rt<"flex flex-col md:flex-row justify-between items-center mt-4"ip>',
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ]
            });
        });

        function reloadRuangTable() {
            $('#ruang_table').DataTable().ajax.reload();
            const hasFilter = $('#filter_ruang_status').val() !== '' || $('#filter_ruang_id').val() !== '';
            document.getElementById('reset-ruang-filter-button').classList.toggle('hidden', !hasFilter);
        }

        function resetRuangFilter() {
            $('#filter_ruang_status').val('');
            $('#filter_ruang_id').val('');
            $('#ruang_table').DataTable().ajax.reload();
            document.getElementById('reset-ruang-filter-button').classList.add('hidden');
        }

        function reloadTerapisTable() {
            $('#terapis_table').DataTable().ajax.reload();
            const hasFilter = $('#filter_terapis_status').val() !== '' || $('#filter_terapis_id').val() !== '';
            document.getElementById('reset-terapis-filter-button').classList.toggle('hidden', !hasFilter);
        }

        function resetTerapisFilter() {
            $('#filter_terapis_status').val('');
            $('#filter_terapis_id').val('');
            $('#terapis_table').DataTable().ajax.reload();
            document.getElementById('reset-terapis-filter-button').classList.add('hidden');
        }
    </script>

    <style>
        .table-styling {
            border-collapse: separate !important;
            border-spacing: 0;
        }

        .table-styling thead th {
            border-bottom: 2px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            background-color: #f9fafb;
        }

        .dark .table-styling thead th {
            border-bottom-color: #374151;
            border-right-color: #374151;
            background-color: #1f2937;
        }

        .table-styling thead th:last-child {
            border-right: none;
        }

        .table-styling tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }

        .dark .table-styling tbody tr {
            border-bottom-color: #374151;
        }

        .table-styling tbody tr.odd {
            background-color: #ffffff;
        }

        .table-styling tbody tr.even {
            background-color: #f9fafb;
        }

        .dark .table-styling tbody tr.odd {
            background-color: #1f2937;
        }

        .dark .table-styling tbody tr.even {
            background-color: #111827;
        }

        .table-styling tbody tr:hover {
            background-color: #e5e7eb !important;
        }

        .dark .table-styling tbody tr:hover {
            background-color: #374151 !important;
        }

        .table-styling tbody td {
            border-right: 1px solid #e5e7eb;
            padding: 12px 24px;
        }

        .dark .table-styling tbody td {
            border-right-color: #374151;
        }

        .table-styling tbody td:last-child {
            border-right: none;
        }

        .table-styling tbody td a,
        .table-styling tbody td form {
            display: inline;
            white-space: nowrap;
        }
    </style>

</x-layouts.app>