<?php

use App\Models\Book;
use App\Models\ReadingGoal;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public bool $editing = false;
    public $target = 0;

    public function mount()
    {
        $this->loadTarget();
    }

    private function loadTarget()
    {
        $this->target = ReadingGoal::where('user_id', Auth::id())
                            ->where('year', now()->year)
                            ->value('target') ?? 0;
    }

    public function cancel()
    {
        $this->loadTarget(); // discard unsaved typing
        $this->resetValidation();
        $this->editing = false;
    }

    public function saveAndUpdate()
    {
        $this->validate([
            'target' => 'required|integer|min:1|max:1000'
        ]);

        // get this year's goal, or a new one
        $readingGoal = ReadingGoal::where('user_id', Auth::id())
                            ->where('year', now()->year)
                            ->first() ?? new ReadingGoal;

        $readingGoal->user_id = Auth::id();
        $readingGoal->year    = now()->year;
        $readingGoal->target  = $this->target;
        $readingGoal->save();

        return redirect()->route('dashboard');
    }

    public function with(): array
    {
        return [
            'completed' => Book::where('user_id', Auth::id())
                                ->where('status', 'Completed')
                                ->whereYear('date_finished', now()->year)
                                ->count(),
        ];
    }

    #[On('book-saved')]
    public function refreshGoal(): void {}
};
?>

<div wire:poll.3s class="w-full rounded-2xl border border-hairline bg-cardbg p-4 md:w-80">
    @php
        $percent = $target > 0 ? min(100, round($completed / (int) $target * 100)) : 0;
    @endphp

    <div class="flex items-center justify-between gap-2 text-sm">
        <p class="font-semibold">{{ date('Y') }} Reading Goal</p>
        <p>
            <span class="font-bold text-terracotta">{{ $completed }} / {{ (int) $target }} books</span>
            <button type="button" wire:click="$set('editing', true)" class="ml-1 cursor-pointer text-xs text-muted underline">Edit</button>
        </p>
    </div>

    <div class="mt-2 h-2 overflow-hidden rounded-full bg-cream">
        <div class="h-full rounded-full bg-sage" style="width: {{ $percent }}%"></div>
    </div>

    <p class="mt-2 text-xs text-muted">
        @if ($target == 0)
            Click Edit to set your goal.
        @elseif ($completed >= $target)
            Goal reached! 🎉
        @else
            {{ $percent }}% complete • {{ $target - $completed }} more books to hit your target
        @endif
    </p>

    {{-- Edit modal --}}
    @if ($editing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             x-data x-on:keydown.escape.window="$wire.cancel()">
            <form wire:submit="saveAndUpdate" class="w-full max-w-md rounded-3xl bg-paper p-6 shadow-xl">
                <h2 class="font-editorial text-xl font-bold">{{ date('Y') }} Reading Goal</h2>
                <p class="text-sm text-muted">Set your annual target number of completed books.</p>

                <label for="target" class="mt-4 mb-1 block text-xs font-semibold uppercase tracking-wider text-muted">Target Books</label>
                <input id="target" type="number" min="1" wire:model="target"
                       class="w-full rounded-xl border border-sand bg-white px-3 py-2 text-sm">
                @error('target') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancel" class="cursor-pointer rounded-xl bg-cream px-4 py-2 text-sm font-semibold">Cancel</button>
                    <button type="submit" class="cursor-pointer rounded-xl bg-charcoal px-4 py-2 text-sm font-semibold text-paper">Save Goal</button>
                </div>
            </form>
        </div>
    @endif
</div>