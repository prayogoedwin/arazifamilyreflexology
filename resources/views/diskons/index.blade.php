<x-layouts.app>
    <div class="mb-6 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Diskon</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola diskon persen dan nominal untuk kasir</p>
        </div>
        @if(auth()->user()->hasPermission('create-diskons'))
        <a href="{{ route('diskons.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Tambah Diskon</a>
        @endif
    </div>

    @if(session('success'))
    <div class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Nama</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Tipe</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Nilai</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($diskons as $diskon)
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $diskon->name }}</td>
                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $diskon->tipe === 'persen' ? 'Persen' : 'Nominal' }}</td>
                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $diskon->labelNilai() }}</td>
                    <td class="px-4 py-3 text-sm">
                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $diskon->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                            {{ $diskon->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right text-sm">
                        @if(auth()->user()->hasPermission('edit-diskons'))
                        <a href="{{ route('diskons.edit', $diskon) }}" class="mr-3 text-blue-600 hover:underline">Edit</a>
                        @endif
                        @if(auth()->user()->hasPermission('delete-diskons'))
                        <form action="{{ route('diskons.destroy', $diskon) }}" method="POST" class="inline" onsubmit="return confirm('Hapus diskon ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada diskon.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
