@props(['label', 'value', 'note', 'dot' => null, 'suffix' => null])

<div class="flex flex-col rounded-2xl border border-hairline bg-cardbg p-5">
    <div class="flex items-center justify-between">
        <p class="text-sm text-muted">{{ $label }}</p>

        @if ($dot)
            <span class="size-2 rounded-full {{ $dot }}"></span>
        @else
            <x-heroicon-s-star class="size-4 text-amberwarm" />
        @endif
    </div>

    <p class="mt-2 font-editorial text-3xl font-bold">
        {{ $value }}

        @if ($suffix)
            <span class="font-sans text-sm font-normal text-muted">{{ $suffix }}</span>
        @endif
    </p>

    <p class="mt-auto pt-2 text-xs text-muted">{{ $note }}</p>
</div>