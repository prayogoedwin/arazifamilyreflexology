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
            @if(auth()->user()->hasPermission('create-terapis'))
            @if(!$terapis->user_id)
            <a href="{{ route('terapis.createAkun', ['object' => $terapis->id]) }}">
                <x-button type="primary">{{ __('Buat Akun') }}</x-button>
            </a>
            @endif
            @endif

            @if(auth()->user()->hasPermission('edit-' . $table))
            <a href="{{ route($table . '.edit', ['object' => $terapis->id]) }}">
                <x-button type="primary">{{ __('Edit') }}</x-button>
            </a>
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
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Informasi Terapis</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Kode Terapis</label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $terapis->kode_terapis }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Nama</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $terapis->name }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">NIK</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $terapis->nik ?? '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Alamat</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $terapis->alamat ?? '-' }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</label>
                            <div class="mt-1">
                                @if($terapis->status == 'active')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                    Aktif
                                </span>
                                @elseif($terapis->status == 'inactive')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    Tidak Aktif
                                </span>
                                @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                    {{ $terapis->status }}
                                </span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Keterangan</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $terapis->keterangan ?? '-' }}</div>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Foto Terapis</h3>
                    <div class="flex justify-center md:justify-start mb-4">
                        @if($terapis->foto_url)
                        <img src="{{ $terapis->foto_url }}" alt="Foto {{ $terapis->name }}"
                            class="w-48 h-48 object-cover rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                        @else
                        <div class="w-48 h-48 flex items-center justify-center rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700">
                            <div class="text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span class="mt-2 block text-xs text-gray-500 dark:text-gray-400">Belum ada foto</span>
                            </div>
                        </div>
                        @endif
                    </div>
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Akun Terapis</h3>
                    @if($terapis->user)
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Email</label>
                    <div class="text-md text-gray-900 dark:text-gray-100">{{ $terapis->user->email ?? '-' }}</div>
                    @else
                    <p class="text-gray-500 dark:text-gray-400">Belum ada akun</p>
                    @endif
                </div>
            </div>

            <div class="mb-6">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Total Pekerjaan</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    {{-- Booking --}}
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4 border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Booking</p>
                                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $countBooking ?? 0 }}</p>
                            </div>
                            <div class="p-2 bg-blue-100 dark:bg-blue-900/50 rounded-lg">
                                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- In Progress --}}
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4 border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">In Progress</p>
                                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $countInProgress ?? 0 }}</p>
                            </div>
                            <div class="p-2 bg-yellow-100 dark:bg-yellow-900/50 rounded-lg">
                                <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Completed --}}
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4 border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Completed</p>
                                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $countCompleted ?? 0 }}</p>
                            </div>
                            <div class="p-2 bg-green-100 dark:bg-green-900/50 rounded-lg">
                                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Cancelled --}}
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4 border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Cancelled</p>
                                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $countCancelled ?? 0 }}</p>
                            </div>
                            <div class="p-2 bg-red-100 dark:bg-red-900/50 rounded-lg">
                                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Jadwal Hari ini -->
            <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Jadwal Hari ini</h3>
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
        </div>
    </div>

    <input type="hidden" id="timelineUrl" value="{{ route('terapis.timeline', ['object' => $terapis->id]) }}">
    <!-- format Y-m-d -->
    <input type="hidden" id="selectedDate" value="{{ today()->format('Y-m-d') }}">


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



                const params = new URLSearchParams({
                    date: selectedDate
                });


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
</x-layouts.app>