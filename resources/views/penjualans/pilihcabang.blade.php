<x-layouts.app>
    <div class="mb-6 flex items-center text-sm">
        <a href="{{ route('dashboard') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ __('Dashboard') }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-500 dark:text-gray-400">{{ __('Kasir') }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ __('Pilih Cabang') }}</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">{{ __('') }}</p>
    </div>

    <div class="container">
        <h2>Pilih Cabang untuk Kasir</h2>


        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($cabangs as $cabang)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-4">
                <div class="card-body">
                    <h5 class="font-semibold text-gray-800 dark:text-gray-100">
                        {{ $cabang->name }}
                    </h5>

                    <p class="text-gray-600 dark:text-gray-400 mb-4">
                        {{ $cabang->alamat }}
                    </p>

                    <form
                        action="{{ route('penjualans.simpancabang') }}"
                        method="POST"
                        class="pilih-cabang-form"
                        data-has-kode="{{ !empty($cabang->kode_cabang) ? '1' : '0' }}">
                        @csrf

                        <input type="hidden" name="cabang_id" value="{{ $cabang->id }}">

                        <button type="button"
                            onclick="pilihCabang(this, '{{ $cabang->id }}')"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md transition">
                            Pilih Cabang Ini
                        </button>
                    </form>
                </div>
            </div>
            <!-- Modal Kode Cabang -->
            <div id="modalKodeCabang-{{ $cabang->id }}"
                class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-md p-6">

                    <form id="formKodeCabang-{{ $cabang->id }}" method="POST"
                        action="{{ route('penjualans.simpancabang') }}">

                        @csrf

                        <input type="hidden" name="cabang_id" id="modal_cabang_id" value="{{ $cabang->id }}">

                        <div class="mb-4">
                            <label for="kode_cabang"
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Kode Cabang
                            </label>

                            <input
                                type="text"
                                name="kode_cabang"
                                id="kode_cabang"
                                required
                                autocomplete="off"
                                class="w-full rounded-md border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                placeholder="Masukkan kode cabang">
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button"
                                onclick="tutupModalKodeCabang('{{ $cabang->id }}')"
                                class="px-4 py-2 rounded-md bg-gray-200 hover:bg-gray-300 text-gray-700">
                                Batal
                            </button>

                            <button type="submit"
                                class="px-4 py-2 rounded-md bg-blue-600 hover:bg-blue-700 text-white">
                                Lanjutkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endforeach
        </div>



    </div>
    <script>
        function tutupModalKodeCabang(cabangId) {
            const modal = document.getElementById('modalKodeCabang-' + cabangId);

            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function pilihCabang(button, cabangId) {
            const modal = document.getElementById('modalKodeCabang-' + cabangId);

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    </script>
</x-layouts.app>