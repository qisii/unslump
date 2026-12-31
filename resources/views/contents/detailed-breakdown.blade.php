@php
    $data = $this->breakdown;
    $summary = $this->summary;
    $total = $summary['count'];
    $highest = max(1, max($data['months']));
    $card = 'rounded-2xl border border-hairline bg-cardbg p-6';
    $covers = [
        'from-[#6B2C17] to-[#3F170D]',
        'from-[#73203F] to-[#4A1028]',
        'from-[#327069] to-[#244C4A]',
        'from-[#2A48BE] to-[#1E1C55]',
        'from-[#86431B] to-[#441D0A]',
        'from-[#342E96] to-[#1E1A4E]',
    ];
@endphp

<h2 class="font-editorial text-3xl font-bold">{{ $selectedYear }} Reading Analytics</h2>
<p class="text-sm text-muted">Complete breakdown of your reading cadence, superlatives, and finished shelf.</p>

{{-- Superlatives --}}
<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="{{ $card }} flex flex-col">
        <p class="text-xs font-semibold uppercase text-terracotta">Total Finished</p>
        <p class="mt-2 font-editorial text-3xl font-bold">{{ $total }} {{ $total == 1 ? 'Book' : 'Books' }}</p>
        <p class="mt-auto pt-2 text-xs text-muted">{{ number_format($summary['pages']) }} total pages</p>
    </div>

    <div class="{{ $card }} flex flex-col">
        <p class="text-xs font-semibold uppercase text-sage">Fastest Read</p>
        @if ($data['fastest'])
            <p class="mt-2 font-editorial text-lg font-bold">{{ $data['fastest']->title }}</p>
            <p class="mt-auto pt-2 text-xs text-muted">Finished in {{ $data['fastestDays'] }} {{ $data['fastestDays'] == 1 ? 'day' : 'days' }}</p>
        @else
            <p class="mt-auto pt-2 text-xs text-muted">Add a start date to see this.</p>
        @endif
    </div>

    <div class="{{ $card }} flex flex-col">
        <p class="text-xs font-semibold uppercase text-amberwarm">Longest Book</p>
        <p class="mt-2 font-editorial text-lg font-bold">{{ $summary['longest']?->title ?? '—' }}</p>
        <p class="mt-auto pt-2 text-xs text-muted">{{ $summary['longest']?->pages ?? 0 }} pages</p>
    </div>

    <div class="{{ $card }} flex flex-col">
        <p class="text-xs font-semibold uppercase text-muted">Mean Rating</p>
        <p class="mt-2 font-editorial text-3xl font-bold">{{ $summary['rating'] }} ★</p>
        {{-- <p class="mt-auto pt-2 text-xs text-muted">Top genre: {{ $summary['genre'] }}</p> --}}
        <p class="mt-auto pt-2 text-xs text-muted">From completed books only</p>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    {{-- Monthly chart --}}
    {{-- <div class="{{ $card }} lg:col-span-2">
        <h3 class="font-editorial text-lg font-bold">Books Finished by Month</h3>
        <p class="text-xs text-muted">Monthly reading momentum across {{ $selectedYear }}</p>

        <div class="mt-6 grid grid-cols-12 gap-1 sm:gap-3">
            @foreach ($data['months'] as $month => $count)
                <div class="text-center">
                    <p class="text-xs font-bold {{ $count ? '' : 'text-muted/40' }}">{{ $count }}</p>
                    <div class="mt-2 flex h-40 items-end rounded-lg bg-cream p-1">
                        <div class="w-full rounded-md bg-terracotta" style="height: {{ $count / $highest * 100 }}%"></div>
                    </div>
                    <p class="mt-2 text-[10px] text-muted">{{ date('M', mktime(0, 0, 0, $month, 1)) }}</p>
                </div>
            @endforeach
        </div>
    </div> --}}
    <div class="{{ $card }} flex h-96 flex-col lg:col-span-2">
        <h3 class="font-editorial text-lg font-bold">Books Finished by Month</h3>
        <p class="text-xs text-muted">Monthly reading momentum across {{ $selectedYear }}</p>

        <div class="mt-6 grid flex-1 grid-cols-12 gap-1 sm:gap-3">
            @foreach ($data['months'] as $month => $count)
                <div class="flex flex-col text-center">
                    <p class="text-xs font-bold {{ $count ? '' : 'text-muted/40' }}">{{ $count }}</p>
                    <div class="mt-2 flex flex-1 items-end rounded-lg bg-cream p-1">
                        <div class="w-full rounded-md bg-terracotta" style="height: {{ $count / $highest * 100 }}%"></div>
                    </div>
                    <p class="mt-2 text-[10px] text-muted">{{ date('M', mktime(0, 0, 0, $month, 1)) }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Genre mix --}}
    <div class="{{ $card }} flex flex-col">
        <h3 class="font-editorial text-lg font-bold">Genre Mix</h3>
        <p class="text-xs text-muted">Distribution of finished titles</p>

        {{-- @foreach ($this->genreMix as $item)
            @php $percent = round($item->total / max(1, $total) * 100); @endphp

            <div class="mt-4" wire:key="mix-{{ $item->genre_id }}">
                <div class="flex justify-between gap-2 text-xs">
                    <span class="font-semibold">{{ $item->genre->name }}</span>
                    <span class="text-muted">{{ $item->total }} {{ $item->total == 1 ? 'book' : 'books' }} ({{ $percent }}%)</span>
                </div>
                <div class="mt-1 h-2 rounded-full bg-cream">
                    <div class="h-2 rounded-full bg-sage" style="width: {{ $percent }}%"></div>
                </div>
            </div>
        @endforeach --}}
        @foreach ($this->genreMix as $item)
            @php $percent = round($item->total / max(1, $total) * 100); @endphp

            @if ($item->genre->name == $summary['genre'])
                {{-- top genre --}}
                <div class="mt-4 rounded-xl border border-amberwarm/40 bg-amber-50 p-3" wire:key="mix-{{ $item->genre_id }}">
                    <div class="flex justify-between gap-2 text-xs">
                        <span class="flex items-center gap-1 font-semibold text-terracotta">
                            <x-heroicon-s-trophy class="size-4 text-amberwarm" />
                            {{ $item->genre->name }}
                        </span>
                        <span class="text-muted">{{ $item->total }} {{ $item->total == 1 ? 'book' : 'books' }} ({{ $percent }}%)</span>
                    </div>
                    <div class="mt-1 h-2 rounded-full bg-cream">
                        <div class="h-2 rounded-full bg-terracotta" style="width: {{ $percent }}%"></div>
                    </div>
                </div>
            @else
                <div class="mt-4" wire:key="mix-{{ $item->genre_id }}">
                    <div class="flex justify-between gap-2 text-xs">
                        <span class="font-semibold">{{ $item->genre->name }}</span>
                        <span class="text-muted">{{ $item->total }} {{ $item->total == 1 ? 'book' : 'books' }} ({{ $percent }}%)</span>
                    </div>
                    <div class="mt-1 h-2 rounded-full bg-cream">
                        <div class="h-2 rounded-full bg-sage" style="width: {{ $percent }}%"></div>
                    </div>
                </div>
            @endif
        @endforeach

        @if ($this->genreMix->hasPages())
            <div class="mt-auto flex items-center justify-between pt-4 text-xs">
                <button type="button" wire:click="previousPage('genrePage')" @disabled($this->genreMix->onFirstPage())
                        class="cursor-pointer rounded-lg bg-cream px-3 py-1 disabled:cursor-default disabled:opacity-40">
                    ← Prev
                </button>
                <span class="text-muted">{{ $this->genreMix->currentPage() }} of {{ $this->genreMix->lastPage() }}</span>
                <button type="button" wire:click="nextPage('genrePage')" @disabled(! $this->genreMix->hasMorePages())
                        class="cursor-pointer rounded-lg bg-cream px-3 py-1 disabled:cursor-default disabled:opacity-40">
                    Next →
                </button>
            </div>
        @endif
    </div>
