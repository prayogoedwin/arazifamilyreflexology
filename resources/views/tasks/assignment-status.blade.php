@php
    $rooms = (int) $rooms;
    $therapists = (int) $therapists;
    $roomsReady = $rooms > 0;
    $therapistsReady = $roomsReady && $therapists >= $rooms;
@endphp

@if ($kind === 'ruang')
    @if ($roomsReady)
        <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-green-100 px-2 text-xs font-semibold text-green-800 dark:bg-green-900 dark:text-green-200" title="{{ $rooms }} ruang" aria-label="{{ $rooms }} ruang">
            {{ $rooms }}
        </span>
    @else
        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200" title="Belum ada ruang" aria-label="Belum ada ruang">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </span>
    @endif
@elseif ($therapists === 0)
    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200" title="Belum ada terapis" aria-label="Belum ada terapis">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </span>
@elseif ($therapistsReady)
    <span class="inline-flex h-7 items-center gap-1 rounded-full bg-green-100 px-2 text-xs font-semibold text-green-800 dark:bg-green-900 dark:text-green-200" title="{{ $therapists }} terapis, tiap ruang sudah ada terapis" aria-label="{{ $therapists }} terapis, tiap ruang sudah ada terapis">
        {{ $therapists }}
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
        </svg>
    </span>
@elseif ($roomsReady)
    <span class="inline-flex h-7 items-center rounded-full bg-amber-100 px-2 text-xs font-semibold text-amber-800 dark:bg-amber-900 dark:text-amber-200" title="{{ $therapists }}/{{ $rooms }} ruang ada terapis" aria-label="{{ $therapists }}/{{ $rooms }} ruang ada terapis">
        {{ $therapists }}/{{ $rooms }}
    </span>
@else
    <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-amber-100 px-2 text-xs font-semibold text-amber-800 dark:bg-amber-900 dark:text-amber-200" title="{{ $therapists }} terapis, belum ada ruang" aria-label="{{ $therapists }} terapis, belum ada ruang">
        {{ $therapists }}
    </span>
@endif
