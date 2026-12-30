<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    }
};
?>

{{-- Act only according to that maxim whereby you can, at the same time, will that it should become a universal law. - Immanuel Kant --}}
<header class="sticky top-0 z-20 border-b border-hairline bg-paper backdrop-blur-md">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-3">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <span class="flex size-9 items-center justify-center rounded-xl bg-charcoal text-paper">
                <x-heroicon-o-book-open class="size-5" />
            </span>
            <span>
                <span class="block font-editorial text-lg font-bold leading-tight">Unslump</span>
                <span class="block text-xs text-muted">Personal Reading List</span>
            </span>
        </a>

        <nav class="flex gap-1 rounded-xl border border-sand bg-cream p-1 text-sm">
            <a href="{{ route('dashboard') }}"
            class="rounded-lg px-4 py-1.5 {{ request()->routeIs('dashboard') ? 'bg-white font-semibold' : 'text-muted' }}">
                My Library
            </a>
            <a href="{{ route('wrapped') }}"
            class="flex items-center gap-2 rounded-lg px-4 py-1.5 {{ request()->routeIs('wrapped') ? 'bg-white font-semibold' : 'text-muted' }}">
                Book Wrapped
                <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-terracotta">Yearly</span>
            </a>
        </nav>

        <div class="flex items-center gap-3">
            <button type="button" x-data x-on:click="$dispatch('open-book-modal')"
                    class="flex cursor-pointer items-center gap-1.5 rounded-xl bg-charcoal px-4 py-2 text-sm font-semibold text-paper">
                <x-heroicon-o-plus class="size-4" /> Log a Book
            </button>

            {{-- <form method="POST" action="{{ route('logout') }}">
                @csrf --}}
                <button type="button" wire:click="logout" aria-label="Sign out"
                        class="cursor-pointer p-1 text-muted hover:text-ink">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                </button>
            {{-- </form> --}}
        </div>
    </div>
</header>
