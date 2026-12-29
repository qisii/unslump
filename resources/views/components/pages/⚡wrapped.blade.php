<?php

use App\Models\Book;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public ?int $selectedYear = null;

    #[Computed]
    public function years()
    {
        return Book::with('bookGenres.genre')
            ->where('user_id', Auth::id())
            ->where('status', 'Completed')
            ->whereNotNull('date_finished')
            ->get()
            ->groupBy(fn ($book) => date('Y', strtotime($book->date_finished)))
            ->sortKeysDesc()
            ->map(fn ($books) => [
                'books'    => $books->count(),
                'pages'    => $books->sum('pages'),
                'topGenre' => $books->flatMap->bookGenres
                                    ->countBy(fn ($bookGenre) => $bookGenre->genre->name)
                                    ->sortDesc()
                                    ->keys()
                                    ->first() ?? '—',
            ]);
    }

    #[On('book-saved')]
    public function refreshWrapped(): void {}
};
?>

<div wire:poll.3s class="flex min-h-screen flex-col bg-paper text-ink">
    <livewire:partials.navbar />

    <main class="mx-auto w-full max-w-7xl flex-1 px-6 py-8">
        <div class="motion-safe:animate-fade-up">
            @include('contents.year-shelf')
        </div>
    </main>

    @include('contents.footer')
    @include('contents.toast-message')

    <livewire:partials.book-modal />
</div>