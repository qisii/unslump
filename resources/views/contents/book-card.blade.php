@php
    [$status, $pill] = match ($book->status) {
        'Completed' => ['Finished', 'bg-sagebg text-sage'],
        'Currently Reading' => ['Reading', 'bg-amber-100 text-terracotta'],
        'DNF' => ['DNF', 'bg-red-50 text-red-700'],
        default => ['Want to Read', 'bg-sky-100 text-sky-800'],
    };

    $date = '';
    if ($book->date_finished) {
        $date = 'Finished '.date('M d, Y', strtotime($book->date_finished));
    } elseif ($book->date_started) {
        $date = 'Started '.date('M d, Y', strtotime($book->date_started));
    }

    $covers = [
        'from-[#6B2C17] to-[#3F170D]', // brown
        'from-[#73203F] to-[#4A1028]', // maroon
        'from-[#327069] to-[#244C4A]', // teal
        'from-[#2A48BE] to-[#1E1C55]', // blue
        'from-[#86431B] to-[#441D0A]', // rust
        'from-[#342E96] to-[#1E1A4E]', // indigo
    ];

    $cover = $covers[$book->id % count($covers)];
@endphp

<div wire:key="book-{{ $book->id }}"
         wire:click="$dispatch('edit-book-modal', { id: {{ $book->id }} })"
         class="flex h-68 cursor-pointer flex-col rounded-3xl border border-hairline bg-cardbg p-5">
    <div class="flex gap-4">
        <div class="h-[108px] w-[78px] shrink-0 overflow-hidden rounded-[14px] shadow-md">
            @if ($book->photo)
                @if (str_starts_with($book->photo, 'http'))
                    <img src="{{ $book->photo }}" alt="{{ $book->title }}" class="size-full object-cover">
                @else
                    <img src="{{ asset('storage/images/' . $book->photo) }}" alt="{{ $book->title }}" class="size-full object-cover">
                @endif
            @else
                <div class="flex size-full flex-col justify-between bg-linear-to-br {{ $cover }} p-2.5 text-white">
                    <span class="text-[9px] tracking-widest text-white/70">{{ $book->year_published }}</span>
                    <span class="line-clamp-3 break-words font-editorial text-[11px] font-bold leading-tight">{{ $book->title }}</span>
                </div>
            @endif
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $pill }}">{{ $status }}</span>
                @if ($book->pages)
                    <span class="text-xs text-muted">{{ $book->pages }} pp.</span>
                @endif
            </div>

            <h3 class="mt-2 line-clamp-2 font-editorial text-lg font-bold leading-snug">{{ $book->title }}</h3>
            <p class="text-sm text-muted">{{ $book->author }}</p>

            <div class="mt-2 flex gap-0.5">
                @foreach (range(1, 5) as $star)
                    <x-heroicon-s-star class="size-3.5 {{ $star <= (float) $book->rating ? 'text-amberwarm' : 'text-sand' }}" />
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-4 flex-1 border-t border-hairline pt-4">
        @if ($book->notes)
            <p class="line-clamp-2 font-notes text-sm italic text-muted">{{ $book->notes }}</p>
        @else
            <p class="font-notes text-sm italic text-muted/60">No thoughts written yet.</p>
        @endif
    </div>

    <div class="mt-4 flex justify-between gap-3 border-t border-hairline pt-3 text-xs text-muted">
        <span>
            @foreach ($book->bookGenres->take(1) as $genre)
                {{ $genre->genre->name }}
            @endforeach

            @if ($book->bookGenres->count() > 1)
                +{{ $book->bookGenres->count() - 1 }}
            @endif
        </span>
        <span class="shrink-0">{{ $date }}</span>
    </div>
</div>