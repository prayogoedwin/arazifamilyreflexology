@php
    $tipe = old('tipe', $diskon->tipe ?? 'persen');
    $aktif = old('is_active', isset($diskon) ? ($diskon->is_active ? '1' : '0') : '1');
@endphp

<div class="mb-4">
    <x-forms.input label="Nama Diskon" name="name" :value="old('name', $diskon->name ?? '')" required />
</div>

<div class="mb-4" x-data="{ tipe: @js($tipe) }">
    <label for="tipe" class="mb-1 ml-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tipe Diskon</label>
    <select id="tipe" name="tipe" x-model="tipe" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-1.5 text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
        <option value="persen">Persen</option>
        <option value="nominal">Nominal</option>
    </select>
    @error('tipe')
    <span class="text-red-500">{{ $message }}</span>
    @enderror

    <div class="mt-4">
        <label for="nilai" class="mb-1 ml-1 block text-sm font-medium text-gray-700 dark:text-gray-300" x-text="tipe === 'persen' ? 'Persen Potongan' : 'Nominal Potongan'"></label>
        <input id="nilai" name="nilai" type="number" step="0.01" min="0.01" value="{{ old('nilai', $diskon->nilai ?? '') }}"
            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-1.5 text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
        <p class="mt-1 text-xs text-gray-500" x-text="tipe === 'persen' ? 'Isi angka saja, contoh 10 untuk 10%.' : 'Isi nominal potongan dalam rupiah.'"></p>
        @error('nilai')
        <span class="text-red-500">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="mb-4">
    <input type="hidden" name="is_active" value="0">
    <label class="flex items-center text-sm text-gray-700 dark:text-gray-300">
        <input type="checkbox" name="is_active" value="1" class="mr-2 h-4 w-4 rounded border-gray-300 text-blue-600" {{ (string) $aktif === '1' ? 'checked' : '' }}>
        Aktif
    </label>
</div>
