<div class="mb-6 flex flex-col gap-4 rounded-2xl border border-hairline bg-cardbg p-4 lg:flex-row lg:items-center lg:justify-between">
    {{-- Status pills --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['' => 'All Books', 'Currently Reading' => 'Currently Reading', 'Completed' => 'Completed', 'Want to Read' => 'Want to Read', 'DNF' => 'DNF'] as $value => $label)
            <button type="button" wire:click="$set('status', '{{ $value }}')"
                    class="cursor-pointer rounded-xl px-4 py-2 text-sm font-medium {{ $status === $value ? 'bg-charcoal text-paper' : 'bg-cream text-muted' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="flex flex-col gap-2 sm:flex-row">
        {{-- Search --}}
        <div class="relative">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search title or author..." aria-label="Search title or author"
                   class="w-full rounded-xl border border-sand bg-paper py-2 pl-9 pr-3 text-sm sm:w-64">
        </div>

        {{-- Genre --}}
        <select wire:model.live="genre" aria-label="Filter by genre"
                class="rounded-xl border border-sand bg-paper px-3 py-2 text-sm sm:w-56">
            <option value="">All Genres</option>
            @foreach ($this->genres as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
</div>