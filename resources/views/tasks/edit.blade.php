<x-layouts.app>
    @php
    $formColumns = collect($columns)->filter(fn($c) => $c['inEditForm'] ?? false);
    $hasFile = $formColumns->contains(fn($c) => in_array($c['type'], ['file', 'image']));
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
        <span class="text-gray-500 dark:text-gray-400">{{ __('Edit') }}</span>
    </div>

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ __('Edit') }} {{ $title }}</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">{{ __('Update') }} {{ $title }} {{ __('details') }}</p>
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
            <form action="{{ route($table . '.update', $data) }}" method="POST" class="max-w-2xl"
                @if ($hasFile) enctype="multipart/form-data" @endif>
                @csrf
                @method('PUT')

                @foreach ($formColumns as $column)
                @php
                $name = $column['name'];
                $label = __($column['label'] ?? ucfirst(str_replace('_', ' ', $name)));
                $required = $column['required'] ?? false;
                $type = $column['type'] ?? 'string';
                $current = old($name, $data->{$name} ?? null);
                @endphp

                @switch($type)
                @case('email')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="email"
                        :value="$current" :required="$required" />
                </div>
                @break

                @case('password')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="password" />
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Leave blank to keep current password') }}
                    </p>
                </div>
                <div class="mb-4">
                    <x-forms.input :label="__('Confirm') . ' ' . $label" :name="$name . '_confirmation'"
                        type="password" />
                </div>
                @break

                @case('number')
                @case('integer')
                @case('decimal')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="number"
                        step="{{ $type === 'integer' ? '1' : '0.01' }}"
                        :value="$current" :required="$required" />
                </div>
                @break

                @case('date')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="date"
                        :value="$current instanceof \Carbon\CarbonInterface ? $current->format('Y-m-d') : $current"
                        :required="$required" />
                </div>
                @break

                @case('time')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="datetime-local"
                        :value="$current instanceof \Carbon\CarbonInterface ? $current->format('Y-m-d\TH:i') : ($current ? \Carbon\Carbon::parse($current)->format('Y-m-d\TH:i') : null)"
                        :required="$required" />
                </div>
                @break

                @case('textarea')
                <div class="mb-4">
                    <x-forms.textarea :label="$label" :name="$name"
                        :value="$current" :required="$required" />
                </div>
                @break

                @case('select')
                <div class="mb-4">
                    <x-forms.select :label="$label" :name="$name"
                        :options="$column['options'] ?? []"
                        :currentvalue="$current" :required="$required" />
                </div>
                @break

                @case('enum')
                <div class="mb-4">
                    <x-forms.enum :label="$label" :name="$name"
                        :options="$column['options'] ?? []"
                        :currentvalue="$current" :required="$required" />
                </div>
                @break

                @case('file')
                @case('image')
                <div class="mb-4">
                    <x-forms.file :label="$label" :name="$name"
                        :accept="$type === 'image' ? 'image/*' : null"
                        :required="false" />
                    @if (!empty($data->{$name}))
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Current file') }}:
                        <a href="{{ asset('storage/' . $data->{$name}) }}" target="_blank"
                            class="text-blue-600 dark:text-blue-400 hover:underline">{{ basename($data->{$name}) }}</a>
                    </p>
                    @endif
                </div>
                @break

                @case('checkbox')
                @case('boolean')
                <div class="mb-4">
                    <x-forms.checkbox :label="$label" :name="$name"
                        :checked="(bool) $current" />
                </div>
                @break

                @default
                {{-- string / text --}}
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="text"
                        :value="$current" :required="$required" />
                </div>
                @endswitch
                @endforeach

                <div
                    x-data="taskAssignment({
                        availabilityUrl: @js(route('tasks.availability', $data)),
                        rooms: @js($availability['rooms']),
                        therapists: @js($availability['therapists']),
                        selectedRooms: @js($data->ruangs->map(fn ($ruang) => ['id' => $ruang->id, 'name' => $ruang->name])->values()),
                        selectedTherapists: @js($data->terapis->map(fn ($terapis) => ['id' => $terapis->id, 'name' => $terapis->name])->values()),
                    })"
                    class="space-y-6">
                <div class="mb-2">
                    {{-- Header --}}
                    <div class="flex items-center justify-between mb-3">
                        <label class="font-medium text-gray-700 dark:text-gray-300">
                            Ruang
                        </label>

                        <button
                            type="button"
                            @click.stop="toggleRoomPicker()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Ruang
                        </button>
                    </div>

                    {{-- Inline Ruang Picker --}}
                    <div
                        x-show="showRoomPicker"
                        x-cloak
                        @keydown.escape.window="closeRoomPicker()"
                        @click.outside="closeRoomPicker()"
                        class="mb-4 rounded-lg border border-blue-200 dark:border-blue-800 bg-white dark:bg-gray-800 shadow-lg overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-blue-50 dark:bg-gray-700/70 border-b border-blue-100 dark:border-gray-700">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Pilih Ruang untuk Ditambahkan</span>
                            <button type="button" @click="closeRoomPicker()" class="text-xs text-gray-500 hover:text-gray-800 dark:text-gray-300 dark:hover:text-white">Tutup</button>
                        </div>
                        <div class="p-3 border-b dark:border-gray-700">
                            <input
                                type="text"
                                x-ref="roomSearchInput"
                                x-model="roomSearch"
                                placeholder="Cari ruang..."
                                class="w-full px-3 py-2 text-sm rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="max-h-64 overflow-y-auto divide-y dark:divide-gray-700">
                            <template x-for="room in filteredRooms" :key="room.id">
                                <button
                                    type="button"
                                    @click="pickRoom(room)"
                                    :disabled="room.busy || isRoomSelected(room.id)"
                                    :class="(room.busy || isRoomSelected(room.id))
                                        ? 'opacity-50 cursor-not-allowed bg-gray-50 dark:bg-gray-800 text-gray-400'
                                        : 'hover:bg-gray-50 dark:hover:bg-gray-700/60 text-gray-800 dark:text-gray-100 cursor-pointer'"
                                    class="w-full px-4 py-2.5 text-left flex items-center justify-between gap-4 text-sm transition-colors">
                                    <span x-text="roomLabel(room)" class="font-medium"></span>
                                    <span x-show="isRoomSelected(room.id)" class="text-xs text-gray-400">Sudah dipilih</span>
                                </button>
                            </template>
                            <div x-show="filteredRooms.length === 0" class="px-4 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                Ruang tidak ditemukan.
                            </div>
                        </div>
                        <p class="px-4 py-2 text-xs text-gray-500 border-t dark:border-gray-700">Ruang yang terpakai pada jam task ini tidak bisa dipilih.</p>
                    </div>

                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Ruang</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in selectedRooms" :key="'room-' + item.id">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden" :name="`ruangs[${index}][id]`" :value="item.id">
                                        <td class="p-3">
                                            <span x-text="item.name"></span>
                                            <span x-show="isRoomBusy(item.id)" class="ml-2 text-xs text-red-600">Bentrok di jam ini</span>
                                        </td>
                                        <td class="p-3 text-center whitespace-nowrap">
                                            <button type="button" @click="removeRoom(index)" class="text-red-600">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="selectedRooms.length === 0">
                                    <td colspan="2" class="p-5 text-center text-gray-500">Belum ada ruang.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3 gap-3">
                        <label class="font-medium text-gray-700 dark:text-gray-300">Terapis</label>
                        <div class="flex items-center gap-2">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="checkbox" name="rotasikan" value="1" x-model="rotate" @change="applyRotation()" class="rounded border-gray-300">
                                Rotasikan
                            </label>
                            <button
                                type="button"
                                @click.stop="toggleTherapistPicker()"
                                class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm"
                                :disabled="rotate">
                                + Tambah Terapis
                            </button>
                        </div>
                    </div>
                    <p class="mb-3 text-xs text-gray-500">Pilih manual, atau centang Rotasikan agar sistem memilih terapis secara rata di cabang ini pada hari tersebut. Terapis yang sudah bertugas di jam yang sama akan dinonaktifkan.</p>

                    {{-- Inline Terapis Picker --}}
                    <div
                        x-show="showTherapistPicker"
                        x-cloak
                        @keydown.escape.window="closeTherapistPicker()"
                        @click.outside="closeTherapistPicker()"
                        class="mb-4 rounded-lg border border-blue-200 dark:border-blue-800 bg-white dark:bg-gray-800 shadow-lg overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-blue-50 dark:bg-gray-700/70 border-b border-blue-100 dark:border-gray-700">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Pilih Terapis untuk Ditambahkan</span>
                            <button type="button" @click="closeTherapistPicker()" class="text-xs text-gray-500 hover:text-gray-800 dark:text-gray-300 dark:hover:text-white">Tutup</button>
                        </div>
                        <div class="p-3 border-b dark:border-gray-700">
                            <input
                                type="text"
                                x-ref="therapistSearchInput"
                                x-model="therapistSearch"
                                placeholder="Cari terapis..."
                                class="w-full px-3 py-2 text-sm rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="max-h-64 overflow-y-auto divide-y dark:divide-gray-700">
                            <template x-for="therapist in filteredTherapists" :key="therapist.id">
                                <button
                                    type="button"
                                    @click="pickTherapist(therapist)"
                                    :disabled="!isTherapistAvailable(therapist) || isTherapistSelected(therapist.id)"
                                    :class="(!isTherapistAvailable(therapist) || isTherapistSelected(therapist.id))
                                        ? 'opacity-50 cursor-not-allowed bg-gray-50 dark:bg-gray-800 text-gray-400'
                                        : 'hover:bg-gray-50 dark:hover:bg-gray-700/60 text-gray-800 dark:text-gray-100 cursor-pointer'"
                                    class="w-full px-4 py-2.5 text-left flex items-center justify-between gap-4 text-sm transition-colors">
                                    <span x-text="therapistLabel(therapist)" class="font-medium"></span>
                                    <span x-show="isTherapistSelected(therapist.id)" class="text-xs text-gray-400">Sudah dipilih</span>
                                </button>
                            </template>
                            <div x-show="filteredTherapists.length === 0" class="px-4 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                Terapis tidak ditemukan.
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Terapis</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in selectedTherapists" :key="'therapist-' + item.id">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden" :name="`terapis[${index}][id]`" :value="item.id">
                                        <td class="p-3">
                                            <span x-text="item.name"></span>
                                            <span x-show="isTherapistUnavailable(item.id)" class="ml-2 text-xs text-red-600" x-text="therapistStatus(item.id)"></span>
                                        </td>
                                        <td class="p-3 text-center whitespace-nowrap">
                                            <button type="button" @click="removeTherapist(index)" class="text-red-600" :disabled="rotate">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="selectedTherapists.length === 0">
                                    <td colspan="2" class="p-5 text-center text-gray-500">Belum ada terapis.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p x-show="rotateMessage" class="mt-2 text-sm text-amber-600" x-text="rotateMessage"></p>
                </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <x-button type="primary">{{ __('Update') }}</x-button>
                    <a href="{{ route($table . '.index') }}"
                        class="text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors flex items-center justify-center cursor-pointer bg-gray-600 hover:bg-gray-700 focus:ring-gray-500 dark:bg-gray-500 dark:hover:bg-gray-600">
                        {{ __('Batal') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('taskAssignment', (config) => ({
                availabilityUrl: config.availabilityUrl,
                rooms: config.rooms || [],
                therapists: config.therapists || [],
                selectedRooms: config.selectedRooms || [],
                selectedTherapists: config.selectedTherapists || [],
                showRoomPicker: false,
                showTherapistPicker: false,
                roomSearch: '',
                therapistSearch: '',
                rotate: false,
                rotateMessage: '',
                rotatedTherapists: [],

                init() {
                    this.bindTimeInputs();
                    this.refreshAvailability();
                },

                bindTimeInputs() {
                    ['start_at', 'end_at'].forEach((id) => {
                        const input = document.getElementById(id);
                        if (input) {
                            input.addEventListener('change', () => this.refreshAvailability());
                        }
                    });
                },

                async refreshAvailability() {
                    const startAt = document.getElementById('start_at')?.value;
                    const endAt = document.getElementById('end_at')?.value;
                    if (!startAt || !endAt) {
                        return;
                    }

                    const params = new URLSearchParams({
                        start_at: startAt,
                        end_at: endAt,
                        room_count: String(this.selectedRooms.length),
                    });

                    const response = await fetch(`${this.availabilityUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!response.ok) {
                        return;
                    }

                    const data = await response.json();
                    this.rooms = data.rooms || [];
                    this.therapists = data.therapists || [];
                    this.rotatedTherapists = data.rotated || [];

                    if (this.rotate) {
                        this.applyRotation();
                    }
                },

                roomLabel(room) {
                    return room.busy ? `${room.name} — terpakai` : room.name;
                },

                isTherapistAvailable(therapist) {
                    return String(therapist?.status || '').toLowerCase() === 'ready';
                },

                therapistLabel(therapist) {
                    const count = therapist.daily_count ?? 0;
                    if (!this.isTherapistAvailable(therapist)) {
                        return `${therapist.name} — ${therapist.status || 'Not Ready'}`;
                    }
                    return `${therapist.name} (${count} tugas hari ini)`;
                },

                isRoomBusy(id) {
                    return this.rooms.some((room) => Number(room.id) === Number(id) && room.busy);
                },

                isTherapistUnavailable(id) {
                    const therapist = this.therapists.find((item) => Number(item.id) === Number(id));
                    return therapist ? !this.isTherapistAvailable(therapist) : false;
                },

                therapistStatus(id) {
                    const therapist = this.therapists.find((item) => Number(item.id) === Number(id));
                    return therapist?.status || 'Not Ready';
                },

                get filteredRooms() {
                    const q = this.roomSearch.trim().toLowerCase();
                    if (!q) {
                        return this.rooms;
                    }
                    return this.rooms.filter((room) => String(room.name || '').toLowerCase().includes(q));
                },

                get filteredTherapists() {
                    const q = this.therapistSearch.trim().toLowerCase();
                    if (!q) {
                        return this.therapists;
                    }
                    return this.therapists.filter((therapist) => String(therapist.name || '').toLowerCase().includes(q));
                },

                isRoomSelected(id) {
                    return this.selectedRooms.some((item) => Number(item.id) === Number(id));
                },

                isTherapistSelected(id) {
                    return this.selectedTherapists.some((item) => Number(item.id) === Number(id));
                },

                toggleRoomPicker() {
                    if (this.showRoomPicker) {
                        this.closeRoomPicker();
                        return;
                    }
                    this.roomSearch = '';
                    this.showRoomPicker = true;
                    this.$nextTick(() => this.$refs.roomSearchInput?.focus());
                },

                closeRoomPicker() {
                    this.showRoomPicker = false;
                    this.roomSearch = '';
                },

                pickRoom(room) {
                    if (!room || room.busy || this.isRoomSelected(room.id)) {
                        return;
                    }
                    this.selectedRooms.push({ id: room.id, name: room.name });
                    this.closeRoomPicker();
                    this.refreshAvailability();
                },

                removeRoom(index) {
                    if (confirm('Hapus ruang ini?')) {
                        this.selectedRooms.splice(index, 1);
                        this.refreshAvailability();
                    }
                },

                toggleTherapistPicker() {
                    if (this.rotate) {
                        return;
                    }
                    if (this.showTherapistPicker) {
                        this.closeTherapistPicker();
                        return;
                    }
                    this.therapistSearch = '';
                    this.showTherapistPicker = true;
                    this.$nextTick(() => this.$refs.therapistSearchInput?.focus());
                },

                closeTherapistPicker() {
                    this.showTherapistPicker = false;
                    this.therapistSearch = '';
                },

                pickTherapist(therapist) {
                    if (!therapist || !this.isTherapistAvailable(therapist) || this.isTherapistSelected(therapist.id)) {
                        return;
                    }
                    this.selectedTherapists.push({ id: therapist.id, name: therapist.name });
                    this.closeTherapistPicker();
                },

                removeTherapist(index) {
                    if (this.rotate) {
                        return;
                    }
                    if (confirm('Hapus terapis ini?')) {
                        this.selectedTherapists.splice(index, 1);
                    }
                },

                applyRotation() {
                    this.rotateMessage = '';
                    if (!this.rotate) {
                        return;
                    }

                    if (!this.rotatedTherapists.length) {
                        this.selectedTherapists = [];
                        this.rotateMessage = 'Tidak ada terapis tersedia untuk rotasi pada jam ini.';
                        return;
                    }

                    this.selectedTherapists = this.rotatedTherapists.map((item) => ({
                        id: item.id,
                        name: item.name,
                    }));
                },
            }));
        });
    </script>
</x-layouts.app>
