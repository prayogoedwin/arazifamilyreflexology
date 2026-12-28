{{-- Inline Pilihan --}}
<div
    x-show="showPicker"
    x-cloak
    @keydown.escape.window="closePicker()"
    @click.outside="closePicker()"
    class="mb-4 rounded-lg border border-blue-200 dark:border-blue-800 bg-white dark:bg-gray-800 shadow-lg overflow-hidden">
    <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-blue-50 dark:bg-gray-700/70 border-b border-blue-100 dark:border-gray-700">
        <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $pickerTitle }}</span>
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
            x-ref="searchInput"
            x-model="search"
            placeholder="{{ $searchPlaceholder }}"
            class="w-full px-3 py-2 text-sm rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div class="max-h-64 overflow-y-auto divide-y dark:divide-gray-700">
        <template x-for="opt in filteredOptions" :key="opt.id">
            <button
                type="button"
                @click="pickOption(opt)"
                :disabled="isSelected(opt.id)"
                :class="isSelected(opt.id)
                    ? 'opacity-50 cursor-not-allowed bg-gray-50 dark:bg-gray-800 text-gray-400'
                    : 'hover:bg-gray-50 dark:hover:bg-gray-700/60 text-gray-800 dark:text-gray-100 cursor-pointer'"
                class="w-full px-4 py-2.5 text-left flex items-center justify-between gap-4 text-sm transition-colors">
                <span x-text="opt.name" class="font-medium"></span>
                <span x-show="isSelected(opt.id)" class="text-xs text-gray-400">Sudah dipilih</span>
            </button>
        </template>

        <div x-show="filteredOptions.length === 0" class="px-4 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
            Data tidak ditemukan.
        </div>
    </div>
</div>
