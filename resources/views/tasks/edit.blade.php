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
                        :value="$current" :required="$required" />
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
                    x-data="{
        items: @js($data->ruangs->map(function($ruang) {
            return [
                'id' => $ruang->id,
                'name' => $ruang->name,
            ];
        }) ?? []),
        modal: false,
        editingIndex: null,

        RuangData: @js($ruang_options ?? []),

        form: {
            id: '',
        },

        resetForm() {
            this.form = {
                id: '',
                name: '',
            };
        },

        openCreate() {
            this.editingIndex = null;
            this.resetForm();
            this.modal = true;
        },

        openEdit(index) {
            this.editingIndex = index;
            this.form = { ...this.items[index] };
            this.modal = true;
        },

        selectRuang() {
                const data = this.RuangData[this.form.id];

                if (!data) {
                    this.form.name = '';
                    return;
                }

                this.form.name = data;
            },

        save() {
            if (!this.form.id) {
                alert('Silakan pilih Ruang.');
                return;
            }

            const item = { ...this.form };

            if (this.editingIndex !== null) {
                this.items.splice(this.editingIndex, 1, item);
            } else {
                this.items.push(item);
            }

            this.modal = false;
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
                            @click="openCreate()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Ruang
                        </button>
                    </div>

                    {{-- Table --}}
                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Ruang</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden"
                                            :name="`ruangs[${index}][id]`"
                                            :value="item.id">


                                        <td class="p-3">
                                            <span x-text="item.name"></span>

                                        </td>





                                        <td class="p-3 text-center whitespace-nowrap">


                                            <button
                                                type="button"
                                                @click="remove(index)"
                                                class="text-red-600">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                </template>

                                <tr x-show="items.length === 0">
                                    <td colspan="3" class="p-5 text-center text-gray-500">
                                        Belum ada ruang.
                                    </td>
                                </tr>
                            </tbody>


                        </table>
                    </div>

                    {{-- Modal --}}
                    <div
                        x-show="modal"
                        x-cloak
                        @keydown.escape.window="modal = false"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                        <div
                            @click.outside="modal = false"
                            class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg p-6">
                            <h3
                                class="text-lg font-semibold mb-5 text-gray-800 dark:text-gray-100"
                                x-text="editingIndex !== null ? 'Edit Ruang' : 'Tambah Ruang'"></h3>

                            {{-- Pilih Kasir --}}
                            <div class="mb-4">
                                <label class="block text-sm mb-1 text-gray-700 dark:text-gray-300">
                                    Pilih Ruang
                                </label>

                                <select
                                    x-model="form.id"
                                    @change="selectRuang()"
                                    class="w-full px-4 py-2 rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="">Pilih Ruang</option>

                                    @foreach ($ruang_options as $key => $value)
                                    <option value="{{ $key }}">
                                        {{ $value }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>




                            {{-- Modal Actions --}}
                            <div class="flex justify-end gap-3 mt-6">
                                <button
                                    type="button"
                                    @click="modal = false"
                                    class="px-4 py-2 bg-gray-200 dark:bg-gray-600 rounded-lg">
                                    Batal
                                </button>

                                <button
                                    type="button"
                                    @click="save()"
                                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                                    Simpan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    x-data="{
        items: @js($data->terapis->map(function($ruang) {
            return [
                'id' => $ruang->id,
                'name' => $ruang->name,
            ];
        }) ?? []),
        modal: false,
        editingIndex: null,

        data: @js($terapis_options ?? []),

        form: {
            id: '',
        },

        resetForm() {
            this.form = {
                id: '',
                name: '',
            };
        },

        openCreate() {
            this.editingIndex = null;
            this.resetForm();
            this.modal = true;
        },

        openEdit(index) {
            this.editingIndex = index;
            this.form = { ...this.items[index] };
            this.modal = true;
        },

        selectTerapis() {
                const data = this.data[this.form.id];

                if (!data) {
                    this.form.name = '';
                    return;
                }

                this.form.name = data;
            },

        save() {
            if (!this.form.id) {
                alert('Silakan pilih Terapis.');
                return;
            }

            const item = { ...this.form };

            if (this.editingIndex !== null) {
                this.items.splice(this.editingIndex, 1, item);
            } else {
                this.items.push(item);
            }

            this.modal = false;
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
                            @click="openCreate()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Terapis
                        </button>
                    </div>

                    {{-- Table --}}
                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Terapis</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden"
                                            :name="`terapis[${index}][id]`"
                                            :value="item.id">


                                        <td class="p-3">
                                            <span x-text="item.name"></span>

                                        </td>





                                        <td class="p-3 text-center whitespace-nowrap">


                                            <button
                                                type="button"
                                                @click="remove(index)"
                                                class="text-red-600">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                </template>

                                <tr x-show="items.length === 0">
                                    <td colspan="3" class="p-5 text-center text-gray-500">
                                        Belum ada terapis.
                                    </td>
                                </tr>
                            </tbody>


                        </table>
                    </div>

                    {{-- Modal --}}
                    <div
                        x-show="modal"
                        x-cloak
                        @keydown.escape.window="modal = false"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                        <div
                            @click.outside="modal = false"
                            class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg p-6">
                            <h3
                                class="text-lg font-semibold mb-5 text-gray-800 dark:text-gray-100"
                                x-text="editingIndex !== null ? 'Edit Terapis' : 'Tambah Terapis'"></h3>

                            {{-- Pilih Kasir --}}
                            <div class="mb-4">
                                <label class="block text-sm mb-1 text-gray-700 dark:text-gray-300">
                                    Pilih Terapis
                                </label>

                                <select
                                    x-model="form.id"
                                    @change="selectTerapis()"
                                    class="w-full px-4 py-2 rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="">Pilih Terapis</option>

                                    @foreach ($terapis_options as $key => $value)
                                    <option value="{{ $key }}">
                                        {{ $value }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>




                            {{-- Modal Actions --}}
                            <div class="flex justify-end gap-3 mt-6">
                                <button
                                    type="button"
                                    @click="modal = false"
                                    class="px-4 py-2 bg-gray-200 dark:bg-gray-600 rounded-lg">
                                    Batal
                                </button>

                                <button
                                    type="button"
                                    @click="save()"
                                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                                    Simpan
                                </button>
                            </div>
                        </div>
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
</x-layouts.app>