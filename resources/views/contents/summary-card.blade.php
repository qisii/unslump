@php
    [$background, $color, $badge] = $this->theme($selectedYear);
    $data = $this->summary;
    $top = $data['top'];
@endphp

<div class="mx-auto max-w-3xl rounded-3xl bg-linear-to-br {{ $background }} p-6 text-white shadow-2xl sm:p-10">
    <div class="flex items-center justify-between gap-3 border-b border-white/15 pb-4">
        <div class="flex items-center gap-2">
            <span class="flex size-8 items-center justify-center rounded-lg bg-white/10 {{ $color }}">
                <x-heroicon-o-book-open class="size-4" />
            </span>
            <span class="font-editorial text-lg font-bold">Unslump</span>
        </div>
        <p class="text-xs font-semibold uppercase tracking-widest {{ $color }}">Book Wrapped • {{ $selectedYear }}</p>
    </div>

    <p class="mt-8 text-sm uppercase tracking-widest text-white/60">In {{ $selectedYear }}, you turned</p>
    <p class="mt-2 font-editorial text-2xl text-white/90">
        <span class="mr-2 text-7xl font-bold {{ $color }}">{{ number_format($data['pages']) }}</span>
        pages across {{ $data['count'] }} {{ Str::plural('book', $data['count']) }}.
    </p>

    <div class="mt-8 grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-white/10 p-4">
            <p class="text-[10px] uppercase tracking-wider text-white/50">Signature Genre</p>
            <p class="mt-1 font-editorial text-lg font-bold">{{ $data['genre'] }}</p>
        </div>
        <div class="rounded-2xl border border-white/10 p-4">
            <p class="text-[10px] uppercase tracking-wider text-white/50">Average Rating</p>
            <p class="mt-1 font-editorial text-lg font-bold {{ $color }}">{{ $data['rating'] }} ★</p>
        </div>
        <div class="rounded-2xl border border-white/10 p-4">
            <p class="text-[10px] uppercase tracking-wider text-white/50">Longest Journey</p>
            <p class="my-1 font-editorial font-bold">{{ $data['longest']?->title ?? '—' }}</p>
            <p class="text-xs text-white/60">{{ $data['longest']?->pages ?? 0 }} pages</p>
        </div>
    </div>

    @if ($top)
        <div class="mt-8 flex gap-4 rounded-2xl border border-white/20 bg-white/10 p-5">
            <div class="h-24 w-16 shrink-0 overflow-hidden rounded-lg bg-black/30 shadow-md">
                @if ($top->photo)
                    <img src="{{ str_starts_with($top->photo, 'http') ? $top->photo : asset('storage/images/' . $top->photo) }}"
                         alt="{{ $top->title }}" class="size-full object-cover">
                @else
                    <div class="flex size-full flex-col justify-between p-2">
                        <span class="text-[8px] uppercase text-white/70">Top Pick</span>
                        <span class="line-clamp-3 wrap-anywhere font-editorial text-[10px] font-bold">{{ $top->title }}</span>
                    </div>
                @endif
            </div>

            <div class="min-w-0">
                <span class="rounded-full px-3 py-1 text-[10px] font-semibold uppercase {{ $badge }}">Book of the Year</span>
                <p class="mt-2 font-editorial text-xl font-bold">{{ $top->title }}</p>
                <p class="text-xs text-white/70">
                    by {{ $top->author }}{{ $top->pages ? ' • ' . $top->pages . ' pages' : '' }}
                </p>

                @if ($top->notes)
                    <p class="mt-2 line-clamp-3 font-notes text-xs italic text-white/80">{{ $top->notes }}</p>
                @endif
            </div>
        </div>
    @endif

    <div class="mt-8 flex flex-col gap-2 border-t border-white/15 pt-4 text-xs sm:flex-row sm:justify-between">
        <span class="text-white/50">unslump.local/wrapped/2026</span>
        <button type="button" wire:click="$set('view', 'details')" class="cursor-pointer font-semibold {{ $color }}">
            Inspect Full {{ $selectedYear }} Breakdown →
        </button>
    </div>
</div>