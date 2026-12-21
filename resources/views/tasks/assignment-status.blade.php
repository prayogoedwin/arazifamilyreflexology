@php
    $rooms = (int) $rooms;
    $therapists = (int) $therapists;
    $roomsReady = $rooms > 0;
    $therapistsReady = $roomsReady && $therapists >= $rooms;
@endphp

@if ($kind === 'ruang')
    @if ($roomsReady)
        <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-200">
            {{ $rooms }} ruang
        </span>
    @else
        <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800 dark:bg-red-900 dark:text-red-200">
            Belum ada ruang
        </span>
    @endif
@else
    <div class="flex flex-col gap-1">
        <span class="text-sm text-gray-800 dark:text-gray-100">{{ $therapists }} terapis</span>
        @if (! $roomsReady)
            <span class="inline-flex w-fit items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                Menunggu ruang
            </span>
        @elseif ($therapistsReady)
            <span class="inline-flex w-fit items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-200">
                Tiap ruang sudah ada terapis
            </span>
        @else
            <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900 dark:text-amber-200">
                {{ $therapists }}/{{ $rooms }} ruang ada terapis
            </span>
        @endif
    </div>
@endif
