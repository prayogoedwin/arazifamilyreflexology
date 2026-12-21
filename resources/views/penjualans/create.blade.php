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
            <form action="{{ route($table . '.store') }}" method="POST" class="max-w-2xl"
                @if ($hasFile) enctype="multipart/form-data" @endif>
                @csrf





                @foreach ($formColumns as $column)
                @php
                $name = $column['name'];
                $label = __($column['label'] ?? ucfirst(str_replace('_', ' ', $name)));
                $required = $column['required'] ?? false;
                $type = $column['type'] ?? 'string';

                @endphp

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
                        :value="old($name, now()->format('Y-m-d'))" :required="$required" />
                </div>
                @break


                @case('time')
                <div class="mb-4">
                    <x-forms.input :label="$label" :name="$name" type="datetime-local"
                        :value="old($name, now()->format('H:i'))" :required="$required" />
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

                @case('tomselect')
                <div class="mb-4">
                    <x-forms.tomselect :label="$label" :name="$name"
                        :options="$column['options'] ?? []"
                        :currentvalue="old($name)" :required="$required" />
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


                @case('custom_pelanggan')
                <div class="mb-4 flex items-end gap-2">
                    <div class="flex-1 min-w-0">
                        <x-forms.tomselect
                            :label="$label"
                            :name="$name"
                            :options="$column['options'] ?? []"
                            :currentvalue="old($name)"
                            :required="$required" />
                    </div>

                    <a
                        href="{{ route('pelanggans.create') }}"
                        class="shrink-0 px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
                        >
                        + {{ __('Tambah Pelanggan') }}
                    </a>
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

                {{-- Pembelian Detail --}}
                <div
                    x-data="{
        items: [],
        modal: false,
        editingIndex: null,

        layananData: @js($layanan_data ?? []),

        form: {
            pilih_layanan: '',
        },

        resetForm() {
            this.form = {
                pilih_layanan: '',
                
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

        selectLayanan() {
            const data = this.layananData[this.form.pilih_layanan];

            if (!data) {
                this.form.name = '';
                this.form.keterangan = '';
                this.form.jumlah = 0;
                this.form.harga = 0;
                this.form.total_harga = 0;
                return;
            }

            this.form.name = data.name;
            this.form.keterangan = data.keterangan;
            this.form.harga = data.harga;
            this.form.layanan_id = this.form.pilih_layanan;

            this.calculateTotal();
        },

        calculateTotal() {
            const harga = Number(this.form.harga) || 0;

            this.form.total_harga = harga;
        },

        save() {
            if (!this.form.pilih_layanan) {
                alert('Silakan pilih  Layanan.');
                return;
            }

            const item = { ...this.form };

            console.log(item);

            if (this.editingIndex !== null) {
                this.items.splice(this.editingIndex, 1, item);
            } else {
                this.items.push(item);
            }

            this.modal = false;
        },

        remove(index) {
            if (confirm('Hapus detail pembelian ini?')) {
                this.items.splice(index, 1);
            }
        },

        formatNumber(value) {
            return new Intl.NumberFormat('id-ID').format(value || 0);
        },

        diskonId: @js((string) old('diskon_id', '')),
        diskons: @js(($diskons ?? collect())->mapWithKeys(fn ($diskon) => [(string) $diskon->id => ['tipe' => $diskon->tipe, 'nilai' => (float) $diskon->nilai]])->all()),

        get grandTotal() {
            return this.items.reduce(
                (total, item) => total + Number(item.total_harga || 0),
                0
            );
        },

        get potongan() {
            const diskon = this.diskons[this.diskonId];
            if (!diskon || this.grandTotal <= 0) {
                return 0;
            }

            const potongan = diskon.tipe === 'persen'
                ? Math.round(this.grandTotal * (diskon.nilai / 100))
                : diskon.nilai;

            return Math.min(Math.max(potongan, 0), this.grandTotal);
        },

        get totalSetelahDiskon() {
            return Math.max(this.grandTotal - this.potongan, 0);
        },

        poinMap: @js($poinPelanggan ?? []),
        nilaiPoin: @js((int) ($nilaiPoin ?? 1000)),
        pelangganId: @js((string) old('pelanggan_id', '')),
        poinDimiliki: 0,
        poinDigunakan: @js((int) old('poin_digunakan', 0)),

        init() {
            this.syncPelanggan();
            const el = document.getElementById('pelanggan_id');
            if (!el) {
                return;
            }

            el.addEventListener('change', () => this.syncPelanggan());
            setTimeout(() => this.syncPelanggan(), 0);
            this.$watch('maxPoin', () => this.clampPoin());
        },

        syncPelanggan() {
            const el = document.getElementById('pelanggan_id');
            this.pelangganId = el ? String(el.value || '') : '';
            this.poinDimiliki = Number(this.poinMap[this.pelangganId] || 0);
            this.clampPoin();
        },

        get maxPoin() {
            if (!this.pelangganId || this.nilaiPoin <= 0) {
                return 0;
            }

            const byBill = Math.floor(this.totalSetelahDiskon / this.nilaiPoin);

            return Math.max(Math.min(this.poinDimiliki, byBill), 0);
        },

        clampPoin() {
            let used = Number(this.poinDigunakan) || 0;
            if (used < 0) {
                used = 0;
            }
            if (used > this.maxPoin) {
                used = this.maxPoin;
            }
            this.poinDigunakan = used;
        },

        get potonganPoin() {
            return (Number(this.poinDigunakan) || 0) * this.nilaiPoin;
        },

        get totalAkhir() {
            return Math.max(this.totalSetelahDiskon - this.potonganPoin, 0);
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
                            @click="openCreate()"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
                            + Tambah Detail
                        </button>
                    </div>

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
                                                @click="openEdit(index)"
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
                                <tr x-show="potongan > 0">
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Diskon
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        - <span x-text="formatNumber(potongan)"></span>
                                    </td>
                                    <td></td>
                                </tr>
                                <tr x-show="potonganPoin > 0">
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Poin
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        - <span x-text="formatNumber(potonganPoin)"></span>
                                    </td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="p-3 text-right font-semibold">
                                        Total
                                    </td>
                                    <td class="p-3 font-bold text-blue-600">
                                        <span x-text="formatNumber(totalAkhir)"></span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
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
                                x-text="editingIndex !== null ? 'Edit Detail Pembelian' : 'Tambah Detail Pembelian'"></h3>

                            {{-- Pilih Layanan --}}
                            <div class="mb-4">
                                <label class="block text-sm mb-1 text-gray-700 dark:text-gray-300">
                                    Pilih Layanan
                                </label>

                                <select
                                    x-model="form.pilih_layanan"
                                    @change="selectLayanan()"
                                    class="w-full px-4 py-2 rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="">Pilih Layanan</option>

                                    @foreach ($layanan_options as $key => $value)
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

                    <div class="mb-4">
                        <x-forms.select label="Diskon" name="diskon_id"
                            :options="['' => 'Tanpa diskon'] + ($diskons ?? collect())->mapWithKeys(fn ($diskon) => [$diskon->id => $diskon->name.' - '.$diskon->labelNilai()])->all()"
                            :currentvalue="old('diskon_id')"
                            x-model="diskonId" />
                        <p class="mt-1 text-sm text-gray-500">Hanya diskon aktif yang bisa dipilih.</p>
                    </div>

                    <div class="mb-4" x-show="pelangganId">
                        <label for="poin_digunakan" class="block ml-1 text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Poin digunakan
                        </label>
                        <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">
                            Poin dimiliki: <span class="font-semibold" x-text="poinDimiliki"></span>.
                            Maksimal bisa dipakai: <span class="font-semibold" x-text="maxPoin"></span>.
                            1 poin = Rp <span x-text="formatNumber(nilaiPoin)"></span>.
                        </p>
                        <input
                            id="poin_digunakan"
                            name="poin_digunakan"
                            type="number"
                            min="0"
                            step="1"
                            :max="maxPoin"
                            x-model.number="poinDigunakan"
                            @input="clampPoin()"
                            class="w-full px-4 py-1.5 rounded-lg text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        @error('poin_digunakan')
                        <span class="text-red-500 text-sm">{{ $message }}</span>
                        @enderror
                    </div>
                    <input type="hidden" name="poin_digunakan" value="0" x-bind:disabled="!!pelangganId">
                </div>

                <!-- pembayaran pertama bisa langsung lunas atau sebagian dulu -->
                 <div class="mb-4">
                    <x-forms.input :label="'Pembayaran Pertama'" :name="'pembayaran_pertama'" type="number"
                        
                        :value="old('pembayaran_pertama')" :required="false" />

                    <div class="mt-3">
                        <x-forms.select :label="'Metode Pembayaran'" :name="'metode_pembayaran'"
                            :options="['' => 'Pilih metode'] + \App\Models\Penjualan\PenjualanPembayaran::METODE"
                            :currentvalue="old('metode_pembayaran')" />
                    </div>

                    <p class="text-sm text-gray-500">Bisa Langsung Lunas atau DP dulu</p>
                    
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