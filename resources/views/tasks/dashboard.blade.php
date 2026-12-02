<x-layouts.app>

    <div class="space-y-6">

        {{-- HEADER --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                    Task Scheduling
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Calendar and room scheduling management
                </p>
            </div>

            <a href="{{ route('tasks.create') }}"
                class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                + Add Task
            </a>
        </div>

        {{-- CALENDAR --}}
        <section class="rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-5 dark:border-gray-700">

                <div>
                    <h2 id="monthTitle"
                        class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                    </h2>

                    <p class="mt-1 text-xs text-gray-500">
                        Select a date to view room schedules
                    </p>
                </div>

                <div class="flex gap-2">
                    <button id="todayButton" type="button"
                        class="rounded-lg border px-3 py-2 text-sm dark:border-gray-600">
                        Today
                    </button>

                    <button id="prevMonth" type="button"
                        class="rounded-lg border px-3 py-2 dark:border-gray-600">
                        &larr;
                    </button>

                    <button id="nextMonth" type="button"
                        class="rounded-lg border px-3 py-2 dark:border-gray-600">
                        &rarr;
                    </button>
                </div>

            </div>

            <div class="p-4 sm:p-5">

                <div class="mb-2 grid grid-cols-7">
                    @foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)
                    <div class="py-2 text-center text-xs font-semibold text-gray-500">
                        {{ $day }}
                    </div>
                    @endforeach
                </div>

                <div id="calendarGrid"
                    class="grid grid-cols-7 gap-1.5 sm:gap-2">
                </div>

            </div>

        </section>

        {{-- SELECTED DATE --}}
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
            <div class="overflow-x-auto">

                <div id="timeline"
                    class="min-w-[1200px]">

                    <div class="p-10 text-center text-sm text-gray-500">
                        Loading timeline...
                    </div>

                </div>

            </div>

        </section>

        {{-- TASK LIST --}}
        <section class="rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

            <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                    Tasks
                </h2>
            </div>

            <div id="taskList" class="divide-y divide-gray-100 dark:divide-gray-700">
            </div>

        </section>

    </div>

    <!-- hidden input untuk js -->
    <input type="hidden" id="calendarUrl" value="{{ route('tasks-dashboard.calendar-data') }}">
    <input type="hidden" id="timelineUrl" value="{{ route('tasks-dashboard.timeline-data') }}">

    <script>
        (() => {

            const calendarUrl = document.getElementById('calendarUrl').value;
            const timelineUrl = document.getElementById('timelineUrl').value;

            const grid = document.getElementById('calendarGrid');
            const timeline = document.getElementById('timeline');
            const taskList = document.getElementById('taskList');

            let visibleMonth = new Date();
            visibleMonth = new Date(
                visibleMonth.getFullYear(),
                visibleMonth.getMonth(),
                1
            );

            let selectedDate = dateKey(new Date());
            let monthData = {};

            const colors = [
                'bg-blue-500',
                'bg-emerald-500',
                'bg-purple-500',
                'bg-amber-500',
                'bg-pink-500',
                'bg-cyan-500'
            ];

            const monthFormatter = new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric'
            });

            const dateFormatter = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            function dateKey(date) {
                const y = date.getFullYear();
                const m = String(date.getMonth() + 1).padStart(2, '0');
                const d = String(date.getDate()).padStart(2, '0');

                return `${y}-${m}-${d}`;
            }

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                })[char]);
            }

            function monthKey() {
                return `${visibleMonth.getFullYear()}-${String(
            visibleMonth.getMonth() + 1
        ).padStart(2, '0')}`;
            }

            async function loadCalendar() {

                document.getElementById('monthTitle').textContent =
                    monthFormatter.format(visibleMonth);

                grid.innerHTML = `
            <div class="col-span-7 py-8 text-center text-sm text-gray-500">
                Loading calendar...
            </div>
        `;

                try {
                    const response = await fetch(
                        `${calendarUrl}?month=${monthKey()}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    if (!response.ok) throw new Error();

                    const data = await response.json();

                    monthData = data.days || {};

                    renderCalendar();

                } catch (error) {

                    grid.innerHTML = `
                <div class="col-span-7 p-5 text-sm text-red-500">
                    Could not load calendar.
                </div>
            `;
                }
            }

            function renderCalendar() {

                grid.innerHTML = '';

                const year = visibleMonth.getFullYear();
                const month = visibleMonth.getMonth();

                const firstDay = new Date(year, month, 1);
                const totalDays = new Date(year, month + 1, 0).getDate();

                const offset = (firstDay.getDay() + 6) % 7;

                const totalCells = Math.ceil((offset + totalDays) / 7) * 7;

                const today = dateKey(new Date());

                for (let i = 0; i < totalCells; i++) {

                    const day = i - offset + 1;
                    const inMonth = day >= 1 && day <= totalDays;

                    const date = new Date(year, month, day);
                    const key = dateKey(date);

                    const count = monthData[key] || 0;

                    const button = document.createElement('button');

                    button.type = 'button';
                    button.disabled = !inMonth;

                    button.className = [
                        'min-h-[70px] rounded-lg border p-2 text-left transition sm:min-h-[85px]',
                        inMonth ?
                        'border-gray-200 hover:border-blue-400 dark:border-gray-700' :
                        'border-transparent',
                        key === selectedDate ?
                        'border-blue-500 bg-blue-50 ring-1 ring-blue-500 dark:bg-blue-900/20' :
                        'bg-white dark:bg-gray-800',
                        key === today ?
                        'font-bold' :
                        ''
                    ].join(' ');

                    button.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="text-sm ${key === today ? 'text-blue-600' : 'text-gray-700 dark:text-gray-200'}">
                        ${inMonth ? day : ''}
                    </span>

                    ${count ? `
                        <span class="rounded-full bg-blue-100 px-1.5 py-0.5 text-[10px] text-blue-700 dark:bg-blue-900 dark:text-blue-300">
                            ${count}
                        </span>
                    ` : ''}
                </div>

                ${count ? `
                    <div class="mt-3 flex gap-1">
                        <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                        <span class="text-[10px] text-gray-500">
                            ${count} tasks
                        </span>
                    </div>
                ` : ''}
            `;

                    if (inMonth) {
                        button.addEventListener('click', () => {
                            selectedDate = key;
                            renderCalendar();
                            loadTimeline();
                        });
                    }

                    grid.appendChild(button);
                }
            }

            function formatTime(value) {
                return new Date(value).toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });
            }

            function getMinutes(value) {
                const date = new Date(value);

                return date.getHours() * 60 + date.getMinutes();
            }

            function getTaskPosition(task) {

                const dayStart = new Date(`${selectedDate}T00:00:00`);
                const dayEnd = new Date(`${selectedDate}T00:00:00`);

                dayEnd.setDate(dayEnd.getDate() + 1);

                const start = Math.max(
                    new Date(task.start_at).getTime(),
                    dayStart.getTime()
                );

                const end = Math.min(
                    new Date(task.end_at).getTime(),
                    dayEnd.getTime()
                );

                const startMinutes = (start - dayStart.getTime()) / 60000;
                const endMinutes = (end - dayStart.getTime()) / 60000;

                return {
                    left: startMinutes / 1440 * 100,
                    width: (endMinutes - startMinutes) / 1440 * 100,
                    start: start,
                    end: end
                };
            }

            function renderTimeline(data) {

                const rooms = data.rooms || [];
                const tasks = data.tasks || [];

                document.getElementById('selectedDateTitle').textContent =
                    dateFormatter.format(
                        new Date(`${selectedDate}T12:00:00`)
                    );

                document.getElementById('selectedDateSubtitle').textContent =
                    `${tasks.length} tasks · ${rooms.length} rooms`;

                let html = `
            <div class="flex border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">

                <div class="sticky left-0 z-20 flex w-40 shrink-0 items-center border-r bg-gray-50 px-4 text-xs font-semibold text-gray-500 dark:border-gray-700 dark:bg-gray-900">
                    ROOM
                </div>

                <div class="relative h-12 flex-1">
        `;

                for (let hour = 0; hour <= 24; hour++) {
                    html += `
                <div class="absolute inset-y-0 flex items-center border-l border-gray-200 pl-1 text-[10px] text-gray-500 dark:border-gray-700"
                    style="left:${hour / 24 * 100}%">
                    ${String(hour).padStart(2, '0')}:00
                </div>
            `;
                }

                html += `
                </div>
            </div>
        `;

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

                    <div class="sticky left-0 z-10 flex w-40 shrink-0 flex-col justify-center border-r border-gray-200 bg-white px-4 dark:border-gray-700 dark:bg-gray-800">

                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                            ${escapeHtml(room.name)}
                        </span>

                        <span class="text-xs text-gray-400">
                            ${roomTasks.length} tasks
                        </span>

                    </div>

                    <div class="relative flex-1 bg-white dark:bg-gray-800"
                        style="height:${rowHeight}px">
            `;

                    for (let hour = 0; hour <= 24; hour++) {
                        html += `
                    <div class="pointer-events-none absolute inset-y-0 border-l border-gray-100 dark:border-gray-700/70"
                        style="left:${hour / 24 * 100}%">
                    </div>
                `;
                    }

                    arranged.forEach(item => {

                        const task = item.task;
                        const color = colors[Number(task.id) % colors.length];

                        const visibleStart = new Date(item.start);
                        const visibleEnd = new Date(item.end);

                        const therapists = (task.terapis || []).join(', ');

                        html += `
                    <div
                        class="group absolute z-10 overflow-hidden rounded-md px-2 py-1.5 text-white shadow-sm ${color}"
                        style="
                            left:${item.left}%;
                            width:${item.width}%;
                            top:${8 + item.lane * 58}px;
                            height:52px;
                            min-width:3px;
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
                    </div>
                `;
                    });

                    html += `
                    </div>
                </div>
            `;
                });

                if (!rooms.length) {
                    html += `
                <div class="p-10 text-center text-sm text-gray-500">
                    No rooms available.
                </div>
            `;
                }

                timeline.innerHTML = html;

                renderTaskList(tasks);
            }

            function renderTaskList(tasks) {

                if (!tasks.length) {
                    taskList.innerHTML = `
                <div class="p-8 text-center text-sm text-gray-500">
                    No tasks scheduled for this date.
                </div>
            `;
                    return;
                }

                taskList.innerHTML = tasks.map(task => {

                    const rooms = (task.rooms || [])
                        .map(room => escapeHtml(room.name))
                        .join(', ');

                    const therapists = (task.terapis || [])
                        .map(name => escapeHtml(name))
                        .join(', ');

                    return `
                <div class="p-5">

                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                        ${escapeHtml(task.title)}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        ${formatTime(task.start_at)} - ${formatTime(task.end_at)}
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        Rooms: ${rooms || '-'}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Therapists: ${therapists || '-'}
                    </p>

                    ${task.keterangan ? `
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                            ${escapeHtml(task.keterangan)}
                        </p>
                    ` : ''}

                </div>
            `;
                }).join('');
            }

            let timelineRequest = 0;

            async function loadTimeline() {

                const requestId = ++timelineRequest;

                timeline.innerHTML = `
            <div class="p-10 text-center text-sm text-gray-500">
                Loading room timeline...
            </div>
        `;

                taskList.innerHTML = '';

                document.getElementById('selectedDateTitle').textContent =
                    dateFormatter.format(new Date(`${selectedDate}T12:00:00`));

                document.getElementById('selectedDateSubtitle').textContent =
                    'Loading...';

                try {

                    const response = await fetch(
                        `${timelineUrl}?date=${encodeURIComponent(selectedDate)}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    if (!response.ok) throw new Error();

                    const data = await response.json();

                    if (requestId !== timelineRequest) return;

                    renderTimeline(data);

                } catch (error) {

                    if (requestId !== timelineRequest) return;

                    timeline.innerHTML = `
                <div class="p-8 text-center text-sm text-red-500">
                    Could not load room timeline.
                </div>
            `;
                }
            }

            document.getElementById('prevMonth')
                .addEventListener('click', () => {

                    visibleMonth = new Date(
                        visibleMonth.getFullYear(),
                        visibleMonth.getMonth() - 1,
                        1
                    );

                    loadCalendar();
                });

            document.getElementById('nextMonth')
                .addEventListener('click', () => {

                    visibleMonth = new Date(
                        visibleMonth.getFullYear(),
                        visibleMonth.getMonth() + 1,
                        1
                    );

                    loadCalendar();
                });

            document.getElementById('todayButton')
                .addEventListener('click', () => {

                    const today = new Date();

                    visibleMonth = new Date(
                        today.getFullYear(),
                        today.getMonth(),
                        1
                    );

                    selectedDate = dateKey(today);

                    loadCalendar();
                    loadTimeline();
                });

            loadCalendar();
            loadTimeline();

        })();
    </script>

</x-layouts.app>