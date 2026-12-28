{{-- Inline Pilihan Layanan (Tambah / Edit Detail) --}}
<div
    x-show="showPicker"
    x-cloak
    @keydown.escape.window="closePicker()"
    @click.outside="closePicker()"
    class="mb-4 rounded-lg border border-blue-200 dark:border-blue-800 bg-white dark:bg-gray-800 shadow-lg overflow-hidden">
    <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-blue-50 dark:bg-gray-700/70 border-b border-blue-100 dark:border-gray-700">
        <span class="text-sm font-semibold text-gray-800 dark:text-gray-100"
            x-text="editingIndex !== null ? 'Pilih Layanan Pengganti' : 'Pilih Layanan untuk Ditambahkan'"></span>
        <button
            type="button"
            @click="closePicker()"
            class="text-xs text-gray-500 hover:text-gray-800 dark:text-gray-300 dark:hover:text-white">
            Tutup
        </button>
    </div>

    <div class="p-3 border-b dark:border-gray-700">
        <input
            type="text"
            x-ref="layananSearchInput"
            x-model="layananSearch"
            placeholder="Cari layanan..."
            class="w-full px-3 py-2 text-sm rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div class="max-h-64 overflow-y-auto divide-y dark:divide-gray-700">
        <template x-for="opt in filteredLayananOptions" :key="opt.id">
            <button
                type="button"
                @click="pickLayanan(opt.id)"
                :class="editingIndex !== null && String(items[editingIndex]?.layanan_id) === String(opt.id)
                    ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300'
                    : 'hover:bg-gray-50 dark:hover:bg-gray-700/60 text-gray-800 dark:text-gray-100'"
                class="w-full px-4 py-2.5 text-left flex items-center justify-between gap-4 text-sm transition-colors cursor-pointer">
                <span x-text="opt.label" class="font-medium"></span>
                <span class="text-xs font-semibold text-blue-600 dark:text-blue-400 whitespace-nowrap"
                    x-text="'Rp ' + formatNumber(opt.harga)"></span>
            </button>
        </template>

        <div x-show="filteredLayananOptions.length === 0" class="px-4 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
            Layanan tidak ditemukan.
        </div>
    </div>
</div>
