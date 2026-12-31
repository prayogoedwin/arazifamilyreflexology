<x-layouts.app>
    @php
    $formColumns = collect($columns)->filter(fn($c) => $c['inCreateForm'] ?? false);
    $hasFile = $formColumns->contains(fn($c) => in_array($c['type'], ['file', 'image']));
    $ruangOptionsList = collect($ruang_options ?? [])->map(fn ($name, $id) => [
        'id' => (string) $id,
        'name' => $name,
    ])->values();
    $terapisOptionsList = collect($terapis_options ?? [])->map(fn ($name, $id) => [
        'id' => (string) $id,
        'name' => $name,
    ])->values();
    $oldRuangs = collect(old('ruangs', []))->map(function ($row, $idx) use ($ruang_options) {
        return [
            '_key' => 'old-room-' . $idx,
            'id' => (string) ($row['id'] ?? ''),
            'name' => $ruang_options[$row['id'] ?? ''] ?? '-',
            'start_at' => $row['start_at'] ?? '',
            'end_at' => $row['end_at'] ?? '',
        ];
    })->values();
    $oldTerapis = collect(old('terapis', []))->map(function ($row, $idx) use ($terapis_options) {
        return [
            '_key' => 'old-terapis-' . $idx,
            'id' => (string) ($row['id'] ?? ''),
            'name' => $terapis_options[$row['id'] ?? ''] ?? '-',
            'start_at' => $row['start_at'] ?? '',
            'end_at' => $row['end_at'] ?? '',
        ];
    })->values();
    @endphp

    {{-- Breadcrumb --}}
    <div class="mb-6 flex items-center text-sm">
        <a href="{{ route('dashboard') }}" class="text-blue-600 dark:text-blue-400 hover:underline">{{ __('Dashboard') }}</a>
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
        <a href="{{ route($table . '.index') }}" class="text-blue-600 dark:text-blue-400 hover:underline">{{ $title }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-500 dark:text-gray-400">{{ __('Create') }}</span>
    </div>

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ __('Create') }} {{ $title }}</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $subheading ?? __('Fill in the details below') }}</p>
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
            <form action="{{ route($table . '.store') }}" method="POST" class="max-w-4xl"
                @if ($hasFile) enctype="multipart/form-data" @endif>
                @csrf

                @foreach ($formColumns as $column)
                @php
                $name = $column['name'];
                $label = __($column['label'] ?? ucfirst(str_replace('_', ' ', $name)));
                $required = $column['required'] ?? false;
                $type = $column['type'] ?? 'string';
                @endphp

                {{-- Input start_at dan end_at pada task di-hide/komen, dipindahkan ke table has many ruang dan terapis --}}
                @if (in_array($name, ['start_at', 'end_at'], true))
                    {{--
                    <div class="mb-4">
                        <x-forms.input :label="$label" :name="$name" type="datetime-local"
                            :value="old($name, now()->format('Y-m-d\TH:i'))" :required="$required" />
                    </div>
                    --}}
                    @continue
                @endif

                @switch($type)
                @case('email')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="email"
                        :value="old($name)" :required="$required" />
                </div>
                @break

                @case('password')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="password"
                        :required="$required" />
                </div>
                <div class="mb-4">
                    <x-forms.input :label="__('Confirm') . ' ' . $label" :name="$name . '_confirmation'"
                        type="password" :required="$required" />
                </div>
                @break

                @case('number')
                @case('integer')
                @case('decimal')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="number"
                        step="{{ $type === 'integer' ? '1' : '0.01' }}"
                        :value="old($name)" :required="$required" />
                </div>
                @break

                @case('date')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="date"
                        :value="now()->format('Y-m-d')" :required="$required" />
                </div>
                @break

                @case('time')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="datetime-local"
                        :value="old($name, now()->format('Y-m-d\TH:i'))" :required="$required" />
                </div>
                @break

                @case('textarea')
                <div class="mb-4">
                    <x-forms.textarea :label="$label" :name="$name"
                        :value="old($name)" :required="$required" />
                </div>
                @break

                @case('select')
                <div class="mb-4">
                    <x-forms.select :label="$label" :name="$name"
                        :options="$column['options'] ?? []"
                        :value="old($name)" :required="$required" />
                </div>
                @break

                @case('enum')
                <div class="mb-4">
                    <x-forms.enum :label="$label" :name="$name"
                        :options="$column['options'] ?? []"
                        :value="old($name)" :required="$required" />
                </div>
                @break

                @case('file')
                <div class="mb-4">
                    <x-forms.file :label="$label" :name="$name"
                        :accept="$type === 'file' ? 'file/*' : null"
                        :required="$required" />
                </div>
                @break

                @case('image')
                <div class="mb-4">
                    <x-forms.file :label="$label" :name="$name"
                        :accept="$type === 'image' ? 'image/*' : null"
                        :required="$required" />
                </div>
                @break

                @case('checkbox')
                @case('boolean')
                <div class="mb-4">
                    <x-forms.checkbox :label="$label" :name="$name"
                        :checked="old($name, false)" />
                </div>
                @break

                @case('has-many')
                <div class="mb-4">
                    <x-forms.has-many :label="$label" :name="$name" :fields="$column['fields'] ?? []" />
                </div>
                @break

                @default
                {{-- string / text --}}
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="text"
                        :value="old($name)" :required="$required" />
                </div>
                @endswitch
                @endforeach

                {{-- Table Has Many Ruang --}}
                <div
                    x-data="{
        items: @js($oldRuangs),
        defaultStartAt: @js($defaultStartAt ?? now()->format('Y-m-d\TH:i')),
        defaultEndAt: @js($defaultEndAt ?? now()->addHour()->format('Y-m-d\TH:i')),
        showPicker: false,
        search: '',
        seq: 0,

        options: @js($ruangOptionsList),

        get filteredOptions() {
            const q = this.search.trim().toLowerCase();
            if (!q) {
                return this.options;
            }
            return this.options.filter(opt => opt.name.toLowerCase().includes(q));
        },

        isSelected(id) {
            return false;
        },

        openCreate() {
            if (this.showPicker) {
                this.closePicker();
                return;
            }
            this.search = '';
            this.showPicker = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        closePicker() {
            this.showPicker = false;
            this.search = '';
        },

        pickOption(opt) {
            const last = this.items[this.items.length - 1];
            const startAt = last && last.end_at ? last.end_at : this.defaultStartAt;
            const endAt = last && last.end_at && last.end_at >= this.defaultEndAt ? last.end_at : this.defaultEndAt;
            this.items.push({
                _key: 'room-' + (++this.seq) + '-' + Date.now(),
                id: opt.id,
                name: opt.name,
                start_at: startAt,
                end_at: endAt,
            });
            this.closePicker();
        },

        remove(index) {
            if (confirm('Hapus ruang ini?')) {
                this.items.splice(index, 1);
            }
        },
    }"
                    class="mb-6">
                    {{-- Header --}}
                    <div class="flex items-center justify-between mb-3">
                        <label class="font-medium text-gray-700 dark:text-gray-300">
                            Ruang
                        </label>

                        <button
                            type="button"
                            @click.stop="openCreate()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Ruang
                        </button>
                    </div>

                    @include('tasks._simple_picker', ['pickerTitle' => 'Pilih Ruang untuk Ditambahkan', 'searchPlaceholder' => 'Cari ruang...'])

                    {{-- Table --}}
                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Ruang</th>
                                    <th class="p-3 text-left">Mulai Pada</th>
                                    <th class="p-3 text-left">Selesai Pada</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(item, index) in items" :key="item._key">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden"
                                            :name="`ruangs[${index}][id]`"
                                            :value="item.id">

                                        <td class="p-3">
                                            <span x-text="item.name" class="font-medium"></span>
                                        </td>

                                        <td class="p-3">
                                            <input type="datetime-local"
                                                :name="`ruangs[${index}][start_at]`"
                                                x-model="item.start_at"
                                                required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </td>

                                        <td class="p-3">
                                            <input type="datetime-local"
                                                :name="`ruangs[${index}][end_at]`"
                                                x-model="item.end_at"
                                                required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </td>

                                        <td class="p-3 text-center whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click="remove(index)"
                                                class="text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                </template>

                                <tr x-show="items.length === 0">
                                    <td colspan="4" class="p-5 text-center text-gray-500">
                                        Belum ada ruang.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Table Has Many Terapis --}}
                <div
                    x-data="{
        items: @js($oldTerapis),
        defaultStartAt: @js($defaultStartAt ?? now()->format('Y-m-d\TH:i')),
        defaultEndAt: @js($defaultEndAt ?? now()->addHour()->format('Y-m-d\TH:i')),
        showPicker: false,
        search: '',
        seq: 0,

        options: @js($terapisOptionsList),

        get filteredOptions() {
            const q = this.search.trim().toLowerCase();
            if (!q) {
                return this.options;
            }
            return this.options.filter(opt => opt.name.toLowerCase().includes(q));
        },

        isSelected(id) {
            return false;
        },

        openCreate() {
            if (this.showPicker) {
                this.closePicker();
                return;
            }
            this.search = '';
            this.showPicker = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        closePicker() {
            this.showPicker = false;
            this.search = '';
        },

        pickOption(opt) {
            const last = this.items[this.items.length - 1];
            const startAt = last && last.end_at ? last.end_at : this.defaultStartAt;
            const endAt = last && last.end_at && last.end_at >= this.defaultEndAt ? last.end_at : this.defaultEndAt;
            this.items.push({
                _key: 'terapis-' + (++this.seq) + '-' + Date.now(),
                id: opt.id,
                name: opt.name,
                start_at: startAt,
                end_at: endAt,
            });
            this.closePicker();
        },

        remove(index) {
            if (confirm('Hapus terapis ini?')) {
                this.items.splice(index, 1);
            }
        },
    }"
                    class="mb-6">
                    {{-- Header --}}
                    <div class="flex items-center justify-between mb-3">
                        <label class="font-medium text-gray-700 dark:text-gray-300">
                            Terapis
                        </label>

                        <button
                            type="button"
                            @click.stop="openCreate()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Terapis
                        </button>
                    </div>

                    @include('tasks._simple_picker', ['pickerTitle' => 'Pilih Terapis untuk Ditambahkan', 'searchPlaceholder' => 'Cari terapis...'])

                    {{-- Table --}}
                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Terapis</th>
                                    <th class="p-3 text-left">Mulai Pada</th>
                                    <th class="p-3 text-left">Selesai Pada</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(item, index) in items" :key="item._key">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden"
                                            :name="`terapis[${index}][id]`"
                                            :value="item.id">

                                        <td class="p-3">
                                            <span x-text="item.name" class="font-medium"></span>
                                        </td>

                                        <td class="p-3">
                                            <input type="datetime-local"
                                                :name="`terapis[${index}][start_at]`"
                                                x-model="item.start_at"
                                                required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </td>

                                        <td class="p-3">
                                            <input type="datetime-local"
                                                :name="`terapis[${index}][end_at]`"
                                                x-model="item.end_at"
                                                required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </td>

                                        <td class="p-3 text-center whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click="remove(index)"
                                                class="text-red-600 hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                </template>

                                <tr x-show="items.length === 0">
                                    <td colspan="4" class="p-5 text-center text-gray-500">
                                        Belum ada terapis.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <x-button type="primary">{{ __('Create') }}</x-button>
                    <a href="{{ route($table . '.index') }}"
                        class="text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors flex items-center justify-center cursor-pointer bg-gray-600 hover:bg-gray-700 focus:ring-gray-500 dark:bg-gray-500 dark:hover:bg-gray-600">
                        {{ __('Batal') }}
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
