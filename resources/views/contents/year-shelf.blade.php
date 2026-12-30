<p class="text-xs font-semibold uppercase tracking-widest text-terracotta">Annual Reading Retrospectives</p>
<h1 class="font-editorial text-4xl font-bold my-1">Book Wrapped Archive</h1>
<p class=" max-w-2xl text-sm text-muted">Every year tells a story through the pages you turned. Select a year below.</p>

<div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
    @forelse ($this->years as $year => $data)
        @php
            [$background, $color, $badge] = $this->theme($year);
                $tagline = $this->tagline($data['topGenre']);
        @endphp

        <button type="button" wire:key="year-{{ $year }}" wire:click="$set('selectedYear', {{ $year }})"
        class="group relative cursor-pointer overflow-hidden rounded-3xl bg-linear-to-br {{ $background }} p-6 text-left text-white shadow-lg transition duration-300 hover:-translate-y-2 hover:shadow-2xl {{ $selectedYear === $year ? 'ring-4 ring-terracotta' : '' }}">
            <span class="absolute -right-10 -top-10 size-40 rounded-full border border-white/10"></span>
            <span class="absolute -right-4 -top-4 size-24 rounded-full border border-white/10"></span>

            <div class="flex items-center justify-between text-xs">
                <span class="rounded-full border border-current/30 px-3 py-1 font-semibold {{ $badge }}">
                    {{ $year == date('Y') ? 'Current Year' : 'Archive' }}
                </span>
                <span class="flex items-center gap-1 text-white/70 transition group-hover:text-white">
                    Open Wrapped
                    <x-heroicon-o-arrow-right class="size-4 transition duration-300 group-hover:translate-x-1" />
                </span>
            </div>

            <p class="mt-8 font-editorial text-5xl font-bold {{ $color }}">{{ $year }}</p>
            <p class="text-sm mt-2 text-white/80">{{ $tagline }}</p>

            <div class="mt-8 grid grid-cols-3 gap-3 border-t border-white/15 pt-4">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-white/50">Books</p>
                    <p class="font-editorial text-2xl font-bold">{{ $data['books'] }}</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-white/50">Pages</p>
                    <p class="font-editorial text-2xl font-bold">{{ number_format($data['pages']) }}</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-white/50">Top Genre</p>
                    <p class="text-xs font-semibold">{{ $data['topGenre'] }}</p>
                </div>
            </div>
        </button>
    @empty
        <p class="text-muted">Finish a book to see your first Wrapped.</p>
    @endforelse
</div>