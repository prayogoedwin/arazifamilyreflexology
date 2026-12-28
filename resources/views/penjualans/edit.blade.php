<x-layouts.app>
    @php
    $formColumns = collect($columns)->filter(fn($c) => $c['inCreateForm'] ?? false);
    $hasFile = $formColumns->contains(fn($c) => in_array($c['type'], ['file', 'image']));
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
            <form action="{{ route($table . '.update', $data->id) }}" method="POST" class="max-w-2xl"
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
                        :value="old($name, $current)" :required="$required" />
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
                        :value="$current" :required="$required" />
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

                @case('custom_pelanggan')
                <div class="mb-4 flex items-end gap-2">
                    <div class="flex-1 min-w-0">
                        <x-forms.tomselect
                            :label="$label"
                            :name="$name"
                            :options="$column['options'] ?? []"
                            :currentvalue="old($name,$data->{$name} ?? '')"
                            :required="$required"
                            placeholder="Cari nama atau nomor HP..." />
                    </div>

                    <a
                        href="{{ route('pelanggans.create') }}"
                        class="shrink-0 px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        + {{ __('Tambah Pelanggan') }}
                    </a>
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

                {{-- Pembelian Detail --}}
                <div
                    x-data="{
        items: @js(
            $data->details->map(fn ($detail) => [
                'id' => $detail->id,
                'pilih_layanan' =>  $detail->layanan_id,
                'name' => $detail->layanan->name,
                'harga' => $detail->layanan->harga,
                'layanan_id' => $detail->layanan_id,
                
                'total_harga' => $detail->layanan->harga,
            ])->values(),
        ),
        showPicker: false,
        editingIndex: null,
        layananSearch: '',

        layananData: @js($layanan_data ?? []),
        layananOptions: @js(collect($layanan_options ?? [])->map(fn ($label, $id) => [
            'id' => (string) $id,
            'label' => $label,
            'harga' => $layanan_data[$id]['harga'] ?? 0,
        ])->values()->all()),

        get filteredLayananOptions() {
            const q = this.layananSearch.trim().toLowerCase();
            if (!q) {
                return this.layananOptions;
            }
            return this.layananOptions.filter(opt => opt.label.toLowerCase().includes(q));
        },

        openCreate() {
            if (this.showPicker && this.editingIndex === null) {
                this.closePicker();
                return;
            }
            this.editingIndex = null;
            this.layananSearch = '';
            this.showPicker = true;
            this.$nextTick(() => this.$refs.layananSearchInput?.focus());
        },

        openEdit(index) {
            this.editingIndex = index;
            this.layananSearch = '';
            this.showPicker = true;
            this.$nextTick(() => this.$refs.layananSearchInput?.focus());
        },

        closePicker() {
            this.showPicker = false;
            this.editingIndex = null;
            this.layananSearch = '';
        },

        pickLayanan(layananId) {
            const id = String(layananId);
            const data = this.layananData[id];
            if (!data) {
                return;
            }

            const harga = Number(data.harga) || 0;
            const existingId = this.editingIndex !== null ? (this.items[this.editingIndex]?.id ?? null) : null;
            const item = {
                ...(existingId !== null ? { id: existingId } : {}),
                pilih_layanan: id,
                layanan_id: id,
                name: data.name,
                harga: harga,
                total_harga: harga,
            };

            if (this.editingIndex !== null) {
                this.items.splice(this.editingIndex, 1, item);
            } else {
                this.items.push(item);
            }

            this.closePicker();
        },

        remove(index) {
            if (confirm('Hapus detail pembelian ini?')) {
                this.items.splice(index, 1);
            }
        },

        formatNumber(value) {
            return new Intl.NumberFormat('id-ID').format(value || 0);
        },

        get grandTotal() {
            return this.items.reduce(
                (total, item) => total + Number(item.total_harga || 0),
                0
            );
        }
    }"
                    class="mb-6">
                    {{-- Header --}}
                    <div class="flex items-center justify-between mb-3">
                        <label class="font-medium text-gray-700 dark:text-gray-300">
                            Pembelian Detail
                        </label>

                        <button
                            type="button"
                            @click.stop="openCreate()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Detail
                        </button>
                    </div>

                    @include('penjualans._layanan_picker')

                    {{-- Table --}}
                    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="p-3 text-left">Layanan</th>
                                    <th class="p-3 text-left">Harga</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="border-t dark:border-gray-700">
                                        <input type="hidden"
                                            :name="`details[${index}][layanan_id]`"
                                            :value="item.layanan_id">


                                        <td class="p-3">
                                            <span x-text="item.name"></span>

                                        </td>

                                        <td class="p-3">
                                            <span x-text="item.harga"></span>

                                        </td>



                                        <td class="p-3 text-center whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click.stop="openEdit(index)"
                                                class="text-blue-600 mr-2">
                                                Edit
                                            </button>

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
                                        Belum ada detail pembelian.
                                    </td>
                                </tr>
                            </tbody>

                            {{-- Grand Total --}}
                            <tfoot class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Subtotal
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        <span x-text="formatNumber(grandTotal)"></span>
                                    </td>
                                    <td></td>
                                </tr>
                                @if((float) $data->diskon_nominal > 0)
                                <tr>
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Diskon {{ $data->labelDiskon() }}
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        - Rp {{ number_format($data->diskon_nominal, 0, ',', '.') }}
                                    </td>
                                    <td></td>
                                </tr>
                                @endif
                                @if((int) $data->poin_digunakan > 0)
                                <tr>
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Poin digunakan
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        {{ (int) $data->poin_digunakan }}
                                    </td>
                                    <td></td>
                                </tr>
                                @endif
                                <tr>
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Total
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        @if($data->diskon_tipe === 'persen')
                                        <span x-text="formatNumber(Math.max(grandTotal - Math.min(Math.round(grandTotal * {{ (float) $data->diskon_nilai }} / 100), grandTotal), 0))"></span>
                                        @elseif($data->diskon_tipe === 'nominal')
                                        <span x-text="formatNumber(Math.max(grandTotal - Math.min({{ (float) $data->diskon_nilai }}, grandTotal), 0))"></span>
                                        @else
                                        <span x-text="formatNumber(grandTotal)"></span>
                                        @endif
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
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