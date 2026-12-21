<x-layouts.app>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Edit Diskon</h1>
        <p class="mt-1 text-sm text-gray-500">Perubahan hanya berlaku untuk order yang memilih diskon ini setelah disimpan</p>
    </div>

    <div class="max-w-2xl rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @if($errors->any())
        <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form method="POST" action="{{ route('diskons.update', $diskon) }}">
            @csrf
            @method('PUT')
            @include('diskons._form')
            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Simpan</button>
                <a href="{{ route('diskons.index') }}" class="rounded-lg bg-gray-600 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Batal</a>
            </div>
        </form>
    </div>
</x-layouts.app>