</div>

{{-- Archive --}}
<div class="{{ $card }} mt-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h3 class="font-editorial text-lg font-bold">Every Book Finished in {{ $selectedYear }}</h3>
            <p class="text-xs text-muted">Chronological archive of your completed reads</p>
        </div>
        <span class="shrink-0 rounded-full bg-cream px-3 py-1 text-xs font-semibold">{{ $total }} {{ $total == 1 ? 'Title' : 'Titles' }}</span>
    </div>

    <div class="mt-4 divide-y divide-hairline">
        @forelse ($data['books'] as $book)
            <div wire:key="archive-{{ $book->id }}" class="flex items-center gap-4 py-3">
                <span class="w-6 font-editorial text-sm text-muted">#{{ $loop->iteration }}</span>

                <div class="h-14 w-10 shrink-0 overflow-hidden rounded bg-linear-to-br {{ $covers[$book->id % count($covers)] }}">
                    @if ($book->photo)
                        <img src="{{ str_starts_with($book->photo, 'http') ? $book->photo : asset('storage/images/' . $book->photo) }}"
                             alt="{{ $book->title }}" class="size-full object-cover">
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <p class="font-editorial font-bold">{{ $book->title }}</p>
                    <p class="text-xs text-muted">
                        {{ $book->author }}
                        @foreach ($book->bookGenres->take(1) as $bookGenre)
                            • {{ $bookGenre->genre->name }}
                        @endforeach
                        @if ($book->pages)
                            • {{ $book->pages }} pages
                        @endif
                    </p>
                </div>

                <div class="shrink-0 text-right">
                    <div class="flex justify-end">
                        @for ($star = 1; $star <= 5; $star++)
                            <x-heroicon-s-star class="size-4 {{ $star <= $book->rating ? 'text-amberwarm' : 'text-sand' }}" />
                        @endfor
                    </div>
                    <p class="text-xs text-muted">{{ date('M j, Y', strtotime($book->date_finished)) }}</p>
                </div>
            </div>
        @empty
            <p class="py-3 text-sm text-muted">No finished books for this year.</p>
        @endforelse
    </div>
</div>